<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Certificate;
use App\Models\Question;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Setting::put('pass_mark', 2);
        Setting::put('questions_per_attempt', 3);

        foreach ([0, 1, 2] as $i) {
            Question::create([
                'track' => 'basic', 'category' => 'General', 'question_text' => "Q{$i}",
                'option_a' => 'A', 'option_b' => 'B', 'option_c' => 'C', 'option_d' => 'D',
                'correct_option' => $i, 'is_active' => true,
            ]);
        }
    }

    private function candidate(): User
    {
        return User::factory()->create(['role' => 'candidate', 'is_active' => true]);
    }

    /** Start an attempt and answer every question correctly; returns the attempt id. */
    private function answerAllCorrectly(User $user): int
    {
        $start = $this->actingAs($user)->postJson('/api/quiz/start', ['track' => 'basic'])->assertOk();
        $attemptId = $start->json('data.attempt_id');

        foreach ($start->json('data.questions') as $q) {
            $this->postJson('/api/quiz/answer', [
                'attempt_id' => $attemptId,
                'question_id' => $q['id'],
                'selected_option' => Question::find($q['id'])->correct_option,
            ])->assertOk();
        }

        return $attemptId;
    }

    private function passAndGetCode(User $user): string
    {
        $attemptId = $this->answerAllCorrectly($user);

        return $this->postJson('/api/quiz/submit', ['attempt_id' => $attemptId])
            ->assertOk()->assertJsonPath('data.passed', true)->json('data.cert_code');
    }

    public function test_passing_submit_issues_one_certificate_stored_privately(): void
    {
        $user = $this->candidate();
        $code = $this->passAndGetCode($user);

        $cert = Certificate::where('cert_code', $code)->firstOrFail();
        $this->assertSame(1, Certificate::where('user_id', $user->id)->count());
        $this->assertStringStartsWith('certificates/', $cert->pdf_path);
        Storage::disk('local')->assertExists($cert->pdf_path);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($cert->pdf_path));
    }

    public function test_second_submit_is_rejected_without_leaking_sql(): void
    {
        $user = $this->candidate();
        $attemptId = $this->answerAllCorrectly($user);
        $this->postJson('/api/quiz/submit', ['attempt_id' => $attemptId])->assertOk();

        $res = $this->postJson('/api/quiz/submit', ['attempt_id' => $attemptId])->assertStatus(409);

        $this->assertStringNotContainsString('SQLSTATE', $res->getContent());
        $this->assertSame(1, Certificate::where('attempt_id', $attemptId)->count());
    }

    public function test_owner_and_admin_can_download_others_cannot(): void
    {
        $owner = $this->candidate();
        $code = $this->passAndGetCode($owner);

        $res = $this->actingAs($owner)->get("/certificate/download/{$code}")->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringContainsString("Northwind_Certificate_{$code}.pdf", $res->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', file_get_contents($res->baseResponse->getFile()->getPathname()));

        $this->actingAs($owner)->get("/certificate/view/{$code}")->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->candidate())->get("/certificate/download/{$code}")->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->get("/certificate/view/{$code}")->assertOk();
    }

    public function test_guest_is_redirected_and_unknown_code_is_404(): void
    {
        $user = $this->candidate();
        $code = $this->passAndGetCode($user);

        auth()->logout();
        $this->get("/certificate/download/{$code}")->assertRedirect('/login');

        $this->actingAs($user)->get('/certificate/download/RQU-BSC-NOPE0000')->assertNotFound();
    }

    public function test_missing_pdf_is_regenerated_on_download(): void
    {
        $user = $this->candidate();
        $code = $this->passAndGetCode($user);
        $cert = Certificate::where('cert_code', $code)->first();

        Storage::disk('local')->delete($cert->pdf_path);

        $this->actingAs($user)->get("/certificate/download/{$code}")->assertOk();
        Storage::disk('local')->assertExists($cert->fresh()->pdf_path);
    }

    public function test_legacy_public_path_is_rerendered_into_private_storage(): void
    {
        $user = $this->candidate();
        $code = $this->passAndGetCode($user);
        $cert = Certificate::where('cert_code', $code)->first();
        $cert->forceFill(['pdf_path' => 'legacy_certificates/Certificate_'.$code.'.pdf', 'pdf_sha256' => null])->save();

        $res = $this->actingAs($user)->get("/certificate/download/{$code}")->assertOk();

        $cert->refresh();
        $this->assertStringStartsWith('certificates/', $cert->pdf_path);
        $this->assertSame($cert->pdf_sha256, hash_file('sha256', $res->baseResponse->getFile()->getPathname()));
    }

    public function test_score_uses_current_answer_key_at_submit(): void
    {
        $user = $this->candidate();
        $attemptId = $this->answerAllCorrectly($user);

        // Admin changes two answer keys mid-attempt: those answers are now wrong.
        Question::where('correct_option', '<', 2)->get()->each(fn ($q) => $q->update(['correct_option' => 3]));

        $this->postJson('/api/quiz/submit', ['attempt_id' => $attemptId])
            ->assertOk()
            ->assertJsonPath('data.correct_count', 1)
            ->assertJsonPath('data.passed', false);
    }

    public function test_verify_returns_correct_count_and_handles_unknown_code(): void
    {
        $code = $this->passAndGetCode($this->candidate());

        $this->postJson('/api/verify', ['cert_code' => strtolower($code)])
            ->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.correct_count', 3);

        $this->postJson('/api/verify', ['cert_code' => 'RQU-BSC-XXXXXXXX'])
            ->assertOk()->assertJsonPath('data.valid', false);

        $this->postJson('/api/verify', [])->assertStatus(422);
    }

    public function test_certificates_list_uses_relative_download_url(): void
    {
        $user = $this->candidate();
        $code = $this->passAndGetCode($user);

        $this->actingAs($user)->postJson('/api/quiz/certificates')
            ->assertOk()
            ->assertJsonPath('data.0.download_url', "/certificate/download/{$code}");
    }

    public function test_attempt_time_used_is_measured_by_server(): void
    {
        $user = $this->candidate();
        $attemptId = $this->answerAllCorrectly($user);
        Attempt::whereKey($attemptId)->update(['started_at' => now()->subSeconds(120)]);

        $this->postJson('/api/quiz/submit', ['attempt_id' => $attemptId, 'time_used_seconds' => 0])
            ->assertOk();

        $this->assertGreaterThanOrEqual(120, Attempt::find($attemptId)->time_used_seconds);
    }
}

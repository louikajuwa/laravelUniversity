<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Question;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Setting::put('pass_mark', 1);
        Setting::put('questions_per_attempt', 1);

        Question::create([
            'track' => 'basic', 'category' => 'General', 'question_text' => 'Q',
            'option_a' => 'A', 'option_b' => 'B', 'option_c' => 'C', 'option_d' => 'D',
            'correct_option' => 0, 'is_active' => true,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    /** Pass the 1-question basic track; returns the certificate code. */
    private function pass(User $user): string
    {
        $start = $this->actingAs($user)->postJson('/api/quiz/start', ['track' => 'basic']);
        $id = $start->json('data.attempt_id');
        $this->postJson('/api/quiz/answer', ['attempt_id' => $id, 'question_id' => $start->json('data.questions.0.id'), 'selected_option' => 0]);

        return $this->postJson('/api/quiz/submit', ['attempt_id' => $id])->json('data.cert_code');
    }

    public function test_certificate_keeps_holder_name_after_rename(): void
    {
        $user = User::factory()->create(['is_active' => true, 'name' => 'Ana Reyes', 'company' => 'Acme', 'role' => 'candidate']);
        $code = $this->pass($user);
        $before = $this->postJson('/api/verify', ['cert_code' => $code])->json('data');

        $user->update(['name' => 'Someone Else', 'company' => 'Other']);
        $after = $this->postJson('/api/verify', ['cert_code' => $code])->json('data');

        $this->assertSame('Ana Reyes', $after['candidate_name']);
        $this->assertSame('Acme', $after['candidate_company']);
        $this->assertSame($before['validation_number'], $after['validation_number']);
        $this->assertStringEndsWith('-AR', $after['validation_number']);
    }

    public function test_fingerprint_matches_download_and_tampering_is_repaired(): void
    {
        $user = User::factory()->create(['role' => 'candidate', 'is_active' => true]);
        $code = $this->pass($user);

        $sha = $this->postJson('/api/verify', ['cert_code' => $code])->json('data.pdf_sha256');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $sha);

        $res = $this->actingAs($user)->get("/certificate/download/{$code}")->assertOk();
        $this->assertSame($sha, hash_file('sha256', $res->baseResponse->getFile()->getPathname()));

        // Someone edits the stored file on disk: it is detected and re-rendered.
        $path = Certificate::where('cert_code', $code)->value('pdf_path');
        Storage::disk('local')->put($path, '%PDF-tampered');

        $res = $this->actingAs($user)->get("/certificate/download/{$code}")->assertOk();
        $body = file_get_contents($res->baseResponse->getFile()->getPathname());
        $this->assertNotSame('%PDF-tampered', $body);
        $this->assertSame(Certificate::where('cert_code', $code)->value('pdf_sha256'), hash('sha256', $body));
    }

    public function test_regenerate_command_rewrites_files_and_purges_legacy(): void
    {
        // Never touch the real public/ dir: the purge deletes every legacy PDF in it.
        $publicDir = sys_get_temp_dir().'/cert-test-public-'.uniqid();
        $this->app->usePublicPath($publicDir);

        $code = $this->pass(User::factory()->create(['role' => 'candidate', 'is_active' => true]));
        $cert = Certificate::where('cert_code', $code)->first();
        $legacy = 'legacy_certificates/Certificate_'.$code.'.pdf';
        mkdir(public_path('legacy_certificates'), 0775, true);
        file_put_contents(public_path($legacy), '%PDF-old');
        $cert->forceFill(['pdf_path' => $legacy, 'pdf_sha256' => null])->save();

        try {
            $this->artisan('certificates:regenerate', ['--purge-legacy' => true])->assertSuccessful();

            $cert->refresh();
            Storage::disk('local')->assertExists($cert->pdf_path);
            $this->assertSame($cert->pdf_sha256, hash('sha256', Storage::disk('local')->get($cert->pdf_path)));
            $this->assertFileDoesNotExist(public_path($legacy));
        } finally {
            File::deleteDirectory($publicDir);
        }
    }

    public function test_issued_date_uses_display_timezone(): void
    {
        config(['app.display_timezone' => 'Asia/Manila']);
        Carbon::setTestNow(Carbon::parse('2026-01-01 20:00:00', 'UTC'));

        try {
            $code = $this->pass(User::factory()->create(['role' => 'candidate', 'is_active' => true]));
            $this->postJson('/api/verify', ['cert_code' => $code])->assertJsonPath('data.issued_date', '2026-01-02');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_admin_cannot_remove_own_access_but_can_manage_others(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->postJson('/api/admin/users/update', [
            'id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'role' => 'candidate',
        ])->assertStatus(422)->assertJsonPath('message', 'You cannot remove your own admin role.');
        $this->postJson('/api/admin/users/toggle-active', ['id' => $admin->id])->assertStatus(422);
        $this->assertTrue($admin->fresh()->isAdmin());

        $other = $this->admin();
        $this->postJson('/api/admin/users/update', [
            'id' => $other->id, 'name' => $other->name, 'email' => $other->email, 'role' => 'candidate',
        ])->assertOk();
        $this->assertFalse($other->fresh()->isAdmin());
    }

    public function test_bulk_import_validates_rows_and_accepts_long_options(): void
    {
        $this->actingAs($this->admin());
        $long = str_repeat('x', 300);

        $res = $this->postJson('/api/admin/questions/bulk', [
            'track' => 'basic',
            'questions' => [
                'not-a-row',
                ['question_text' => 'Q1', 'option_a' => $long, 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd', 'correct_option' => 1],
                ['question_text' => 'Q2', 'option_a' => str_repeat('y', 1001), 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd', 'correct_option' => 1],
            ],
        ])->assertOk();

        $this->assertSame(1, $res->json('data.added'));
        $this->assertSame([0, 2], array_column($res->json('data.failed'), 'row'));
        $this->assertSame($long, Question::where('question_text', 'Q1')->value('option_a'));
    }

    public function test_seeder_is_idempotent_and_never_resets_passwords_or_settings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@example.test')->first();
        $admin->update(['password' => Hash::make('changed-by-admin')]);
        Setting::put('pass_mark', 7);

        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(Hash::check('changed-by-admin', $admin->fresh()->password));
        $this->assertFalse(Hash::check('password', $admin->fresh()->password));
        $this->assertSame(7, Setting::value('pass_mark'));
    }

    public function test_unexpected_api_error_returns_envelope_without_details(): void
    {
        config(['app.debug' => true]);
        Route::middleware('web')->post('api/test-boom', fn () => throw new RuntimeException('SQLSTATE secret detail'));

        $res = $this->postJson('/api/test-boom')->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('trace');

        $this->assertStringNotContainsString('secret detail', $res->getContent());
    }

    public function test_lock_message_is_a_duration_and_result_has_epoch(): void
    {
        $user = User::factory()->create(['role' => 'candidate', 'is_active' => true]);
        $start = $this->actingAs($user)->postJson('/api/quiz/start', ['track' => 'basic']);
        $this->postJson('/api/quiz/submit', ['attempt_id' => $start->json('data.attempt_id')])
            ->assertJsonPath('data.passed', false)
            ->assertJsonStructure(['data' => ['lock_until_ms']]);

        $this->postJson('/api/quiz/start', ['track' => 'basic'])
            ->assertStatus(423)
            ->assertJsonPath('message', 'This track is locked for another 60 minute(s).');
    }
}

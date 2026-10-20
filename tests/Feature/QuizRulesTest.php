<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Question;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuizRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Setting::put('pass_mark', 2);
        Setting::put('questions_per_attempt', 3);
        Setting::put('time_limit_minutes', 15);

        foreach (range(0, 5) as $i) {
            Question::create([
                'track' => 'basic', 'category' => 'General', 'question_text' => "Q{$i}",
                'option_a' => 'A', 'option_b' => 'B', 'option_c' => 'C', 'option_d' => 'D',
                'correct_option' => 0, 'is_active' => true,
            ]);
        }
    }

    private function candidate(): User
    {
        return User::factory()->create(['role' => 'candidate', 'is_active' => true]);
    }

    public function test_starting_again_resumes_same_attempt_and_answers(): void
    {
        $user = $this->candidate();
        $first = $this->actingAs($user)->postJson('/api/quiz/start', ['track' => 'basic'])->assertOk();
        $qid = $first->json('data.questions.0.id');
        $this->postJson('/api/quiz/answer', ['attempt_id' => $first->json('data.attempt_id'), 'question_id' => $qid, 'selected_option' => 2])->assertOk();

        $second = $this->postJson('/api/quiz/start', ['track' => 'basic'])->assertOk();

        $this->assertTrue($second->json('data.resumed'));
        $this->assertSame($first->json('data.attempt_id'), $second->json('data.attempt_id'));
        $this->assertSame(array_column($first->json('data.questions'), 'id'), array_column($second->json('data.questions'), 'id'));
        $this->assertSame(2, $second->json('data.questions.0.selected_option'));
        $this->assertSame(1, Attempt::where('user_id', $user->id)->count());
    }

    public function test_answer_after_time_limit_is_rejected_but_submit_still_scores(): void
    {
        $user = $this->candidate();
        $start = $this->actingAs($user)->postJson('/api/quiz/start', ['track' => 'basic'])->assertOk();
        $attemptId = $start->json('data.attempt_id');
        Attempt::whereKey($attemptId)->update(['started_at' => now()->subMinutes(16)]);

        $this->postJson('/api/quiz/answer', ['attempt_id' => $attemptId, 'question_id' => $start->json('data.questions.0.id'), 'selected_option' => 0])
            ->assertStatus(409);

        $this->postJson('/api/quiz/submit', ['attempt_id' => $attemptId])
            ->assertOk()->assertJsonPath('data.time_used_seconds', 900);
    }

    public function test_expired_in_progress_attempt_is_finalised_on_start(): void
    {
        $user = $this->candidate();
        $attemptId = $this->actingAs($user)->postJson('/api/quiz/start', ['track' => 'basic'])->json('data.attempt_id');
        Attempt::whereKey($attemptId)->update(['started_at' => now()->subHour()]);

        $this->postJson('/api/quiz/start', ['track' => 'basic'])->assertStatus(409);

        $this->assertSame('completed', Attempt::find($attemptId)->status);
        $this->postJson('/api/quiz/start', ['track' => 'basic'])->assertStatus(423);
    }

    public function test_cannot_retake_a_passed_track(): void
    {
        $user = $this->candidate();
        $start = $this->actingAs($user)->postJson('/api/quiz/start', ['track' => 'basic']);
        foreach ($start->json('data.questions') as $q) {
            $this->postJson('/api/quiz/answer', ['attempt_id' => $start->json('data.attempt_id'), 'question_id' => $q['id'], 'selected_option' => 0]);
        }
        $this->postJson('/api/quiz/submit', ['attempt_id' => $start->json('data.attempt_id')])->assertJsonPath('data.passed', true);
        Attempt::query()->update(['lock_until' => now()->subMinute()]);

        $this->postJson('/api/quiz/start', ['track' => 'basic'])
            ->assertStatus(409)->assertJsonPath('message', 'You have already passed this track.');
    }

    public function test_failed_attempt_locks_the_track(): void
    {
        $user = $this->candidate();
        $attemptId = $this->actingAs($user)->postJson('/api/quiz/start', ['track' => 'basic'])->json('data.attempt_id');

        $this->postJson('/api/quiz/submit', ['attempt_id' => $attemptId])->assertOk()->assertJsonPath('data.passed', false);
        $this->postJson('/api/quiz/start', ['track' => 'basic'])->assertStatus(423);
    }

    public function test_cannot_answer_or_submit_another_users_attempt(): void
    {
        $owner = $this->candidate();
        $start = $this->actingAs($owner)->postJson('/api/quiz/start', ['track' => 'basic']);
        $attemptId = $start->json('data.attempt_id');

        $this->actingAs($this->candidate());
        $this->postJson('/api/quiz/answer', ['attempt_id' => $attemptId, 'question_id' => $start->json('data.questions.0.id'), 'selected_option' => 0])
            ->assertNotFound();
        $this->postJson('/api/quiz/submit', ['attempt_id' => $attemptId])->assertNotFound();
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->candidate());

        $this->postJson('/api/quiz/start', [])->assertStatus(422);
        $this->postJson('/api/quiz/start', ['track' => 'expert'])->assertStatus(422);
        $this->postJson('/api/quiz/submit', [])->assertStatus(422);
        $this->postJson('/api/quiz/answer', ['attempt_id' => 1, 'question_id' => 1, 'selected_option' => 7])->assertStatus(422);
        $this->postJson('/api/quiz/submit', ['attempt_id' => 999999])->assertNotFound();
    }

    public function test_deactivated_user_session_is_ended(): void
    {
        $user = $this->candidate();
        $this->actingAs($user)->postJson('/api/quiz/session')->assertOk();

        $user->update(['is_active' => false]);

        $this->actingAs($user->fresh())->postJson('/api/quiz/session')->assertForbidden();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'off@test.local', 'is_active' => false]);

        $this->postJson('/api/login', ['email' => 'off@test.local', 'password' => 'password'])->assertForbidden();
        $this->assertGuest();
    }
}

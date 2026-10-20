<?php

namespace App\Services;

use App\Exceptions\QuizException;
use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\Certificate;
use App\Models\Question;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class QuizService
{
    public const TRACKS = ['basic', 'advanced'];

    /** Seconds allowed past the time limit for network latency before answers are refused. */
    public const GRACE_SECONDS = 30;

    public function __construct(
        private CertificateService $certificates,
        private AuditService $audit,
    ) {}

    /** Per-track status snapshot for the candidate landing screen. */
    public function session(User $user): array
    {
        $settings = Setting::all_values();
        $basicPassed = $this->hasPassed($user, 'basic');

        $tracks = [];
        foreach (self::TRACKS as $track) {
            $latest = $this->latestAttempt($user, $track);
            $locked = $latest && $latest->isLocked();
            $remaining = $locked ? max(0, Carbon::now()->diffInSeconds($latest->lock_until, false)) : 0;
            $requiresBasic = $track === 'advanced' && ! $basicPassed;
            $trackPassed = $this->hasPassed($user, $track);

            $cert = $trackPassed
                ? Certificate::where('user_id', $user->id)->where('track', $track)->orderByDesc('id')->first()
                : null;

            $tracks[$track] = [
                'track' => $track,
                'passed' => $trackPassed,
                'locked' => $locked,
                'lock_until' => $locked ? $latest->lock_until->toDateTimeString() : null,
                'lock_until_ms' => $latest?->lock_until ? ($latest->lock_until->getTimestampMs()) : null,
                'remaining_seconds' => (int) $remaining,
                'requires_basic' => $requiresBasic,
                'available' => ! $locked && ! $requiresBasic && ! $trackPassed,
                'in_progress' => $latest && $latest->status === 'started' && ! $this->isExpired($latest, $settings),
                'bank_size' => Question::where('track', $track)->where('is_active', true)->count(),
                'last_score' => $latest && $latest->status === 'completed' ? $latest->score : null,
                'cert_code' => $cert?->cert_code,
                'cert_date' => $cert?->issued_date ? $cert->issued_date->getTimestampMs() : null,
                'score_pct' => $cert ? (float) $cert->score_pct : 0,
                'correct_count' => $cert?->correct_count ?? 0,
                'time_used' => $latest?->time_used_seconds ?? 0,
            ];
        }

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'company' => $user->company,
            ],
            'settings' => [
                'pass_mark' => $settings['pass_mark'],
                'questions_per_attempt' => $settings['questions_per_attempt'],
                'time_limit_minutes' => $settings['time_limit_minutes'],
                'lockout_minutes' => $settings['lockout_minutes'],
            ],
            'tracks' => array_values($tracks),
        ];
    }

    /**
     * Start an attempt for a track, or resume the one already in progress.
     *
     * @throws QuizException with a code mapped to an HTTP status in the controller
     */
    public function start(User $user, string $track): array
    {
        if (! in_array($track, self::TRACKS, true)) {
            throw new QuizException('Invalid track.', 422);
        }

        if ($this->hasPassed($user, $track)) {
            throw new QuizException('You have already passed this track.', 409);
        }

        if ($track === 'advanced' && ! $this->hasPassed($user, 'basic')) {
            throw new QuizException('You must pass the Basic track before attempting Advanced.', 403);
        }

        $settings = Setting::all_values();

        $outcome = DB::transaction(function () use ($user, $track, $settings) {
            // Serialise starts per user (also covers the "no attempt yet" case,
            // where there is no attempt row to lock).
            User::whereKey($user->id)->lockForUpdate()->first();

            $latest = $this->latestAttempt($user, $track);

            // Resume an in-progress attempt instead of re-rolling the questions.
            if ($latest && $latest->status === 'started') {
                if (! $this->isExpired($latest, $settings)) {
                    return ['payload' => $this->attemptPayload($latest, $settings, true)];
                }

                // Ran out of time while away: score what was saved, as a submit would.
                return ['expired' => $this->finalize($latest, $user, $settings)];
            }

            if ($latest && $latest->isLocked()) {
                // A duration reads correctly in any timezone; the stored time is UTC.
                $minutes = max(1, (int) ceil(Carbon::now()->diffInSeconds($latest->lock_until) / 60));
                throw new QuizException("This track is locked for another {$minutes} minute(s).", 423);
            }

            $count = $settings['questions_per_attempt'];
            $questions = Question::where('track', $track)
                ->where('is_active', true)
                ->inRandomOrder()
                ->limit($count)
                ->get();

            if ($questions->isEmpty()) {
                throw new QuizException('No questions are available for this track yet.', 409);
            }

            $attempt = Attempt::create([
                'user_id' => $user->id,
                'track' => $track,
                'status' => 'started',
                'started_at' => Carbon::now(),
            ]);

            $rows = $questions->map(fn (Question $q) => [
                'attempt_id' => $attempt->id,
                'question_id' => $q->id,
                'selected_option' => null,
                'is_correct' => false,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ])->all();
            AttemptAnswer::insert($rows);

            $this->audit->log('attempt_start', 'attempt', $attempt->id, $track);

            return ['payload' => $this->attemptPayload($attempt, $settings, false)];
        });

        if (isset($outcome['expired'])) {
            $this->renderCertificate($outcome['expired']['certificate']);

            throw new QuizException('Your previous attempt ran out of time and was submitted automatically. See your history for the result.', 409);
        }

        return $outcome['payload'];
    }

    /** Record a single answer (or skip). */
    public function answer(User $user, int $attemptId, int $questionId, ?int $selectedOption, ?int $elapsed): array
    {
        if ($selectedOption !== null && ($selectedOption < 0 || $selectedOption > 3)) {
            throw new QuizException('Invalid option.', 422);
        }

        return DB::transaction(function () use ($user, $attemptId, $questionId, $selectedOption, $elapsed) {
            // Lock so an answer can't land after a concurrent submit has scored the attempt.
            $attempt = $this->ownedStartedAttempt($user, $attemptId, true);

            if ($this->isExpired($attempt, Setting::all_values())) {
                throw new QuizException('Time is up for this attempt. Please submit it.', 409);
            }

            $answer = AttemptAnswer::where('attempt_id', $attempt->id)
                ->where('question_id', $questionId)
                ->first();

            if (! $answer) {
                throw new QuizException('Question does not belong to this attempt.', 422);
            }

            $question = Question::find($questionId);
            $isCorrect = $selectedOption !== null && $question && (int) $question->correct_option === $selectedOption;

            $answer->update([
                'selected_option' => $selectedOption,
                'is_correct' => $isCorrect,
                'answered_at_second' => $elapsed,
            ]);

            return ['saved' => true];
        });
    }

    /** Finalise an attempt: score, lock, and (on pass) issue a certificate. */
    public function submit(User $user, int $attemptId): array
    {
        $settings = Setting::all_values();

        // The row lock + status re-check makes a double submit return 409
        // instead of racing to insert a second certificate.
        $outcome = DB::transaction(
            fn () => $this->finalize($this->ownedStartedAttempt($user, $attemptId, true), $user, $settings)
        );

        $this->renderCertificate($outcome['certificate']);

        return $outcome['result'];
    }

    public function hasPassed(User $user, string $track): bool
    {
        return Attempt::where('user_id', $user->id)
            ->where('track', $track)
            ->where('status', 'completed')
            ->where('passed', true)
            ->exists();
    }

    /**
     * Score a locked, started attempt. Must run inside a transaction.
     *
     * @return array{result: array, certificate: ?Certificate}
     */
    private function finalize(Attempt $attempt, User $user, array $settings): array
    {
        $answers = $attempt->answers()->with('question:id,correct_option')->get();

        $correct = 0;
        $answered = 0;
        foreach ($answers as $answer) {
            // Score against the current answer key, not the flag cached at answer time.
            $isCorrect = $answer->selected_option !== null
                && $answer->question
                && (int) $answer->question->correct_option === $answer->selected_option;

            if ($answer->is_correct !== $isCorrect) {
                $answer->update(['is_correct' => $isCorrect]);
            }

            $answered += $answer->selected_option !== null ? 1 : 0;
            $correct += $isCorrect ? 1 : 0;
        }

        $total = $answers->count();
        $wrong = $answered - $correct;
        $unanswered = $total - $answered;

        $passMark = $settings['pass_mark'];
        $passed = $correct >= $passMark;
        $now = Carbon::now();
        $lockUntil = (clone $now)->addMinutes($settings['lockout_minutes']);

        // Server-measured and capped at the limit; the client's timer is not trusted.
        $elapsed = $attempt->started_at ? (int) $attempt->started_at->diffInSeconds($now) : 0;
        $timeUsed = max(0, min($elapsed, $settings['time_limit_minutes'] * 60));

        $attempt->update([
            'status' => 'completed',
            'score' => $correct,
            'correct_count' => $correct,
            'wrong_count' => $wrong,
            'unanswered_count' => $unanswered,
            'time_used_seconds' => $timeUsed,
            'passed' => $passed,
            'completed_at' => $now,
            'lock_until' => $lockUntil,
        ]);

        $certificate = $passed ? $this->certificates->issue($attempt->fresh(), $user, $total) : null;

        $this->audit->log('attempt_submit', 'attempt', $attempt->id, $attempt->track, [
            'score' => $correct,
            'passed' => $passed,
            'cert_code' => $certificate?->cert_code,
        ]);

        return [
            'certificate' => $certificate,
            'result' => [
                'attempt_id' => $attempt->id,
                'track' => $attempt->track,
                'passed' => $passed,
                'score' => $correct,
                'pass_mark' => $passMark,
                'correct_count' => $correct,
                'wrong_count' => $wrong,
                'unanswered_count' => $unanswered,
                'total' => $total,
                'time_used_seconds' => $timeUsed,
                'score_pct' => $total > 0 ? round($correct / $total * 100, 2) : 0,
                'lock_until' => $lockUntil->toDateTimeString(),
                'lock_until_ms' => $lockUntil->getTimestampMs(),
                'cert_code' => $certificate?->cert_code,
            ],
        ];
    }

    /** Questions (with any saved answers) plus the server-side clock for an attempt. */
    private function attemptPayload(Attempt $attempt, array $settings, bool $resumed): array
    {
        $answers = $attempt->answers()->with('question')->orderBy('id')->get();

        return [
            'attempt_id' => $attempt->id,
            'track' => $attempt->track,
            'resumed' => $resumed,
            'time_limit_minutes' => $settings['time_limit_minutes'],
            'remaining_seconds' => $this->remainingSeconds($attempt, $settings),
            'pass_mark' => $settings['pass_mark'],
            'questions' => $answers->filter(fn (AttemptAnswer $a) => $a->question)
                ->map(fn (AttemptAnswer $a) => $a->question->toCandidatePayload() + ['selected_option' => $a->selected_option])
                ->values()
                ->all(),
        ];
    }

    private function remainingSeconds(Attempt $attempt, array $settings): int
    {
        $elapsed = $attempt->started_at ? (int) $attempt->started_at->diffInSeconds(Carbon::now()) : 0;

        return max(0, $settings['time_limit_minutes'] * 60 - $elapsed);
    }

    private function isExpired(Attempt $attempt, array $settings): bool
    {
        return $attempt->started_at !== null
            && $attempt->started_at->diffInSeconds(Carbon::now()) > $settings['time_limit_minutes'] * 60 + self::GRACE_SECONDS;
    }

    /** Render the PDF after commit; a failure is logged and retried on first download. */
    private function renderCertificate(?Certificate $certificate): void
    {
        if (! $certificate) {
            return;
        }

        try {
            $this->certificates->pdfPath($certificate);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function latestAttempt(User $user, string $track): ?Attempt
    {
        return Attempt::where('user_id', $user->id)
            ->where('track', $track)
            ->orderByDesc('id')
            ->first();
    }

    private function ownedStartedAttempt(User $user, int $attemptId, bool $lock = false): Attempt
    {
        $attempt = Attempt::where('id', $attemptId)
            ->where('user_id', $user->id)
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->first();

        if (! $attempt) {
            throw new QuizException('Attempt not found.', 404);
        }

        if ($attempt->status !== 'started') {
            throw new QuizException('This attempt has already been submitted.', 409);
        }

        return $attempt;
    }
}

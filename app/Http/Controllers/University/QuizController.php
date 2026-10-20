<?php

namespace App\Http\Controllers\University;

use App\Exceptions\QuizException;
use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\Certificate;
use App\Services\QuizService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __construct(private QuizService $quiz) {}

    public function session(Request $request): JsonResponse
    {
        return $this->ok($this->quiz->session($request->user()));
    }

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'track' => ['required', 'string'],
        ]);

        try {
            return $this->ok($this->quiz->start($request->user(), $data['track']), 'Attempt started.');
        } catch (QuizException $e) {
            return $this->fail($e->getMessage(), null, $this->statusFrom($e));
        }
    }

    public function answer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'attempt_id' => ['required', 'integer'],
            'question_id' => ['required', 'integer'],
            'selected_option' => ['nullable', 'integer', 'between:0,3'],
            'elapsed' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            return $this->ok($this->quiz->answer(
                $request->user(),
                $data['attempt_id'],
                $data['question_id'],
                $data['selected_option'] ?? null,
                $data['elapsed'] ?? null,
            ), 'Answer saved.');
        } catch (QuizException $e) {
            return $this->fail($e->getMessage(), null, $this->statusFrom($e));
        }
    }

    public function submit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'attempt_id' => ['required', 'integer'],
            // Still accepted from older clients, but time used is measured server-side.
            'time_used_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            return $this->ok($this->quiz->submit(
                $request->user(),
                $data['attempt_id'],
            ), 'Attempt submitted.');
        } catch (QuizException $e) {
            return $this->fail($e->getMessage(), null, $this->statusFrom($e));
        }
    }

    public function history(Request $request): JsonResponse
    {
        $query = Attempt::where('user_id', $request->user()->id)
            ->where('status', 'completed')
            ->with('certificate:id,attempt_id,cert_code')
            ->orderByDesc('id');

        return $this->paginate($query, $request, fn (Attempt $a) => [
            'id' => $a->id,
            'track' => $a->track,
            'score' => $a->score,
            'correct_count' => $a->correct_count,
            'wrong_count' => $a->wrong_count,
            'unanswered_count' => $a->unanswered_count,
            'passed' => $a->passed,
            'time_used_seconds' => $a->time_used_seconds,
            'completed_at' => $a->completed_at?->getTimestamp(),
            'cert_code' => $a->certificate?->cert_code,
        ]);
    }

    public function certificates(Request $request): JsonResponse
    {
        $query = Certificate::where('user_id', $request->user()->id)->orderByDesc('id');

        return $this->paginate($query, $request, fn (Certificate $c) => [
            'id' => $c->id,
            'cert_code' => $c->cert_code,
            'track' => $c->track,
            'score_pct' => $c->score_pct,
            'correct_count' => $c->correct_count,
            'issued_date' => $c->issued_date?->format('Y-m-d'),
            'download_url' => route('certificate.download', ['code' => $c->cert_code], false),
        ]);
    }

    public function certificate(Request $request): JsonResponse
    {
        $data = $request->validate(['attempt_id' => ['required', 'integer']]);

        $certificate = Certificate::where('attempt_id', $data['attempt_id'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $certificate) {
            return $this->fail('Certificate not found.', null, 404);
        }

        return $this->ok([
            'cert_code' => $certificate->cert_code,
            'track' => $certificate->track,
            'score_pct' => $certificate->score_pct,
            'correct_count' => $certificate->correct_count,
            'issued_date' => $certificate->issued_date?->toDateString(),
            'download_url' => route('certificate.download', ['code' => $certificate->cert_code], false),
        ]);
    }

    private function statusFrom(QuizException $e): int
    {
        $code = (int) $e->getCode();

        return $code >= 400 && $code < 600 ? $code : 422;
    }
}

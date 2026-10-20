<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\Certificate;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CandidateController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function list(Request $request): JsonResponse
    {
        $base = $this->baseQuery($request);

        $passed = (clone $base)->where('attempts.passed', true)->count();
        $failed = (clone $base)->where('attempts.passed', false)->count();

        return $this->paginate(
            (clone $base)->orderByDesc('attempts.completed_at'),
            $request,
            fn (Attempt $a) => $this->row($a),
            ['summary' => ['passed' => $passed, 'failed' => $failed]],
        );
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'track' => ['required', 'in:basic,advanced'],
        ]);

        $attempts = Attempt::where('user_id', $data['user_id'])->where('track', $data['track'])->get();
        $pdfPaths = Certificate::whereIn('attempt_id', $attempts->pluck('id'))
            ->pluck('pdf_path')->filter()->all();

        $removed = 0;
        DB::transaction(function () use ($attempts, &$removed) {
            foreach ($attempts as $attempt) {
                $attempt->answers()->delete();
                $attempt->certificate()->delete();
                $attempt->delete();
                $removed++;
            }
        });

        // Clean up orphaned PDF files after the transaction commits.
        foreach ($pdfPaths as $path) {
            $abs = public_path($path);
            if (is_file($abs)) {
                @unlink($abs);
            }
        }

        $this->audit->log('candidate_reset', 'candidate', (int) $data['user_id'], $data['track'], ['removed' => $removed]);

        return $this->ok(['removed' => $removed], "Reset {$removed} attempt(s).");
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->baseQuery($request)->orderByDesc('attempts.completed_at')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="candidates.csv"',
        ];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Email', 'Company', 'Track', 'Score', 'Result', 'Cert Code', 'Completed At']);
            foreach ($rows as $a) {
                $r = $this->row($a);
                fputcsv($out, array_map(fn ($v) => $this->csvSafe($v), [
                    $r['name'], $r['email'], $r['company'], $r['track'], $r['score'],
                    $r['passed'] ? 'PASS' : 'FAIL', $r['cert_code'] ?? '', $r['completed_at'],
                ]));
            }
            fclose($out);
        }, 'candidates.csv', $headers);
    }

    /** Neutralise spreadsheet formulas in user-supplied cells (CSV injection). */
    private function csvSafe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /** Latest completed attempt per user/track, with filters applied. */
    private function baseQuery(Request $request): Builder
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status'); // passed | failed
        $track = $request->input('track');

        $latestIds = Attempt::query()
            ->where('status', 'completed')
            ->select(DB::raw('MAX(id) as id'))
            ->groupBy('user_id', 'track');

        $query = Attempt::query()
            ->whereIn('attempts.id', $latestIds)
            ->join('users', 'users.id', '=', 'attempts.user_id')
            ->leftJoin('certificates', 'certificates.attempt_id', '=', 'attempts.id')
            ->with(['user:id,name,email,company', 'certificate:id,attempt_id,cert_code,issued_date'])
            ->select('attempts.*')
            ->when(in_array($track, ['basic', 'advanced'], true), fn ($q) => $q->where('attempts.track', $track))
            ->when($status === 'passed', fn ($q) => $q->where('attempts.passed', true))
            ->when($status === 'failed', fn ($q) => $q->where('attempts.passed', false))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('users.name', 'like', "%{$search}%")
                ->orWhere('users.email', 'like', "%{$search}%")
                ->orWhere('certificates.cert_code', 'like', "%{$search}%")));

        return $query;
    }

    private function row(Attempt $a): array
    {
        $total = ($a->correct_count ?? 0) + ($a->wrong_count ?? 0) + ($a->unanswered_count ?? 0);

        return [
            'attempt_id' => $a->id,
            'user_id' => $a->user_id,
            'name' => $a->user?->name,
            'email' => $a->user?->email,
            'company' => $a->user?->company,
            'track' => $a->track,
            'score' => $a->score,
            'score_pct' => $total > 0 ? round(($a->correct_count ?? 0) / $total * 100, 1) : 0,
            'correct_count' => $a->correct_count ?? 0,
            'wrong_count' => $a->wrong_count ?? 0,
            'unanswered_count' => $a->unanswered_count ?? 0,
            'total' => $total,
            'time_used_seconds' => $a->time_used_seconds ?? 0,
            'passed' => (bool) $a->passed,
            'cert_code' => $a->certificate?->cert_code,
            'issued_date' => $a->certificate?->issued_date?->format('Y-m-d'),
            'completed_at' => $a->completed_at?->getTimestamp(),
            'completed_ts' => $a->completed_at?->getTimestamp(),
        ];
    }
}

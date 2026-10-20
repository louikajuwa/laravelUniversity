<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $completed = Attempt::where('status', 'completed');

        $perTrack = [];
        foreach (['basic', 'advanced'] as $track) {
            $total = (clone $completed)->where('track', $track)->count();
            $passed = (clone $completed)->where('track', $track)->where('passed', true)->count();
            $perTrack[] = [
                'track' => $track,
                'attempts' => $total,
                'passed' => $passed,
                'pass_rate' => $total > 0 ? round($passed / $total * 100, 1) : 0,
            ];
        }

        // Attempts over the last 14 days.
        // Days are bucketed in the display timezone (completed_at is stored in UTC).
        $tz = config('app.display_timezone');
        $since = Carbon::now($tz)->subDays(13)->startOfDay();
        $series = (clone $completed)
            ->where('completed_at', '>=', (clone $since)->utc())
            ->pluck('completed_at')
            ->countBy(fn ($at) => Carbon::parse($at)->setTimezone($tz)->toDateString());

        $timeline = [];
        for ($i = 0; $i < 14; $i++) {
            $day = (clone $since)->addDays($i)->toDateString();
            $timeline[] = ['date' => $day, 'count' => (int) ($series[$day] ?? 0)];
        }

        $recent = AuditLog::with('performer:id,name')
            ->orderByDesc('id')->limit(10)->get()
            ->map(fn (AuditLog $l) => [
                'action' => $l->action,
                'by' => $l->performer?->name,
                'at' => $l->created_at?->getTimestamp(),
            ])->all();

        return $this->ok([
            'totals' => [
                'users' => User::count(),
                'candidates' => User::where('role', 'candidate')->count(),
                'questions' => Question::where('is_active', true)->count(),
                'attempts' => Attempt::where('status', 'completed')->count(),
                'certificates' => Certificate::count(),
            ],
            'per_track' => $perTrack,
            'timeline' => $timeline,
            'recent_activity' => $recent,
        ]);
    }

    public function auditList(Request $request): JsonResponse
    {
        $action = $request->input('action');

        $query = AuditLog::query()
            ->with('performer:id,name')
            ->when($action, fn ($q) => $q->where('action', $action))
            ->orderByDesc('id');

        return $this->paginate($query, $request, fn (AuditLog $l) => [
            'id' => $l->id,
            'action' => $l->action,
            'entity_type' => $l->entity_type,
            'entity_id' => $l->entity_id,
            'track' => $l->track,
            'performed_by' => $l->performer?->name,
            'ip_address' => $l->ip_address,
            'meta' => $l->meta,
            'created_at' => $l->created_at?->getTimestamp(),
        ]);
    }
}

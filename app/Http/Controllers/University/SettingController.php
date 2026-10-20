<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function get(): JsonResponse
    {
        return $this->ok(Setting::all_values());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pass_mark' => ['required', 'integer'],
            'questions_per_attempt' => ['required', 'integer'],
            'time_limit_minutes' => ['required', 'integer'],
            'lockout_minutes' => ['required', 'integer'],
        ]);

        $values = [
            'pass_mark' => $this->clamp($data['pass_mark'], 1, 1000),
            'questions_per_attempt' => $this->clamp($data['questions_per_attempt'], 1, 1000),
            'time_limit_minutes' => $this->clamp($data['time_limit_minutes'], 1, 600),
            'lockout_minutes' => $this->clamp($data['lockout_minutes'], 0, 525600),
        ];

        if ($values['pass_mark'] > $values['questions_per_attempt']) {
            return $this->fail('Pass mark cannot exceed questions per attempt.', [
                'pass_mark' => ['Pass mark cannot exceed questions per attempt.'],
            ]);
        }

        foreach ($values as $key => $value) {
            Setting::put($key, $value);
        }

        $this->audit->log('settings_update', 'settings', null, null, $values);

        return $this->ok($values, 'Settings updated.');
    }

    private function clamp(int $value, int $min, int $max): int
    {
        return max($min, min($value, $max));
    }
}

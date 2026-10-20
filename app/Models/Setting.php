<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['setting_key', 'setting_value'])]
class Setting extends Model
{
    public const DEFAULTS = [
        'pass_mark' => 25,
        'questions_per_attempt' => 30,
        'time_limit_minutes' => 15,
        'lockout_minutes' => 60,
    ];

    /** @return array<string,int> all settings merged over defaults */
    public static function all_values(): array
    {
        $stored = static::query()->pluck('setting_value', 'setting_key')->toArray();

        $out = [];
        foreach (static::DEFAULTS as $key => $default) {
            $out[$key] = (int) ($stored[$key] ?? $default);
        }

        return $out;
    }

    public static function value(string $key): int
    {
        return static::all_values()[$key] ?? (static::DEFAULTS[$key] ?? 0);
    }

    public static function put(string $key, int $value): void
    {
        static::query()->updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => (string) $value],
        );
    }
}

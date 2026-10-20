<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Runs on every container start, so it only fills in what is missing:
        // admin-edited settings and existing users' passwords/roles are never reset.

        // --- Default settings ---
        foreach (Setting::DEFAULTS as $key => $value) {
            Setting::firstOrCreate(['setting_key' => $key], ['setting_value' => (string) $value]);
        }

        // --- Users ---
        $admin = $this->seedUser('admin@example.test', 'SEED_ADMIN_PASSWORD', [
            'name' => 'Northwind Admin',
            'company' => 'Northwind',
            'role' => 'admin',
        ]);

        if (app()->environment('local')) {
            $this->seedUser('candidate@example.test', 'SEED_CANDIDATE_PASSWORD', [
                'name' => 'Jane Candidate',
                'company' => 'Acme Corp',
                'role' => 'candidate',
            ]);
        }

        // --- Question bank ---
        if (Question::count() === 0) {
            $this->seedQuestions('basic', $admin->id);
            $this->seedQuestions('advanced', $admin->id);
        }
    }

    /** Create the user once; the password comes from $envKey or is generated and printed once. */
    private function seedUser(string $email, string $envKey, array $attributes): User
    {
        $existing = User::where('email', $email)->first();
        if ($existing) {
            return $existing;
        }

        $password = env($envKey) ?: Str::password(16, symbols: false);
        $user = User::create($attributes + [
            'email' => $email,
            'password' => Hash::make($password),
            'is_active' => true,
        ]);

        if (! env($envKey)) {
            $this->command?->warn("Created {$email} with generated password: {$password} (set {$envKey} to choose one)");
        }

        return $user;
    }

    private function seedQuestions(string $track, int $adminId): void
    {
        $categories = ['General', 'Telephony', 'Networking', 'Support'];
        $label = ucfirst($track);

        for ($i = 1; $i <= 35; $i++) {
            $correct = $i % 4;
            Question::create([
                'track' => $track,
                'category' => $categories[$i % count($categories)],
                'question_text' => "[$label #$i] Sample Northwind question number $i. Which option is correct?",
                'option_a' => "Option A for Q$i",
                'option_b' => "Option B for Q$i",
                'option_c' => "Option C for Q$i",
                'option_d' => "Option D for Q$i",
                'correct_option' => $correct,
                'is_active' => true,
                'created_by' => $adminId,
            ]);
        }
    }
}

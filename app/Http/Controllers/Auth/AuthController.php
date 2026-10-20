<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['email' => $data['email'], 'password' => $data['password']], (bool) $request->boolean('remember'))) {
            return $this->fail('Invalid credentials.', null, 401);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            return $this->fail('Your account is inactive. Contact an administrator.', null, 403);
        }

        $request->session()->regenerate();

        return $this->ok($this->userPayload($user), 'Logged in successfully.');
    }

    /** Public candidate self-registration. Role is forced to candidate. */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'company' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'company' => $data['company'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => 'candidate',
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return $this->ok($this->userPayload($user), 'Registration successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->ok(null, 'Logged out.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return $this->fail('Unauthenticated.', null, 401);
        }

        return $this->ok($this->userPayload($user));
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'company' => $user->company,
            'role' => $user->role,
            'is_admin' => $user->isAdmin(),
            'initials' => $user->initials(),
        ];
    }
}

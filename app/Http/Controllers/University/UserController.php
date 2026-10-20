<?php

namespace App\Http\Controllers\University;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function list(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $role = $request->input('role');

        $query = User::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('company', 'like', "%{$search}%")))
            ->when(in_array($role, ['admin', 'candidate'], true), fn ($q) => $q->where('role', $role))
            ->orderByDesc('id');

        return $this->paginate($query, $request, fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'company' => $u->company,
            'role' => $u->role,
            'is_active' => $u->is_active,
            'created_at' => $u->created_at?->toDateTimeString(),
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'company' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'candidate'])],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'company' => $data['company'] ?? null,
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->audit->log('user_create', 'user', $user->id, null, ['role' => $user->role]);

        return $this->ok(['id' => $user->id], 'User created.');
    }

    public function update(Request $request): JsonResponse
    {
        $user = User::findOrFail((int) $request->input('id'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'company' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'candidate'])],
        ]);

        if ($user->isAdmin() && $data['role'] !== 'admin') {
            if ($user->id === $request->user()->id) {
                return $this->fail('You cannot remove your own admin role.');
            }
            if ($this->isLastActiveAdmin($user)) {
                return $this->fail('At least one active admin is required.');
            }
        }

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'company' => $data['company'] ?? null,
            'role' => $data['role'],
        ]);

        $this->audit->log('user_update', 'user', $user->id);

        return $this->ok(null, 'User updated.');
    }

    public function toggleActive(Request $request): JsonResponse
    {
        $user = User::findOrFail((int) $request->input('id'));

        if ($user->id === $request->user()->id) {
            return $this->fail('You cannot deactivate your own account.');
        }

        if ($user->is_active && $this->isLastActiveAdmin($user)) {
            return $this->fail('At least one active admin is required.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $this->audit->log('user_toggle_active', 'user', $user->id, null, ['is_active' => $user->is_active]);

        return $this->ok(['is_active' => $user->is_active], 'User status updated.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $user = User::findOrFail((int) $request->input('id'));

        $data = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user->update(['password' => Hash::make($data['password'])]);
        $this->audit->log('user_reset_password', 'user', $user->id);

        return $this->ok(null, 'Password reset.');
    }

    /** True when $user is the only active admin, so removing them would lock everyone out of /admin. */
    private function isLastActiveAdmin(User $user): bool
    {
        return $user->isAdmin()
            && $user->is_active
            && ! User::where('role', 'admin')->where('is_active', true)->whereKeyNot($user->id)->exists();
    }
}

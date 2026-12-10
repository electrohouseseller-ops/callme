<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    /** Admins cannot create or edit owners; only an owner can. */
    private function allowedRoles(Request $request): array
    {
        return $request->user()->isOwner() ? User::ROLES : ['admin', 'agent', 'packer'];
    }

    public function index(Request $request)
    {
        return view('admin.users.index', ['users' => User::orderBy('role')->orderBy('name')->get(), 'roles' => $this->allowedRoles($request)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'role' => ['required', Rule::in($this->allowedRoles($request))],
            'password' => ['required', Password::min(8)],
        ]);
        $user = User::create($data + ['is_active' => true]);
        ActivityLog::record('user.created', $user, null, $user->only('name', 'email', 'role'));

        return back()->with('status', __('User created.'));
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->isOwner() && ! $request->user()->isOwner(), 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:30',
            'role' => ['required', Rule::in($this->allowedRoles($request))],
            'password' => ['nullable', Password::min(8)],
        ]);
        if ($user->id === $request->user()->id && $data['role'] !== $user->role) {
            return back()->withErrors(['role' => __('You cannot change your own role.')]);
        }
        $old = $user->only('name', 'email', 'role', 'is_active');
        $user->fill(collect($data)->except('password')->all());
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->is_active = $user->id === $request->user()->id ? true : $request->boolean('is_active');
        $user->save();
        ActivityLog::record('user.updated', $user, $old, $user->only('name', 'email', 'role', 'is_active') + ['password_changed' => ! empty($data['password'])]);

        return back()->with('status', __('User saved.'));
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, __('You cannot delete yourself.'));
        ActivityLog::record('user.deleted', $user, $user->only('name', 'email', 'role'));
        $user->delete();

        return back()->with('status', __('User deleted.'));
    }
}

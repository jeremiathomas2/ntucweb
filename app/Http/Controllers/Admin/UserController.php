<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    use ResolvesPerPage;

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', 'all');
        $status = (string) $request->query('status', 'all');

        $users = User::with('role')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when($role !== 'all', fn ($query) => $query->whereHas('role', fn ($r) => $r->where('slug', $role)))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate($this->perPage($request, 10))
            ->withQueryString();

        return view('admin.users.index', [
            'pageTitle' => 'Users',
            'users' => $users,
            'roles' => Role::orderBy('name')->get(),
            'q' => $q,
            'role' => $role,
            'status' => $status,
            'stats' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
                'admins' => User::whereHas('role', fn ($r) => $r->where('slug', 'admin'))->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.users.form', [
            'pageTitle' => 'New user',
            'user' => new User(['is_active' => true]),
            'roles' => Role::orderBy('name')->get(),
            'mode' => 'create',
        ]);
    }

    public function edit(User $user)
    {
        return view('admin.users.form', [
            'pageTitle' => 'Edit user',
            'user' => $user,
            'roles' => Role::orderBy('name')->get(),
            'mode' => 'edit',
        ]);
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $actor = $request->user();

        if ($data['action'] === 'delete' && ! $actor->hasPermission('users.delete')) {
            abort(403);
        }

        $ids = collect($data['ids'])
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => $id === (int) $actor->getKey())
            ->values();

        if ($ids->isEmpty()) {
            return back()->with('toast', 'You cannot change your own account')->with('toast_type', 'warning');
        }

        $targets = User::whereIn('id', $ids)->get();

        if ($data['action'] === 'delete') {
            foreach ($targets as $target) {
                $this->guardLastAdmin($target, $target->role_id, true);
            }

            $count = $targets->count();
            User::whereIn('id', $targets->pluck('id'))->delete();

            ActivityLog::record('Deleted '.$count.' user(s)', ['type' => 'danger']);

            return back()->with('toast', "Deleted {$count} user(s)");
        }

        $active = $data['action'] === 'activate';

        if (! $active) {
            foreach ($targets as $target) {
                if ($target->isAdmin()) {
                    $this->guardLastAdmin($target, $target->role_id, true);
                }
            }
        }

        User::whereIn('id', $ids)->update(['is_active' => $active]);

        ActivityLog::record(
            ($active ? 'Activated' : 'Deactivated').' '.$targets->count().' user(s)',
            ['type' => 'warning'],
        );

        return back()->with('toast', $targets->count().' user(s) updated');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $user = User::create($data);

        ActivityLog::record('Created user: '.$user->email, [
            'type' => 'success',
            'subject' => $user->email,
        ]);

        $user->notify(new SystemNotification(
            'Welcome to TUCASA CMS',
            'Your account was created. Sign in with your email address.',
            route('admin.dashboard'),
            'success',
        ));

        return redirect()->route('admin.users.index')->with('toast', 'User created');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $this->guardLastAdmin($user, (int) $data['role_id'], ! $data['is_active']);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $previousRoleId = $user->role_id;

        $user->update($data);

        ActivityLog::record('Updated user: '.$user->email, [
            'type' => 'info',
            'subject' => $user->email,
        ]);

        if ((int) $previousRoleId !== (int) $user->role_id) {
            $user->notify(new SystemNotification(
                'Your role was updated',
                'Your access level is now: '.($user->role?->name ?? 'None').'.',
                route('admin.dashboard'),
                'info',
            ));
        }

        return redirect()->route('admin.users.index')->with('toast', 'User updated');
    }

    public function toggle(User $user)
    {
        if ($user->is(Auth::user())) {
            return back()->with('toast', 'You cannot deactivate your own account')->with('toast_type', 'warning');
        }

        $this->guardLastAdmin($user, $user->role_id, $user->isActive());

        $user->forceFill(['is_active' => ! $user->isActive()])->save();

        ActivityLog::record(
            ($user->isActive() ? 'Activated' : 'Deactivated').' user: '.$user->email,
            ['type' => 'warning', 'subject' => $user->email],
        );

        return back()->with('toast', $user->isActive() ? 'User activated' : 'User deactivated');
    }

    public function destroy(User $user)
    {
        if ($user->is(Auth::user())) {
            return back()->with('toast', 'You cannot delete your own account')->with('toast_type', 'warning');
        }

        $this->guardLastAdmin($user, $user->role_id, true);

        $email = $user->email;
        $user->delete();

        ActivityLog::record('Deleted user: '.$email, ['type' => 'danger', 'subject' => $email]);

        return back()->with('toast', 'User deleted');
    }

    /**
     * Prevent removing the last active administrator (lockout protection).
     */
    protected function guardLastAdmin(User $user, ?int $newRoleId = null, bool $deactivating = false): void
    {
        if (! $user->isAdmin()) {
            return;
        }

        $losingAdminRole = $newRoleId !== null && $newRoleId !== $user->role_id;

        if (! $losingAdminRole && ! $deactivating) {
            return;
        }

        $activeAdmins = User::whereHas('role', fn ($r) => $r->where('slug', 'admin'))
            ->where('is_active', true)
            ->count();

        if ($activeAdmins <= 1) {
            throw ValidationException::withMessages([
                'role_id' => 'You cannot remove the last active administrator.',
            ]);
        }
    }
}

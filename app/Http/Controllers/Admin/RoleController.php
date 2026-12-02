<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    use ResolvesPerPage;

    public function index(Request $request)
    {
        return view('admin.roles.index', [
            'pageTitle' => 'Roles & permissions',
            'roles' => Role::with('permissions')->withCount('users')->orderBy('name')->paginate($this->perPage($request, 25))->withQueryString(),
            'rolesTotal' => Role::count(),
            'assignedUsers' => User::whereNotNull('role_id')->count(),
            'catalogue' => AccessSeeder::catalogue(),
            'permissionTotal' => Permission::count(),
        ]);
    }

    public function create()
    {
        return view('admin.roles.form', [
            'pageTitle' => 'New role',
            'role' => new Role(['is_locked' => false]),
            'catalogue' => AccessSeeder::catalogue(),
            'permissionTotal' => Permission::count(),
            'mode' => 'create',
        ]);
    }

    public function edit(Role $role)
    {
        return view('admin.roles.form', [
            'pageTitle' => 'Edit role',
            'role' => $role->load('permissions'),
            'catalogue' => AccessSeeder::catalogue(),
            'permissionTotal' => Permission::count(),
            'mode' => 'edit',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $role = Role::create([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'is_locked' => false,
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        ActivityLog::record('Created role: '.$role->name);

        return redirect()->route('admin.roles.index')->with('toast', 'Role created');
    }

    public function update(Request $request, Role $role)
    {
        $data = $this->validated($request, $role);

        if ($role->is_locked && $data['slug'] !== $role->slug) {
            throw ValidationException::withMessages([
                'slug' => 'The identifier of a built-in role cannot be changed.',
            ]);
        }

        $role->update([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
        ]);

        // The administrator role always keeps full access.
        if (! $role->isAdmin()) {
            $role->syncPermissions($data['permissions'] ?? []);
        }

        ActivityLog::record('Updated role: '.$role->name);

        return redirect()->route('admin.roles.index')->with('toast', 'Role saved');
    }

    public function destroy(Role $role)
    {
        if ($role->is_locked) {
            return back()->with('toast', 'Built-in roles cannot be deleted')->with('toast_type', 'warning');
        }

        if ($role->users()->exists()) {
            return back()->with('toast', 'Reassign this role\'s users before deleting it')->with('toast_type', 'warning');
        }

        $name = $role->name;
        $role->delete();

        ActivityLog::record('Deleted role: '.$name);

        return back()->with('toast', 'Role deleted');
    }

    protected function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('roles', 'slug')->ignore($role?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);
    }
}

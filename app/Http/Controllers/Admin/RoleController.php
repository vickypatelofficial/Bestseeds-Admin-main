<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function index()
    {
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->hasPermission('roles.view')) {
            abort(403, 'Unauthorized access');
        }

        $roles = Role::withCount(['users', 'permissions'])->latest()->get();
        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->hasPermission('roles.create')) {
            abort(403, 'Unauthorized access');
        }

        $modules = Permission::select('module')->distinct()->pluck('module');
        $permissions = Permission::all()->groupBy('module');
        return view('admin.roles.create', compact('modules', 'permissions'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->hasPermission('roles.create')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role = Role::create([
            'name' => $request->name,
            'slug' => \Str::slug($request->name),
            'description' => $request->description,
            'is_default' => $request->has('is_default'),
        ]);

        if ($request->has('permissions')) {
            $role->permissions()->sync($request->permissions);
        }

        return redirect()->route('admin.roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function show(Role $role)
    {
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->hasPermission('roles.view')) {
            abort(403, 'Unauthorized access');
        }

        $role->load(['permissions', 'users']);
        return view('admin.roles.show', compact('role'));
    }

    public function edit(Role $role)
    {
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->hasPermission('roles.update')) {
            abort(403, 'Unauthorized access');
        }

        $modules = Permission::select('module')->distinct()->pluck('module');
        $permissions = Permission::all()->groupBy('module');
        $rolePermissions = $role->permissions->pluck('id')->toArray();
        return view('admin.roles.edit', compact('role', 'modules', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role)
    {
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->hasPermission('roles.update')) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role->update([
            'name' => $request->name,
            'slug' => \Str::slug($request->name),
            'description' => $request->description,
            'is_default' => $request->has('is_default'),
        ]);

        $role->permissions()->sync($request->permissions ?? []);

        return redirect()->route('admin.roles.index')
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->hasPermission('roles.delete')) {
            abort(403, 'Unauthorized access');
        }

        // Prevent deleting roles that have users
        if ($role->users()->count() > 0) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'Cannot delete role with assigned users. Remove users from this role first.');
        }

        // Prevent deleting super-admin role
        if ($role->slug === 'super-admin') {
            return redirect()->route('admin.roles.index')
                ->with('error', 'Cannot delete the Super Admin role.');
        }

        $role->permissions()->detach();
        $role->delete();

        return redirect()->route('admin.roles.index')
            ->with('success', 'Role deleted successfully.');
    }
}

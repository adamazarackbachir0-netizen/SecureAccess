<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::withCount('roles')->orderBy('module')->orderBy('name')->paginate(20);

        return view('permissions.index', compact('permissions'));
    }

    public function create()
    {
        return view('permissions.form', ['permission' => new Permission]);
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $permission = Permission::create($this->validated($request));
        $logger->record($request, 'permissions.created', 'success', 'Une permission a été créée.', null, 'permission', (string) $permission->id);

        return redirect()->route('permissions.index')->with('success', 'Permission créée.');
    }

    public function edit(Permission $permission)
    {
        return view('permissions.form', compact('permission'));
    }

    public function update(Request $request, Permission $permission, ActivityLogger $logger)
    {
        $permission->update($this->validated($request, $permission));
        $logger->record($request, 'permissions.updated', 'success', 'Une permission a été modifiée.', null, 'permission', (string) $permission->id);

        return redirect()->route('permissions.index')->with('success', 'Permission modifiée.');
    }

    public function destroy(Request $request, Permission $permission, ActivityLogger $logger)
    {
        if ($permission->roles()->exists()) {
            return back()->withErrors(['permission' => 'Cette permission est encore attribuée à un rôle.']);
        }

        $id = (string) $permission->id;
        $permission->delete();
        $logger->record($request, 'permissions.deleted', 'success', 'Une permission a été supprimée.', null, 'permission', $id);

        return redirect()->route('permissions.index')->with('success', 'Permission supprimée.');
    }

    private function validated(Request $request, ?Permission $permission = null): array
    {
        return $request->validate([
            'name' => ['required', 'regex:/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/', 'max:120', Rule::unique('permissions', 'name')->ignore($permission?->id)],
            'description' => ['required', 'string', 'max:255'],
            'module' => ['required', 'alpha_dash', 'max:60'],
        ]);
    }
}

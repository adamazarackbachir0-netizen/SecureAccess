<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->orderBy('label')->paginate(15);

        return view('roles.index', compact('roles'));
    }

    public function create()
    {
        return view('roles.form', ['role' => new Role, 'permissions' => Permission::orderBy('module')->orderBy('name')->get()]);
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $this->validated($request);
        $this->assertGrantable($request, $data['permissions'] ?? []);
        $role = DB::transaction(function () use ($data): Role {
            $role = Role::create(collect($data)->except('permissions')->all());
            $role->permissions()->sync($data['permissions'] ?? []);

            return $role;
        });
        $logger->record($request, 'roles.created', 'success', 'Un rôle a été créé.', null, 'role', (string) $role->id);

        return redirect()->route('roles.index')->with('success', 'Rôle créé.');
    }

    public function edit(Request $request, Role $role)
    {
        $this->guardRole($request, $role);

        return view('roles.form', [
            'role' => $role->load('permissions'),
            'permissions' => Permission::orderBy('module')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Role $role, ActivityLogger $logger)
    {
        $this->guardRole($request, $role);
        $data = $this->validated($request, $role);
        $this->assertGrantable($request, $data['permissions'] ?? []);
        DB::transaction(function () use ($data, $role): void {
            $role->update(collect($data)->except('permissions', 'name')->all() + ($role->is_system ? [] : ['name' => $data['name']]));
            $role->permissions()->sync($data['permissions'] ?? []);
        });
        $logger->record($request, 'roles.updated', 'success', 'Les paramètres d’un rôle ont été modifiés.', null, 'role', (string) $role->id);

        return redirect()->route('roles.index')->with('success', 'Rôle modifié.');
    }

    public function destroy(Request $request, Role $role, ActivityLogger $logger)
    {
        $this->guardRole($request, $role);
        if ($role->is_system || $role->users()->exists()) {
            return back()->withErrors(['role' => 'Un rôle système ou attribué ne peut pas être supprimé.']);
        }

        $id = (string) $role->id;
        $role->delete();
        $logger->record($request, 'roles.deleted', 'success', 'Un rôle a été supprimé.', null, 'role', $id);

        return redirect()->route('roles.index')->with('success', 'Rôle supprimé.');
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [$role?->is_system ? 'nullable' : 'required', 'alpha_dash', 'max:60', Rule::unique('roles', 'name')->ignore($role?->id)],
            'label' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);
    }

    /**
     * Un non-Super Admin ne peut pas modifier le rôle super_admin
     * ni un rôle qu'il possède lui-même (sinon il pourrait s'auto-promouvoir).
     */
    private function guardRole(Request $request, Role $role): void
    {
        $actor = $request->user();
        if ($actor->isSuperAdmin()) {
            return;
        }

        abort_if($role->name === 'super_admin', 403, 'Seul le Super administrateur peut modifier ce rôle.');
        abort_if(
            $actor->roles()->whereKey($role->id)->exists(),
            403,
            'Vous ne pouvez pas modifier un rôle que vous possédez.'
        );
    }

    /**
     * Un non-Super Admin ne peut accorder que des permissions qu'il possède déjà.
     */
    private function assertGrantable(Request $request, array $permissionIds): void
    {
        $actor = $request->user();
        if ($actor->isSuperAdmin() || $permissionIds === []) {
            return;
        }

        $ownedIds = Permission::whereHas('roles', function ($query) use ($actor) {
            $query->whereIn('roles.id', $actor->roles()->pluck('roles.id'));
        })->pluck('id');

        $notOwned = collect($permissionIds)->map(fn ($id) => (int) $id)->diff($ownedIds);

        abort_if($notOwned->isNotEmpty(), 403, 'Vous ne pouvez pas accorder une permission que vous ne possédez pas.');
    }
}

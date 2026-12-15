<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')->when(! $request->user()->isSuperAdmin(), function ($query) {
            $query->where(function ($scope) {
                $scope->whereDoesntHave('roles')
                    ->orWhereHas('roles', fn ($roles) => $roles->whereIn('name', ['developer', 'project_manager']));
            });
        })->orderBy('name')->paginate(15);

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['account' => new User, 'roles' => collect()]);
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
<<<<<<< HEAD
            'password' => ['required', 'string', 'min:12', 'confirmed'],
=======
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'role_id' => ['required', Rule::in($roles->modelKeys())],
>>>>>>> 003c88ed927f3f8c192ca61fb729340b0719843c
        ]);

        $user = DB::transaction(function () use ($data) {
            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'is_active' => false,
            ]);
        });
        $logger->record($request, 'users.created', 'success', 'Un compte a été créé sans rôle et désactivé, en attente de validation.', null, 'user', (string) $user->id);

        return redirect()->route('users.index')->with('success', 'Compte créé sans rôle et désactivé. Attribuez-lui un rôle, puis activez-le.');
    }

    public function edit(Request $request, User $user)
    {
        $this->authorizeTarget($request, $user);
        $roles = $this->assignableRoles($request->user());
        if ($request->user()->id === $user->id) {
            $currentRoleId = $user->roles()->value('roles.id');
            $roles = $roles->where('id', $currentRoleId)->values();
        }

        return view('users.form', [
            'account' => $user->load('roles'),
            'roles' => $roles,
        ]);
    }

    public function update(Request $request, User $user, ActivityLogger $logger)
    {
        $this->authorizeTarget($request, $user);
        $roles = $this->assignableRoles($request->user());
        if ($request->user()->id === $user->id) {
            $roles = $roles->where('id', $user->roles()->value('roles.id'))->values();
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role_id' => ['required', Rule::in($roles->modelKeys())],
        ]);

        $role = $roles->firstWhere('id', (int) $data['role_id']);
        DB::transaction(function () use ($data, $role, $request, $user): void {
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);
            if ($user->id !== $request->user()->id) {
                $user->roles()->sync([$role->id]);
            }
        });
        $logger->record($request, 'users.updated', 'success', 'Un compte utilisateur a été modifié.', null, 'user', (string) $user->id);

        return redirect()->route('users.index')->with('success', 'Compte modifié.');
    }

    public function toggle(Request $request, User $user, ActivityLogger $logger)
    {
        abort_if($user->id === $request->user()->id, 422, 'Vous ne pouvez pas désactiver votre propre compte.');
        $this->authorizeTarget($request, $user);
        abort_if(! $user->is_active && ! $user->roles()->exists(), 422, 'Attribuez un rôle avant d’activer ce compte.');

        $user->update(['is_active' => ! $user->is_active]);
        $logger->record(
            $request,
            'users.status_changed',
            'success',
            'Le statut d’un compte utilisateur a été modifié.',
            null,
            'user',
            (string) $user->id
        );

        return back()->with('success', $user->is_active ? 'Compte activé.' : 'Compte désactivé.');
    }

    private function assignableRoles(User $actor)
    {
        $query = Role::query()->orderBy('label');
        if (! $actor->isSuperAdmin()) {
            $query->whereIn('name', ['developer', 'project_manager']);
        }

        return $query->get();
    }

    private function authorizeTarget(Request $request, User $target): void
    {
        if ($request->user()->isSuperAdmin()) {
            return;
        }

        abort_if($target->hasRole('super_admin') || $target->hasRole('admin'), 403);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Role;
use App\Models\SecurityAlert;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

class SecureDashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $isSuperAdmin = $user->isSuperAdmin();
        $isProjectManager = $user->hasRole('project_manager');
        $isDeveloper = $user->hasRole('developer');

        if ($isSuperAdmin) {
            $projects = Project::query();
            $tasks = Task::query();
        } elseif ($isProjectManager) {
            $projects = Project::where('responsible_user_id', $user->id);
            $tasks = Task::whereHas('project', fn ($query) => $query->where('responsible_user_id', $user->id));
        } elseif ($isDeveloper) {
            $projects = Project::whereHas('developers', fn ($query) => $query->whereKey($user->id));
            $tasks = Task::where('assigned_user_id', $user->id);
        } else {
            $projects = Project::whereRaw('1 = 0');
            $tasks = Task::whereRaw('1 = 0');
        }

        $metrics = [
            'users' => $isSuperAdmin ? User::count() : null,
            'admins' => $isSuperAdmin ? User::whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'admin']))->count() : null,
            'roles' => $isSuperAdmin ? Role::count() : null,
            'logins' => $isSuperAdmin ? ActivityLog::where('action', 'auth.login_succeeded')->count() : null,
            'failed_logins' => $isSuperAdmin ? ActivityLog::where('action', 'auth.login_failed')->count() : null,
            'alerts' => $isSuperAdmin ? SecurityAlert::where('status', 'open')->count() : null,
            'employees' => $user->hasRole('admin') ? User::whereHas('roles', fn ($query) => $query->whereIn('name', ['employee', 'developer', 'project_manager']))->count() : null,
            'active_users' => $user->hasRole('admin') ? User::where('is_active', true)->whereHas('roles', fn ($query) => $query->whereIn('name', ['employee', 'developer', 'project_manager']))->count() : null,
            'inactive_users' => $user->hasRole('admin') ? User::where('is_active', false)->whereHas('roles', fn ($query) => $query->whereIn('name', ['employee', 'developer', 'project_manager']))->count() : null,
            'projects' => (clone $projects)->count(),
            'tasks' => (clone $tasks)->count(),
            'in_progress' => (clone $tasks)->where('status', 'in_progress')->count(),
            'done' => (clone $tasks)->where('status', 'done')->count(),
        ];

        $activities = ActivityLog::with('user')
            ->when(! $isSuperAdmin && ! $user->hasRole('admin'), fn ($query) => $query->where('user_id', $user->id))
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('dashboard.index', compact('metrics', 'activities', 'isSuperAdmin', 'isProjectManager', 'isDeveloper'));
    }
}

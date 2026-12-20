<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function store(Request $request, Project $project, ActivityLogger $logger)
    {
        $this->authorizeManager($request, $project);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'assigned_user_id' => ['nullable', 'integer', Rule::exists('project_user', 'user_id')->where('project_id', $project->id)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (($data['assigned_user_id'] ?? null) !== null) {
            $developerRoleId = Role::where('name', 'developer')->value('id');
            abort_unless(
                User::whereKey($data['assigned_user_id'])->where('is_active', true)
                    ->whereHas('roles', fn ($roles) => $roles->whereKey($developerRoleId))->exists(),
                422,
                'La tâche ne peut être affectée qu’à un développeur actif du projet.'
            );
        }

        $task = $project->tasks()->create($data + ['assigned_user_id' => null]);
        $logger->record($request, 'tasks.created', 'success', 'Une tâche a été créée.', null, 'task', (string) $task->id);

        return back()->with('success', 'Tâche créée.');
    }

    public function updateStatus(Request $request, Task $task, ActivityLogger $logger)
    {
        $user = $request->user();
        $isManager = $user->isSuperAdmin()
            || ($user->hasRole('project_manager') && $task->project()->where('responsible_user_id', $user->id)->exists());
        $isAssignee = $user->hasRole('developer')
            && $task->assigned_user_id === $user->id
            && $task->project()->whereHas('developers', fn ($query) => $query->whereKey($user->id))->exists();
        abort_unless($isManager || $isAssignee, 403);

        $data = $request->validate(['status' => ['required', Rule::in(Task::STATUSES)]]);
        $task->update(['status' => $data['status']]);
        $logger->record($request, 'tasks.status_updated', 'success', 'Le statut d’une tâche a été modifié.', null, 'task', (string) $task->id);

        return back()->with('success', 'Statut de la tâche mis à jour.');
    }

    private function authorizeManager(Request $request, Project $project): void
    {
        abort_unless(
            $request->user()->isSuperAdmin()
                || ($request->user()->hasRole('project_manager') && $project->responsible_user_id === $request->user()->id),
            403
        );
    }
}

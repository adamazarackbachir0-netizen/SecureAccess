<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $projects = Project::with(['responsible', 'developers'])->withCount('tasks')
            ->when(! $user->isSuperAdmin(), function ($query) use ($user) {
                $query->where(function ($scope) use ($user) {
                    if ($user->hasRole('project_manager')) {
                        $scope->where('responsible_user_id', $user->id);
                    }
                    if ($user->hasRole('developer')) {
                        $scope->orWhereHas('developers', fn ($developers) => $developers->whereKey($user->id));
                    }
                });
            })
            ->latest()
            ->paginate(12);

        return view('projects.index', compact('projects'));
    }

    public function create()
    {
        return view('projects.form', ['project' => new Project]);
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $this->validated($request);
        $project = Project::create($data + ['responsible_user_id' => $request->user()->id]);
        $logger->record($request, 'projects.created', 'success', 'Un projet a été créé.', null, 'project', (string) $project->id);

        return redirect()->route('projects.show', $project)->with('success', 'Projet créé.');
    }

    public function show(Request $request, Project $project)
    {
        $this->authorizeProject($request, $project);
        $project->load(['responsible', 'developers', 'tasks.assignee']);
        $developers = User::where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', 'developer'))
            ->orderBy('name')
            ->get();

        return view('projects.show', compact('project', 'developers'));
    }

    public function edit(Request $request, Project $project)
    {
        $this->authorizeManager($request, $project);

        return view('projects.form', compact('project'));
    }

    public function update(Request $request, Project $project, ActivityLogger $logger)
    {
        $this->authorizeManager($request, $project);
        $project->update($this->validated($request));
        $logger->record($request, 'projects.updated', 'success', 'Un projet a été modifié.', null, 'project', (string) $project->id);

        return redirect()->route('projects.show', $project)->with('success', 'Projet modifié.');
    }

    public function assign(Request $request, Project $project, ActivityLogger $logger)
    {
        $this->authorizeManager($request, $project);
        $data = $request->validate([
            'developers' => ['nullable', 'array'],
            'developers.*' => ['integer', Rule::exists('users', 'id')->where('is_active', true)],
        ]);
        $developerRoleId = Role::where('name', 'developer')->value('id');
        $developerIds = collect($data['developers'] ?? [])->unique()->values();

        foreach ($developerIds as $developerId) {
            abort_unless(
                User::whereKey($developerId)->whereHas('roles', fn ($roles) => $roles->whereKey($developerRoleId))->exists(),
                422,
                'Seuls les développeurs actifs peuvent être affectés.'
            );
        }

        $project->developers()->sync($developerIds->all());
        $logger->record($request, 'projects.developers_assigned', 'success', 'Les développeurs affectés à un projet ont été modifiés.', null, 'project', (string) $project->id);

        return back()->with('success', 'Affectations mises à jour.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', Rule::in(['active', 'on_hold', 'completed'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
    }

    private function authorizeManager(Request $request, Project $project): void
    {
        abort_unless(
            $request->user()->isSuperAdmin()
                || ($request->user()->hasRole('project_manager') && $project->responsible_user_id === $request->user()->id),
            403
        );
    }

    private function authorizeProject(Request $request, Project $project): void
    {
        $user = $request->user();
        $allowed = $user->isSuperAdmin()
            || ($user->hasRole('project_manager') && $project->responsible_user_id === $user->id)
            || ($user->hasRole('developer') && $project->developers()->whereKey($user->id)->exists());

        abort_unless($allowed, 403);
    }
}

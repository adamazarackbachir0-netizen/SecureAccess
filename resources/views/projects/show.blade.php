@extends('layouts.app')

@section('title', $project->name.' | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Projet · {{ $project->responsible->name }}</p><h1 class="page-heading">{{ $project->name }}</h1><p class="page-description">{{ $project->description ?: 'Aucune description' }}</p></div>
        @if (auth()->user()->isSuperAdmin() || (auth()->user()->hasRole('project_manager') && $project->responsible_user_id === auth()->id()))
            <a class="button button-outline" href="{{ route('projects.edit', $project) }}">Modifier</a>
        @endif
    </div>
    <div class="inline-meta"><span class="stock-tag">{{ \App\Support\UiLabels::projectStatus($project->status) }}</span><span>{{ $project->start_date?->format('d/m/Y') ?? 'Date de début non définie' }}</span><span>{{ $project->end_date?->format('d/m/Y') ?? 'Date de fin non définie' }}</span></div>
    @if (auth()->user()->hasPermission('projects.assign') && (auth()->user()->isSuperAdmin() || $project->responsible_user_id === auth()->id()))
        <section class="panel section-spaced">
            <h2 class="section-heading">Développeurs affectés</h2>
            <form method="POST" action="{{ route('projects.assign', $project) }}">@csrf @method('PUT')
                <div class="checklist">
                    @forelse ($developers as $developer)
                        <label class="check-row"><input type="checkbox" name="developers[]" value="{{ $developer->id }}" @checked($project->developers->contains('id', $developer->id))><span><strong>{{ $developer->name }}</strong><small>{{ $developer->email }}</small></span></label>
                    @empty
                        <p class="empty-note">Aucun compte Développeur actif à affecter.</p>
                    @endforelse
                </div>
                <div class="form-actions"><button class="button button-dark" type="submit">Enregistrer les affectations</button></div>
            </form>
        </section>
    @else
        <section class="panel section-spaced"><h2 class="section-heading">Équipe projet</h2><p>{{ $project->developers->pluck('name')->join(', ') ?: 'Aucun développeur affecté.' }}</p></section>
    @endif
    <div class="section-topline section-spaced"><h2 class="section-heading">Tâches</h2><span>{{ $project->tasks->count() }} tâche(s)</span></div>
    <div class="data-list">
        @forelse ($project->tasks as $task)
            <div class="data-list-row"><div class="data-list-content"><div class="data-list-main">{{ $task->title }}</div><div class="data-list-sub">{{ $task->assignee?->name ?? 'Non affectée' }} · Échéance : {{ $task->due_date?->format('d/m/Y') ?? 'Sans échéance' }}</div>@if ($task->description)<p class="task-description-preview">{{ \Illuminate\Support\Str::limit($task->description, 180) }}</p>@endif</div>
                @if (auth()->user()->hasPermission('tasks.update_status') && (auth()->user()->isSuperAdmin() || (auth()->user()->hasRole('project_manager') && $project->responsible_user_id === auth()->id()) || $task->assigned_user_id === auth()->id()))
                    <form class="inline-form" method="POST" action="{{ route('tasks.status', $task) }}">@csrf @method('PATCH')<select name="status" aria-label="État de la tâche">@foreach (\App\Support\UiLabels::taskStatuses() as $status => $label)<option value="{{ $status }}" @selected($task->status === $status)>{{ $label }}</option>@endforeach</select><button class="button button-outline button-small" type="submit">Mettre à jour</button></form>
                @else
                    <span class="stock-tag">{{ \App\Support\UiLabels::taskStatus($task->status) }}</span>
                @endif
            </div>
        @empty
            <div class="empty-state">Aucune tâche n’a encore été créée</div>
        @endforelse
    </div>
    @if (auth()->user()->hasPermission('tasks.create') && (auth()->user()->isSuperAdmin() || $project->responsible_user_id === auth()->id()))
        <section class="form-card section-spaced">
            <h2 class="section-heading">Créer une tâche</h2>
            <form method="POST" action="{{ route('tasks.store', $project) }}">@csrf
                <div class="form-grid">
                    <div class="form-field full"><label for="title">Titre</label><input id="title" name="title" value="{{ old('title') }}" required maxlength="255"></div>
                    <div class="form-field full"><label for="description">Description</label><textarea id="description" name="description">{{ old('description') }}</textarea></div>
                    <div class="form-field"><label for="assigned_user_id">Développeur affecté</label><select id="assigned_user_id" name="assigned_user_id"><option value="">Non affectée</option>@foreach ($project->developers as $developer)<option value="{{ $developer->id }}" @selected((string) old('assigned_user_id') === (string) $developer->id)>{{ $developer->name }}</option>@endforeach</select></div>
                    <div class="form-field"><label for="due_date">Échéance (jour/mois/année)</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date') }}"></div>
                </div>
                <div class="form-actions"><button class="button button-dark" type="submit">Créer la tâche</button></div>
            </form>
        </section>
    @endif
@endsection

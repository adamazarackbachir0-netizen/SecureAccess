@extends('layouts.app')

@section('title', ($project->exists ? 'Modifier' : 'Créer').' un projet | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Espace métier</p><h1 class="page-heading">{{ $project->exists ? 'Modifier le projet' : 'Créer un projet' }}</h1></div><a class="button button-outline" href="{{ $project->exists ? route('projects.show', $project) : route('projects.index') }}">Retour</a></div>
    <section class="form-card">
        <form method="POST" action="{{ $project->exists ? route('projects.update', $project) : route('projects.store') }}">
            @csrf @if ($project->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="form-field full"><label for="name">Nom du projet</label><input id="name" name="name" value="{{ old('name', $project->name) }}" required maxlength="255"></div>
                <div class="form-field full"><label for="description">Description</label><textarea id="description" name="description">{{ old('description', $project->description) }}</textarea></div>
                <div class="form-field"><label for="status">État</label><select id="status" name="status" required><option value="active" @selected(old('status', $project->status ?: 'active') === 'active')>En cours</option><option value="on_hold" @selected(old('status', $project->status) === 'on_hold')>En attente</option><option value="completed" @selected(old('status', $project->status) === 'completed')>Terminé</option></select></div>
                <div class="form-field"><label for="start_date">Date de début</label><input id="start_date" name="start_date" type="date" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}"></div>
                <div class="form-field"><label for="end_date">Date de fin</label><input id="end_date" name="end_date" type="date" value="{{ old('end_date', $project->end_date?->format('Y-m-d')) }}"></div>
            </div>
            <div class="form-actions"><button class="button button-dark" type="submit">Enregistrer</button><a class="button button-outline" href="{{ $project->exists ? route('projects.show', $project) : route('projects.index') }}">Annuler</a></div>
        </form>
    </section>
@endsection

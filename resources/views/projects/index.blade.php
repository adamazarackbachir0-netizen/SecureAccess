@extends('layouts.app')

@section('title', 'Projets | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Espace métier</p><h1 class="page-heading">Projets</h1><p class="page-description">Seuls les projets affectés ou dont vous êtes responsable sont affichés.</p></div>@if (auth()->user()->hasPermission('projects.create'))<a class="button button-dark" href="{{ route('projects.create') }}">Créer un projet</a>@endif</div>
    <div class="data-list">
        @forelse ($projects as $project)
            <a class="data-list-row data-list-link" href="{{ route('projects.show', $project) }}"><div><div class="data-list-main">{{ $project->name }}</div><div class="data-list-sub">Responsable : {{ $project->responsible->name }} · {{ $project->developers->count() }} développeur(s) · {{ $project->tasks_count }} tâche(s)</div></div><span class="stock-tag">{{ ['active' => 'En cours', 'on_hold' => 'En attente', 'completed' => 'Terminé'][$project->status] ?? $project->status }}</span></a>
        @empty
            <div class="empty-state">Aucun projet n’est affecté à votre compte.</div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $projects->links() }}</div>
@endsection

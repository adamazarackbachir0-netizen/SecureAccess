@extends('layouts.app')

@section('title', 'Rôles | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Contrôle d’accès</p><h1 class="page-heading">Rôles</h1><p class="page-description">Les rôles regroupent les permissions attribuées aux utilisateurs</p></div><a class="button button-dark" href="{{ route('roles.create') }}">Créer un rôle</a></div>
    <div class="data-list">
        @forelse ($roles as $role)
            <div class="data-list-row">
                <div class="data-list-content">
                    <div class="data-list-main">{{ $role->label }} @if ($role->is_system)<span class="stock-tag">Système</span>@endif</div>
                    <div class="data-list-sub">{{ $role->description ?: 'Rôle personnalisé' }} · {{ $role->users_count }} utilisateur(s)</div>
                    <x-technical-details>
                        <span>Identifiant technique : <code>{{ $role->name }}</code></span>
                    </x-technical-details>
                </div>
                <div class="inline-actions"><a class="button button-outline button-small" href="{{ route('roles.edit', $role) }}">Modifier</a>
                    @if (! $role->is_system && $role->users_count === 0)
                        <form method="POST" action="{{ route('roles.destroy', $role) }}" data-confirm="Supprimer ce rôle ?">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Supprimer</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="empty-state">Aucun rôle n’est configuré</div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $roles->links() }}</div>
@endsection

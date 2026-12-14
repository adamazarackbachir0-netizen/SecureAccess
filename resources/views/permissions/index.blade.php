@extends('layouts.app')

@section('title', 'Permissions | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Contrôle d’accès</p><h1 class="page-heading">Permissions</h1><p class="page-description">Les permissions sont vérifiées côté serveur avant chaque action</p></div><a class="button button-dark" href="{{ route('permissions.create') }}">Créer une permission</a></div>
    <div class="data-list">
        @forelse ($permissions as $permission)
            <div class="data-list-row">
                <div class="data-list-content">
                    <div class="data-list-main">{{ $permission->description }}</div>
                    <div class="data-list-sub">Module : {{ \App\Support\UiLabels::permissionModule($permission->module) }} · {{ $permission->roles_count }} rôle(s)</div>
                    <x-technical-details>
                        <span>Identifiant technique : <code>{{ $permission->name }}</code></span>
                        <span>Module technique : <code>{{ $permission->module }}</code></span>
                    </x-technical-details>
                </div>
                <div class="inline-actions"><a class="button button-outline button-small" href="{{ route('permissions.edit', $permission) }}">Modifier</a>
                    @if ($permission->roles_count === 0)
                        <form method="POST" action="{{ route('permissions.destroy', $permission) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Supprimer</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="empty-state">Aucune permission n’est définie</div>
        @endforelse
    </div>
@endsection

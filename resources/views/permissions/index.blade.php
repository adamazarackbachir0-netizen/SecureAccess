@extends('layouts.app')

@section('title', 'Permissions | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Contrôle d’accès</p><h1 class="page-heading">Permissions</h1><p class="page-description">Les permissions sont vérifiées côté serveur avant chaque action.</p></div><a class="button button-dark" href="{{ route('permissions.create') }}">Créer une permission</a></div>
    <div class="data-list">
        @forelse ($permissions as $permission)
            <div class="data-list-row">
                <div><div class="data-list-main">{{ $permission->name }}</div><div class="data-list-sub">{{ $permission->description }} · Module {{ $permission->module }} · {{ $permission->roles_count }} rôle(s)</div></div>
                <div class="inline-actions"><a class="button button-outline button-small" href="{{ route('permissions.edit', $permission) }}">Modifier</a>
                    @if ($permission->roles_count === 0)
                        <form method="POST" action="{{ route('permissions.destroy', $permission) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Supprimer</button></form>
                    @endif
                </div>
            </div>
        @empty
            <div class="empty-state">Aucune permission n’est définie.</div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $permissions->links() }}</div>
@endsection

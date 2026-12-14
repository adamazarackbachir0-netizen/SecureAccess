@extends('layouts.app')

@section('title', ($role->exists ? 'Modifier' : 'Créer').' un rôle | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Contrôle d’accès</p><h1 class="page-heading">{{ $role->exists ? 'Modifier un rôle' : 'Créer un rôle' }}</h1></div><a class="button button-outline" href="{{ route('roles.index') }}">Retour</a></div>
    <section class="form-card">
        <form method="POST" action="{{ $role->exists ? route('roles.update', $role) : route('roles.store') }}">
            @csrf
            @if ($role->exists) @method('PUT') @endif
            <div class="form-grid">
                @if (! $role->exists || ! $role->is_system)
                    <div class="form-field"><label for="name">Identifiant technique</label><input id="name" name="name" value="{{ old('name', $role->name) }}" pattern="[A-Za-z0-9_-]+" required></div>
                @else
                    <input type="hidden" name="name" value="{{ $role->name }}">
                @endif
                <div class="form-field {{ $role->exists && $role->is_system ? 'full' : '' }}"><label for="label">Nom affiché</label><input id="label" name="label" value="{{ old('label', $role->label) }}" required maxlength="100"></div>
                <div class="form-field full"><label for="description">Description</label><textarea id="description" name="description">{{ old('description', $role->description) }}</textarea></div>
            </div>
            @if ($role->exists && $role->is_system)
                <x-technical-details>
                    <span>Identifiant système : <code>{{ $role->name }}</code></span>
                </x-technical-details>
            @endif
            <fieldset class="permission-picker"><legend>Permissions</legend>
                @foreach ($permissions->groupBy('module') as $module => $modulePermissions)
                    <div class="permission-group"><h3>{{ \App\Support\UiLabels::permissionModule($module) }}</h3>
                        <div class="checklist">
                            @foreach ($modulePermissions as $permission)
                                <label class="check-row"><input type="checkbox" name="permissions[]" value="{{ $permission->id }}" @checked(collect(old('permissions', $role->permissions->modelKeys()))->contains(fn ($id) => (int) $id === $permission->id))><span><strong>{{ $permission->description }}</strong></span></label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </fieldset>
            <div class="form-actions"><button class="button button-dark" type="submit">Enregistrer le rôle</button><a class="button button-outline" href="{{ route('roles.index') }}">Annuler</a></div>
        </form>
    </section>
@endsection

@extends('layouts.app')

@section('title', 'Journaux de sécurité | SecureAccess')

@section('content')
    <div class="heading-row"><div><p class="eyebrow">Surveillance</p><h1 class="page-heading">Journaux d’activité</h1><p class="page-description">Historique en lecture seule des actions importantes et refus d’accès</p></div></div>
    <section class="form-card">
        <form method="GET" action="{{ route('security.logs') }}">
            <div class="form-grid">
                <div class="form-field">
                    <label for="action">Type d’action</label>
                    <select id="action" name="action">
                        <option value="">Toutes les actions</option>
                        @foreach (\App\Support\UiLabels::activityActions() as $actionKey => $actionLabel)
                            <option value="{{ $actionKey }}" @selected(($filters['action'] ?? '') === $actionKey)>{{ $actionLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-field"><label for="result">Résultat</label><select id="result" name="result"><option value="">Tous les résultats</option><option value="success" @selected(($filters['result'] ?? '') === 'success')>Succès</option><option value="denied" @selected(($filters['result'] ?? '') === 'denied')>Refusé</option></select></div>
                <div class="form-field"><label for="from">Depuis</label><input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}"></div>
                <div class="form-field"><label for="to">Jusqu’au</label><input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}"></div>
            </div>
            <div class="form-actions"><button class="button button-dark" type="submit">Filtrer</button><a class="button button-outline" href="{{ route('security.logs') }}">Réinitialiser</a></div>
        </form>
    </section>
    <div class="data-list">
        @forelse ($logs as $log)
            @php($languageLabel = \App\Support\UiLabels::languageName($log->accepted_language))
            <div class="data-list-row">
                <div class="data-list-content">
                    <div class="data-list-main">{{ $log->description }}</div>
                    <div class="data-list-sub">{{ $log->user?->name ?? 'Système / utilisateur non identifié' }} · {{ \App\Support\UiLabels::activityAction($log->action) }} · {{ $log->created_at?->format('d/m/Y H:i:s') }} · IP {{ $log->ip_address ?? 'indisponible' }}</div>
                    @if ($log->user_agent || $log->user_fingerprint || $languageLabel)
                        <div class="data-list-sub">
                            @if ($log->user_agent)
                                {{ $log->browserName() }} · {{ $log->operatingSystemName() }}
                            @endif
                            @if ($log->user_fingerprint)
                                @if (isset($log->user_fingerprint['screen_width'], $log->user_fingerprint['screen_height']))
                                    · {{ $log->user_fingerprint['screen_width'] }}×{{ $log->user_fingerprint['screen_height'] }}
                                @endif
                                @if (!empty($log->user_fingerprint['timezone']))
                                    · {{ $log->user_fingerprint['timezone'] }}
                                @endif
                                @if (isset($log->user_fingerprint['hardware_concurrency']))
                                    · {{ $log->user_fingerprint['hardware_concurrency'] }} cœurs
                                @endif
                                @if (isset($log->user_fingerprint['battery_level']))
                                    · Batterie {{ number_format($log->user_fingerprint['battery_level'] * 100) }} %
                                @endif
                            @endif
                            @if ($languageLabel)
                                · {{ $languageLabel }}
                            @endif
                        </div>
                    @endif
                    <x-technical-details>
                        <span>Événement : <code>{{ $log->action }}</code></span>
                        @if ($log->resource_type)
                            <span>Ressource : <code>{{ $log->resource_type }}{{ $log->resource_id ? '#'.$log->resource_id : '' }}</code></span>
                        @endif
                        @if ($log->accepted_language)
                            <span>En-tête langue : <code>{{ $log->accepted_language }}</code></span>
                        @endif
                        @if ($log->user_agent)
                            <span>Agent utilisateur : <code>{{ $log->user_agent }}</code></span>
                        @endif
                    </x-technical-details>
                </div>
                <span class="stock-tag {{ $log->result === 'denied' ? 'low' : '' }}">{{ \App\Support\UiLabels::activityResult($log->result) }}</span>
            </div>
        @empty
            <div class="empty-state">Aucun événement n’a été journalisé</div>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $logs->links() }}</div>
@endsection

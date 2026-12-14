@props(['label' => 'Détails techniques'])

<details class="tech-details">
    <summary>{{ $label }}</summary>
    <div class="tech-details-body">
        {{ $slot }}
    </div>
</details>

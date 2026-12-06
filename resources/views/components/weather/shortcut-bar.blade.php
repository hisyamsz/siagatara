@props([
    'locations' => collect(),
])

@php
    use App\Models\PopularLocation;

    $jabodetabekLocations = $locations->filter(
        fn ($location) => in_array($location->adm4_code, PopularLocation::JABODETABEK_ADM4_CODES, true)
    );
    $otherLocations = $locations->reject(
        fn ($location) => in_array($location->adm4_code, PopularLocation::JABODETABEK_ADM4_CODES, true)
    );

    $groups = [
        ['items' => $jabodetabekLocations, 'highlight' => true],
        ['items' => $otherLocations, 'highlight' => false],
    ];
@endphp

<div class="space-y-2.5">
    <div class="flex flex-wrap items-center gap-2">
        <p class="text-label font-semibold text-text-primary">Wilayah Populer Indonesia</p>
        @if ($jabodetabekLocations->isNotEmpty())
            <span class="inline-flex items-center rounded-sm border border-brand-primary/30 bg-brand-primary-tint px-2 py-0.5 text-telemetry font-semibold text-brand-primary">
                Jabodetabek
            </span>
        @endif
    </div>

    @foreach ($groups as $group)
        @if ($group['items']->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($group['items'] as $location)
                    @php
                        $inactiveClass = $group['highlight']
                            ? 'border-brand-primary/30 bg-brand-primary-tint/50 text-text-primary hover:border-brand-primary'
                            : 'border-border-hairline bg-bg-subtle text-text-primary hover:border-border-strong';
                    @endphp
                    <button
                        type="button"
                        @click="selectPopular('{{ $location->adm4_code }}')"
                        :class="activeAdm4 === '{{ $location->adm4_code }}'
                            ? 'border-shell-dark bg-shell-dark text-text-on-dark'
                            : '{{ $inactiveClass }}'"
                        class="inline-flex items-center gap-1.5 rounded-sm border px-2.5 py-1.5 text-label font-semibold transition-colors"
                    >
                        <span>{{ $location->label }}</span>
                        <span
                            :class="activeAdm4 === '{{ $location->adm4_code }}' ? 'text-text-on-dark-muted' : 'text-text-secondary'"
                            class="text-telemetry"
                        >{{ $location->province }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    @endforeach
</div>

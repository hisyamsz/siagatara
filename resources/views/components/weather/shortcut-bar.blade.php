@props([
    'locations' => collect(),
])

<div class="space-y-2">
    <p class="text-label font-semibold text-text-primary">Wilayah Populer Indonesia</p>
    <div class="flex flex-wrap gap-2">
        @foreach ($locations as $location)
            <button
                type="button"
                @click="selectPopular('{{ $location->adm4_code }}')"
                :class="activeAdm4 === '{{ $location->adm4_code }}'
                    ? 'border-shell-dark bg-shell-dark text-text-on-dark'
                    : 'border-border-hairline bg-bg-subtle text-text-primary hover:border-border-strong'"
                class="inline-flex items-center gap-1.5 rounded-sm border px-2.5 py-1.5 text-label font-semibold transition-colors"
            >
                <span>{{ $location->label }}</span>
                <span
                    :class="activeAdm4 === '{{ $location->adm4_code }}' ? 'text-text-on-dark-muted' : 'text-text-secondary'"
                    class="font-mono text-telemetry font-telemetry"
                >{{ $location->province }}</span>
            </button>
        @endforeach
    </div>
</div>

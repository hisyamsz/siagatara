@props([
    'categories',
    'severities',
    'selectedCategory',
    'selectedSeverity',
])

<div class="space-y-4">
    {{-- Category Chips (Dual-Encoded) --}}
    <div>
        <span class="mb-2 block text-label font-semibold text-text-primary">Kategori Kejadian</span>
        <div class="grid grid-cols-2 gap-2">
            @foreach ($categories as $category)
                <label class="cursor-pointer">
                    <input
                        type="radio"
                        name="category"
                        value="{{ $category->value }}"
                        class="peer sr-only"
                        @checked($selectedCategory === $category->value)
                        required
                    >
                    <span class="flex items-center justify-center gap-1.5 rounded-sm border border-border-hairline bg-bg-surface px-2.5 py-2 text-center text-label font-semibold text-text-primary transition-colors peer-checked:border-semantic-citizen peer-checked:bg-semantic-citizen-tint peer-checked:text-semantic-citizen hover:bg-bg-subtle">
                        @if ($category->value === 'gempa')
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M1.5 8h2.6l1.7-4.2L8.2 12l1.8-5.5L11.5 8h3" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        @elseif ($category->value === 'banjir')
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M2 10.5c1.3 0 1.8-.9 3-.9s1.7.9 3 .9 1.8-.9 3-.9 1.7.9 3 .9" stroke-linecap="round" />
                                <path d="M8 2.5s3 3.2 3 5a3 3 0 1 1-6 0c0-1.8 3-5 3-5Z" />
                            </svg>
                        @elseif ($category->value === 'angin_kencang')
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M2.5 6.5h8.2a1.8 1.8 0 1 0-1.8-1.8M2.5 9.5h10a1.8 1.8 0 1 1-1.8 1.8" stroke-linecap="round" />
                            </svg>
                        @elseif ($category->value === 'hujan_ekstrem')
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M4.2 9.5h7.6a2.1 2.1 0 0 0 .3-4.2A3.2 3.2 0 0 0 5.8 4.4a2.6 2.6 0 0 0-1.6 5.1Z" />
                                <path d="M6 11.5l-.8 2M9 11.5l-.8 2M12 11.5l-.8 2" stroke-linecap="round" />
                            </svg>
                        @else
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M2 13L7.5 4.5l3 4 3.5-2V13H2Z" stroke-linejoin="round" />
                            </svg>
                        @endif
                        <span>{{ $category->label() }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </div>

    {{-- Severity Chips (Dual-Encoded) --}}
    <div>
        <span class="mb-2 block text-label font-semibold text-text-primary">Tingkat Dampak</span>
        <div class="grid grid-cols-3 gap-2">
            @foreach ($severities as $severity)
                @php
                    $checkedStyle = match ($severity->value) {
                        'tinggi' => 'peer-checked:border-semantic-seismic peer-checked:bg-semantic-seismic-tint peer-checked:text-semantic-seismic-ink',
                        'sedang' => 'peer-checked:border-semantic-nowcast-border peer-checked:bg-semantic-nowcast-bg peer-checked:text-semantic-nowcast-ink',
                        default => 'peer-checked:border-semantic-verified peer-checked:bg-semantic-verified-tint peer-checked:text-semantic-verified-ink',
                    };
                @endphp
                <label class="cursor-pointer">
                    <input
                        type="radio"
                        name="severity"
                        value="{{ $severity->value }}"
                        class="peer sr-only"
                        @checked($selectedSeverity === $severity->value)
                        required
                    >
                    <span class="flex items-center justify-center gap-1.5 rounded-sm border border-border-hairline bg-bg-surface px-2.5 py-2 text-center text-label font-semibold text-text-primary transition-colors hover:bg-bg-subtle {{ $checkedStyle }}">
                        @if ($severity->value === 'tinggi')
                            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M8 2.2 14 13H2L8 2.2Z" stroke-linejoin="round" />
                                <path d="M8 6.3v3.2" stroke-linecap="round" />
                            </svg>
                        @elseif ($severity->value === 'sedang')
                            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <circle cx="8" cy="8" r="5.5" />
                                <path d="M8 5.2v3.3" stroke-linecap="round" />
                            </svg>
                        @else
                            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <circle cx="8" cy="8" r="5.5" />
                                <path d="m5.5 8.2 1.7 1.7 3.4-3.6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        @endif
                        <span>{{ $severity->label() }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </div>
</div>

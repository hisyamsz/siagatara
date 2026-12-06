@php
    $reportCtaHref = auth()->check() ? route('reports.create') : route('login');
@endphp

<x-layout.public-shell title="Laporan Kondisi Warga Terverifikasi | Siagatara">
    <div class="w-full space-y-5 px-4 py-5 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Laporan Kondisi Warga Terverifikasi</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Catatan dampak lapangan dari warga yang telah melalui proses verifikasi moderator Siagatara.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @auth
                    <x-ui.button variant="secondary" href="{{ route('my-reports.index') }}">
                        Laporan Saya
                    </x-ui.button>
                @endauth
                <x-ui.button variant="danger" href="{{ $reportCtaHref }}">
                    Kirim Laporan Kondisi
                </x-ui.button>
            </div>
        </div>

        <x-ui.card padding="p-4" class="space-y-4">
            <div class="space-y-2">
                <span class="block text-label font-semibold text-text-primary">Kategori Kejadian</span>
                <div class="flex flex-wrap gap-2">
                    <a
                        href="{{ route('reports.index', array_filter(['severity' => $selectedSeverity ?: null])) }}"
                        class="rounded-sm border px-2.5 py-1 text-label font-semibold transition-colors {{ $selectedCategory === '' ? 'border-semantic-citizen bg-semantic-citizen text-white' : 'border-border-hairline bg-bg-surface text-text-primary hover:bg-bg-subtle' }}"
                    >
                        Semua Kategori
                    </a>
                    @foreach ($categories as $category)
                        <a
                            href="{{ route('reports.index', array_filter(['category' => $category->value, 'severity' => $selectedSeverity ?: null])) }}"
                            class="rounded-sm border px-2.5 py-1 text-label font-semibold transition-colors {{ $selectedCategory === $category->value ? 'border-semantic-citizen bg-semantic-citizen text-white' : 'border-border-hairline bg-bg-surface text-text-primary hover:bg-bg-subtle' }}"
                        >
                            {{ $category->label() }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="space-y-2 border-t border-border-hairline pt-3">
                <span class="block text-label font-semibold text-text-primary">Tingkat Dampak</span>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap gap-2">
                        <a
                            href="{{ route('reports.index', array_filter(['category' => $selectedCategory ?: null])) }}"
                            class="rounded-sm border px-2.5 py-1 text-label font-semibold transition-colors {{ $selectedSeverity === '' ? 'border-brand-primary bg-brand-primary text-text-on-dark' : 'border-border-hairline bg-bg-surface text-text-primary hover:bg-bg-subtle' }}"
                        >
                            Semua Dampak
                        </a>
                        @foreach ($severities as $severity)
                            <a
                                href="{{ route('reports.index', array_filter(['category' => $selectedCategory ?: null, 'severity' => $severity->value])) }}"
                                class="rounded-sm border px-2.5 py-1 text-label font-semibold transition-colors {{ $selectedSeverity === $severity->value ? 'border-brand-primary bg-brand-primary text-text-on-dark' : 'border-border-hairline bg-bg-surface text-text-primary hover:bg-bg-subtle' }}"
                            >
                                {{ $severity->label() }}
                            </a>
                        @endforeach
                    </div>

                    @if ($selectedCategory !== '' || $selectedSeverity !== '')
                        <a href="{{ route('reports.index') }}" class="text-label font-semibold text-brand-primary hover:underline">
                            Reset Filter
                        </a>
                    @endif
                </div>
            </div>
        </x-ui.card>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @forelse ($reports as $report)
                <x-report.report-card :report="$report" />
            @empty
                <div class="md:col-span-2">
                    <x-ui.empty-state
                        title="Belum Ada Laporan Terverifikasi"
                        description="Tidak ada laporan warga terverifikasi yang sesuai dengan filter kategori atau tingkat dampak saat ini."
                    >
                        <x-slot:action>
                            <x-ui.button variant="danger" size="sm" href="{{ $reportCtaHref }}">
                                Kirim Laporan Kondisi
                            </x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                </div>
            @endforelse
        </div>

        @if ($reports->hasPages())
            <div class="pt-2">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
</x-layout.public-shell>

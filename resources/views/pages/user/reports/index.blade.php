<x-layout.public-shell title="Laporan Saya | Siagatara">
    <div class="mx-auto max-w-[1280px] space-y-5 px-4 py-6 sm:px-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Laporan Kondisi Saya</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Pantau status verifikasi moderator dan catatan tindak lanjut untuk setiap laporan kondisi yang Anda kirimkan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 rounded-sm border border-border-hairline bg-bg-surface px-3 py-1.5 font-mono text-label font-telemetry font-semibold text-text-primary">
                    Kuota Laporan: {{ $remainingQuota }} / {{ $maxQuota }} per Jam
                </span>
                <x-ui.button variant="danger" href="{{ route('reports.create') }}">
                    + Kirim Laporan Kondisi
                </x-ui.button>
            </div>
        </div>

        @if (session('status'))
            <x-ui.alert variant="success">
                {{ session('status') }}
            </x-ui.alert>
        @endif

        @if ($reports->isEmpty())
            <x-ui.empty-state
                title="Belum Ada Laporan Kondisi"
                description="Anda belum mengirimkan laporan kondisi lapangan. Gunakan tombol di atas untuk melaporkan dampak gempa, banjir, atau cuaca ekstrem."
            >
                <x-slot:action>
                    <x-ui.button variant="danger" size="sm" href="{{ route('reports.create') }}">
                        Kirim Laporan Kondisi
                    </x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @else
            <div class="space-y-3">
                @foreach ($reports as $report)
                    <x-report.my-report-card :report="$report" />
                @endforeach
            </div>

            @if ($reports->hasPages())
                <div class="pt-2">
                    {{ $reports->links() }}
                </div>
            @endif
        @endif
    </div>
</x-layout.public-shell>

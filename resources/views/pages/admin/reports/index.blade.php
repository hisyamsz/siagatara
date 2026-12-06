<x-layout.admin-shell title="Moderasi Laporan Warga | Siagatara">
    <div class="mx-auto max-w-[1440px] space-y-5 px-4 py-6 sm:px-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Moderasi Laporan Warga</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Periksa keakuratan koordinat dan deskripsi lapangan sebelum mempublikasikan laporan ke portal publik.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($statusCases as $statusCase)
                    <a
                        href="{{ route('admin.reports.index', ['status' => $statusCase->value]) }}"
                        class="inline-flex items-center gap-2 rounded-sm border px-3 py-1.5 text-label font-semibold transition-colors {{ $activeStatus === $statusCase ? 'border-brand-primary bg-brand-primary text-text-on-dark' : 'border-border-hairline bg-bg-surface text-text-primary hover:bg-bg-subtle' }}"
                    >
                        <span>{{ $statusCase->label() }}</span>
                        <span class="rounded-sm px-1.5 py-0.5 font-mono text-telemetry font-telemetry {{ $activeStatus === $statusCase ? 'bg-shell-dark text-text-on-dark' : 'bg-bg-subtle text-text-secondary' }}">
                            {{ $statusCounts[$statusCase->value] ?? 0 }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="danger">
                <p class="font-semibold">Moderasi gagal diproses:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5 text-label">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @if ($reports->isEmpty())
            <x-ui.empty-state
                title="Antrean {{ $activeStatus->label() }} Kosong"
                description="Tidak ada laporan warga pada tab status ini saat ini."
            />
        @else
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[380px_minmax(0,1fr)]">
                <div class="space-y-2.5 lg:max-h-[760px] lg:overflow-y-auto lg:pr-1">
                    @foreach ($reports as $report)
                        <x-report.moderation-card
                            :report="$report"
                            :active-status="$activeStatus"
                            :selected="$selectedReport && $selectedReport->id === $report->id"
                        />
                    @endforeach
                </div>

                @if ($selectedReport)
                    <x-report.moderation-inspector :report="$selectedReport" />
                @endif
            </div>
        @endif
    </div>
</x-layout.admin-shell>

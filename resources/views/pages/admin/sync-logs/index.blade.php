@php
    use App\Enums\SyncStatus;
    $hasActiveFilter = $filters['source'] !== '' || $filters['status'] !== '' || $filters['triggered_by'] !== '';
@endphp

<x-layout.admin-shell title="Log Sinkronisasi BMKG | Siagatara">
    <div class="mx-auto max-w-[1440px] space-y-5 px-4 py-6 sm:px-6">
        <div class="border-b border-border-hairline pb-4">
            <h1 class="text-headline font-semibold text-text-primary">Log Sinkronisasi BMKG</h1>
            <p class="mt-1 text-body text-text-secondary">
                Riwayat audit pengambilan data resmi BMKG, status respons HTTP, durasi proses, dan catatan kegagalan fallback.
            </p>
        </div>

        {{-- Operational Reliability Summary Strip --}}
        <x-admin.sync-logs-summary :summary="$summary" />

        {{-- Multi-Criteria Filter Bar --}}
        <section class="rounded-md border border-border-hairline bg-bg-surface p-4">
            <form method="GET" action="{{ route('admin.sync-logs.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                <div>
                    <label for="filter-source" class="block text-label font-semibold text-text-primary">Sumber BMKG</label>
                    <select
                        id="filter-source"
                        name="source"
                        class="mt-1 h-9 w-full rounded-sm border border-border-strong bg-bg-surface px-3 text-label text-text-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary-tint"
                    >
                        <option value="">Semua Sumber</option>
                        @foreach ($sourceCases as $sourceCase)
                            <option value="{{ $sourceCase->value }}" @selected($filters['source'] === $sourceCase->value)>
                                {{ $sourceCase->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-status" class="block text-label font-semibold text-text-primary">Status</label>
                    <select
                        id="filter-status"
                        name="status"
                        class="mt-1 h-9 w-full rounded-sm border border-border-strong bg-bg-surface px-3 text-label text-text-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary-tint"
                    >
                        <option value="">Semua Status</option>
                        @foreach ($statusCases as $statusCase)
                            <option value="{{ $statusCase->value }}" @selected($filters['status'] === $statusCase->value)>
                                {{ $statusCase->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-triggered-by" class="block text-label font-semibold text-text-primary">Pemicu</label>
                    <select
                        id="filter-triggered-by"
                        name="triggered_by"
                        class="mt-1 h-9 w-full rounded-sm border border-border-strong bg-bg-surface px-3 text-label text-text-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary-tint"
                    >
                        <option value="">Semua Pemicu</option>
                        @foreach ($triggerCases as $triggerCase)
                            <option value="{{ $triggerCase->value }}" @selected($filters['triggered_by'] === $triggerCase->value)>
                                {{ $triggerCase->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" class="flex-1 sm:flex-none">
                        Terapkan Filter
                    </x-ui.button>
                    @if ($hasActiveFilter)
                        <a
                            href="{{ route('admin.sync-logs.index') }}"
                            class="inline-flex h-9 items-center justify-center rounded-sm border border-border-strong bg-bg-surface px-3 text-label font-semibold text-text-primary transition-colors hover:bg-bg-subtle"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Paginated Audit Table --}}
        @if ($syncLogs->isEmpty())
            <x-ui.empty-state
                title="Belum Ada Catatan Log Sinkronisasi"
                description="{{ $hasActiveFilter ? 'Tidak ada catatan log sinkronisasi yang cocok dengan kombinasi filter yang dipilih.' : 'Belum ada aktivitas sinkronisasi BMKG yang tercatat di database.' }}"
            />
        @else
            <x-admin.sync-logs-table :sync-logs="$syncLogs" />
        @endif
    </div>
</x-layout.admin-shell>

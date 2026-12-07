@props([
    'syncLogs',
])

@php
    use App\Enums\SyncStatus;
@endphp

<section class="overflow-hidden rounded-md border border-border-hairline bg-bg-surface">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-border-hairline text-left">
            <thead class="bg-bg-subtle">
                <tr class="text-label font-semibold text-text-secondary">
                    <th scope="col" class="px-4 py-3">Waktu (WIB)</th>
                    <th scope="col" class="px-4 py-3">Sumber BMKG</th>
                    <th scope="col" class="px-4 py-3">Pemicu</th>
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3 text-right">Data</th>
                    <th scope="col" class="px-4 py-3 text-right">HTTP</th>
                    <th scope="col" class="px-4 py-3 text-right">Durasi</th>
                    <th scope="col" class="px-4 py-3">Pesan Galat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-hairline bg-bg-surface text-body">
                @foreach ($syncLogs as $syncLog)
                    <tr class="hover:bg-bg-subtle/50">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-telemetry font-telemetry text-text-secondary">
                            {{ $syncLog->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-label font-semibold text-text-primary">
                            {{ $syncLog->source->label() }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-label text-text-secondary">
                            {{ $syncLog->triggered_by->label() }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <x-ui.badge :variant="$syncLog->status === SyncStatus::Success ? 'verified' : 'rejected'">
                                {{ $syncLog->status->label() }}
                            </x-ui.badge>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-telemetry font-telemetry text-text-primary">
                            {{ $syncLog->records_synced }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-telemetry font-telemetry text-text-secondary">
                            {{ $syncLog->http_status ?? '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-telemetry font-telemetry text-text-secondary">
                            {{ $syncLog->duration_ms }} ms
                        </td>
                        <td class="max-w-xs px-4 py-3 text-label text-text-secondary">
                            @if ($syncLog->error_message)
                                <span class="block truncate font-mono text-telemetry text-semantic-seismic-ink" title="{{ $syncLog->error_message }}">
                                    {{ $syncLog->error_message }}
                                </span>
                            @else
                                <span class="font-mono text-telemetry text-text-secondary">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($syncLogs->hasPages())
        <div class="border-t border-border-hairline bg-bg-subtle px-4 py-3">
            {{ $syncLogs->links() }}
        </div>
    @endif
</section>

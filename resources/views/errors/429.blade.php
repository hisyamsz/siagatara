@php
    $retryAfterSeconds = isset($exception) ? (int) ($exception->getHeaders()['Retry-After'] ?? 0) : 0;
    $retryAfterMinutes = $retryAfterSeconds > 0 ? (int) ceil($retryAfterSeconds / 60) : null;
@endphp

<x-layout.public-shell title="Batas Pengiriman Laporan Tercapai | Siagatara">
    <div class="mx-auto max-w-2xl px-4 py-12 sm:px-6">
        <x-ui.card class="border-semantic-nowcast-border">
            <div class="space-y-4">
                <div class="flex items-center gap-2">
                    <x-ui.badge variant="nowcast">HTTP 429 · Batas Kuota</x-ui.badge>
                    <span class="font-mono text-telemetry font-telemetry text-text-secondary">Maks. 5 Laporan / Jam</span>
                </div>

                <div>
                    <h1 class="text-headline font-semibold text-text-primary">Batas Pengiriman Laporan Per Jam Tercapai</h1>
                    <p class="mt-2 text-body text-text-secondary">
                        Untuk menjaga kualitas moderasi data lapangan, setiap akun dibatasi maksimal mengirim
                        <span class="font-semibold text-text-primary">5 laporan kondisi per jam</span>.
                    </p>
                    @if ($retryAfterMinutes !== null)
                        <p class="mt-2 text-label text-text-secondary">
                            Silakan coba kembali dalam sekitar
                            <span class="font-mono font-telemetry font-semibold text-text-primary">{{ $retryAfterMinutes }} menit</span>.
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap gap-3 border-t border-border-hairline pt-4">
                    <x-ui.button variant="primary" href="{{ route('my-reports.index') }}">
                        Lihat Laporan Saya
                    </x-ui.button>
                    <x-ui.button variant="secondary" href="{{ route('reports.index') }}">
                        Daftar Laporan Terverifikasi
                    </x-ui.button>
                </div>
            </div>
        </x-ui.card>
    </div>
</x-layout.public-shell>

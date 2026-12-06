<x-layout.admin-shell title="Panel Admin | Siagatara">
    <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6">
        <x-ui.card>
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-4">
                <div>
                    <h1 class="text-headline font-semibold text-text-primary">Panel Administrasi Siagatara</h1>
                    <p class="mt-1 text-body text-text-secondary">
                        Kelola moderasi laporan warga, pantau status sinkronisasi BMKG, dan tinjau ringkasan operasional portal.
                    </p>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap gap-3">
                <x-ui.button variant="primary" href="{{ route('admin.reports.index') }}">
                    Buka Moderasi Laporan
                </x-ui.button>
                <x-ui.button variant="secondary" href="{{ route('home') }}">
                    Kembali ke Beranda
                </x-ui.button>
                <x-ui.button variant="secondary" href="{{ route('reports.index') }}">
                    Pantau Laporan Terverifikasi
                </x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layout.admin-shell>

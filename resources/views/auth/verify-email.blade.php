<x-guest-layout>
    <div class="mb-4 border-b border-border-hairline pb-4">
        <h1 class="text-headline font-semibold text-text-primary">Verifikasi Alamat Email</h1>
        <p class="mt-1 text-label font-normal text-text-secondary">
            Terima kasih telah mendaftar. Silakan klik tautan verifikasi yang telah kami kirim ke email Anda sebelum melanjutkan.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-sm border border-semantic-verified/30 bg-semantic-verified-tint px-3 py-2 text-label text-semantic-verified-ink">
            Tautan verifikasi baru telah dikirim ke alamat email Anda.
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button type="submit" variant="primary">
                Kirim Ulang Email Verifikasi
            </x-ui.button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="secondary">
                Keluar
            </x-ui.button>
        </form>
    </div>
</x-guest-layout>

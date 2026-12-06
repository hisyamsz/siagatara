@props([
    'user' => null,
    'watchedCount' => 0,
    'reportCtaHref',
])

<div
    x-show="mobileDrawerOpen"
    x-cloak
    class="border-t border-border-dark bg-shell-dark-elevated px-4 py-3 lg:hidden"
>
    <nav class="flex flex-col gap-1" aria-label="Navigasi seluler">
        <a href="{{ route('earthquakes.index') }}" class="rounded-sm px-3 py-2 text-label font-semibold text-text-on-dark hover:bg-shell-dark">
            Arsip Gempa
        </a>
        <a href="{{ route('weather-alerts.index') }}" class="rounded-sm px-3 py-2 text-label font-semibold text-text-on-dark hover:bg-shell-dark">
            Peringatan Dini
        </a>
        <a href="{{ $reportCtaHref }}" class="mt-1 rounded-sm bg-semantic-seismic px-3 py-2 text-center text-label font-semibold text-white hover:bg-semantic-seismic-ink">
            Kirim Laporan Kondisi
        </a>

        @if ($user)
            <div class="mt-2 border-t border-border-dark pt-2">
                <p class="px-3 py-1 text-label font-semibold text-text-on-dark">{{ $user->name }} ({{ $watchedCount }}/5)</p>
                <a href="{{ route('my-reports.index') }}" class="block rounded-sm px-3 py-2 text-label text-text-on-dark-muted hover:bg-shell-dark hover:text-text-on-dark">
                    Laporan Saya
                </a>
                <a href="{{ route('profile.edit') }}" class="block rounded-sm px-3 py-2 text-label text-text-on-dark-muted hover:bg-shell-dark hover:text-text-on-dark">
                    Profil Akun
                </a>
                <a href="{{ route('profile.api-tokens.index') }}" class="block rounded-sm px-3 py-2 text-label text-text-on-dark-muted hover:bg-shell-dark hover:text-text-on-dark">
                    API Token Sanctum
                </a>
                @if ($user->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="block rounded-sm px-3 py-2 text-label text-semantic-nowcast-bg hover:bg-shell-dark">
                        Panel Admin
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-sm px-3 py-2 text-left text-label text-text-on-dark-muted hover:bg-shell-dark hover:text-text-on-dark">
                        Keluar
                    </button>
                </form>
            </div>
        @else
            <div class="mt-2 flex gap-2 border-t border-border-dark pt-2">
                <a href="{{ route('login') }}" class="flex-1 rounded-sm border border-border-dark bg-shell-dark px-3 py-2 text-center text-label font-semibold text-text-on-dark">
                    Masuk
                </a>
                <a href="{{ route('register') }}" class="flex-1 rounded-sm border border-border-dark bg-shell-dark px-3 py-2 text-center text-label font-semibold text-text-on-dark-muted">
                    Daftar
                </a>
            </div>
        @endif
    </nav>
</div>

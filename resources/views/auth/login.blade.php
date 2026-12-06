<x-guest-layout>
    <div class="mb-5 border-b border-border-hairline pb-4">
        <h1 class="text-headline font-semibold text-text-primary">Masuk ke Siagatara</h1>
        <p class="mt-1 text-label font-normal text-text-secondary">
            Kelola wilayah pantauan dan kirim laporan kondisi lapangan terverifikasi.
        </p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-sm border border-semantic-verified/30 bg-semantic-verified-tint px-3 py-2 text-label text-semantic-verified-ink">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1 block text-label font-semibold text-text-primary">Alamat Email</label>
            <x-ui.input
                id="email"
                type="email"
                name="email"
                :value="old('email')"
                :invalid="$errors->has('email')"
                placeholder="nama@contoh.id"
                required
                autofocus
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

        <div>
            <label for="password" class="mb-1 block text-label font-semibold text-text-primary">Kata Sandi</label>
            <x-ui.input
                id="password"
                type="password"
                name="password"
                :invalid="$errors->has('password')"
                placeholder="Masukkan kata sandi"
                required
                autocomplete="current-password"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2 text-label font-normal text-text-secondary">
                <input id="remember_me" type="checkbox" name="remember" class="rounded-sm border-border-hairline text-brand-primary focus:ring-brand-primary/30">
                <span>Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-label font-semibold text-brand-primary hover:underline">
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        <div class="pt-1">
            <x-ui.button type="submit" variant="primary" class="w-full">
                Masuk
            </x-ui.button>
        </div>

        <p class="border-t border-border-hairline pt-4 text-center text-label font-normal text-text-secondary">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-brand-primary hover:underline">
                Daftar Akun Baru
            </a>
        </p>
    </form>
</x-guest-layout>

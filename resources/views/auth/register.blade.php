<x-guest-layout>
    <div class="mb-5 border-b border-border-hairline pb-4">
        <h1 class="text-headline font-semibold text-text-primary">Daftar Akun Siagatara</h1>
        <p class="mt-1 text-label font-normal text-text-secondary">
            Buat akun warga untuk memantau wilayah dan mengirim laporan kondisi.
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="mb-1 block text-label font-semibold text-text-primary">Nama Lengkap</label>
            <x-ui.input
                id="name"
                type="text"
                name="name"
                :value="old('name')"
                :invalid="$errors->has('name')"
                placeholder="Nama lengkap Anda"
                required
                autofocus
                autocomplete="name"
            />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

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
                placeholder="Minimal 8 karakter"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

        <div>
            <label for="password_confirmation" class="mb-1 block text-label font-semibold text-text-primary">Konfirmasi Kata Sandi</label>
            <x-ui.input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                :invalid="$errors->has('password_confirmation')"
                placeholder="Ulangi kata sandi"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

        <div class="pt-1">
            <x-ui.button type="submit" variant="primary" class="w-full">
                Daftar Sekarang
            </x-ui.button>
        </div>

        <p class="border-t border-border-hairline pt-4 text-center text-label font-normal text-text-secondary">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="font-semibold text-brand-primary hover:underline">
                Masuk di sini
            </a>
        </p>
    </form>
</x-guest-layout>

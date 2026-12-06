<x-guest-layout>
    <div class="mb-4 border-b border-border-hairline pb-4">
        <h1 class="text-headline font-semibold text-text-primary">Konfirmasi Kata Sandi</h1>
        <p class="mt-1 text-label font-normal text-text-secondary">
            Area ini dilindungi. Silakan masukkan kembali kata sandi Anda sebelum melanjutkan.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <label for="password" class="mb-1 block text-label font-semibold text-text-primary">Kata Sandi</label>
            <x-ui.input
                id="password"
                type="password"
                name="password"
                :invalid="$errors->has('password')"
                required
                autocomplete="current-password"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

        <x-ui.button type="submit" variant="primary" class="w-full">
            Konfirmasi
        </x-ui.button>
    </form>
</x-guest-layout>

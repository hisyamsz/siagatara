<x-guest-layout>
    <div class="mb-4 border-b border-border-hairline pb-4">
        <h1 class="text-headline font-semibold text-text-primary">Atur Ulang Kata Sandi</h1>
        <p class="mt-1 text-label font-normal text-text-secondary">
            Masukkan kata sandi baru untuk akun Siagatara Anda.
        </p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="mb-1 block text-label font-semibold text-text-primary">Alamat Email</label>
            <x-ui.input
                id="email"
                type="email"
                name="email"
                :value="old('email', $request->email)"
                :invalid="$errors->has('email')"
                required
                autofocus
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

        <div>
            <label for="password" class="mb-1 block text-label font-semibold text-text-primary">Kata Sandi Baru</label>
            <x-ui.input
                id="password"
                type="password"
                name="password"
                :invalid="$errors->has('password')"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

        <div>
            <label for="password_confirmation" class="mb-1 block text-label font-semibold text-text-primary">Konfirmasi Kata Sandi Baru</label>
            <x-ui.input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                :invalid="$errors->has('password_confirmation')"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

        <x-ui.button type="submit" variant="primary" class="w-full">
            Simpan Kata Sandi Baru
        </x-ui.button>
    </form>
</x-guest-layout>

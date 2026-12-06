<x-guest-layout>
    <div class="mb-4 border-b border-border-hairline pb-4">
        <h1 class="text-headline font-semibold text-text-primary">Lupa Kata Sandi</h1>
        <p class="mt-1 text-label font-normal text-text-secondary">
            Masukkan alamat email Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
        </p>
    </div>

    @if (session('status'))
        <div class="mb-4 rounded-sm border border-semantic-verified/30 bg-semantic-verified-tint px-3 py-2 text-label text-semantic-verified-ink">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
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
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-label text-semantic-seismic-ink" />
        </div>

        <x-ui.button type="submit" variant="primary" class="w-full">
            Kirim Tautan Atur Ulang
        </x-ui.button>

        <p class="border-t border-border-hairline pt-4 text-center text-label font-normal text-text-secondary">
            <a href="{{ route('login') }}" class="font-semibold text-brand-primary hover:underline">
                Kembali ke halaman masuk
            </a>
        </p>
    </form>
</x-guest-layout>

@php
    use App\Support\TelemetryFormatter;

    $createdToken = session('created_token');
@endphp

<x-app-layout title="API Token Sanctum | Siagatara">
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">API Token Sanctum</h1>
                <p class="mt-0.5 text-label font-normal text-text-secondary">
                    Kelola token Bearer personal untuk mengakses endpoint terproteksi pada REST API Siagatara.
                </p>
            </div>
            <x-ui.button variant="secondary" size="sm" href="{{ url('/docs/api') }}">
                Buka Dokumentasi OpenAPI (<span class="font-mono font-telemetry">/docs/api</span>)
            </x-ui.button>
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-5 px-4 py-6 sm:px-6">
        @include('profile.partials.profile-subnav')

        @if (session('status'))
            <x-ui.alert variant="success">
                {{ session('status') }}
            </x-ui.alert>
        @endif

        @if (is_array($createdToken) && ! empty($createdToken['plain_text']))
            @include('profile.partials.created-token-banner', ['createdToken' => $createdToken])
        @endif

        {{-- Create Token Form --}}
        <x-ui.card class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-hairline pb-3">
                <div>
                    <h2 class="text-title font-semibold text-text-primary">Buat Token API Baru</h2>
                    <p class="mt-0.5 text-label text-text-secondary">
                        Berikan nama deskriptif untuk membedakan perangkat atau skrip Anda.
                    </p>
                </div>
                <span class="rounded-sm border border-border-hairline bg-bg-subtle px-2.5 py-1 font-mono text-telemetry font-telemetry font-semibold text-text-primary">
                    {{ $tokens->count() }} / {{ $maxTokens }} Token Aktif
                </span>
            </div>

            @if ($errors->any())
                <x-ui.alert variant="danger">
                    <ul class="list-disc space-y-0.5 pl-5 text-label">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            <form method="POST" action="{{ route('profile.api-tokens.store') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="flex-1">
                    <label for="token-name" class="mb-1 block text-label font-semibold text-text-primary">
                        Nama Token
                    </label>
                    <x-ui.input
                        id="token-name"
                        name="name"
                        type="text"
                        maxlength="100"
                        :value="old('name')"
                        placeholder="Contoh: Skrip Monitoring BMKG, Aplikasi Mobile"
                        required
                    />
                </div>
                <x-ui.button type="submit" variant="primary" size="md">
                    Buat Token
                </x-ui.button>
            </form>
        </x-ui.card>

        {{-- Active Tokens List --}}
        <x-ui.card class="space-y-4">
            <div class="border-b border-border-hairline pb-3">
                <h2 class="text-title font-semibold text-text-primary">Daftar Token Aktif</h2>
            </div>

            @if ($tokens->isEmpty())
                <x-ui.empty-state
                    title="Belum Ada Token API Aktif"
                    description="Buat token Sanctum di atas apabila Anda ingin mengakses REST API Siagatara secara terprogram."
                />
            @else
                <div class="divide-y divide-border-hairline">
                    @foreach ($tokens as $token)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0 space-y-1">
                                <p class="truncate text-body font-semibold text-text-primary">{{ $token->name }}</p>
                                <div class="flex flex-wrap gap-x-4 gap-y-1 font-mono text-telemetry font-telemetry text-text-secondary">
                                    <span>Dibuat: {{ TelemetryFormatter::formatWib($token->created_at) }}</span>
                                    <span>
                                        Terakhir dipakai:
                                        {{ $token->last_used_at ? TelemetryFormatter::formatWib($token->last_used_at) : 'Belum pernah digunakan' }}
                                    </span>
                                </div>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('profile.api-tokens.destroy', $token->id) }}"
                                onsubmit="return confirm('Cabut token API ini? Klien yang menggunakan token ini akan kehilangan akses.');"
                            >
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="muted" size="sm">
                                    Cabut Token
                                </x-ui.button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>

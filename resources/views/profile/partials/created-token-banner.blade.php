@props([
    'createdToken',
])

<x-ui.card
    class="border-semantic-verified/40 bg-semantic-verified-tint/40"
    x-data="{ copied: false, token: @js($createdToken['plain_text']) }"
>
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-title font-semibold text-semantic-verified-ink">
                    Token Baru Berhasil Dibuat: {{ $createdToken['name'] ?? '' }}
                </h2>
                <p class="mt-0.5 text-label text-text-secondary">
                    Salin token ini sekarang. Demi keamanan, token polos hanya ditampilkan satu kali dan tidak dapat dilihat kembali setelah halaman dimuat ulang.
                </p>
            </div>

            <button
                type="button"
                @click="navigator.clipboard?.writeText(token); copied = true; setTimeout(() => copied = false, 2500)"
                class="inline-flex h-8 items-center rounded-sm border border-semantic-verified bg-semantic-verified px-3 text-label font-semibold text-white transition-colors hover:bg-semantic-verified-ink"
            >
                <span x-text="copied ? 'Tersalin' : 'Salin Token'">Salin Token</span>
            </button>
        </div>

        <div class="overflow-x-auto rounded-sm border border-border-hairline bg-bg-surface px-3.5 py-2.5 font-mono text-label font-telemetry text-text-primary">
            {{ $createdToken['plain_text'] }}
        </div>

        <p class="font-mono text-telemetry font-telemetry text-text-secondary">
            Contoh header: Authorization: Bearer {{ $createdToken['plain_text'] }}
        </p>
    </div>
</x-ui.card>

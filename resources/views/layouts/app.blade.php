@props([
    'title' => 'Akun Saya | Siagatara',
])

<x-layout.public-shell :title="$title">
    @isset($header)
        <div class="border-b border-border-hairline bg-bg-surface">
            <div class="mx-auto max-w-5xl px-4 py-4 sm:px-6">
                {{ $header }}
            </div>
        </div>
    @endisset

    {{ $slot }}
</x-layout.public-shell>

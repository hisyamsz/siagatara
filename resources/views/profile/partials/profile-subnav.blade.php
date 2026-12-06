<nav class="flex flex-wrap gap-2 border-b border-border-hairline pb-3" aria-label="Navigasi profil">
    <a
        href="{{ route('profile.edit') }}"
        class="rounded-sm border px-3 py-1.5 text-label font-semibold transition-colors {{ request()->routeIs('profile.edit') ? 'border-brand-primary bg-brand-primary text-text-on-dark' : 'border-border-hairline bg-bg-surface text-text-primary hover:bg-bg-subtle' }}"
    >
        Profil Akun
    </a>
    <a
        href="{{ route('profile.api-tokens.index') }}"
        class="rounded-sm border px-3 py-1.5 text-label font-semibold transition-colors {{ request()->routeIs('profile.api-tokens.*') ? 'border-brand-primary bg-brand-primary text-text-on-dark' : 'border-border-hairline bg-bg-surface text-text-primary hover:bg-bg-subtle' }}"
    >
        API Token Sanctum
    </a>
</nav>

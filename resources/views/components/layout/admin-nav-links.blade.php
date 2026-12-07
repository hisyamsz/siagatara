@props([
    'pendingCount' => 0,
])

@php
    $dashboardActive = request()->routeIs('admin.dashboard');
    $reportsActive = request()->routeIs('admin.reports.*');
    $syncLogsActive = request()->routeIs('admin.sync-logs.*');
    $usersActive = request()->routeIs('admin.users.*');
@endphp

<a
    href="{{ route('admin.dashboard') }}"
    class="flex items-center justify-between rounded-sm px-3 py-2 text-label font-semibold transition-colors {{ $dashboardActive ? 'bg-shell-dark-elevated text-text-on-dark' : 'text-text-on-dark-muted hover:bg-shell-dark-elevated/60 hover:text-text-on-dark' }}"
>
    <span>Dashboard Analitik</span>
</a>

<a
    href="{{ route('admin.reports.index') }}"
    class="flex items-center justify-between gap-2 rounded-sm px-3 py-2 text-label font-semibold transition-colors {{ $reportsActive ? 'bg-shell-dark-elevated text-text-on-dark' : 'text-text-on-dark-muted hover:bg-shell-dark-elevated/60 hover:text-text-on-dark' }}"
>
    <span>Moderasi Laporan</span>
    <span class="inline-flex min-w-[22px] items-center justify-center rounded-sm bg-semantic-nowcast px-1.5 py-0.5 font-mono text-telemetry font-telemetry font-semibold text-white">
        {{ $pendingCount }}
    </span>
</a>

<a
    href="{{ route('admin.sync-logs.index') }}"
    class="flex items-center justify-between gap-2 rounded-sm px-3 py-2 text-label font-semibold transition-colors {{ $syncLogsActive ? 'bg-shell-dark-elevated text-text-on-dark' : 'text-text-on-dark-muted hover:bg-shell-dark-elevated/60 hover:text-text-on-dark' }}"
>
    <span class="truncate">Log Sinkronisasi BMKG</span>
</a>

<a
    href="{{ route('admin.users.index') }}"
    class="flex items-center justify-between gap-2 rounded-sm px-3 py-2 text-label font-semibold transition-colors {{ $usersActive ? 'bg-shell-dark-elevated text-text-on-dark' : 'text-text-on-dark-muted hover:bg-shell-dark-elevated/60 hover:text-text-on-dark' }}"
>
    <span class="truncate">Kelola Pengguna &amp; Role</span>
</a>

<div class="my-3 border-t border-border-dark"></div>

<a
    href="{{ route('home') }}"
    class="flex items-center justify-between rounded-sm px-3 py-2 text-label font-semibold text-text-on-dark-muted transition-colors hover:bg-shell-dark-elevated/60 hover:text-text-on-dark"
>
    <span>Portal Publik (/)</span>
</a>

<a
    href="{{ url('/docs/api') }}"
    class="flex items-center justify-between rounded-sm px-3 py-2 font-mono text-telemetry font-telemetry text-text-on-dark-muted transition-colors hover:bg-shell-dark-elevated/60 hover:text-text-on-dark"
>
    <span>OpenAPI · /docs/api</span>
</a>

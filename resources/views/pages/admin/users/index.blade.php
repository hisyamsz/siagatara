<x-layout.admin-shell title="Kelola Pengguna &amp; Peran | Siagatara">
    <div
        x-data="adminUsers()"
        class="mx-auto max-w-[1440px] space-y-5 px-4 py-6 sm:px-6"
    >
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Kelola Pengguna &amp; Role</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Kelola hak akses Administrator dan Pengguna terdaftar serta pantau aktivitas akun secara aman.
                </p>
            </div>
            <div class="rounded-sm border border-border-hairline bg-bg-surface px-3 py-1.5 font-mono text-telemetry font-telemetry text-text-secondary">
                Total Akun: <span class="font-semibold text-text-primary">{{ $users->total() }}</span>
            </div>
        </div>

        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="danger">
                <ul class="list-disc space-y-0.5 pl-5 text-label">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-3 rounded-md border border-border-hairline bg-bg-surface p-4">
            <div class="min-w-[220px] flex-1">
                <label for="search" class="mb-1 block text-label font-semibold text-text-primary">Cari Nama atau Email</label>
                <x-ui.input
                    id="search"
                    name="search"
                    type="text"
                    :value="$search"
                    placeholder="Contoh: Budi atau budi@email.com"
                />
            </div>

            <div class="w-full sm:w-48">
                <label for="role" class="mb-1 block text-label font-semibold text-text-primary">Filter Peran</label>
                <select
                    id="role"
                    name="role"
                    class="h-9 w-full rounded-sm border border-border-strong bg-bg-surface px-3 text-label text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary"
                >
                    <option value="">Semua</option>
                    <option value="admin" @selected($activeRole === \App\Enums\UserRole::Admin)>Administrator</option>
                    <option value="user" @selected($activeRole === \App\Enums\UserRole::User)>Pengguna</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="primary" size="md">Terapkan Filter</x-ui.button>
                @if ($search !== '' || $activeRole !== null)
                    <x-ui.button :href="route('admin.users.index')" variant="secondary" size="md">Reset</x-ui.button>
                @endif
            </div>
        </form>

        @if ($users->isEmpty())
            <x-ui.empty-state
                title="Pengguna Tidak Ditemukan"
                description="Tidak ada akun yang cocok dengan kata kunci pencarian atau filter peran yang dipilih."
            />
        @else
            <x-admin.users-table :users="$users" />
        @endif

        <x-admin.user-role-modal />
    </div>
</x-layout.admin-shell>

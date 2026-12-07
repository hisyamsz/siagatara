@props([
    'users',
])

<div class="overflow-x-auto rounded-md border border-border-hairline bg-bg-surface">
    <table class="min-w-full divide-y divide-border-hairline text-left">
        <thead class="bg-bg-subtle">
            <tr class="text-label font-semibold text-text-secondary">
                <th scope="col" class="px-4 py-3">Pengguna</th>
                <th scope="col" class="px-4 py-3">Peran</th>
                <th scope="col" class="px-4 py-3">Aktivitas</th>
                <th scope="col" class="px-4 py-3">Terdaftar (WIB)</th>
                <th scope="col" class="px-4 py-3 text-right">Tindakan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border-hairline">
            @foreach ($users as $managedUser)
                @php
                    $isSelf = $managedUser->is(auth()->user());
                    $isTargetAdmin = $managedUser->isAdmin();
                    $nextRole = $isTargetAdmin ? \App\Enums\UserRole::User->value : \App\Enums\UserRole::Admin->value;
                    $transitionLabel = $isTargetAdmin ? 'Administrator → Pengguna' : 'Pengguna → Administrator';
                @endphp
                <tr class="hover:bg-bg-subtle/40">
                    <td class="px-4 py-3">
                        <p class="text-title font-semibold text-text-primary">{{ $managedUser->name }}</p>
                        <p class="font-mono text-telemetry font-telemetry text-text-secondary">{{ $managedUser->email }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$isTargetAdmin ? 'verified' : 'neutral'">
                            {{ $isTargetAdmin ? 'Administrator' : 'Pengguna' }}
                        </x-ui.badge>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-2 font-mono text-telemetry font-telemetry text-text-secondary">
                            <span class="rounded-sm border border-border-hairline bg-bg-subtle px-2 py-0.5">{{ $managedUser->watched_locations_count }} / 5 Pantauan</span>
                            <span class="rounded-sm border border-border-hairline bg-bg-subtle px-2 py-0.5">{{ $managedUser->citizen_reports_count }} Laporan</span>
                        </div>
                    </td>
                    <td class="px-4 py-3 font-mono text-telemetry font-telemetry text-text-secondary">
                        {{ $managedUser->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                    </td>
                    <td class="px-4 py-3 text-right">
                        @if ($isSelf)
                            <x-ui.badge variant="neutral">Akun Anda</x-ui.badge>
                        @else
                            <x-ui.button
                                type="button"
                                size="sm"
                                :variant="$isTargetAdmin ? 'secondary' : 'tint'"
                                x-on:click="openRoleModal(
                                    @js($managedUser->name),
                                    @js($managedUser->email),
                                    @js($nextRole),
                                    @js($transitionLabel),
                                    @js(route('admin.users.update-role', $managedUser))
                                )"
                            >
                                {{ $isTargetAdmin ? 'Jadikan Pengguna' : 'Jadikan Administrator' }}
                            </x-ui.button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($users->hasPages())
    <div class="rounded-md border border-border-hairline bg-bg-surface px-4 py-3">
        {{ $users->links() }}
    </div>
@endif

<div
    x-show="confirmModalOpen"
    x-cloak
    x-on:keydown.escape.window="confirmModalOpen = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-shell-dark/60 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="user-role-modal-title"
>
    <div
        x-on:click.outside="confirmModalOpen = false"
        class="w-full max-w-md rounded-md border border-border-strong bg-bg-surface p-5"
    >
        <div class="border-b border-border-hairline pb-3">
            <h2 id="user-role-modal-title" class="text-title font-semibold text-text-primary">
                Konfirmasi Perubahan Peran Pengguna
            </h2>
            <p class="mt-1 text-label font-normal text-text-secondary">
                Perubahan hak akses akan langsung berlaku pada permintaan pengguna berikutnya.
            </p>
        </div>

        <div class="mt-4 space-y-2 rounded-md border border-border-hairline bg-bg-subtle p-3 text-label font-normal text-text-primary">
            <p>
                Akun: <span class="font-semibold" x-text="targetUserName"></span>
            </p>
            <p class="font-mono text-telemetry font-telemetry text-text-secondary" x-text="targetUserEmail"></p>
            <p class="pt-1">
                Perubahan peran: <span class="font-semibold" x-text="targetRoleTransition"></span>
            </p>
        </div>

        <form method="POST" x-bind:action="targetActionUrl" class="mt-5 flex items-center justify-end gap-2">
            @csrf
            @method('PATCH')
            <input type="hidden" name="role" x-bind:value="targetNextRole">

            <x-ui.button type="button" variant="secondary" size="sm" x-on:click="confirmModalOpen = false">
                Batal
            </x-ui.button>

            <x-ui.button
                type="submit"
                size="sm"
                x-bind:class="targetNextRole === 'admin' ? 'bg-brand-primary text-text-on-dark border border-brand-primary hover:bg-shell-dark-elevated' : 'bg-semantic-seismic text-bg-surface border border-semantic-seismic hover:bg-semantic-seismic-ink'"
            >
                <span x-text="targetNextRole === 'admin' ? 'Konfirmasi Jadikan Administrator' : 'Konfirmasi Jadikan Pengguna'"></span>
            </x-ui.button>
        </form>
    </div>
</div>

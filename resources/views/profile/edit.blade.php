<x-app-layout title="Profil Akun | Siagatara">
    <x-slot name="header">
        <h1 class="text-headline font-semibold text-text-primary">Profil Akun</h1>
        <p class="mt-0.5 text-label font-normal text-text-secondary">
            Perbarui informasi akun, kata sandi, atau kelola penghapusan akun Siagatara Anda.
        </p>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-5 px-4 py-6 sm:px-6">
        @include('profile.partials.profile-subnav')

        <x-ui.card>
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </x-ui.card>
    </div>
</x-app-layout>

<x-app-layout :title="__('Profile')">
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-ink leading-tight">
            {{ __('Profile') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($managedByNexoId)
                {{-- A Nexo ID account: name, email and password live in Nexo ID.
                     No password fields for a password the person never had
                     (H-nexolinks-04), and no local copy of the email to drift. --}}
                <div class="p-4 sm:p-8 bg-surface shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.nexo-id-account')
                    </div>
                </div>
            @else
                <div class="p-4 sm:p-8 bg-surface shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>

                <div class="p-4 sm:p-8 bg-surface shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('profile.partials.update-password-form')
                    </div>
                </div>
            @endif

            <div class="p-4 sm:p-8 bg-surface shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

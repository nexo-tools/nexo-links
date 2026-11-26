{{-- Sign-in, chrome v2 (STANDARD «Login», LoginNexoIdFirstTest): «Continuar
     con Nexo ID» first and the only primary button when SSO is on
     (x-nexo-sign-in-options); the local form is its slot, and NEXO_AUTH_MODE
     decides whether it shows (local), folds under «Usar email y contraseña»
     with the cut-over date (transition — this instance until 2027-01-31) or
     disappears (sso). Before v2 the local form came first and Nexo ID was a
     secondary button under «o» (H-nexolinks-05).

     «Recordarme» only where NexoChrome::allowsRemember() says so: in
     transition and sso it is a credential Nexo ID could not revoke
     (LoginRequest asks the same before honouring it). --}}
@php($ssoFirst = \App\Support\NexoChrome::ssoSignInUrl() !== null)
<x-guest-layout :title="__('Sign in to your account')">
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- «I already have an account with another email» is waiting: the
         password sign-in below will offer to join that Nexo ID. --}}
    <x-nexo-sso.link-notice class="mb-4" />

    {{-- Back from «I already have an account with another email» (transition):
         they came to type a password, so the fold opens with the email field
         focused (nexo-sso-client v2.2). --}}
    <x-nexo-sign-in-options :password-open="\App\Services\NexoSso\NexoSsoNewAccount::awaitsPasswordSignIn(request())">
        <form method="POST" action="{{ route('login') }}" class="mt-4">
            @csrf

            <!-- Email Address -->
            <div>
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required :autofocus="! $ssoFirst || \App\Services\NexoSso\NexoSsoNewAccount::awaitsPasswordSignIn(request())" autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <!-- Password -->
            <div class="mt-4">
                <x-input-label for="password" :value="__('Password')" />

                <x-text-input id="password" class="block mt-1 w-full"
                                type="password"
                                name="password"
                                required autocomplete="current-password" />

                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            @if (\App\Support\NexoChrome::allowsRemember())
                <!-- Remember Me -->
                <div class="block mt-4">
                    <label for="remember_me" class="inline-flex min-h-11 items-center">
                        <input id="remember_me" type="checkbox" class="rounded border-control text-primary shadow-sm focus:ring-ring" name="remember">
                        <span class="ms-2 text-sm text-muted">{{ __('Remember me') }}</span>
                    </label>
                </div>
            @endif

            {{-- One violet button per screen: with Nexo ID first, this submit
                 is the ghost one. --}}
            @if ($ssoFirst)
                <button type="submit" class="nexo-btn nexo-btn--ghost mt-4 w-full">{{ __('Sign in') }}</button>
            @else
                <x-primary-button class="mt-4 w-full">
                    {{ __('Sign in') }}
                </x-primary-button>
            @endif

            @if (Route::has('password.request') && \App\Services\NexoSso\NexoAuthMode::allowsPasswordReset())
                <div class="mt-4 text-center">
                    <a class="inline-flex min-h-11 items-center underline text-sm text-muted hover:text-ink rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-ring" href="{{ route('password.request') }}">
                        {{ __('Forgot your password?') }}
                    </a>
                </div>
            @endif
        </form>
    </x-nexo-sign-in-options>
</x-guest-layout>

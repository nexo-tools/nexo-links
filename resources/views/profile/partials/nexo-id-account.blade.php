<section data-nexo-id-account>
    <header>
        <h2 class="text-lg font-medium text-ink">
            {{ __('Your account') }}
        </h2>

        <p class="mt-1 text-sm text-muted">
            {{ __('You sign in with Nexo ID. Your name, your email and your password are managed there, and :app uses the same ones.', ['app' => config('app.name')]) }}
        </p>
    </header>

    <dl class="mt-6 space-y-4">
        <div>
            <dt class="text-sm font-medium text-ink">{{ __('Name') }}</dt>
            <dd class="mt-1 text-sm text-muted">{{ $user->name }}</dd>
        </div>
        <div>
            <dt class="text-sm font-medium text-ink">{{ __('Email') }}</dt>
            <dd class="mt-1 break-all text-sm text-muted">{{ $user->email }}</dd>
        </div>
    </dl>

    <div class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2">
        <a href="{{ $nexoIdAccountUrl }}" class="nexo-btn nexo-btn--primary" data-nexo-id-account-link>
            {{ __('Your Nexo ID account') }}
        </a>
        <p class="text-xs text-muted">{{ __('What you change there shows up here the next time you sign in.') }}</p>
    </div>
</section>

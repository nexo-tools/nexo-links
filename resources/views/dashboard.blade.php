<x-app-layout :title="__('Links')">
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="font-semibold text-xl text-ink leading-tight">
                {{ __('Links') }}
            </h1>
            <a href="{{ url('/'.$page->username) }}" target="_blank" class="text-sm text-link hover:text-link-hover underline">
                {{ $page->isPublished() ? __('View my page') : __('Preview my page') }} ↗
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @php
                $flash = [
                    'link-created' => __('Link created.'),
                    'link-updated' => __('Link updated.'),
                    'link-deleted' => __('Link deleted.'),
                    'social-created' => __('Social icon added.'),
                    'social-deleted' => __('Social icon removed.'),
                    'page-published' => __('Your page is published.'),
                    'page-unpublished' => __('Your page is hidden. Visitors get "Page not found" until you publish it again.'),
                    'address-updated' => __('The address of your page changed.'),
                    'address-updated-redirecting' => __('The address of your page changed. The previous one redirects here for :days days.', ['days' => \App\Models\Page::REDIRECT_DAYS]),
                ][session('status')] ?? null;
            @endphp

            @if ($flash)
                <p class="nexo-flash" role="status">{{ $flash }}</p>
            @endif

            @php
                $publicUrl = route('page.show', $page->username);
                $published = $page->isPublished();
            @endphp

            {{-- Your page: whether it is out there and at which address, the
                 first thing on the dashboard (H-nexolinks-03). A new page starts
                 unpublished; publishing, hiding and moving it all happen here. --}}
            <section data-page-status="{{ $published ? 'published' : 'unpublished' }}"
                     aria-labelledby="page-status-title"
                     class="bg-surface shadow-sm sm:rounded-lg p-6"
                     x-data="{ editingAddress: {{ $errors->address->isNotEmpty() ? 'true' : 'false' }}, copied: false }">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="page-status-title" class="font-medium text-ink">{{ __('Your page') }}</h2>
                    @if ($published)
                        <span class="rounded bg-success-subtle px-1.5 py-0.5 text-xs font-medium text-success-subtle-fg">{{ __('Published') }}</span>
                    @else
                        <span class="rounded bg-warning-subtle px-1.5 py-0.5 text-xs font-medium text-warning-subtle-fg">{{ __('Not published') }}</span>
                    @endif
                </div>

                <p class="mt-1 text-sm text-muted">
                    @if ($published)
                        {{ __('It is online at this address: anyone with the link can see it.') }}
                    @else
                        {{ __('Only you can see it for now: visitors get "Page not found" until you publish it.') }}
                    @endif
                </p>

                <p class="mt-3 break-all text-sm font-medium text-ink" data-page-url>{{ $publicUrl }}</p>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    @unless ($published)
                        <form method="POST" action="{{ route('page.visibility') }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="published" value="1">
                            <x-primary-button>{{ __('Publish my page') }}</x-primary-button>
                        </form>
                    @endunless

                    <a href="{{ $publicUrl }}" target="_blank" class="nexo-btn nexo-btn--ghost">
                        {{ $published ? __('View my page') : __('Preview my page') }} ↗
                    </a>

                    @if ($published)
                        <button type="button" class="nexo-btn nexo-btn--ghost"
                                @click="navigator.clipboard.writeText(@js($publicUrl)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                            <span x-show="! copied">{{ __('Copy URL') }}</span>
                            <span x-show="copied" x-cloak class="text-success-subtle-fg">{{ __('Copied!') }}</span>
                        </button>
                    @endif

                    <button type="button" class="nexo-btn nexo-btn--ghost" @click="editingAddress = ! editingAddress"
                            x-bind:aria-expanded="editingAddress" aria-controls="page-address-form">
                        {{ __('Change address') }}
                    </button>

                    @if ($published)
                        <form method="POST" action="{{ route('page.visibility') }}"
                              data-confirm="{{ __('Hide your page? Visitors will get "Page not found" until you publish it again. Your links and numbers stay as they are.') }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="published" value="0">
                            <button class="inline-flex min-h-11 items-center text-sm text-muted underline hover:text-ink">{{ __('Hide my page') }}</button>
                        </form>
                    @endif
                </div>

                <form id="page-address-form" method="POST" action="{{ route('page.address') }}"
                      x-show="editingAddress" x-cloak class="mt-4 space-y-3 border-t border-line pt-4"
                      @if ($published)
                          data-confirm="{{ __('Change the address of your page? The current one only keeps redirecting for :days days.', ['days' => \App\Models\Page::REDIRECT_DAYS]) }}"
                      @endif
                      >
                    @csrf
                    @method('PATCH')
                    <div>
                        <x-input-label for="username" :value="__('New address')" />
                        <div class="mt-1 flex flex-wrap items-center gap-x-1 gap-y-2">
                            <span class="text-sm text-muted">{{ preg_replace('#^https?://#', '', url('/')) }}/</span>
                            <x-text-input id="username" name="username" type="text" class="block w-full min-w-0 flex-1 sm:max-w-xs"
                                          :value="old('username', $page->username)" required minlength="3" maxlength="30"
                                          autocomplete="off" autocapitalize="none" spellcheck="false"
                                          aria-describedby="username-hint" />
                        </div>
                        <p id="username-hint" class="mt-1 text-xs text-muted">{{ __('3 to 30 characters: lowercase letters, numbers, hyphens and underscores.') }}</p>
                        <x-input-error :messages="$errors->address->get('username')" class="mt-2" />
                    </div>

                    @if ($published)
                        <p class="nexo-flash nexo-flash--warning" data-address-warning>
                            {{ __('The current address stops working: for :days days it redirects to the new one, and after that it is gone. Update the links and QR codes you already shared.', ['days' => \App\Models\Page::REDIRECT_DAYS]) }}
                        </p>
                    @else
                        <p class="text-sm text-muted">{{ __('Your page is not published yet, so nobody has this address: you can change it freely.') }}</p>
                    @endif

                    <div class="flex items-center gap-4">
                        <x-primary-button>{{ __('Change address') }}</x-primary-button>
                        <button type="button" @click="editingAddress = false" class="text-sm text-muted hover:text-ink">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </section>

            @if ($openReportsCount > 0)
                <div class="nexo-flash nexo-flash--warning" role="status">
                    <p>
                        {{ trans_choice('You have :count open report.|You have :count open reports.', $openReportsCount, ['count' => $openReportsCount]) }}
                        <a href="{{ route('reports.index') }}" class="font-medium underline hover:no-underline">{{ __('Review reports') }}</a>
                    </p>
                </div>
            @endif


            <!-- Add link -->
            <div class="bg-surface shadow-sm sm:rounded-lg p-6" x-data="{ open: {{ $errors->hasAny(['title', 'url']) && ! old('editing') ? 'true' : 'false' }} }">
                <button type="button" x-show="! open" @click="open = true" x-bind:aria-expanded="open" class="w-full text-center text-sm font-medium text-link hover:text-link-hover">
                    + {{ __('Add link') }}
                </button>

                <form method="POST" action="{{ route('links.store') }}" x-show="open" x-cloak class="space-y-4"
                      x-data="{ sending: false }" @submit="sending = true">
                    @csrf
                    <div>
                        <x-input-label for="title" :value="__('Title')" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" required maxlength="120" />
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>
                    <div x-data="{ wa: false, code: '+54', phone: '', message: '' }">
                        <x-input-label for="url" :value="__('URL')" />
                        <x-text-input id="url" name="url" type="text" class="mt-1 block w-full" :value="old('url')" required maxlength="2048" placeholder="https://…" />
                        <x-input-error :messages="$errors->get('url')" class="mt-2" />

                        <button type="button" @click="wa = ! wa" class="mt-2 text-sm text-success-subtle-fg hover:underline">
                            {{ __('Build a WhatsApp link') }}
                        </button>

                        <div x-show="wa" x-cloak class="mt-2 space-y-2 rounded-md bg-success-subtle p-3">
                            <div class="flex flex-wrap gap-2">
                                <select x-model="code" aria-label="{{ __('Country code') }}" class="rounded-md border-control bg-surface text-ink text-sm shadow-sm focus:border-primary focus:ring-ring">
                                    @foreach ($phonePrefixes as $prefixCode => $prefixLabel)
                                        <option value="{{ $prefixCode }}">{{ $prefixLabel }}</option>
                                    @endforeach
                                </select>
                                <input type="text" x-model="phone" inputmode="numeric" placeholder="{{ __('1122334455') }}"
                                       aria-label="{{ __('Phone number') }}"
                                       class="block flex-1 min-w-32 rounded-md border-control bg-surface text-ink text-sm shadow-sm focus:border-primary focus:ring-ring">
                                <input type="text" x-model="message" placeholder="{{ __('Prefilled message (optional)') }}"
                                       aria-label="{{ __('Prefilled message (optional)') }}"
                                       class="block w-full rounded-md border-control bg-surface text-ink text-sm shadow-sm focus:border-primary focus:ring-ring">
                            </div>
                            <button type="button"
                                    @click="$el.closest('form').querySelector('#url').value = 'https://wa.me/' + (code + phone).replace(/[^0-9]/g, '') + (message ? '?text=' + encodeURIComponent(message) : ''); wa = false"
                                    class="rounded-md bg-success px-3 py-1.5 text-sm font-medium text-success-fg hover:brightness-110">
                                {{ __('Use this link') }}
                            </button>
                        </div>
                    </div>

                    @include('links.fields')

                    <div class="flex items-center gap-4">
                        <x-primary-button x-bind:disabled="sending" x-bind:aria-busy="sending">{{ __('Save') }}</x-primary-button>
                        <button type="button" @click="open = false" class="text-sm text-muted hover:text-ink">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>

            <!-- Links list -->
            @if ($links->isEmpty())
                <div class="bg-surface shadow-sm sm:rounded-lg p-6 text-center text-muted">
                    {{ __('No links yet. Add your first one!') }}
                </div>
            @else
                <ul id="links-list" data-reorder-url="{{ route('links.reorder') }}" class="space-y-3">
                    @foreach ($links as $link)
                        <li data-link-id="{{ $link->id }}" class="bg-surface shadow-sm sm:rounded-lg p-4" x-data="{ editing: {{ $errors->hasAny(['title', 'url']) && old('editing') == $link->id ? 'true' : 'false' }} }">
                            {{-- On a phone the actions take their own line under the title: side by
                                 side they left the title 2–12 characters wide («Mi s…», «http…»),
                                 so links could not be told apart (usability pass, F3 2026-11-26). --}}
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <button type="button" data-drag-handle class="cursor-grab text-muted hover:text-ink touch-none" aria-label="{{ __('Drag to reorder') }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M7 4a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm0 6a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm-1 7a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm9-13a1 1 0 1 1-2 0 1 1 0 0 1 2 0Zm-1 7a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm1 5a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z"/>
                                    </svg>
                                </button>

                                <div class="flex-1 min-w-0">
                                    <p class="font-medium text-ink truncate">
                                        @if ($link->is_highlighted)
                                            <span class="text-warning-subtle-fg" title="{{ __('Highlighted') }}">★</span>
                                        @endif
                                        {{ $link->title }}
                                        @unless ($link->is_visible)
                                            <span class="ms-1 inline-block rounded bg-bg-subtle px-1.5 py-0.5 text-xs text-muted">{{ __('Hidden') }}</span>
                                        @endunless
                                        @if ($link->starts_at?->isFuture())
                                            <span class="ms-1 inline-block rounded bg-primary-subtle px-1.5 py-0.5 text-xs text-primary-subtle-fg" title="{{ $link->starts_at }}">{{ __('Scheduled') }}</span>
                                        @endif
                                        @if ($link->ends_at?->isPast())
                                            <span class="ms-1 inline-block rounded bg-warning-subtle px-1.5 py-0.5 text-xs text-warning-subtle-fg" title="{{ $link->ends_at }}">{{ __('Expired') }}</span>
                                        @endif
                                    </p>
                                    <p class="text-sm text-muted truncate">{{ $link->url }}</p>
                                </div>

                                <div class="flex w-full shrink-0 items-center gap-3 ps-8 sm:w-auto sm:gap-2 sm:ps-0" data-link-actions>
                                    <span class="text-sm text-muted tabular-nums">{{ trans_choice(':count click|:count clicks', $link->clicks_count) }}</span>

                                    <form method="POST" action="{{ route('links.update', $link) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_visible" value="{{ $link->is_visible ? 0 : 1 }}">
                                        <button class="inline-flex min-h-11 items-center text-sm text-muted underline hover:text-ink">
                                            {{ $link->is_visible ? __('Hide') : __('Show') }}
                                        </button>
                                    </form>

                                    <button type="button" @click="editing = ! editing" x-bind:aria-expanded="editing" class="inline-flex min-h-11 items-center text-sm text-muted underline hover:text-ink">{{ __('Edit') }}</button>

                                    <form method="POST" action="{{ route('links.destroy', $link) }}" data-confirm="{{ __('Delete this link?') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="inline-flex min-h-11 items-center text-sm text-danger underline hover:no-underline">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('links.update', $link) }}" x-show="editing" x-cloak class="mt-4 space-y-4 border-t border-line pt-4">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="editing" value="{{ $link->id }}">
                                <div>
                                    <x-input-label :for="'title-'.$link->id" :value="__('Title')" />
                                    <x-text-input :id="'title-'.$link->id" name="title" type="text" class="mt-1 block w-full" :value="old('editing') == $link->id ? old('title') : $link->title" required maxlength="120" />
                                </div>
                                <div>
                                    <x-input-label :for="'url-'.$link->id" :value="__('URL')" />
                                    <x-text-input :id="'url-'.$link->id" name="url" type="text" class="mt-1 block w-full" :value="old('editing') == $link->id ? old('url') : $link->url" required maxlength="2048" />
                                </div>

                                @include('links.fields', ['link' => $link])

                                <div class="flex items-center gap-4">
                                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                                    <button type="button" @click="editing = false" class="text-sm text-muted hover:text-ink">{{ __('Cancel') }}</button>
                                </div>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif

            <!-- Social icons -->
            <div class="bg-surface shadow-sm sm:rounded-lg p-6">
                <h3 class="font-medium text-ink">{{ __('Social icons') }}</h3>
                <p class="mt-1 text-sm text-muted">{{ __('Shown as icons at the bottom of your page. Prefer a big button? Add it as a regular link instead.') }}</p>

                @if ($socialLinks->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-3">
                        @foreach ($socialLinks as $social)
                            <li class="flex items-center gap-2 rounded-full border border-line py-1 ps-3 pe-1">
                                <span class="text-sm text-ink">{{ $social->label() }}</span>
                                <span class="text-sm text-muted max-w-32 truncate">{{ $social->value }}</span>
                                <form method="POST" action="{{ route('socials.destroy', $social) }}" data-confirm="{{ __('Remove this social icon?') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="flex h-6 w-6 items-center justify-center rounded-full text-muted hover:bg-danger-subtle hover:text-danger-subtle-fg" aria-label="{{ __('Remove :platform', ['platform' => $social->label()]) }}">×</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <form method="POST" action="{{ route('socials.store') }}" class="mt-4 flex flex-wrap items-start gap-3"
                      @submit="sending = true"
                      x-data="{
                          sending: false,
                          platform: '{{ old('platform', 'instagram') }}',
                          code: '+54',
                          national: '',
                          meta: {{ Js::from($socialMeta) }},
                          get isPhone() { return this.meta[this.platform].type === 'phone' },
                          get prefix() { return this.meta[this.platform].prefix },
                          get phoneValue() { return this.code + this.national.replace(/[^0-9]/g, '') },
                      }">
                    @csrf
                    <select name="platform" x-model="platform" aria-label="{{ __('Platform') }}" class="rounded-md border-control bg-surface text-ink text-sm shadow-sm focus:border-primary focus:ring-ring">
                        @foreach ($socialPlatforms as $key => $platform)
                            <option value="{{ $key }}" @selected(old('platform') === $key)>{{ \App\Models\SocialLink::platformLabel($key) }}</option>
                        @endforeach
                    </select>

                    <div class="flex-1 min-w-48">
                        <!-- Handle / email / URL -->
                        <div x-show="! isPhone" class="flex items-center gap-1">
                            <span x-show="prefix" x-text="prefix" class="text-sm text-muted"></span>
                            <x-text-input name="value" type="text" class="block w-full text-sm" :value="old('value')"
                                          x-bind:disabled="isPhone" aria-label="{{ __('Your handle, email or URL') }}"
                                          placeholder="{{ __('Your handle, email or URL') }}" required />
                        </div>

                        <!-- Phone with country selector -->
                        <div x-show="isPhone" x-cloak class="flex items-center gap-2">
                            <select x-model="code" x-bind:disabled="! isPhone" aria-label="{{ __('Country code') }}" class="rounded-md border-control bg-surface text-ink text-sm shadow-sm focus:border-primary focus:ring-ring">
                                @foreach ($phonePrefixes as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="text" x-model="national" inputmode="numeric" placeholder="{{ __('1122334455') }}"
                                   aria-label="{{ __('Phone number') }}"
                                   class="block w-full rounded-md border-control bg-surface text-ink text-sm shadow-sm focus:border-primary focus:ring-ring">
                            <input type="hidden" name="value" x-bind:value="phoneValue" x-bind:disabled="! isPhone">
                        </div>

                        <x-input-error :messages="$errors->get('platform')" class="mt-1" />
                        <x-input-error :messages="$errors->get('value')" class="mt-1" />
                    </div>
                    <x-primary-button x-bind:disabled="sending" x-bind:aria-busy="sending">{{ __('Add') }}</x-primary-button>
                </form>
            </div>

            <!-- Share -->
            <div class="bg-surface shadow-sm sm:rounded-lg p-6">
                <h3 class="font-medium text-ink">{{ __('Share your page') }}</h3>
                @unless ($published)
                    <p class="mt-1 text-sm text-warning-subtle-fg" data-share-unpublished>{{ __('Publish your page first: until then, this address and the QR code lead to "Page not found".') }}</p>
                @endunless

                <div class="mt-4 flex flex-wrap items-center gap-6">
                    <img src="{{ route('qr.show') }}" alt="{{ __('QR code that opens your page') }}"
                         class="h-32 w-32 rounded-lg border border-line" width="128" height="128">

                    <div class="space-y-3" x-data="{ copied: false }">
                        <p class="text-sm text-muted break-all">{{ route('page.show', $page->username) }}</p>

                        <div class="flex flex-wrap gap-3">
                            <button type="button"
                                    @click="navigator.clipboard.writeText('{{ route('page.show', $page->username) }}').then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                                    class="rounded-md bg-bg-subtle px-3 py-1.5 text-sm font-medium text-ink hover:bg-line">
                                <span x-show="! copied">{{ __('Copy URL') }}</span>
                                <span x-show="copied" x-cloak class="text-success-subtle-fg">{{ __('Copied!') }}</span>
                            </button>

                            <a href="{{ route('qr.show', ['download' => 1]) }}"
                               class="rounded-md bg-bg-subtle px-3 py-1.5 text-sm font-medium text-ink hover:bg-line">
                                {{ __('Download QR (SVG)') }}
                            </a>
                        </div>

                        <p class="text-xs text-muted">{{ __('Print it, add it to a business card or a story — it always points to your page.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

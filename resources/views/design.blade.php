<x-app-layout :title="__('Design')">
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="font-semibold text-xl text-ink leading-tight">
                {{ __('Design') }}
            </h1>
            <a href="{{ url('/'.$page->username) }}" target="_blank" class="text-sm text-primary hover:text-primary-hover underline">
                {{ $page->isPublished() ? __('View my page') : __('Preview my page') }} ↗
            </a>
        </div>
    </x-slot>

    @php
        // The form's starting point, old() first so a failed save keeps what the
        // person had typed — and counts as unsaved (it is).
        $editor = [
            'bio' => (string) old('bio', $page->bio),
            'theme' => old('theme', $page->theme),
            'backgroundType' => old('background_type', $page->background_type),
            'backgroundStart' => old('background_start', $page->background_start ?? config('nexo.themes.default.from')),
            'backgroundEnd' => old('background_end', $page->background_end ?? config('nexo.themes.default.to')),
            'removeAvatar' => (bool) old('remove_avatar', false),
            'removeBanner' => (bool) old('remove_banner', false),
            'currentAvatar' => $page->avatar_path ? Storage::url($page->avatar_path) : null,
            'currentBanner' => $page->banner_path ? Storage::url($page->banner_path) : null,
            'themes' => $themes,
            'username' => $page->username,
            'links' => $previewLinks,
            'dirty' => $errors->any(),
        ];
    @endphp

    <div class="py-12">
        <form method="POST" action="{{ route('design.update') }}" enctype="multipart/form-data"
              x-data="designEditor(@js($editor))"
              @submit="submit()"
              data-unsaved-guard
              class="max-w-5xl mx-auto sm:px-6 lg:px-8 lg:grid lg:grid-cols-[minmax(0,1fr)_18rem] lg:items-start lg:gap-8">
            @csrf
            @method('PATCH')

            {{-- Live preview. Second column on a wide screen, where it stays in
                 view while you scroll the form; behind a toggle on a phone, where
                 it would otherwise push the whole form down. --}}
            <aside class="mb-6 px-4 sm:px-0 lg:order-2 lg:mb-0 lg:sticky lg:top-6" aria-labelledby="design-preview-title">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="design-preview-title" class="text-sm font-medium text-ink">{{ __('Preview') }}</h2>
                    <button type="button" class="nexo-btn nexo-btn--ghost nexo-btn--sm lg:hidden"
                            @click="previewOpen = ! previewOpen" x-bind:aria-expanded="previewOpen" aria-controls="design-preview">
                        <span x-show="! previewOpen">{{ __('Show preview') }}</span>
                        <span x-show="previewOpen" x-cloak>{{ __('Hide preview') }}</span>
                    </button>
                </div>

                <div id="design-preview" data-design-preview
                     class="mt-3 hidden lg:block" x-bind:class="previewOpen && '!block'">
                    <div class="overflow-hidden rounded-3xl border border-line shadow-sm"
                         x-bind:class="customBackground ? '' : 'bg-bg-subtle text-ink'"
                         x-bind:style="backgroundStyle">
                        <div class="px-4 pb-6" x-bind:class="bannerUrl ? 'pt-3' : 'pt-8'">
                            <template x-if="bannerUrl">
                                <img x-bind:src="bannerUrl" alt="" class="h-20 w-full rounded-2xl object-cover">
                            </template>

                            <div class="relative z-10 mx-auto flex h-16 w-16 items-center justify-center rounded-full p-0.5"
                                 x-bind:class="bannerUrl && '-mt-8'" x-bind:style="accentStyle">
                                <template x-if="avatarUrl">
                                    <img x-bind:src="avatarUrl" alt="" class="h-full w-full rounded-full object-cover">
                                </template>
                                <template x-if="! avatarUrl">
                                    <div class="flex h-full w-full items-center justify-center rounded-full text-xl font-bold uppercase"
                                         x-bind:class="customBackground ? '' : 'bg-bg-subtle'"
                                         x-bind:style="initialStyle" x-text="username.charAt(0)"></div>
                                </template>
                            </div>

                            <p class="mt-3 text-center font-bold" x-text="'@' + username"></p>
                            <p class="mx-auto mt-1 max-w-[14rem] break-words text-center text-sm opacity-75" x-show="bio.trim() !== ''" x-text="bio"></p>

                            <ul class="mt-5 space-y-2">
                                <template x-for="(link, index) in links" x-bind:key="index">
                                    <li class="truncate rounded-xl px-3 py-2 text-center text-sm font-medium shadow-sm"
                                        x-bind:class="link.highlighted || customBackground ? '' : 'border border-line bg-surface text-ink'"
                                        x-bind:style="link.highlighted ? accentStyle + '; color: white' : cardStyle"
                                        x-text="link.title"></li>
                                </template>
                            </ul>
                            <p class="mt-5 text-center text-sm opacity-60" x-show="links.length === 0">{{ __('Nothing here yet.') }}</p>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ __('A sketch of your page with the changes you have not saved yet.') }}</p>
                </div>
            </aside>

            <div class="space-y-6 lg:order-1">
                @if (session('status') === 'design-updated')
                    <p class="nexo-flash" role="status">{{ __('Design updated.') }}</p>
                @endif

                <!-- Page header (not the account "Profile": this is what visitors see on top) -->
                <div class="bg-surface shadow-sm sm:rounded-lg p-6 space-y-4">
                    <h3 class="font-medium text-ink">{{ __('Page header') }}</h3>

                    <div>
                        <x-input-label for="bio" :value="__('Bio')" />
                        <textarea id="bio" name="bio" rows="2" maxlength="160" x-model="bio"
                                  class="mt-1 block w-full rounded-md border-control bg-bg text-ink shadow-sm focus:border-primary focus:ring-ring">{{ old('bio', $page->bio) }}</textarea>
                        <x-input-error :messages="$errors->get('bio')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="avatar" :value="__('Avatar')" />
                        @if ($page->avatar_path)
                            <div class="mt-2 flex items-center gap-4">
                                <img src="{{ Storage::url($page->avatar_path) }}" alt="" class="h-16 w-16 rounded-full object-cover">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_avatar" value="1" x-model="removeAvatar" class="rounded border-control text-danger focus:ring-danger">
                                    {{ __('Remove avatar') }}
                                </label>
                            </div>
                        @endif
                        <input id="avatar" type="file" name="avatar" accept="image/*" @change="pickImage('avatar', $event)" class="mt-2 block w-full text-sm text-muted file:me-4 file:rounded-md file:border-0 file:bg-primary-subtle file:px-3 file:py-1.5 file:text-primary-subtle-fg">
                        <x-input-error :messages="$errors->get('avatar')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="banner" :value="__('Banner')" />
                        @if ($page->banner_path)
                            <div class="mt-2 space-y-2">
                                <img src="{{ Storage::url($page->banner_path) }}" alt="" class="h-24 w-full rounded-lg object-cover">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_banner" value="1" x-model="removeBanner" class="rounded border-control text-danger focus:ring-danger">
                                    {{ __('Remove banner') }}
                                </label>
                            </div>
                        @endif
                        <input id="banner" type="file" name="banner" accept="image/*" @change="pickImage('banner', $event)" class="mt-2 block w-full text-sm text-muted file:me-4 file:rounded-md file:border-0 file:bg-primary-subtle file:px-3 file:py-1.5 file:text-primary-subtle-fg">
                        <x-input-error :messages="$errors->get('banner')" class="mt-2" />
                    </div>
                </div>

                <!-- Theme -->
                <div class="bg-surface shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-medium text-ink">{{ __('Accent palette') }}</h3>
                    <p class="mt-1 text-sm text-muted">{{ __('Used for your avatar ring and highlighted links.') }}</p>

                    <div class="mt-4 flex flex-wrap gap-4">
                        @foreach ($themes as $key => $theme)
                            <label class="flex cursor-pointer flex-col items-center gap-1">
                                <input type="radio" name="theme" value="{{ $key }}" x-model="theme" class="peer sr-only"
                                       @checked(old('theme', $page->theme) === $key)>
                                <span class="h-10 w-10 rounded-full ring-2 ring-transparent ring-offset-2 peer-checked:ring-ring peer-focus-visible:ring-ring"
                                      style="background-image: linear-gradient(135deg, {{ $theme['from'] }}, {{ $theme['to'] }})"></span>
                                <span class="text-xs text-muted">{{ $theme['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('theme')" class="mt-2" />
                </div>

                <!-- Background -->
                <div class="bg-surface shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-medium text-ink">{{ __('Background') }}</h3>

                    <div class="mt-4 flex flex-wrap gap-6">
                        @foreach (['default' => __('Default'), 'solid' => __('Solid color'), 'gradient' => __('Gradient')] as $value => $label)
                            <label class="flex items-center gap-2 text-sm text-ink">
                                <input type="radio" name="background_type" value="{{ $value }}" x-model="backgroundType"
                                       class="border-control text-primary focus:ring-ring">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>

                    <div class="mt-4 flex flex-wrap gap-6" x-show="backgroundType !== 'default'" x-cloak>
                        <div>
                            <x-input-label for="background_start" :value="__('Color')" />
                            <input id="background_start" type="color" name="background_start" x-model="backgroundStart"
                                   value="{{ $editor['backgroundStart'] }}"
                                   class="mt-1 h-10 w-16 cursor-pointer rounded border border-control">
                            <x-input-error :messages="$errors->get('background_start')" class="mt-2" />
                        </div>
                        <div x-show="backgroundType === 'gradient'" x-cloak>
                            <x-input-label for="background_end" :value="__('To')" />
                            <input id="background_end" type="color" name="background_end" x-model="backgroundEnd"
                                   value="{{ $editor['backgroundEnd'] }}"
                                   class="mt-1 h-10 w-16 cursor-pointer rounded border border-control">
                            <x-input-error :messages="$errors->get('background_end')" class="mt-2" />
                        </div>
                    </div>
                </div>

                {{-- Save bar. Sticks to the bottom of the screen while there are
                     unsaved changes, so they cannot scroll out of mind. Edge to
                     edge on a phone like the cards above it: the form has no side
                     padding there, so a negative margin pushed the bar 16px past
                     both edges of the screen (the page scrolled sideways). --}}
                <div class="sticky bottom-0 z-10 border-t border-line bg-surface px-4 py-3 sm:rounded-lg sm:border sm:shadow-sm"
                     data-save-bar>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <x-primary-button x-bind:disabled="sending" x-bind:aria-busy="sending">{{ __('Save') }}</x-primary-button>
                        <p class="text-sm text-warning-subtle-fg" role="status" x-show="dirty" x-cloak data-unsaved-notice>
                            {{ __('You have unsaved changes.') }}
                        </p>
                        <button type="button" class="text-sm text-muted underline hover:text-ink" x-show="dirty" x-cloak @click="discard()">
                            {{ __('Discard changes') }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>

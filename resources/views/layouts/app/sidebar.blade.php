@php
    $routeName = request()->route()?->getName();
    $titleKey = $routeName ? (config('navigation.titles')[$routeName] ?? null) : null;
    $title = $title ?? ($titleKey ? __($titleKey) : config('app.name'));
    $direction = in_array(app()->getLocale(), config('property.rtl_locales', []), true) ? 'rtl' : 'ltr';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $direction }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-3 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-zinc-900 focus:shadow-lg dark:focus:bg-zinc-700 dark:focus:text-white"
        >
            {{ __('common.skip_to_content') }}
        </a>

        <flux:sidebar sticky collapsible class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @foreach (config('navigation.groups') as $group)
                    <flux:sidebar.group :heading="__($group['label'])" class="grid">
                        @foreach ($group['items'] as $item)
                            @if (Route::has($item['route']))
                                <flux:sidebar.item
                                    :icon="$item['icon']"
                                    :href="route($item['route'])"
                                    :current="request()->routeIs($item['match'])"
                                    wire:navigate
                                >
                                    {{ __($item['label']) }}
                                </flux:sidebar.item>
                            @else
                                <flux:sidebar.item
                                    as="button"
                                    disabled
                                    :icon="$item['icon']"
                                    :tooltip="__('navigation.coming_soon')"
                                    :badge="__('navigation.soon')"
                                    class="cursor-not-allowed opacity-50"
                                >
                                    {{ __($item['label']) }}
                                </flux:sidebar.item>
                            @endif
                        @endforeach
                    </flux:sidebar.group>
                @endforeach
            </flux:sidebar.nav>

            <flux:spacer />
        </flux:sidebar>

        <flux:header class="border-b border-zinc-200 bg-white px-4 lg:px-6 dark:border-zinc-700 dark:bg-zinc-800">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:sidebar.toggle class="max-lg:hidden" icon="bars-3" aria-label="{{ __('common.toggle_sidebar') }}" />

            <div class="ms-2 min-w-0">
                <flux:heading size="lg" class="truncate">{{ $title }}</flux:heading>
                <flux:text class="hidden text-xs sm:block">{{ now()->translatedFormat('F Y') }}</flux:text>
            </div>

            <flux:spacer />

            <x-user-menu />
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>

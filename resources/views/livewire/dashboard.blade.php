<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <flux:heading size="xl">{{ __('dashboard.welcome', ['name' => auth()->user()->name]) }}</flux:heading>
            <flux:text class="mt-2 max-w-2xl">{{ __('dashboard.intro') }}</flux:text>
        </div>

        <flux:badge color="green" icon="check-circle">{{ __('dashboard.ready') }}</flux:badge>
    </div>

    <flux:card class="p-6">
        <div class="flex items-start gap-4">
            <div class="rounded-lg bg-zinc-100 p-2.5 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300">
                <flux:icon.building-office-2 class="size-5" />
            </div>

            <div>
                <flux:heading>{{ __('dashboard.empty_heading') }}</flux:heading>
                <flux:text class="mt-1 max-w-2xl">{{ __('dashboard.empty_description') }}</flux:text>
            </div>
        </div>
    </flux:card>

    <section>
        <flux:heading size="lg">{{ __('dashboard.status_heading') }}</flux:heading>
        <flux:text class="mt-1">{{ __('dashboard.status_description') }}</flux:text>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($status as $item)
                <flux:card class="p-4" wire:key="status-{{ $item['label'] }}">
                    <flux:text class="text-xs font-medium uppercase tracking-wide">{{ __($item['label']) }}</flux:text>
                    <flux:text class="mt-1 font-medium text-zinc-900 dark:text-white">{{ $item['value'] }}</flux:text>
                </flux:card>
            @endforeach
        </div>
    </section>

    <flux:card class="p-6">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <flux:heading>{{ __('dashboard.account_heading') }}</flux:heading>
                <flux:text class="mt-1">{{ __('dashboard.account_description') }}</flux:text>
            </div>

            <div class="flex flex-wrap gap-2">
                <flux:button :href="route('profile.edit')" wire:navigate icon="user-circle">
                    {{ __('dashboard.edit_profile') }}
                </flux:button>

                <flux:button :href="route('security.edit')" wire:navigate icon="shield-check" variant="ghost">
                    {{ __('common.security') }}
                </flux:button>
            </div>
        </div>
    </flux:card>
</div>

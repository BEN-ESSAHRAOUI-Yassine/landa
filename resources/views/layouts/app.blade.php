<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        <main id="main-content" tabindex="-1">
            {{ $slot }}
        </main>
    </flux:main>
</x-layouts::app.sidebar>


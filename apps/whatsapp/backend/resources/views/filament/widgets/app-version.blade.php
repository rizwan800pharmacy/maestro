<x-filament-widgets::widget>
    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Application Version</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">
                    {{ config('app.version') }}
                </h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    React panel, backend API, and release notes are tracked against the same version.
                </p>
            </div>
            <div class="rounded-xl bg-amber-500/10 px-3 py-2 text-sm font-medium text-amber-700 dark:text-amber-300">
                v{{ config('app.version') }}
            </div>
        </div>
    </div>
</x-filament-widgets::widget>

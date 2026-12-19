<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <p class="text-sm font-medium text-amber-600 dark:text-amber-400">AFA Operations</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">
                        {{ $this->monthLabel }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        Check company classes, event venues, weekly schedules, staff allocation and venue conflicts.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" wire:click="previousMonth" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        Previous
                    </button>
                    <button type="button" wire:click="goToToday" class="rounded-lg bg-amber-500 px-3 py-2 text-sm font-semibold text-white hover:bg-amber-600">
                        Today
                    </button>
                    <button type="button" wire:click="nextMonth" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        Next
                    </button>
                </div>
            </div>

            <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                <label class="space-y-1">
                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Month</span>
                    <input type="month" wire:model.live="month" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-950 dark:text-white" />
                </label>

                <label class="space-y-1">
                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Company</span>
                    <select wire:model.live="tenantId" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                        <option value="">All companies</option>
                        @foreach ($this->companies as $company)
                            <option value="{{ $company->id }}">{{ $company->name }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="space-y-1">
                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Emirate</span>
                    <select wire:model.live="emirate" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                        <option value="">All emirates</option>
                        @foreach ($this->emirates as $emirateOption)
                            <option value="{{ $emirateOption }}">{{ $emirateOption }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="space-y-1">
                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Venue</span>
                    <input type="text" wire:model.live.debounce.400ms="venue" placeholder="Palm Jumeirah" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-950 dark:text-white" />
                </label>

                <label class="space-y-1">
                    <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Status</span>
                    <select wire:model.live="status" class="w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-950 dark:text-white">
                        <option value="">All statuses</option>
                        <option value="draft">Draft</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </label>
            </div>

            <div class="mt-3">
                <button type="button" wire:click="resetFilters" class="text-sm font-medium text-amber-700 hover:text-amber-800 dark:text-amber-400">
                    Reset filters
                </button>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="grid grid-cols-7 border-b border-gray-200 bg-gray-50 text-center text-xs font-semibold uppercase tracking-wide text-gray-500 dark:border-gray-800 dark:bg-gray-950 dark:text-gray-400">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayName)
                        <div class="px-2 py-3">{{ $dayName }}</div>
                    @endforeach
                </div>

                @foreach ($this->calendarDays as $week)
                    <div class="grid grid-cols-7 border-b border-gray-200 last:border-b-0 dark:border-gray-800">
                        @foreach ($week as $day)
                            <div class="min-h-36 border-r border-gray-200 p-2 last:border-r-0 dark:border-gray-800 {{ $day['in_month'] ? 'bg-white dark:bg-gray-900' : 'bg-gray-50/70 dark:bg-gray-950/60' }}">
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full text-sm font-semibold {{ $day['is_today'] ? 'bg-amber-500 text-white' : ($day['in_month'] ? 'text-gray-900 dark:text-white' : 'text-gray-400') }}">
                                        {{ $day['date']->format('j') }}
                                    </span>
                                    @if (count($day['sessions']) > 0)
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                            {{ count($day['sessions']) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="space-y-1.5">
                                    @forelse ($day['sessions'] as $session)
                                        <div class="rounded-lg border p-2 text-xs shadow-sm {{ $session['has_conflict'] ? 'border-red-300 bg-red-50 text-red-900 dark:border-red-900/70 dark:bg-red-950/40 dark:text-red-100' : 'border-amber-200 bg-amber-50/80 text-amber-950 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-100' }}">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="font-semibold leading-tight">{{ $session['title'] }}</p>
                                                @if ($session['has_conflict'])
                                                    <span class="rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">Conflict</span>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-[11px] opacity-80">{{ $session['time'] }}</p>
                                            <p class="text-[11px] opacity-80">{{ $session['venue'] }}</p>
                                            <p class="text-[11px] opacity-80">{{ $session['company'] }}</p>
                                        </div>
                                    @empty
                                        <div class="hidden"></div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <div class="space-y-6">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-gray-950 dark:text-white">Venue Conflicts</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Same venue, same date, overlapping time.</p>
                        </div>
                        <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700 dark:bg-red-950 dark:text-red-300">
                            {{ count($this->venueConflicts) }}
                        </span>
                    </div>

                    <div class="space-y-3">
                        @forelse ($this->venueConflicts as $session)
                            <div class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm dark:border-red-900/70 dark:bg-red-950/30">
                                <p class="font-semibold text-red-900 dark:text-red-100">{{ $session['title'] }}</p>
                                <p class="mt-1 text-xs text-red-700 dark:text-red-300">{{ $session['date'] }} • {{ $session['time'] }}</p>
                                <p class="text-xs text-red-700 dark:text-red-300">{{ $session['venue'] }}</p>
                                <p class="text-xs text-red-700 dark:text-red-300">{{ $session['company'] }}</p>
                            </div>
                        @empty
                            <p class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-300">
                                No venue conflicts for this month/filter.
                            </p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">Upcoming Sessions</h3>
                    <div class="mt-4 space-y-3">
                        @forelse ($this->upcomingSessions as $session)
                            <div class="rounded-xl border border-gray-200 p-3 text-sm dark:border-gray-800">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-semibold text-gray-950 dark:text-white">{{ $session['title'] }}</p>
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $session['status'] }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ $session['date'] }} • {{ $session['time'] }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">{{ $session['venue'] }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">Staff: {{ $session['staff'] ?: 'TBC' }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400">No upcoming sessions found.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>

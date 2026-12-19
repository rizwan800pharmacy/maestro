<?php

namespace App\Filament\Pages;

use App\Models\ClassSession;
use App\Models\SaasTenant;
use BackedEnum;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class ScheduleCalendar extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|\UnitEnum|null $navigationGroup = 'AFA Operations';

    protected static ?string $navigationLabel = 'Calendar';

    protected static ?string $title = 'Venue & Class Calendar';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.schedule-calendar';

    public string $month;

    public string $tenantId = '';

    public string $emirate = '';

    public string $venue = '';

    public string $status = '';

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function previousMonth(): void
    {
        $this->month = Carbon::createFromFormat('Y-m', $this->month)->subMonth()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = Carbon::createFromFormat('Y-m', $this->month)->addMonth()->format('Y-m');
    }

    public function goToToday(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function resetFilters(): void
    {
        $this->tenantId = '';
        $this->emirate = '';
        $this->venue = '';
        $this->status = '';
    }

    public function getCompaniesProperty()
    {
        return SaasTenant::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function getEmiratesProperty(): array
    {
        return ClassSession::query()
            ->withoutGlobalScope('tenant')
            ->whereNotNull('emirate')
            ->where('emirate', '!=', '')
            ->distinct()
            ->orderBy('emirate')
            ->pluck('emirate')
            ->values()
            ->all();
    }

    public function getMonthLabelProperty(): string
    {
        return Carbon::createFromFormat('Y-m', $this->month)->format('F Y');
    }

    public function getCalendarDaysProperty(): array
    {
        $startOfMonth = Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $gridStart = $startOfMonth->copy()->startOfWeek();
        $gridEnd = $endOfMonth->copy()->endOfWeek();
        $sessions = $this->sessionsByDate($gridStart, $gridEnd);

        $days = [];
        foreach (CarbonPeriod::create($gridStart, $gridEnd) as $date) {
            $key = $date->format('Y-m-d');
            $days[] = [
                'date' => $date->copy(),
                'key' => $key,
                'in_month' => $date->betweenIncluded($startOfMonth, $endOfMonth),
                'is_today' => $date->isToday(),
                'sessions' => $sessions[$key] ?? [],
            ];
        }

        return array_chunk($days, 7);
    }

    public function getUpcomingSessionsProperty(): array
    {
        return $this->baseSessionsQuery()
            ->whereDate('session_date', '>=', now()->toDateString())
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->limit(8)
            ->get()
            ->map(fn (ClassSession $session) => $this->formatSession($session, []))
            ->all();
    }

    public function getVenueConflictsProperty(): array
    {
        $monthStart = Carbon::createFromFormat('Y-m', $this->month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $sessions = $this->baseSessionsQuery()
            ->whereBetween('session_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('session_date')
            ->orderBy('location')
            ->orderBy('start_time')
            ->get();

        return $this->detectConflicts($sessions)
            ->map(fn (ClassSession $session) => $this->formatSession($session, []))
            ->values()
            ->all();
    }

    private function sessionsByDate(Carbon $start, Carbon $end): array
    {
        $sessions = $this->baseSessionsQuery()
            ->whereBetween('session_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        $conflictIds = $this->detectConflicts($sessions)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->flip()
            ->all();

        return $sessions
            ->groupBy(fn (ClassSession $session) => optional($session->session_date)->format('Y-m-d'))
            ->map(fn (Collection $items) => $items->map(fn (ClassSession $session) => $this->formatSession($session, $conflictIds))->all())
            ->all();
    }

    private function baseSessionsQuery()
    {
        return ClassSession::query()
            ->withoutGlobalScope('tenant')
            ->with(['tenant:id,name'])
            ->when($this->tenantId !== '', fn ($query) => $query->where('tenant_id', (int) $this->tenantId))
            ->when($this->emirate !== '', fn ($query) => $query->where('emirate', $this->emirate))
            ->when($this->venue !== '', fn ($query) => $query->where('location', 'like', '%' . trim($this->venue) . '%'))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status));
    }

    private function detectConflicts(Collection $sessions)
    {
        return $sessions
            ->groupBy(fn (ClassSession $session) => implode('|', [
                optional($session->session_date)->format('Y-m-d'),
                strtolower(trim((string) $session->location)),
                strtolower(trim((string) $session->emirate)),
            ]))
            ->flatMap(function (Collection $venueSessions) {
                return $venueSessions->filter(function (ClassSession $session) use ($venueSessions) {
                    return $venueSessions->contains(function (ClassSession $other) use ($session) {
                        if ((int) $other->id === (int) $session->id) {
                            return false;
                        }

                        return $this->timeRangesOverlap($session, $other);
                    });
                });
            })
            ->unique('id')
            ->values();
    }

    private function timeRangesOverlap(ClassSession $a, ClassSession $b): bool
    {
        [$aStart, $aEnd] = $this->timeRange($a);
        [$bStart, $bEnd] = $this->timeRange($b);

        return $aStart < $bEnd && $bStart < $aEnd;
    }

    private function timeRange(ClassSession $session): array
    {
        $start = $session->start_time
            ? Carbon::parse((string) $session->session_date->format('Y-m-d') . ' ' . $session->start_time)
            : Carbon::parse((string) $session->session_date->format('Y-m-d') . ' 00:00:00');

        $end = $session->end_time
            ? Carbon::parse((string) $session->session_date->format('Y-m-d') . ' ' . $session->end_time)
            : $start->copy()->addMinutes(max(30, (int) $session->duration_minutes));

        return [$start, $end];
    }

    private function formatSession(ClassSession $session, array $conflictIds): array
    {
        return [
            'id' => $session->id,
            'company' => $session->tenant?->name ?: 'Unknown company',
            'title' => $session->class_title,
            'subject' => $session->subject,
            'date' => optional($session->session_date)->format('Y-m-d'),
            'time' => trim(implode(' - ', array_filter([$session->start_time, $session->end_time]))) ?: 'Time TBC',
            'venue' => trim(implode(', ', array_filter([$session->location, $session->emirate]))) ?: 'Venue TBC',
            'staff' => $session->staff_label,
            'status' => $session->status ?: 'scheduled',
            'capacity' => (int) $session->capacity,
            'has_conflict' => array_key_exists((int) $session->id, $conflictIds),
        ];
    }
}

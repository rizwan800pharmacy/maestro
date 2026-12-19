<?php
// Thishan - 20250908
namespace App\Models;

class Department extends TenantModel
{
    protected $fillable = ['tenant_id', 'name', 'name_ar', 'date_overrides', 'slug', 'description', 'icon', 'department_heads', 'is_active', 'timezone', 'working_hours', 'closures', 'is_default', 'is_dummy', 'logisti_ai_agent_id', 'logisti_workflow_slug'];



	protected $casts = [
        'working_hours' => 'array',
        'date_overrides' => 'array',
        'closures'      => 'array',
        'department_heads' => 'array',
    ];

    public function users() {
        return $this->hasMany(User::class);
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class, 'department_id');
    }


    public function isOpenAt(?\Carbon\CarbonInterface $when = null): bool
    {
        $local = ($when ? $when->copy() : now())->setTimezone($this->timezone ?: 'Asia/Dubai');
        $date = $local->toDateString();
        if (array_key_exists($date, $this->closures ?? [])) return false;
        $overrides = $this->date_overrides ?? [];
        $weekday = strtolower($local->format('D'));
        $today = array_key_exists($date, $overrides) ? $overrides[$date] : ($this->working_hours[$weekday] ?? []);
        $time = $local->format('H:i');
        foreach ($today as $window) {
            $start = $window['start'] ?? null; $end = $window['end'] ?? null;
            if (!$start || !$end) continue;
            if ($start === $end || ($end > $start && $time >= $start && $time < $end) || ($end < $start && $time >= $start)) return true;
        }
        if (array_key_exists($date, $overrides)) return false;
        $previous = $local->copy()->subDay(); $prevDate=$previous->toDateString();
        if (array_key_exists($prevDate, $this->closures ?? [])) return false;
        $previousWindows = array_key_exists($prevDate,$overrides) ? $overrides[$prevDate] : ($this->working_hours[strtolower($previous->format('D'))] ?? []);
        foreach ($previousWindows as $window) { $start=$window['start']??null; $end=$window['end']??null; if ($start && $end && $end < $start && $time < $end) return true; }
        return false;
    }
}

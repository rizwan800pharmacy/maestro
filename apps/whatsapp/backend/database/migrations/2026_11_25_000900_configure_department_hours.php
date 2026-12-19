<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // LOGISTI support coverage in Dubai time. Sunday has a shorter window;
        // the schedule remains editable from the department settings screen.
        $hours = [
            'mon' => [['start' => '08:00', 'end' => '22:00']],
            'tue' => [['start' => '08:00', 'end' => '22:00']],
            'wed' => [['start' => '08:00', 'end' => '22:00']],
            'thu' => [['start' => '08:00', 'end' => '22:00']],
            'fri' => [['start' => '08:00', 'end' => '22:00']],
            'sat' => [['start' => '08:00', 'end' => '22:00']],
            'sun' => [['start' => '10:00', 'end' => '16:00']],
        ];

        DB::table('departments')->update([
            'working_hours' => json_encode($hours),
            'timezone' => 'Asia/Dubai',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('departments')->update([
            'working_hours' => null,
            'updated_at' => now(),
        ]);
    }
};

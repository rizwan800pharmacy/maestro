<?php

return [
    'stage_move_activity' => [
        'enabled' => env('CRM_STAGE_MOVE_ACTIVITY_ENABLED', true),
        'default_due_hours' => (int) env('CRM_STAGE_MOVE_ACTIVITY_DEFAULT_DUE_HOURS', 24),
        // Lower-case stage name => due hours.
        'stage_due_hours' => [
            'new' => 6,
            'contacted' => 12,
            'qualified' => 18,
            'proposal' => 24,
        ],
    ],
];


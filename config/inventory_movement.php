<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Analysis window (days)
    |--------------------------------------------------------------------------
    |
    | Used to compute:
    |   daily_usage = total_usage_in_window / analysis_days
    */
    'analysis_days' => env('INVENTORY_MOVEMENT_ANALYSIS_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Movement thresholds (quantity per day)
    |--------------------------------------------------------------------------
    |
    | Classification:
    | - Non-Moving: daily_usage = 0
    | - Slow Moving: 0 < daily_usage <= slow_max
    | - Normal Moving: slow_max < daily_usage <= normal_max
    | - Fast Moving: daily_usage > normal_max
    */
    'slow_max' => env('INVENTORY_MOVEMENT_SLOW_MAX', 1.00),
    'normal_max' => env('INVENTORY_MOVEMENT_NORMAL_MAX', 5.00),
];

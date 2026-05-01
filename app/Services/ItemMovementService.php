<?php

namespace App\Services;

class ItemMovementService
{
    public function getAnalysisDays(): int
    {
        return (int) (config('inventory_movement.analysis_days') ?: 30);
    }

    /**
     * @return array{
     *   type: 'non_moving'|'slow_moving'|'normal_moving'|'fast_moving',
     *   label: string,
     *   badge_style: string
     * }
     */
    public function classifyDailyUsage(float $dailyUsage): array
    {
        $slowMax = (float) (config('inventory_movement.slow_max') ?? 1.00);
        $normalMax = (float) (config('inventory_movement.normal_max') ?? 5.00);

        if ($dailyUsage <= 0.0) {
            return [
                'type' => 'non_moving',
                'label' => 'NON-MOVING',
                'badge_style' => 'background:#6b7280;color:#fff;',
            ];
        }

        if ($dailyUsage <= $slowMax) {
            return [
                'type' => 'slow_moving',
                'label' => 'SLOW MOVING',
                'badge_style' => 'background:#2563eb;color:#fff;',
            ];
        }

        if ($dailyUsage <= $normalMax) {
            return [
                'type' => 'normal_moving',
                'label' => 'NORMAL MOVING',
                'badge_style' => 'background:#16a34a;color:#fff;',
            ];
        }

        return [
            'type' => 'fast_moving',
            'label' => 'FAST MOVING',
            'badge_style' => 'background:#f97316;color:#fff;',
        ];
    }
}

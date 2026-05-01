<?php

namespace App\Services;

use App\Models\Item;
use App\Models\Transaction;
use Carbon\Carbon;

class ItemReorderService
{
    /**
     * Calculate total usage and average daily usage for the last 30 days.
     *
     * Usage is based on transactions where type = 'OUT'.
     *
     * @return array{total_used_last_30_days:int, average_daily_usage:float}
     */
    public function calculateUsage(Item $item): array
    {
        $endDate = Carbon::now();
        $startDate = $endDate->copy()->subDays(30);

        $totalUsedLast30Days = Transaction::query()
            ->where('item_id', $item->id)
            ->where('type', 'OUT')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('quantity');

        $averageDailyUsage = $totalUsedLast30Days / 30;

        return [
            'total_used_last_30_days' => (int) $totalUsedLast30Days,
            'average_daily_usage' => (float) $averageDailyUsage,
        ];
    }

    /**
     * Calculate reorder point using:
     * reorder_point = (average_daily_usage * lead_time) + safety_stock
     */
    public function calculateReorderPoint(Item $item, float $averageDailyUsage): float
    {
        $leadTime = (float) ($item->lead_time ?? 0);
        $safetyStock = (float) ($item->safety_stock ?? 0);

        return ($averageDailyUsage * $leadTime) + $safetyStock;
    }

    /**
     * Determine whether an item should trigger a Purchase Request.
     *
     * Condition:
     * current_quantity <= reorder_point
     */
    public function needsPurchaseRequest(Item $item, float $reorderPoint): bool
    {
        $currentQuantity = (float) ($item->quantity ?? 0);

        return $currentQuantity <= $reorderPoint;
    }

    /**
     * Suggested order quantity is defined as:
     * quantity_requested = reorder_point * 2
     */
    public function suggestedOrderQuantity(float $reorderPoint): int
    {
        return (int) ceil($reorderPoint * 2);
    }
}

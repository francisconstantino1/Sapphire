<?php

namespace App\Http\Controllers;

use App\Models\ChemicalInventory;
use App\Models\CleaningInventory;
use App\Models\DailyUsage;
use App\Models\ElectricalInventory;
use App\Models\IndustrialSuppliesInventory;
use App\Models\MechanicalInventory;
use App\Models\OfficeSuppliesInventory;
use App\Models\PowerPlantInventory;
use App\Models\ProductionSuppliesInventory;
use App\Models\SafetyInventory;
use App\Models\SanitationInventory;
use App\Models\ToolsInventory;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PrRecommendationController extends Controller
{
    private function getCurrentStock(object $item): int
    {
        $quantityRaw = $item->quantity ?? null;
        if ($quantityRaw !== null && $quantityRaw !== '' && is_numeric($quantityRaw)) {
            return (int) $quantityRaw;
        }

        $availableRaw = $item->available_stock ?? null;
        if ($availableRaw !== null && $availableRaw !== '' && is_numeric($availableRaw)) {
            return (int) $availableRaw;
        }

        $stockOnHandRaw = $item->stock_on_hand ?? null;
        if ($stockOnHandRaw !== null && $stockOnHandRaw !== '' && is_numeric($stockOnHandRaw)) {
            return (int) $stockOnHandRaw;
        }

        return 0;
    }

    public function computePrRecommendations(): View
    {
        $role = Auth::user()->role ?? '';
        $storeRoomRoles = ['Store Room Supervisor', 'Store Room Assistant'];

        if (! in_array($role, $storeRoomRoles, true)) {
            abort(403);
        }

        $today = now()->startOfDay();

        $groups = [
            ['label' => 'Mechanical', 'type' => 'mechanical', 'model' => MechanicalInventory::class],
            ['label' => 'Office Supplies', 'type' => 'office-supplies', 'model' => OfficeSuppliesInventory::class],
            ['label' => 'Cleaning', 'type' => 'cleaning', 'model' => CleaningInventory::class],
            ['label' => 'Industrial Supplies', 'type' => 'industrial-supplies', 'model' => IndustrialSuppliesInventory::class],
            ['label' => 'Production Supplies', 'type' => 'production-supplies', 'model' => ProductionSuppliesInventory::class],
            ['label' => 'Sanitation', 'type' => 'sanitation', 'model' => SanitationInventory::class],
            ['label' => 'Electrical', 'type' => 'electrical', 'model' => ElectricalInventory::class],
            ['label' => 'Chemical', 'type' => 'chemical', 'model' => ChemicalInventory::class],
            ['label' => 'Safety', 'type' => 'safety', 'model' => SafetyInventory::class],
            ['label' => 'Power Plant', 'type' => 'power-plant', 'model' => PowerPlantInventory::class],
            ['label' => 'Tools', 'type' => 'tools', 'model' => ToolsInventory::class],
        ];

        $rows = [];

        $lookbackDays = 30;
        $leadTimeDaysDefault = 7;
        $targetStockDays = 30;
        $usageStart = now()->subDays($lookbackDays - 1)->toDateString();

        // Aggregate usage by inventory_id for last N days (fast map lookup during recommendation build)
        $usageAgg = DailyUsage::query()
            ->whereDate('usage_date', '>=', $usageStart)
            ->selectRaw('inventory_id, SUM(quantity) as total_usage, COUNT(DISTINCT usage_date) as usage_days')
            ->groupBy('inventory_id')
            ->get()
            ->keyBy('inventory_id');

        foreach ($groups as $group) {
            /** @var class-string<\Illuminate\Database\Eloquent\Model> $modelClass */
            $modelClass = $group['model'];

            $items = $modelClass::query()
                ->where('is_active', true)
                ->where(function ($q) use ($today): void {
                    $q->whereNull('expiration_date')
                        ->orWhereDate('expiration_date', '>=', $today);
                })
                ->orderBy('id')
                ->get();

            foreach ($items as $item) {
                $currentStock = $this->getCurrentStock($item);
                $minStock = $item->min_stock;
                $maxStock = $item->max_stock;

                $remarks = null;
                if ($maxStock !== null && $currentStock > (int) $maxStock) {
                    $remarks = 'ABOVE MAX';
                } elseif ($currentStock === 0 || ($minStock !== null && $currentStock <= (int) $minStock)) {
                    $remarks = 'NEED PR';
                } elseif ($minStock !== null || $maxStock !== null) {
                    $remarks = 'NORMAL';
                }

                $usage = $usageAgg->get($item->id);
                $totalUsage = (float) ($usage->total_usage ?? 0);
                $usageDays = (int) ($usage->usage_days ?? 0);
                $averageDailyUsage = $totalUsage / max(1, $lookbackDays);
                $averageUsageOnActiveDays = $usageDays > 0 ? $totalUsage / $usageDays : 0.0;

                $leadTimeDays = $leadTimeDaysDefault;
                $safetyStock = $minStock !== null ? (int) $minStock : 0;

                $reorderPoint = ($averageDailyUsage * $leadTimeDays) + $safetyStock;

                // If there is no usage data, keep old behavior so existing logic still works.
                $needsPr = false;
                if ($averageDailyUsage > 0) {
                    $needsPr = $currentStock <= (int) ceil($reorderPoint);
                } else {
                    if ($currentStock === 0) {
                        $needsPr = true;
                    } elseif ($minStock !== null && $currentStock <= (int) $minStock) {
                        $needsPr = true;
                    }
                }

                if (! $needsPr) {
                    continue;
                }

                // Suggested quantity:
                // - If max_stock is set: fill up to max_stock
                // - Else: cover target stock days based on average daily usage
                $qtyToPr = 0;
                if ($maxStock !== null) {
                    $qtyToPr = max(0, (int) $maxStock - $currentStock);
                } else {
                    $targetStockQty = $averageDailyUsage * $targetStockDays;
                    $qtyToPr = (int) ceil(max(0, $targetStockQty - $currentStock));
                }

                $rows[] = [
                    'item_code' => $item->id,
                    'description' => $item->item_name,
                    'category_label' => $group['label'],
                    'category_type' => $group['type'],
                    'quantity' => $currentStock,
                    'min_stock' => $minStock,
                    'max_stock' => $maxStock,
                    'remarks' => $remarks,
                    'qty_to_pr' => $qtyToPr,
                    'avg_daily_usage' => $averageDailyUsage,
                    'avg_usage_active_days' => $averageUsageOnActiveDays,
                    'lead_time_days' => $leadTimeDays,
                    'safety_stock' => $safetyStock,
                    'reorder_point' => $reorderPoint,
                ];
            }
        }

        usort($rows, static function (array $a, array $b): int {
            return [$a['category_label'], $a['item_code']] <=> [$b['category_label'], $b['item_code']];
        });

        return view('pr.recommendations', [
            'rows' => $rows,
            'currentYear' => now()->year,
        ]);
    }
}

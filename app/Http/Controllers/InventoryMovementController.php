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
use App\Services\ItemMovementService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class InventoryMovementController extends Controller
{
    public function __construct(protected ItemMovementService $movementService) {}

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

    public function index(): View
    {
        $role = Auth::user()->role ?? '';
        $storeRoomRoles = ['Store Room Supervisor', 'Store Room Assistant'];

        if (! in_array($role, $storeRoomRoles, true)) {
            abort(403);
        }

        $today = now()->startOfDay();
        $analysisDays = $this->movementService->getAnalysisDays();
        $usageStart = now()->subDays($analysisDays - 1)->toDateString();

        $usageAgg = DailyUsage::query()
            ->whereDate('usage_date', '>=', $usageStart)
            ->selectRaw('inventory_id, SUM(quantity) as total_usage')
            ->groupBy('inventory_id')
            ->get()
            ->keyBy('inventory_id');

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

        $leadTimeDays = 7;
        $movementRows = [];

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

                $usage = $usageAgg->get($item->id);
                $totalUsage = (float) ($usage->total_usage ?? 0);

                $averageDailyUsage = $totalUsage / max(1, $analysisDays);

                $movement = $this->movementService->classifyDailyUsage($averageDailyUsage);

                $movementRows[] = [
                    'item_code' => $item->id,
                    'description' => $item->item_name,
                    'category_label' => $group['label'],
                    'category_type' => $group['type'],
                    'quantity' => $currentStock,
                    'total_issued' => $totalUsage,
                    'avg_daily_usage' => $averageDailyUsage,
                    'movement_type' => $movement['type'],
                    'movement_label' => $movement['label'],
                    'movement_badge_style' => $movement['badge_style'],
                    'min_stock' => $minStock,
                    'max_stock' => $maxStock,
                ];
            }
        }

        // Default sort handled by DataTables (sort column index)
        usort($movementRows, static function (array $a, array $b): int {
            return [$a['category_label'], $a['item_code']] <=> [$b['category_label'], $b['item_code']];
        });

        return view('inventory_movement.index', [
            'movementRows' => $movementRows,
            'analysisDays' => $analysisDays,
            'currentYear' => now()->year,
        ]);
    }
}

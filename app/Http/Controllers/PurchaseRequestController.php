<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\PurchaseRequest;
use App\Services\ItemReorderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function __construct(
        protected ItemReorderService $reorderService
    ) {}

    /**
     * Check all items for reorder status and automatically
     * create purchase requests when needed.
     *
     * Only Store Room Supervisor and Store Room Assistant
     * are allowed to access this page.
     */
    public function checkReorderItems(): View|RedirectResponse
    {
        $role = Auth::user()->role ?? '';
        $storeRoomRoles = ['Store Room Supervisor', 'Store Room Assistant'];

        if (! in_array($role, $storeRoomRoles, true)) {
            abort(403);
        }

        $items = Item::query()->with('purchaseRequests')->get();

        $results = [];

        foreach ($items as $item) {
            $usage = $this->reorderService->calculateUsage($item);
            $averageDailyUsage = $usage['average_daily_usage'];

            $reorderPoint = $this->reorderService->calculateReorderPoint($item, $averageDailyUsage);

            $needsPr = $this->reorderService->needsPurchaseRequest($item, $reorderPoint);

            $existingPendingPr = $item->purchaseRequests()
                ->where('status', 'pending')
                ->first();

            $suggestedQuantity = null;
            $prStatus = $existingPendingPr?->status;

            if ($needsPr && ! $existingPendingPr) {
                $suggestedQuantity = $this->reorderService->suggestedOrderQuantity($reorderPoint);

                $existingPendingPr = PurchaseRequest::query()->create([
                    'item_id' => $item->id,
                    'quantity_requested' => $suggestedQuantity,
                    'status' => 'pending',
                ]);

                $prStatus = $existingPendingPr->status;
            } elseif ($needsPr && $existingPendingPr) {
                $suggestedQuantity = $existingPendingPr->quantity_requested;
            }

            if (! $needsPr) {
                $prStatus = $existingPendingPr?->status ?? 'none';
            }

            $results[] = [
                'item' => $item,
                'current_stock' => (int) $item->quantity,
                'reorder_point' => $reorderPoint,
                'average_daily_usage' => $averageDailyUsage,
                'suggested_order_quantity' => $suggestedQuantity,
                'pr' => $existingPendingPr,
                'needs_pr' => $needsPr,
                'pr_status' => $prStatus,
            ];
        }

        return view('purchase_requests.index', [
            'itemsNeedingPr' => $results,
        ]);
    }
}

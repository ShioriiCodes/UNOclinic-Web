<?php

namespace App\Http\Controllers;

use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * InventoryController
 *
 * Shared by admin + staff. Owns the read-only overview pages of the
 * Inventory module: dashboard, alerts, batches list, transaction log.
 *
 * Write operations live in the dedicated per-resource controllers
 * (InventoryItemController, InventoryBatchController,
 * InventoryTransactionController) so each flow has a single clear home.
 */
class InventoryController extends Controller
{
    /* ------------------------------------------------------------------
     |  Area helpers — inventory is admin + staff only (no client area).
     | ------------------------------------------------------------------ */
    protected function area(Request $request): string
    {
        $segment = $request->segment(1);

        return in_array($segment, ['admin', 'staff'], true) ? $segment : 'staff';
    }

    protected function view(Request $request, string $action, array $data = []): View
    {
        $area = $this->area($request);

        return view("{$area}.inventory.{$action}", array_merge([
            'area' => $area,
        ], $data));
    }

    protected function routeName(Request $request, string $suffix): string
    {
        return "{$this->area($request)}.inventory.{$suffix}";
    }

    /* ------------------------------------------------------------------
     |  Dashboard
     | ------------------------------------------------------------------ */
    public function index(Request $request): View
    {
        $items = InventoryItem::with('batches')->get();

        $lowStockItems = $items
            ->filter(fn (InventoryItem $i) => $i->status === InventoryItem::STATUS_ACTIVE && $i->isLowStock())
            ->sortBy('item_name')
            ->values();

        $nearExpiryBatches = InventoryBatch::query()
            ->with('item:id,item_name,unit,category_id', 'item.category:id,name')
            ->available()
            ->nearExpiry()
            ->orderBy('expiration_date')
            ->limit(8)
            ->get();

        $expiredBatches = InventoryBatch::query()
            ->with('item:id,item_name,unit,category_id', 'item.category:id,name')
            ->available()
            ->expired()
            ->orderBy('expiration_date')
            ->limit(8)
            ->get();

        $recentTransactions = InventoryTransaction::query()
            ->with(['item:id,item_name,unit', 'performer:id,name', 'batch:id,batch_number'])
            ->latest('transaction_date')
            ->latest('id')
            ->limit(8)
            ->get();

        $summary = [
            'total_items'        => $items->count(),
            'active_items'       => $items->where('status', InventoryItem::STATUS_ACTIVE)->count(),
            'low_stock'          => $lowStockItems->count(),
            'near_expiry'        => InventoryBatch::query()->available()->nearExpiry()->count(),
            'expired'            => InventoryBatch::query()->available()->expired()->count(),
            'total_batches'      => InventoryBatch::query()->available()->count(),
        ];

        return $this->view($request, 'dashboard', [
            'summary'            => $summary,
            'lowStockItems'      => $lowStockItems->take(8),
            'nearExpiryBatches'  => $nearExpiryBatches,
            'expiredBatches'     => $expiredBatches,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Alerts — paginated list of every low-stock item + near-expiry
     |  batch + expired batch, with tab-like filtering via ?kind=.
     | ------------------------------------------------------------------ */
    public function alerts(Request $request): View
    {
        $kind = $request->input('kind', 'all');

        $lowStock = collect();
        if (in_array($kind, ['all', 'low'], true)) {
            $lowStock = InventoryItem::query()
                ->with(['batches', 'category:id,name'])
                ->where('status', InventoryItem::STATUS_ACTIVE)
                ->get()
                ->filter(fn (InventoryItem $i) => $i->isLowStock())
                ->sortBy('item_name')
                ->values();
        }

        $nearExpiry = collect();
        if (in_array($kind, ['all', 'near'], true)) {
            $nearExpiry = InventoryBatch::query()
                ->with('item:id,item_name,unit,category_id', 'item.category:id,name')
                ->available()
                ->nearExpiry()
                ->orderBy('expiration_date')
                ->get();
        }

        $expired = collect();
        if (in_array($kind, ['all', 'expired'], true)) {
            $expired = InventoryBatch::query()
                ->with('item:id,item_name,unit,category_id', 'item.category:id,name')
                ->available()
                ->expired()
                ->orderBy('expiration_date')
                ->get();
        }

        return $this->view($request, 'alerts', [
            'kind'       => $kind,
            'lowStock'   => $lowStock,
            'nearExpiry' => $nearExpiry,
            'expired'    => $expired,
            'counts'     => [
                'low'     => InventoryItem::query()
                    ->where('status', InventoryItem::STATUS_ACTIVE)
                    ->with('batches')
                    ->get()
                    ->filter(fn (InventoryItem $i) => $i->isLowStock())
                    ->count(),
                'near'    => InventoryBatch::query()->available()->nearExpiry()->count(),
                'expired' => InventoryBatch::query()->available()->expired()->count(),
            ],
        ]);
    }

    /* ------------------------------------------------------------------
     |  Batches list (with filters)
     | ------------------------------------------------------------------ */
    public function batches(Request $request): View
    {
        $filters = $request->only(['q', 'item_id', 'category_id', 'state']);

        $q = InventoryBatch::query()
            ->with(['item:id,item_name,unit,category_id', 'item.category:id,name', 'creator:id,name']);

        if ($term = trim((string) ($filters['q'] ?? ''))) {
            $like = '%' . $term . '%';
            $q->where(function ($qq) use ($like) {
                $qq->where('batch_number', 'like', $like)
                   ->orWhere('supplier', 'like', $like)
                   ->orWhereHas('item', fn ($ii) => $ii->where('item_name', 'like', $like));
            });
        }
        if (! empty($filters['item_id'])) {
            $q->where('inventory_item_id', $filters['item_id']);
        }
        if (! empty($filters['category_id'])) {
            $q->whereHas('item', fn ($ii) => $ii->where('category_id', $filters['category_id']));
        }

        $state = $filters['state'] ?? null;
        if ($state === 'expired')    $q->expired()->available();
        if ($state === 'near')       $q->nearExpiry()->available();
        if ($state === 'empty')      $q->where('quantity_available', '<=', 0);
        if ($state === 'available')  $q->available();

        $batches = $q->orderByRaw('expiration_date IS NULL, expiration_date ASC, id DESC')
            ->paginate(15)
            ->withQueryString();

        return $this->view($request, 'batches', [
            'batches'    => $batches,
            'filters'    => $filters,
            'categories' => InventoryCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /* ------------------------------------------------------------------
     |  Transaction ledger
     | ------------------------------------------------------------------ */
    public function transactions(Request $request): View
    {
        $filters = $request->only(['q', 'item_id', 'type', 'from', 'to', 'performed_by']);

        $q = InventoryTransaction::query()
            ->with([
                'item:id,item_name,unit',
                'batch:id,batch_number,inventory_item_id',
                'performer:id,name',
            ])
            ->ofType($filters['type']   ?? null)
            ->ofItem($filters['item_id'] ?? null)
            ->between($filters['from'] ?? null, $filters['to'] ?? null)
            ->byUser($filters['performed_by'] ?? null);

        if ($term = trim((string) ($filters['q'] ?? ''))) {
            $like = '%' . $term . '%';
            $q->where(function ($qq) use ($like) {
                $qq->where('reference_note', 'like', $like)
                   ->orWhereHas('item', fn ($ii) => $ii->where('item_name', 'like', $like))
                   ->orWhereHas('batch', fn ($bb) => $bb->where('batch_number', 'like', $like));
            });
        }

        $transactions = $q->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return $this->view($request, 'transactions', [
            'transactions' => $transactions,
            'filters'      => $filters,
            'items'        => InventoryItem::orderBy('item_name')->get(['id', 'item_name']),
            'staff'        => User::query()
                ->whereHas('role', fn ($r) => $r->whereIn('name', ['admin', 'staff']))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventoryItemRequest;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * InventoryItemController
 *
 * Master list + per-item details. Stock movements (receive, dispense,
 * adjust) are delegated to their own controllers so this one stays
 * focused on the catalog entry itself.
 */
class InventoryItemController extends Controller
{
    protected function area(Request $request): string
    {
        $segment = $request->segment(1);
        return in_array($segment, ['admin', 'staff'], true) ? $segment : 'staff';
    }

    protected function view(Request $request, string $action, array $data = []): View
    {
        $area = $this->area($request);
        return view("{$area}.inventory.items.{$action}", array_merge(['area' => $area], $data));
    }

    protected function routeName(Request $request, string $suffix): string
    {
        return "{$this->area($request)}.inventory.items.{$suffix}";
    }

    /* ------------------------------------------------------------------
     |  Index — filterable master list
     | ------------------------------------------------------------------ */
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'category_id', 'status', 'expirable']);

        $items = InventoryItem::query()
            ->with(['category:id,name', 'batches:id,inventory_item_id,quantity_available,expiration_date'])
            ->search($filters['q']             ?? null)
            ->ofCategory($filters['category_id'] ?? null)
            ->ofStatus($filters['status']      ?? null)
            ->expirable($filters['expirable']  ?? null)
            ->orderBy('item_name')
            ->paginate(15)
            ->withQueryString();

        return $this->view($request, 'index', [
            'items'      => $items,
            'filters'    => $filters,
            'categories' => InventoryCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /* ------------------------------------------------------------------
     |  Show — item details w/ recent batches + recent transactions
     | ------------------------------------------------------------------ */
    public function show(Request $request, InventoryItem $item): View
    {
        $item->load(['category:id,name']);

        $batches = $item->batches()
            ->with('creator:id,name')
            ->orderByRaw('expiration_date IS NULL, expiration_date ASC, date_received DESC, id DESC')
            ->get();

        $recentTransactions = $item->transactions()
            ->with(['batch:id,batch_number', 'performer:id,name'])
            ->latest('transaction_date')
            ->latest('id')
            ->limit(15)
            ->get();

        return $this->view($request, 'show', [
            'item'               => $item,
            'batches'            => $batches,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    /* ------------------------------------------------------------------
     |  Create / Store
     | ------------------------------------------------------------------ */
    public function create(Request $request): View
    {
        return $this->view($request, 'create', [
            'item'       => new InventoryItem([
                'is_expirable'  => true,
                'reorder_level' => 0,
                'status'        => InventoryItem::STATUS_ACTIVE,
            ]),
            'categories' => InventoryCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(InventoryItemRequest $request): RedirectResponse
    {
        $item = InventoryItem::create($request->validated());

        return redirect()
            ->route($this->routeName($request, 'show'), $item)
            ->with('status', 'Inventory item created.');
    }

    /* ------------------------------------------------------------------
     |  Edit / Update
     | ------------------------------------------------------------------ */
    public function edit(Request $request, InventoryItem $item): View
    {
        return $this->view($request, 'edit', [
            'item'       => $item,
            'categories' => InventoryCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(InventoryItemRequest $request, InventoryItem $item): RedirectResponse
    {
        $item->update($request->validated());

        return redirect()
            ->route($this->routeName($request, 'show'), $item)
            ->with('status', 'Inventory item updated.');
    }

    /* ------------------------------------------------------------------
     |  Destroy — admin-only (route layer enforces this). Only allowed
     |  when the item has never received stock, so we never orphan a
     |  ledger row.
     | ------------------------------------------------------------------ */
    public function destroy(Request $request, InventoryItem $item): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        if ($item->batches()->exists() || $item->transactions()->exists()) {
            return back()->with(
                'error',
                'Cannot delete this item — it has stock history. Mark it discontinued instead.'
            );
        }

        $item->delete();

        return redirect()
            ->route($this->routeName($request, 'index'))
            ->with('status', 'Inventory item deleted.');
    }
}

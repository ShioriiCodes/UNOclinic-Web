<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventoryAdjustRequest;
use App\Http\Requests\InventoryDispenseRequest;
use App\Http\Requests\InventoryReceiveRequest;
use App\Models\InventoryItem;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

/**
 * InventoryStockController
 *
 * Groups the three stock-movement flows (receive, dispense, adjust)
 * under one controller. Each one delegates the actual math + ledger
 * writing to InventoryService so the business rules stay in a single
 * testable place.
 *
 * The item is always resolved via route-model binding — you cannot
 * receive/dispense/adjust "into the void". Flows are role-gated in
 * routes/web.php (admin + staff only).
 */
class InventoryStockController extends Controller
{
    public function __construct(protected InventoryService $inventory)
    {
    }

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
     |  RECEIVE STOCK
     | ------------------------------------------------------------------ */
    public function receiveForm(Request $request, InventoryItem $item): View
    {
        $item->load('category:id,name');

        return $this->view($request, 'receive', [
            'item' => $item,
        ]);
    }

    public function receive(InventoryReceiveRequest $request, InventoryItem $item): RedirectResponse
    {
        try {
            $this->inventory->receive($item, $request->validated(), $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route($this->routeName($request, 'show'), $item)
            ->with('status', 'Stock received and added to inventory.');
    }

    /* ------------------------------------------------------------------
     |  DISPENSE STOCK (FEFO)
     | ------------------------------------------------------------------ */
    public function dispense(InventoryDispenseRequest $request, InventoryItem $item): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->inventory->dispense(
                $item,
                (int) $data['quantity'],
                $data['reference_note'] ?? null,
                $request->user(),
                $data['transaction_date'] ?? null,
            );
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route($this->routeName($request, 'show'), $item)
            ->with('status', 'Stock dispensed.');
    }

    /* ------------------------------------------------------------------
     |  ADJUST STOCK (per batch)
     | ------------------------------------------------------------------ */
    public function adjust(InventoryAdjustRequest $request, InventoryItem $item): RedirectResponse
    {
        $data = $request->validated();

        $batch = $item->batches()->findOrFail($data['batch_id']);

        try {
            $this->inventory->adjust(
                $batch,
                (int) $data['new_quantity'],
                $data['reason'] ?? null,
                $request->user(),
                $data['transaction_date'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route($this->routeName($request, 'show'), $item)
            ->with('status', 'Stock adjusted.');
    }
}

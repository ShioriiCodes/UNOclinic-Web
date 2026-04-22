<?php

namespace App\Services;

use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * InventoryService — the single source of truth for stock mutations.
 *
 * All movements (receive, dispense, adjust) flow through here so that:
 *   1. A matching ledger row (`inventory_transactions`) is ALWAYS written.
 *   2. Quantity math runs inside a DB transaction (no half-applied states).
 *   3. Dispensing uses FEFO (first-expiry-first-out) — the correct rule
 *      for a clinic, since expiring stock should leave the shelf first.
 *      Non-expirable items fall back to FIFO (earliest `date_received`).
 *
 * Controllers pass validated primitives to these methods so the rules
 * are testable without HTTP.
 */
class InventoryService
{
    /* ------------------------------------------------------------------
     |  RECEIVE
     |  Creates a new batch + an `in` ledger entry.
     | ------------------------------------------------------------------ */
    public function receive(InventoryItem $item, array $data, User $actor): InventoryBatch
    {
        $qty = (int) ($data['quantity_received'] ?? 0);
        if ($qty <= 0) {
            throw new InvalidArgumentException('Received quantity must be greater than zero.');
        }

        return DB::transaction(function () use ($item, $data, $actor, $qty) {
            $batch = InventoryBatch::create([
                'inventory_item_id'  => $item->id,
                'batch_number'       => $data['batch_number']    ?? null,
                'quantity_received'  => $qty,
                'quantity_available' => $qty,
                'expiration_date'    => $item->is_expirable ? ($data['expiration_date'] ?? null) : null,
                'date_received'      => $data['date_received']    ?? now()->toDateString(),
                'supplier'           => $data['supplier']         ?? null,
                'created_by'         => $actor->id,
            ]);

            InventoryTransaction::create([
                'inventory_batch_id' => $batch->id,
                'inventory_item_id'  => $item->id,
                'transaction_type'   => InventoryTransaction::TYPE_IN,
                'quantity'           => $qty,
                'transaction_date'   => $batch->date_received,
                'reference_note'     => $data['reference_note'] ?? 'Stock received',
                'performed_by'       => $actor->id,
            ]);

            return $batch;
        });
    }

    /* ------------------------------------------------------------------
     |  DISPENSE (FEFO)
     |  Deducts up to $qty across available batches, oldest-expiry first.
     |  Writes one `out` transaction per batch touched.
     | ------------------------------------------------------------------ */

    /**
     * @return array{consumed:int,transactions:array<int,InventoryTransaction>}
     */
    public function dispense(InventoryItem $item, int $qty, ?string $note, User $actor, ?string $date = null): array
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Dispense quantity must be greater than zero.');
        }

        $available = (int) $item->dispensable_stock;
        if ($qty > $available) {
            throw new RuntimeException(sprintf(
                'Cannot dispense %d — only %d available.',
                $qty, $available
            ));
        }

        $date ??= now()->toDateString();

        return DB::transaction(function () use ($item, $qty, $note, $actor, $date) {
            $batches = $this->dispensableBatchesFor($item);

            $remaining    = $qty;
            $transactions = [];

            foreach ($batches as $batch) {
                if ($remaining <= 0) break;

                $take = min($remaining, (int) $batch->quantity_available);
                if ($take <= 0) continue;

                $batch->decrement('quantity_available', $take);
                $remaining -= $take;

                $transactions[] = InventoryTransaction::create([
                    'inventory_batch_id' => $batch->id,
                    'inventory_item_id'  => $item->id,
                    'transaction_type'   => InventoryTransaction::TYPE_OUT,
                    'quantity'           => $take,
                    'transaction_date'   => $date,
                    'reference_note'     => $note,
                    'performed_by'       => $actor->id,
                ]);
            }

            if ($remaining > 0) {
                // Belt-and-braces — the earlier check should have caught
                // this, but if something raced through, roll the txn back.
                throw new RuntimeException('Not enough stock to fully dispense — operation rolled back.');
            }

            return ['consumed' => $qty, 'transactions' => $transactions];
        });
    }

    /* ------------------------------------------------------------------
     |  ADJUST
     |  Sets a batch's quantity_available to a given number and records
     |  the signed delta as an ADJUST ledger entry.
     | ------------------------------------------------------------------ */
    public function adjust(InventoryBatch $batch, int $newQuantity, ?string $reason, User $actor, ?string $date = null): InventoryTransaction
    {
        if ($newQuantity < 0) {
            throw new InvalidArgumentException('Adjusted quantity cannot be negative.');
        }
        if ($newQuantity > (int) $batch->quantity_received) {
            throw new InvalidArgumentException(sprintf(
                'Adjusted quantity (%d) cannot exceed originally received quantity (%d).',
                $newQuantity, $batch->quantity_received
            ));
        }

        $date ??= now()->toDateString();

        return DB::transaction(function () use ($batch, $newQuantity, $reason, $actor, $date) {
            $delta = $newQuantity - (int) $batch->quantity_available;

            if ($delta === 0) {
                // Log as a zero-quantity adjust (note-only) so the reason
                // is still captured in the audit trail.
                return InventoryTransaction::create([
                    'inventory_batch_id' => $batch->id,
                    'inventory_item_id'  => $batch->inventory_item_id,
                    'transaction_type'   => InventoryTransaction::TYPE_ADJUST,
                    'quantity'           => 0,
                    'transaction_date'   => $date,
                    'reference_note'     => $reason ?: 'No change (note only)',
                    'performed_by'       => $actor->id,
                ]);
            }

            $batch->update(['quantity_available' => $newQuantity]);

            return InventoryTransaction::create([
                'inventory_batch_id' => $batch->id,
                'inventory_item_id'  => $batch->inventory_item_id,
                'transaction_type'   => InventoryTransaction::TYPE_ADJUST,
                'quantity'           => $delta, // signed: +N or -N
                'transaction_date'   => $date,
                'reference_note'     => $reason,
                'performed_by'       => $actor->id,
            ]);
        });
    }

    /* ------------------------------------------------------------------
     |  Helpers
     | ------------------------------------------------------------------ */

    /**
     * Batches we can legitimately dispense from, ordered FEFO:
     *   1. expiration_date ASC (earliest first), NULLs last
     *   2. date_received    ASC (earliest received wins ties → FIFO)
     *
     * Expired batches are excluded for expirable items — the clinic
     * should never ship expired meds even if stock is still recorded.
     */
    public function dispensableBatchesFor(InventoryItem $item)
    {
        $today = now()->toDateString();

        $q = InventoryBatch::query()
            ->where('inventory_item_id', $item->id)
            ->where('quantity_available', '>', 0);

        if ($item->is_expirable) {
            $q->where(function ($qq) use ($today) {
                $qq->whereNull('expiration_date')
                   ->orWhereDate('expiration_date', '>=', $today);
            });
        }

        // NULLS LAST trick that works on MySQL + PostgreSQL + SQLite.
        $q->orderByRaw('expiration_date IS NULL, expiration_date ASC, date_received ASC, id ASC');

        return $q->lockForUpdate()->get();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * InventoryTransaction — an append-only ledger entry describing a
 * movement of stock (in / out / adjust / expired / return).
 *
 * Rows are created by InventoryService alongside the actual stock
 * change inside a DB transaction. This makes the running total fully
 * reconstructable from the ledger, which is the auditability anchor
 * for the Inventory module.
 */
class InventoryTransaction extends Model
{
    public const TYPE_IN      = 'in';
    public const TYPE_OUT     = 'out';
    public const TYPE_ADJUST  = 'adjust';
    public const TYPE_EXPIRED = 'expired';
    public const TYPE_RETURN  = 'return';

    public const TYPES = [
        self::TYPE_IN,
        self::TYPE_OUT,
        self::TYPE_ADJUST,
        self::TYPE_EXPIRED,
        self::TYPE_RETURN,
    ];

    public const TYPE_LABELS = [
        self::TYPE_IN      => 'Stock in',
        self::TYPE_OUT     => 'Stock out',
        self::TYPE_ADJUST  => 'Adjustment',
        self::TYPE_EXPIRED => 'Expired write-off',
        self::TYPE_RETURN  => 'Returned to supplier',
    ];

    protected $fillable = [
        'inventory_batch_id',
        'inventory_item_id',
        'transaction_type',
        'quantity',
        'transaction_date',
        'reference_note',
        'performed_by',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'quantity'         => 'integer',
    ];

    /* ------------------------------------------------------------------
     |  Relationships
     | ------------------------------------------------------------------ */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(InventoryBatch::class, 'inventory_batch_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /* ------------------------------------------------------------------
     |  Accessors
     | ------------------------------------------------------------------ */
    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->transaction_type]
            ?? ucfirst((string) $this->transaction_type);
    }

    /** +N for incoming, -N for outgoing, signed adjust for adjust. */
    public function getSignedQuantityAttribute(): int
    {
        return match ($this->transaction_type) {
            self::TYPE_IN, self::TYPE_RETURN           => (int) $this->quantity,
            self::TYPE_OUT, self::TYPE_EXPIRED         => -(int) $this->quantity,
            self::TYPE_ADJUST                          => (int) $this->quantity, // stored signed
            default                                    => (int) $this->quantity,
        };
    }

    /* ------------------------------------------------------------------
     |  Query scopes
     | ------------------------------------------------------------------ */
    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $type && in_array($type, self::TYPES, true)
            ? $query->where('transaction_type', $type)
            : $query;
    }

    public function scopeOfItem(Builder $query, int|string|null $itemId): Builder
    {
        return $itemId ? $query->where('inventory_item_id', $itemId) : $query;
    }

    public function scopeBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from) $query->whereDate('transaction_date', '>=', $from);
        if ($to)   $query->whereDate('transaction_date', '<=', $to);
        return $query;
    }

    public function scopeByUser(Builder $query, int|string|null $userId): Builder
    {
        return $userId ? $query->where('performed_by', $userId) : $query;
    }
}

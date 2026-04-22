<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * InventoryBatch — a specific shipment / lot received for an item.
 *
 * Stock lives here, not on InventoryItem. `quantity_received` is
 * historical/immutable after receiving; `quantity_available` is what's
 * left on the shelf and decreases as stock is dispensed or adjusted.
 */
class InventoryBatch extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'batch_number',
        'quantity_received',
        'quantity_available',
        'expiration_date',
        'date_received',
        'supplier',
        'created_by',
    ];

    protected $casts = [
        'expiration_date'    => 'date',
        'date_received'      => 'date',
        'quantity_received'  => 'integer',
        'quantity_available' => 'integer',
    ];

    /* ------------------------------------------------------------------
     |  Relationships
     | ------------------------------------------------------------------ */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class, 'inventory_batch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /* ------------------------------------------------------------------
     |  State helpers
     | ------------------------------------------------------------------ */
    public function isExpired(): bool
    {
        return $this->expiration_date !== null
            && $this->expiration_date->isPast();
    }

    /** Expires within the near-expiry window but not yet expired. */
    public function isNearExpiry(int $days = InventoryItem::NEAR_EXPIRY_DAYS): bool
    {
        if (! $this->expiration_date) return false;
        if ($this->isExpired())       return false;

        return $this->expiration_date->diffInDays(now()->startOfDay(), absolute: false) >= -$days;
    }

    public function daysUntilExpiry(): ?int
    {
        if (! $this->expiration_date) return null;
        return (int) now()->startOfDay()->diffInDays($this->expiration_date, absolute: false);
    }

    /* ------------------------------------------------------------------
     |  Query scopes
     | ------------------------------------------------------------------ */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('quantity_available', '>', 0);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull('expiration_date')
            ->whereDate('expiration_date', '<', now()->toDateString());
    }

    /** Expiring within $days from today (inclusive), not yet expired. */
    public function scopeNearExpiry(Builder $query, int $days = InventoryItem::NEAR_EXPIRY_DAYS): Builder
    {
        $today  = now()->toDateString();
        $cutoff = now()->addDays($days)->toDateString();

        return $query->whereNotNull('expiration_date')
            ->whereDate('expiration_date', '>=', $today)
            ->whereDate('expiration_date', '<=', $cutoff);
    }
}

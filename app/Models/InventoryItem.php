<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * InventoryItem — the catalog entry (e.g. "Paracetamol 500mg tab").
 *
 * Stock quantities live on `InventoryBatch`. Accessors on this class
 * surface the derived totals (available / expired / near expiry) so
 * Blade views never have to run aggregates themselves.
 *
 * The "dispensable" total excludes expired batches by policy — a
 * clinic should never dispense an expired medicine even if it is
 * physically still on the shelf.
 */
class InventoryItem extends Model
{
    public const STATUS_ACTIVE       = 'active';
    public const STATUS_INACTIVE     = 'inactive';
    public const STATUS_DISCONTINUED = 'discontinued';

    public const STATUSES = [
        self::STATUS_ACTIVE,
        self::STATUS_INACTIVE,
        self::STATUS_DISCONTINUED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_ACTIVE       => 'Active',
        self::STATUS_INACTIVE     => 'Inactive',
        self::STATUS_DISCONTINUED => 'Discontinued',
    ];

    /** Days-out window for "near expiry". */
    public const NEAR_EXPIRY_DAYS = 30;

    protected $fillable = [
        'category_id',
        'item_name',
        'description',
        'unit',
        'reorder_level',
        'is_expirable',
        'status',
    ];

    protected $casts = [
        'is_expirable'  => 'boolean',
        'reorder_level' => 'integer',
    ];

    /* ------------------------------------------------------------------
     |  Relationships
     | ------------------------------------------------------------------ */
    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'category_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class, 'inventory_item_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class, 'inventory_item_id');
    }

    /* ------------------------------------------------------------------
     |  Accessors — derived stock info
     | ------------------------------------------------------------------ */

    /** Raw total on-shelf regardless of expiration. */
    public function getTotalStockAttribute(): int
    {
        if ($this->relationLoaded('batches')) {
            return (int) $this->batches->sum('quantity_available');
        }
        return (int) $this->batches()->sum('quantity_available');
    }

    /**
     * Stock that is actually safe to dispense — excludes expired batches
     * for expirable items. This is the number shown in alerts / forms.
     */
    public function getDispensableStockAttribute(): int
    {
        $today = now()->toDateString();

        if ($this->relationLoaded('batches')) {
            return (int) $this->batches
                ->filter(function (InventoryBatch $b) use ($today) {
                    if ($b->quantity_available <= 0) return false;
                    if (! $this->is_expirable)       return true;
                    return ! $b->expiration_date || $b->expiration_date->toDateString() >= $today;
                })
                ->sum('quantity_available');
        }

        return (int) $this->batches()
            ->where('quantity_available', '>', 0)
            ->where(function (Builder $q) use ($today) {
                if (! $this->is_expirable) return;
                $q->whereNull('expiration_date')
                  ->orWhereDate('expiration_date', '>=', $today);
            })
            ->sum('quantity_available');
    }

    /** Quantity sitting on expired batches (exists for reporting). */
    public function getExpiredStockAttribute(): int
    {
        if (! $this->is_expirable) return 0;
        $today = now()->toDateString();

        if ($this->relationLoaded('batches')) {
            return (int) $this->batches
                ->filter(fn (InventoryBatch $b) =>
                    $b->expiration_date && $b->expiration_date->toDateString() < $today
                    && $b->quantity_available > 0
                )
                ->sum('quantity_available');
        }

        return (int) $this->batches()
            ->whereNotNull('expiration_date')
            ->whereDate('expiration_date', '<', $today)
            ->where('quantity_available', '>', 0)
            ->sum('quantity_available');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    /* ------------------------------------------------------------------
     |  Stock condition helpers
     | ------------------------------------------------------------------ */
    public function isLowStock(): bool
    {
        return $this->dispensable_stock <= (int) $this->reorder_level;
    }

    public function isOutOfStock(): bool
    {
        return $this->dispensable_stock <= 0;
    }

    /* ------------------------------------------------------------------
     |  Query scopes
     | ------------------------------------------------------------------ */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') return $query;

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';
        return $query->where(function (Builder $q) use ($like) {
            $q->where('item_name', 'like', $like)
              ->orWhere('description', 'like', $like)
              ->orWhere('unit', 'like', $like);
        });
    }

    public function scopeOfCategory(Builder $query, int|string|null $id): Builder
    {
        return $id ? $query->where('category_id', $id) : $query;
    }

    public function scopeOfStatus(Builder $query, ?string $status): Builder
    {
        return $status && in_array($status, self::STATUSES, true)
            ? $query->where('status', $status)
            : $query;
    }

    public function scopeExpirable(Builder $query, ?string $flag): Builder
    {
        if ($flag === 'yes') return $query->where('is_expirable', true);
        if ($flag === 'no')  return $query->where('is_expirable', false);
        return $query;
    }
}

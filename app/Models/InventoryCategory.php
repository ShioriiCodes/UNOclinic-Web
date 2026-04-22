<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * InventoryCategory — the bucket an inventory item belongs to
 * (e.g. Medicine, Medical Supply, Equipment, Commodity).
 *
 * Categories are referenced with `restrictOnDelete` at the DB level,
 * so we intentionally do NOT provide a destroy flow until an admin
 * can safely reassign/remove dependent items.
 */
class InventoryCategory extends Model
{
    public const NAME_MEDICINE       = 'Medicine';
    public const NAME_MEDICAL_SUPPLY = 'Medical Supply';
    public const NAME_EQUIPMENT      = 'Equipment';
    public const NAME_COMMODITY      = 'Commodity';

    public const DEFAULTS = [
        self::NAME_MEDICINE       => 'Drugs and medications dispensed by the clinic.',
        self::NAME_MEDICAL_SUPPLY => 'Consumable medical supplies (gauze, cotton, alcohol, etc.).',
        self::NAME_EQUIPMENT      => 'Durable clinic equipment and instruments.',
        self::NAME_COMMODITY      => 'General commodities and non-medical stock.',
    ];

    protected $fillable = ['name', 'description'];

    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class, 'category_id');
    }
}

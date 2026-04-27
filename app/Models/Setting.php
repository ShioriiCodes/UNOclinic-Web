<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Setting
 *
 * Lightweight key/value runtime configuration store.
 */
class Setting extends Model
{
    protected $fillable = [
        'setting_key',
        'setting_value',
        'description',
    ];

    /**
     * Read one setting by key.
     */
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()
            ->where('setting_key', $key)
            ->first();

        return $row?->setting_value ?? $default;
    }

    /**
     * Upsert one setting by key.
     */
    public static function setValue(string $key, mixed $value, ?string $description = null): static
    {
        return static::query()->updateOrCreate(
            ['setting_key' => $key],
            [
                'setting_value' => $value !== null ? (string) $value : null,
                'description'   => $description,
            ]
        );
    }
}


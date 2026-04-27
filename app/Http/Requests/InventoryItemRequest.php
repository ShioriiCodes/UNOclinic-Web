<?php

namespace App\Http\Requests;

use App\Models\InventoryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create/update form for an InventoryItem (master list entry).
 *
 * Admin and staff may both submit this form (role gating happens at
 * the route layer). This request only validates that the row-level
 * data is well-formed.
 */
class InventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user !== null && ($user->isAdmin() || $user->isStaff());
    }

    public function rules(): array
    {
        $itemId = $this->route('item')?->id;

        return [
            'category_id'   => ['required', 'integer', 'exists:inventory_categories,id'],
            'item_name'     => [
                'required', 'string', 'max:150',
                // Prevent duplicates within the same category.
                Rule::unique('inventory_items', 'item_name')
                    ->where(fn ($q) => $q->where('category_id', $this->input('category_id')))
                    ->ignore($itemId),
            ],
            'description'   => ['nullable', 'string', 'max:255'],
            'unit'          => ['required', 'string', 'max:30'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'is_expirable'  => ['required', 'boolean'],
            'status'        => ['required', Rule::in(InventoryItem::STATUSES)],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id'   => 'category',
            'item_name'     => 'item name',
            'reorder_level' => 'reorder level',
            'is_expirable'  => 'expirable flag',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Checkbox inputs arrive only when checked.
        $this->merge([
            'is_expirable' => $this->boolean('is_expirable'),
        ]);

        foreach (['description'] as $key) {
            if ($this->has($key) && $this->input($key) === '') {
                $this->merge([$key => null]);
            }
        }
    }
}

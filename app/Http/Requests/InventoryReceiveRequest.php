<?php

namespace App\Http\Requests;

use App\Models\InventoryItem;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Receive stock — creates a new batch for an existing item.
 *
 * The controller resolves the item from the route, so this form only
 * validates the batch-level fields. `expiration_date` is conditionally
 * required: if the item is expirable, we still allow leaving it blank
 * (the real world has unlabelled samples) but we strongly encourage it.
 */
class InventoryReceiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user !== null && ($user->isAdmin() || $user->isStaff());
    }

    public function rules(): array
    {
        /** @var InventoryItem|null $item */
        $item = $this->route('item');

        return [
            'batch_number'      => ['nullable', 'string', 'max:60'],
            'quantity_received' => ['required', 'integer', 'min:1'],
            'date_received'     => ['required', 'date', 'before_or_equal:today'],
            'expiration_date'   => [
                $item && $item->is_expirable ? 'nullable' : 'prohibited',
                'date',
                'after:date_received',
            ],
            'supplier'          => ['nullable', 'string', 'max:150'],
            'reference_note'    => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'quantity_received' => 'quantity received',
            'date_received'     => 'date received',
            'expiration_date'   => 'expiration date',
            'batch_number'      => 'batch number',
            'reference_note'    => 'reference note',
        ];
    }

    public function messages(): array
    {
        return [
            'expiration_date.prohibited' => 'This item is not flagged as expirable.',
            'expiration_date.after'      => 'Expiration must be after the date received.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['batch_number', 'supplier', 'reference_note', 'expiration_date'] as $key) {
            if ($this->has($key) && $this->input($key) === '') {
                $this->merge([$key => null]);
            }
        }
    }
}

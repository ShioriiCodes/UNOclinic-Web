<?php

namespace App\Http\Requests;

use App\Models\InventoryItem;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dispense stock — deducts qty from the item's batches via FEFO.
 *
 * We rely on the service to enforce "cannot dispense more than
 * available" as the authoritative check (batches may race), but we
 * also short-circuit here for a friendlier validation message.
 */
class InventoryDispenseRequest extends FormRequest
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
        $max  = $item ? (int) $item->dispensable_stock : null;

        return [
            'quantity'         => array_filter([
                'required', 'integer', 'min:1',
                $max !== null ? 'max:' . max($max, 1) : null,
            ]),
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'reference_note'   => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        /** @var InventoryItem|null $item */
        $item = $this->route('item');
        $available = $item ? (int) $item->dispensable_stock : 0;

        return [
            'quantity.max' => "Cannot dispense more than the available stock ({$available}).",
        ];
    }

    public function attributes(): array
    {
        return [
            'transaction_date' => 'date',
            'reference_note'   => 'purpose',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('transaction_date')) {
            $this->merge(['transaction_date' => now()->toDateString()]);
        }
        if ($this->has('reference_note') && $this->input('reference_note') === '') {
            $this->merge(['reference_note' => null]);
        }
    }
}

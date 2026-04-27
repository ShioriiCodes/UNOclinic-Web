<?php

namespace App\Http\Requests;

use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adjust stock — sets a specific batch's `quantity_available` to an
 * absolute value. The controller computes the signed delta and writes
 * it to the ledger.
 *
 * Using "resulting quantity" (instead of +/- delta) matches how staff
 * recount a shelf — they see a number, they type that number.
 *
 * The target batch is chosen via `batch_id` in the body, scoped to the
 * item from the route so no batch from another item can be touched.
 */
class InventoryAdjustRequest extends FormRequest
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
            'batch_id' => [
                'required', 'integer',
                Rule::exists('inventory_batches', 'id')->where(
                    fn ($q) => $item ? $q->where('inventory_item_id', $item->id) : $q
                ),
            ],
            'new_quantity'     => ['required', 'integer', 'min:0'],
            'reason'           => ['required', 'string', 'max:255'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->has('batch_id') || $v->errors()->has('new_quantity')) return;

            $batch = InventoryBatch::find($this->input('batch_id'));
            if (! $batch) return;

            if ((int) $this->input('new_quantity') > (int) $batch->quantity_received) {
                $v->errors()->add(
                    'new_quantity',
                    "Resulting quantity cannot exceed the batch's received quantity ({$batch->quantity_received})."
                );
            }
        });
    }

    public function attributes(): array
    {
        return [
            'batch_id'         => 'batch',
            'new_quantity'     => 'resulting quantity',
            'transaction_date' => 'date',
            'reason'           => 'reason',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('transaction_date')) {
            $this->merge(['transaction_date' => now()->toDateString()]);
        }
    }
}

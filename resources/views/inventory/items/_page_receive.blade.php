@php
    /**
     * Shared receive-stock form page.
     * Expects: $area, $item
     */
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.inventory.items.show", $item) }}" class="page-header__back">
            &larr; {{ $item->item_name }}
        </a>
        <h1>Receive stock</h1>
        <p class="sub">Creates a new batch and logs an IN transaction for auditability.</p>
    </div>
</div>

<div class="inv-receive-wrap">
    <form method="POST"
          action="{{ route("{$area}.inventory.items.receive.store", $item) }}"
          class="card inv-form inv-form--receive"
          novalidate>
        @csrf

        <div class="form-section">
            <h2 class="form-section__title">Item</h2>
            <p class="inv-readonly">
                <strong>{{ $item->item_name }}</strong>
                @if ($item->category) — {{ $item->category->name }} @endif
                &middot; unit: {{ $item->unit }}
                &middot; reorder at {{ $item->reorder_level }}
                @if (! $item->is_expirable)
                    <br><span class="text-secondary">This item is flagged as non-expirable — expiration is not tracked.</span>
                @endif
            </p>
        </div>

        <div class="form-section">
            <h2 class="form-section__title">Batch details</h2>

            <div class="form-row">
                <div class="form-group">
                    <label for="batch_number">Batch number</label>
                    <input type="text" id="batch_number" name="batch_number" maxlength="60"
                           class="form-control"
                           value="{{ old('batch_number') }}"
                           placeholder="Optional — as printed on the box/lot">
                    @error('batch_number') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label for="supplier">Supplier</label>
                    <input type="text" id="supplier" name="supplier" maxlength="150"
                           class="form-control"
                           value="{{ old('supplier') }}"
                           placeholder="Optional — source of the stock">
                    @error('supplier') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="quantity_received">Quantity received <span class="req">*</span></label>
                    <input type="number" id="quantity_received" name="quantity_received" min="1"
                           class="form-control" required
                           value="{{ old('quantity_received') }}">
                    <span class="form-help">In {{ $item->unit }}.</span>
                    @error('quantity_received') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label for="date_received">Date received <span class="req">*</span></label>
                    <input type="date" id="date_received" name="date_received"
                           class="form-control" required
                           value="{{ old('date_received', now()->toDateString()) }}"
                           max="{{ now()->toDateString() }}">
                    @error('date_received') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($item->is_expirable)
                <div class="form-group">
                    <label for="expiration_date">Expiration date</label>
                    <input type="date" id="expiration_date" name="expiration_date"
                           class="form-control"
                           value="{{ old('expiration_date') }}">
                    <span class="form-help">
                        Strongly recommended. Near-expiry alerts trigger {{ \App\Models\InventoryItem::NEAR_EXPIRY_DAYS }} days before this date.
                    </span>
                    @error('expiration_date') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="form-group">
                <label for="reference_note">Reference note</label>
                <input type="text" id="reference_note" name="reference_note" maxlength="255"
                       class="form-control"
                       value="{{ old('reference_note') }}"
                       placeholder="Optional — PO number, DR number, donation note, etc.">
                @error('reference_note') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="form-actions">
            <a href="{{ route("{$area}.inventory.items.show", $item) }}" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-primary">Receive stock</button>
        </div>
    </form>
</div>

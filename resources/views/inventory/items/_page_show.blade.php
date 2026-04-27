@php
    use App\Models\InventoryItem;

    /**
     * Shared item details page (admin + staff).
     * Expects: $area, $item, $batches, $recentTransactions
     */
    $dispensable = $item->dispensable_stock;
    $total       = $item->total_stock;
    $expired     = $item->expired_stock;
    $stockPill   = $item->isOutOfStock() ? 'out' : ($item->isLowStock() ? 'low' : 'ok');

    $availableBatches = $batches->where('quantity_available', '>', 0);
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.inventory.items.index") }}" class="page-header__back">&larr; Items</a>
        <h1>{{ $item->item_name }}</h1>
        <p class="sub">
            <span class="status-pill status-pill--{{ $item->status }}">{{ $item->status_label }}</span>
            @if ($item->category)
                &middot; {{ $item->category->name }}
            @endif
            &middot; unit: {{ $item->unit }}
        </p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.inventory.items.edit", $item) }}" class="btn btn-accent">Edit item</a>
        <a href="{{ route("{$area}.inventory.items.receive", $item) }}" class="btn btn-primary">Receive stock</a>
    </div>
</div>

{{-- Stock summary --}}
<div class="inv-summary inv-summary--item">
    <div class="inv-card inv-card--stock">
        <span class="inv-card__label">Dispensable stock</span>
        <span class="inv-card__value">
            <span class="stock-pill stock-pill--{{ $stockPill }}">{{ $dispensable }}</span>
            <span class="inv-card__unit">{{ $item->unit }}</span>
        </span>
        <span class="inv-card__sub">
            @if ($item->isOutOfStock())
                Out of stock
            @elseif ($item->isLowStock())
                Below reorder level ({{ $item->reorder_level }})
            @else
                Above reorder level ({{ $item->reorder_level }})
            @endif
        </span>
    </div>
    <div class="inv-card">
        <span class="inv-card__label">Total on shelf</span>
        <span class="inv-card__value">{{ $total }} <span class="inv-card__unit">{{ $item->unit }}</span></span>
        <span class="inv-card__sub">across {{ $batches->count() }} batch(es)</span>
    </div>
    @if ($item->is_expirable)
        <div class="inv-card {{ $expired > 0 ? 'inv-card--alert' : '' }}">
            <span class="inv-card__label">Expired (on shelf)</span>
            <span class="inv-card__value">{{ $expired }} <span class="inv-card__unit">{{ $item->unit }}</span></span>
            <span class="inv-card__sub">Not counted as dispensable.</span>
        </div>
    @endif
    <div class="inv-card">
        <span class="inv-card__label">Expirable</span>
        <span class="inv-card__value">{{ $item->is_expirable ? 'Yes' : 'No' }}</span>
        @if ($item->is_expirable)
            <span class="inv-card__sub">Near-expiry at {{ InventoryItem::NEAR_EXPIRY_DAYS }} days.</span>
        @else
            <span class="inv-card__sub">Expiration not tracked.</span>
        @endif
    </div>
</div>

@if ($item->description)
    <section class="card inv-panel">
        <header class="inv-panel__head"><h2>Description</h2></header>
        <p>{{ $item->description }}</p>
    </section>
@endif

{{-- Quick stock actions (dispense + adjust) --}}
<section class="card inv-panel inv-actions-card">
    <header class="inv-panel__head">
        <h2>Stock actions</h2>
    </header>

    <div class="inv-action-grid">
        {{-- Dispense (FEFO) --}}
        <div class="inv-action">
            <h3 class="inv-action__title">Dispense</h3>
            <p class="inv-action__hint">Deducts from the earliest-expiring batch first (FEFO).</p>
            @if ($dispensable <= 0)
                <p class="text-secondary">No dispensable stock available.</p>
            @else
                <form method="POST" action="{{ route("{$area}.inventory.items.dispense", $item) }}" class="inv-form">
                    @csrf
                    <div class="form-row">
                        <div class="form-group">
                            <label for="dispense_qty">Quantity <span class="req">*</span></label>
                            <input type="number" id="dispense_qty" name="quantity" min="1" max="{{ $dispensable }}"
                                   class="form-control" value="{{ old('quantity', 1) }}" required>
                            <span class="form-help">Up to {{ $dispensable }} {{ $item->unit }} available.</span>
                        </div>
                        <div class="form-group">
                            <label for="dispense_date">Date <span class="req">*</span></label>
                            <input type="date" id="dispense_date" name="transaction_date"
                                   class="form-control" value="{{ old('transaction_date', now()->toDateString()) }}"
                                   max="{{ now()->toDateString() }}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="dispense_note">Purpose / reference</label>
                        <input type="text" id="dispense_note" name="reference_note" maxlength="255"
                               class="form-control" value="{{ old('reference_note') }}"
                               placeholder="e.g. Dispensed to Visit #123 — headache">
                    </div>
                    @error('quantity')         <p class="form-error">{{ $message }}</p> @enderror
                    @error('reference_note')   <p class="form-error">{{ $message }}</p> @enderror
                    @error('transaction_date') <p class="form-error">{{ $message }}</p> @enderror
                    <button type="submit" class="btn btn-primary">Dispense</button>
                </form>
            @endif
        </div>

        {{-- Adjust (per batch) --}}
        <div class="inv-action">
            <h3 class="inv-action__title">Adjust a batch</h3>
            <p class="inv-action__hint">Corrects the on-shelf count of a specific batch (damage, recount, write-off).</p>
            @if ($batches->isEmpty())
                <p class="text-secondary">Receive stock first before adjusting.</p>
            @else
                <form method="POST" action="{{ route("{$area}.inventory.items.adjust", $item) }}" class="inv-form">
                    @csrf
                    <div class="form-group">
                        <label for="adjust_batch">Batch <span class="req">*</span></label>
                        <select id="adjust_batch" name="batch_id" class="form-control" required>
                            @foreach ($batches as $b)
                                <option value="{{ $b->id }}"
                                    data-received="{{ $b->quantity_received }}"
                                    data-available="{{ $b->quantity_available }}"
                                    @selected(old('batch_id') == $b->id)>
                                    {{ $b->batch_number ?: 'Batch #' . $b->id }}
                                    — {{ $b->quantity_available }}/{{ $b->quantity_received }} {{ $item->unit }}
                                    @if ($b->expiration_date) (exp {{ $b->expiration_date->format('M j, Y') }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="adjust_new">Resulting quantity <span class="req">*</span></label>
                            <input type="number" id="adjust_new" name="new_quantity" min="0"
                                   class="form-control" value="{{ old('new_quantity') }}" required>
                            <span class="form-help" id="adjust_hint"></span>
                        </div>
                        <div class="form-group">
                            <label for="adjust_date">Date <span class="req">*</span></label>
                            <input type="date" id="adjust_date" name="transaction_date"
                                   class="form-control" value="{{ old('transaction_date', now()->toDateString()) }}"
                                   max="{{ now()->toDateString() }}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="adjust_reason">Reason <span class="req">*</span></label>
                        <input type="text" id="adjust_reason" name="reason" maxlength="255"
                               class="form-control" value="{{ old('reason') }}"
                               placeholder="e.g. Recount after month-end, broken vial, etc." required>
                    </div>
                    @error('batch_id')         <p class="form-error">{{ $message }}</p> @enderror
                    @error('new_quantity')     <p class="form-error">{{ $message }}</p> @enderror
                    @error('reason')           <p class="form-error">{{ $message }}</p> @enderror
                    @error('transaction_date') <p class="form-error">{{ $message }}</p> @enderror
                    <button type="submit" class="btn btn-accent">Save adjustment</button>
                </form>
            @endif
        </div>
    </div>
</section>

{{-- Batches list --}}
<section class="card inv-panel">
    <header class="inv-panel__head">
        <h2>Batches</h2>
        <a href="{{ route("{$area}.inventory.items.receive", $item) }}" class="inv-panel__link">+ Receive stock</a>
    </header>
    @if ($batches->isEmpty())
        <p class="inv-panel__empty text-secondary">No batches have been received for this item yet.</p>
    @else
        <div class="table-scroll">
            <table class="uno-table">
                <thead>
                    <tr>
                        <th scope="col">Batch #</th>
                        <th scope="col">Received</th>
                        <th scope="col">Expires</th>
                        <th scope="col">Received qty</th>
                        <th scope="col">Available</th>
                        <th scope="col">Supplier</th>
                        <th scope="col">By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($batches as $b)
                        @php
                            $rowClass = '';
                            if ($b->isExpired())         $rowClass = 'row--expired';
                            elseif ($b->isNearExpiry())  $rowClass = 'row--near';
                            elseif ($b->quantity_available <= 0) $rowClass = 'row--empty';
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td>{{ $b->batch_number ?: '—' }}</td>
                            <td>{{ $b->date_received?->format('M j, Y') }}</td>
                            <td>
                                @if ($b->expiration_date)
                                    @if ($b->isExpired())
                                        <span class="alert-badge alert-badge--expired">{{ $b->expiration_date->format('M j, Y') }}</span>
                                    @elseif ($b->isNearExpiry())
                                        <span class="alert-badge alert-badge--near">{{ $b->expiration_date->format('M j, Y') }}</span>
                                    @else
                                        {{ $b->expiration_date->format('M j, Y') }}
                                    @endif
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td>{{ $b->quantity_received }}</td>
                            <td><strong>{{ $b->quantity_available }}</strong></td>
                            <td>{{ $b->supplier ?: '—' }}</td>
                            <td>{{ $b->creator?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

{{-- Recent transactions --}}
<section class="card inv-panel">
    <header class="inv-panel__head">
        <h2>Recent transactions</h2>
        <a href="{{ route("{$area}.inventory.transactions", ['item_id' => $item->id]) }}" class="inv-panel__link">Full history</a>
    </header>
    @if ($recentTransactions->isEmpty())
        <p class="inv-panel__empty text-secondary">No transactions recorded for this item.</p>
    @else
        <div class="table-scroll">
            <table class="uno-table">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Type</th>
                        <th scope="col">Batch</th>
                        <th scope="col">Qty</th>
                        <th scope="col">Note</th>
                        <th scope="col">By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recentTransactions as $t)
                        <tr>
                            <td>{{ $t->transaction_date?->format('M j, Y') }}</td>
                            <td><span class="txn-pill txn-pill--{{ $t->transaction_type }}">{{ $t->type_label }}</span></td>
                            <td>{{ $t->batch?->batch_number ?: '—' }}</td>
                            <td class="text-right"><strong>{{ $t->signed_quantity > 0 ? '+' : '' }}{{ $t->signed_quantity }}</strong></td>
                            <td class="col-wrap">{{ $t->reference_note ?: '—' }}</td>
                            <td>{{ $t->performer?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<script>
    // Progressive enhancement for the "adjust" form: hint the max
    // when the user picks a batch, so they see the ceiling up front.
    (function () {
        const select = document.getElementById('adjust_batch');
        const input  = document.getElementById('adjust_new');
        const hint   = document.getElementById('adjust_hint');
        if (!select || !input || !hint) return;

        function sync() {
            const opt = select.options[select.selectedIndex];
            if (!opt) return;
            const received  = parseInt(opt.dataset.received || '0', 10);
            const available = parseInt(opt.dataset.available || '0', 10);
            input.setAttribute('max', String(received));
            hint.textContent = 'Current: ' + available + ' / ' + received + '. Max resulting quantity: ' + received + '.';
        }

        select.addEventListener('change', sync);
        sync();
    })();
</script>

@php
    /**
     * Shared inventory dashboard body (admin + staff).
     *
     * Expects:
     *   $area              — 'admin'|'staff'
     *   $summary           — associative array of headline counts
     *   $lowStockItems     — Collection<InventoryItem>
     *   $nearExpiryBatches — Collection<InventoryBatch>
     *   $expiredBatches    — Collection<InventoryBatch>
     *   $recentTransactions — Collection<InventoryTransaction>
     */
@endphp

<div class="page-header">
    <div>
        <h1>Inventory</h1>
        <p class="sub">Clinic stock overview — items, batches, alerts, and stock movement.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.inventory.items.create") }}" class="btn btn-primary">+ New item</a>
        <a href="{{ route("{$area}.inventory.items.index") }}" class="btn btn-outline">Item master list</a>
        <a href="{{ route("{$area}.inventory.alerts") }}" class="btn btn-outline">Alerts</a>
    </div>
</div>

<div class="inv-summary">
    <div class="inv-card inv-card--total">
        <span class="inv-card__label">Active items</span>
        <span class="inv-card__value">{{ $summary['active_items'] ?? 0 }}</span>
        <span class="inv-card__sub">of {{ $summary['total_items'] ?? 0 }} total</span>
    </div>
    <div class="inv-card inv-card--stock">
        <span class="inv-card__label">Batches on shelf</span>
        <span class="inv-card__value">{{ $summary['total_batches'] ?? 0 }}</span>
        <span class="inv-card__sub">with available stock</span>
    </div>
    <div class="inv-card inv-card--low {{ ($summary['low_stock'] ?? 0) > 0 ? 'inv-card--alert' : '' }}">
        <span class="inv-card__label">Low stock</span>
        <span class="inv-card__value">{{ $summary['low_stock'] ?? 0 }}</span>
        <a href="{{ route("{$area}.inventory.alerts", ['kind' => 'low']) }}" class="inv-card__link">View &rarr;</a>
    </div>
    <div class="inv-card inv-card--near {{ ($summary['near_expiry'] ?? 0) > 0 ? 'inv-card--alert' : '' }}">
        <span class="inv-card__label">Near expiry</span>
        <span class="inv-card__value">{{ $summary['near_expiry'] ?? 0 }}</span>
        <a href="{{ route("{$area}.inventory.alerts", ['kind' => 'near']) }}" class="inv-card__link">View &rarr;</a>
    </div>
    <div class="inv-card inv-card--expired {{ ($summary['expired'] ?? 0) > 0 ? 'inv-card--alert' : '' }}">
        <span class="inv-card__label">Expired</span>
        <span class="inv-card__value">{{ $summary['expired'] ?? 0 }}</span>
        <a href="{{ route("{$area}.inventory.alerts", ['kind' => 'expired']) }}" class="inv-card__link">View &rarr;</a>
    </div>
</div>

<div class="inv-grid">
    {{-- Low stock --}}
    <section class="card inv-panel">
        <header class="inv-panel__head">
            <h2>Low stock items</h2>
            <a href="{{ route("{$area}.inventory.alerts", ['kind' => 'low']) }}" class="inv-panel__link">See all</a>
        </header>
        @if ($lowStockItems->isEmpty())
            <p class="text-secondary inv-panel__empty">All active items are above their reorder level.</p>
        @else
            <ul class="inv-list">
                @foreach ($lowStockItems as $item)
                    <li class="inv-list__row">
                        <div class="inv-list__body">
                            <a href="{{ route("{$area}.inventory.items.show", $item) }}" class="inv-list__title">{{ $item->item_name }}</a>
                            <span class="inv-list__meta">{{ $item->category?->name }} &middot; reorder at {{ $item->reorder_level }} {{ $item->unit }}</span>
                        </div>
                        <span class="stock-pill stock-pill--{{ $item->isOutOfStock() ? 'out' : 'low' }}">
                            {{ $item->dispensable_stock }} {{ $item->unit }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Near expiry --}}
    <section class="card inv-panel">
        <header class="inv-panel__head">
            <h2>Batches expiring soon</h2>
            <a href="{{ route("{$area}.inventory.alerts", ['kind' => 'near']) }}" class="inv-panel__link">See all</a>
        </header>
        @if ($nearExpiryBatches->isEmpty())
            <p class="text-secondary inv-panel__empty">No batches are within the {{ \App\Models\InventoryItem::NEAR_EXPIRY_DAYS }}-day window.</p>
        @else
            <ul class="inv-list">
                @foreach ($nearExpiryBatches as $b)
                    <li class="inv-list__row">
                        <div class="inv-list__body">
                            <a href="{{ route("{$area}.inventory.items.show", $b->item) }}" class="inv-list__title">{{ $b->item?->item_name }}</a>
                            <span class="inv-list__meta">
                                {{ $b->batch_number ?: 'No batch #' }} &middot; {{ $b->quantity_available }} {{ $b->item?->unit }}
                            </span>
                        </div>
                        <span class="alert-badge alert-badge--near">
                            exp {{ $b->expiration_date?->format('M j, Y') }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Expired --}}
    <section class="card inv-panel">
        <header class="inv-panel__head">
            <h2>Expired on shelf</h2>
            <a href="{{ route("{$area}.inventory.alerts", ['kind' => 'expired']) }}" class="inv-panel__link">See all</a>
        </header>
        @if ($expiredBatches->isEmpty())
            <p class="text-secondary inv-panel__empty">No expired batches on shelf.</p>
        @else
            <ul class="inv-list">
                @foreach ($expiredBatches as $b)
                    <li class="inv-list__row">
                        <div class="inv-list__body">
                            <a href="{{ route("{$area}.inventory.items.show", $b->item) }}" class="inv-list__title">{{ $b->item?->item_name }}</a>
                            <span class="inv-list__meta">
                                {{ $b->batch_number ?: 'No batch #' }} &middot; {{ $b->quantity_available }} {{ $b->item?->unit }}
                            </span>
                        </div>
                        <span class="alert-badge alert-badge--expired">
                            expired {{ $b->expiration_date?->format('M j, Y') }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Recent transactions --}}
    <section class="card inv-panel inv-panel--wide">
        <header class="inv-panel__head">
            <h2>Recent stock movement</h2>
            <a href="{{ route("{$area}.inventory.transactions") }}" class="inv-panel__link">View full ledger</a>
        </header>
        @if ($recentTransactions->isEmpty())
            <p class="text-secondary inv-panel__empty">No transactions recorded yet.</p>
        @else
            <div class="table-scroll">
                <table class="uno-table">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Item</th>
                            <th scope="col">Type</th>
                            <th scope="col">Qty</th>
                            <th scope="col">Reference</th>
                            <th scope="col">By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentTransactions as $t)
                            <tr>
                                <td>{{ $t->transaction_date?->format('M j, Y') }}</td>
                                <td>{{ $t->item?->item_name ?? '—' }}</td>
                                <td><span class="txn-pill txn-pill--{{ $t->transaction_type }}">{{ $t->type_label }}</span></td>
                                <td class="text-right"><strong>{{ $t->signed_quantity > 0 ? '+' : '' }}{{ $t->signed_quantity }}</strong></td>
                                <td class="col-wrap">{{ \Illuminate\Support\Str::limit($t->reference_note, 60) ?: '—' }}</td>
                                <td>{{ $t->performer?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>

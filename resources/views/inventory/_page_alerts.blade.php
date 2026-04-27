@php
    use App\Models\InventoryItem;

    /**
     * Shared alerts page body (admin + staff).
     *
     * Expects: $area, $kind, $lowStock, $nearExpiry, $expired, $counts
     */
    $near = InventoryItem::NEAR_EXPIRY_DAYS;
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.inventory.index") }}" class="page-header__back">&larr; Inventory</a>
        <h1>Inventory alerts</h1>
        <p class="sub">Items and batches that need attention.</p>
    </div>
</div>

<nav class="inv-tabs" aria-label="Alert categories">
    <a href="{{ route("{$area}.inventory.alerts") }}"
       class="inv-tabs__tab @if($kind === 'all') inv-tabs__tab--active @endif">
        All
    </a>
    <a href="{{ route("{$area}.inventory.alerts", ['kind' => 'low']) }}"
       class="inv-tabs__tab @if($kind === 'low') inv-tabs__tab--active @endif">
        Low stock <span class="inv-tabs__count">{{ $counts['low'] ?? 0 }}</span>
    </a>
    <a href="{{ route("{$area}.inventory.alerts", ['kind' => 'near']) }}"
       class="inv-tabs__tab @if($kind === 'near') inv-tabs__tab--active @endif">
        Near expiry <span class="inv-tabs__count">{{ $counts['near'] ?? 0 }}</span>
    </a>
    <a href="{{ route("{$area}.inventory.alerts", ['kind' => 'expired']) }}"
       class="inv-tabs__tab @if($kind === 'expired') inv-tabs__tab--active @endif">
        Expired <span class="inv-tabs__count">{{ $counts['expired'] ?? 0 }}</span>
    </a>
</nav>

@if (in_array($kind, ['all', 'low'], true))
    <section class="card inv-panel">
        <header class="inv-panel__head">
            <h2>Low stock items</h2>
            <span class="text-secondary">Dispensable stock &le; reorder level</span>
        </header>
        @if ($lowStock->isEmpty())
            <p class="inv-panel__empty text-secondary">No low-stock items right now.</p>
        @else
            <div class="table-scroll">
                <table class="uno-table">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Category</th>
                            <th scope="col">Stock</th>
                            <th scope="col">Reorder level</th>
                            <th scope="col">Alert</th>
                            <th scope="col" class="col-actions" aria-label="Actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lowStock as $item)
                            <tr>
                                <td><a href="{{ route("{$area}.inventory.items.show", $item) }}">{{ $item->item_name }}</a></td>
                                <td>{{ $item->category?->name ?? '—' }}</td>
                                <td><strong>{{ $item->dispensable_stock }}</strong> {{ $item->unit }}</td>
                                <td>{{ $item->reorder_level }} {{ $item->unit }}</td>
                                <td>
                                    <span class="alert-badge alert-badge--{{ $item->isOutOfStock() ? 'out' : 'low' }}">
                                        {{ $item->isOutOfStock() ? 'Out of stock' : 'Low stock' }}
                                    </span>
                                </td>
                                <td class="col-actions">
                                    <a href="{{ route("{$area}.inventory.items.receive", $item) }}" class="btn btn-primary btn-sm">Receive</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endif

@if (in_array($kind, ['all', 'near'], true))
    <section class="card inv-panel">
        <header class="inv-panel__head">
            <h2>Near expiry batches</h2>
            <span class="text-secondary">Expiring within {{ $near }} days</span>
        </header>
        @if ($nearExpiry->isEmpty())
            <p class="inv-panel__empty text-secondary">No batches are in the near-expiry window.</p>
        @else
            <div class="table-scroll">
                <table class="uno-table">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Category</th>
                            <th scope="col">Batch #</th>
                            <th scope="col">Available</th>
                            <th scope="col">Expires</th>
                            <th scope="col" class="col-actions" aria-label="Actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($nearExpiry as $b)
                            <tr>
                                <td><a href="{{ route("{$area}.inventory.items.show", $b->item) }}">{{ $b->item?->item_name }}</a></td>
                                <td>{{ $b->item?->category?->name ?? '—' }}</td>
                                <td>{{ $b->batch_number ?: '—' }}</td>
                                <td>{{ $b->quantity_available }} {{ $b->item?->unit }}</td>
                                <td>
                                    <span class="alert-badge alert-badge--near">
                                        {{ $b->expiration_date?->format('M j, Y') }}
                                    </span>
                                </td>
                                <td class="col-actions">
                                    <a href="{{ route("{$area}.inventory.items.show", $b->item) }}" class="btn btn-outline btn-sm">View item</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endif

@if (in_array($kind, ['all', 'expired'], true))
    <section class="card inv-panel">
        <header class="inv-panel__head">
            <h2>Expired batches on shelf</h2>
            <span class="text-secondary">Do not dispense — adjust to zero or write off.</span>
        </header>
        @if ($expired->isEmpty())
            <p class="inv-panel__empty text-secondary">No expired stock on shelf.</p>
        @else
            <div class="table-scroll">
                <table class="uno-table">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Category</th>
                            <th scope="col">Batch #</th>
                            <th scope="col">Available</th>
                            <th scope="col">Expired on</th>
                            <th scope="col" class="col-actions" aria-label="Actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($expired as $b)
                            <tr>
                                <td><a href="{{ route("{$area}.inventory.items.show", $b->item) }}">{{ $b->item?->item_name }}</a></td>
                                <td>{{ $b->item?->category?->name ?? '—' }}</td>
                                <td>{{ $b->batch_number ?: '—' }}</td>
                                <td>{{ $b->quantity_available }} {{ $b->item?->unit }}</td>
                                <td>
                                    <span class="alert-badge alert-badge--expired">
                                        {{ $b->expiration_date?->format('M j, Y') }}
                                    </span>
                                </td>
                                <td class="col-actions">
                                    <a href="{{ route("{$area}.inventory.items.show", $b->item) }}" class="btn btn-outline btn-sm">Adjust</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endif

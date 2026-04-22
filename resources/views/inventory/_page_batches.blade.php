@php
    /**
     * Shared batches list (admin + staff).
     * Expects: $area, $batches (paginator), $filters, $categories
     */
    $f = $filters ?? [];
    $q        = $f['q']          ?? '';
    $itemId   = $f['item_id']    ?? '';
    $catId    = $f['category_id'] ?? '';
    $state    = $f['state']      ?? '';
    $hasFilters = $q !== '' || $itemId !== '' || $catId !== '' || $state !== '';
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.inventory.index") }}" class="page-header__back">&larr; Inventory</a>
        <h1>Batches</h1>
        <p class="sub">Every shipment of stock tracked by the clinic.</p>
    </div>
</div>

<form class="filter-bar filter-bar--inventory"
      method="GET"
      action="{{ route("{$area}.inventory.batches") }}"
      role="search"
      aria-label="Filter batches">

    <div class="filter-bar__search">
        <label for="b-search" class="sr-only">Search batches</label>
        <input type="search" id="b-search" name="q" value="{{ $q }}" class="form-control"
               placeholder="Search item, batch number, supplier" autocomplete="off">
    </div>

    <div class="filter-bar__select">
        <label for="b-category" class="sr-only">Category</label>
        <select id="b-category" name="category_id" class="form-control">
            <option value="">All categories</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected((string) $catId === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="b-state" class="sr-only">State</label>
        <select id="b-state" name="state" class="form-control">
            <option value="">All states</option>
            <option value="available" @selected($state === 'available')>Available</option>
            <option value="near"      @selected($state === 'near')>Near expiry</option>
            <option value="expired"   @selected($state === 'expired')>Expired</option>
            <option value="empty"     @selected($state === 'empty')>Depleted</option>
        </select>
    </div>

    @if ($itemId !== '')
        <input type="hidden" name="item_id" value="{{ $itemId }}">
    @endif

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        @if ($hasFilters)
            <a href="{{ route("{$area}.inventory.batches") }}" class="btn btn-outline">Clear</a>
        @endif
    </div>
</form>

@if ($batches->isEmpty())
    <div class="empty-state" role="status">
        <h3>No batches match these filters</h3>
        <p>Try clearing filters, or receive new stock against an item.</p>
    </div>
@else
    <div class="table-card card">
        <div class="table-scroll">
            <table class="uno-table">
                <thead>
                    <tr>
                        <th scope="col">Item</th>
                        <th scope="col">Category</th>
                        <th scope="col">Batch #</th>
                        <th scope="col">Received</th>
                        <th scope="col">Expires</th>
                        <th scope="col">Received qty</th>
                        <th scope="col">Available</th>
                        <th scope="col">Supplier</th>
                        <th scope="col">Recorded by</th>
                        <th scope="col" class="col-actions" aria-label="Actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($batches as $b)
                        @php
                            $rowClass = '';
                            if ($b->isExpired())       $rowClass = 'row--expired';
                            elseif ($b->isNearExpiry()) $rowClass = 'row--near';
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td><a href="{{ route("{$area}.inventory.items.show", $b->item) }}">{{ $b->item?->item_name }}</a></td>
                            <td>{{ $b->item?->category?->name ?? '—' }}</td>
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
                            <td class="col-actions">
                                <a href="{{ route("{$area}.inventory.items.show", $b->item) }}" class="btn btn-outline btn-sm">View item</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (method_exists($batches, 'links'))
            <div class="table-card__footer">{{ $batches->links() }}</div>
        @endif
    </div>
@endif

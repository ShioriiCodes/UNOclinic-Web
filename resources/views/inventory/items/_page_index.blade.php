@php
    use App\Models\InventoryItem;

    /**
     * Shared item master list body (admin + staff).
     * Expects: $area, $items (paginator), $filters, $categories
     */
    $f = $filters ?? [];
    $q     = $f['q']           ?? '';
    $cat   = $f['category_id'] ?? '';
    $stat  = $f['status']      ?? '';
    $exp   = $f['expirable']   ?? '';
    $hasFilters = $q !== '' || $cat !== '' || $stat !== '' || $exp !== '';
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.inventory.index") }}" class="page-header__back">&larr; Inventory</a>
        <h1>Inventory items</h1>
        <p class="sub">Master list of everything the clinic tracks in stock.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.inventory.items.create") }}" class="btn btn-primary">+ New item</a>
    </div>
</div>

<form class="filter-bar filter-bar--inventory"
      method="GET"
      action="{{ route("{$area}.inventory.items.index") }}"
      role="search"
      aria-label="Filter items">

    <div class="filter-bar__search">
        <label for="i-search" class="sr-only">Search items</label>
        <input type="search" id="i-search" name="q" value="{{ $q }}" class="form-control"
               placeholder="Search item name, description, or unit" autocomplete="off">
    </div>

    <div class="filter-bar__select">
        <label for="i-category" class="sr-only">Category</label>
        <select id="i-category" name="category_id" class="form-control">
            <option value="">All categories</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected((string) $cat === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="i-status" class="sr-only">Status</label>
        <select id="i-status" name="status" class="form-control">
            <option value="">All statuses</option>
            @foreach (InventoryItem::STATUSES as $s)
                <option value="{{ $s }}" @selected($stat === $s)>{{ InventoryItem::STATUS_LABELS[$s] }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="i-expirable" class="sr-only">Expirable</label>
        <select id="i-expirable" name="expirable" class="form-control">
            <option value="">Any</option>
            <option value="yes" @selected($exp === 'yes')>Expirable only</option>
            <option value="no"  @selected($exp === 'no')>Non-expirable only</option>
        </select>
    </div>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        @if ($hasFilters)
            <a href="{{ route("{$area}.inventory.items.index") }}" class="btn btn-outline">Clear</a>
        @endif
    </div>
</form>

@if ($items->isEmpty())
    <div class="empty-state" role="status">
        <h3>No items yet</h3>
        <p>Add your first inventory item to start tracking clinic stock.</p>
        <a href="{{ route("{$area}.inventory.items.create") }}" class="btn btn-primary">+ New item</a>
    </div>
@else
    <div class="table-card card">
        <div class="table-scroll">
            <table class="uno-table">
                <thead>
                    <tr>
                        <th scope="col">Item</th>
                        <th scope="col">Category</th>
                        <th scope="col">Unit</th>
                        <th scope="col">Stock</th>
                        <th scope="col">Reorder</th>
                        <th scope="col">Expirable</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="col-actions" aria-label="Actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        @php
                            $pill = 'ok';
                            if ($item->isOutOfStock())   $pill = 'out';
                            elseif ($item->isLowStock()) $pill = 'low';
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route("{$area}.inventory.items.show", $item) }}" class="link-strong">{{ $item->item_name }}</a>
                                @if ($item->description)
                                    <div class="text-secondary text-sm">{{ \Illuminate\Support\Str::limit($item->description, 70) }}</div>
                                @endif
                            </td>
                            <td>{{ $item->category?->name ?? '—' }}</td>
                            <td>{{ $item->unit }}</td>
                            <td>
                                <span class="stock-pill stock-pill--{{ $pill }}">{{ $item->dispensable_stock }}</span>
                            </td>
                            <td>{{ $item->reorder_level }}</td>
                            <td>{{ $item->is_expirable ? 'Yes' : 'No' }}</td>
                            <td><span class="status-pill status-pill--{{ $item->status }}">{{ $item->status_label }}</span></td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a href="{{ route("{$area}.inventory.items.show", $item) }}" class="btn btn-outline btn-sm">View</a>
                                    <a href="{{ route("{$area}.inventory.items.edit", $item) }}" class="btn btn-accent btn-sm">Edit</a>
                                    <a href="{{ route("{$area}.inventory.items.receive", $item) }}" class="btn btn-primary btn-sm">Receive</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (method_exists($items, 'links'))
            <div class="table-card__footer">{{ $items->links() }}</div>
        @endif
    </div>
@endif

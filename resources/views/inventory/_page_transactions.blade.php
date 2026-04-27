@php
    use App\Models\InventoryTransaction;

    /**
     * Shared transaction ledger (admin + staff).
     * Expects: $area, $transactions (paginator), $filters, $items, $staff
     */
    $f = $filters ?? [];
    $q      = $f['q']      ?? '';
    $itemId = $f['item_id'] ?? '';
    $type   = $f['type']   ?? '';
    $from   = $f['from']   ?? '';
    $to     = $f['to']     ?? '';
    $by     = $f['performed_by'] ?? '';
    $hasFilters = $q !== '' || $itemId !== '' || $type !== '' || $from !== '' || $to !== '' || $by !== '';
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.inventory.index") }}" class="page-header__back">&larr; Inventory</a>
        <h1>Transaction history</h1>
        <p class="sub">Append-only ledger of every IN / OUT / ADJUST movement.</p>
    </div>
</div>

<form class="filter-bar filter-bar--inventory"
      method="GET"
      action="{{ route("{$area}.inventory.transactions") }}"
      role="search"
      aria-label="Filter transactions">

    <div class="filter-bar__search">
        <label for="t-search" class="sr-only">Search</label>
        <input type="search" id="t-search" name="q" value="{{ $q }}" class="form-control"
               placeholder="Search item, batch, or note" autocomplete="off">
    </div>

    <div class="filter-bar__select">
        <label for="t-item" class="sr-only">Item</label>
        <select id="t-item" name="item_id" class="form-control">
            <option value="">All items</option>
            @foreach ($items as $it)
                <option value="{{ $it->id }}" @selected((string) $itemId === (string) $it->id)>{{ $it->item_name }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="t-type" class="sr-only">Type</label>
        <select id="t-type" name="type" class="form-control">
            <option value="">All types</option>
            @foreach (InventoryTransaction::TYPES as $ty)
                <option value="{{ $ty }}" @selected($type === $ty)>{{ InventoryTransaction::TYPE_LABELS[$ty] }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="t-from" class="sr-only">From</label>
        <input type="date" id="t-from" name="from" value="{{ $from }}" class="form-control" title="From date">
    </div>

    <div class="filter-bar__select">
        <label for="t-to" class="sr-only">To</label>
        <input type="date" id="t-to" name="to" value="{{ $to }}" class="form-control" title="To date">
    </div>

    <div class="filter-bar__select">
        <label for="t-by" class="sr-only">Performed by</label>
        <select id="t-by" name="performed_by" class="form-control">
            <option value="">Any staff</option>
            @foreach ($staff as $s)
                <option value="{{ $s->id }}" @selected((string) $by === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        @if ($hasFilters)
            <a href="{{ route("{$area}.inventory.transactions") }}" class="btn btn-outline">Clear</a>
        @endif
    </div>
</form>

@if ($transactions->isEmpty())
    <div class="empty-state" role="status">
        <h3>No transactions found</h3>
        <p>Stock movements will appear here as soon as they are recorded.</p>
    </div>
@else
    <div class="table-card card">
        <div class="table-scroll">
            <table class="uno-table">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Item</th>
                        <th scope="col">Batch #</th>
                        <th scope="col">Type</th>
                        <th scope="col">Qty</th>
                        <th scope="col">Reference / reason</th>
                        <th scope="col">By</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $t)
                        <tr>
                            <td>{{ $t->transaction_date?->format('M j, Y') }}</td>
                            <td>
                                @if ($t->item)
                                    <a href="{{ route("{$area}.inventory.items.show", $t->item) }}">{{ $t->item->item_name }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $t->batch?->batch_number ?: '—' }}</td>
                            <td><span class="txn-pill txn-pill--{{ $t->transaction_type }}">{{ $t->type_label }}</span></td>
                            <td class="text-right"><strong>{{ $t->signed_quantity > 0 ? '+' : '' }}{{ $t->signed_quantity }}</strong></td>
                            <td class="col-wrap">{{ $t->reference_note ?: '—' }}</td>
                            <td>{{ $t->performer?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (method_exists($transactions, 'links'))
            <div class="table-card__footer">{{ $transactions->links() }}</div>
        @endif
    </div>
@endif

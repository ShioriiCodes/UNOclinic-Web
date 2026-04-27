@php
    use App\Models\InventoryItem;

    /**
     * Shared item create/edit form body.
     * Expects: $area, $item, $categories, $mode ('create'|'edit')
     */
    $mode = $mode ?? ($item->exists ? 'edit' : 'create');
    $title = $mode === 'edit' ? 'Edit item' : 'New inventory item';

    if ($mode === 'edit') {
        $action = route("{$area}.inventory.items.update", $item);
        $method = 'PATCH';
    } else {
        $action = route("{$area}.inventory.items.store");
        $method = 'POST';
    }

    $backRoute = $item->exists
        ? route("{$area}.inventory.items.show", $item)
        : route("{$area}.inventory.items.index");
@endphp

<div class="page-header">
    <div>
        <a href="{{ $backRoute }}" class="page-header__back">&larr; Back</a>
        <h1>{{ $title }}</h1>
        <p class="sub">Catalog entry — quantities live on batches and are managed via receive / dispense / adjust.</p>
    </div>
</div>

<form method="POST" action="{{ $action }}" class="card inv-form inv-form--item" novalidate>
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <div class="form-section">
        <h2 class="form-section__title">Item details</h2>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category <span class="req">*</span></label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <option value="">— Select —</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $item->category_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label for="status">Status <span class="req">*</span></label>
                <select id="status" name="status" class="form-control" required>
                    @foreach (InventoryItem::STATUSES as $s)
                        <option value="{{ $s }}" @selected(old('status', $item->status) === $s)>
                            {{ InventoryItem::STATUS_LABELS[$s] }}
                        </option>
                    @endforeach
                </select>
                @error('status') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="item_name">Item name <span class="req">*</span></label>
            <input type="text" id="item_name" name="item_name" maxlength="150"
                   class="form-control" required
                   value="{{ old('item_name', $item->item_name) }}"
                   placeholder="e.g. Paracetamol 500mg tablet">
            @error('item_name') <p class="form-error">{{ $message }}</p> @enderror
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="255" rows="2" class="form-control"
                      placeholder="Optional notes about brand, strength, or variant">{{ old('description', $item->description) }}</textarea>
            @error('description') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="form-section">
        <h2 class="form-section__title">Stock settings</h2>

        <div class="form-row">
            <div class="form-group">
                <label for="unit">Unit <span class="req">*</span></label>
                <input type="text" id="unit" name="unit" maxlength="30"
                       class="form-control" required
                       value="{{ old('unit', $item->unit) }}"
                       placeholder="e.g. tablet, bottle, box, piece">
                @error('unit') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-group">
                <label for="reorder_level">Reorder level <span class="req">*</span></label>
                <input type="number" id="reorder_level" name="reorder_level" min="0"
                       class="form-control" required
                       value="{{ old('reorder_level', $item->reorder_level ?? 0) }}">
                <span class="form-help">Low-stock alerts trigger when dispensable stock falls to this value or below.</span>
                @error('reorder_level') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="form-group form-group--checkbox">
            <label class="checkbox">
                <input type="hidden" name="is_expirable" value="0">
                <input type="checkbox" name="is_expirable" value="1"
                       @checked(old('is_expirable', (int) $item->is_expirable) == 1)>
                <span>This item is expirable (track expiration per batch)</span>
            </label>
            @error('is_expirable') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="form-actions">
        <a href="{{ $backRoute }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">
            {{ $mode === 'edit' ? 'Save changes' : 'Create item' }}
        </button>
    </div>
</form>

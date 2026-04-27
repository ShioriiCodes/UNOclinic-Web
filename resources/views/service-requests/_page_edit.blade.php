@php
    use App\Models\ServiceRequest;

    /**
     * Admin/staff process form (narrow: status + remarks only).
     * Expects: $area, $serviceRequest
     *
     * Content submitted by the client (type, subject, purpose, message,
     * dates) is intentionally not editable here — we keep an accurate
     * record of what the client originally asked for.
     */
    $r      = $serviceRequest;
    $action = route("{$area}.requests.update", $r);
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.requests.show", $r) }}" class="page-header__back">&larr; Request #{{ $r->id }}</a>
        <h1>Process request</h1>
        <p class="sub">Update status and leave remarks for the client.</p>
    </div>
</div>

<form method="POST" action="{{ $action }}" class="uno-form" novalidate>
    @csrf
    @method('PATCH')

    <section class="panel-card" aria-labelledby="sr-process-form">
        <header class="panel-card__header">
            <div>
                <h2 id="sr-process-form">Processing details</h2>
                <p class="sub">Visible to the client as clinic remarks.</p>
            </div>
        </header>

        <div class="form-grid">
            <div class="form-group">
                <label for="status">Status <span class="required">*</span></label>
                <select id="status" name="status" class="form-control" required>
                    @foreach (ServiceRequest::STATUSES as $s)
                        <option value="{{ $s }}" @selected(old('status', $r->status) === $s)>{{ ServiceRequest::STATUS_LABELS[$s] }}</option>
                    @endforeach
                </select>
                @error('status') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group form-group--full">
                <label for="admin_remarks">Remarks</label>
                <textarea id="admin_remarks" name="admin_remarks" class="form-control" rows="5"
                          placeholder="Share next steps, scheduling, or what the client should do next.">{{ old('admin_remarks', $r->admin_remarks) }}</textarea>
                @error('admin_remarks') <span class="form-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </section>

    <div class="form-actions">
        <a href="{{ route("{$area}.requests.show", $r) }}" class="btn btn-outline">Cancel</a>
        <button type="submit" class="btn btn-primary">Save changes</button>
    </div>
</form>

{{-- Context: show the request content read-only below the form --}}
<div style="margin-top:1.5rem;">
    @include('service-requests._details', [
        'serviceRequest' => $r,
        'clientView'     => false,
        'area'           => $area,
    ])
</div>

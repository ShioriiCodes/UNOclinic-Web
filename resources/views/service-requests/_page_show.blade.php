@php
    use App\Models\ServiceRequest;

    /**
     * Admin/staff show page body.
     * Expects: $area ('admin'|'staff'), $serviceRequest
     */
    $r = $serviceRequest;

    $isOpen   = $r->isOpen();
    $canVisit = $r->canConvertToVisit();
    $canCert  = $r->canConvertToCertificate();
@endphp

<div class="page-header">
    <div>
        <a href="{{ route("{$area}.requests.index") }}" class="page-header__back">&larr; Service requests</a>
        <h1>Request #{{ $r->id }}</h1>
        <p class="sub">
            <span class="req-type-pill req-type-pill--{{ $r->request_type }}">{{ $r->request_type_label }}</span>
            &middot; Submitted by <strong>{{ $r->user?->name ?? 'Unknown' }}</strong> on {{ $r->created_at?->format('M j, Y') }}.
        </p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route("{$area}.requests.edit", $r) }}" class="btn btn-primary">Edit request</a>
    </div>
</div>

{{-- ---------- Workflow quick actions ---------- --}}
<section class="panel-card sr-actions" aria-labelledby="sr-actions" style="margin-bottom:1.25rem;">
    <header class="panel-card__header">
        <div>
            <h2 id="sr-actions">Workflow</h2>
            <p class="sub">Update the request status or convert it into an official record.</p>
        </div>
        <span class="status-pill status-pill--{{ $r->status }}">{{ $r->status_label }}</span>
    </header>

    <div class="sr-actions__body">
        <div class="sr-actions__group">
            <h3 class="sr-actions__title">Status transitions</h3>
            <div class="sr-actions__row">
                @if ($isOpen && $r->status !== ServiceRequest::STATUS_APPROVED)
                    <form method="POST" action="{{ route("{$area}.requests.approve", $r) }}" class="inline-form"
                          data-confirm-title="Approve this request?"
                          data-confirm-message="Marks the request as approved. No official record is created yet."
                          data-confirm-confirm-label="Approve">
                        @csrf
                        <button type="submit" class="btn btn-accent">Approve</button>
                    </form>
                @endif

                @if ($isOpen && $r->status !== ServiceRequest::STATUS_IN_PROGRESS)
                    <form method="POST" action="{{ route("{$area}.requests.in-progress", $r) }}" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-outline">Mark in progress</button>
                    </form>
                @endif

                @if ($isOpen)
                    <form method="POST" action="{{ route("{$area}.requests.complete", $r) }}" class="inline-form"
                          data-confirm-title="Complete this request?"
                          data-confirm-message="The request will be closed. You can't reopen it from the UI."
                          data-confirm-confirm-label="Mark completed">
                        @csrf
                        <button type="submit" class="btn btn-primary">Mark completed</button>
                    </form>

                    <form method="POST" action="{{ route("{$area}.requests.reject", $r) }}" class="inline-form"
                          data-confirm-title="Reject this request?"
                          data-confirm-message="The client will see this request as rejected."
                          data-confirm-confirm-label="Reject">
                        @csrf
                        <button type="submit" class="btn btn-danger">Reject</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($canVisit || $canCert)
            <div class="sr-actions__group">
                <h3 class="sr-actions__title">Convert to official record</h3>
                <p class="sr-actions__hint">Opens the target module's create form prefilled with this request's data. The official record is only saved after you submit that form.</p>
                <div class="sr-actions__row">
                    @if ($canVisit)
                        <form method="POST" action="{{ route("{$area}.requests.convert-visit", $r) }}" class="inline-form"
                              data-confirm-title="Convert to clinic visit?"
                              data-confirm-message="You'll be taken to the Clinic Visit create form prefilled with this patient. The request will be marked as in progress."
                              data-confirm-confirm-label="Convert to visit">
                            @csrf
                            <button type="submit" class="btn btn-accent">Convert to clinic visit</button>
                        </form>
                    @endif
                    @if ($canCert)
                        <form method="POST" action="{{ route("{$area}.requests.convert-certificate", $r) }}" class="inline-form"
                              data-confirm-title="Convert to health certificate?"
                              data-confirm-message="You'll be taken to the Health Certificate create form prefilled with this request's data."
                              data-confirm-confirm-label="Convert to certificate">
                            @csrf
                            <button type="submit" class="btn btn-accent">Convert to health certificate</button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </div>
</section>

@include('service-requests._details', [
    'serviceRequest' => $r,
    'clientView'     => false,
    'area'           => $area,
])

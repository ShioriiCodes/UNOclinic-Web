@php
    use App\Models\ServiceRequest;

    /**
     * Shared details view for a single ServiceRequest.
     * Reused by admin/staff show + the client self-view.
     *
     * Expects:
     *   $serviceRequest - ServiceRequest (eager-loaded: user, patient, handler)
     *   $clientView     - bool (default false)
     *   $area           - 'admin'|'staff'|'client'
     */
    $clientView = $clientView ?? false;
    $area       = $area       ?? 'admin';
    $r          = $serviceRequest;
    $patient    = $r->patient;
    $requester  = $r->user;
@endphp

<div class="profile-grid">

    {{-- 1. Request summary --}}
    <section class="panel-card" aria-labelledby="sr-summary">
        <header class="panel-card__header">
            <div>
                <h2 id="sr-summary">Request summary</h2>
                <p class="sub">Submitted {{ $r->created_at?->format('M j, Y g:i A') }}.</p>
            </div>
            <span class="status-pill status-pill--{{ $r->status }}">{{ $r->status_label }}</span>
        </header>
        <dl class="detail-grid">
            <div><dt>Request type</dt><dd><span class="req-type-pill req-type-pill--{{ $r->request_type }}">{{ $r->request_type_label }}</span></dd></div>
            <div><dt>Date submitted</dt><dd>{{ $r->created_at?->format('M j, Y') }}</dd></div>
            @if (! $clientView)
                <div><dt>Requested by</dt><dd>{{ $requester?->name ?? '—' }}{{ $requester?->email ? ' — ' . $requester->email : '' }}</dd></div>
            @endif
            <div><dt>Linked patient</dt>
                <dd>
                    @if ($patient)
                        @if (! $clientView)
                            <a href="{{ route("{$area}.patients.show", $patient) }}">{{ $patient->full_name }}</a>
                        @else
                            {{ $patient->full_name }}
                        @endif
                    @else
                        <span class="text-secondary">Not linked to a patient record</span>
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    {{-- 2. Request content --}}
    <section class="panel-card" aria-labelledby="sr-content">
        <header class="panel-card__header">
            <div>
                <h2 id="sr-content">Request details</h2>
                <p class="sub">Information submitted by the requester.</p>
            </div>
        </header>
        <dl class="detail-grid">
            <div class="detail-grid__full"><dt>Subject</dt><dd>{{ $r->subject ?: '—' }}</dd></div>
            <div class="detail-grid__full"><dt>Purpose</dt><dd>{{ $r->purpose ?: '—' }}</dd></div>
            <div class="detail-grid__full"><dt>Message</dt><dd style="white-space:pre-line;">{{ $r->message ?: '—' }}</dd></div>
            <div><dt>Related event date</dt><dd>{{ optional($r->related_event_date)->format('M j, Y') ?? '—' }}</dd></div>
            <div><dt>Preferred date</dt><dd>{{ optional($r->preferred_date)->format('M j, Y') ?? '—' }}</dd></div>
        </dl>
    </section>

    {{-- 3. Patient summary --}}
    @if ($patient)
        <section class="panel-card" aria-labelledby="sr-patient">
            <header class="panel-card__header">
                <div>
                    <h2 id="sr-patient">Patient</h2>
                    <p class="sub">Identity pulled from the patient record.</p>
                </div>
                @if (! $clientView)
                    <a href="{{ route("{$area}.patients.show", $patient) }}" class="btn btn-outline btn-sm">Open profile</a>
                @endif
            </header>
            <dl class="detail-grid">
                <div><dt>Name</dt><dd>{{ $patient->full_name }}</dd></div>
                <div><dt>Age</dt><dd>{{ $patient->age ?? '—' }}</dd></div>
                <div><dt>Sex</dt><dd>{{ ucfirst($patient->sex) }}</dd></div>
                <div><dt>Program / Year</dt><dd>{{ $patient->department_or_course ?: '—' }}</dd></div>
                <div class="detail-grid__full"><dt>Contact</dt><dd>{{ $patient->contact_number ?: $patient->email ?: '—' }}</dd></div>
            </dl>
        </section>
    @else
        <section class="panel-card" aria-labelledby="sr-nopatient">
            <header class="panel-card__header">
                <div>
                    <h2 id="sr-nopatient">No linked patient record</h2>
                    <p class="sub">
                        @if ($clientView)
                            Your account isn't linked to a patient record yet. Please visit the clinic or contact the administrator to complete your account linkage.
                        @else
                            This requester's account isn't linked to a patient record. You can still process the request; linking is recommended before converting to an official record.
                        @endif
                    </p>
                </div>
            </header>
        </section>
    @endif

    {{-- 4. Processing / remarks --}}
    <section class="panel-card" aria-labelledby="sr-processing">
        <header class="panel-card__header">
            <div>
                <h2 id="sr-processing">Processing</h2>
                <p class="sub">
                    @if ($clientView)
                        Clinic remarks and handling status.
                    @else
                        Internal processing trail for this request.
                    @endif
                </p>
            </div>
        </header>
        <dl class="detail-grid">
            <div><dt>Status</dt><dd><span class="status-pill status-pill--{{ $r->status }}">{{ $r->status_label }}</span></dd></div>
            @if (! $clientView)
                <div><dt>Handled by</dt><dd>{{ $r->handler?->name ?? '—' }}</dd></div>
            @endif
            <div><dt>Handled at</dt><dd>{{ $r->handled_at?->format('M j, Y g:i A') ?? '—' }}</dd></div>
            <div class="detail-grid__full">
                <dt>{{ $clientView ? 'Clinic remarks' : 'Admin / staff remarks' }}</dt>
                <dd style="white-space:pre-line;">{{ $r->admin_remarks ?: '—' }}</dd>
            </div>
        </dl>
    </section>
</div>

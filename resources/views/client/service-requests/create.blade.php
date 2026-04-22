@extends('layouts.uno')
@section('title', 'New Request')
@section('eyebrow', 'Client')

@section('content')
    @php
        use App\Models\ServiceRequest;
        $r       = $serviceRequest;
        $type    = old('request_type', $r->request_type ?? '');

        $typeLabels = ServiceRequest::TYPE_LABELS;
    @endphp

    <div class="page-header">
        <div>
            <a href="{{ route('client.requests.index') }}" class="page-header__back">&larr; My requests</a>
            <h1>Submit a new request</h1>
            <p class="sub">Pick a service, add details, and the clinic will review your request.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Please fix the following:</strong>
            <ul style="margin:.25rem 0 0 1rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('client.requests.store') }}" class="uno-form client-request-create" novalidate>
        @csrf

        {{-- Step 1 — pick a service type --}}
        <section class="panel-card" aria-labelledby="sr-pick">
            <header class="panel-card__header">
                <div>
                    <h2 id="sr-pick">1. What are you requesting?</h2>
                    <p class="sub">Choose the service that best fits your need.</p>
                </div>
            </header>

            <div class="service-type-choices">
                @foreach ($typeLabels as $value => $label)
                    <label class="service-type-choice">
                        <input type="radio"
                               name="request_type"
                               value="{{ $value }}"
                               data-sr-type
                               @checked($type === $value)
                               required>
                        <span class="service-type-choice__body">
                            <span class="req-type-pill req-type-pill--{{ $value }}">{{ $label }}</span>
                            <small>
                                @switch($value)
                                    @case(ServiceRequest::TYPE_HEALTH_CLEARANCE) Issued by the clinic for enrollment, OJT, etc. @break
                                    @case(ServiceRequest::TYPE_MEDICAL_CERTIFICATE) Official certificate after consultation. @break
                                    @case(ServiceRequest::TYPE_CONSULTATION) Book a clinic visit for a health concern. @break
                                    @case(ServiceRequest::TYPE_CLINIC_INQUIRY) A general question for the clinic. @break
                                @endswitch
                            </small>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('request_type') <span class="form-error" style="display:block;margin-top:.5rem;">{{ $message }}</span> @enderror
        </section>

        {{-- Step 2 — details --}}
        <section class="panel-card" aria-labelledby="sr-details">
            <header class="panel-card__header">
                <div>
                    <h2 id="sr-details">2. Request details</h2>
                    <p class="sub">Some fields are only needed for specific request types.</p>
                </div>
            </header>

            <div class="form-grid">
                <div class="form-group form-group--full" data-sr-field="subject">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" class="form-control"
                           value="{{ old('subject', $r->subject) }}"
                           maxlength="150"
                           placeholder="Short title for your request (optional)">
                    @error('subject') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group form-group--full" data-sr-field="purpose">
                    <label for="purpose">Purpose <span class="required" data-sr-purpose-required>*</span></label>
                    <input type="text" id="purpose" name="purpose" class="form-control"
                           value="{{ old('purpose', $r->purpose) }}"
                           maxlength="255"
                           placeholder="Why are you requesting this?">
                    <small class="form-hint">Required for Medical Certificate; optional for other types.</small>
                    @error('purpose') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group form-group--full" data-sr-field="preferred_date">
                    <label for="preferred_date">Preferred date</label>
                    <input type="date" id="preferred_date" name="preferred_date" class="form-control"
                           value="{{ old('preferred_date', optional($r->preferred_date)->toDateString()) }}"
                           min="{{ now()->toDateString() }}">
                    @error('preferred_date') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group form-group--full" data-sr-field="related_event_date">
                    <label for="related_event_date">Related event date</label>
                    <input type="date" id="related_event_date" name="related_event_date" class="form-control"
                           value="{{ old('related_event_date', optional($r->related_event_date)->toDateString()) }}">
                    <small class="form-hint">e.g. date of absence for a medical certificate.</small>
                    @error('related_event_date') <span class="form-error">{{ $message }}</span> @enderror
                </div>

                <div class="form-group form-group--full" data-sr-field="message">
                    <label for="message">Message / concern <span class="required" data-sr-message-required>*</span></label>
                    <textarea id="message" name="message" class="form-control" rows="5"
                              maxlength="2000"
                              placeholder="Describe your concern, inquiry, or any helpful context for the clinic.">{{ old('message', $r->message) }}</textarea>
                    <small class="form-hint">Required for Consultation and Inquiry.</small>
                    @error('message') <span class="form-error">{{ $message }}</span> @enderror
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a href="{{ route('client.requests.index') }}" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-primary">Submit request</button>
        </div>
    </form>

    {{-- Lightweight progressive enhancement:
         - toggles "*" indicator on purpose/message depending on the selected type
         - hides the fields that aren't needed for the chosen type --}}
    <script>
        (function () {
            const radios  = document.querySelectorAll('[data-sr-type]');
            const fields  = {
                purpose:             document.querySelector('[data-sr-field="purpose"]'),
                message:             document.querySelector('[data-sr-field="message"]'),
                subject:             document.querySelector('[data-sr-field="subject"]'),
                preferred_date:      document.querySelector('[data-sr-field="preferred_date"]'),
                related_event_date:  document.querySelector('[data-sr-field="related_event_date"]'),
            };
            const purposeStar = document.querySelector('[data-sr-purpose-required]');
            const messageStar = document.querySelector('[data-sr-message-required]');

            // Map of which fields each request type surfaces. "hidden" = visually hidden.
            const matrix = {
                health_clearance:    { purpose: true,  message: true,  preferred_date: true,  related_event_date: false, subject: true, purposeRequired: false, messageRequired: false },
                medical_certificate: { purpose: true,  message: true,  preferred_date: true,  related_event_date: true,  subject: true, purposeRequired: true,  messageRequired: false },
                consultation:        { purpose: false, message: true,  preferred_date: true,  related_event_date: false, subject: true, purposeRequired: false, messageRequired: true  },
                clinic_inquiry:      { purpose: false, message: true,  preferred_date: false, related_event_date: false, subject: true, purposeRequired: false, messageRequired: true  },
            };

            function apply(type) {
                const cfg = matrix[type] || null;
                Object.entries(fields).forEach(([name, el]) => {
                    if (!el) return;
                    if (!cfg) { el.hidden = false; return; }
                    el.hidden = cfg[name] === false;
                });
                if (purposeStar) purposeStar.style.display = cfg && cfg.purposeRequired ? '' : 'none';
                if (messageStar) messageStar.style.display = cfg && cfg.messageRequired ? '' : 'none';
            }

            radios.forEach(r => r.addEventListener('change', () => apply(r.value)));
            const pre = Array.from(radios).find(r => r.checked);
            apply(pre ? pre.value : null);
        })();
    </script>
@endsection

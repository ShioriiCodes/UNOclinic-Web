@extends('layouts.uno')
@section('title', 'Request Clinic Visit')
@section('eyebrow', 'Client')

@section('content')
    <div class="page-header">
        <div>
            <a href="{{ route('client.visits.index') }}" class="page-header__back">&larr; My clinic visits</a>
            <h1>Request clinic visit</h1>
            <p class="sub">Describe your concern. Official vitals (BP, pulse, oxygen saturation, etc.) are filled by clinic staff during consultation.</p>
        </div>
    </div>

    @if (! $patient)
        <div class="empty-state" role="status">
            <h2>No patient record linked yet</h2>
            <p>
                Your account is not linked to a patient record yet, so you cannot submit a visit request.
                Please contact the clinic administrator for account linking.
            </p>
            <a href="{{ route('client.dashboard') }}" class="btn btn-primary">Back to dashboard</a>
        </div>
    @else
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

        <form method="POST" action="{{ route('client.visits.store') }}" class="patient-form" novalidate>
            @csrf

            <section class="form-section" aria-labelledby="visit-intake">
                <header class="form-section__head">
                    <h3 id="visit-intake">Self-reported concern</h3>
                    <p>This helps clinic staff prepare before your visit.</p>
                </header>

                <div class="form-grid">
                    <div class="form-group form-group--full">
                        <label for="chief_complaint">Chief complaint <span class="req">*</span></label>
                        <textarea id="chief_complaint"
                                  name="chief_complaint"
                                  rows="5"
                                  maxlength="2000"
                                  class="form-control @error('chief_complaint') is-invalid @enderror"
                                  placeholder="Describe your symptoms or concern.">{{ old('chief_complaint') }}</textarea>
                        @error('chief_complaint') <span class="form-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="form-group form-group--full">
                        <label for="notes">Additional notes (optional)</label>
                        <textarea id="notes"
                                  name="notes"
                                  rows="3"
                                  maxlength="2000"
                                  class="form-control @error('notes') is-invalid @enderror"
                                  placeholder="Anything else the clinic should know before your consultation.">{{ old('notes') }}</textarea>
                        @error('notes') <span class="form-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </section>

            <div class="form-actions">
                <a href="{{ route('client.visits.index') }}" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Submit visit request</button>
            </div>
        </form>
    @endif
@endsection

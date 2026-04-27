@extends('layouts.uno')
@section('title', 'Settings')
@section('content')
    @php
        $s = $settings ?? collect();
    @endphp

    <div class="page-header">
        <div>
            <h1>Settings</h1>
            <p class="sub">Configure clinic information, certificate defaults, and basic system preferences.</p>
        </div>
        <div class="page-header__actions">
            <a href="{{ route('profile.edit') }}" class="btn btn-outline">Account settings</a>
        </div>
    </div>

    @if (session('status'))
        <div class="flash flash--success" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="flash flash--error" role="alert">
            <strong>Please fix the following:</strong>
            <ul class="flash__list">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="card form-card inv-form" novalidate>
        @csrf

        <section class="form-section">
            <h2 class="form-section__title">Clinic Information</h2>
            <div class="form-row">
                <div class="form-group">
                    <label for="clinic_name">Clinic Name</label>
                    <input id="clinic_name" name="clinic_name" type="text" class="form-control"
                           value="{{ old('clinic_name', $s['clinic_name'] ?? 'UNOclinic') }}">
                </div>
                <div class="form-group">
                    <label for="campus_name">Campus / Branch Name</label>
                    <input id="campus_name" name="campus_name" type="text" class="form-control"
                           value="{{ old('campus_name', $s['campus_name'] ?? 'Palawan State University – Quezon Campus') }}">
                </div>
                <div class="form-group">
                    <label for="clinic_email">Email</label>
                    <input id="clinic_email" name="clinic_email" type="email" class="form-control"
                           value="{{ old('clinic_email', $s['clinic_email'] ?? '') }}">
                </div>
                <div class="form-group">
                    <label for="clinic_contact_number">Contact Number</label>
                    <input id="clinic_contact_number" name="clinic_contact_number" type="text" class="form-control"
                           value="{{ old('clinic_contact_number', $s['clinic_contact_number'] ?? '') }}">
                </div>
                <div class="form-group form-group--full">
                    <label for="clinic_address">Address</label>
                    <input id="clinic_address" name="clinic_address" type="text" class="form-control"
                           value="{{ old('clinic_address', $s['clinic_address'] ?? '') }}">
                </div>
                <div class="form-group form-group--full">
                    <label for="clinic_logo">Logo Path / URL</label>
                    <input id="clinic_logo" name="clinic_logo" type="text" class="form-control"
                           value="{{ old('clinic_logo', $s['clinic_logo'] ?? '') }}"
                           placeholder="e.g. /images/clinic-logo.png">
                </div>
            </div>
        </section>

        <section class="form-section">
            <h2 class="form-section__title">Certificate / Signature Settings</h2>
            <div class="form-row">
                <div class="form-group">
                    <label for="authorized_signatory_name">Authorized Signatory Name</label>
                    <input id="authorized_signatory_name" name="authorized_signatory_name" type="text" class="form-control"
                           value="{{ old('authorized_signatory_name', $s['authorized_signatory_name'] ?? '') }}">
                </div>
                <div class="form-group">
                    <label for="authorized_signatory_position">Position / Title</label>
                    <input id="authorized_signatory_position" name="authorized_signatory_position" type="text" class="form-control"
                           value="{{ old('authorized_signatory_position', $s['authorized_signatory_position'] ?? '') }}">
                </div>
                <div class="form-group">
                    <label for="authorized_signatory_license_no">License Number</label>
                    <input id="authorized_signatory_license_no" name="authorized_signatory_license_no" type="text" class="form-control"
                           value="{{ old('authorized_signatory_license_no', $s['authorized_signatory_license_no'] ?? '') }}">
                </div>
                <div class="form-group form-group--full">
                    <label for="health_clearance_disclaimer">Health Clearance Disclaimer</label>
                    <textarea id="health_clearance_disclaimer" name="health_clearance_disclaimer" class="form-control" rows="3">{{ old('health_clearance_disclaimer', $s['health_clearance_disclaimer'] ?? 'This DOES NOT serve as a Medical Certificate.') }}</textarea>
                </div>
                <div class="form-group form-group--full">
                    <label for="clinic_footer_text">Footer Text</label>
                    <textarea id="clinic_footer_text" name="clinic_footer_text" class="form-control" rows="2">{{ old('clinic_footer_text', $s['clinic_footer_text'] ?? '') }}</textarea>
                </div>
            </div>
        </section>

        <section class="form-section">
            <h2 class="form-section__title">Basic System Preferences</h2>
            <div class="form-row">
                <div class="form-group">
                    <label for="expiry_warning_days">Expiry Warning Days</label>
                    <input id="expiry_warning_days" name="expiry_warning_days" type="number" min="1" class="form-control"
                           value="{{ old('expiry_warning_days', $s['expiry_warning_days'] ?? 30) }}">
                </div>
                <div class="form-group">
                    <label for="default_reorder_level">Default Reorder Level</label>
                    <input id="default_reorder_level" name="default_reorder_level" type="number" min="0" class="form-control"
                           value="{{ old('default_reorder_level', $s['default_reorder_level'] ?? '') }}">
                </div>
                <div class="form-group form-group--full">
                    <label for="maintenance_note">Maintenance / Welcome Note</label>
                    <textarea id="maintenance_note" name="maintenance_note" class="form-control" rows="3">{{ old('maintenance_note', $s['maintenance_note'] ?? '') }}</textarea>
                </div>
            </div>
        </section>

        <section class="form-section">
            <h2 class="form-section__title">Admin Shortcut</h2>
            <p class="form-help">Account security and password settings are managed separately.</p>
            <a href="{{ route('profile.edit') }}" class="btn btn-outline">Open Account/Profile Settings</a>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
    </form>
@endsection


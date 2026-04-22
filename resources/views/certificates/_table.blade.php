@php
    /**
     * Shared responsive certificates table.
     * Expects:
     *   $area         - 'admin' | 'staff'
     *   $certificates - LengthAwarePaginator|Collection of HealthCertificate
     */
    $items = $certificates ?? collect();
@endphp

@if ($items->isEmpty())
    <div class="empty-state" role="status">
        <div class="empty-state__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="9" y1="13" x2="15" y2="13"/>
                <line x1="9" y1="17" x2="13" y2="17"/>
            </svg>
        </div>
        <h3>No certificates found</h3>
        <p>Try adjusting filters, or issue a new health clearance.</p>
        <a href="{{ route("{$area}.certificates.create") }}" class="btn btn-primary">+ New certificate</a>
    </div>
@else
    <div class="table-card card">
        <div class="table-scroll">
            <table class="uno-table certificates-table" aria-label="Health certificates">
                <thead>
                    <tr>
                        <th scope="col">Requested</th>
                        <th scope="col">Patient</th>
                        <th scope="col">Type</th>
                        <th scope="col">Status</th>
                        <th scope="col">Approved by</th>
                        <th scope="col" class="col-actions" aria-label="Actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $cert)
                        @php $patient = $cert->patient; @endphp
                        <tr>
                            <td>
                                <div class="visit-date">
                                    <span class="visit-date__main">{{ $cert->created_at?->format('M j, Y') }}</span>
                                    <span class="visit-date__sub">{{ $cert->created_at?->format('g:i A') }}</span>
                                </div>
                            </td>
                            <td>
                                @if ($patient)
                                    <div class="patient-cell">
                                        <span class="patient-cell__avatar" aria-hidden="true">{{ $patient->initials ?: '?' }}</span>
                                        <div class="patient-cell__body">
                                            <a href="{{ route("{$area}.patients.show", $patient) }}" class="patient-cell__name">{{ $patient->full_name }}</a>
                                            <span class="patient-cell__meta">
                                                <span class="type-pill type-pill--{{ $patient->patient_type }}">{{ ucfirst($patient->patient_type) }}</span>
                                                @if ($patient->student_or_employee_id)
                                                    &middot; {{ $patient->student_or_employee_id }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="cert-type-pill cert-type-pill--{{ $cert->certificate_type }}">
                                    {{ $cert->type_label }}
                                </span>
                            </td>
                            <td>
                                <span class="status-pill status-pill--{{ $cert->status }}">{{ $cert->status_label }}</span>
                            </td>
                            <td>{{ optional($cert->approver)->name ?? '—' }}</td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a href="{{ route("{$area}.certificates.show", $cert) }}" class="btn btn-outline btn-sm" aria-label="View certificate">View</a>
                                    <a href="{{ route("{$area}.certificates.edit", $cert) }}" class="btn btn-accent btn-sm" aria-label="Edit certificate">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if (method_exists($items, 'links'))
            <div class="table-card__footer">
                {{ $items->links() }}
            </div>
        @endif
    </div>
@endif

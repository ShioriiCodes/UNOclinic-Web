@php
    /**
     * Shared responsive clinic-visits table.
     * Expects:
     *   $area    - 'admin' | 'staff'
     *   $visits  - LengthAwarePaginator|Collection of ClinicVisit models
     */
    $items = $visits ?? collect();
@endphp

@if ($items->isEmpty())
    <div class="empty-state" role="status">
        <div class="empty-state__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="3"/>
                <line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
        </div>
        <h3>No clinic visits found</h3>
        <p>Try adjusting your filters or record a new clinic visit.</p>
        <a href="{{ route("{$area}.visits.create") }}" class="btn btn-primary">+ Record visit</a>
    </div>
@else
    <div class="table-card card">
        <div class="table-scroll">
            <table class="uno-table visits-table" aria-label="Clinic visits">
                <thead>
                    <tr>
                        <th scope="col">Date &amp; time</th>
                        <th scope="col">Patient</th>
                        <th scope="col">Chief complaint</th>
                        <th scope="col">Status</th>
                        <th scope="col">Attended by</th>
                        <th scope="col" class="col-actions" aria-label="Actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $visit)
                        @php $patient = $visit->patient; @endphp
                        <tr>
                            <td>
                                <div class="visit-date">
                                    <span class="visit-date__main">{{ optional($visit->visit_date)->format('M j, Y') }}</span>
                                    <span class="visit-date__sub">{{ $visit->visit_time ? \Illuminate\Support\Carbon::parse($visit->visit_time)->format('g:i A') : '' }}</span>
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
                            <td class="col-wrap">{{ \Illuminate\Support\Str::limit($visit->chief_complaint, 80) }}</td>
                            <td>
                                <span class="status-pill status-pill--{{ $visit->status }}">{{ $visit->status_label }}</span>
                            </td>
                            <td>{{ optional($visit->attendant)->name ?? '—' }}</td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a href="{{ route("{$area}.visits.show", $visit) }}" class="btn btn-outline btn-sm" aria-label="View visit">View</a>
                                    <a href="{{ route("{$area}.visits.edit", $visit) }}" class="btn btn-accent btn-sm" aria-label="Edit visit">Edit</a>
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

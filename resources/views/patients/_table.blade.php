@php
    /**
     * Shared responsive patient table.
     * Expects:
     *   $area      - 'admin' | 'staff'
     *   $patients  - LengthAwarePaginator|Collection of Patient models
     *   $canDelete - bool  (admin only)
     */
    $canDelete = $canDelete ?? false;
    $items     = $patients ?? collect();
@endphp

@if ($items->isEmpty())
    <div class="empty-state" role="status">
        <div class="empty-state__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 14a4 4 0 1 0-8 0"></path>
                <circle cx="12" cy="7" r="3"></circle>
                <rect x="3" y="3" width="18" height="18" rx="3"></rect>
            </svg>
        </div>
        <h3>No patient records found</h3>
        <p>Try adjusting your search or filters, or add a new patient record.</p>
        <a href="{{ route("{$area}.patients.create") }}" class="btn btn-primary">+ Add patient</a>
    </div>
@else
    <div class="table-card card">
        <div class="table-scroll">
            <table class="uno-table patients-table" aria-label="Patient records">
                <thead>
                    <tr>
                        <th scope="col">Full name</th>
                        <th scope="col">Type</th>
                        <th scope="col">ID number</th>
                        <th scope="col">Department / Course</th>
                        <th scope="col">Contact</th>
                        <th scope="col" class="col-actions" aria-label="Actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $patient)
                        <tr>
                            <td>
                                <div class="patient-cell">
                                    <span class="patient-cell__avatar" aria-hidden="true">{{ $patient->initials ?: '?' }}</span>
                                    <div class="patient-cell__body">
                                        <a href="{{ route("{$area}.patients.show", $patient) }}" class="patient-cell__name">{{ $patient->full_name }}</a>
                                        <span class="patient-cell__meta">{{ ucfirst($patient->sex) }} &middot; Age {{ $patient->age ?? '—' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="type-pill type-pill--{{ $patient->patient_type }}">{{ ucfirst($patient->patient_type) }}</span>
                            </td>
                            <td>{{ $patient->student_or_employee_id ?: '—' }}</td>
                            <td>{{ $patient->department_or_course }}</td>
                            <td>{{ $patient->contact_number }}</td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a href="{{ route("{$area}.patients.show", $patient) }}" class="btn btn-outline btn-sm" aria-label="View {{ $patient->full_name }}">View</a>
                                    <a href="{{ route("{$area}.patients.edit", $patient) }}" class="btn btn-accent btn-sm" aria-label="Edit {{ $patient->full_name }}">Edit</a>
                                    @if ($canDelete)
                                        <form method="POST"
                                              action="{{ route("{$area}.patients.destroy", $patient) }}"
                                              class="inline-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-danger btn-sm"
                                                    aria-label="Delete {{ $patient->full_name }}"
                                                    data-confirm="This will permanently remove {{ $patient->full_name }}'s patient record."
                                                    data-confirm-title="Delete patient record?"
                                                    data-confirm-ok="Delete"
                                                    data-confirm-cancel="Cancel"
                                                    data-confirm-tone="danger"
                                                    data-confirm-icon="trash">
                                                Delete
                                            </button>
                                        </form>
                                    @endif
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

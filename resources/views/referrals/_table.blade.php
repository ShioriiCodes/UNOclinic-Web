@php
    /**
     * Shared responsive referrals table.
     * Expects:
     *   $area      - 'admin' | 'staff'
     *   $referrals - LengthAwarePaginator|Collection of Referral
     */
    $items = $referrals ?? collect();
@endphp

@if ($items->isEmpty())
    <div class="empty-state" role="status">
        <div class="empty-state__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <path d="M10 13h4"/>
                <path d="M10 17h4"/>
            </svg>
        </div>
        <h3>No referrals found</h3>
        <p>Try adjusting filters, or create a new referral for further medical management.</p>
        <a href="{{ route("{$area}.referrals.create") }}" class="btn btn-primary">+ New referral</a>
    </div>
@else
    <div class="table-card card">
        <div class="table-scroll">
            <table class="uno-table referrals-table" aria-label="Referrals">
                <thead>
                    <tr>
                        <th scope="col">Referral date</th>
                        <th scope="col">Patient</th>
                        <th scope="col">Referred to</th>
                        <th scope="col">Reason</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="col-actions" aria-label="Actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $referral)
                        @php $patient = $referral->patient; @endphp
                        <tr>
                            <td>
                                <div class="visit-date">
                                    <span class="visit-date__main">{{ optional($referral->referral_date)->format('M j, Y') }}</span>
                                    @if ($referral->follow_up_date)
                                        <span class="visit-date__sub">Follow-up: {{ $referral->follow_up_date->format('M j, Y') }}</span>
                                    @endif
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
                            <td>{{ $referral->referred_to }}</td>
                            <td class="col-wrap">{{ \Illuminate\Support\Str::limit($referral->reason, 80) }}</td>
                            <td>
                                <span class="status-pill status-pill--{{ $referral->status }}">{{ $referral->status_label }}</span>
                            </td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a href="{{ route("{$area}.referrals.show", $referral) }}" class="btn btn-outline btn-sm" aria-label="View referral">View</a>
                                    <a href="{{ route("{$area}.referrals.edit", $referral) }}" class="btn btn-accent btn-sm" aria-label="Edit referral">Edit</a>
                                    @if ($referral->isOpen() && \Illuminate\Support\Facades\Route::has("{$area}.referrals.complete"))
                                        <form method="POST" action="{{ route("{$area}.referrals.complete", $referral) }}" class="inline-form"
                                              data-confirm-title="Mark as completed?"
                                              data-confirm-message="The referral will be closed."
                                              data-confirm-confirm-label="Mark completed">
                                            @csrf
                                            <button type="submit" class="btn btn-primary btn-sm" aria-label="Mark referral completed">Complete</button>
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

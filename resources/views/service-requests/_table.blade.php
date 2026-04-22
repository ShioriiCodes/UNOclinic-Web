@php
    /**
     * Shared responsive service-requests table.
     * Expects: $area ('admin'|'staff'), $requests
     */
    $items = $requests ?? collect();
@endphp

@if ($items->isEmpty())
    <div class="empty-state" role="status">
        <div class="empty-state__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
        </div>
        <h3>No service requests found</h3>
        <p>When clients submit a request, it will appear here for processing.</p>
    </div>
@else
    <div class="table-card card">
        <div class="table-scroll">
            <table class="uno-table requests-table" aria-label="Service requests">
                <thead>
                    <tr>
                        <th scope="col">Submitted</th>
                        <th scope="col">Requester</th>
                        <th scope="col">Type</th>
                        <th scope="col">Subject / Purpose</th>
                        <th scope="col">Status</th>
                        <th scope="col">Handled by</th>
                        <th scope="col" class="col-actions" aria-label="Actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $r)
                        <tr>
                            <td>
                                <div class="visit-date">
                                    <span class="visit-date__main">{{ $r->created_at?->format('M j, Y') }}</span>
                                    <span class="visit-date__sub">{{ $r->created_at?->format('g:i A') }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="patient-cell">
                                    <span class="patient-cell__avatar" aria-hidden="true">
                                        {{ strtoupper(substr($r->user?->name ?? '?', 0, 1)) }}
                                    </span>
                                    <div class="patient-cell__body">
                                        <span class="patient-cell__name">{{ $r->user?->name ?? '—' }}</span>
                                        <span class="patient-cell__meta">
                                            @if ($r->patient)
                                                <span class="type-pill type-pill--{{ $r->patient->patient_type }}">{{ ucfirst($r->patient->patient_type) }}</span>
                                                @if ($r->patient->student_or_employee_id) &middot; {{ $r->patient->student_or_employee_id }} @endif
                                            @else
                                                <span class="text-secondary">No patient link</span>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="req-type-pill req-type-pill--{{ $r->request_type }}">{{ $r->request_type_label }}</span></td>
                            <td class="col-wrap">
                                @if ($r->subject)
                                    <strong>{{ $r->subject }}</strong><br>
                                @endif
                                <span class="text-secondary">{{ \Illuminate\Support\Str::limit($r->purpose ?: $r->message, 80) }}</span>
                            </td>
                            <td><span class="status-pill status-pill--{{ $r->status }}">{{ $r->status_label }}</span></td>
                            <td>{{ $r->handler?->name ?? '—' }}</td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a href="{{ route("{$area}.requests.show", $r) }}" class="btn btn-outline btn-sm" aria-label="View request">View</a>
                                    <a href="{{ route("{$area}.requests.edit", $r) }}" class="btn btn-accent btn-sm" aria-label="Edit request">Edit</a>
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

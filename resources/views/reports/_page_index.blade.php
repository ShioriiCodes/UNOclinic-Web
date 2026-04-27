<div class="page-header">
    <div>
        <h1>Reports</h1>
        <p class="sub">Operational snapshot across core UNOclinic modules.</p>
    </div>
</div>

<div class="inv-summary">
    <div class="inv-card inv-card--total">
        <span class="inv-card__label">Patients</span>
        <span class="inv-card__value">{{ $stats['patients_total'] ?? 0 }}</span>
    </div>
    <div class="inv-card inv-card--stock">
        <span class="inv-card__label">Clinic visits</span>
        <span class="inv-card__value">{{ $stats['visits_total'] ?? 0 }}</span>
        <span class="inv-card__sub">{{ $stats['visits_this_month'] ?? 0 }} this month</span>
    </div>
    <div class="inv-card inv-card--near {{ ($stats['certificates_pending'] ?? 0) > 0 ? 'inv-card--alert' : '' }}">
        <span class="inv-card__label">Certificates pending</span>
        <span class="inv-card__value">{{ $stats['certificates_pending'] ?? 0 }}</span>
        <span class="inv-card__sub">of {{ $stats['certificates_total'] ?? 0 }} total</span>
    </div>
    <div class="inv-card inv-card--low {{ ($stats['referrals_open'] ?? 0) > 0 ? 'inv-card--alert' : '' }}">
        <span class="inv-card__label">Open referrals</span>
        <span class="inv-card__value">{{ $stats['referrals_open'] ?? 0 }}</span>
        <span class="inv-card__sub">of {{ $stats['referrals_total'] ?? 0 }} total</span>
    </div>
    <div class="inv-card inv-card--expired {{ ($stats['inventory_low'] ?? 0) > 0 ? 'inv-card--alert' : '' }}">
        <span class="inv-card__label">Low inventory items</span>
        <span class="inv-card__value">{{ $stats['inventory_low'] ?? 0 }}</span>
        <span class="inv-card__sub">of {{ $stats['inventory_items'] ?? 0 }} items</span>
    </div>
</div>

<div class="table-card card">
    <div class="table-scroll">
        <table class="uno-table" aria-label="Report metrics">
            <thead>
                <tr>
                    <th scope="col">Module</th>
                    <th scope="col">Metric</th>
                    <th scope="col">Value</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>Patients</td><td>Total records</td><td>{{ $stats['patients_total'] ?? 0 }}</td></tr>
                <tr><td>Visits</td><td>Total encounters</td><td>{{ $stats['visits_total'] ?? 0 }}</td></tr>
                <tr><td>Visits</td><td>This month</td><td>{{ $stats['visits_this_month'] ?? 0 }}</td></tr>
                <tr><td>Certificates</td><td>Total certificates</td><td>{{ $stats['certificates_total'] ?? 0 }}</td></tr>
                <tr><td>Certificates</td><td>Pending</td><td>{{ $stats['certificates_pending'] ?? 0 }}</td></tr>
                <tr><td>Referrals</td><td>Total referrals</td><td>{{ $stats['referrals_total'] ?? 0 }}</td></tr>
                <tr><td>Referrals</td><td>Open referrals</td><td>{{ $stats['referrals_open'] ?? 0 }}</td></tr>
                <tr><td>Service Requests</td><td>Total requests</td><td>{{ $stats['requests_total'] ?? 0 }}</td></tr>
                <tr><td>Service Requests</td><td>Open requests</td><td>{{ $stats['requests_open'] ?? 0 }}</td></tr>
                <tr><td>Inventory</td><td>Total items</td><td>{{ $stats['inventory_items'] ?? 0 }}</td></tr>
                <tr><td>Inventory</td><td>Low stock items</td><td>{{ $stats['inventory_low'] ?? 0 }}</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="page-header">
    <div>
        <h1>Reports</h1>
        <p class="sub">Operational snapshot across core UNOclinic modules.</p>
    </div>
</div>

<div class="inv-summary">
    <div class="inv-card inv-card--total">
        <span class="inv-card__label">Patients</span>
        <span class="inv-card__value">{{ $stats['patients_total'] ?? 0 }}</span>
    </div>
    <div class="inv-card inv-card--stock">
        <span class="inv-card__label">Clinic visits</span>
        <span class="inv-card__value">{{ $stats['visits_total'] ?? 0 }}</span>
        <span class="inv-card__sub">{{ $stats['visits_this_month'] ?? 0 }} this month</span>
    </div>
    <div class="inv-card inv-card--near {{ ($stats['certificates_pending'] ?? 0) > 0 ? 'inv-card--alert' : '' }}">
        <span class="inv-card__label">Certificates pending</span>
        <span class="inv-card__value">{{ $stats['certificates_pending'] ?? 0 }}</span>
        <span class="inv-card__sub">of {{ $stats['certificates_total'] ?? 0 }} total</span>
    </div>
    <div class="inv-card inv-card--low {{ ($stats['referrals_open'] ?? 0) > 0 ? 'inv-card--alert' : '' }}">
        <span class="inv-card__label">Open referrals</span>
        <span class="inv-card__value">{{ $stats['referrals_open'] ?? 0 }}</span>
        <span class="inv-card__sub">of {{ $stats['referrals_total'] ?? 0 }} total</span>
    </div>
    <div class="inv-card inv-card--expired {{ ($stats['inventory_low'] ?? 0) > 0 ? 'inv-card--alert' : '' }}">
        <span class="inv-card__label">Low inventory items</span>
        <span class="inv-card__value">{{ $stats['inventory_low'] ?? 0 }}</span>
        <span class="inv-card__sub">of {{ $stats['inventory_items'] ?? 0 }} items</span>
    </div>
</div>

<div class="table-card card">
    <div class="table-scroll">
        <table class="uno-table" aria-label="Report metrics">
            <thead>
                <tr>
                    <th scope="col">Module</th>
                    <th scope="col">Metric</th>
                    <th scope="col">Value</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>Patients</td><td>Total records</td><td>{{ $stats['patients_total'] ?? 0 }}</td></tr>
                <tr><td>Visits</td><td>Total encounters</td><td>{{ $stats['visits_total'] ?? 0 }}</td></tr>
                <tr><td>Visits</td><td>This month</td><td>{{ $stats['visits_this_month'] ?? 0 }}</td></tr>
                <tr><td>Certificates</td><td>Total certificates</td><td>{{ $stats['certificates_total'] ?? 0 }}</td></tr>
                <tr><td>Certificates</td><td>Pending</td><td>{{ $stats['certificates_pending'] ?? 0 }}</td></tr>
                <tr><td>Referrals</td><td>Total referrals</td><td>{{ $stats['referrals_total'] ?? 0 }}</td></tr>
                <tr><td>Referrals</td><td>Open referrals</td><td>{{ $stats['referrals_open'] ?? 0 }}</td></tr>
                <tr><td>Service Requests</td><td>Total requests</td><td>{{ $stats['requests_total'] ?? 0 }}</td></tr>
                <tr><td>Service Requests</td><td>Open requests</td><td>{{ $stats['requests_open'] ?? 0 }}</td></tr>
                <tr><td>Inventory</td><td>Total items</td><td>{{ $stats['inventory_items'] ?? 0 }}</td></tr>
                <tr><td>Inventory</td><td>Low stock items</td><td>{{ $stats['inventory_low'] ?? 0 }}</td></tr>
            </tbody>
        </table>
    </div>
</div>


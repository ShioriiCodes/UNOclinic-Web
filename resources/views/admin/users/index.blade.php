@extends('layouts.uno')
@section('title', 'Users')
@section('content')

@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $users */
    $f = $filters ?? [];
    $q      = $f['q']            ?? '';
    $role   = $f['role']         ?? '';
    $status = $f['status']       ?? '';
    $link   = $f['patient_link'] ?? '';
    $hasFilters = $q !== '' || $role !== '' || $status !== '' || $link !== '';
@endphp

<div class="page-header">
    <div>
        <h1>User management</h1>
        <p class="sub">Provision staff accounts, manage clients, and control access to the clinic system.</p>
    </div>
    <div class="page-header__actions">
        <a href="{{ route('admin.users.create-staff') }}" class="btn btn-primary">+ New staff account</a>
        <a href="{{ route('admin.users.create') }}" class="btn btn-outline">New user</a>
    </div>
</div>

@if (session('status'))
    <div class="flash flash--success" role="status">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="flash flash--error" role="alert">{{ session('error') }}</div>
@endif

<form class="filter-bar filter-bar--users"
      method="GET"
      action="{{ route('admin.users.index') }}"
      role="search"
      aria-label="Filter users">

    <div class="filter-bar__search">
        <label for="u-search" class="sr-only">Search users</label>
        <input type="search" id="u-search" name="q" value="{{ $q }}" class="form-control"
               placeholder="Search by name, email, or contact" autocomplete="off">
    </div>

    <div class="filter-bar__select">
        <label for="u-role" class="sr-only">Role</label>
        <select id="u-role" name="role" class="form-control">
            <option value="">All roles</option>
            @foreach ($roles as $r)
                <option value="{{ $r->name }}" @selected($role === $r->name)>{{ ucfirst($r->name) }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="u-status" class="sr-only">Status</label>
        <select id="u-status" name="status" class="form-control">
            <option value="">All statuses</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="filter-bar__select">
        <label for="u-link" class="sr-only">Patient link</label>
        <select id="u-link" name="patient_link" class="form-control">
            <option value="">All client links</option>
            <option value="linked"   @selected($link === 'linked')>Linked to patient</option>
            <option value="unlinked" @selected($link === 'unlinked')>Not linked</option>
        </select>
    </div>

    <div class="filter-bar__actions">
        <button type="submit" class="btn btn-primary">Apply</button>
        @if ($hasFilters)
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Clear</a>
        @endif
    </div>
</form>

@if ($users->isEmpty())
    <div class="empty-state" role="status">
        <h3>No users match these filters</h3>
        <p>Try clearing filters, or create a new account above.</p>
    </div>
@else
    <div class="table-card card">
        <div class="table-scroll">
            <table class="uno-table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Linked patient</th>
                        <th scope="col">Created</th>
                        <th scope="col" class="col-actions" aria-label="Actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        @php
                            $isSelf = auth()->id() === $u->id;
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a>
                                @if ($isSelf)
                                    <span class="role-badge role-badge--you">You</span>
                                @endif
                            </td>
                            <td>{{ $u->email }}</td>
                            <td>
                                @php $roleName = optional($u->role)->name; @endphp
                                <span class="role-badge role-badge--{{ $roleName ?: 'none' }}">
                                    {{ $roleName ? ucfirst($roleName) : 'No role' }}
                                </span>
                            </td>
                            <td>
                                <span class="status-pill status-pill--{{ $u->status }}">
                                    {{ $u->status_label }}
                                </span>
                            </td>
                            <td>
                                @if ($u->isClient())
                                    @if ($u->patient)
                                        <a href="{{ route('admin.patients.show', $u->patient) }}">
                                            {{ $u->patient->first_name }} {{ $u->patient->last_name }}
                                        </a>
                                    @else
                                        <span class="text-secondary">Not linked</span>
                                    @endif
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td>{{ $u->created_at?->format('M j, Y') }}</td>
                            <td class="col-actions">
                                <a href="{{ route('admin.users.show', $u) }}" class="btn btn-outline btn-sm">View</a>
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-outline btn-sm">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (method_exists($users, 'links'))
            <div class="table-card__footer">{{ $users->links() }}</div>
        @endif
    </div>
@endif

@endsection

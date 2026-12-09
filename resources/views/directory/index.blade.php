@extends('layouts.app')

@section('title', 'Employee Directory')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/directory/index.css') }}">
@endpush

@section('content')
@php
    use Illuminate\Support\Str;

    $currentQuery      = request('q', '');
    $currentDepartment = request('department', '');
    $currentRole       = request('role', '');
    $currentSort       = request('sort', 'name');
    $hasFilters        = $currentQuery !== '' || $currentDepartment !== '' || $currentRole !== '';
@endphp

<section class="directory" aria-labelledby="directory-title">

    <header class="directory-header">
        <div>
            <h1 id="directory-title">Employee Directory</h1>
            <p class="directory-subtitle">
                {{ $employees->total() }} {{ Str::plural('colleague', $employees->total()) }} found
            </p>
        </div>

        <div class="directory-header-actions">
            {{-- Grid / List view toggle --}}
            <div class="view-toggle" role="group" aria-label="Choose how staff are displayed">
                <button type="button" class="view-toggle-btn is-active" id="view-grid"
                        data-view="grid" aria-pressed="true">
                    <span aria-hidden="true">&#9638;</span> Grid
                </button>
                <button type="button" class="view-toggle-btn" id="view-list"
                        data-view="list" aria-pressed="false">
                    <span aria-hidden="true">&#9776;</span> List
                </button>
            </div>

            @if (auth()->user()?->hasAnyRole(['admin', 'hr']))
                <button type="button" class="btn btn-primary" id="openAddStaffBtn">
                    + Add Staff / Admin
                </button>
            @endif
        </div>
    </header>

    {{-- Search, filter and sort --}}
    <form method="GET" action="{{ route('directory.index') }}" class="card directory-filters"
          id="directory-filters" role="search" aria-label="Search the employee directory">

        <div class="filter-field filter-search">
            <label for="q">Search</label>
            <input type="search" id="q" name="q" class="form-control"
                   value="{{ $currentQuery }}"
                   placeholder="Name, job title, email, role...">
        </div>

        <div class="filter-field">
            <label for="department">Department</label>
            <select id="department" name="department" class="form-control">
                <option value="">All departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}"
                        {{ (string) $currentDepartment === (string) $department->id ? 'selected' : '' }}>
                        {{ $department->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-field">
            <label for="role">Role</label>
            <select id="role" name="role" class="form-control">
                <option value="">All roles</option>
                @foreach ($availableRoles as $roleKey => $roleLabel)
                    <option value="{{ $roleKey }}" {{ $currentRole === $roleKey ? 'selected' : '' }}>
                        {{ $roleLabel }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-field">
            <label for="sort">Sort by</label>
            <select id="sort" name="sort" class="form-control">
                <option value="name" {{ $currentSort === 'name' ? 'selected' : '' }}>Name (A–Z)</option>
                <option value="department" {{ $currentSort === 'department' ? 'selected' : '' }}>Department</option>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Search</button>
            @if ($hasFilters)
                <a href="{{ route('directory.index') }}" class="btn btn-secondary">Clear</a>
            @endif
        </div>
    </form>

    {{-- Results --}}
    @if ($employees->count())
        <ul class="staff-list view-grid" id="staff-container" aria-label="Staff members">
            @foreach ($employees as $employee)
                @php
                    $words    = preg_split('/\s+/', trim($employee->name));
                    $initials = Str::upper(Str::substr($words[0] ?? '', 0, 1) . Str::substr(count($words) > 1 ? end($words) : '', 0, 1));
                    $empRoles = $employee->role_slugs;
                    $empDepts = $employee->departments ?? collect([$employee->department])->filter();
                    $empDeptIds = $empDepts->pluck('id')->all();
                @endphp
                <li class="staff-item">
                    <article class="card staff-card">
                        <div class="staff-card-top">
                            <div class="staff-avatar" aria-hidden="true">{{ $initials }}</div>
                            <div class="staff-info">
                                <h2 class="staff-name">
                                    <a href="{{ route('directory.show', $employee) }}">{{ $employee->name }}</a>
                                </h2>
                                <p class="staff-title">{{ $employee->job_title ?: 'No job title' }}</p>
                            </div>
                        </div>

                        {{-- Multiple Roles Badges --}}
                        <div class="staff-badge-group" aria-label="Assigned roles">
                            @foreach ($empRoles as $rKey)
                                <span class="badge role-pill role-pill-{{ Str::slug($rKey) }}">
                                    {{ $availableRoles[$rKey] ?? Str::title($rKey) }}
                                </span>
                            @endforeach
                        </div>

                        {{-- Multiple Departments Badges --}}
                        <div class="staff-badge-group" aria-label="Assigned departments">
                            @foreach ($empDepts as $dept)
                                <a href="{{ route('departments.show', $dept->id) }}" class="badge dept-pill">
                                    {{ $dept->name }}
                                </a>
                            @endforeach
                        </div>

                        <ul class="staff-contact">
                            <li>
                                <span class="visually-hidden">Email:</span>
                                <a href="mailto:{{ $employee->email }}">{{ $employee->email }}</a>
                            </li>
                            @if ($employee->phone)
                                <li>
                                    <span class="visually-hidden">Phone:</span>
                                    <a href="tel:{{ $employee->phone }}">{{ $employee->phone }}</a>
                                </li>
                            @endif
                        </ul>

                        <div class="staff-card-actions">
                            <a href="{{ route('directory.show', $employee) }}" class="btn btn-secondary staff-action-btn"
                               aria-label="View profile of {{ $employee->name }}">View Profile</a>
                            @if (auth()->user()?->hasAnyRole(['admin', 'hr']))
                                <button type="button"
                                        class="btn btn-primary staff-action-btn"
                                        data-manage-staff
                                        data-staff-name="{{ $employee->name }}"
                                        data-update-url="{{ route('directory.assignments.update', $employee->id) }}"
                                        data-staff-roles='@json($empRoles)'
                                        data-staff-depts='@json($empDeptIds)'>
                                    Roles &amp; Depts
                                </button>
                            @endif
                        </div>
                    </article>
                </li>
            @endforeach
        </ul>
    @else
        <div class="card empty-state" role="status">
            <div class="empty-icon" aria-hidden="true">&#128269;</div>
            <h2>No staff found</h2>
            <p>
                @if ($hasFilters)
                    Nothing matches your search. Try a different keyword or clear the filters.
                @else
                    There are no employees in the directory yet.
                @endif
            </p>
            @if ($hasFilters)
                <a href="{{ route('directory.index') }}" class="btn btn-primary">Clear filters</a>
            @endif
        </div>
    @endif

    {{-- Pagination --}}
    @if ($employees->hasPages())
        @php
            $current = $employees->currentPage();
            $last    = $employees->lastPage();
            $start   = max(1, $current - 2);
            $end     = min($last, $current + 2);
        @endphp
        <nav class="pagination" aria-label="Directory pages">
            @if ($employees->onFirstPage())
                <span class="page-link is-disabled" aria-disabled="true">&laquo; Previous</span>
            @else
                <a class="page-link" href="{{ $employees->appends(request()->query())->previousPageUrl() }}" rel="prev">&laquo; Previous</a>
            @endif

            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span class="page-link is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="page-link" href="{{ $employees->appends(request()->query())->url($page) }}"
                       aria-label="Go to page {{ $page }}">{{ $page }}</a>
                @endif
            @endfor

            @if ($employees->hasMorePages())
                <a class="page-link" href="{{ $employees->appends(request()->query())->nextPageUrl() }}" rel="next">Next &raquo;</a>
            @else
                <span class="page-link is-disabled" aria-disabled="true">Next &raquo;</span>
            @endif
        </nav>
    @endif
</section>

{{-- MODAL 1: Add New Staff / Admin (Multiple Roles & Multiple Departments) --}}
<div id="addStaffModal" class="dir-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="addStaffModalTitle">
    <div class="dir-modal dir-modal-lg">
        <div class="dir-modal-header">
            <h2 id="addStaffModalTitle" class="dir-modal-title">Add Staff Member / Administrator</h2>
            <button type="button" class="dir-modal-close" data-close-modal="addStaffModal" aria-label="Close modal">&times;</button>
        </div>

        <form id="addStaffForm" method="POST" action="{{ route('directory.store') }}" class="form-stack" novalidate>
            @csrf
            <div class="grid grid-2">
                <div class="form-group">
                    <label for="new_staff_name" class="form-label">Full Name *</label>
                    <input id="new_staff_name" name="name" type="text" class="form-control" value="{{ old('name') }}" placeholder="e.g. Dr. Paul Ndifor" required>
                    <span class="form-error" id="errNewName">@error('name') {{ $message }} @enderror</span>
                </div>
                <div class="form-group">
                    <label for="new_staff_email" class="form-label">Company Email *</label>
                    <input id="new_staff_email" name="email" type="email" class="form-control" value="{{ old('email') }}" placeholder="paul.ndifor@teamboard.local" required>
                    <span class="form-error" id="errNewEmail">@error('email') {{ $message }} @enderror</span>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="new_staff_title" class="form-label">Job Title *</label>
                    <input id="new_staff_title" name="job_title" type="text" class="form-control" value="{{ old('job_title') }}" placeholder="e.g. Systems Administrator" required>
                    <span class="form-error" id="errNewTitle">@error('job_title') {{ $message }} @enderror</span>
                </div>
                <div class="form-group">
                    <label for="new_staff_phone" class="form-label">Phone Number</label>
                    <input id="new_staff_phone" name="phone" type="tel" class="form-control" value="{{ old('phone') }}" placeholder="+237 6XX XXX XXX">
                </div>
            </div>

            <div class="form-group">
                <label for="new_staff_office" class="form-label">Office Location</label>
                <input id="new_staff_office" name="office_location" type="text" class="form-control" value="{{ old('office_location') }}" placeholder="e.g. Block A, Room 201">
            </div>

            {{-- Multiple Roles Checkboxes --}}
            <fieldset class="dir-fieldset">
                <legend class="form-label">Assign Roles (Select one or more — check Admin to grant admin privileges) *</legend>
                <div class="dir-check-grid">
                    @foreach ($availableRoles as $roleKey => $roleLabel)
                        <label class="dir-check-card">
                            <input type="checkbox" name="roles[]" value="{{ $roleKey }}" {{ $roleKey === 'employee' ? 'checked' : '' }}>
                            <span>{{ $roleLabel }}</span>
                        </label>
                    @endforeach
                </div>
                <span class="form-error" id="errNewRoles">@error('roles') {{ $message }} @enderror</span>
            </fieldset>

            {{-- Multiple Departments Checkboxes --}}
            <fieldset class="dir-fieldset">
                <legend class="form-label">Assign Departments (Staff can belong to multiple departments) *</legend>
                <div class="dir-check-grid">
                    @foreach ($departments as $dept)
                        <label class="dir-check-card">
                            <input type="checkbox" name="departments[]" value="{{ $dept->id }}">
                            <span>{{ $dept->name }} ({{ $dept->code }})</span>
                        </label>
                    @endforeach
                </div>
                <span class="form-error" id="errNewDepts">@error('departments') {{ $message }} @enderror</span>
            </fieldset>

            <div class="dir-modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal="addStaffModal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Staff / Admin</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 2: Manage Existing Staff Roles & Departments --}}
<div id="manageAssignmentsModal" class="dir-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="manageAssignmentsTitle">
    <div class="dir-modal">
        <div class="dir-modal-header">
            <h2 id="manageAssignmentsTitle" class="dir-modal-title">Manage Roles &amp; Departments</h2>
            <button type="button" class="dir-modal-close" data-close-modal="manageAssignmentsModal" aria-label="Close modal">&times;</button>
        </div>

        <p class="text-muted">Updating assignments for <strong id="manageStaffName"></strong></p>

        <form id="manageAssignmentsForm" method="POST" action="" class="form-stack" novalidate>
            @csrf
            @method('PUT')

            <fieldset class="dir-fieldset">
                <legend class="form-label">Assigned Roles (Multiple allowed) *</legend>
                <div class="dir-check-grid" id="manageRolesList">
                    @foreach ($availableRoles as $roleKey => $roleLabel)
                        <label class="dir-check-card">
                            <input type="checkbox" name="roles[]" value="{{ $roleKey }}">
                            <span>{{ $roleLabel }}</span>
                        </label>
                    @endforeach
                </div>
                <span class="form-error" id="errManageRoles"></span>
            </fieldset>

            <fieldset class="dir-fieldset">
                <legend class="form-label">Assigned Departments (Multiple allowed) *</legend>
                <div class="dir-check-grid" id="manageDeptsList">
                    @foreach ($departments as $dept)
                        <label class="dir-check-card">
                            <input type="checkbox" name="departments[]" value="{{ $dept->id }}">
                            <span>{{ $dept->name }}</span>
                        </label>
                    @endforeach
                </div>
                <span class="form-error" id="errManageDepts"></span>
            </fieldset>

            <div class="dir-modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal="manageAssignmentsModal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Assignments</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/directory/index.js') }}" defer></script>
@endpush

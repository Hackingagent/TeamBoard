@extends('layouts.app')

@section('title', 'Departments')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/departments/index.css') }}">
@endpush

@section('content')
    <x-page-header
        title="Departments"
        subtitle="Create and manage company departments and assign staff members (staff can belong to multiple departments).">
        <x-slot:actions>
            <a href="{{ route('directory.index') }}" class="btn btn-secondary">Employee Directory</a>
            @if (auth()->user()?->hasAnyRole(['admin', 'manager']))
                <button type="button" class="btn btn-primary" id="openCreateDeptBtn">+ Add Department</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Summary KPIs --}}
    <div class="grid grid-3">
        <x-card>
            <p class="stat-label">Total Departments</p>
            <p class="stat-value">{{ $stats['total_departments'] ?? 0 }}</p>
        </x-card>
        <x-card>
            <p class="stat-label">Total Staff</p>
            <p class="stat-value">{{ $stats['total_staff'] ?? 0 }}</p>
        </x-card>
        <x-card>
            <p class="stat-label">Cross-Department Staff</p>
            <p class="stat-value">{{ $stats['multi_department_staff'] ?? 0 }}</p>
        </x-card>
    </div>

    {{-- Search Toolbar --}}
    <div class="dept-toolbar">
        <label for="deptSearchInput" class="sr-only">Search departments</label>
        <input type="search" id="deptSearchInput" class="form-control dept-search-input" placeholder="Search departments by name or code...">
    </div>

    {{-- Department Cards Grid --}}
    <div class="dept-grid" id="departmentsGrid">
        @foreach ($departments as $dept)
            <article class="card dept-card" data-dept-search="{{ strtolower($dept->name . ' ' . $dept->code . ' ' . ($dept->description ?? '')) }}">
                <div class="dept-card-header">
                    <div>
                        <x-badge variant="brand">{{ $dept->code }}</x-badge>
                        <h2 class="dept-card-title">
                            <a href="{{ route('departments.show', $dept->id) }}">{{ $dept->name }}</a>
                        </h2>
                    </div>
                    <span class="dept-count-pill">{{ $dept->staff_count }} {{ \Illuminate\Support\Str::plural('member', $dept->staff_count) }}</span>
                </div>

                <p class="dept-card-desc">{{ $dept->description ?: 'No description provided.' }}</p>

                {{-- Member Preview Avatars --}}
                <div class="dept-avatars">
                    @forelse ($dept->members->take(5) as $member)
                        @php
                            $parts = preg_split('/\s+/', trim($member->name));
                            $initials = strtoupper(substr($parts[0] ?? '', 0, 1) . substr(count($parts) > 1 ? end($parts) : '', 0, 1));
                        @endphp
                        <a href="{{ route('directory.show', $member) }}" class="dept-avatar-chip" title="{{ $member->name }}">
                            {{ $initials }}
                        </a>
                    @empty
                        <span class="text-muted" style="font-size: 12px;">No members assigned yet</span>
                    @endforelse
                    @if ($dept->members->count() > 5)
                        <span class="dept-avatar-more">+{{ $dept->members->count() - 5 }}</span>
                    @endif
                </div>

                <div class="dept-card-actions">
                    <a href="{{ route('departments.show', $dept->id) }}" class="btn btn-secondary dept-btn-sm">View</a>
                    @if (auth()->user()?->hasAnyRole(['admin', 'manager']))
                        <button type="button"
                                class="btn btn-primary dept-btn-sm"
                                data-manage-members
                                data-dept-name="{{ $dept->name }}"
                                data-sync-url="{{ route('departments.members.sync', $dept->id) }}"
                                data-member-ids='@json($dept->member_ids)'>
                            Members
                        </button>
                        <button type="button"
                                class="btn btn-secondary dept-btn-sm"
                                data-edit-dept
                                data-update-url="{{ route('departments.update', $dept->id) }}"
                                data-dept-name="{{ $dept->name }}"
                                data-dept-code="{{ $dept->code }}"
                                data-dept-desc="{{ $dept->description }}">
                            Edit
                        </button>
                        <button type="button"
                                class="btn btn-danger dept-btn-sm"
                                data-delete-dept
                                data-delete-url="{{ route('departments.destroy', $dept->id) }}"
                                data-dept-name="{{ $dept->name }}">
                            Delete
                        </button>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    {{-- MODAL 1: Create Department --}}
    <div id="createDeptModal" class="dept-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="createDeptTitle">
        <div class="dept-modal">
            <div class="dept-modal-header">
                <h2 id="createDeptTitle" class="dept-modal-title">Add New Department</h2>
                <button type="button" class="dept-modal-close" data-close-dept-modal="createDeptModal" aria-label="Close modal">&times;</button>
            </div>
            <form id="createDeptForm" method="POST" action="{{ route('departments.store') }}" class="form-stack" novalidate>
                @csrf
                <div class="form-group">
                    <label for="create_dept_name" class="form-label">Department Name *</label>
                    <input id="create_dept_name" name="name" type="text" class="form-control" placeholder="e.g. Marketing" required>
                    <span class="form-error" id="errCreateDeptName"></span>
                </div>
                <div class="form-group">
                    <label for="create_dept_code" class="form-label">Short Code *</label>
                    <input id="create_dept_code" name="code" type="text" maxlength="10" class="form-control" placeholder="e.g. MKT" required>
                    <span class="form-error" id="errCreateDeptCode"></span>
                </div>
                <div class="form-group">
                    <label for="create_dept_desc" class="form-label">Description</label>
                    <textarea id="create_dept_desc" name="description" rows="3" class="form-control" placeholder="Department purpose and responsibilities..."></textarea>
                </div>
                <div class="dept-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-dept-modal="createDeptModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Department</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 2: Edit Department --}}
    <div id="editDeptModal" class="dept-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="editDeptTitle">
        <div class="dept-modal">
            <div class="dept-modal-header">
                <h2 id="editDeptTitle" class="dept-modal-title">Edit Department</h2>
                <button type="button" class="dept-modal-close" data-close-dept-modal="editDeptModal" aria-label="Close modal">&times;</button>
            </div>
            <form id="editDeptForm" method="POST" action="" class="form-stack" novalidate>
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label for="edit_dept_name" class="form-label">Department Name *</label>
                    <input id="edit_dept_name" name="name" type="text" class="form-control" required>
                    <span class="form-error" id="errEditDeptName"></span>
                </div>
                <div class="form-group">
                    <label for="edit_dept_code" class="form-label">Short Code *</label>
                    <input id="edit_dept_code" name="code" type="text" maxlength="10" class="form-control" required>
                    <span class="form-error" id="errEditDeptCode"></span>
                </div>
                <div class="form-group">
                    <label for="edit_dept_desc" class="form-label">Description</label>
                    <textarea id="edit_dept_desc" name="description" rows="3" class="form-control"></textarea>
                </div>
                <div class="dept-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-dept-modal="editDeptModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 3: Manage Department Members (Assign Staff Directly) --}}
    <div id="manageMembersModal" class="dept-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="manageMembersTitle">
        <div class="dept-modal dept-modal-lg">
            <div class="dept-modal-header">
                <h2 id="manageMembersTitle" class="dept-modal-title">Manage Department Members</h2>
                <button type="button" class="dept-modal-close" data-close-dept-modal="manageMembersModal" aria-label="Close modal">&times;</button>
            </div>
            <p class="text-muted">Select staff members for <strong id="membersDeptName"></strong>. Staff can belong to multiple departments.</p>

            <div class="form-group" style="margin: 10px 0;">
                <label for="memberModalSearch" class="sr-only">Filter staff</label>
                <input type="search" id="memberModalSearch" class="form-control" placeholder="Filter staff by name or job title...">
            </div>

            <form id="manageMembersForm" method="POST" action="" class="form-stack">
                @csrf
                <div class="dept-member-picker" id="memberPickerList">
                    @foreach ($employees as $emp)
                        <label class="dept-member-option" data-member-search="{{ strtolower($emp->name . ' ' . $emp->job_title) }}">
                            <input type="checkbox" name="member_ids[]" value="{{ $emp->id }}">
                            <span class="dept-member-info">
                                <strong>{{ $emp->name }}</strong>
                                <span>{{ $emp->job_title }} &bull; Currently in: {{ $emp->departments->pluck('name')->implode(', ') }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <div class="dept-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-dept-modal="manageMembersModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Members</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 4: Delete Department Confirmation --}}
    <div id="deleteDeptModal" class="dept-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="deleteDeptTitle">
        <div class="dept-modal">
            <div class="dept-modal-header">
                <h2 id="deleteDeptTitle" class="dept-modal-title">Delete Department</h2>
                <button type="button" class="dept-modal-close" data-close-dept-modal="deleteDeptModal" aria-label="Close modal">&times;</button>
            </div>
            <p class="text-muted">
                Are you sure you want to delete <strong id="deleteDeptName"></strong>? This action cannot be undone.
            </p>
            <form id="deleteDeptForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="dept-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-dept-modal="deleteDeptModal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/departments/index.js') }}" defer></script>
@endpush


@extends('layouts.app')

@section('title', $department->name . ' — Department')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/departments/show.css') }}">
@endpush

@section('content')
    <a href="{{ route('departments.index') }}" class="dept-back-link">&larr; Back to Departments</a>

    <x-page-header
        :title="$department->name . ' (' . $department->code . ')'"
        :subtitle="$department->description ?: 'Department members and assignments.'">
        @if (auth()->user()?->hasAnyRole(['admin', 'manager']))
            <x-slot:actions>
                <button type="button" class="btn btn-secondary" id="openShowEditDeptBtn">Edit Department</button>
                <button type="button" class="btn btn-primary" id="openShowMembersBtn">+ Add / Manage Staff</button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-card title="Assigned Staff Members ({{ $department->staff_count }})" :padding="false">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Staff Member</th>
                        <th>Roles</th>
                        <th>All Departments</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($department->members as $member)
                        @php
                            $parts = preg_split('/\s+/', trim($member->name));
                            $initials = strtoupper(substr($parts[0] ?? '', 0, 1) . substr(count($parts) > 1 ? end($parts) : '', 0, 1));
                        @endphp
                        <tr>
                            <td>
                                <div class="dept-staff-cell">
                                    <span class="dept-staff-avatar" aria-hidden="true">{{ $initials }}</span>
                                    <div>
                                        <a href="{{ route('directory.show', $member) }}" class="dept-staff-name">{{ $member->name }}</a>
                                        <span class="dept-staff-sub">{{ $member->job_title }} &bull; {{ $member->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="dept-pill-wrap">
                                    @foreach ($member->role_slugs as $rKey)
                                        <x-badge :variant="$rKey === 'admin' ? 'danger' : ($rKey === 'manager' ? 'warning' : 'neutral')">
                                            {{ $availableRoles[$rKey] ?? ucfirst($rKey) }}
                                        </x-badge>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <div class="dept-pill-wrap">
                                    @foreach ($member->departments as $d)
                                        <a href="{{ route('departments.show', $d->id) }}">
                                            <x-badge :variant="$d->id === $department->id ? 'brand' : 'neutral'">{{ $d->name }}</x-badge>
                                        </a>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <div class="dept-row-actions">
                                    <a href="{{ route('directory.show', $member) }}" class="btn btn-secondary dept-row-btn">Profile</a>
                                    @if (auth()->user()?->hasAnyRole(['admin', 'manager']))
                                        <form method="POST" action="{{ route('departments.members.remove', [$department->id, $member->id]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger dept-row-btn">Remove</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-muted text-center" style="padding: 28px;">
                                No staff assigned to this department yet. Click "+ Add / Manage Staff" to assign members.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- Modal: Add / Manage Staff in this Department --}}
    <div id="showMembersModal" class="dept-show-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="showMembersTitle">
        <div class="dept-show-modal">
            <div class="dept-show-modal-header">
                <h2 id="showMembersTitle" class="dept-show-modal-title">Assign Staff to {{ $department->name }}</h2>
                <button type="button" class="dept-show-modal-close" data-close-show-modal="showMembersModal" aria-label="Close modal">&times;</button>
            </div>
            <p class="text-muted">Check or uncheck staff members. Staff can belong to multiple departments.</p>

            <div class="form-group" style="margin: 10px 0;">
                <label for="showMemberSearch" class="sr-only">Filter staff</label>
                <input type="search" id="showMemberSearch" class="form-control" placeholder="Filter staff by name or title...">
            </div>

            <form method="POST" action="{{ route('departments.members.sync', $department->id) }}" class="form-stack">
                @csrf
                <div class="dept-show-picker" id="showMemberPicker">
                    @foreach ($allEmployees as $emp)
                        <label class="dept-show-option" data-show-member-search="{{ strtolower($emp->name . ' ' . $emp->job_title) }}">
                            <input type="checkbox" name="member_ids[]" value="{{ $emp->id }}" {{ in_array($emp->id, $department->member_ids, true) ? 'checked' : '' }}>
                            <span class="dept-show-option-text">
                                <strong>{{ $emp->name }}</strong>
                                <span>{{ $emp->job_title }} &bull; In: {{ $emp->departments->pluck('name')->implode(', ') }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <div class="dept-show-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-show-modal="showMembersModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Membership</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Edit Department Details --}}
    <div id="showEditDeptModal" class="dept-show-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="showEditDeptTitle">
        <div class="dept-show-modal">
            <div class="dept-show-modal-header">
                <h2 id="showEditDeptTitle" class="dept-show-modal-title">Edit Department</h2>
                <button type="button" class="dept-show-modal-close" data-close-show-modal="showEditDeptModal" aria-label="Close modal">&times;</button>
            </div>
            <form method="POST" action="{{ route('departments.update', $department->id) }}" class="form-stack">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label for="show_dept_name" class="form-label">Department Name *</label>
                    <input id="show_dept_name" name="name" type="text" class="form-control" value="{{ $department->name }}" required>
                </div>
                <div class="form-group">
                    <label for="show_dept_code" class="form-label">Short Code *</label>
                    <input id="show_dept_code" name="code" type="text" maxlength="10" class="form-control" value="{{ $department->code }}" required>
                </div>
                <div class="form-group">
                    <label for="show_dept_desc" class="form-label">Description</label>
                    <textarea id="show_dept_desc" name="description" rows="3" class="form-control">{{ $department->description }}</textarea>
                </div>
                <div class="dept-show-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-show-modal="showEditDeptModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/departments/show.js') }}" defer></script>
@endpush


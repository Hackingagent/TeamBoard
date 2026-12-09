@extends('layouts.app')

@section('title', 'Activity Logs')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/activity/index.css') }}">
@endpush

@section('content')
    <x-page-header
        title="System Activity Logs"
        subtitle="Audit trail tracking every sign-in, staff update, department change, document upload, and announcement." />

    <form method="GET" action="{{ route('activity.index') }}" class="card act-filters" role="search">
        <div class="act-filter-field act-filter-search">
            <label for="act_q" class="form-label">Search</label>
            <input id="act_q" name="q" type="search" class="form-control" value="{{ request('q') }}" placeholder="Description, user, username, IP...">
        </div>

        <div class="act-filter-field">
            <label for="act_action" class="form-label">Module</label>
            <select id="act_action" name="action" class="form-control">
                <option value="">All modules</option>
                @foreach ($actionGroups as $prefix => $label)
                    <option value="{{ $prefix }}" {{ request('action') === $prefix ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="act-filter-field">
            <label for="act_user" class="form-label">Staff Member</label>
            <select id="act_user" name="user_id" class="form-control">
                <option value="">All staff</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" {{ (string) request('user_id') === (string) $u->id ? 'selected' : '' }}>
                        {{ $u->name }} ({{ $u->username }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="act-filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            @if (request()->hasAny(['q', 'action', 'user_id']))
                <a href="{{ route('activity.index') }}" class="btn btn-secondary">Clear</a>
            @endif
        </div>
    </form>

    <x-card title="Recent Activity ({{ $logs->total() }})" :padding="false">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $prefix = explode('.', $log->action)[0] ?? 'system';
                            $variant = match ($prefix) {
                                'auth' => 'brand',
                                'document' => 'success',
                                'announcement' => 'warning',
                                'staff', 'department' => 'danger',
                                default => 'neutral',
                            };
                        @endphp
                        <tr>
                            <td class="act-time">{{ optional($log->created_at)->format('M d, Y H:i:s') }}</td>
                            <td>
                                @if ($log->user)
                                    <a href="{{ route('directory.show', $log->user) }}" class="act-user">{{ $log->user->name }}</a>
                                    <span class="act-username">{{ $log->user->username }}</span>
                                @else
                                    <span class="text-muted">System / Guest</span>
                                @endif
                            </td>
                            <td>
                                <x-badge :variant="$variant">{{ $log->action }}</x-badge>
                            </td>
                            <td>{{ $log->description }}</td>
                            <td class="act-ip">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-muted text-center" style="padding: 28px;">
                                No activity logs recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($logs->hasPages())
        <div class="act-pagination">
            @if ($logs->onFirstPage())
                <span class="btn btn-secondary act-disabled">&laquo; Previous</span>
            @else
                <a href="{{ $logs->previousPageUrl() }}" class="btn btn-secondary">&laquo; Previous</a>
            @endif
            <span class="text-muted">Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</span>
            @if ($logs->hasMorePages())
                <a href="{{ $logs->nextPageUrl() }}" class="btn btn-secondary">Next &raquo;</a>
            @else
                <span class="btn btn-secondary act-disabled">Next &raquo;</span>
            @endif
        </div>
    @endif
@endsection


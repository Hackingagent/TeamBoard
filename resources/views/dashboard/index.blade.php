@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard/index.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/dashboard/index.js') }}" defer></script>
@endpush

@section('content')
    @php
        $dashboardStats = $stats ?? [
            'employees' => 248,
            'announcements' => 12,
            'documents' => 64,
            'departments' => 8,
        ];
        $pinnedItems = $pinnedAnnouncements ?? [
            ['id' => 101, 'title' => 'Holiday office hours for December', 'category' => 'HR', 'author' => 'People & Culture', 'created_at' => 'Dec 8, 2026'],
            ['id' => 102, 'title' => 'Quarterly systems maintenance window', 'category' => 'IT', 'author' => 'Technology Services', 'created_at' => 'Dec 7, 2026'],
            ['id' => 103, 'title' => 'Annual compliance training deadline', 'category' => 'General', 'author' => 'Compliance Team', 'created_at' => 'Dec 5, 2026'],
        ];
        $documentItems = $recentDocuments ?? [
            ['id' => 201, 'title' => 'Remote Work Policy.pdf', 'file_type' => 'PDF', 'file_size' => '1.8 MB'],
            ['id' => 202, 'title' => 'Expense Report Template.xlsx', 'file_type' => 'XLSX', 'file_size' => '420 KB'],
            ['id' => 203, 'title' => 'Employee Handbook.docx', 'file_type' => 'DOCX', 'file_size' => '2.4 MB'],
        ];
    @endphp

    <x-page-header title="Welcome to TeamBoard" subtitle="Internal announcement board, employee directory, and shared document hub.">
        <x-slot:actions>
            <span class="dash-greeting" data-dash-greeting aria-live="polite"></span>
            @if (auth()->user()?->hasAnyRole(['admin', 'manager', 'hr', 'it_support']))
                <a href="{{ route('documents.create') }}" class="btn btn-secondary">Upload Document</a>
                <a href="{{ route('announcements.create') }}" class="btn btn-primary">New Announcement</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="dash-stats grid grid-4" aria-label="Workspace statistics">
        <x-card>
            <p class="stat-label">Total Staff</p>
            <p class="stat-value">{{ $dashboardStats['employees'] ?? 248 }}</p>
        </x-card>
        <x-card>
            <p class="stat-label">Active Announcements</p>
            <p class="stat-value">{{ $dashboardStats['announcements'] ?? 12 }}</p>
        </x-card>
        <x-card>
            <p class="stat-label">Shared Documents</p>
            <p class="stat-value">{{ $dashboardStats['documents'] ?? 64 }}</p>
        </x-card>
        <x-card>
            <p class="stat-label">Departments</p>
            <p class="stat-value">{{ $dashboardStats['departments'] ?? 8 }}</p>
        </x-card>
    </div>

    <div class="dash-content grid grid-3">
        <x-card title="Pinned &amp; Latest Announcements" class="span-2">
            <div class="dash-announcements">
                @foreach ($pinnedItems as $announcement)
                    @php
                        $announcementId = data_get($announcement, 'id', 101);
                        $announcementCategory = data_get($announcement, 'category', 'General');
                        $variant = strtolower($announcementCategory) === 'it' ? 'brand' : (strtolower($announcementCategory) === 'hr' ? 'success' : 'neutral');
                    @endphp
                    <article class="dash-announcement">
                        <div class="dash-announcement-main">
                            <div class="dash-announcement-meta">
                                <x-badge :variant="$variant">{{ $announcementCategory }}</x-badge>
                                <time>{{ data_get($announcement, 'created_at', 'Dec 8, 2026') }}</time>
                            </div>
                            <h3>{{ data_get($announcement, 'title', 'Team announcement') }}</h3>
                            <p class="text-muted">By {{ data_get($announcement, 'author', 'TeamBoard') }}</p>
                        </div>
                        <a class="dash-announcement-link" href="{{ route('announcements.show', $announcementId) }}" aria-label="View {{ data_get($announcement, 'title', 'announcement') }}">View</a>
                    </article>
                @endforeach
            </div>
            <a class="dash-view-all" href="{{ route('announcements.index') }}">View all announcements &rarr;</a>
        </x-card>

        <x-card title="Recent Documents">
            <div class="dash-documents">
                @foreach ($documentItems as $document)
                    @php
                        $documentId = data_get($document, 'id', 201);
                    @endphp
                    <article class="dash-document">
                        <div class="dash-file-icon" aria-hidden="true">{{ strtoupper(substr(data_get($document, 'file_type', 'PDF'), 0, 3)) }}</div>
                        <div class="dash-document-main">
                            <h3>{{ data_get($document, 'title', 'TeamBoard Document') }}</h3>
                            <p class="text-muted">{{ data_get($document, 'file_type', 'PDF') }} &middot; {{ data_get($document, 'file_size', '1 MB') }}</p>
                        </div>
                        <a class="dash-download" href="{{ route('documents.show', $documentId) }}" aria-label="View {{ data_get($document, 'title', 'document') }}">&rarr;</a>
                    </article>
                @endforeach
            </div>
        </x-card>
    </div>

    <x-card title="Quick Actions">
        <nav class="dash-actions" aria-label="Quick actions">
            @if (auth()->user()?->hasAnyRole(['admin', 'manager', 'hr', 'it_support']))
                <a href="{{ route('announcements.create') }}" class="dash-action"><span aria-hidden="true">+</span><strong>Post Notice</strong></a>
                <a href="{{ route('documents.create') }}" class="dash-action"><span aria-hidden="true">&#8593;</span><strong>Upload Document</strong></a>
            @else
                <a href="{{ route('announcements.index') }}" class="dash-action"><span aria-hidden="true">&#128226;</span><strong>View Notices</strong></a>
                <a href="{{ route('documents.index') }}" class="dash-action"><span aria-hidden="true">&#128196;</span><strong>Shared Documents</strong></a>
            @endif
            @if (auth()->user()?->hasAnyRole(['admin', 'manager', 'hr']))
                <a href="{{ route('directory.index') }}" class="dash-action"><span aria-hidden="true">&#128101;</span><strong>Browse Directory</strong></a>
            @endif
        </nav>
    </x-card>
@endsection

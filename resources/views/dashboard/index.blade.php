@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <x-page-header
        title="Welcome to TeamBoard"
        subtitle="Internal announcement board, employee directory, and shared document hub.">
        <x-slot:actions>
            <a href="{{ route('documents.create') }}" class="btn btn-secondary">Upload Document</a>
            <a href="{{ route('announcements.create') }}" class="btn btn-primary">New Announcement</a>
        </x-slot:actions>
    </x-page-header>

    {{-- TODO (Frontend Member 1): Replace placeholder stat cards & widgets with real dashboard UI --}}
    <div class="grid grid-4">
        <x-card>
            <p class="stat-label">Total Staff</p>
            <p class="stat-value">{{ $stats['employees'] ?? 0 }}</p>
        </x-card>
        <x-card>
            <p class="stat-label">Active Announcements</p>
            <p class="stat-value">{{ $stats['announcements'] ?? 0 }}</p>
        </x-card>
        <x-card>
            <p class="stat-label">Shared Documents</p>
            <p class="stat-value">{{ $stats['documents'] ?? 0 }}</p>
        </x-card>
        <x-card>
            <p class="stat-label">Departments</p>
            <p class="stat-value">{{ $stats['departments'] ?? 0 }}</p>
        </x-card>
    </div>

    <div class="grid grid-3">
        <x-card title="Pinned Announcements" class="span-2">
            <p class="text-muted">
                Assigned to <x-badge variant="brand">Frontend Member 1</x-badge> — Build the recent/pinned announcements preview widget here.
            </p>
        </x-card>

        <x-card title="Recent Documents">
            <p class="text-muted">
                Assigned to <x-badge variant="brand">Frontend Member 1</x-badge> — Build the recently uploaded documents quick-access list here.
            </p>
        </x-card>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Announcements')

@section('content')
    <x-page-header
        title="Announcements"
        subtitle="Company-wide notices, department updates, and pinned alerts.">
        <x-slot:actions>
            <a href="{{ route('announcements.create') }}" class="btn btn-primary">Post Announcement</a>
        </x-slot:actions>
    </x-page-header>

    {{-- TODO (Frontend Member 3): Build category/priority filters, search, pinned banner, announcement feed cards, and pagination --}}
    <x-card title="Notice Board Feed">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 3</x-badge> — Implement announcements feed and filters here.
        </p>
    </x-card>
@endsection

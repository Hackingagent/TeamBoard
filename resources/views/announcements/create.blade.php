@extends('layouts.app')

@section('title', 'Post Announcement')

@section('content')
    <x-page-header
        title="Post Announcement"
        subtitle="Share a new notice with the organization or a specific department.">
        <x-slot:actions>
            <a href="{{ route('announcements.index') }}" class="btn btn-secondary">Cancel</a>
        </x-slot:actions>
    </x-page-header>

    {{-- TODO (Frontend Member 3): Build announcement create form with category, priority/pin toggle, expiry date, and JS validation --}}
    <x-card title="Announcement Form">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 3</x-badge> — Implement announcement creation form here.
        </p>
    </x-card>
@endsection

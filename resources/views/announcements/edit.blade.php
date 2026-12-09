@extends('layouts.app')

@section('title', 'Edit Announcement')

@section('content')
    <x-page-header
        title="Edit Announcement"
        subtitle="Update an existing notice.">
        <x-slot:actions>
            <a href="{{ route('announcements.index') }}" class="btn btn-secondary">Cancel</a>
        </x-slot:actions>
    </x-page-header>

    {{-- TODO (Frontend Member 3): Build announcement edit form pre-filled with existing announcement data --}}
    <x-card title="Edit Announcement Form">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 3</x-badge> — Implement announcement edit form here.
        </p>
    </x-card>
@endsection

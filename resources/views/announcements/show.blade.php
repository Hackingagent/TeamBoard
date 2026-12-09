@extends('layouts.app')

@section('title', 'Announcement Details')

@section('content')
    <x-page-header
        title="Announcement Details"
        subtitle="Full notice content and metadata.">
        <x-slot:actions>
            <a href="{{ route('announcements.index') }}" class="btn btn-secondary">Back to Announcements</a>
        </x-slot:actions>
    </x-page-header>

    {{-- TODO (Frontend Member 3): Build full announcement detail page, edit/delete actions, delete modal, and CSRF-protected pin/acknowledge button --}}
    <x-card title="Notice Content">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 3</x-badge> — Implement full announcement view here.
        </p>
    </x-card>
@endsection

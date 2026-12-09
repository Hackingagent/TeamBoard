@extends('layouts.app')

@section('title', 'Staff Profile')

@section('content')
    <x-page-header
        title="Staff Profile"
        subtitle="Employee details, department, and recent activity.">
        <x-slot:actions>
            <a href="{{ route('directory.index') }}" class="btn btn-secondary">Back to Directory</a>
        </x-slot:actions>
    </x-page-header>

    {{-- TODO (Frontend Member 2): Build detailed staff profile view (contact info, copy-to-clipboard, bio, recent announcements) --}}
    <x-card title="Employee Information">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 2</x-badge> — Implement staff profile detail page here.
        </p>
    </x-card>
@endsection

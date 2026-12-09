@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
    <x-page-header
        title="My Profile"
        subtitle="Update your staff directory information and password." />

    {{-- TODO (Frontend Member 1): Build profile edit form (phone, bio, office) and password update form --}}
    <x-card title="Profile Details">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 1</x-badge> — Implement profile info &amp; password settings UI here.
        </p>
    </x-card>
@endsection

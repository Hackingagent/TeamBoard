@extends('layouts.app')

@section('title', 'Admin Panel')

@section('content')
    <x-page-header
        title="Admin Panel"
        subtitle="Manage departments, staff roles, and intranet settings." />

    {{-- TODO (Frontend Member 4): Build departments management table/form, user role management table, and system status cards --}}
    <x-card title="Administration">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 4</x-badge> — Implement admin management UI here.
        </p>
    </x-card>
@endsection

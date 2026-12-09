@extends('layouts.app')

@section('title', 'Employee Directory')

@section('content')
    <x-page-header
        title="Employee Directory"
        subtitle="Browse staff members, departments, and contact information." />

    {{-- TODO (Frontend Member 2): Build search bar, department filter, grid/list view toggle, staff cards, and pagination --}}
    <x-card title="Staff Listing">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 2</x-badge> — Implement searchable employee directory cards/table here.
        </p>
    </x-card>
@endsection

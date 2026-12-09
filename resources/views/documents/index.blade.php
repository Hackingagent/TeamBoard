@extends('layouts.app')

@section('title', 'Shared Documents')

@section('content')
    <x-page-header
        title="Shared Documents"
        subtitle="Policies, templates, handbooks, and team files.">
        <x-slot:actions>
            <a href="{{ route('documents.create') }}" class="btn btn-primary">Upload Document</a>
        </x-slot:actions>
    </x-page-header>

    {{-- TODO (Frontend Member 4): Build category tabs, search, file type icons, size/date metadata, download & delete actions --}}
    <x-card title="Document Library">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 4</x-badge> — Implement shared documents library UI here.
        </p>
    </x-card>
@endsection

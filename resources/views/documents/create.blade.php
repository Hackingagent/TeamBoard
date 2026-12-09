@extends('layouts.app')

@section('title', 'Upload Document')

@section('content')
    <x-page-header
        title="Upload Document"
        subtitle="Share a file with employees across the intranet.">
        <x-slot:actions>
            <a href="{{ route('documents.index') }}" class="btn btn-secondary">Cancel</a>
        </x-slot:actions>
    </x-page-header>

    {{-- TODO (Frontend Member 4): Build drag-and-drop file upload UI with client-side type/size validation, category, and description --}}
    <x-card title="Upload Form">
        <p class="text-muted">
            Assigned to <x-badge variant="brand">Frontend Member 4</x-badge> — Implement drag-and-drop document upload form here.
        </p>
    </x-card>
@endsection

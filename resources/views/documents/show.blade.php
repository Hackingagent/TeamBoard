@extends('layouts.app')

@section('title', $document->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/documents/show.css') }}">
@endpush

@section('content')
    @php
        $files = collect($document->files ?? []);
        $status = strtolower($document->status ?? 'published');
        $audience = $document->audience_labels ?? ['Company-Wide'];
    @endphp

    <a href="{{ route('documents.index') }}" class="doc-show-back">&larr; Back to Document Library</a>

    <x-page-header
        :title="$document->title"
        :subtitle="'Uploaded by ' . ($document->uploader->name ?? 'Staff') . ' · ' . optional($document->created_at)->format('M d, Y')">
        @if (auth()->user() && $document->canBeManagedBy(auth()->user()))
            <x-slot:actions>
                <a href="{{ route('documents.edit', $document->id) }}" class="btn btn-secondary">Edit Document</a>
                <button type="button" id="openDocDeleteModal" class="btn btn-danger">Delete</button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="doc-show-grid">
        <div class="doc-show-main">
            <x-card title="Document Overview">
                <div class="doc-show-badges">
                    <x-badge :variant="$status === 'draft' ? 'warning' : 'success'">{{ ucfirst($status) }}</x-badge>
                    <x-badge variant="brand">{{ $document->category }}</x-badge>
                    <x-badge variant="neutral">{{ $files->count() }} {{ \Illuminate\Support\Str::plural('file', $files->count()) }} ({{ $document->total_size ?? '0 MB' }})</x-badge>
                </div>

                <p class="doc-show-desc">
                    {{ $document->description ?: 'No description provided for this document.' }}
                </p>
            </x-card>

            <x-card title="Attached Files ({{ $files->count() }})" :padding="false">
                <ul class="doc-show-file-list">
                    @forelse ($files as $file)
                        @php
                            $ext = strtolower($file->file_type ?? pathinfo($file->name ?? '', PATHINFO_EXTENSION));
                        @endphp
                        <li class="doc-show-file-row">
                            <div class="doc-show-file-info">
                                <span class="doc-show-ext doc-show-ext-{{ $ext }}">{{ strtoupper($ext ?: 'FILE') }}</span>
                                <div>
                                    <strong class="doc-show-file-name">{{ $file->name }}</strong>
                                    <span class="doc-show-file-size">{{ $file->formatted_size }}</span>
                                </div>
                            </div>
                            <div class="doc-show-file-actions">
                                <a href="{{ route('documents.download', [$document->id, $file->id]) }}" class="btn btn-primary doc-show-btn-sm">
                                    Download
                                </a>
                                @if (auth()->user() && $document->canBeManagedBy(auth()->user()))
                                    <form method="POST" action="{{ route('documents.files.destroy', [$document->id, $file->id]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-secondary doc-show-btn-sm">Remove</button>
                                    </form>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="doc-show-empty">No files attached.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>

        {{-- Shared With / Target Audience Sidebar Card --}}
        <aside class="doc-show-side">
            <x-card title="Shared With (Target Audience)">
                <p class="text-muted" style="margin-bottom: 12px;">
                    @if (($document->share_scope ?? 'all') === 'all')
                        This document is shared with everyone across TeamBoard.
                    @else
                        This document is restricted to the following departments, roles, or staff members:
                    @endif
                </p>
                <div class="doc-show-audience">
                    @foreach ($audience as $label)
                        @php
                            $variant = str_starts_with($label, 'Role:')
                                ? 'warning'
                                : (str_starts_with($label, 'Dept:') ? 'brand' : (str_starts_with($label, 'Staff:') ? 'neutral' : 'success'));
                        @endphp
                        <x-badge :variant="$variant">{{ $label }}</x-badge>
                    @endforeach
                </div>
            </x-card>

            {{-- View Receipts (Visible to Uploader Only) --}}
            @if (auth()->user() && $document->canBeManagedBy(auth()->user()))
                <x-card title="Viewed By ({{ $document->viewers->count() }})">
                    @if ($document->viewers->count())
                        <ul class="doc-receipt-list">
                            @foreach ($document->viewers as $viewer)
                                <li class="doc-receipt-row">
                                    <div>
                                        <strong>{{ $viewer->name }}</strong>
                                        <span class="doc-receipt-sub">{{ $viewer->username }} &bull; {{ $viewer->pivot->views_count }} {{ \Illuminate\Support\Str::plural('view', $viewer->pivot->views_count) }}</span>
                                    </div>
                                    <span class="doc-receipt-time">{{ \Carbon\Carbon::parse($viewer->pivot->last_viewed_at)->format('M d, H:i') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-muted" style="margin: 0; font-size: 13px;">No recipients have viewed this document yet.</p>
                    @endif

                    @if (isset($notViewedRecipients) && $notViewedRecipients->count())
                        <div class="doc-unviewed-block">
                            <p class="doc-unviewed-heading">Not Yet Viewed ({{ $notViewedRecipients->count() }})</p>
                            <div class="doc-show-audience">
                                @foreach ($notViewedRecipients as $pending)
                                    <x-badge variant="neutral">{{ $pending->name }}</x-badge>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </x-card>
            @endif
        </aside>
    </div>

    {{-- Delete Document Modal --}}
    <div id="docShowDeleteModal" class="doc-show-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="docShowDeleteTitle">
        <div class="doc-show-modal">
            <h2 id="docShowDeleteTitle" class="doc-show-modal-title">Delete Document</h2>
            <p class="text-muted">
                Permanently delete <strong>{{ $document->title }}</strong> and all {{ $files->count() }} attached files?
            </p>
            <form method="POST" action="{{ route('documents.destroy', $document->id) }}">
                @csrf
                @method('DELETE')
                <div class="doc-show-modal-actions">
                    <button type="button" id="cancelDocDeleteModal" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/documents/show.js') }}" defer></script>
@endpush


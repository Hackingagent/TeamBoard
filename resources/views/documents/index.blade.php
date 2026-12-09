@extends('layouts.app')

@section('title', 'Document Library')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/documents/index.css') }}">
@endpush

@section('content')
<div class="da-container">
    <div class="da-header">
        <h1 class="da-title">Shared Document Library</h1>
        <a href="{{ route('documents.create') }}" class="da-btn da-btn-primary">+ Upload Document</a>
    </div>

    @if(session('success'))
        <div class="da-card" style="border-left: 4px solid var(--da-success); padding: 0.85rem 1rem;">
            {{ session('success') }}
        </div>
    @endif

    {{-- Search Bar & Category Filter Pills --}}
    <div class="da-toolbar">
        <div class="da-search-box">
            <input type="text"
                   id="docSearchInput"
                   class="da-search-input"
                   placeholder="Search by document title or uploader..."
                   value="{{ request('search') }}">
        </div>

        <div class="da-pills" role="tablist" aria-label="Document Categories">
            <a href="#" class="da-pill active" data-category="all">All</a>
            @php
                $pillCategories = $categories ?? ['Policies', 'Forms', 'Handbooks', 'Reports', 'Templates'];
            @endphp
            @foreach($pillCategories as $cat)
                @php $catName = is_object($cat) ? $cat->name : $cat; @endphp
                <a href="#" class="da-pill" data-category="{{ strtolower($catName) }}">{{ $catName }}</a>
            @endforeach
        </div>
    </div>

    {{-- Responsive Documents Table --}}
    <div class="da-card">
        <div class="da-table-wrap">
            <table class="da-table" id="documentsTable">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Size</th>
                        <th>Uploader</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $doc)
                        @php
                            $ext = strtolower($doc->file_type ?? pathinfo($doc->file_path ?? '', PATHINFO_EXTENSION));
                            $badgeClass = in_array($ext, ['pdf', 'docx', 'xlsx', 'pptx', 'png', 'jpg'])
                                ? 'da-badge-' . $ext
                                : 'da-badge-default';
                        @endphp
                        <tr data-title="{{ $doc->title }}"
                            data-uploader="{{ $doc->uploader->name ?? 'System' }}"
                            data-category="{{ strtolower($doc->category->name ?? $doc->category ?? '') }}">
                            <td>
                                <span class="da-badge {{ $badgeClass }}">{{ strtoupper($ext ?: 'FILE') }}</span>
                            </td>
                            <td>
                                <strong>{{ $doc->title }}</strong>
                                @if(!empty($doc->description))
                                    <div style="font-size: 0.8rem; color: var(--da-text-muted);">
                                        {{ \Illuminate\Support\Str::limit($doc->description, 60) }}
                                    </div>
                                @endif
                            </td>
                            <td>{{ $doc->category->name ?? $doc->category ?? 'General' }}</td>
                            <td>{{ $doc->formatted_size ?? number_format(($doc->file_size ?? 0) / 1048576, 2) . ' MB' }}</td>
                            <td>{{ $doc->uploader->name ?? 'Unknown' }}</td>
                            <td>{{ optional($doc->created_at)->format('M d, Y') }}</td>
                            <td>
                                <div style="display: flex; gap: 0.4rem;">
                                    <a href="{{ route('documents.download', $doc->id) }}"
                                       class="da-btn da-btn-outline da-btn-sm">Download</a>

                                    <button type="button"
                                            class="da-btn da-btn-danger da-btn-sm"
                                            data-delete-url="{{ route('documents.destroy', $doc->id) }}"
                                            data-doc-title="{{ $doc->title }}">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2rem; color: var(--da-text-muted);">
                                No shared documents found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if(method_exists($documents, 'links'))
        <div>{{ $documents->withQueryString()->links() }}</div>
    @endif
</div>

{{-- Delete Confirmation Modal --}}
<div class="da-modal-backdrop" id="deleteConfirmModal" role="dialog" aria-modal="true">
    <div class="da-modal">
        <h2 class="da-modal-title">Delete Document</h2>
        <p style="color: var(--da-text-muted); font-size: 0.9rem;">
            Are you sure you want to permanently delete <strong id="deleteDocName"></strong>? This action cannot be undone.
        </p>
        <form id="deleteDocumentForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="da-modal-actions">
                <button type="button" id="cancelDeleteBtn" class="da-btn da-btn-outline">Cancel</button>
                <button type="submit" class="da-btn da-btn-danger">Confirm Delete</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/documents/index.js') }}" defer></script>
@endpush

@extends('layouts.app')

@section('title', 'Document Library')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/documents/index.css') }}">
@endpush

@section('content')
<div class="da-container">
    <div class="da-header">
        <div>
            <h1 class="da-title">Shared Document Library</h1>
            <p class="text-muted" style="margin: 4px 0 0;">Browse multi-file document bundles shared across departments, roles, and staff.</p>
        </div>
        <a href="{{ route('documents.create') }}" class="da-btn da-btn-primary">+ Upload Document</a>
    </div>

    {{-- Search Bar & Category Filter Pills --}}
    <div class="da-toolbar">
        <div class="da-search-box">
            <label for="docSearchInput" class="sr-only">Search documents</label>
            <input type="text"
                   id="docSearchInput"
                   class="da-search-input"
                   placeholder="Search by title, file name, uploader, or audience..."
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
                        <th>Document &amp; Attachments</th>
                        <th>Category</th>
                        <th>Shared With</th>
                        <th>Uploader &amp; Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $doc)
                        @php
                            $files = collect($doc->files ?? []);
                            $audience = $doc->audience_labels ?? ['Company-Wide'];
                            $searchMeta = strtolower(
                                $doc->title . ' ' .
                                ($doc->uploader->name ?? '') . ' ' .
                                $files->pluck('name')->implode(' ') . ' ' .
                                implode(' ', $audience)
                            );
                        @endphp
                        <tr data-title="{{ $doc->title }}"
                            data-uploader="{{ $doc->uploader->name ?? 'System' }}"
                            data-search="{{ $searchMeta }}"
                            data-category="{{ strtolower($doc->category->name ?? $doc->category ?? '') }}">
                            <td>
                                <div class="da-doc-title-row">
                                    <strong>{{ $doc->title }}</strong>
                                    <span class="da-file-count">{{ $files->count() }} {{ \Illuminate\Support\Str::plural('file', $files->count()) }} &bull; {{ $doc->total_size ?? '0 MB' }}</span>
                                </div>
                                @if(!empty($doc->description))
                                    <p class="da-doc-desc">{{ \Illuminate\Support\Str::limit($doc->description, 90) }}</p>
                                @endif

                                {{-- Individual Attached Files --}}
                                <ul class="da-file-list">
                                    @foreach($files as $file)
                                        @php
                                            $ext = strtolower($file->file_type ?? pathinfo($file->name ?? '', PATHINFO_EXTENSION));
                                            $badgeClass = in_array($ext, ['pdf', 'docx', 'xlsx', 'pptx', 'png', 'jpg'])
                                                ? 'da-badge-' . $ext
                                                : 'da-badge-default';
                                        @endphp
                                        <li class="da-file-item">
                                            <span class="da-badge {{ $badgeClass }}">{{ strtoupper($ext ?: 'FILE') }}</span>
                                            <a href="{{ route('documents.download', [$doc->id, $file->id]) }}"
                                               class="da-file-link"
                                               title="Download {{ $file->name }}">
                                                {{ $file->name }}
                                            </a>
                                            <span class="da-file-size">({{ $file->formatted_size }})</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>
                                <span class="da-cat-chip">{{ $doc->category->name ?? $doc->category ?? 'General' }}</span>
                            </td>
                            <td>
                                <div class="da-audience-wrap">
                                    @foreach($audience as $label)
                                        @php
                                            $audClass = str_starts_with($label, 'Role:')
                                                ? 'da-aud-role'
                                                : (str_starts_with($label, 'Staff:')
                                                    ? 'da-aud-staff'
                                                    : (str_starts_with($label, 'Dept:') ? 'da-aud-dept' : 'da-aud-all'));
                                        @endphp
                                        <span class="da-aud-pill {{ $audClass }}">{{ $label }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <div class="da-uploader-name">{{ $doc->uploader->name ?? 'Unknown' }}</div>
                                <div class="da-upload-date">{{ optional($doc->created_at)->format('M d, Y') }}</div>
                            </td>
                            <td>
                                <div class="da-action-group">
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
                            <td colspan="5" style="text-align: center; padding: 2rem; color: var(--da-text-muted);">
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
<div class="da-modal-backdrop" id="deleteConfirmModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalHeading">
    <div class="da-modal">
        <h2 id="deleteModalHeading" class="da-modal-title">Delete Document</h2>
        <p style="color: var(--da-text-muted); font-size: 0.9rem;">
            Are you sure you want to permanently delete <strong id="deleteDocName"></strong> and all of its attached files?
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

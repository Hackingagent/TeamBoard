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
            <p class="text-muted" style="margin: 4px 0 0;">Click a document's Files dropdown to download attachments, or open View to inspect sharing details.</p>
        </div>
        @if (auth()->user()?->hasAnyRole(['admin', 'manager', 'hr', 'it_support']))
            <a href="{{ route('documents.create') }}" class="da-btn da-btn-primary">+ Upload Document</a>
        @endif
    </div>

    {{-- Search, Ownership, Status & Category Filters --}}
    <div class="da-toolbar">
        <div class="da-toolbar-row">
            <div class="da-search-box">
                <label for="docSearchInput" class="sr-only">Search documents</label>
                <input type="text"
                       id="docSearchInput"
                       class="da-search-input"
                       placeholder="Search by document title, file name, or uploader..."
                       value="{{ request('search') }}">
            </div>

            <div class="da-filter-controls">
                <button type="button" id="docMineToggle" class="da-btn da-btn-outline da-btn-sm" aria-pressed="false">
                    Uploaded by Me
                </button>

                <label for="docStatusFilter" class="sr-only">Filter by status</label>
                <select id="docStatusFilter" class="da-status-select">
                    <option value="all">All Statuses</option>
                    <option value="published">Published</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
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

    {{-- Responsive Documents Table (No "Shared With" here — shown on View) --}}
    <div class="da-card da-table-card">
        <div class="da-table-wrap">
            <table class="da-table" id="documentsTable">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Category &amp; Status</th>
                        <th>Files</th>
                        <th>Uploader &amp; Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $doc)
                        @php
                            $files = collect($doc->files ?? []);
                            $isMine = (int) ($doc->uploader_id ?? 0) === (int) ($currentUserId ?? 1);
                            $isUnread = auth()->user() ? ! $doc->hasBeenViewedBy(auth()->user()) : false;
                            $status = strtolower($doc->status ?? 'published');
                            $searchMeta = strtolower(
                                $doc->title . ' ' .
                                ($doc->uploader->name ?? '') . ' ' .
                                $files->pluck('name')->implode(' ')
                            );
                        @endphp
                        <tr class="{{ $isUnread ? 'da-row-unread' : '' }}"
                            data-title="{{ $doc->title }}"
                            data-search="{{ $searchMeta }}"
                            data-category="{{ strtolower($doc->category->name ?? $doc->category ?? '') }}"
                            data-status="{{ $status }}"
                            data-mine="{{ $isMine ? '1' : '0' }}">
                            <td>
                                <div class="da-doc-title-row">
                                    @if ($isUnread)
                                        <span class="da-unread-dot" title="Not viewed yet" aria-hidden="true"></span>
                                    @endif
                                    <a href="{{ route('documents.show', $doc->id) }}" class="da-doc-title-link">
                                        {{ $doc->title }}
                                    </a>
                                    @if ($isUnread)
                                        <span class="da-unread-pill">New</span>
                                    @endif
                                </div>
                                @if(!empty($doc->description))
                                    <p class="da-doc-desc">{{ \Illuminate\Support\Str::limit($doc->description, 80) }}</p>
                                @endif
                            </td>
                            <td>
                                <div class="da-meta-badges">
                                    <span class="da-cat-chip">{{ $doc->category->name ?? $doc->category ?? 'General' }}</span>
                                    <span class="da-status-badge da-status-{{ $status }}">{{ ucfirst($status) }}</span>
                                </div>
                            </td>
                            <td>
                                {{-- Clickable Files Dropdown --}}
                                <div class="da-files-dropdown">
                                    <button type="button"
                                            class="da-btn da-btn-outline da-btn-sm da-files-trigger"
                                            data-files-toggle="doc-files-{{ $doc->id }}"
                                            aria-expanded="false"
                                            aria-haspopup="true">
                                        Files ({{ $files->count() }}) &#9662;
                                    </button>

                                    <div id="doc-files-{{ $doc->id }}" class="da-files-menu" data-files-menu>
                                        <div class="da-files-menu-header">
                                            {{ $files->count() }} {{ \Illuminate\Support\Str::plural('attachment', $files->count()) }} &bull; {{ $doc->total_size ?? '0 MB' }}
                                        </div>
                                        <ul class="da-files-menu-list">
                                            @foreach($files as $file)
                                                @php
                                                    $ext = strtolower($file->file_type ?? pathinfo($file->name ?? '', PATHINFO_EXTENSION));
                                                    $badgeClass = in_array($ext, ['pdf', 'docx', 'xlsx', 'pptx', 'png', 'jpg'])
                                                        ? 'da-badge-' . $ext
                                                        : 'da-badge-default';
                                                @endphp
                                                <li>
                                                    <a href="{{ route('documents.download', [$doc->id, $file->id]) }}" class="da-files-menu-item">
                                                        <span class="da-badge {{ $badgeClass }}">{{ strtoupper($ext ?: 'FILE') }}</span>
                                                        <span class="da-files-menu-name">{{ $file->name }}</span>
                                                        <span class="da-files-menu-size">{{ $file->formatted_size }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="da-uploader-name">
                                    {{ $doc->uploader->name ?? 'Unknown' }}
                                    @if($isMine)
                                        <span class="da-you-tag">You</span>
                                    @endif
                                </div>
                                <div class="da-upload-date">{{ optional($doc->created_at)->format('M d, Y') }}</div>
                            </td>
                            <td>
                                <div class="da-action-group">
                                    <a href="{{ route('documents.show', $doc->id) }}" class="da-btn da-btn-primary da-btn-sm">View</a>
                                    @if (auth()->user() && $doc->canBeManagedBy(auth()->user()))
                                        <a href="{{ route('documents.edit', $doc->id) }}" class="da-btn da-btn-outline da-btn-sm">Edit</a>
                                        <button type="button"
                                                class="da-btn da-btn-danger da-btn-sm"
                                                data-delete-url="{{ route('documents.destroy', $doc->id) }}"
                                                data-doc-title="{{ $doc->title }}">
                                            Delete
                                        </button>
                                    @endif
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

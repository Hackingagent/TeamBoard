@extends('layouts.app')

@section('title', 'Upload Document')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/documents/create.css') }}">
@endpush

@section('content')
<div class="da-container" style="max-width: 820px;">
    <div class="da-header">
        <div>
            <h1 class="da-title">Upload Shared Document</h1>
            <p class="text-muted" style="margin: 4px 0 0;">Attach one or multiple files, set Draft or Published status, and choose who can view it.</p>
        </div>
        <a href="{{ route('documents.index') }}" class="da-btn da-btn-outline">&larr; Back to Library</a>
    </div>

    <div class="da-card">
        <div class="da-card-body">
            <form id="documentUploadForm"
                  action="{{ route('documents.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  novalidate>
                @csrf

                <div class="da-form-group">
                    <label for="title" class="da-label">Document Title *</label>
                    <input type="text"
                           id="title"
                           name="title"
                           class="da-input"
                           value="{{ old('title') }}"
                           placeholder="e.g. Q4 Departmental Policy Pack"
                           required>
                    <div class="da-error-text" id="titleError">@error('title') {{ $message }} @enderror</div>
                </div>

                <div class="da-two-col">
                    <div class="da-form-group">
                        <label for="category" class="da-label">Category *</label>
                        <select id="category" name="category" class="da-select" required>
                            <option value="">-- Select Category --</option>
                            @foreach($categories as $cat)
                                @php $label = is_object($cat) ? $cat->name : $cat; @endphp
                                <option value="{{ $label }}" {{ old('category') == $label ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <div class="da-error-text" id="categoryError">@error('category') {{ $message }} @enderror</div>
                    </div>

                    <div class="da-form-group">
                        <label for="status" class="da-label">Status *</label>
                        <select id="status" name="status" class="da-select" required>
                            <option value="published" {{ old('status', 'published') === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                        @error('status')
                            <div class="da-error-text">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="da-form-group">
                    <label for="description" class="da-label">Description</label>
                    <textarea id="description"
                              name="description"
                              rows="3"
                              class="da-textarea"
                              placeholder="Brief summary of the document bundle and its contents...">{{ old('description') }}</textarea>
                    @error('description')
                        <div class="da-error-text">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Checkbox-Revealed Target Audience Selector --}}
                <x-audience-selector
                    :departments="$departments"
                    :roles="$roles"
                    :staff="$staff"
                    legend="Share Document With (Target Audience) *" />

                {{-- Multi-File Drag & Drop Dropzone --}}
                <div class="da-form-group" style="margin-top: 1.15rem;">
                    <label class="da-label">Attachments (Multiple files supported) *</label>
                    <div id="fileDropzone" class="da-dropzone" tabindex="0">
                        <p style="margin: 0; font-weight: 600;">Drag &amp; drop one or more files here, or click to browse</p>
                        <p style="margin: 0.35rem 0 0; font-size: 0.8rem; color: var(--da-text-muted);">
                            You can attach multiple files &bull; Allowed: .pdf, .docx, .xlsx, .pptx, .png, .jpg &bull; Max 10 MB per file
                        </p>
                    </div>

                    <input type="file"
                           id="documentFileInput"
                           name="documents[]"
                           accept=".pdf,.docx,.xlsx,.pptx,.png,.jpg,.jpeg"
                           multiple
                           style="display: none;">

                    <ul id="selectedFilesList" class="da-selected-files" aria-live="polite"></ul>

                    <div id="fileError" class="da-error-text">
                        @error('documents') {{ $message }} @enderror
                        @error('documents.*') {{ $message }} @enderror
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                    <a href="{{ route('documents.index') }}" class="da-btn da-btn-outline">Cancel</a>
                    <button type="submit" class="da-btn da-btn-primary">Save Document</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/documents/create.js') }}" defer></script>
@endpush

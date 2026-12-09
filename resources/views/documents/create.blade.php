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
            <p class="text-muted" style="margin: 4px 0 0;">Attach one or multiple files and choose which departments, roles, or staff can access them.</p>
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

                <div class="da-two-col">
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

                    <div class="da-form-group">
                        <label for="category" class="da-label">Category *</label>
                        <select id="category" name="category" class="da-select" required>
                            <option value="">-- Select Category --</option>
                            @php
                                $formCategories = $categories ?? ['Policies', 'Forms', 'Handbooks', 'Reports', 'Templates'];
                            @endphp
                            @foreach($formCategories as $cat)
                                @php $label = is_object($cat) ? $cat->name : $cat; @endphp
                                <option value="{{ $label }}" {{ old('category') == $label ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <div class="da-error-text" id="categoryError">@error('category') {{ $message }} @enderror</div>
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

                {{-- Target Audience / Sharing Controls --}}
                <fieldset class="da-share-box">
                    <legend class="da-label">Share With (Target Audience) *</legend>

                    <div class="da-scope-options">
                        <label class="da-scope-card">
                            <input type="radio" name="share_scope" value="all" {{ old('share_scope', 'all') === 'all' ? 'checked' : '' }}>
                            <span>
                                <strong>Everyone (Company-Wide)</strong>
                                <small>Visible to all authenticated employees</small>
                            </span>
                        </label>
                        <label class="da-scope-card">
                            <input type="radio" name="share_scope" value="targeted" {{ old('share_scope') === 'targeted' ? 'checked' : '' }}>
                            <span>
                                <strong>Specific Departments, Roles, or Staff</strong>
                                <small>Restrict visibility to selected groups or people</small>
                            </span>
                        </label>
                    </div>

                    <div id="targetedSharePanel" class="da-targeted-panel" {{ old('share_scope') === 'targeted' ? '' : 'hidden' }}>
                        {{-- Departments --}}
                        <div class="da-target-section">
                            <p class="da-target-heading">Share with Departments</p>
                            <div class="da-check-grid">
                                @foreach($departments as $dept)
                                    <label class="da-check-pill">
                                        <input type="checkbox" name="department_ids[]" value="{{ $dept->id }}"
                                               {{ in_array($dept->id, old('department_ids', [])) ? 'checked' : '' }}>
                                        <span>{{ $dept->name }} ({{ $dept->code }})</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Roles --}}
                        <div class="da-target-section">
                            <p class="da-target-heading">Share with Roles</p>
                            <div class="da-check-grid">
                                @foreach($roles as $roleKey => $roleLabel)
                                    <label class="da-check-pill">
                                        <input type="checkbox" name="roles[]" value="{{ $roleKey }}"
                                               {{ in_array($roleKey, old('roles', [])) ? 'checked' : '' }}>
                                        <span>{{ $roleLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Specific Staff --}}
                        <div class="da-target-section">
                            <div class="da-staff-header">
                                <p class="da-target-heading">Share with Specific Staff</p>
                                <input type="search" id="shareStaffSearch" class="da-input da-staff-search" placeholder="Filter staff...">
                            </div>
                            <div class="da-staff-picker" id="shareStaffList">
                                @foreach($staff as $person)
                                    <label class="da-check-pill" data-share-staff="{{ strtolower($person->name . ' ' . $person->job_title) }}">
                                        <input type="checkbox" name="staff_ids[]" value="{{ $person->id }}"
                                               {{ in_array($person->id, old('staff_ids', [])) ? 'checked' : '' }}>
                                        <span>{{ $person->name }} <small>({{ $person->job_title }})</small></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="da-error-text" id="shareError">@error('share_scope') {{ $message }} @enderror</div>
                </fieldset>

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

                    {{-- Selected Files List --}}
                    <ul id="selectedFilesList" class="da-selected-files" aria-live="polite"></ul>

                    <div id="fileError" class="da-error-text">
                        @error('documents') {{ $message }} @enderror
                        @error('documents.*') {{ $message }} @enderror
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                    <a href="{{ route('documents.index') }}" class="da-btn da-btn-outline">Cancel</a>
                    <button type="submit" class="da-btn da-btn-primary">Upload &amp; Share Document</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/documents/create.js') }}" defer></script>
@endpush

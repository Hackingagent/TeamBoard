@extends('layouts.app')

@section('title', 'Upload Document')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/documents/create.css') }}">
@endpush

@section('content')
<div class="da-container" style="max-width: 760px;">
    <div class="da-header">
        <h1 class="da-title">Upload Shared Document</h1>
        <a href="{{ route('documents.index') }}" class="da-btn da-btn-outline">&larr; Back to Library</a>
    </div>

    <div class="da-card">
        <div class="da-card-body">
            <form id="documentUploadForm"
                  action="{{ route('documents.store') }}"
                  method="POST"
                  enctype="multipart/form-data">
                @csrf

                <div class="da-form-group">
                    <label for="title" class="da-label">Document Title *</label>
                    <input type="text"
                           id="title"
                           name="title"
                           class="da-input"
                           value="{{ old('title') }}"
                           required>
                    @error('title')
                        <div class="da-error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                    <div class="da-form-group">
                        <label for="category" class="da-label">Category *</label>
                        <select id="category" name="category" class="da-select" required>
                            <option value="">-- Select Category --</option>
                            @php
                                $formCategories = $categories ?? ['Policies', 'Forms', 'Handbooks', 'Reports', 'Templates'];
                            @endphp
                            @foreach($formCategories as $cat)
                                @php
                                    $val = is_object($cat) ? ($cat->id ?? $cat->name) : $cat;
                                    $label = is_object($cat) ? $cat->name : $cat;
                                @endphp
                                <option value="{{ $val }}" {{ old('category') == $val ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('category')
                            <div class="da-error-text">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="da-form-group">
                        <label for="department_id" class="da-label">Department *</label>
                        <select id="department_id" name="department_id" class="da-select" required>
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('department_id')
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
                              placeholder="Brief summary of the document's purpose...">{{ old('description') }}</textarea>
                    @error('description')
                        <div class="da-error-text">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Drag & Drop Dropzone --}}
                <div class="da-form-group">
                    <label class="da-label">Attachment *</label>
                    <div id="fileDropzone" class="da-dropzone" tabindex="0">
                        <p style="margin: 0; font-weight: 600;">Drag &amp; drop your file here, or click to browse</p>
                        <p style="margin: 0.35rem 0 0; font-size: 0.8rem; color: var(--da-text-muted);">
                            Allowed formats: .pdf, .docx, .xlsx, .pptx, .png, .jpg &bull; Max size: 10 MB
                        </p>
                        <div id="filePreview" class="da-dropzone-preview"></div>
                    </div>

                    <input type="file"
                           id="documentFileInput"
                           name="document"
                           accept=".pdf,.docx,.xlsx,.pptx,.png,.jpg"
                           style="display: none;"
                           required>

                    <div id="fileError" class="da-error-text">
                        @error('document') {{ $message }} @enderror
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                    <a href="{{ route('documents.index') }}" class="da-btn da-btn-outline">Cancel</a>
                    <button type="submit" class="da-btn da-btn-primary">Upload Document</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/documents/create.js') }}" defer></script>
@endpush

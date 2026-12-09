@extends('layouts.app')

@section('title', 'Edit — ' . $document->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/documents/edit.css') }}">
@endpush

@section('content')
    @php
        $existingFiles = collect($document->files ?? []);
    @endphp

    <div class="doc-edit-wrap">
        <x-page-header
            title="Edit Document"
            subtitle="Update title, status, sharing audience, remove individual files, or add more attachments.">
            <x-slot:actions>
                <a href="{{ route('documents.show', $document->id) }}" class="btn btn-secondary">Cancel</a>
            </x-slot:actions>
        </x-page-header>

        <x-card title="Document Details &amp; Files">
            <form id="editDocumentForm"
                  method="POST"
                  action="{{ route('documents.update', $document->id) }}"
                  enctype="multipart/form-data"
                  class="form-stack"
                  novalidate>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="edit_doc_title" class="form-label">Document Title *</label>
                    <input id="edit_doc_title" name="title" type="text" class="form-control"
                           value="{{ old('title', $document->title) }}" required>
                    <span class="form-error" id="errEditDocTitle">@error('title') {{ $message }} @enderror</span>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="edit_doc_category" class="form-label">Category *</label>
                        <select id="edit_doc_category" name="category" class="form-control" required>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" {{ old('category', $document->category) === $cat ? 'selected' : '' }}>
                                    {{ $cat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_doc_status" class="form-label">Status *</label>
                        <select id="edit_doc_status" name="status" class="form-control" required>
                            <option value="published" {{ old('status', $document->status ?? 'published') === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ old('status', $document->status ?? 'published') === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_doc_desc" class="form-label">Description</label>
                    <textarea id="edit_doc_desc" name="description" rows="3" class="form-control">{{ old('description', $document->description) }}</textarea>
                </div>

                {{-- Checkbox-Revealed Target Audience Selector --}}
                <x-audience-selector
                    :departments="$departments"
                    :roles="$roles"
                    :staff="$staff"
                    :scope="$document->share_scope ?? 'all'"
                    :selected-departments="$document->department_ids ?? []"
                    :selected-roles="$document->roles ?? []"
                    :selected-staff="$document->staff_ids ?? []"
                    legend="Share Document With (Target Audience) *" />

                {{-- Existing Attached Files (Toggle individual files for removal) --}}
                <div class="form-group">
                    <label class="form-label">Existing Attached Files ({{ $existingFiles->count() }})</label>
                    <ul class="doc-edit-existing-list" id="existingFilesList">
                        @foreach ($existingFiles as $file)
                            @php $ext = strtoupper($file->file_type ?? 'FILE'); @endphp
                            <li class="doc-edit-existing-row" data-existing-file-row>
                                <div class="doc-edit-file-meta">
                                    <span class="doc-edit-ext">{{ $ext }}</span>
                                    <div>
                                        <strong>{{ $file->name }}</strong>
                                        <span class="doc-edit-size">{{ $file->formatted_size }}</span>
                                    </div>
                                </div>
                                <label class="doc-edit-remove-toggle">
                                    <input type="checkbox" name="remove_file_ids[]" value="{{ $file->id }}" data-remove-file-cb>
                                    <span>Remove file</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Add More Files Dropzone --}}
                <div class="form-group">
                    <label class="form-label">Add More Files (Optional)</label>
                    <div id="editFileDropzone" class="doc-edit-dropzone" tabindex="0">
                        <p style="margin: 0; font-weight: 600;">Drag &amp; drop additional files here, or click to browse</p>
                        <p class="text-muted" style="margin: 4px 0 0; font-size: 12px;">
                            Allowed: .pdf, .docx, .xlsx, .pptx, .png, .jpg &bull; Max 10 MB per file
                        </p>
                    </div>
                    <input type="file" id="editDocFileInput" name="documents[]" accept=".pdf,.docx,.xlsx,.pptx,.png,.jpg,.jpeg" multiple style="display: none;">
                    <ul id="editNewFilesList" class="doc-edit-new-list" aria-live="polite"></ul>
                    <span class="form-error" id="errEditDocFiles">@error('documents.*') {{ $message }} @enderror</span>
                </div>

                <div class="doc-edit-actions">
                    <a href="{{ route('documents.show', $document->id) }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Updates</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/documents/edit.js') }}" defer></script>
@endpush


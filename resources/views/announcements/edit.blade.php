@extends('layouts.app')

@section('title', 'Edit Announcement')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/announcements/edit.css') }}">
@endpush

@section('content')
    <div class="ann-edit-wrap">
        <x-page-header
            title="Edit Announcement"
            subtitle="Update the notice content, status, priority, or target audience.">
            <x-slot:actions>
                <a href="{{ route('announcements.show', $announcement->id) }}" class="btn btn-secondary">Cancel</a>
            </x-slot:actions>
        </x-page-header>

        <x-card title="Update Notice">
            <form id="editAnnouncementForm" method="POST" action="{{ route('announcements.update', $announcement->id) }}" class="form-stack" novalidate>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <div class="ann-edit-label-row">
                        <label for="edit_ann_title" class="form-label">Announcement Title *</label>
                        <span id="editTitleCounter" class="ann-edit-counter">0 / 150</span>
                    </div>
                    <input id="edit_ann_title" name="title" type="text" maxlength="150" class="form-control"
                           value="{{ old('title', $announcement->title) }}" required>
                    <span class="form-error" id="errEditAnnTitle">@error('title') {{ $message }} @enderror</span>
                </div>

                <div class="grid grid-3">
                    <div class="form-group">
                        <label for="edit_ann_category" class="form-label">Category *</label>
                        <select id="edit_ann_category" name="category" class="form-control" required>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" {{ old('category', $announcement->category) === $cat ? 'selected' : '' }}>
                                    {{ $cat }}
                                </option>
                            @endforeach
                        </select>
                        <span class="form-error" id="errEditAnnCategory">@error('category') {{ $message }} @enderror</span>
                    </div>

                    <div class="form-group">
                        <label for="edit_ann_priority" class="form-label">Priority *</label>
                        <select id="edit_ann_priority" name="priority" class="form-control" required>
                            <option value="normal" {{ old('priority', $announcement->priority) === 'normal' ? 'selected' : '' }}>Normal</option>
                            <option value="high" {{ old('priority', $announcement->priority) === 'high' ? 'selected' : '' }}>High</option>
                            <option value="urgent" {{ old('priority', $announcement->priority) === 'urgent' ? 'selected' : '' }}>Urgent</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_ann_status" class="form-label">Status *</label>
                        <select id="edit_ann_status" name="status" class="form-control" required>
                            <option value="published" {{ old('status', $announcement->status ?? 'published') === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ old('status', $announcement->status ?? 'published') === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="edit_ann_expires" class="form-label">Expiry Date</label>
                        <input id="edit_ann_expires" name="expires_at" type="date" class="form-control"
                               value="{{ old('expires_at', optional($announcement->expires_at)->format('Y-m-d')) }}">
                    </div>

                    <div class="form-group ann-edit-pin-wrap">
                        <label class="ann-edit-pin-card">
                            <input type="checkbox" name="is_pinned" value="1" {{ old('is_pinned', $announcement->is_pinned) ? 'checked' : '' }}>
                            <span>
                                <strong>Pin to Top of Notice Board</strong>
                                <small>Keep this notice highlighted for staff</small>
                            </span>
                        </label>
                    </div>
                </div>

                {{-- Checkbox-Revealed Target Audience Selector --}}
                <x-audience-selector
                    :departments="$departments"
                    :roles="$roles"
                    :staff="$staff"
                    :scope="$announcement->share_scope ?? 'all'"
                    :selected-departments="$announcement->department_ids ?? []"
                    :selected-roles="$announcement->roles ?? []"
                    :selected-staff="$announcement->staff_ids ?? []"
                    legend="Send Announcement To (Target Audience) *" />

                <div class="form-group">
                    <div class="ann-edit-label-row">
                        <label for="edit_ann_body" class="form-label">Announcement Description *</label>
                        <span id="editBodyCounter" class="ann-edit-counter">0 characters (min 20)</span>
                    </div>
                    <x-rich-editor
                        id="edit_ann_body"
                        name="body"
                        :value="old('body', $announcement->body)"
                        counter-id="editBodyCounter"
                        placeholder="Update and format the announcement message here..." />
                    <span class="form-error" id="errEditAnnBody">@error('body') {{ $message }} @enderror</span>
                </div>

                <div class="ann-edit-actions">
                    <a href="{{ route('announcements.show', $announcement->id) }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/announcements/edit.js') }}" defer></script>
@endpush

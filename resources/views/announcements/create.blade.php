@extends('layouts.app')

@section('title', 'Post Announcement')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/announcements/create.css') }}">
@endpush

@section('content')
    <div class="ann-form-wrap">
        <x-page-header
            title="Post Announcement"
            subtitle="Publish a notice or save as a draft, and target specific departments, roles, or staff.">
            <x-slot:actions>
                <a href="{{ route('announcements.index') }}" class="btn btn-secondary">Cancel</a>
            </x-slot:actions>
        </x-page-header>

        <x-card title="Notice Details">
            <form id="createAnnouncementForm" method="POST" action="{{ route('announcements.store') }}" class="form-stack" novalidate>
                @csrf

                <div class="form-group">
                    <div class="ann-label-row">
                        <label for="ann_title" class="form-label">Announcement Title *</label>
                        <span id="titleCounter" class="ann-counter">0 / 150</span>
                    </div>
                    <input id="ann_title" name="title" type="text" maxlength="150" class="form-control"
                           value="{{ old('title') }}" placeholder="e.g. Quarterly All-Hands Meeting" required>
                    <span class="form-error" id="errAnnTitle">@error('title') {{ $message }} @enderror</span>
                </div>

                <div class="grid grid-3">
                    <div class="form-group">
                        <label for="ann_category" class="form-label">Category *</label>
                        <select id="ann_category" name="category" class="form-control" required>
                            <option value="">-- Select --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                        <span class="form-error" id="errAnnCategory">@error('category') {{ $message }} @enderror</span>
                    </div>

                    <div class="form-group">
                        <label for="ann_priority" class="form-label">Priority *</label>
                        <select id="ann_priority" name="priority" class="form-control" required>
                            <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>Normal</option>
                            <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High</option>
                            <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ann_status" class="form-label">Status *</label>
                        <select id="ann_status" name="status" class="form-control" required>
                            <option value="published" {{ old('status', 'published') === 'published' ? 'selected' : '' }}>Published</option>
                            <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="ann_expires" class="form-label">Expiry Date (Optional)</label>
                        <input id="ann_expires" name="expires_at" type="date" class="form-control" value="{{ old('expires_at') }}">
                    </div>

                    <div class="form-group ann-pin-wrap">
                        <label class="ann-pin-card">
                            <input type="checkbox" name="is_pinned" value="1" {{ old('is_pinned') ? 'checked' : '' }}>
                            <span>
                                <strong>Pin to Top of Notice Board</strong>
                                <small>Highlight this announcement above regular notices</small>
                            </span>
                        </label>
                    </div>
                </div>

                {{-- Checkbox-Revealed Target Audience Selector --}}
                <x-audience-selector
                    :departments="$departments"
                    :roles="$roles"
                    :staff="$staff"
                    legend="Send Announcement To (Target Audience) *" />

                <div class="form-group">
                    <div class="ann-label-row">
                        <label for="ann_body" class="form-label">Announcement Description *</label>
                        <span id="bodyCounter" class="ann-counter">0 characters (min 20)</span>
                    </div>
                    <x-rich-editor
                        id="ann_body"
                        name="body"
                        :value="old('body', '')"
                        counter-id="bodyCounter"
                        placeholder="Write and format the full announcement message here..." />
                    <span class="form-error" id="errAnnBody">@error('body') {{ $message }} @enderror</span>
                </div>

                <div class="ann-form-actions">
                    <a href="{{ route('announcements.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Announcement</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/announcements/create.js') }}" defer></script>
@endpush

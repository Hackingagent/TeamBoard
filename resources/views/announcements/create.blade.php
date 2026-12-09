@extends('layouts.app')

@section('title', 'Post Announcement')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/announcements/create.css') }}">
@endpush

@section('content')
    <div class="ann-form-wrap">
        <x-page-header
            title="Post Announcement"
            subtitle="Publish a notice to the entire organization or a specific department.">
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
                        <label for="ann_department" class="form-label">Target Department</label>
                        <select id="ann_department" name="department_id" class="form-control">
                            <option value="">Company-Wide (All Staff)</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" {{ (string) old('department_id') === (string) $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ann_priority" class="form-label">Priority *</label>
                        <select id="ann_priority" name="priority" class="form-control" required>
                            <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>Normal</option>
                            <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High</option>
                            <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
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

                <div class="form-group">
                    <div class="ann-label-row">
                        <label for="ann_body" class="form-label">Announcement Body *</label>
                        <span id="bodyCounter" class="ann-counter">0 characters (min 20)</span>
                    </div>
                    <textarea id="ann_body" name="body" rows="6" class="form-control"
                              placeholder="Write the full notice message here..." required>{{ old('body') }}</textarea>
                    <span class="form-error" id="errAnnBody">@error('body') {{ $message }} @enderror</span>
                </div>

                <div class="ann-form-actions">
                    <a href="{{ route('announcements.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Publish Announcement</button>
                </div>
            </form>
        </x-card>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/announcements/create.js') }}" defer></script>
@endpush

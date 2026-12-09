@extends('layouts.app')

@section('title', 'My Profile')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/profile/show.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/profile/show.js') }}" defer></script>
@endpush

@section('content')
    @php
        $profile = $user ?? auth()->user();
    @endphp

    <x-page-header
        title="My Profile"
        subtitle="Update your staff directory information and password.">
        <x-slot:actions>
            <span class="prof-status"><span aria-hidden="true"></span> Active</span>
        </x-slot:actions>
    </x-page-header>

    <div class="prof-layout">
        <x-card title="Profile Information">
            <div class="prof-summary">
                <div class="prof-avatar" aria-hidden="true">{{ strtoupper(substr(data_get($profile, 'name', 'Alex Morgan'), 0, 2)) }}</div>
                <div>
                    <h2>{{ data_get($profile, 'name', 'Alex Morgan') }}</h2>
                    <p class="text-muted">{{ data_get($profile, 'email', 'alex.morgan@teamboard.local') }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.show') }}" class="prof-info-form form-stack" novalidate>
                @csrf
                @method('PUT')

                <div class="prof-grid prof-grid-two">
                    <div class="form-group">
                        <label for="name" class="form-label">Full name</label>
                        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', data_get($profile, 'name', 'Alex Morgan')) }}" required autocomplete="name">
                        <p class="form-error prof-error" data-profile-error="name">@error('name'){{ $message }}@enderror</p>
                    </div>
                    <div class="form-group">
                        <label for="job_title" class="form-label">Job title</label>
                        <input id="job_title" name="job_title" type="text" class="form-control" value="{{ old('job_title', data_get($profile, 'job_title', 'Operations Coordinator')) }}" autocomplete="organization-title">
                        <p class="form-error prof-error" data-profile-error="job_title">@error('job_title'){{ $message }}@enderror</p>
                    </div>
                </div>

                <div class="prof-grid prof-grid-two">
                    <div class="form-group">
                        <label for="phone" class="form-label">Phone</label>
                        <input id="phone" name="phone" type="tel" class="form-control" value="{{ old('phone', data_get($profile, 'phone', '(555) 010-2468')) }}" autocomplete="tel">
                        <p class="form-error prof-error" data-profile-error="phone">@error('phone'){{ $message }}@enderror</p>
                    </div>
                    <div class="form-group">
                        <label for="office_location" class="form-label">Office location</label>
                        <input id="office_location" name="office_location" type="text" class="form-control" value="{{ old('office_location', data_get($profile, 'office_location', 'Building A · Floor 3')) }}" autocomplete="street-address">
                        <p class="form-error prof-error" data-profile-error="office_location">@error('office_location'){{ $message }}@enderror</p>
                    </div>
                </div>

                <div class="form-group">
                    <label for="bio" class="form-label">Bio</label>
                    <textarea id="bio" name="bio" class="form-control prof-textarea" rows="5" maxlength="500">{{ old('bio', data_get($profile, 'bio', 'Operations coordinator helping teams share information, align priorities, and deliver excellent internal service.')) }}</textarea>
                    <div class="prof-bio-meta"><span class="text-muted">A short description for your directory profile.</span><span data-prof-bio-count>0 / 500</span></div>
                    <p class="form-error prof-error" data-profile-error="bio">@error('bio'){{ $message }}@enderror</p>
                </div>

                <div class="prof-form-actions">
                    <button type="reset" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </x-card>

        <x-card title="Change Password">
            <form method="POST" action="{{ route('profile.show') }}" class="prof-password-form form-stack" novalidate>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="current_password" class="form-label">Current password</label>
                    <div class="prof-password-field">
                        <input id="current_password" name="current_password" type="password" class="form-control" required autocomplete="current-password">
                        <button type="button" class="prof-password-toggle" data-password-toggle="current_password" aria-label="Show current password" aria-pressed="false">Show</button>
                    </div>
                    <p class="form-error prof-error" data-password-error="current_password">@error('current_password'){{ $message }}@enderror</p>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">New password</label>
                    <div class="prof-password-field">
                        <input id="password" name="password" type="password" class="form-control" required minlength="8" autocomplete="new-password">
                        <button type="button" class="prof-password-toggle" data-password-toggle="password" aria-label="Show new password" aria-pressed="false">Show</button>
                    </div>
                    <p class="form-error prof-error" data-password-error="password">@error('password'){{ $message }}@enderror</p>
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Confirm new password</label>
                    <div class="prof-password-field">
                        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
                        <button type="button" class="prof-password-toggle" data-password-toggle="password_confirmation" aria-label="Show confirmation password" aria-pressed="false">Show</button>
                    </div>
                    <p class="form-error prof-error" data-password-confirmation-error aria-live="polite">@error('password_confirmation'){{ $message }}@enderror</p>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Update Password</button>
            </form>
        </x-card>
    </div>
@endsection

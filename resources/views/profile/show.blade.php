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
        $words = preg_split('/\s+/', trim($profile->name ?? 'TB'));
        $initials = strtoupper(substr($words[0] ?? '', 0, 1) . substr(count($words) > 1 ? end($words) : '', 0, 1));
        $roleMap = \App\Models\User::availableRoles();
        $openEditModal = $errors->hasAny(['phone', 'bio']);
        $openPasswordModal = $errors->hasAny(['current_password', 'password']);
    @endphp

    <x-page-header
        title="My Profile"
        subtitle="View your staff profile, update your phone number or bio, change your password, and review your activity.">
        <x-slot:actions>
            <button type="button" class="btn btn-secondary" id="openEditProfileModal">Edit Phone &amp; Bio</button>
            <button type="button" class="btn btn-primary" id="openChangePasswordModal">Change Password</button>
        </x-slot:actions>
    </x-page-header>

    {{-- Read-Only Profile Banner --}}
    <section class="card prof-banner">
        <div class="prof-avatar" aria-hidden="true">{{ $initials }}</div>
        <div class="prof-banner-info">
            <div class="prof-name-row">
                <h2 class="prof-name">{{ $profile->name }}</h2>
                <span class="prof-username">{{ $profile->username }}</span>
            </div>
            <p class="prof-job">{{ $profile->job_title ?: 'Staff Member' }}</p>
            <div class="prof-badges">
                @foreach ($profile->role_slugs as $slug)
                    <x-badge :variant="$slug === 'admin' ? 'danger' : ($slug === 'manager' ? 'warning' : 'brand')">
                        {{ $roleMap[$slug] ?? ucfirst($slug) }}
                    </x-badge>
                @endforeach
                @foreach ($profile->departments as $dept)
                    <x-badge variant="neutral">{{ $dept->name }} ({{ $dept->code }})</x-badge>
                @endforeach
            </div>
        </div>
    </section>

    <div class="prof-grid">
        {{-- Read-Only Information Card (Not Input Boxes) --}}
        <x-card title="Staff Information">
            <dl class="prof-dl">
                <div class="prof-dl-row">
                    <dt>Full Name</dt>
                    <dd>{{ $profile->name }}</dd>
                </div>
                <div class="prof-dl-row">
                    <dt>Username</dt>
                    <dd><code>{{ $profile->username }}</code></dd>
                </div>
                <div class="prof-dl-row">
                    <dt>Email Address</dt>
                    <dd>{{ $profile->email }}</dd>
                </div>
                <div class="prof-dl-row">
                    <dt>Job Title</dt>
                    <dd>{{ $profile->job_title ?: 'Not set' }}</dd>
                </div>
                <div class="prof-dl-row">
                    <dt>Phone Number</dt>
                    <dd>{{ $profile->phone ?: 'Not provided' }}</dd>
                </div>
                <div class="prof-dl-row">
                    <dt>Office Location</dt>
                    <dd>{{ $profile->office_location ?: 'Not assigned' }}</dd>
                </div>
            </dl>

            <div class="prof-bio-block">
                <h3 class="prof-bio-heading">About / Bio</h3>
                <p class="prof-bio-text">{{ $profile->bio ?: 'No bio added yet. Click "Edit Phone & Bio" to add one.' }}</p>
            </div>
        </x-card>

        {{-- Personal Activity Log Card --}}
        <x-card title="My Recent Activity ({{ $activityLogs->count() }})" :padding="false">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Action</th>
                            <th>Details</th>
                            <th>When</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($activityLogs as $log)
                            @php
                                $prefix = explode('.', $log->action)[0] ?? 'system';
                                $variant = match ($prefix) {
                                    'auth' => 'brand',
                                    'document' => 'success',
                                    'announcement' => 'warning',
                                    'staff', 'department', 'security' => 'danger',
                                    default => 'neutral',
                                };
                            @endphp
                            <tr>
                                <td><x-badge :variant="$variant">{{ $log->action }}</x-badge></td>
                                <td class="prof-log-desc">{{ $log->description }}</td>
                                <td class="prof-log-time">{{ optional($log->created_at)->format('M d, H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-muted text-center" style="padding: 24px;">
                                    No activity recorded for your account yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>

    {{-- MODAL 1: Edit Phone & Bio Only --}}
    <div id="editProfileModal" class="prof-modal-backdrop {{ $openEditModal ? 'is-open' : '' }}" role="dialog" aria-modal="true" aria-labelledby="editProfileTitle">
        <div class="prof-modal">
            <div class="prof-modal-header">
                <h2 id="editProfileTitle" class="prof-modal-title">Edit Phone &amp; Bio</h2>
                <button type="button" class="prof-modal-close" data-close-prof-modal="editProfileModal" aria-label="Close modal">&times;</button>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="form-stack" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="form_type" value="info">

                <div class="form-group">
                    <label for="prof_phone" class="form-label">Phone Number</label>
                    <input id="prof_phone" name="phone" type="tel" class="form-control"
                           value="{{ old('phone', $profile->phone) }}"
                           placeholder="+237 6XX XXX XXX"
                           autocomplete="tel">
                    @error('phone')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <div class="prof-bio-label-row">
                        <label for="prof_bio" class="form-label">Bio</label>
                        <span class="text-muted" style="font-size: 12px;" data-prof-bio-count>0 / 500</span>
                    </div>
                    <textarea id="prof_bio" name="bio" rows="4" maxlength="500" class="form-control"
                              placeholder="Write a short bio for your staff profile...">{{ old('bio', $profile->bio) }}</textarea>
                    @error('bio')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="prof-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-prof-modal="editProfileModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL 2: Change Password --}}
    <div id="changePasswordModal" class="prof-modal-backdrop {{ $openPasswordModal ? 'is-open' : '' }}" role="dialog" aria-modal="true" aria-labelledby="changePasswordTitle">
        <div class="prof-modal">
            <div class="prof-modal-header">
                <h2 id="changePasswordTitle" class="prof-modal-title">Change Password</h2>
                <button type="button" class="prof-modal-close" data-close-prof-modal="changePasswordModal" aria-label="Close modal">&times;</button>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="form-stack" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="form_type" value="password">

                <div class="form-group">
                    <label for="current_password" class="form-label">Current Password *</label>
                    <div class="prof-pw-row">
                        <input id="current_password" name="current_password" type="password" class="form-control" required autocomplete="current-password">
                        <button type="button" class="btn btn-secondary prof-pw-toggle" data-pw-toggle="current_password">Show</button>
                    </div>
                    @error('current_password')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="new_password" class="form-label">New Password (min 8 characters) *</label>
                    <div class="prof-pw-row">
                        <input id="new_password" name="password" type="password" class="form-control" required minlength="8" autocomplete="new-password">
                        <button type="button" class="btn btn-secondary prof-pw-toggle" data-pw-toggle="new_password">Show</button>
                    </div>
                    @error('password')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="new_password_confirmation" class="form-label">Confirm New Password *</label>
                    <div class="prof-pw-row">
                        <input id="new_password_confirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password">
                        <button type="button" class="btn btn-secondary prof-pw-toggle" data-pw-toggle="new_password_confirmation">Show</button>
                    </div>
                </div>

                <div class="prof-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-prof-modal="changePasswordModal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Password</button>
                </div>
            </form>
        </div>
    </div>
@endsection

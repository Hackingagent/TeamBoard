@extends('layouts.app')

@section('title', $employee->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/directory/show.css') }}">
@endpush

@section('content')
@php
    use Illuminate\Support\Str;

    $words         = preg_split('/\s+/', trim($employee->name));
    $initials      = Str::upper(Str::substr($words[0] ?? '', 0, 1) . Str::substr(count($words) > 1 ? end($words) : '', 0, 1));
    $empRoles      = $employee->role_slugs;
    $empDepts      = $employee->departments ?? collect([$employee->department])->filter();
    $empDeptIds    = $empDepts->pluck('id')->all();
    $announcements = $employee->announcements ?? collect();
    $activityLogs  = $employee->activityLogs ?? collect();
@endphp

<section class="profile" aria-labelledby="profile-name">

    <a href="{{ route('directory.index') }}" class="back-link">&larr; Back to directory</a>

    {{-- Profile header banner --}}
    <header class="card profile-banner">
        <div class="profile-avatar" aria-hidden="true">{{ $initials }}</div>
        <div class="profile-heading">
            <h1 id="profile-name">{{ $employee->name }}</h1>
            <p class="profile-title">{{ $employee->job_title ?: 'No job title' }}</p>
            <div class="profile-badges">
                @foreach ($empRoles as $rKey)
                    <span class="badge role-badge role-{{ Str::slug($rKey) }}">
                        {{ $availableRoles[$rKey] ?? Str::title($rKey) }}
                    </span>
                @endforeach
                @foreach ($empDepts as $dept)
                    <a href="{{ route('departments.show', $dept->id) }}" class="badge dept-link-badge">
                        {{ $dept->name }}
                    </a>
                @endforeach
            </div>
        </div>
        @if (auth()->user()?->hasAnyRole(['admin', 'hr']))
            <div class="profile-banner-actions">
                <button type="button" class="btn btn-primary" id="openProfileAssignModal">
                    Manage Roles &amp; Departments
                </button>
            </div>
        @endif
    </header>

    <div class="profile-grid">
        {{-- Contact card --}}
        <aside class="card contact-card" aria-labelledby="contact-title">
            <h2 id="contact-title">Contact</h2>

            <div class="contact-row">
                <div class="contact-text">
                    <span class="contact-label">Email</span>
                    <a href="mailto:{{ $employee->email }}">{{ $employee->email }}</a>
                </div>
                <button type="button" class="btn copy-btn"
                        data-copy="{{ $employee->email }}"
                        data-label="email"
                        aria-label="Copy email address of {{ $employee->name }}">Copy Email</button>
            </div>

            <div class="contact-row">
                <div class="contact-text">
                    <span class="contact-label">Phone</span>
                    @if ($employee->phone)
                        <a href="tel:{{ $employee->phone }}">{{ $employee->phone }}</a>
                    @else
                        <span class="muted">Not provided</span>
                    @endif
                </div>
                @if ($employee->phone)
                    <button type="button" class="btn copy-btn"
                            data-copy="{{ $employee->phone }}"
                            data-label="phone number"
                            aria-label="Copy phone number of {{ $employee->name }}">Copy Phone</button>
                @endif
            </div>

            @if (!empty($employee->office_location))
                <div class="contact-row">
                    <div class="contact-text">
                        <span class="contact-label">Office</span>
                        <span>{{ $employee->office_location }}</span>
                    </div>
                </div>
            @endif

            <p class="copy-status" id="copy-status" role="status" aria-live="polite"></p>
        </aside>

        <div class="profile-main">
            <section class="card" aria-labelledby="bio-title">
                <h2 id="bio-title">About</h2>
                @if (!empty($employee->bio))
                    <p class="bio">{{ $employee->bio }}</p>
                @else
                    <p class="muted">This colleague has not added a bio yet.</p>
                @endif
            </section>

            <section class="card" aria-labelledby="posts-title">
                <h2 id="posts-title">Recent announcements</h2>

                @if ($announcements->count())
                    <ul class="post-list">
                        @foreach ($announcements as $announcement)
                            <li class="post-item">
                                <a href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a>
                                <span class="post-meta">
                                    @if (!empty($announcement->category))
                                        <span class="badge">{{ $announcement->category }}</span>
                                    @endif
                                    <time datetime="{{ optional($announcement->created_at)->toDateString() }}">
                                        {{ optional($announcement->created_at)->format('M j, Y') }}
                                    </time>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="muted">No announcements posted yet.</p>
                @endif
            </section>

            {{-- User Activity Log --}}
            <section class="card" aria-labelledby="activity-title">
                <h2 id="activity-title">Recent activity</h2>

                @if ($activityLogs->count())
                    <ul class="post-list">
                        @foreach ($activityLogs as $log)
                            <li class="post-item">
                                <span>{{ $log->description }}</span>
                                <span class="post-meta">
                                    <span class="badge">{{ $log->action }}</span>
                                    <time datetime="{{ optional($log->created_at)->toIso8601String() }}">
                                        {{ optional($log->created_at)->format('M j, H:i') }}
                                    </time>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="muted">No activity recorded for this staff member yet.</p>
                @endif
            </section>
        </div>
    </div>
</section>

{{-- Manage Roles & Departments Modal --}}
<div id="profileAssignModal" class="profile-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="profileAssignTitle">
    <div class="profile-modal">
        <div class="profile-modal-header">
            <h2 id="profileAssignTitle" class="profile-modal-title">Manage Roles &amp; Departments</h2>
            <button type="button" class="profile-modal-close" id="closeProfileAssignModal" aria-label="Close modal">&times;</button>
        </div>

        <form id="profileAssignForm" method="POST" action="{{ route('directory.assignments.update', $employee->id) }}" class="form-stack" novalidate>
            @csrf
            @method('PUT')

            <fieldset class="profile-fieldset">
                <legend class="form-label">Roles (Multiple allowed) *</legend>
                <div class="profile-check-grid">
                    @foreach ($availableRoles as $roleKey => $roleLabel)
                        <label class="profile-check-card">
                            <input type="checkbox" name="roles[]" value="{{ $roleKey }}" {{ in_array($roleKey, $empRoles, true) ? 'checked' : '' }}>
                            <span>{{ $roleLabel }}</span>
                        </label>
                    @endforeach
                </div>
                <span class="form-error" id="errProfileRoles"></span>
            </fieldset>

            <fieldset class="profile-fieldset">
                <legend class="form-label">Departments (Multiple allowed) *</legend>
                <div class="profile-check-grid">
                    @foreach ($departments as $dept)
                        <label class="profile-check-card">
                            <input type="checkbox" name="departments[]" value="{{ $dept->id }}" {{ in_array($dept->id, $empDeptIds, true) ? 'checked' : '' }}>
                            <span>{{ $dept->name }}</span>
                        </label>
                    @endforeach
                </div>
                <span class="form-error" id="errProfileDepts"></span>
            </fieldset>

            <div class="profile-modal-actions">
                <button type="button" class="btn btn-secondary" id="cancelProfileAssignModal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/directory/show.js') }}" defer></script>
@endpush

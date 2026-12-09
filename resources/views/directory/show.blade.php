@extends('layouts.app')

@section('title', $employee->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/directory.css') }}">
@endpush

@section('content')
@php
    use Illuminate\Support\Str;

    $words    = preg_split('/\s+/', trim($employee->name));
    $initials = Str::upper(Str::substr($words[0] ?? '', 0, 1) . Str::substr(count($words) > 1 ? end($words) : '', 0, 1));
    $role     = $employee->role ?? 'employee';
    $announcements = $employee->announcements ?? collect();
@endphp

<section class="profile" aria-labelledby="profile-name">

    <a href="{{ route('directory.index') }}" class="back-link">&larr; Back to directory</a>

    {{-- Profile header banner --}}
    <header class="card profile-banner">
        <div class="profile-avatar" aria-hidden="true">{{ $initials }}</div>
        <div class="profile-heading">
            <h1 id="profile-name">{{ $employee->name }}</h1>
            <p class="profile-title">{{ $employee->job_title ?: 'No job title' }}</p>
            <p class="profile-badges">
                <span class="badge role-badge role-{{ Str::slug($role) }}">{{ Str::title($role) }}</span>
                @if ($employee->department)
                    <span class="badge">{{ $employee->department->name }}</span>
                @endif
            </p>
        </div>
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

            {{-- Screen readers hear copy results here; sighted users see the button text change --}}
            <p class="copy-status" id="copy-status" role="status" aria-live="polite"></p>
        </aside>

        <div class="profile-main">
            {{-- Bio --}}
            <section class="card" aria-labelledby="bio-title">
                <h2 id="bio-title">About</h2>
                @if (!empty($employee->bio))
                    <p class="bio">{{ $employee->bio }}</p>
                @else
                    <p class="muted">This colleague has not added a bio yet.</p>
                @endif
            </section>

            {{-- Recent announcements by this staff member --}}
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
        </div>
    </div>
</section>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/directory.js') }}"></script>
@endpush

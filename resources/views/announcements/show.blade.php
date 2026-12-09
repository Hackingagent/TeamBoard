@extends('layouts.app')

@section('title', $announcement->title)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/announcements/show.css') }}">
@endpush

@section('content')
    @php
        $priorityVariant = $announcement->priority === 'urgent' ? 'danger' : ($announcement->priority === 'high' ? 'warning' : 'neutral');
        $status = strtolower($announcement->status ?? 'published');
        $audience = $announcement->audience_labels ?? ['Company-Wide'];
    @endphp

    <a href="{{ route('announcements.index') }}" class="ann-show-back">&larr; Back to Announcements</a>

    <article class="card ann-show-card">
        <header class="ann-show-header">
            <div class="ann-show-badges">
                @if ($announcement->is_pinned)
                    <x-badge variant="brand">Pinned</x-badge>
                @endif
                <x-badge :variant="$status === 'draft' ? 'warning' : 'success'">{{ ucfirst($status) }}</x-badge>
                <x-badge :variant="$priorityVariant">{{ ucfirst($announcement->priority) }} Priority</x-badge>
                <x-badge variant="brand">{{ $announcement->category }}</x-badge>
            </div>

            <h1 class="ann-show-title">{{ $announcement->title }}</h1>

            <div class="ann-show-meta">
                <span>
                    Posted by
                    @if ($announcement->author)
                        <a href="{{ route('directory.show', $announcement->author) }}"><strong>{{ $announcement->author->name }}</strong></a>
                    @else
                        <strong>Staff</strong>
                    @endif
                </span>
                <span>&bull;</span>
                <span>Published {{ optional($announcement->created_at)->format('M d, Y') }}</span>
                @if ($announcement->expires_at)
                    <span>&bull;</span>
                    <span>Expires {{ optional($announcement->expires_at)->format('M d, Y') }}</span>
                @endif
            </div>
        </header>

        <div class="ann-show-body">
            @foreach (preg_split("/\r\n|\n|\r/", trim($announcement->body)) as $paragraph)
                @if (trim($paragraph) !== '')
                    <p>{{ $paragraph }}</p>
                @endif
            @endforeach
        </div>

        {{-- Target Audience / Sent To (Shown on View) --}}
        <div class="ann-show-audience">
            <span class="ann-show-audience-label">Sent To:</span>
            <div class="ann-show-badges" style="margin-bottom: 0;">
                @foreach ($audience as $label)
                    @php
                        $audVariant = str_starts_with($label, 'Role:')
                            ? 'warning'
                            : (str_starts_with($label, 'Dept:') ? 'brand' : (str_starts_with($label, 'Staff:') ? 'neutral' : 'success'));
                    @endphp
                    <x-badge :variant="$audVariant">{{ $label }}</x-badge>
                @endforeach
            </div>
        </div>

        <footer class="ann-show-footer">
            <div class="ann-ack-group">
                <button type="button"
                        id="acknowledgeBtn"
                        class="btn btn-primary"
                        data-ack-url="{{ route('announcements.acknowledge', $announcement->id) }}"
                        data-acknowledged="false">
                    Acknowledge / Mark as Read
                </button>
                <span id="ackCountText" class="text-muted" data-base-count="{{ $announcement->acknowledged_count ?? 0 }}">
                    {{ $announcement->acknowledged_count ?? 0 }} staff acknowledged
                </span>
                <span id="ackStatus" class="ann-ack-status" role="status" aria-live="polite"></span>
            </div>

            @if (auth()->user() && $announcement->canBeManagedBy(auth()->user()))
                <div class="ann-owner-actions">
                    <a href="{{ route('announcements.edit', $announcement->id) }}" class="btn btn-secondary">Edit</a>
                    <button type="button" id="openDeleteAnnModal" class="btn btn-danger">Delete</button>
                </div>
            @endif
        </footer>
    </article>

    {{-- Accessible Delete Confirmation Modal --}}
    <div id="deleteAnnModal" class="ann-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="deleteAnnTitle">
        <div class="ann-modal">
            <h2 id="deleteAnnTitle" class="ann-modal-title">Delete Announcement</h2>
            <p class="text-muted">
                Are you sure you want to permanently delete <strong>{{ $announcement->title }}</strong>?
            </p>
            <form method="POST" action="{{ route('announcements.destroy', $announcement->id) }}">
                @csrf
                @method('DELETE')
                <div class="ann-modal-actions">
                    <button type="button" id="cancelDeleteAnnBtn" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/announcements/show.js') }}" defer></script>
@endpush

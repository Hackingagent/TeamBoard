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
            {!! \App\Support\HtmlSanitizer::clean($announcement->body) !!}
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
                @php $alreadyAck = !empty($isAcknowledged); @endphp
                <button type="button"
                        id="acknowledgeBtn"
                        class="btn {{ $alreadyAck ? 'btn-secondary' : 'btn-primary' }}"
                        data-ack-url="{{ route('announcements.acknowledge', $announcement->id) }}"
                        data-acknowledged="{{ $alreadyAck ? 'true' : 'false' }}">
                    {{ $alreadyAck ? 'Acknowledged ✓' : 'Acknowledge / Mark as Read' }}
                </button>
                <span id="ackCountText" class="text-muted" data-base-count="{{ max(0, ($announcement->acknowledged_count ?? 0) - ($alreadyAck ? 1 : 0)) }}">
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

    {{-- Read & View Receipts (Visible to Author Only) --}}
    @if (auth()->user() && $announcement->canBeManagedBy(auth()->user()))
        <div class="grid grid-2 ann-receipts-grid">
            <x-card title="Marked as Read By ({{ $announcement->acknowledgements->count() }})">
                @if ($announcement->acknowledgements->count())
                    <ul class="ann-receipt-list">
                        @foreach ($announcement->acknowledgements as $ackUser)
                            <li class="ann-receipt-row">
                                <div>
                                    <strong>{{ $ackUser->name }}</strong>
                                    <span class="ann-receipt-sub">{{ $ackUser->username }}</span>
                                </div>
                                <span class="ann-receipt-time">{{ \Carbon\Carbon::parse($ackUser->pivot->acknowledged_at)->format('M d, H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-muted" style="margin: 0; font-size: 13px;">No staff have marked this announcement as read yet.</p>
                @endif
            </x-card>

            <x-card title="Viewed By ({{ $announcement->viewers->count() }})">
                @if ($announcement->viewers->count())
                    <ul class="ann-receipt-list">
                        @foreach ($announcement->viewers as $viewer)
                            <li class="ann-receipt-row">
                                <div>
                                    <strong>{{ $viewer->name }}</strong>
                                    <span class="ann-receipt-sub">{{ $viewer->username }} &bull; {{ $viewer->pivot->views_count }} {{ \Illuminate\Support\Str::plural('view', $viewer->pivot->views_count) }}</span>
                                </div>
                                <span class="ann-receipt-time">{{ \Carbon\Carbon::parse($viewer->pivot->last_viewed_at)->format('M d, H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-muted" style="margin: 0; font-size: 13px;">No recipients have viewed this announcement yet.</p>
                @endif

                @if (isset($notViewedRecipients) && $notViewedRecipients->count())
                    <div class="ann-unviewed-block">
                        <p class="ann-unviewed-heading">Not Yet Viewed ({{ $notViewedRecipients->count() }})</p>
                        <div class="ann-show-badges" style="margin-bottom: 0;">
                            @foreach ($notViewedRecipients as $pending)
                                <x-badge variant="neutral">{{ $pending->name }}</x-badge>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-card>
        </div>
    @endif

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

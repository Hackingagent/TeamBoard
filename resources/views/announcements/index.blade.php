@extends('layouts.app')

@section('title', 'Announcements')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/announcements/index.css') }}">
@endpush

@section('content')
    <x-page-header
        title="Announcements"
        subtitle="Company-wide notices, targeted alerts, and drafts.">
        @if (auth()->user()?->hasAnyRole(['admin', 'manager', 'hr', 'it_support']))
            <x-slot:actions>
                <a href="{{ route('announcements.create') }}" class="btn btn-primary">+ Post Announcement</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    {{-- Filter Bar --}}
    <div class="card ann-filter-bar">
        <div class="ann-filter-top">
            <div class="ann-search-wrap">
                <label for="annSearchInput" class="sr-only">Search announcements</label>
                <input type="search" id="annSearchInput" class="form-control" placeholder="Search notices by title, content, or author...">
            </div>

            <div class="ann-controls-right">
                <button type="button" id="annMineToggle" class="btn btn-secondary ann-mine-btn" aria-pressed="false">
                    Posted by Me
                </button>

                <label for="annStatusFilter" class="sr-only">Filter by status</label>
                <select id="annStatusFilter" class="form-control ann-select-sm">
                    <option value="all">All Statuses</option>
                    <option value="published">Published</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
        </div>

        <div class="ann-cat-pills" role="tablist" aria-label="Announcement categories">
            <button type="button" class="ann-pill is-active" data-ann-cat="all">All</button>
            @foreach ($categories as $cat)
                <button type="button" class="ann-pill" data-ann-cat="{{ strtolower($cat) }}">{{ $cat }}</button>
            @endforeach
        </div>
    </div>

    {{-- Pinned / Urgent Announcements --}}
    @if ($pinnedAnnouncements->count())
        <section class="ann-section" aria-labelledby="pinned-heading">
            <h2 id="pinned-heading" class="ann-section-heading">Pinned &amp; Priority Notices</h2>
            <div class="ann-pinned-grid" id="pinnedList">
                @foreach ($pinnedAnnouncements as $notice)
                    @php
                        $priorityVariant = $notice->priority === 'urgent' ? 'danger' : ($notice->priority === 'high' ? 'warning' : 'brand');
                        $status = strtolower($notice->status ?? 'published');
                        $isMine = (int) ($notice->author_id ?? 0) === (int) ($currentUserId ?? 1);
                        $isUnread = auth()->user() ? ! $notice->hasBeenViewedBy(auth()->user()) : false;
                        $searchBlob = strtolower($notice->title . ' ' . $notice->body . ' ' . ($notice->author->name ?? '') . ' ' . $notice->category);
                    @endphp
                    <article class="card ann-card ann-card-pinned ann-priority-{{ $notice->priority }} {{ $isUnread ? 'ann-card-unread' : '' }}"
                             data-ann-item
                             data-ann-cat="{{ strtolower($notice->category) }}"
                             data-ann-status="{{ $status }}"
                             data-ann-mine="{{ $isMine ? '1' : '0' }}"
                             data-ann-search="{{ $searchBlob }}">
                        <div class="ann-card-badges">
                            @if ($isUnread)
                                <span class="ann-unread-pill"><span class="ann-unread-dot" aria-hidden="true"></span> New</span>
                            @endif
                            <x-badge variant="brand">Pinned</x-badge>
                            <x-badge :variant="$priorityVariant">{{ ucfirst($notice->priority) }}</x-badge>
                            <x-badge variant="neutral">{{ $notice->category }}</x-badge>
                            <x-badge :variant="$status === 'draft' ? 'warning' : 'success'">{{ ucfirst($status) }}</x-badge>
                        </div>

                        <h3 class="ann-card-title">
                            <a href="{{ route('announcements.show', $notice->id) }}">{{ $notice->title }}</a>
                        </h3>

                        <p class="ann-card-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($notice->body), 150) }}</p>

                        <div class="ann-card-footer">
                            <span class="ann-meta">
                                By <strong>{{ $notice->author->name ?? 'Staff' }}</strong>
                                @if ($isMine) <span class="ann-you-tag">You</span> @endif
                                &bull; {{ optional($notice->created_at)->format('M d, Y') }}
                            </span>
                            <a href="{{ route('announcements.show', $notice->id) }}" class="ann-read-more">View notice &rarr;</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Regular & Draft Notice Feed --}}
    <section class="ann-section" aria-labelledby="feed-heading">
        <h2 id="feed-heading" class="ann-section-heading">All Notices</h2>
        <div class="ann-feed-list" id="announcementsFeed">
            @forelse ($announcements as $notice)
                @php
                    $priorityVariant = $notice->priority === 'urgent' ? 'danger' : ($notice->priority === 'high' ? 'warning' : 'neutral');
                    $status = strtolower($notice->status ?? 'published');
                    $isMine = (int) ($notice->author_id ?? 0) === (int) ($currentUserId ?? 1);
                    $isUnread = auth()->user() ? ! $notice->hasBeenViewedBy(auth()->user()) : false;
                    $searchBlob = strtolower($notice->title . ' ' . $notice->body . ' ' . ($notice->author->name ?? '') . ' ' . $notice->category);
                @endphp
                <article class="card ann-card ann-priority-{{ $notice->priority }} {{ $isUnread ? 'ann-card-unread' : '' }}"
                         data-ann-item
                         data-ann-cat="{{ strtolower($notice->category) }}"
                         data-ann-status="{{ $status }}"
                         data-ann-mine="{{ $isMine ? '1' : '0' }}"
                         data-ann-search="{{ $searchBlob }}">
                    <div class="ann-card-badges">
                        @if ($isUnread)
                            <span class="ann-unread-pill"><span class="ann-unread-dot" aria-hidden="true"></span> New</span>
                        @endif
                        <x-badge :variant="$priorityVariant">{{ ucfirst($notice->priority) }}</x-badge>
                        <x-badge variant="brand">{{ $notice->category }}</x-badge>
                        <x-badge :variant="$status === 'draft' ? 'warning' : 'success'">{{ ucfirst($status) }}</x-badge>
                    </div>

                    <h3 class="ann-card-title">
                        <a href="{{ route('announcements.show', $notice->id) }}">{{ $notice->title }}</a>
                    </h3>

                    <p class="ann-card-excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($notice->body), 180) }}</p>

                    <div class="ann-card-footer">
                        <span class="ann-meta">
                            By <strong>{{ $notice->author->name ?? 'Staff' }}</strong>
                            @if ($isMine) <span class="ann-you-tag">You</span> @endif
                            &bull; {{ optional($notice->created_at)->format('M d, Y') }}
                            &bull; {{ $notice->acknowledged_count ?? 0 }} acknowledged
                        </span>
                        <a href="{{ route('announcements.show', $notice->id) }}" class="ann-read-more">View notice &rarr;</a>
                    </div>
                </article>
            @empty
                <x-card>
                    <p class="text-muted text-center">No announcements posted yet.</p>
                </x-card>
            @endforelse
        </div>

        <div id="annEmptyState" class="card ann-empty-state" hidden>
            <p class="text-muted">No announcements match your current search or filters.</p>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/announcements/index.js') }}" defer></script>
@endpush

@extends('layouts.app')

@section('title', 'Announcements')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/announcements/index.css') }}">
@endpush

@section('content')
    <x-page-header
        title="Announcements"
        subtitle="Company-wide notices, department updates, and pinned alerts.">
        <x-slot:actions>
            <a href="{{ route('announcements.create') }}" class="btn btn-primary">+ Post Announcement</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter Bar --}}
    <div class="card ann-filter-bar">
        <div class="ann-filter-top">
            <div class="ann-search-wrap">
                <label for="annSearchInput" class="sr-only">Search announcements</label>
                <input type="search" id="annSearchInput" class="form-control" placeholder="Search notices by title, content, or author...">
            </div>

            <div class="ann-dept-wrap">
                <label for="annDeptFilter" class="sr-only">Filter by department</label>
                <select id="annDeptFilter" class="form-control">
                    <option value="all">All departments</option>
                    <option value="company">Company-Wide</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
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
                        $searchBlob = strtolower($notice->title . ' ' . $notice->body . ' ' . ($notice->author->name ?? '') . ' ' . $notice->category);
                    @endphp
                    <article class="card ann-card ann-card-pinned ann-priority-{{ $notice->priority }}"
                             data-ann-item
                             data-ann-cat="{{ strtolower($notice->category) }}"
                             data-ann-dept="{{ $notice->department_id ?? 'company' }}"
                             data-ann-search="{{ $searchBlob }}">
                        <div class="ann-card-badges">
                            <x-badge variant="brand">Pinned</x-badge>
                            <x-badge :variant="$priorityVariant">{{ ucfirst($notice->priority) }}</x-badge>
                            <x-badge variant="neutral">{{ $notice->category }}</x-badge>
                            <x-badge variant="neutral">{{ $notice->department->name ?? 'Company-Wide' }}</x-badge>
                        </div>

                        <h3 class="ann-card-title">
                            <a href="{{ route('announcements.show', $notice->id) }}">{{ $notice->title }}</a>
                        </h3>

                        <p class="ann-card-excerpt">{{ \Illuminate\Support\Str::limit($notice->body, 150) }}</p>

                        <div class="ann-card-footer">
                            <span class="ann-meta">
                                By <strong>{{ $notice->author->name ?? 'Staff' }}</strong> &bull;
                                {{ optional($notice->created_at)->format('M d, Y') }}
                            </span>
                            <a href="{{ route('announcements.show', $notice->id) }}" class="ann-read-more">Read more &rarr;</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Regular Notice Feed --}}
    <section class="ann-section" aria-labelledby="feed-heading">
        <h2 id="feed-heading" class="ann-section-heading">Recent Notices</h2>
        <div class="ann-feed-list" id="announcementsFeed">
            @forelse ($announcements as $notice)
                @php
                    $priorityVariant = $notice->priority === 'urgent' ? 'danger' : ($notice->priority === 'high' ? 'warning' : 'neutral');
                    $searchBlob = strtolower($notice->title . ' ' . $notice->body . ' ' . ($notice->author->name ?? '') . ' ' . $notice->category);
                @endphp
                <article class="card ann-card ann-priority-{{ $notice->priority }}"
                         data-ann-item
                         data-ann-cat="{{ strtolower($notice->category) }}"
                         data-ann-dept="{{ $notice->department_id ?? 'company' }}"
                         data-ann-search="{{ $searchBlob }}">
                    <div class="ann-card-badges">
                        <x-badge :variant="$priorityVariant">{{ ucfirst($notice->priority) }}</x-badge>
                        <x-badge variant="brand">{{ $notice->category }}</x-badge>
                        <x-badge variant="neutral">{{ $notice->department->name ?? 'Company-Wide' }}</x-badge>
                    </div>

                    <h3 class="ann-card-title">
                        <a href="{{ route('announcements.show', $notice->id) }}">{{ $notice->title }}</a>
                    </h3>

                    <p class="ann-card-excerpt">{{ \Illuminate\Support\Str::limit($notice->body, 180) }}</p>

                    <div class="ann-card-footer">
                        <span class="ann-meta">
                            By <strong>{{ $notice->author->name ?? 'Staff' }}</strong> &bull;
                            {{ optional($notice->created_at)->format('M d, Y') }} &bull;
                            {{ $notice->acknowledged_count ?? 0 }} acknowledged
                        </span>
                        <a href="{{ route('announcements.show', $notice->id) }}" class="ann-read-more">Read more &rarr;</a>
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

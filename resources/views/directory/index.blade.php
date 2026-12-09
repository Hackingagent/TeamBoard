@extends('layouts.app')

@section('title', 'Employee Directory')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/directory.css') }}">
@endpush

@section('content')
@php
    use Illuminate\Support\Str;

    $currentQuery      = request('q', '');
    $currentDepartment = request('department', '');
    $currentSort       = request('sort', 'name');
    $hasFilters        = $currentQuery !== '' || $currentDepartment !== '';
@endphp

<section class="directory" aria-labelledby="directory-title">

    <header class="directory-header">
        <div>
            <h1 id="directory-title">Employee Directory</h1>
            <p class="directory-subtitle">
                {{ $employees->total() }} {{ Str::plural('colleague', $employees->total()) }} found
            </p>
        </div>

        {{-- Grid / List view toggle (state saved in localStorage by directory.js) --}}
        <div class="view-toggle" role="group" aria-label="Choose how staff are displayed">
            <button type="button" class="view-toggle-btn is-active" id="view-grid"
                    data-view="grid" aria-pressed="true">
                <span aria-hidden="true">&#9638;</span> Grid
            </button>
            <button type="button" class="view-toggle-btn" id="view-list"
                    data-view="list" aria-pressed="false">
                <span aria-hidden="true">&#9776;</span> List
            </button>
        </div>
    </header>

    {{-- Search, filter and sort --}}
    <form method="GET" action="{{ route('directory.index') }}" class="card directory-filters"
          id="directory-filters" role="search" aria-label="Search the employee directory">

        <div class="filter-field filter-search">
            <label for="q">Search</label>
            <input type="search" id="q" name="q" class="form-control"
                   value="{{ $currentQuery }}"
                   placeholder="Name, job title, email...">
        </div>

        <div class="filter-field">
            <label for="department">Department</label>
            <select id="department" name="department" class="form-control">
                <option value="">All departments</option>
                @foreach ($departments as $department)
                    <option value="{{ $department->id }}"
                        {{ (string) $currentDepartment === (string) $department->id ? 'selected' : '' }}>
                        {{ $department->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="filter-field">
            <label for="sort">Sort by</label>
            <select id="sort" name="sort" class="form-control">
                <option value="name" {{ $currentSort === 'name' ? 'selected' : '' }}>Name (A–Z)</option>
                <option value="department" {{ $currentSort === 'department' ? 'selected' : '' }}>Department</option>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Search</button>
            @if ($hasFilters)
                <a href="{{ route('directory.index') }}" class="btn">Clear</a>
            @endif
        </div>
    </form>

    {{-- Results --}}
    @if ($employees->count())
        <ul class="staff-list view-grid" id="staff-container" aria-label="Staff members">
            @foreach ($employees as $employee)
                @php
                    $words    = preg_split('/\s+/', trim($employee->name));
                    $initials = Str::upper(Str::substr($words[0] ?? '', 0, 1) . Str::substr(count($words) > 1 ? end($words) : '', 0, 1));
                @endphp
                <li class="staff-item">
                    <article class="card staff-card">
                        <div class="staff-avatar" aria-hidden="true">{{ $initials }}</div>

                        <div class="staff-info">
                            <h2 class="staff-name">
                                <a href="{{ route('directory.show', $employee) }}">{{ $employee->name }}</a>
                            </h2>
                            <p class="staff-title">{{ $employee->job_title ?: 'No job title' }}</p>

                            @if ($employee->department)
                                <span class="badge">{{ $employee->department->name }}</span>
                            @endif
                        </div>

                        <ul class="staff-contact">
                            <li>
                                <span class="visually-hidden">Email:</span>
                                <a href="mailto:{{ $employee->email }}">{{ $employee->email }}</a>
                            </li>
                            @if ($employee->phone)
                                <li>
                                    <span class="visually-hidden">Phone:</span>
                                    <a href="tel:{{ $employee->phone }}">{{ $employee->phone }}</a>
                                </li>
                            @endif
                        </ul>

                        <a href="{{ route('directory.show', $employee) }}" class="btn staff-view"
                           aria-label="View profile of {{ $employee->name }}">View profile</a>
                    </article>
                </li>
            @endforeach
        </ul>
    @else
        {{-- Empty state --}}
        <div class="card empty-state" role="status">
            <div class="empty-icon" aria-hidden="true">&#128269;</div>
            <h2>No staff found</h2>
            <p>
                @if ($hasFilters)
                    Nothing matches your search. Try a different keyword or clear the filters.
                @else
                    There are no employees in the directory yet.
                @endif
            </p>
            @if ($hasFilters)
                <a href="{{ route('directory.index') }}" class="btn btn-primary">Clear filters</a>
            @endif
        </div>
    @endif

    {{-- Pagination (hand-built so it uses only our own CSS) --}}
    @if ($employees->hasPages())
        @php
            $current = $employees->currentPage();
            $last    = $employees->lastPage();
            $start   = max(1, $current - 2);
            $end     = min($last, $current + 2);
        @endphp
        <nav class="pagination" aria-label="Directory pages">
            @if ($employees->onFirstPage())
                <span class="page-link is-disabled" aria-disabled="true">&laquo; Previous</span>
            @else
                <a class="page-link" href="{{ $employees->appends(request()->query())->previousPageUrl() }}" rel="prev">&laquo; Previous</a>
            @endif

            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span class="page-link is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="page-link" href="{{ $employees->appends(request()->query())->url($page) }}"
                       aria-label="Go to page {{ $page }}">{{ $page }}</a>
                @endif
            @endfor

            @if ($employees->hasMorePages())
                <a class="page-link" href="{{ $employees->appends(request()->query())->nextPageUrl() }}" rel="next">Next &raquo;</a>
            @else
                <span class="page-link is-disabled" aria-disabled="true">Next &raquo;</span>
            @endif
        </nav>
    @endif
</section>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/directory.js') }}"></script>
@endpush

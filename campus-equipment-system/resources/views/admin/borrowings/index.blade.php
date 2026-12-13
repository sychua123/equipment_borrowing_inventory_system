@extends('layouts.app')

@section('title', 'Borrowing Management')

@section('content')

<div class="admin-borrowing-page">

    {{-- Page Header --}}
    <div class="admin-borrowing-header">
        <div>
            <h1>Borrowing Management</h1>
            <p>
                Review and manage equipment borrowing applications
                submitted by students and staff.
            </p>
        </div>

        <div class="admin-borrowing-header-icon">
            <span>BM</span>
        </div>
    </div>

    {{-- Statistics --}}
    <div class="admin-borrowing-stats">

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span>Total Requests</span>
                <div class="admin-stat-icon admin-icon-blue">TR</div>
            </div>

            <h2>{{ number_format($statistics['total']) }}</h2>
            <p>All applications</p>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span>Pending Review</span>
                <div class="admin-stat-icon admin-icon-orange">PR</div>
            </div>

            <h2>{{ number_format($statistics['pending']) }}</h2>
            <p>Awaiting approval</p>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span>Approved</span>
                <div class="admin-stat-icon admin-icon-green">AP</div>
            </div>

            <h2>{{ number_format($statistics['approved']) }}</h2>
            <p>Accepted requests</p>
        </div>

        <div class="admin-stat-card">
            <div class="admin-stat-top">
                <span>Rejected</span>
                <div class="admin-stat-icon admin-icon-red">RJ</div>
            </div>

            <h2>{{ number_format($statistics['rejected']) }}</h2>
            <p>Declined requests</p>
        </div>

    </div>

    {{-- Application Records --}}
    <div class="admin-borrowing-records">

        <div class="admin-records-header">
            <div>
                <h2>Application Records</h2>
                <p>View and manage submitted borrowing requests.</p>
            </div>

            <span class="admin-record-count">
                {{ $borrowings->total() }} Records
            </span>
        </div>

        
    {{-- Search and Filter --}}
    <form
        method="GET"
        action="{{ route('admin.borrowings.index') }}"
        class="admin-borrowing-filters !flex !flex-col md:!flex-row md:!items-center md:!flex-nowrap gap-3"
    >

        {{-- Search Bar --}}
        <div class="admin-search-wrapper relative !flex-1 !w-full md:!w-auto min-w-0">

            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="Search request ID, borrower or equipment..."
                class="admin-search-input !w-full !pr-10 !pl-4"
            >

            <span
                class="admin-search-icon"
                aria-hidden="true"
                style="position:absolute; right:15px; left:auto; top:50%; transform:translateY(-50%); pointer-events:none;"
            >
                ⌕
            </span>

        </div>

        {{-- Status Dropdown --}}
        <div class="relative !w-full md:!w-56 shrink-0">

            <select
                name="status"
                class="admin-status-filter !w-full !appearance-none !pr-10"
            >
                <option value="">All Statuses</option>

                <option value="pending" @selected($selectedStatus === 'pending')>
                    Pending
                </option>

                <option value="approved" @selected($selectedStatus === 'approved')>
                    Approved
                </option>

                <option value="partially_approved" @selected($selectedStatus === 'partially_approved')>
                    Partially Approved
                </option>

                <option value="rejected" @selected($selectedStatus === 'rejected')>
                    Rejected
                </option>

                <option value="issued" @selected($selectedStatus === 'issued')>
                    Issued
                </option>

                <option value="partially_returned" @selected($selectedStatus === 'partially_returned')>
                    Partially Returned
                </option>

                <option value="returned" @selected($selectedStatus === 'returned')>
                    Returned
                </option>

                <option value="cancelled" @selected($selectedStatus === 'cancelled')>
                    Cancelled
                </option>

                <option value="lost" @selected($selectedStatus === 'lost')>
                    Lost
                </option>
            </select>

            {{-- Dropdown Arrow --}}
            <svg
                class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500"
                xmlns="http://www.w3.org/2000/svg"
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="m6 9 6 6 6-6"/>
            </svg>

        </div>

        {{-- Apply Filters Button --}}
        <button type="submit" class="admin-filter-button">
            Apply Filters
        </button>

        {{-- Clear Button --}}
        @if ($search || $selectedStatus)
            <a
                href="{{ route('admin.borrowings.index') }}"
                class="admin-clear-button shrink-0 !whitespace-nowrap"
            >
                Clear
            </a>
        @endif

    </form>

        {{-- Validation Errors --}}
        @if ($errors->any())
            <div class="admin-borrowing-error">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Requests Table --}}
        @if ($borrowings->isNotEmpty())

            <div class="admin-table-wrapper">

                <table class="admin-borrowing-table">

                    <thead>
                        <tr>
                            @php
                                $sortLink = function (string $column) use ($sortBy, $sortDirection) {
                                    $nextDirection = ($sortBy === $column && $sortDirection === 'asc')
                                        ? 'desc'
                                        : 'asc';

                                    return request()->fullUrlWithQuery([
                                        'sort' => $column,
                                        'direction' => $nextDirection,
                                        'page' => 1,
                                    ]);
                                };

                                $sortIndicator = function (string $column) use ($sortBy, $sortDirection) {
                                    if ($sortBy !== $column) {
                                        return '↕';
                                    }

                                    return $sortDirection === 'asc' ? '↑' : '↓';
                                };
                            @endphp

                            <th>
                                <a href="{{ $sortLink('request_id') }}" class="admin-sort-link" style="white-space: nowrap;">
                                    Request ID <span aria-hidden="true">{{ $sortIndicator('request_id') }}</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ $sortLink('borrower') }}" class="admin-sort-link" style="white-space: nowrap;">
                                    Borrower <span aria-hidden="true">{{ $sortIndicator('borrower') }}</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ $sortLink('borrowing_date') }}" class="admin-sort-link" style="white-space: nowrap;">
                                    Borrowing Date <span aria-hidden="true">{{ $sortIndicator('borrowing_date') }}</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ $sortLink('equipment') }}" class="admin-sort-link" style="white-space: nowrap;">
                                    Equipment <span aria-hidden="true">{{ $sortIndicator('equipment') }}</span>
                                </a>
                            </th>
                            <th>
                                <a href="{{ $sortLink('submitted') }}" class="admin-sort-link" style="white-space: nowrap;">
                                    Submitted <span aria-hidden="true">{{ $sortIndicator('submitted') }}</span>
                                </a>
                            </th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($borrowings as $borrowing)

                            <tr>

                                {{-- Request ID --}}
                                <td>
                                    <span class="admin-request-id">
                                        {{ $borrowing->public_id ?? $borrowing->id }}
                                    </span>
                                </td>

                                {{-- Borrower --}}
                                <td>
                                    <div class="admin-borrower-name">
                                        {{ $borrowing->user->name ?? 'Unknown User' }}
                                    </div>

                                    <div class="admin-borrower-role">
                                        {{ ucfirst($borrowing->user->role ?? 'N/A') }}
                                    </div>
                                </td>

                                {{-- Borrowing Date --}}
                                <td>
                                    <span class="admin-table-primary">
                                        {{ $borrowing->requested_borrow_date
                                            ? $borrowing->requested_borrow_date->format('d M Y')
                                            : 'N/A' }}
                                    </span>
                                </td>

                                {{-- Equipment --}}
                                <td>
                                    <span class="admin-equipment-count">
                                        {{ $borrowing->borrowing_items_count }}
                                        Item(s)
                                    </span>
                                </td>

                                {{-- Submitted Date --}}
                                <td>
                                    <span class="admin-table-date">
                                        {{ $borrowing->request_date
                                            ? $borrowing->request_date->format('d M Y')
                                            : 'N/A' }}
                                    </span>

                                    <span class="admin-table-time">
                                        {{ $borrowing->request_date
                                            ? $borrowing->request_date->format('h:i A')
                                            : '' }}
                                    </span>
                                </td>

                                {{-- Status --}}
                                <td>
                                    <span class="admin-status-badge admin-status-{{ $borrowing->status }}">
                                        {{ ucwords(str_replace('_', ' ', $borrowing->status)) }}
                                    </span>
                                </td>

                                {{-- Action --}}
                                <td>
                                    <a
                                        href="{{ route('admin.borrowings.show', $borrowing->id) }}"
                                        class="inline-flex items-center justify-center rounded-lg bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-600 transition hover:bg-indigo-100 dark:bg-indigo-900/30 dark:text-indigo-400 dark:hover:bg-indigo-900/50"
                                    >
                                        View Details
                                    </a>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            {{-- Pagination --}}
            <div class="admin-borrowing-pagination">
                <div class="admin-pagination-info">
                    Showing {{ $borrowings->firstItem() ?? 0 }}
                    to {{ $borrowings->lastItem() ?? 0 }}
                    of {{ $borrowings->total() }} requests
                </div>

                {{ $borrowings->links() }}
            </div>

        @else

            {{-- Empty State --}}
            <div class="admin-borrowing-empty">

                <div class="admin-empty-icon">BR</div>

                <h3>No Borrowing Requests Found</h3>

                <p>
                    There are currently no borrowing requests matching
                    your search or filter criteria.
                </p>

                @if ($search || $selectedStatus)
                    <a href="{{ route('admin.borrowings.index') }}">
                        Clear Search and Filters
                    </a>
                @endif

            </div>

        @endif

    </div>

</div>

@endsection

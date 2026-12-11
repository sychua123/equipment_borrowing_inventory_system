@extends('layouts.app')

@section('title', 'My Borrowing Requests')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
                My Borrowing Requests
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                View and track the status of your equipment borrowing requests.
            </p>
        </div>

        <a href="{{ route('borrowings.create') }}"
           class="my-borrowings-new-button">
            + New Borrowing Request
        </a>

    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="p-4 rounded-lg bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">
            {{ session('success') }}
        </div>
    @endif


    {{-- Search, Sorting and Pagination Settings --}}
    <form method="GET" action="{{ route('borrowings.index') }}"
        class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-5 shadow-sm">

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

            {{-- Search --}}
            <div class="lg:col-span-2">
                <label for="search" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Search Borrowing Requests
                </label>

                <input
                    type="text"
                    name="search"
                    id="search"
                    value="{{ $search }}"
                    placeholder="Enter Request ID, equipment name or asset tag..."
                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-blue-500 focus:ring-blue-500"
                >
            </div>

            {{-- Sort By --}}
            <div>
                <label for="sort" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Sort By
                </label>

                <select
                    name="sort"
                    id="sort"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-blue-500 focus:ring-blue-500"
                >
                    <option value="submitted" {{ $sort === 'submitted' ? 'selected' : '' }}>
                        Submitted Date
                    </option>

                    <option value="borrowing_date" {{ $sort === 'borrowing_date' ? 'selected' : '' }}>
                        Requested Borrow Date
                    </option>
                </select>
            </div>

            {{-- Sort Direction --}}
            <div>
                <label for="direction" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Sort Direction
                </label>

                <select
                    name="direction"
                    id="direction"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-blue-500 focus:ring-blue-500"
                >
                    <option value="desc" {{ $direction === 'desc' ? 'selected' : '' }}>
                        Newest First
                    </option>

                    <option value="asc" {{ $direction === 'asc' ? 'selected' : '' }}>
                        Oldest First
                    </option>
                </select>
            </div>

        </div>

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mt-4">

            {{-- Items Per Page --}}
            <div class="w-full sm:w-40">
                <label for="per_page" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                    Requests Per Page
                </label>

                <select
                    name="per_page"
                    id="per_page"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-blue-500 focus:ring-blue-500"
                >
                    <option value="5" {{ $perPage == 5 ? 'selected' : '' }}>5</option>
                    <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                    <option value="15" {{ $perPage == 15 ? 'selected' : '' }}>15</option>
                </select>
            </div>

            {{-- Buttons --}}
            <div class="flex gap-2">
                <a href="{{ route('borrowings.index') }}"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 text-sm font-medium">
                    Clear
                </a>

                <button type="submit"
                        class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium transition">
                    Search
                </button>
            </div>

        </div>
    </form>

    {{-- Borrowing Requests --}}
    @if ($borrowings->isNotEmpty())

        <div class="space-y-5">

            @foreach ($borrowings as $borrowing)

                @php
                    $statusStyles = [
                        'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
                        'approved' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
                        'partially_approved' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300',
                        'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
                        'issued' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300',
                        'partially_returned' => 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300',
                        'returned' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
                        'cancelled' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                    ];

                    $statusClass = $statusStyles[$borrowing->status]
                        ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
                @endphp

                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">

                    {{-- Request Header --}}
                    <div class="p-5 border-b border-gray-200 dark:border-gray-700">

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

                            <div>
                                <h3 class="font-semibold text-gray-800 dark:text-gray-100">
                                    Borrowing Request #{{ $borrowing->public_id ?? $borrowing->id }}
                                </h3>

                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Submitted:
                                    {{ $borrowing->request_date
                                        ? \Carbon\Carbon::parse($borrowing->request_date)->format('d M Y, h:i A')
                                        : 'N/A' }}
                                </p>
                            </div>

                            <span class="inline-flex items-center self-start px-3 py-1 text-xs font-semibold rounded-full {{ $statusClass }}">
                                {{ ucwords(str_replace('_', ' ', $borrowing->status)) }}
                            </span>

                        </div>

                    </div>

                    {{-- Request Details --}}
                    <div class="p-5">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">

                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Requested Borrow Date
                                </p>

                                <p class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-200">
                                    {{ $borrowing->requested_borrow_date
                                        ? \Carbon\Carbon::parse($borrowing->requested_borrow_date)->format('d M Y')
                                        : 'N/A' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Total Equipment Items
                                </p>

                                <p class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-200">
                                    {{ $borrowing->borrowingItems->count() }}
                                    Item(s)
                                </p>
                            </div>

                        </div>

                        {{-- Equipment Table --}}
                        <div class="overflow-x-auto">

                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">

                                <thead class="bg-gray-50 dark:bg-gray-700/50">

                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-300 uppercase">
                                            Equipment
                                        </th>

                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-300 uppercase">
                                            Asset Tag
                                        </th>

                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-300 uppercase">
                                            Expected Return
                                        </th>

                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-300 uppercase">
                                            Item Status
                                        </th>
                                    </tr>

                                </thead>

                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                                    @foreach ($borrowing->borrowingItems as $item)

                                        <tr>

                                            {{-- Equipment Name --}}
                                            <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-200">
                                                {{ $item->equipment->equipment_name ?? 'Equipment unavailable' }}
                                            </td>

                                            {{-- Asset Tag --}}
                                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                                                {{ $item->equipment->asset_tag ?? 'N/A' }}
                                            </td>

                                            {{-- Expected Return Date --}}
                                            <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                                                {{ $item->expected_return_date
                                                    ? \Carbon\Carbon::parse($item->expected_return_date)->format('d M Y')
                                                    : 'N/A' }}
                                            </td>

                                            {{-- Item Status and Rejection Reason --}}
                                            <td class="px-4 py-3 text-sm align-middle">

                                                @php
                                                    $itemStatusStyles = [
                                                        'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
                                                        'approved' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
                                                        'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
                                                        'issued' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300',
                                                        'returned' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
                                                        'overdue' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
                                                        'lost' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300',
                                                        'cancelled' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                                    ];

                                                    $itemStatusClass = $itemStatusStyles[$item->status]
                                                        ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
                                                @endphp

                                                <div class="flex flex-col items-start gap-2">

                                                    {{-- Status Badge --}}
                                                    <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full {{ $itemStatusClass }}">
                                                        {{ ucwords(str_replace('_', ' ', $item->status)) }}
                                                    </span>

                                                    {{-- Individual Rejection Reason --}}
                                                    @if ($item->status === 'rejected' && $item->rejection_reason)

                                                        <div class="max-w-[220px] rounded-md border border-red-100 bg-red-50 px-3 py-2 dark:border-red-900/50 dark:bg-red-900/20">

                                                            <p class="text-xs font-semibold text-red-700 dark:text-red-400">
                                                                Rejection Reason
                                                            </p>

                                                            <p class="mt-1 text-sm leading-5 text-red-600 dark:text-red-300 break-words">
                                                                {{ $item->rejection_reason }}
                                                            </p>

                                                        </div>

                                                    @endif

                                                </div>

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                        {{-- Remarks --}}
                        @if ($borrowing->remarks)

                            <div class="mt-4 p-3 rounded-lg bg-gray-50 dark:bg-gray-700/50">

                                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                                    Remarks
                                </p>

                                <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $borrowing->remarks }}
                                </p>

                            </div>

                        @endif

                    </div>

                </div>

            @endforeach

        </div>

        
    {{-- Improved Pagination --}}
    <div class="mt-6 space-y-3">

        {{-- Result Information --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">

            <p class="text-sm text-gray-600 dark:text-gray-400">
                Showing
                <span class="font-semibold text-gray-800 dark:text-gray-200">
                    {{ $borrowings->firstItem() ?? 0 }}
                </span>
                to
                <span class="font-semibold text-gray-800 dark:text-gray-200">
                    {{ $borrowings->lastItem() ?? 0 }}
                </span>
                of
                <span class="font-semibold text-gray-800 dark:text-gray-200">
                    {{ $borrowings->total() }}
                </span>
                borrowing requests
            </p>

            <p class="text-sm text-gray-500 dark:text-gray-400">
                Page {{ $borrowings->currentPage() }}
                of {{ max($borrowings->lastPage(), 1) }}
            </p>

        </div>

        {{-- Page Navigation --}}
        @if ($borrowings->hasPages())
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-3">
                {{ $borrowings->links() }}
            </div>
        @endif

    </div>

    @else

        {{-- Empty State --}}
        <div class="p-10 text-center bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl">

            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                No Borrowing Requests Found
            </h3>

            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                You have not submitted any equipment borrowing requests yet.
            </p>

            <a href="{{ route('borrowings.create') }}"
            class="inline-flex mt-5 items-center justify-center px-5 py-2.5 bg-blue-600 hover:bg-blue-700 !text-white text-sm font-medium rounded-lg transition">
                Submit Your First Request
            </a>

        </div>

    @endif

</div>

@endsection

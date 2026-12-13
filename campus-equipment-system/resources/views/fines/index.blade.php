@extends('layouts.app')

@section('title', 'My Fines')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">
            My Fines
        </h1>

        <p class="mt-1 text-sm text-gray-600">
            View your overdue, damage and lost equipment fines.
        </p>
    </div>

    {{-- Fine Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">

        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-sm text-gray-500">Total Fines</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">
                {{ $summary['total'] }}
            </p>
        </div>

        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-sm text-gray-500">Unpaid Fines</p>
            <p class="mt-2 text-2xl font-bold text-red-600">
                RM{{ number_format((float) $summary['unpaid_amount'], 2) }}
            </p>
        </div>

        <div class="bg-white rounded-lg shadow p-5">
            <p class="text-sm text-gray-500">Paid Fines</p>
            <p class="mt-2 text-2xl font-bold text-green-600">
                RM{{ number_format((float) $summary['paid_amount'], 2) }}
            </p>
        </div>

    </div>

    {{-- Fine Records --}}
    <div class="bg-white rounded-lg shadow overflow-hidden">

        <div class="px-5 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-900">
                Fine Records
            </h2>
        </div>

        {{-- Search, Filter and Sort --}}
        <div class="p-5 border-b bg-gray-50">

            <form method="GET" action="{{ request()->url() }}">

                <div class="flex flex-wrap items-end gap-3">

                    {{-- Search --}}
                    <div class="flex-1 min-w-[180px]">
                        <label for="search"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Search
                        </label>

                        <input
                            type="text"
                            id="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Equipment or fine type..."
                            class="w-full rounded-md border-gray-300 shadow-sm
                                   focus:border-blue-500 focus:ring-blue-500 text-sm"
                        >
                    </div>

                    {{-- Fine Type --}}
                    <div class="w-full sm:w-36">
                        <label for="fine_type"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Fine Type
                        </label>

                        <select
                            id="fine_type"
                            name="fine_type"
                            class="w-full rounded-md border-gray-300 shadow-sm
                                   focus:border-blue-500 focus:ring-blue-500 text-sm"
                        >
                            <option value="">All Types</option>
                            <option value="overdue" {{ $fineType === 'overdue' ? 'selected' : '' }}>
                                Overdue
                            </option>
                            <option value="damage" {{ $fineType === 'damage' ? 'selected' : '' }}>
                                Damage
                            </option>
                            <option value="lost" {{ $fineType === 'lost' ? 'selected' : '' }}>
                                Lost
                            </option>
                        </select>
                    </div>

                    {{-- Payment Status --}}
                    <div class="w-full sm:w-36">
                        <label for="payment_status"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Payment Status
                        </label>

                        <select
                            id="payment_status"
                            name="payment_status"
                            class="w-full rounded-md border-gray-300 shadow-sm
                                   focus:border-blue-500 focus:ring-blue-500 text-sm"
                        >
                            <option value="">All Status</option>
                            <option value="unpaid" {{ $paymentStatus === 'unpaid' ? 'selected' : '' }}>
                                Unpaid
                            </option>
                            <option value="partially_paid" {{ $paymentStatus === 'partially_paid' ? 'selected' : '' }}>
                                Partially Paid
                            </option>
                            <option value="paid" {{ $paymentStatus === 'paid' ? 'selected' : '' }}>
                                Paid
                            </option>
                        </select>
                    </div>

                    {{-- Assessment Status --}}
                    <div class="w-full sm:w-40">
                        <label for="assessment_status"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Assessment
                        </label>

                        <select
                            id="assessment_status"
                            name="assessment_status"
                            class="w-full rounded-md border-gray-300 shadow-sm
                                   focus:border-blue-500 focus:ring-blue-500 text-sm"
                        >
                            <option value="">All Assessments</option>
                            <option value="not_required" {{ $assessmentStatus === 'not_required' ? 'selected' : '' }}>
                                Not Required
                            </option>
                            <option value="pending" {{ $assessmentStatus === 'pending' ? 'selected' : '' }}>
                                Pending
                            </option>
                            <option value="assessed" {{ $assessmentStatus === 'assessed' ? 'selected' : '' }}>
                                Assessed
                            </option>
                        </select>
                    </div>

                    {{-- Sort By --}}
                    <div class="w-full sm:w-36">
                        <label for="sort_by"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Sort By
                        </label>

                        <select
                            id="sort_by"
                            name="sort_by"
                            class="w-full rounded-md border-gray-300 shadow-sm
                                   focus:border-blue-500 focus:ring-blue-500 text-sm"
                        >
                            <option value="issued_at" {{ $sortBy === 'issued_at' ? 'selected' : '' }}>
                                Issued Date
                            </option>
                            <option value="fine_amount" {{ $sortBy === 'fine_amount' ? 'selected' : '' }}>
                                Amount
                            </option>
                            <option value="fine_type" {{ $sortBy === 'fine_type' ? 'selected' : '' }}>
                                Fine Type
                            </option>
                        </select>
                    </div>

                    {{-- Sort Direction --}}
                    <div class="w-full sm:w-32">
                        <label for="sort_direction"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Order
                        </label>

                        <select
                            id="sort_direction"
                            name="sort_direction"
                            class="w-full rounded-md border-gray-300 shadow-sm
                                   focus:border-blue-500 focus:ring-blue-500 text-sm"
                        >
                            <option value="desc" {{ $sortDirection === 'desc' ? 'selected' : '' }}>
                                Descending
                            </option>
                            <option value="asc" {{ $sortDirection === 'asc' ? 'selected' : '' }}>
                                Ascending
                            </option>
                        </select>
                    </div>

                    {{-- Records Per Page --}}
                    <div class="w-full sm:w-28">
                        <label for="per_page"
                               class="block text-sm font-medium text-gray-700 mb-1">
                            Show
                        </label>

                        <select
                            id="per_page"
                            name="per_page"
                            class="w-full rounded-md border-gray-300 shadow-sm
                                   focus:border-blue-500 focus:ring-blue-500 text-sm"
                        >
                            <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>
                                10
                            </option>
                            <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>
                                25
                            </option>
                            <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>
                                50
                            </option>
                        </select>
                    </div>

                    {{-- Buttons --}}
                    <div class="flex gap-2">
                        <button
                            type="submit"
                            class="px-4 py-2 bg-blue-600 text-white text-sm
                                   font-medium rounded-md hover:bg-blue-700 transition"
                        >
                            Apply
                        </button>

                        <a
                            href="{{ request()->url() }}"
                            class="px-4 py-2 bg-gray-200 text-gray-700 text-sm
                                   font-medium rounded-md hover:bg-gray-300 transition"
                        >
                            Clear
                        </a>
                    </div>

                </div>
            </form>
        </div>

        {{-- Results Information --}}
        <div class="px-5 py-3 border-b text-sm text-gray-600">
            Showing
            <span class="font-semibold">{{ $fines->firstItem() ?? 0 }}</span>
            to
            <span class="font-semibold">{{ $fines->lastItem() ?? 0 }}</span>
            of
            <span class="font-semibold">{{ $fines->total() }}</span>
            fine records
        </div>

        {{-- Fine Table --}}
        @if ($fines->isEmpty())

            <div class="p-8 text-center">
                <p class="text-gray-500">
                    No fine records found matching your search or filters.
                </p>
            </div>

        @else

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Equipment
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Fine Type
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Amount
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Assessment
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Payment Status
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Issued Date
                            </th>

                            <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">

                        @foreach ($fines as $fine)

                            <tr class="hover:bg-gray-50">

                                {{-- Equipment --}}
                                <td class="px-5 py-4 text-sm text-gray-900">
                                    {{ $fine->borrowingItem?->equipment?->equipment_name ?? 'Equipment unavailable' }}
                                </td>

                                {{-- Fine Type --}}
                                <td class="px-5 py-4 text-sm text-gray-700">
                                    {{ ucfirst($fine->fine_type) }}
                                </td>

                                {{-- Amount --}}
                                <td class="px-5 py-4 text-sm font-semibold text-gray-900">
                                    RM{{ number_format((float) $fine->fine_amount, 2) }}
                                </td>

                                {{-- Assessment --}}
                                <td class="px-5 py-4 text-sm text-gray-700">
                                    {{ ucfirst(str_replace('_', ' ', $fine->assessment_status)) }}
                                </td>

                                {{-- Payment Status --}}
                                <td class="px-5 py-4 text-sm">
                                    @if ($fine->payment_status === 'paid')
                                        <span class="px-2 py-1 rounded bg-green-100 text-green-700">
                                            Paid
                                        </span>
                                    @else
                                        <span class="px-2 py-1 rounded bg-red-100 text-red-700">
                                            Unpaid
                                        </span>
                                    @endif
                                </td>

                                {{-- Issued Date --}}
                                <td class="px-5 py-4 text-sm text-gray-600">
                                    {{ $fine->issued_at?->format('d M Y') ?? '-' }}
                                </td>

                                {{-- Action --}}
                                <td class="px-5 py-4 text-sm">

                                    @if (
                                        in_array($fine->assessment_status, ['not_required', 'assessed'], true) &&
                                        $fine->payment_status !== 'paid' &&
                                        (float) $fine->fine_amount > 0
                                    )

                                        <form action="{{ route('fines.checkout', $fine) }}" method="POST">
                                            @csrf

                                            <button
                                                type="submit"
                                                class="px-3 py-2 bg-blue-600 text-white rounded-md
                                                       hover:bg-blue-700 transition whitespace-nowrap"
                                            >
                                                Pay RM{{ number_format((float) $fine->fine_amount, 2) }}
                                            </button>
                                        </form>

                                    @elseif ($fine->payment_status === 'paid')

                                        <span class="text-green-600 font-medium">
                                            Fully Paid
                                        </span>

                                    @elseif ($fine->assessment_status === 'pending')

                                        <span class="text-gray-500">
                                            Awaiting Assessment
                                        </span>

                                    @else

                                        <span class="text-gray-500">
                                            No Payment Required
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="px-5 py-4 border-t">
                {{ $fines->links() }}
            </div>

        @endif

    </div>

</div>
@endsection

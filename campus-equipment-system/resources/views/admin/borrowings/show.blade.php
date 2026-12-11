@extends('layouts.app')

@section('title', 'Borrowing Request Details')

@section('content')

<div class="min-h-screen bg-gray-50 dark:bg-gray-900 py-8 px-4 sm:px-6 lg:px-8">

    <div class="max-w-7xl mx-auto">

        {{-- Back Navigation --}}
        <div class="mb-6">
            <a
                href="{{ route('admin.borrowings.index') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400"
            >
                <span>&larr;</span>
                Back to Borrowing Management
            </a>
        </div>

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">

            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    Borrowing Request Details
                </h1>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Review the borrowing application and requested equipment.
                </p>
            </div>

            <span class="inline-flex items-center w-fit rounded-full px-4 py-2 text-sm font-semibold admin-status-badge admin-status-{{ $borrowing->status }}">
                {{ ucwords(str_replace('_', ' ', $borrowing->status)) }}
            </span>

        </div>

        {{-- Request Information --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

            {{-- Borrower Information --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">

                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-5">
                    Borrower Information
                </h2>

                <div class="space-y-4">

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Full Name
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                            {{ $borrowing->user->name ?? 'Unknown User' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Email Address
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-gray-100 break-all">
                            {{ $borrowing->user->email ?? 'N/A' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            User Role
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                            {{ ucfirst($borrowing->user->role ?? 'N/A') }}
                        </p>
                    </div>

                </div>

            </div>

            {{-- Request Information --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">

                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-5">
                    Request Information
                </h2>

                <div class="space-y-4">

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Request ID
                        </p>

                        <p class="mt-1 font-semibold text-indigo-600 dark:text-indigo-400">
                            {{ $borrowing->public_id ?? $borrowing->id }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Submission Date
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                            {{ $borrowing->request_date
                                ? $borrowing->request_date->format('d M Y, h:i A')
                                : 'N/A' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Number of Equipment
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                            {{ $borrowing->borrowingItems->count() }} Item(s)
                        </p>
                    </div>

                </div>

            </div>

            {{-- Borrowing Period --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">

                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-5">
                    Borrowing Period
                </h2>

                <div class="space-y-4">

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Requested Borrow Date
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                            {{ $borrowing->requested_borrow_date
                                ? $borrowing->requested_borrow_date->format('d M Y')
                                : 'N/A' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Expected Return Date
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                            @php
                                $latestReturnDate = $borrowing->borrowingItems
                                    ->max('expected_return_date');
                            @endphp

                            {{ $latestReturnDate
                                ? \Carbon\Carbon::parse($latestReturnDate)->format('d M Y')
                                : 'N/A' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Approval Date
                        </p>

                        <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                            {{ $borrowing->approved_at
                                ? $borrowing->approved_at->format('d M Y, h:i A')
                                : 'Not yet approved' }}
                        </p>
                    </div>

                </div>

            </div>

        </div>

        {{-- Equipment Details --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 mb-6">

            <div class="p-6 border-b border-gray-200 dark:border-gray-700">

                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    Requested Equipment
                </h2>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Review each equipment item included in this application.
                </p>

            </div>

            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">

                    <thead class="bg-gray-50 dark:bg-gray-700/50">

                        <tr>
                            <th class="px-8 py-5 text-left text-xs font-semibold text-gray-500 uppercase">
                                Equipment
                            </th>

                            <th class="px-8 py-5 text-left text-xs font-semibold text-gray-500 uppercase">
                                Asset Tag
                            </th>

                            <th class="px-8 py-5 text-left text-xs font-semibold text-gray-500 uppercase">
                                Borrow Date
                            </th>

                            <th class="px-8 py-5 text-left text-xs font-semibold text-gray-500 uppercase">
                                Expected Return
                            </th>

                            <th class="px-8 py-5 text-left text-xs font-semibold text-gray-500 uppercase">
                                Item Status
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                        @forelse ($borrowing->borrowingItems as $item)

                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">

                                <td class="px-8 py-6">
                                    <p class="font-medium text-gray-900 dark:text-gray-100">
                                        {{ $item->equipment->equipment_name ?? 'Equipment unavailable' }}
                                    </p>

                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ $item->equipment->brand ?? '' }}
                                        {{ $item->equipment->model ?? '' }}
                                    </p>
                                </td>

                                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $item->equipment->asset_tag ?? 'N/A' }}
                                </td>

                                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $item->borrow_date
                                        ? $item->borrow_date->format('d M Y')
                                        : 'Not issued' }}
                                </td>

                                <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $item->expected_return_date
                                        ? $item->expected_return_date->format('d M Y')
                                        : 'N/A' }}
                                </td>

                                <td class="px-6 py-4 align-middle">

                                    
                                    <div class="flex flex-wrap items-center justify-between gap-3">

                                        {{-- Status and rejection reason --}}
                                        <div class="flex flex-col items-start gap-2">

                                            <span class="admin-status-badge admin-status-{{ $item->status }}">
                                                {{ ucwords(str_replace('_', ' ', $item->status)) }}
                                            </span>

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

                                        
                                {{-- Issue Equipment button --}}
                                @if ($item->status === 'approved')
                                    <form
                                        method="POST"
                                        action="{{ route('admin.borrowings.issue', [
                                            'borrowing' => $borrowing->id,
                                            'item' => $item->id,
                                        ]) }}"
                                        onsubmit="return confirm('Are you sure you want to issue this equipment to the borrower?');"
                                    >
                                        @csrf

                                        <button
                                            type="submit"
                                            class="inline-flex items-center justify-center rounded-lg !bg-indigo-600 px-5 py-3 text-sm font-semibold !text-white transition hover:!bg-indigo-700 shadow-sm whitespace-nowrap"
                                        >
                                            Issue Equipment
                                        </button>
                                    </form>
                                @endif

                                {{-- Return Equipment form --}}
                                @if (in_array($item->status, ['issued', 'overdue']))
                                    <form
                                        method="POST"
                                        action="{{ route('admin.borrowings.return', [
                                            'borrowing' => $borrowing->id,
                                            'item' => $item->id,
                                        ]) }}"
                                        onsubmit="return confirm('Are you sure you want to record this equipment return?');"
                                        class="flex flex-col gap-2"
                                    >
                                        @csrf

                                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-2">

                                            <div class="relative w-full sm:w-44">
                                                <select
                                                    name="return_condition"
                                                    required
                                                    class="w-full appearance-none rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm py-2.5 pl-3 pr-10 focus:border-indigo-500 focus:ring-indigo-500"
                                                >
                                                    <option value="">Select condition</option>
                                                    <option value="good">Good</option>
                                                    <option value="minor_damage">Minor Damage</option>
                                                    <option value="major_damage">Major Damage</option>
                                                </select>

                                                {{-- Custom dropdown arrow --}}
                                                <svg
                                                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    fill="none"
                                                    viewBox="0 0 24 24"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        d="m6 9 6 6 6-6"
                                                    />
                                                </svg>
                                            </div>

                                            <button
                                                type="submit"
                                                class="inline-flex items-center justify-center rounded-lg !bg-green-600 px-3 py-2 text-xs font-semibold !text-white transition hover:!bg-green-700 shadow-sm whitespace-nowrap"
                                            >
                                                Return Equipment
                                            </button>

                                        </div>

                                        <textarea
                                            name="damage_description"
                                            rows="2"
                                            maxlength="5000"
                                            placeholder="Describe the damage (required for damaged equipment)"
                                            class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm p-3 focus:border-indigo-500 focus:ring-indigo-500"
                                        ></textarea>

                                    </form>
                                @endif


                                {{-- Mark Equipment as Lost form --}}
                                @if (in_array($item->status, ['issued', 'overdue']))

                                    @php
                                        $purchaseCost = (float) ($item->equipment->purchase_cost ?? 0);
                                    @endphp

                                    <div class="mt-3 w-full rounded-lg border border-red-200 bg-red-50 p-3 dark:border-red-900/50 dark:bg-red-900/10">

                                        <p class="text-sm font-semibold text-red-700 dark:text-red-400 mb-2">
                                            Lost Equipment
                                        </p>

                                        <p class="text-xs text-gray-600 dark:text-gray-400 mb-3">
                                            Original Purchase Cost:
                                            <span class="font-semibold">
                                                RM{{ number_format($purchaseCost, 2) }}
                                            </span>
                                        </p>

                                        @if ($purchaseCost > 0)

                                            <form
                                                method="POST"
                                                action="{{ route('admin.borrowings.items.lost', [
                                                    'borrowing' => $borrowing->id,
                                                    'item' => $item->id,
                                                ]) }}"
                                                onsubmit="return confirm('Are you sure you want to mark this equipment as lost? A replacement fine will be created.');"
                                                class="flex flex-col gap-2"
                                            >
                                                @csrf

                                                <div>
                                                    <label
                                                        for="replacement_cost_{{ $item->id }}"
                                                        class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1"
                                                    >
                                                        Assessed Replacement Cost (RM)
                                                    </label>

                                                    <input
                                                        type="number"
                                                        id="replacement_cost_{{ $item->id }}"
                                                        name="replacement_cost"
                                                        min="0.01"
                                                        max="{{ number_format($purchaseCost, 2, '.', '') }}"
                                                        step="0.01"
                                                        required
                                                        placeholder="Enter replacement cost"
                                                        value="{{ old('replacement_cost') }}"
                                                        class="w-full rounded-lg border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm p-2.5 focus:border-red-500 focus:ring-red-500"
                                                    >
                                                </div>

                                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                                    The replacement cost must be greater than RM0 and cannot exceed RM{{ number_format($purchaseCost, 2) }}.
                                                </p>

                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center justify-center rounded-lg !bg-red-600 px-4 py-2.5 text-xs font-semibold !text-white transition hover:!bg-red-700 shadow-sm"
                                                >
                                                    Mark as Lost
                                                </button>

                                            </form>

                                        @else

                                            <p class="text-xs text-red-600 dark:text-red-400">
                                                Cannot mark this equipment as lost because its original purchase cost has not been recorded.
                                            </p>

                                        @endif

                                    </div>

                                @endif

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                                    No equipment items found.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

        {{-- Remarks --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 mb-6">

            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-3">
                Borrowing Remarks
            </h2>

            <p class="text-sm text-gray-600 dark:text-gray-300 whitespace-pre-line">
                {{ $borrowing->remarks ?: 'No additional remarks provided.' }}
            </p>

        </div>
  
        
        {{-- Review Feedback --}}
        @if (session('success'))
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-700 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Batch Equipment Review --}}
        @if ($borrowing->status === 'pending')

            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 mb-6">

                <div class="mb-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                        Review Equipment Items
                    </h2>

                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Select an approval decision for every equipment item. A rejection reason is required for rejected items.
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.borrowings.review', $borrowing->id) }}"
                    onsubmit="return confirm('Are you sure you want to submit all equipment review decisions?');"
                >
                    @csrf

                    <div class="space-y-5">

                        @foreach ($borrowing->borrowingItems as $item)

                            <div
                                x-data="{ decision: @js(old('decisions.' . $loop->index . '.decision', '')) }"
                                class="rounded-xl border border-gray-200 dark:border-gray-700 p-5"
                            >

                                <input
                                    type="hidden"
                                    name="decisions[{{ $loop->index }}][item_id]"
                                    value="{{ $item->id }}"
                                >

                                {{-- Equipment Information --}}
                                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-5">

                                    <div>
                                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $item->equipment->equipment_name ?? 'Equipment unavailable' }}
                                        </h3>

                                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                            Asset Tag:
                                            {{ $item->equipment->asset_tag ?? 'N/A' }}
                                        </p>

                                        <p class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $item->equipment->brand ?? '' }}
                                            {{ $item->equipment->model ?? '' }}
                                        </p>
                                    </div>

                                    <span class="admin-status-badge admin-status-{{ $item->status }}">
                                        {{ ucwords(str_replace('_', ' ', $item->status)) }}
                                    </span>

                                </div>

                                {{-- Decision Selection --}}
                                <div>
                                    <label
                                        for="decision_{{ $item->id }}"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2"
                                    >
                                        Admin Decision
                                    </label>

                                    <select
                                        id="decision_{{ $item->id }}"
                                        name="decisions[{{ $loop->index }}][decision]"
                                        x-model="decision"
                                        required
                                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="" disabled>
                                            Select a decision
                                        </option>

                                        <option value="approved">
                                            Approve Equipment
                                        </option>

                                        <option value="rejected">
                                            Reject Equipment
                                        </option>
                                    </select>
                                </div>

                                {{-- Rejection Reason --}}
                                <div
                                    x-show="decision === 'rejected'"
                                    x-transition
                                    class="mt-4"
                                >
                                    <label
                                        for="reason_{{ $item->id }}"
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2"
                                    >
                                        Rejection Reason
                                    </label>

                                    <textarea
                                        id="reason_{{ $item->id }}"
                                        name="decisions[{{ $loop->index }}][rejection_reason]"
                                        rows="3"
                                        maxlength="1000"
                                        x-bind:required="decision === 'rejected'"
                                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:border-indigo-500 focus:ring-indigo-500"
                                        placeholder="Explain why this equipment cannot be approved..."
                                    >{{ old('decisions.' . $loop->index . '.rejection_reason') }}</textarea>
                                </div>

                            </div>

                        @endforeach

                    </div>

                    {{-- Submit Review --}}
                    <div class="mt-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Please review all items before submitting.
                        </p>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
                        >
                            Submit Review
                        </button>

                    </div>

                </form>

            </div>

        @endif


    </div>

</div>

@endsection

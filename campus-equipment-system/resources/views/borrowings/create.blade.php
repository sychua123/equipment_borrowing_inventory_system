
@extends('layouts.app')

@section('title', 'Request Equipment')

@section('content')

@php
    $userRole = Auth::user()->role;
    $maxItems = $userRole === 'student' ? 3 : 5;
    $maxDays = $userRole === 'student' ? 7 : 14;
@endphp

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
                Request Equipment
            </h2>

            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Select the equipment you need and submit your borrowing request.
            </p>
        </div>

        <a href="{{ route('borrowings.index') }}"
           class="inline-flex items-center justify-center px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white text-sm font-medium rounded-lg transition">
            My Borrowing Requests
        </a>
    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="p-4 rounded-lg bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">
            {{ session('success') }}
        </div>
    @endif

    {{-- Availability Error --}}
    @if ($availabilityError)
        <div class="p-4 rounded-lg bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300">
            {{ $availabilityError }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="p-4 rounded-lg bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300">
            <p class="font-semibold mb-2">
                Please check the following errors:
            </p>

            <ul class="list-disc list-inside text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Borrowing Rules --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        <div class="p-4 rounded-lg border border-blue-200 bg-blue-50 dark:bg-blue-900/20 dark:border-blue-800">
            <p class="text-sm text-blue-700 dark:text-blue-300">
                Maximum Equipment Items
            </p>

            <p class="mt-1 text-2xl font-bold text-blue-800 dark:text-blue-200">
                {{ $maxItems }} Items
            </p>
        </div>

        <div class="p-4 rounded-lg border border-purple-200 bg-purple-50 dark:bg-purple-900/20 dark:border-purple-800">
            <p class="text-sm text-purple-700 dark:text-purple-300">
                Maximum Borrowing Period
            </p>

            <p class="mt-1 text-2xl font-bold text-purple-800 dark:text-purple-200">
                {{ $maxDays }} Days
            </p>
        </div>

    </div>

    {{-- Borrowing Request Form --}}
    <form method="POST"
          action="{{ route('borrowings.store') }}"
          id="borrowingRequestForm"
          class="space-y-6">

        @csrf

        {{-- Equipment Selection --}}
        <div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">

                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100">
                        Available Equipment
                    </h3>

                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Select up to {{ $maxItems }} equipment items.
                    </p>
                </div>

                <span class="text-sm text-gray-500 dark:text-gray-400">
                    {{ count($equipment) }} available item(s)
                </span>

            </div>

            @if (count($equipment) > 0)

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    @foreach ($equipment as $item)

                        <label class="flex items-start gap-3 p-4 border border-gray-200 dark:border-gray-700 rounded-lg hover:border-blue-400 dark:hover:border-blue-500 cursor-pointer transition">

                            <input
                                type="checkbox"
                                name="equipment_ids[]"
                                value="{{ $item['equipmentID'] }}"
                                @checked(in_array($item['equipmentID'], old('equipment_ids', [])))
                                class="equipment-checkbox mt-1 rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                            >

                            <div class="flex-1 min-w-0">

                                <p class="font-semibold text-gray-800 dark:text-gray-100">
                                    {{ $item['name'] ?? 'Unnamed Equipment' }}
                                </p>

                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Asset Tag:
                                    {{ $item['assetTag'] ?? 'N/A' }}
                                </p>

                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    Category:
                                    {{ $item['category'] ?? 'N/A' }}
                                </p>

                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    Location:
                                    {{ $item['location'] ?? 'N/A' }}
                                </p>

                                <span class="inline-flex mt-2 px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300">
                                    Available
                                </span>

                            </div>

                        </label>

                    @endforeach

                </div>

            @else

                <div class="p-8 text-center border border-dashed border-gray-300 dark:border-gray-700 rounded-lg">

                    <p class="text-gray-600 dark:text-gray-300 font-medium">
                        No equipment is currently available.
                    </p>

                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Please check again later.
                    </p>

                </div>

            @endif

            <p id="equipmentSelectionMessage"
               class="mt-2 text-sm text-red-600 hidden">
                You have reached your maximum equipment selection limit.
            </p>

            @error('equipment_ids')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror

        </div>

        {{-- Borrowing Dates --}}
        <div class="border-t border-gray-200 dark:border-gray-700 pt-6">

            <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-4">
                Borrowing Period
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                {{-- Requested Borrow Date --}}
                <div>

                    <label for="requested_borrow_date"
                           class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Requested Borrow Date
                    </label>

                    <input
                        type="date"
                        id="requested_borrow_date"
                        name="requested_borrow_date"
                        min="{{ now()->toDateString() }}"
                        value="{{ old('requested_borrow_date') }}"
                        required
                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >

                    @error('requested_borrow_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                </div>

                {{-- Expected Return Date --}}
                <div>

                    <label for="expected_return_date"
                           class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Expected Return Date
                    </label>

                    <input
                        type="date"
                        id="expected_return_date"
                        name="expected_return_date"
                        min="{{ old('requested_borrow_date', now()->toDateString()) }}"
                        max="{{ old('requested_borrow_date')
                            ? \Carbon\Carbon::parse(old('requested_borrow_date'))->addDays($maxDays)->toDateString()
                            : now()->addDays($maxDays)->toDateString() }}"
                        value="{{ old('expected_return_date') }}"
                        required
                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >

                    @error('expected_return_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                </div>

            </div>

            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                Your borrowing period must not exceed {{ $maxDays }} days.
                The requested borrowing date is subject to administrator approval.
            </p>

            <p id="dateLimitMessage"
               class="mt-2 text-sm text-blue-600 dark:text-blue-400">
                Please select your requested borrowing date first.
            </p>

        </div>

        {{-- Remarks --}}
        <div class="border-t border-gray-200 dark:border-gray-700 pt-6">

            <label for="remarks"
                   class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                Remarks (Optional)
            </label>

            <textarea
                id="remarks"
                name="remarks"
                rows="3"
                maxlength="1000"
                placeholder="Enter the purpose of borrowing or any additional information..."
                class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500"
            >{{ old('remarks') }}</textarea>

            @error('remarks')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror

        </div>

        {{-- Submit Buttons --}}
        <div class="flex flex-col sm:flex-row justify-end gap-3 border-t border-gray-200 dark:border-gray-700 pt-6">

            <a href="{{ route('borrowings.index') }}"
               class="inline-flex justify-center px-5 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                Cancel
            </a>

            {{-- Submit button is always visible --}}
            <button
                type="submit"
                id="submitBorrowingButton"
                class="inline-flex justify-center px-5 py-2.5 rounded-lg text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition"
            >
                Submit Borrowing Request
            </button>

        </div>

    </form>

</div>

{{-- JavaScript --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    const borrowDate = document.getElementById('requested_borrow_date');
    const returnDate = document.getElementById('expected_return_date');

    const checkboxes = document.querySelectorAll('.equipment-checkbox');
    const selectionMessage = document.getElementById('equipmentSelectionMessage');
    const dateLimitMessage = document.getElementById('dateLimitMessage');

    const maxItems = @json($maxItems);
    const maxDays = @json($maxDays);

    // Convert a date to YYYY-MM-DD.
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    // Update the permitted expected return date.
    function updateReturnDateLimit() {

        if (!borrowDate.value) {
            returnDate.value = '';
            returnDate.removeAttribute('min');
            returnDate.removeAttribute('max');

            dateLimitMessage.textContent =
                'Please select your requested borrowing date first.';

            return;
        }

        const startDate = new Date(borrowDate.value + 'T00:00:00');

        const latestDate = new Date(startDate);
        latestDate.setDate(latestDate.getDate() + maxDays);

        const minimumDate = borrowDate.value;
        const maximumDate = formatDate(latestDate);

        returnDate.min = minimumDate;
        returnDate.max = maximumDate;

        dateLimitMessage.textContent =
            `You may return the equipment between ${minimumDate} and ${maximumDate} (maximum ${maxDays} days).`;

        // Clear an invalid return date.
        if (
            returnDate.value &&
            (
                returnDate.value < minimumDate ||
                returnDate.value > maximumDate
            )
        ) {
            returnDate.value = '';
        }
    }

    // Update date restrictions when the requested date changes.
    borrowDate.addEventListener('change', updateReturnDateLimit);

    // Limit the number of selected equipment items.
    function updateEquipmentSelection() {

        const selected = document.querySelectorAll(
            '.equipment-checkbox:checked'
        );

        const selectedCount = selected.length;

        checkboxes.forEach(function (checkbox) {

            if (!checkbox.checked) {
                checkbox.disabled = selectedCount >= maxItems;
            } else {
                checkbox.disabled = false;
            }

        });

        if (selectedCount >= maxItems) {
            selectionMessage.textContent =
                `You can only select a maximum of ${maxItems} equipment items.`;

            selectionMessage.classList.remove('hidden');
        } else {
            selectionMessage.classList.add('hidden');
        }
    }

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateEquipmentSelection);
    });

    // Initial page setup.
    updateReturnDateLimit();
    updateEquipmentSelection();

});
</script>

@endsection
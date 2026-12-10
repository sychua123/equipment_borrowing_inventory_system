@extends('layouts.app')

@section('title', 'Request Equipment')

@section('content')

@php
    $userRole = Auth::user()->role;
    $maxItems = $userRole === 'student' ? 3 : 5;
    $maxDays = $userRole === 'student' ? 7 : 14;
    $selectedEquipment = array_map('strval', (array) old('equipment_ids', []));
@endphp

<div class="borrowing-page">

    {{-- Page Header --}}
    <div class="borrowing-header">
        <div>
            <h2 class="borrowing-title">Request Equipment</h2>

            <p class="borrowing-subtitle">
                Browse available equipment and submit your borrowing request.
            </p>
        </div>

        <a href="{{ route('borrowings.index') }}"
           class="borrowing-button borrowing-button-secondary">
            My Borrowing Requests
        </a>
    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="borrowing-alert borrowing-alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Availability Error --}}
    @if ($availabilityError)
        <div class="borrowing-alert borrowing-alert-error">
            {{ $availabilityError }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="borrowing-alert borrowing-alert-error">
            <strong>Please correct the following errors:</strong>

            <ul class="borrowing-error-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Borrowing Rules --}}
    <div class="borrowing-rules">

        <div class="borrowing-rule-card">
            <div class="borrowing-rule-icon">
                <span>▣</span>
            </div>

            <div>
                <p class="borrowing-rule-label">
                    Maximum Equipment Items
                </p>

                <p class="borrowing-rule-value">
                    {{ $maxItems }} Items
                </p>
            </div>
        </div>

        <div class="borrowing-rule-card">
            <div class="borrowing-rule-icon">
                <span>◷</span>
            </div>

            <div>
                <p class="borrowing-rule-label">
                    Maximum Borrowing Period
                </p>

                <p class="borrowing-rule-value">
                    {{ $maxDays }} Days
                </p>
            </div>
        </div>

    </div>

    {{-- Borrowing Request Form --}}
    <form
        method="POST"
        action="{{ route('borrowings.store') }}"
        id="borrowingRequestForm"
        class="borrowing-form-card"
    >
        @csrf

        {{-- Section 1: Equipment Selection --}}
        <section class="borrowing-section">

            <div class="borrowing-section-heading">
                <div>
                    <h3 class="borrowing-section-title">
                        Select Equipment
                    </h3>

                    <p class="borrowing-section-description">
                        Choose the equipment you want to borrow.
                        You can select up to {{ $maxItems }} items.
                    </p>
                </div>

                <span class="borrowing-count">
                    {{ count($equipment) }} Available
                </span>
            </div>

            @if (count($equipment) > 0)

                <div class="borrowing-equipment-grid">

                    @foreach ($equipment as $item)

                        <label
                            class="borrowing-equipment-card"
                            data-equipment-card
                        >

                            <input
                                type="checkbox"
                                name="equipment_ids[]"
                                value="{{ $item['equipmentID'] }}"
                                class="borrowing-equipment-checkbox"
                                @if (in_array((string) $item['equipmentID'], $selectedEquipment, true))
                                    checked
                                @endif
                            >

                            <div class="borrowing-equipment-details">

                                <p class="borrowing-equipment-name">
                                    {{ $item['name'] ?? 'Unnamed Equipment' }}
                                </p>

                                <div class="borrowing-equipment-meta">
                                    <div>
                                        Asset Tag:
                                        {{ $item['assetTag'] ?? 'N/A' }}
                                    </div>

                                    <div>
                                        Category:
                                        {{ $item['category'] ?? 'N/A' }}
                                    </div>

                                    <div>
                                        Location:
                                        {{ $item['location'] ?? 'N/A' }}
                                    </div>
                                </div>

                                <span class="borrowing-available-label">
                                    <span>●</span>
                                    Available
                                </span>

                            </div>

                        </label>

                    @endforeach

                </div>

                <p
                    id="equipmentSelectionMessage"
                    class="borrowing-selection-message"
                    hidden
                ></p>

            @else

                <div class="borrowing-empty-state">
                    <p class="borrowing-empty-title">
                        No Equipment Available
                    </p>

                    <p class="borrowing-empty-description">
                        There is currently no available equipment.
                        Please check again later.
                    </p>
                </div>

            @endif

            @error('equipment_ids')
                <p class="borrowing-error-text">{{ $message }}</p>
            @enderror

            @error('equipment_ids.*')
                <p class="borrowing-error-text">{{ $message }}</p>
            @enderror

        </section>

        {{-- Section 2: Borrowing Period --}}
        <section class="borrowing-section">

            <div class="borrowing-section-heading">
                <div>
                    <h3 class="borrowing-section-title">
                        Borrowing Period
                    </h3>

                    <p class="borrowing-section-description">
                        Select when you need the equipment and when you plan to return it.
                    </p>
                </div>
            </div>

            <div class="borrowing-field-grid">

                {{-- Requested Borrow Date --}}
                <div class="borrowing-field">

                    <label
                        for="requested_borrow_date"
                        class="borrowing-label"
                    >
                        Requested Borrow Date
                        <span class="borrowing-required">*</span>
                    </label>

                    <input
                        type="date"
                        id="requested_borrow_date"
                        name="requested_borrow_date"
                        min="{{ now()->toDateString() }}"
                        value="{{ old('requested_borrow_date') }}"
                        required
                        class="borrowing-input"
                    >

                    @error('requested_borrow_date')
                        <p class="borrowing-error-text">{{ $message }}</p>
                    @enderror

                </div>

                {{-- Expected Return Date --}}
                <div class="borrowing-field">

                    <label
                        for="expected_return_date"
                        class="borrowing-label"
                    >
                        Expected Return Date
                        <span class="borrowing-required">*</span>
                    </label>

                    <input
                        type="date"
                        id="expected_return_date"
                        name="expected_return_date"
                        min="{{ old('requested_borrow_date', now()->toDateString()) }}"
                        value="{{ old('expected_return_date') }}"
                        required
                        class="borrowing-input"
                    >

                    @error('expected_return_date')
                        <p class="borrowing-error-text">{{ $message }}</p>
                    @enderror

                </div>

            </div>

            <p class="borrowing-help-text">
                Your maximum borrowing period is {{ $maxDays }} days.
                Your requested borrowing date is subject to administrator approval.
            </p>

            <div
                id="dateLimitMessage"
                class="borrowing-date-message"
                aria-live="polite"
            >
                Select your requested borrowing date to see the permitted return date.
            </div>

        </section>

        {{-- Section 3: Remarks --}}
        <section class="borrowing-section">

            <div class="borrowing-section-heading">
                <div>
                    <h3 class="borrowing-section-title">
                        Additional Information
                    </h3>

                    <p class="borrowing-section-description">
                        Provide the purpose of borrowing or any special requirements.
                    </p>
                </div>
            </div>

            <div class="borrowing-field">

                <label for="remarks" class="borrowing-label">
                    Remarks (Optional)
                </label>

                <textarea
                    id="remarks"
                    name="remarks"
                    rows="4"
                    maxlength="1000"
                    placeholder="Explain why you need this equipment..."
                    class="borrowing-textarea"
                >{{ old('remarks') }}</textarea>

                @error('remarks')
                    <p class="borrowing-error-text">{{ $message }}</p>
                @enderror

                <p class="borrowing-help-text">
                    Maximum 1000 characters.
                </p>

            </div>

        </section>

        {{-- Form Actions --}}
        <div class="borrowing-actions">

            <a
                href="{{ route('borrowings.index') }}"
                class="borrowing-button borrowing-button-secondary borrowing-cancel"
            >
                Cancel
            </a>

            <button
                type="submit"
                id="submitBorrowingButton"
                class="borrowing-button borrowing-button-primary borrowing-submit"
            >
                Submit Borrowing Request
            </button>

        </div>

    </form>

</div>

{{-- Page JavaScript --}}
<script>
document.addEventListener('DOMContentLoaded', function () {

    const borrowDate = document.getElementById('requested_borrow_date');
    const returnDate = document.getElementById('expected_return_date');

    const checkboxes = document.querySelectorAll(
        '.borrowing-equipment-checkbox'
    );

    const selectionMessage = document.getElementById(
        'equipmentSelectionMessage'
    );

    const dateLimitMessage = document.getElementById(
        'dateLimitMessage'
    );

    const maxItems = @json($maxItems);
    const maxDays = @json($maxDays);

    // Format date as YYYY-MM-DD.
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    // Update the permitted return date.
    function updateReturnDateLimit() {

        if (!borrowDate.value) {
            returnDate.value = '';
            returnDate.removeAttribute('min');
            returnDate.removeAttribute('max');

            dateLimitMessage.textContent =
                'Select your requested borrowing date to see the permitted return date.';

            return;
        }

        const startDate = new Date(
            borrowDate.value + 'T00:00:00'
        );

        const latestDate = new Date(startDate);

        latestDate.setDate(
            latestDate.getDate() + maxDays
        );

        const minimumDate = borrowDate.value;
        const maximumDate = formatDate(latestDate);

        returnDate.min = minimumDate;
        returnDate.max = maximumDate;

        dateLimitMessage.textContent =
            `You may select a return date from ${minimumDate} to ${maximumDate}. Maximum ${maxDays} days.`;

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

    // Update equipment card appearance and selection limit.
    function updateEquipmentSelection() {

        const selectedCount = document.querySelectorAll(
            '.borrowing-equipment-checkbox:checked'
        ).length;

        checkboxes.forEach(function (checkbox) {

            const card = checkbox.closest(
                '[data-equipment-card]'
            );

            if (card) {
                card.classList.toggle(
                    'is-selected',
                    checkbox.checked
                );
            }

            if (!checkbox.checked) {
                checkbox.disabled = selectedCount >= maxItems;
            } else {
                checkbox.disabled = false;
            }

        });

        if (selectionMessage) {
            if (selectedCount >= maxItems) {
                selectionMessage.textContent =
                    `You have reached the maximum limit of ${maxItems} equipment items.`;

                selectionMessage.hidden = false;
            } else {
                selectionMessage.hidden = true;
            }
        }
    }

    // Listen for date changes.
    borrowDate.addEventListener(
        'change',
        updateReturnDateLimit
    );

    // Listen for equipment selection changes.
    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener(
            'change',
            updateEquipmentSelection
        );
    });

    // Initial setup.
    updateReturnDateLimit();
    updateEquipmentSelection();

});
</script>

@endsection

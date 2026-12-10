@extends('layouts.app')

@section('title', 'Damage Report Details')

@section('content')
<div class="max-w-4xl space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
                Damage Report Details
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Report ID: {{ $damageReport->public_id ?? $damageReport->id }}
            </p>
        </div>

        <a href="{{ route('damage-reports.index') }}"
           class="px-4 py-2 border rounded-lg text-center">
            Back to Reports
        </a>
    </div>

    @if (session('success'))
        <div class="p-4 bg-green-100 text-green-800 rounded-lg">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg space-y-4">
        <h2 class="text-lg font-semibold">Equipment Information</h2>

        <div>
            <p class="text-sm text-gray-500">Equipment Name</p>
            <p class="font-medium">
                {{ $damageReport->equipment?->equipment_name ?? 'Unknown' }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">Asset Tag</p>
            <p class="font-medium">
                {{ $damageReport->equipment?->asset_tag ?? '-' }}
            </p>
        </div>
    </div>

    <div class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg space-y-4">
        <h2 class="text-lg font-semibold">Incident Information</h2>

        <div>
            <p class="text-sm text-gray-500">Incident Type</p>
            <p class="font-medium">
                {{ ucwords(str_replace('_', ' ', $damageReport->incident_type)) }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">Description</p>
            <p class="whitespace-pre-line">
                {{ $damageReport->description }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500 mb-2">Evidence Image</p>

            @if ($evidenceUrl)
                <a href="{{ $evidenceUrl }}"
                   target="_blank"
                   rel="noopener noreferrer">
                    <img src="{{ $evidenceUrl }}"
                         alt="Damage report evidence"
                         class="max-w-md w-full rounded-lg border border-gray-300 shadow-sm">
                </a>
            @else
                <p class="text-gray-500">No evidence image uploaded.</p>
            @endif
        </div>
    </div>

    <div class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg space-y-4">
        <h2 class="text-lg font-semibold">Report Information</h2>

        <div>
            <p class="text-sm text-gray-500">Reported By</p>
            <p class="font-medium">
                {{ $damageReport->reportedBy?->name ?? 'Unknown' }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">Report Date</p>
            <p class="font-medium">
                {{ $damageReport->report_date?->format('d M Y, h:i A') ?? '-' }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">Current Status</p>
            <p class="font-medium">
                {{ ucwords(str_replace('_', ' ', $damageReport->status)) }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">Assessment Amount</p>
            <p class="font-medium">
                {{ $damageReport->assessment_amount !== null
                    ? 'RM ' . number_format((float) $damageReport->assessment_amount, 2)
                    : 'Not assessed yet' }}
            </p>
        </div>

        <div>
            <p class="text-sm text-gray-500">Assessed By</p>
            <p class="font-medium">
                {{ $damageReport->assessedBy?->name ?? 'Not assessed yet' }}
            </p>
        </div>
    </div>

    <div class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg">
        <h2 class="text-lg font-semibold mb-3">Related Maintenance Records</h2>

        @forelse ($damageReport->maintenanceRecords as $record)
            <div class="border-b dark:border-gray-600 py-3">
                <p class="font-medium">
                    {{ ucfirst($record->maintenance_type) }} Maintenance
                </p>

                <p class="text-sm text-gray-500">
                    Status: {{ ucwords(str_replace('_', ' ', $record->status)) }}
                </p>
            </div>
        @empty
            <p class="text-sm text-gray-500">
                No maintenance records have been created for this report.
            </p>
        @endforelse
    </div>

</div>
@endsection

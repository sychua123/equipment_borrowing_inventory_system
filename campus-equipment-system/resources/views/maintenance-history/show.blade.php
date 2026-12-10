@extends('layouts.app')

@section('title', 'Equipment Maintenance History')

@section('content')
<div class="space-y-6">

    {{-- Page heading --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
                Maintenance History
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                View all previous maintenance activities for this equipment.
            </p>
        </div>

        <a href="{{ route('maintenance-records.index') }}"
           class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Back to Maintenance Records
        </a>
    </div>

    {{-- Equipment information --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
        <h2 class="mb-4 text-lg font-semibold text-gray-900 dark:text-gray-100">
            Equipment Information
        </h2>

        <dl class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-sm text-gray-500">Equipment Name</dt>
                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                    {{ $equipment->equipment_name }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Asset Tag</dt>
                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                    {{ $equipment->asset_tag }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Equipment Status</dt>
                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                    {{ ucwords(str_replace('_', ' ', $equipment->status)) }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Brand</dt>
                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                    {{ $equipment->brand ?: 'N/A' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Model</dt>
                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                    {{ $equipment->model ?: 'N/A' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Serial Number</dt>
                <dd class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                    {{ $equipment->serial_number ?: 'N/A' }}
                </dd>
            </div>
        </dl>
    </div>

    {{-- Summary --}}
    <div class="grid gap-4 sm:grid-cols-3">

        <div class="rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm font-medium text-gray-500">
                Total Maintenance Records
            </p>

            <p class="mt-2 text-3xl font-bold text-gray-900 dark:text-gray-100">
                {{ $maintenanceRecords->count() }}
            </p>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm font-medium text-gray-500">
                Completed Records
            </p>

            <p class="mt-2 text-3xl font-bold text-green-600">
                {{ $completedCount }}
            </p>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm font-medium text-gray-500">
                Total Repair Cost
            </p>

            <p class="mt-2 text-3xl font-bold text-gray-900 dark:text-gray-100">
                RM {{ number_format($totalRepairCost, 2) }}
            </p>
        </div>

    </div>

    {{-- Maintenance history --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">

        <div class="mb-5">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                Maintenance Activities
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Activities are displayed from the latest to the oldest.
            </p>
        </div>

        @forelse ($maintenanceRecords as $record)

            <div class="mb-5 rounded-lg border border-gray-200 p-5 last:mb-0 dark:border-gray-700">

                {{-- Record heading --}}
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">

                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">
                            Maintenance Record #{{ $record->id }}
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            {{ ucfirst($record->maintenance_type) }} Maintenance
                        </p>
                    </div>

                    <span class="inline-flex w-fit rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                        {{ ucwords(str_replace('_', ' ', $record->status)) }}
                    </span>

                </div>

                {{-- Description --}}
                <div class="mt-4">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                        Maintenance Description
                    </h4>

                    <p class="mt-1 whitespace-pre-line text-sm text-gray-600 dark:text-gray-400">
                        {{ $record->maintenance_description }}
                    </p>
                </div>

                {{-- Dates and requester --}}
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

                    <div>
                        <p class="text-xs text-gray-500">Requested By</p>
                        <p class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-200">
                            {{ $record->requestedBy?->name ?? 'N/A' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Start Date</p>
                        <p class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-200">
                            {{ $record->start_date?->format('d M Y, h:i A') ?? 'Not started' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-gray-500">Completion Date</p>
                        <p class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-200">
                            {{ $record->completion_date?->format('d M Y, h:i A') ?? 'Not completed' }}
                        </p>
                    </div>

                </div>

                {{-- Related damage report --}}
                @if ($record->damageReport)
                    <div class="mt-4">
                        <p class="text-xs text-gray-500">Related Damage Report</p>

                        <a href="{{ route('damage-reports.show', $record->damageReport) }}"
                           class="mt-1 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            View Damage Report #{{ $record->damageReport->id }}
                        </a>
                    </div>
                @endif

                {{-- Related schedule --}}
                @if ($record->maintenanceSchedule)
                    <div class="mt-4">
                        <p class="text-xs text-gray-500">Maintenance Schedule</p>

                        <a href="{{ route('maintenance-schedules.show', $record->maintenanceSchedule) }}"
                           class="mt-1 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            {{ $record->maintenanceSchedule->schedule_name }}
                        </a>
                    </div>
                @endif

                {{-- Remarks --}}
                @if ($record->remarks)
                    <div class="mt-4">
                        <p class="text-xs font-semibold text-gray-500">Remarks</p>

                        <p class="mt-1 whitespace-pre-line text-sm text-gray-600 dark:text-gray-400">
                            {{ $record->remarks }}
                        </p>
                    </div>
                @endif

                {{-- Repair details --}}
                @if ($record->repairRecords->isNotEmpty())
                    <div class="mt-5 border-t border-gray-200 pt-4 dark:border-gray-700">

                        <h4 class="mb-3 text-sm font-semibold text-gray-800 dark:text-gray-200">
                            Repair Details
                        </h4>

                        <div class="space-y-4">
                            @foreach ($record->repairRecords as $repair)

                                <div class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50">

                                    <p class="whitespace-pre-line text-sm font-medium text-gray-800 dark:text-gray-200">
                                        {{ $repair->repair_description }}
                                    </p>

                                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">

                                        <div>
                                            <p class="text-xs text-gray-500">Repair Cost</p>
                                            <p class="mt-1 text-sm font-semibold text-gray-800 dark:text-gray-200">
                                                RM {{ number_format((float) $repair->repair_cost, 2) }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs text-gray-500">Repair Outcome</p>
                                            <p class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-200">
                                                {{ ucfirst($repair->repair_outcome) }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs text-gray-500">Performed By</p>
                                            <p class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-200">
                                                {{ $repair->performedBy?->name ?? 'N/A' }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs text-gray-500">Repair Start</p>
                                            <p class="mt-1 text-sm text-gray-800 dark:text-gray-200">
                                                {{ $repair->start_date?->format('d M Y, h:i A') ?? 'N/A' }}
                                            </p>
                                        </div>

                                        <div>
                                            <p class="text-xs text-gray-500">Repair Completion</p>
                                            <p class="mt-1 text-sm text-gray-800 dark:text-gray-200">
                                                {{ $repair->completion_date?->format('d M Y, h:i A') ?? 'N/A' }}
                                            </p>
                                        </div>

                                    </div>

                                    @if ($repair->remarks)
                                        <div class="mt-3">
                                            <p class="text-xs text-gray-500">Repair Remarks</p>
                                            <p class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300">
                                                {{ $repair->remarks }}
                                            </p>
                                        </div>
                                    @endif

                                </div>

                            @endforeach
                        </div>
                    </div>
                @endif

            </div>

        @empty
            <div class="py-10 text-center">
                <p class="font-medium text-gray-700 dark:text-gray-300">
                    No maintenance history found.
                </p>

                <p class="mt-1 text-sm text-gray-500">
                    No maintenance activities have been recorded for this equipment yet.
                </p>
            </div>
        @endforelse

    </div>

</div>
@endsection

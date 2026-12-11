@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Maintenance Schedule Details</h1>
            <p class="mt-1 text-sm text-gray-600">
                Schedule #{{ $maintenanceSchedule->id }}
            </p>
        </div>

        <div class="flex gap-2">
            <a href="{{ route('maintenance-schedules.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Back
            </a>

            <a href="{{ route('maintenance-schedules.edit', $maintenanceSchedule) }}"
               style="color: #FFFFFF !important;"
               class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold hover:bg-blue-700">
                Edit Schedule
            </a>

            <a href="{{ route('equipment.maintenance-history', $maintenanceSchedule->equipment) }}"
               style="color: #FFFFFF !important;"
               class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold hover:bg-indigo-700">
                View Equipment Maintenance History
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="rounded-lg border border-gray-200 bg-white p-6">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-gray-900">
                {{ $maintenanceSchedule->schedule_name }}
            </h2>

            <span class="rounded-full px-3 py-1 text-xs font-semibold
                {{ $maintenanceSchedule->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                {{ ucfirst($maintenanceSchedule->status) }}
            </span>
        </div>

        <dl class="mt-5 grid gap-5 sm:grid-cols-2">

            <div>
                <dt class="text-sm text-gray-500">Equipment</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceSchedule->equipment?->equipment_name ?? 'N/A' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Asset Tag</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceSchedule->equipment?->asset_tag ?? 'N/A' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Maintenance Interval</dt>
                <dd class="font-medium text-gray-900">
                    Every {{ $maintenanceSchedule->interval_months }} month(s)
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Last Maintenance Date</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceSchedule->last_maintenance_date?->format('d M Y') ?? 'Not recorded' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Next Maintenance Date</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceSchedule->next_maintenance_date->format('d M Y') }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Created By</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceSchedule->createdBy?->name ?? 'N/A' }}
                </dd>
            </div>

        </dl>

        @if ($maintenanceSchedule->description)
            <div class="mt-5 border-t border-gray-200 pt-4">
                <h3 class="mb-2 text-sm font-semibold text-gray-700">Description</h3>
                <p class="whitespace-pre-line text-sm text-gray-700">
                    {{ $maintenanceSchedule->description }}
                </p>
            </div>
        @endif
    </div>

    {{-- Activate or deactivate schedule --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6">
        <h2 class="text-lg font-semibold text-gray-900">Schedule Status</h2>

        <p class="mt-1 text-sm text-gray-600">
            An inactive schedule cannot be selected when creating new preventive maintenance records.
        </p>

        <form method="POST"
              action="{{ route('maintenance-schedules.status', $maintenanceSchedule) }}"
              class="mt-4">
            @csrf
            @method('PATCH')

            @if ($maintenanceSchedule->status === 'active')
                <input type="hidden" name="status" value="inactive">

                <button type="submit"
                        onclick="return confirm('Are you sure you want to deactivate this schedule?')"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                    Deactivate Schedule
                </button>
            @else
                <input type="hidden" name="status" value="active">

                <button type="submit"
                        onclick="return confirm('Are you sure you want to activate this schedule?')"
                        class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                    Activate Schedule
                </button>
            @endif
        </form>
    </div>

    {{-- Related maintenance records --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold text-gray-900">
            Maintenance History
        </h2>

        @if ($maintenanceSchedule->maintenanceRecords->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Record ID
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Description
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Status
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">
                        @foreach ($maintenanceSchedule->maintenanceRecords as $record)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-700">
                                    #{{ $record->id }}
                                </td>

                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ $record->maintenance_description }}
                                </td>

                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ ucwords(str_replace('_', ' ', $record->status)) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-sm text-gray-500">
                No maintenance records have been created using this schedule yet.
            </p>
        @endif
    </div>

</div>
@endsection

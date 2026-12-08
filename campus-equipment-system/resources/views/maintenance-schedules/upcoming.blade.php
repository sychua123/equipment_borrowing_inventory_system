@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Upcoming Maintenance
            </h1>
            <p class="mt-1 text-sm text-gray-600">
                Monitor overdue maintenance and maintenance due within the next 30 days.
            </p>
        </div>

        <a href="{{ route('maintenance-schedules.index') }}"
           class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            All Schedules
        </a>
    </div>

    {{-- Summary --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-lg border border-red-200 bg-red-50 p-5">
            <p class="text-sm font-medium text-red-700">Overdue Maintenance</p>
            <p class="mt-2 text-3xl font-bold text-red-800">
                {{ $overdueSchedules->count() }}
            </p>
        </div>

        <div class="rounded-lg border border-amber-200 bg-amber-50 p-5">
            <p class="text-sm font-medium text-amber-700">Due Within 30 Days</p>
            <p class="mt-2 text-3xl font-bold text-amber-800">
                {{ $dueSoonSchedules->count() }}
            </p>
        </div>
    </div>

    {{-- Overdue schedules --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold text-gray-900">
            Overdue Maintenance
        </h2>

        @if ($overdueSchedules->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Schedule
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Equipment
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Due Date
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">
                        @foreach ($overdueSchedules as $schedule)
                            <tr>
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                    {{ $schedule->schedule_name }}
                                </td>

                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ $schedule->equipment?->equipment_name ?? 'N/A' }}
                                    <div class="text-xs text-gray-500">
                                        {{ $schedule->equipment?->asset_tag ?? 'N/A' }}
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-sm font-semibold text-red-600">
                                    {{ $schedule->next_maintenance_date->format('d M Y') }}
                                </td>

                                <td class="px-4 py-3 text-sm">
                                    <a href="{{ route('maintenance-schedules.show', $schedule) }}"
                                       class="font-semibold text-blue-600 hover:text-blue-800">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-sm text-gray-500">
                There are currently no overdue maintenance schedules.
            </p>
        @endif
    </div>

    {{-- Due soon schedules --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold text-gray-900">
            Due Within 30 Days
        </h2>

        @if ($dueSoonSchedules->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Schedule
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Equipment
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Due Date
                            </th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-200">
                        @foreach ($dueSoonSchedules as $schedule)
                            <tr>
                                <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                    {{ $schedule->schedule_name }}
                                </td>

                                <td class="px-4 py-3 text-sm text-gray-700">
                                    {{ $schedule->equipment?->equipment_name ?? 'N/A' }}
                                    <div class="text-xs text-gray-500">
                                        {{ $schedule->equipment?->asset_tag ?? 'N/A' }}
                                    </div>
                                </td>

                                <td class="px-4 py-3 text-sm font-semibold text-amber-600">
                                    {{ $schedule->next_maintenance_date->format('d M Y') }}
                                </td>

                                <td class="px-4 py-3 text-sm">
                                    <a href="{{ route('maintenance-schedules.show', $schedule) }}"
                                       class="font-semibold text-blue-600 hover:text-blue-800">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-sm text-gray-500">
                There are currently no maintenance schedules due within the next 30 days.
            </p>
        @endif
    </div>

</div>
@endsection

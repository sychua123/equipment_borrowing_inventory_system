@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Maintenance Schedules</h1>
            <p class="mt-1 text-sm text-gray-600">
                Manage recurring preventive maintenance schedules.
            </p>
        </div>

        <a href="{{ route('maintenance-schedules.create') }}"
           class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700" style="color: #ffffff !important;">
            Create Schedule
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Schedule</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Equipment</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Interval</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Next Maintenance</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">Action</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 bg-white">
                @forelse ($maintenanceSchedules as $schedule)
                    @php
                        $nextDate = $schedule->next_maintenance_date;
                        $isOverdue = $schedule->status === 'active'
                            && $nextDate->lt(today());
                        $isUpcoming = $schedule->status === 'active'
                            && !$isOverdue
                            && $nextDate->lte(today()->addDays(30));
                    @endphp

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

                        <td class="px-4 py-3 text-sm text-gray-700">
                            Every {{ $schedule->interval_months }} month(s)
                        </td>

                        <td class="px-4 py-3 text-sm text-gray-700">
                            {{ $nextDate->format('d M Y') }}

                            @if ($isOverdue)
                                <div class="mt-1 text-xs font-semibold text-red-600">Overdue</div>
                            @elseif ($isUpcoming)
                                <div class="mt-1 text-xs font-semibold text-amber-600">Due within 30 days</div>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-sm">
                            <span class="rounded-full px-3 py-1 text-xs font-semibold
                                {{ $schedule->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                {{ ucfirst($schedule->status) }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-sm">
                            <a href="{{ route('maintenance-schedules.show', $schedule) }}"
                               class="font-semibold text-blue-600 hover:text-blue-800">
                                View Details
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">
                            No maintenance schedules found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $maintenanceSchedules->links() }}

</div>
@endsection

@extends('layouts.app')

@section('content')

<style>
    .schedule-filter-form {
        display: grid;
        grid-template-columns: minmax(250px, 1fr) 180px auto auto;
        align-items: end;
        gap: 12px;
        width: 100%;
    }

    .schedule-filter-form .filter-field {
        min-width: 0;
    }

    .schedule-filter-form input,
    .schedule-filter-form select {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    .schedule-filter-form button,
    .schedule-filter-form a {
        height: 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
        box-sizing: border-box;
    }

    @media (max-width: 900px) {
        .schedule-filter-form {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="space-y-6">

    {{-- Page heading --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Maintenance Schedules
            </h1>

            <p class="mt-1 text-sm text-gray-600">
                Manage recurring preventive maintenance schedules.
            </p>
        </div>

        <a href="{{ route('maintenance-schedules.create') }}"
           style="background-color: #2563eb !important; color: white !important;"
           class="rounded-lg px-4 py-2 text-sm font-semibold hover:bg-blue-700">
            Create Schedule
        </a>
    </div>

    {{-- Success message --}}
    @if (session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    {{-- Search and filters --}}
    <form method="GET"
          action="{{ route('maintenance-schedules.index') }}"
          class="schedule-filter-form">

        {{-- Search --}}
        <div class="filter-field">
            <label for="search"
                   class="mb-2 block text-sm font-medium text-gray-700">
                Search
            </label>

            <input type="text"
                   id="search"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search schedule, equipment, asset tag..."
                   class="rounded-lg border border-gray-300 px-3 py-2">
        </div>

        {{-- Status --}}
        <div class="filter-field">
            <label for="status"
                   class="mb-2 block text-sm font-medium text-gray-700">
                Status
            </label>

            <select id="status"
                    name="status"
                    class="rounded-lg border border-gray-300 px-3 py-2">
                <option value="">All Statuses</option>

                <option value="active"
                    @selected(request('status') === 'active')>
                    Active
                </option>

                <option value="inactive"
                    @selected(request('status') === 'inactive')>
                    Inactive
                </option>
            </select>
        </div>

        {{-- Apply Filter --}}
        <button type="submit"
                style="background-color: #2563eb !important; color: white !important;"
                class="rounded-lg px-4 text-sm font-semibold hover:bg-blue-700">
            Apply Filter
        </button>

        {{-- Reset --}}
        <a href="{{ route('maintenance-schedules.index') }}"
           class="rounded-lg border border-gray-300 px-4 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Reset
        </a>

    </form>

    {{-- Sorting links --}}
    @php
        $sortLink = function ($column) use ($sort, $direction) {
            $newDirection = ($sort === $column && $direction === 'asc')
                ? 'desc'
                : 'asc';

            return request()->fullUrlWithQuery([
                'sort' => $column,
                'direction' => $newDirection,
                'page' => 1,
            ]);
        };

        $sortArrow = function ($column) use ($sort, $direction) {
            if ($sort !== $column) {
                return '↕';
            }

            return $direction === 'asc' ? '↑' : '↓';
        };
    @endphp

    {{-- Maintenance schedules table --}}
    <div class="overflow-x-auto rounded-lg border border-gray-200">

        <table class="min-w-full divide-y divide-gray-200">

            <thead class="bg-gray-50">
                <tr>

                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">
                        <a href="{{ $sortLink('schedule_name') }}"
                           class="text-blue-700 hover:text-blue-900">
                            Schedule {{ $sortArrow('schedule_name') }}
                        </a>
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">
                        <a href="{{ $sortLink('equipment_name') }}"
                           class="text-blue-700 hover:text-blue-900">
                            Equipment {{ $sortArrow('equipment_name') }}
                        </a>
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">
                        <a href="{{ $sortLink('interval_months') }}"
                           class="text-blue-700 hover:text-blue-900">
                            Interval {{ $sortArrow('interval_months') }}
                        </a>
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">
                        <a href="{{ $sortLink('next_maintenance_date') }}"
                           class="text-blue-700 hover:text-blue-900">
                            Next Maintenance {{ $sortArrow('next_maintenance_date') }}
                        </a>
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">
                        <a href="{{ $sortLink('status') }}"
                           class="text-blue-700 hover:text-blue-900">
                            Status {{ $sortArrow('status') }}
                        </a>
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                        Action
                    </th>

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

                        {{-- Schedule --}}
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            {{ $schedule->schedule_name }}
                        </td>

                        {{-- Equipment --}}
                        <td class="px-4 py-3 text-sm text-gray-700">
                            {{ $schedule->equipment?->equipment_name ?? 'N/A' }}

                            <div class="text-xs text-gray-500">
                                {{ $schedule->equipment?->asset_tag ?? 'N/A' }}
                            </div>
                        </td>

                        {{-- Interval --}}
                        <td class="px-4 py-3 text-sm text-gray-700">
                            Every {{ $schedule->interval_months }} month(s)
                        </td>

                        {{-- Next maintenance --}}
                        <td class="px-4 py-3 text-sm text-gray-700">
                            {{ $nextDate->format('d M Y') }}

                            @if ($isOverdue)
                                <div class="mt-1 text-xs font-semibold text-red-600">
                                    Overdue
                                </div>
                            @elseif ($isUpcoming)
                                <div class="mt-1 text-xs font-semibold text-amber-600">
                                    Due within 30 days
                                </div>
                            @endif
                        </td>

                        {{-- Status --}}
                        <td class="px-4 py-3 text-sm">
                            <span class="rounded-full px-3 py-1 text-xs font-semibold
                                {{ $schedule->status === 'active'
                                    ? 'bg-green-100 text-green-800'
                                    : 'bg-gray-100 text-gray-700' }}">
                                {{ ucfirst($schedule->status) }}
                            </span>
                        </td>

                        {{-- Action --}}
                        <td class="px-4 py-3 text-sm">
                            <a href="{{ route('maintenance-schedules.show', $schedule) }}"
                               class="font-semibold text-blue-600 hover:text-blue-800">
                                View Details
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="6"
                            class="px-4 py-8 text-center text-sm text-gray-500">
                            No maintenance schedules found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>
    </div>

    {{-- Pagination --}}
    <div class="flex flex-wrap items-center justify-between gap-3">

        <p class="text-sm text-gray-500">
            Showing {{ $maintenanceSchedules->firstItem() ?? 0 }}
            to {{ $maintenanceSchedules->lastItem() ?? 0 }}
            of {{ $maintenanceSchedules->total() }} schedules
        </p>

        {{ $maintenanceSchedules->links() }}

    </div>

</div>
@endsection

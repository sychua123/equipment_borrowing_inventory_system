@extends('layouts.app')

@section('title', 'Damage Reports')

@section('content')

@php
    $sortUrl = function ($column) use ($sort, $direction) {
        $newDirection = ($sort === $column && $direction === 'asc')
            ? 'desc'
            : 'asc';

        return route('damage-reports.index', array_merge(
            request()->query(),
            [
                'sort' => $column,
                'direction' => $newDirection,
                'page' => 1,
            ]
        ));
    };

    $sortIcon = function ($column) use ($sort, $direction) {
        if ($sort !== $column) {
            return '↕';
        }

        return $direction === 'asc' ? '↑' : '↓';
    };

    $sortClass = function ($column) use ($sort) {
        return $sort === $column
            ? 'text-blue-700 font-bold'
            : 'text-gray-600 hover:text-blue-700';
    };
@endphp

<div class="space-y-6">

    {{-- Page Heading --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
                Damage Reports
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Manage damaged and lost equipment reports.
            </p>
        </div>

        <a href="{{ route('damage-reports.create') }}"
           style="color: #ffffff !important; background-color: #4F46E5 !important;"
           class="inline-flex items-center justify-center px-5 py-3
                  font-semibold text-sm rounded-lg shadow-sm
                  hover:opacity-90 transition-opacity duration-200
                  focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            Create Damage Report
        </a>
    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="p-4 bg-green-100 text-green-800 rounded-lg">
            {{ session('success') }}
        </div>
    @endif

    {{-- Search and Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg border dark:border-gray-700 p-5">

        <form method="GET"
              action="{{ route('damage-reports.index') }}"
              class="space-y-4">

            {{-- Preserve sorting when searching or filtering --}}
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">

                {{-- Search --}}
                <div class="md:col-span-2">
                    <label for="search"
                           class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Search
                    </label>

                    <input type="text"
                           id="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Search report ID, equipment, asset tag..."
                           class="w-full rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

                </div>

                {{-- Incident Type Filter --}}
                <div>
                    <label for="incident_type"
                           class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Incident Type
                    </label>

                    <select id="incident_type"
                            name="incident_type"
                            class="w-full rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

                        <option value="">All Types</option>

                        <option value="minor_damage"
                            @selected(request('incident_type') === 'minor_damage')>
                            Minor Damage
                        </option>

                        <option value="major_damage"
                            @selected(request('incident_type') === 'major_damage')>
                            Major Damage
                        </option>

                        <option value="lost"
                            @selected(request('incident_type') === 'lost')>
                            Lost Equipment
                        </option>
                    </select>
                </div>

                {{-- Status Filter --}}
                <div>
                    <label for="status"
                           class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Status
                    </label>

                    <select id="status"
                            name="status"
                            class="w-full rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white">

                        <option value="">All Statuses</option>

                        @foreach ([
                            'reported' => 'Reported',
                            'under_assessment' => 'Under Assessment',
                            'assessed' => 'Assessed',
                            'resolved' => 'Resolved',
                            'closed' => 'Closed',
                        ] as $value => $label)

                            <option value="{{ $value }}"
                                @selected(request('status') === $value)>
                                {{ $label }}
                            </option>

                        @endforeach

                    </select>
                </div>

            </div>

            {{-- Filter Buttons --}}
            <div class="flex flex-wrap justify-end gap-3">

                <a href="{{ route('damage-reports.index') }}"
                   class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Clear Filters
                </a>

                <button type="submit"
                        style="background-color: #4F46E5 !important; color: white !important;"
                        class="px-5 py-2 rounded-lg text-sm font-semibold hover:opacity-90">
                    Apply Filters
                </button>

            </div>

        </form>

    </div>

    {{-- Results Information --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-gray-500">
            Showing
            <span class="font-semibold text-gray-700">
                {{ $damageReports->firstItem() ?? 0 }}
            </span>
            to
            <span class="font-semibold text-gray-700">
                {{ $damageReports->lastItem() ?? 0 }}
            </span>
            of
            <span class="font-semibold text-gray-700">
                {{ $damageReports->total() }}
            </span>
            reports
        </p>

        <p class="text-sm text-gray-500">
            10 reports per page
        </p>
    </div>

    {{-- Damage Reports Table --}}
    <div class="overflow-x-auto bg-white dark:bg-gray-800 rounded-lg border dark:border-gray-700">

        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">

            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>

                    {{-- Report ID --}}
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase whitespace-nowrap">
                        <a href="{{ $sortUrl('id') }}"
                           class="{{ $sortClass('id') }} inline-flex items-center gap-1">
                            Report ID
                            <span>{{ $sortIcon('id') }}</span>
                        </a>
                    </th>

                    {{-- Equipment --}}
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase whitespace-nowrap">
                        <a href="{{ $sortUrl('equipment') }}"
                           class="{{ $sortClass('equipment') }} inline-flex items-center gap-1">
                            Equipment
                            <span>{{ $sortIcon('equipment') }}</span>
                        </a>
                    </th>

                    {{-- Incident Type --}}
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase whitespace-nowrap">
                        <a href="{{ $sortUrl('incident_type') }}"
                           class="{{ $sortClass('incident_type') }} inline-flex items-center gap-1">
                            Incident Type
                            <span>{{ $sortIcon('incident_type') }}</span>
                        </a>
                    </th>

                    {{-- Reported By --}}
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase whitespace-nowrap">
                        <a href="{{ $sortUrl('reported_by') }}"
                           class="{{ $sortClass('reported_by') }} inline-flex items-center gap-1">
                            Reported By
                            <span>{{ $sortIcon('reported_by') }}</span>
                        </a>
                    </th>

                    {{-- Report Date --}}
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase whitespace-nowrap">
                        <a href="{{ $sortUrl('report_date') }}"
                           class="{{ $sortClass('report_date') }} inline-flex items-center gap-1">
                            Report Date
                            <span>{{ $sortIcon('report_date') }}</span>
                        </a>
                    </th>

                    {{-- Status --}}
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase whitespace-nowrap">
                        <a href="{{ $sortUrl('status') }}"
                           class="{{ $sortClass('status') }} inline-flex items-center gap-1">
                            Status
                            <span>{{ $sortIcon('status') }}</span>
                        </a>
                    </th>

                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">
                        Action
                    </th>

                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                @forelse ($damageReports as $report)

                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">

                        <td class="px-6 py-4 text-sm">
                            {{ $report->public_id ?? $report->id }}
                        </td>

                        <td class="px-6 py-4 text-sm">
                            {{ $report->equipment?->equipment_name ?? 'Unknown equipment' }}

                            <div class="text-xs text-gray-500">
                                {{ $report->equipment?->asset_tag ?? '-' }}
                            </div>
                        </td>

                        <td class="px-6 py-4 text-sm">
                            {{ ucwords(str_replace('_', ' ', $report->incident_type)) }}
                        </td>

                        <td class="px-6 py-4 text-sm">
                            {{ $report->reportedBy?->name ?? 'Unknown' }}
                        </td>

                        <td class="px-6 py-4 text-sm whitespace-nowrap">
                            {{ $report->report_date?->format('d M Y, h:i A') ?? '-' }}
                        </td>

                        <td class="px-6 py-4 text-sm">

                            @php
                                $statusColors = [
                                    'reported' => 'bg-yellow-100 text-yellow-800',
                                    'under_assessment' => 'bg-blue-100 text-blue-800',
                                    'assessed' => 'bg-indigo-100 text-indigo-800',
                                    'resolved' => 'bg-green-100 text-green-800',
                                    'closed' => 'bg-gray-100 text-gray-800',
                                ];
                            @endphp

                            <span class="inline-flex px-2 py-1 rounded-full text-xs font-medium
                                {{ $statusColors[$report->status] ?? 'bg-gray-100 text-gray-800' }}">

                                {{ ucwords(str_replace('_', ' ', $report->status)) }}

                            </span>

                        </td>

                        <td class="px-6 py-4 text-sm whitespace-nowrap">
                            <a href="{{ route('damage-reports.show', $report) }}"
                               class="text-indigo-600 hover:text-indigo-800 font-medium">
                                View Details
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="7"
                            class="px-6 py-8 text-center text-gray-500">
                            No damage reports found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- Pagination --}}
    @if ($damageReports->hasPages())

        <div class="pt-2">
            {{ $damageReports->links() }}
        </div>

    @endif

</div>

@endsection

@extends('layouts.app')

@section('title', 'Damage Reports')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
                Damage Reports
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Manage damaged and lost equipment reports.
            </p>
        </div>

        {{-- Create Damage Report Button --}}
        
        <a href="{{ route('damage-reports.create') }}"
        style="color: #ffffff !important; background-color: #4f46e5 !important;"
        class="inline-flex items-center justify-center px-5 py-3
                font-semibold text-sm rounded-lg shadow-sm
                hover:opacity-90 transition-opacity duration-200
                focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            Create Damage Report
        </a>

    </div>

    @if (session('success'))
        <div class="p-4 bg-green-100 text-green-800 rounded-lg">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-x-auto bg-white dark:bg-gray-800 rounded-lg border dark:border-gray-700">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Report ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Equipment</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Incident Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Reported By</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Report Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase">Action</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse ($damageReports as $report)
                    <tr>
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

                        <td class="px-6 py-4 text-sm">
                            {{ $report->report_date?->format('d M Y, h:i A') ?? '-' }}
                        </td>

                        <td class="px-6 py-4 text-sm">
                            <span class="inline-flex px-2 py-1 rounded-full text-xs bg-yellow-100 text-yellow-800">
                                {{ ucwords(str_replace('_', ' ', $report->status)) }}
                            </span>
                        </td>

                        <td class="px-6 py-4 text-sm">
                            <a href="{{ route('damage-reports.show', $report) }}"
                               class="text-indigo-600 hover:text-indigo-800 font-medium">
                                View Details
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            No damage reports found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $damageReports->links() }}
    </div>

</div>
@endsection

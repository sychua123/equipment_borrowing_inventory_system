@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Maintenance Records
            </h1>
            <p class="mt-1 text-sm text-gray-600">
                Manage preventive and corrective maintenance activities.
            </p>
        </div>

        <a href="{{ route('maintenance-records.create') }}"
           class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700" style="color: #ffffff !important;">
            Create Maintenance Record
        </a>
    </div>

    @if (session('success'))
        <div class="rounded-lg bg-green-100 p-4 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg bg-red-100 p-4 text-red-800">
            {{ session('error') }}
        </div>
    @endif

    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                        Equipment
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                        Maintenance Type
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                        Scheduled Date
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                        Status
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-600">
                        Action
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 bg-white">
                @forelse ($maintenanceRecords as $record)
                    <tr>
                        <td class="px-4 py-3 text-sm">
                            <div class="font-medium text-gray-900">
                                {{ $record->equipment?->equipment_name ?? 'Unknown equipment' }}
                            </div>
                            <div class="text-gray-500">
                                {{ $record->equipment?->asset_tag ?? 'N/A' }}
                            </div>
                        </td>

                        <td class="px-4 py-3 text-sm text-gray-700">
                            {{ ucfirst($record->maintenance_type) }}
                        </td>

                        <td class="px-4 py-3 text-sm text-gray-700">
                            {{ $record->scheduled_date?->format('d M Y') ?? 'Not scheduled' }}
                        </td>

                        <td class="px-4 py-3 text-sm">
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                                {{ ucwords(str_replace('_', ' ', $record->status)) }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-sm">
                            <a href="{{ route('maintenance-records.show', $record) }}"
                               class="font-semibold text-blue-600 hover:text-blue-800">
                                View Details
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-gray-500">
                            No maintenance records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $maintenanceRecords->links() }}
    </div>

</div>
@endsection

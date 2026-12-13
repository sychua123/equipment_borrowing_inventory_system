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
           style="color: #ffffff !important;"
           class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold hover:bg-blue-700">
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

    



<style>
    .maintenance-filter-form {
        display: grid;
        grid-template-columns: minmax(250px, 1fr) 180px 180px auto auto;
        align-items: end;
        gap: 12px;
        width: 100%;
    }

    .maintenance-filter-form .filter-field {
        min-width: 0;
    }

    .maintenance-filter-form input,
    .maintenance-filter-form select {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    .maintenance-filter-form button,
    .maintenance-filter-form a {
        white-space: nowrap;
        height: 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-sizing: border-box;
    }

    @media (max-width: 900px) {
        .maintenance-filter-form {
            grid-template-columns: 1fr;
        }
    }
</style>

<form method="GET"
      action="{{ route('maintenance-records.index') }}"
      class="maintenance-filter-form">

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
               placeholder="Search equipment, asset tag, record ID..."
               class="rounded-lg border border-gray-300 px-3 py-2">
    </div>

    {{-- Maintenance Type --}}
    <div class="filter-field">
        <label for="type"
               class="mb-2 block text-sm font-medium text-gray-700">
            Maintenance Type
        </label>

        <select id="type"
                name="type"
                class="rounded-lg border border-gray-300 px-3 py-2">
            <option value="">All Types</option>
            <option value="preventive" @selected(request('type') === 'preventive')>
                Preventive
            </option>
            <option value="corrective" @selected(request('type') === 'corrective')>
                Corrective
            </option>
        </select>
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
            <option value="reported" @selected(request('status') === 'reported')>Reported</option>
            <option value="in_repair" @selected(request('status') === 'in_repair')>In Repair</option>
            <option value="repaired" @selected(request('status') === 'repaired')>Repaired</option>
            <option value="cannot_repair" @selected(request('status') === 'cannot_repair')>Cannot Repair</option>
            <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
        </select>
    </div>

    {{-- Apply Filter --}}
    <button type="submit"
            style="background-color: #2563eb; color: white;"
            class="rounded-lg px-4 text-sm font-semibold hover:bg-blue-700">
        Apply Filter
    </button>

    {{-- Reset --}}
    <a href="{{ route('maintenance-records.index') }}"
       class="rounded-lg border border-gray-300 px-4 text-sm font-semibold text-gray-700 hover:bg-gray-50">
        Reset
    </a>

</form>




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

    {{-- Maintenance records table --}}
    <div class="overflow-x-auto rounded-lg border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200">

            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">
                        <a href="{{ $sortLink('equipment_name') }}"
                           class="text-blue-700 hover:text-blue-900">
                            Equipment {{ $sortArrow('equipment_name') }}
                        </a>
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">
                        <a href="{{ $sortLink('maintenance_type') }}"
                           class="text-blue-700 hover:text-blue-900">
                            Maintenance Type {{ $sortArrow('maintenance_type') }}
                        </a>
                    </th>

                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">
                        <a href="{{ $sortLink('scheduled_date') }}"
                           class="text-blue-700 hover:text-blue-900">
                            Scheduled Date {{ $sortArrow('scheduled_date') }}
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

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-500">
            Showing {{ $maintenanceRecords->firstItem() ?? 0 }}
            to {{ $maintenanceRecords->lastItem() ?? 0 }}
            of {{ $maintenanceRecords->total() }} records
        </p>

        {{ $maintenanceRecords->links() }}
    </div>

</div>
@endsection

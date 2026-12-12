@extends('layouts.app')

@section('title', $equipment->equipment_name)

@section('content')
    @php
        // Extract previous list query parameters (page, filters, sort) to return to the exact list position
        $listState = request()->only(['search', 'status', 'category_id', 'sort', 'direction', 'page']);
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">{{ $equipment->equipment_name }}</h2>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('equipment.edit', array_merge(['equipment' => $equipment], $listState)) }}"
                class="eq-btn eq-btn-primary">Edit</a>
            <a href="{{ route('equipment.index', $listState) }}"
                class="eq-btn eq-btn-secondary">Back to list</a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 p-3 rounded bg-green-100 text-green-800 text-sm">{{ session('success') }}</div>
    @endif

    @if ($faultCheck === null)
        <p class="mb-4 text-sm text-gray-500">Fault ticket check is unavailable right now.</p>
    @elseif (($faultCheck['openFaultCount'] ?? 0) > 0)
        <div class="mb-4 p-3 rounded bg-red-100 text-red-800 text-sm">
            <p class="font-medium">
                This equipment has {{ $faultCheck['openFaultCount'] }} open fault ticket(s). Please check before lending it out.
            </p>
            <ul class="mt-2 list-disc ps-5">
                @foreach ($faultCheck['tickets'] ?? [] as $ticket)
                    <li>#{{ $ticket['ticketID'] ?? '?' }} {{ $ticket['title'] ?? '' }} ({{ $ticket['priority'] ?? '-' }},
                        {{ $ticket['status'] ?? '-' }})</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex flex-wrap items-start gap-6 mb-8">
        @if ($equipment->image_path)
            <img src="{{ route('equipment.image', $equipment) }}" alt="{{ $equipment->equipment_name }}" class="eq-show-img">
        @endif

        <dl class="eq-show-info grid grid-cols-2 gap-x-8 gap-y-2 text-sm text-gray-700 dark:text-gray-300">
            <dt class="font-medium">Asset Tag</dt>
            <dd>{{ $equipment->asset_tag }}</dd>
            <dt class="font-medium">Category</dt>
            <dd>{{ $equipment->category?->category_name }}</dd>
            <dt class="font-medium">Location</dt>
            <dd>{{ $equipment->location?->location_name }}</dd>
            <dt class="font-medium">Brand / Model</dt>
            <dd>{{ $equipment->brand }} {{ $equipment->model }}</dd>
            <dt class="font-medium">Serial Number</dt>
            <dd>{{ $equipment->serial_number ?? '-' }}</dd>
            <dt class="font-medium">Condition</dt>
            <dd>{{ ucwords(str_replace('_', ' ', $equipment->equipment_condition)) }}</dd>
            <dt class="font-medium">Status</dt>
            <dd>{{ ucwords(str_replace('_', ' ', $equipment->status)) }}</dd>
            <dt class="font-medium">Purchase Date</dt>
            <dd>{{ $equipment->purchase_date?->format('d M Y') ?? '-' }}</dd>
            <dt class="font-medium">Price</dt>
            <dd>{{ $equipment->purchase_cost !== null ? 'RM ' . $equipment->purchase_cost : '-' }}</dd>
            <dt class="font-medium">Description</dt>
            <dd>{{ $equipment->description ?? '-' }}</dd>
        </dl>
    </div>

    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-200 mb-3">Status History</h3>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm text-left text-gray-700 dark:text-gray-300">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                <tr>
                    <th class="py-2 pe-3">When</th>
                    <th class="py-2 pe-3">Changed by</th>
                    <th class="py-2 pe-3">From</th>
                    <th class="py-2 pe-3">To</th>
                    <th class="py-2">Reason</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($histories as $history)
                    <tr class="border-b dark:border-gray-700">
                        <td class="py-2 pe-3">{{ $history->changed_at?->format('d M Y H:i') }}</td>
                        <td class="py-2 pe-3">{{ $history->changedBy?->name ?? '-' }}</td>
                        <td class="py-2 pe-3">{{ ucwords(str_replace('_', ' ', $history->old_status)) }}</td>
                        <td class="py-2 pe-3">{{ ucwords(str_replace('_', ' ', $history->new_status)) }}</td>
                        <td class="py-2">{{ $history->remarks ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-4 text-gray-500">No status changes yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
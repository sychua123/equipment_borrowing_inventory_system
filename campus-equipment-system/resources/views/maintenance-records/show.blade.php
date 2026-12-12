@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Maintenance Details
            </h1>
            <p class="mt-1 text-sm text-gray-600">
                Maintenance Record #{{ $maintenanceRecord->id }}
            </p>
        </div>

        <a href="{{ route('maintenance-records.index') }}"
           class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Back to Records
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

    {{-- Equipment Information --}}
    <div class="rounded-lg border border-gray-200 bg-white p-6">
        <h2 class="mb-4 text-lg font-semibold text-gray-900">
            Equipment Information
        </h2>

        <dl class="grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500">Equipment Name</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceRecord->equipment?->equipment_name ?? 'N/A' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Asset Tag</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceRecord->equipment?->asset_tag ?? 'N/A' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Maintenance Type</dt>
                <dd class="font-medium text-gray-900">
                    {{ ucfirst($maintenanceRecord->maintenance_type) }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Status</dt>
                <dd class="font-semibold text-gray-900">
                    {{ ucwords(str_replace('_', ' ', $maintenanceRecord->status)) }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Scheduled Date</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceRecord->scheduled_date?->format('d M Y') ?? 'Not scheduled' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Requested By</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceRecord->requestedBy?->name ?? 'N/A' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Start Date</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceRecord->start_date?->format('d M Y, h:i A') ?? 'Not started' }}
                </dd>
            </div>

            <div>
                <dt class="text-sm text-gray-500">Completion Date</dt>
                <dd class="font-medium text-gray-900">
                    {{ $maintenanceRecord->completion_date?->format('d M Y, h:i A') ?? 'Not completed' }}
                </dd>
            </div>
        </dl>

        <div class="mt-5 border-t border-gray-200 pt-4">
            <h3 class="mb-2 text-sm font-semibold text-gray-700">
                Maintenance Description
            </h3>

            <p class="whitespace-pre-line text-sm text-gray-700">
                {{ $maintenanceRecord->maintenance_description }}
            </p>
        </div>

        @if ($maintenanceRecord->damageReport)
            <div class="mt-5 border-t border-gray-200 pt-4">
                <h3 class="mb-2 text-sm font-semibold text-gray-700">
                    Related Damage Report
                </h3>

                <a href="{{ route('damage-reports.show', $maintenanceRecord->damageReport) }}"
                   class="font-semibold text-blue-600 hover:text-blue-800">
                    View Damage Report #{{ $maintenanceRecord->damageReport->id }}
                </a>
            </div>
        @endif

        @if ($maintenanceRecord->maintenanceSchedule)
            <div class="mt-5 border-t border-gray-200 pt-4">
                <h3 class="mb-2 text-sm font-semibold text-gray-700">
                    Maintenance Schedule
                </h3>

                <p class="text-sm text-gray-700">
                    {{ $maintenanceRecord->maintenanceSchedule->schedule_name }}
                </p>
            </div>
        @endif

        @if ($maintenanceRecord->remarks)
            <div class="mt-5 border-t border-gray-200 pt-4">
                <h3 class="mb-2 text-sm font-semibold text-gray-700">
                    Remarks
                </h3>

                <p class="whitespace-pre-line text-sm text-gray-700">
                    {{ $maintenanceRecord->remarks }}
                </p>
            </div>
        @endif

        @if ($maintenanceRecord->equipment)
            <div class="mt-5">
                <a href="{{ route('equipment.maintenance-history', $maintenanceRecord->equipment) }}"
                   style="color: #ffffff !important; background-color: #4f46e5 !important;"
                   class="inline-flex items-center justify-center rounded-lg px-5 py-3 text-sm font-semibold shadow-sm hover:opacity-90 transition-opacity duration-200">
                    View Equipment Maintenance History
                </a>
            </div>
        @endif
    </div>

    {{-- Module 1 Equipment Status Synchronization --}}
    @php
        $syncStatus = $maintenanceRecord->equipment_sync_status ?? 'not_required';

        $syncStatusClass = match ($syncStatus) {
            'synchronized' => 'bg-green-100 text-green-800',
            'pending' => 'bg-yellow-100 text-yellow-800',
            'failed' => 'bg-red-100 text-red-800',
            default => 'bg-gray-100 text-gray-700',
        };
    @endphp

    <div class="rounded-lg border border-gray-200 bg-white p-6">
        <h2 class="mb-2 text-lg font-semibold text-gray-900">
            Module 1 Equipment Status Synchronization
        </h2>

        <p class="mb-4 text-sm text-gray-600">
            This section shows whether the equipment status has been successfully
            updated in Module 1 through the equipment status API.
        </p>

        <div class="space-y-3">
            <div>
                <span class="text-sm text-gray-500">
                    Synchronization Status
                </span>

                <div class="mt-1">
                    <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $syncStatusClass }}">
                        {{ ucwords(str_replace('_', ' ', $syncStatus)) }}
                    </span>
                </div>
            </div>

            @if ($maintenanceRecord->equipment_synced_at)
                <div>
                    <span class="text-sm text-gray-500">
                        Last Successful Synchronization
                    </span>

                    <p class="font-medium text-gray-900">
                        {{ $maintenanceRecord->equipment_synced_at->format('d M Y, h:i A') }}
                    </p>
                </div>
            @endif

            @if ($syncStatus === 'failed' && $maintenanceRecord->equipment_sync_error)
                <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                    <h3 class="mb-2 text-sm font-semibold text-red-800">
                        Synchronization Error
                    </h3>

                    <p class="whitespace-pre-line break-words text-sm text-red-700">
                        {{ $maintenanceRecord->equipment_sync_error }}
                    </p>
                </div>
            @endif

            @if (in_array($syncStatus, ['failed', 'pending'], true))
                <div class="border-t border-gray-200 pt-4">
                    <p class="mb-3 text-sm text-gray-600">
                        The equipment status has not yet been confirmed by Module 1.
                        You can retry the synchronization without repeating the
                        maintenance process.
                    </p>

                    <form method="POST"
                          action="{{ route('maintenance-records.retry-sync', $maintenanceRecord) }}"
                          onsubmit="return confirm('Are you sure you want to retry equipment status synchronization?');">
                        @csrf

                        <button type="submit"
                                style="color: #ffffff !important; background-color: #d97706 !important;"
                                class="rounded-lg px-4 py-2 text-sm font-semibold shadow-sm hover:opacity-90">
                            Retry Synchronization
                        </button>
                    </form>
                </div>
            @elseif ($syncStatus === 'synchronized')
                <div class="rounded-lg border border-green-200 bg-green-50 p-3">
                    <p class="text-sm text-green-800">
                        Equipment status has been successfully synchronized
                        with Module 1.
                    </p>
                </div>
            @else
                <p class="text-sm text-gray-500">
                    Equipment status synchronization has not been requested yet.
                </p>
            @endif
        </div>
    </div>


    {{-- Module 2 Damage Fine Synchronization --}}
    @if (
        $maintenanceRecord->maintenance_type === 'corrective'
        && $maintenanceRecord->damageReport?->borrowing_item_id
    )
        @php
            $damageFineSyncStatus = $maintenanceRecord->damage_fine_sync_status
                ?? 'not_started';

            $damageFineSyncStatusClass = match ($damageFineSyncStatus) {
                'synchronized' => 'bg-green-100 text-green-800',
                'pending' => 'bg-yellow-100 text-yellow-800',
                'failed' => 'bg-red-100 text-red-800',
                default => 'bg-gray-100 text-gray-700',
            };
        @endphp

        <div class="rounded-lg border border-gray-200 bg-white p-6">
            <h2 class="mb-2 text-lg font-semibold text-gray-900">
                Module 2 Damage Fine Synchronization
            </h2>

            <p class="mb-4 text-sm text-gray-600">
                This section shows whether the repair cost has been
                successfully sent to Module 2 for damage fine calculation.
            </p>

            <div class="space-y-3">
                <div>
                    <span class="text-sm text-gray-500">
                        Synchronization Status
                    </span>

                    <div class="mt-1">
                        <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $damageFineSyncStatusClass }}">
                            {{ ucwords(str_replace('_', ' ', $damageFineSyncStatus)) }}
                        </span>
                    </div>
                </div>

                @if ($maintenanceRecord->damage_fine_synced_at)
                    <div>
                        <span class="text-sm text-gray-500">
                            Last Successful Synchronization
                        </span>

                        <p class="font-medium text-gray-900">
                            {{ $maintenanceRecord->damage_fine_synced_at->format('d M Y, h:i A') }}
                        </p>
                    </div>
                @endif

                @if (
                    $damageFineSyncStatus === 'failed'
                    && $maintenanceRecord->damage_fine_sync_error
                )
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                        <h3 class="mb-2 text-sm font-semibold text-red-800">
                            Synchronization Error
                        </h3>

                        <p class="whitespace-pre-line break-words text-sm text-red-700">
                            {{ $maintenanceRecord->damage_fine_sync_error }}
                        </p>
                    </div>
                @endif

                @if (
                    in_array($damageFineSyncStatus, ['failed', 'pending'], true)
                    && in_array($maintenanceRecord->status, ['repaired', 'cannot_repair'], true)
                )
                    <div class="border-t border-gray-200 pt-4">
                        <p class="mb-3 text-sm text-gray-600">
                            The repair cost has not yet been confirmed by
                            Module 2. You can retry synchronization without
                            repeating the maintenance process.
                        </p>

                        <form method="POST"
                              action="{{ route('maintenance-records.retry-damage-fine-sync', $maintenanceRecord) }}"
                              onsubmit="return confirm('Are you sure you want to retry damage fine synchronization?');">
                            @csrf

                            <button type="submit"
                                    style="color: #ffffff !important; background-color: #d97706 !important;"
                                    class="rounded-lg px-4 py-2 text-sm font-semibold shadow-sm hover:opacity-90">
                                Retry Damage Fine Synchronization
                            </button>
                        </form>
                    </div>
                @elseif ($damageFineSyncStatus === 'synchronized')
                    <div class="rounded-lg border border-green-200 bg-green-50 p-3">
                        <p class="text-sm text-green-800">
                            The repair cost has been successfully synchronized
                            with Module 2.
                        </p>
                    </div>
                @else
                    <p class="text-sm text-gray-500">
                        Damage fine synchronization has not started yet.
                    </p>
                @endif
            </div>
        </div>
    @endif

    {{-- Start maintenance --}}
    @if ($maintenanceRecord->status === 'reported')
        <div class="rounded-lg border border-gray-200 bg-white p-6">
            <h2 class="mb-2 text-lg font-semibold text-gray-900">
                Start Maintenance
            </h2>

            <p class="mb-4 text-sm text-gray-600">
                Start the maintenance process when the equipment is ready for inspection or repair.
            </p>

            <form method="POST"
                  action="{{ route('maintenance-records.start', $maintenanceRecord) }}"
                  onsubmit="return confirm('Are you sure you want to start this maintenance?');">
                @csrf

                <button type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Start Maintenance
                </button>
            </form>
        </div>
    @endif

    {{-- Complete maintenance --}}
    @if ($maintenanceRecord->status === 'in_repair')
        <div class="rounded-lg border border-gray-200 bg-white p-6">
            <h2 class="mb-2 text-lg font-semibold text-gray-900">
                Complete Maintenance
            </h2>

            <p class="mb-5 text-sm text-gray-600">
                Enter the inspection or repair results to complete this maintenance process.
            </p>

            <form method="POST"
                  action="{{ route('maintenance-records.complete', $maintenanceRecord) }}"
                  class="space-y-5">
                @csrf

                @if ($maintenanceRecord->maintenance_type === 'preventive')
                    <div>
                        <label for="inspection_result"
                               class="mb-2 block text-sm font-semibold text-gray-700">
                            Inspection Result
                        </label>

                        <textarea id="inspection_result"
                                  name="inspection_result"
                                  rows="4"
                                  required
                                  maxlength="5000"
                                  class="w-full rounded-lg border-gray-300"
                                  placeholder="Describe the inspection findings...">{{ old('inspection_result') }}</textarea>

                        @error('inspection_result')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div>
                        <label for="repair_description"
                               class="mb-2 block text-sm font-semibold text-gray-700">
                            Repair Description
                        </label>

                        <textarea id="repair_description"
                                  name="repair_description"
                                  rows="4"
                                  required
                                  maxlength="5000"
                                  class="w-full rounded-lg border-gray-300"
                                  placeholder="Describe the repair work performed...">{{ old('repair_description') }}</textarea>

                        @error('repair_description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="repair_cost"
                               class="mb-2 block text-sm font-semibold text-gray-700">
                            Repair Cost (RM)
                        </label>

                        <input type="number"
                               id="repair_cost"
                               name="repair_cost"
                               value="{{ old('repair_cost', '0.00') }}"
                               min="0"
                               step="0.01"
                               required
                               class="w-full rounded-lg border-gray-300">

                        @error('repair_cost')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="repair_outcome"
                               class="mb-2 block text-sm font-semibold text-gray-700">
                            Repair Outcome
                        </label>

                        <select id="repair_outcome"
                                name="repair_outcome"
                                required
                                class="w-full rounded-lg border-gray-300">
                            <option value="">Select repair outcome</option>
                            <option value="successful" @selected(old('repair_outcome') === 'successful')>
                                Successful
                            </option>
                            <option value="unsuccessful" @selected(old('repair_outcome') === 'unsuccessful')>
                                Unsuccessful
                            </option>
                        </select>

                        @error('repair_outcome')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div>
                    <label for="remarks"
                           class="mb-2 block text-sm font-semibold text-gray-700">
                        Additional Remarks (Optional)
                    </label>

                    <textarea id="remarks"
                              name="remarks"
                              rows="3"
                              maxlength="2000"
                              class="w-full rounded-lg border-gray-300"
                              placeholder="Additional notes...">{{ old('remarks') }}</textarea>

                    @error('remarks')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                    Complete Maintenance
                </button>
            </form>
        </div>
    @endif

    {{-- Repair history --}}
    @if ($maintenanceRecord->repairRecords->isNotEmpty())
        <div class="rounded-lg border border-gray-200 bg-white p-6">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">
                Repair History
            </h2>

            <div class="space-y-4">
                @foreach ($maintenanceRecord->repairRecords as $repair)
                    <div class="border-b border-gray-200 pb-4 last:border-0">
                        <p class="font-semibold text-gray-900">
                            {{ $repair->repair_description }}
                        </p>

                        <p class="mt-1 text-sm text-gray-600">
                            Repair Cost: RM {{ number_format((float) $repair->repair_cost, 2) }}
                        </p>

                        <p class="text-sm text-gray-600">
                            Outcome: {{ ucfirst($repair->repair_outcome) }}
                        </p>

                        @if ($repair->remarks)
                            <p class="mt-1 text-sm text-gray-600">
                                Remarks: {{ $repair->remarks }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection

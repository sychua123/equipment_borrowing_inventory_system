@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">
            Create Maintenance Record
        </h1>
        <p class="mt-1 text-sm text-gray-600">
            Record a new preventive or corrective maintenance activity.
        </p>
    </div>

    @if ($errors->any())
        <div class="rounded-lg bg-red-100 p-4 text-red-800">
            <p class="font-semibold">Please correct the following errors:</p>
            <ul class="mt-2 list-inside list-disc text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('maintenance-records.store') }}"
          class="space-y-5 rounded-lg border border-gray-200 bg-white p-6">

        @csrf

        <div>
            <label for="equipment_id" class="mb-2 block text-sm font-semibold text-gray-700">
                Equipment
            </label>

            <select id="equipment_id"
                    name="equipment_id"
                    required
                    class="w-full rounded-lg border-gray-300">
                <option value="">Select equipment</option>

                @foreach ($equipment as $item)
                    <option value="{{ $item->id }}"
                        @selected(old('equipment_id') == $item->id)>
                        {{ $item->asset_tag }} - {{ $item->equipment_name }}
                    </option>
                @endforeach
            </select>

            @error('equipment_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="maintenance_type" class="mb-2 block text-sm font-semibold text-gray-700">
                Maintenance Type
            </label>

            <select id="maintenance_type"
                    name="maintenance_type"
                    required
                    class="w-full rounded-lg border-gray-300">
                <option value="">Select maintenance type</option>
                <option value="preventive" @selected(old('maintenance_type') === 'preventive')>
                    Preventive Maintenance
                </option>
                <option value="corrective" @selected(old('maintenance_type') === 'corrective')>
                    Corrective Maintenance
                </option>
            </select>

            @error('maintenance_type')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div id="schedule-section">
            <label for="maintenance_schedule_id"
                   class="mb-2 block text-sm font-semibold text-gray-700">
                Maintenance Schedule
            </label>

            <select id="maintenance_schedule_id"
                    name="maintenance_schedule_id"
                    class="w-full rounded-lg border-gray-300">
                <option value="">Select active schedule</option>

                @foreach ($maintenanceSchedules as $schedule)
                    <option value="{{ $schedule->id }}"
                            data-equipment="{{ $schedule->equipment_id }}"
                        @selected(old('maintenance_schedule_id') == $schedule->id)>
                        {{ $schedule->schedule_name }}
                        - {{ $schedule->equipment?->equipment_name }}
                    </option>
                @endforeach
            </select>

            <p class="mt-1 text-xs text-gray-500">
                Required for preventive maintenance. The schedule must belong to the selected equipment.
            </p>

            @error('maintenance_schedule_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror

            @if ($maintenanceSchedules->isEmpty())
                <p class="mt-2 text-sm text-amber-700">
                    No active maintenance schedules are available. Create a schedule before recording preventive maintenance.
                </p>
            @endif
        </div>

        <div id="damage-report-section">
            <label for="damage_report_id"
                   class="mb-2 block text-sm font-semibold text-gray-700">
                Related Damage Report (Optional)
            </label>

            <select id="damage_report_id"
                    name="damage_report_id"
                    class="w-full rounded-lg border-gray-300">
                <option value="">No related damage report</option>

                @foreach ($damageReports as $report)
                    <option value="{{ $report->id }}"
                            data-equipment="{{ $report->equipment_id }}"
                        @selected(old('damage_report_id') == $report->id)>
                        #{{ $report->id }}
                        - {{ $report->equipment?->equipment_name }}
                        - {{ ucfirst(str_replace('_', ' ', $report->incident_type)) }}
                    </option>
                @endforeach
            </select>

            <p class="mt-1 text-xs text-gray-500">
                Only damage reports involving damaged equipment are available.
            </p>

            @error('damage_report_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="maintenance_description"
                   class="mb-2 block text-sm font-semibold text-gray-700">
                Maintenance Description
            </label>

            <textarea id="maintenance_description"
                      name="maintenance_description"
                      rows="4"
                      required
                      maxlength="5000"
                      class="w-full rounded-lg border-gray-300"
                      placeholder="Describe the maintenance work required...">{{ old('maintenance_description') }}</textarea>

            @error('maintenance_description')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="scheduled_date"
                   class="mb-2 block text-sm font-semibold text-gray-700">
                Scheduled Date (Optional)
            </label>

            <input type="date"
                   id="scheduled_date"
                   name="scheduled_date"
                   value="{{ old('scheduled_date') }}"
                   class="w-full rounded-lg border-gray-300">

            @error('scheduled_date')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-4">
            <a href="{{ route('maintenance-records.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancel
            </a>

            <button type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Create Record
            </button>
        </div>

    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('maintenance_type');
    const scheduleSection = document.getElementById('schedule-section');
    const damageReportSection = document.getElementById('damage-report-section');

    function updateSections() {
        const isPreventive = typeSelect.value === 'preventive';

        scheduleSection.style.display = isPreventive ? 'block' : 'none';
        damageReportSection.style.display = isPreventive ? 'none' : 'block';
    }

    typeSelect.addEventListener('change', updateSections);
    updateSections();
});
</script>
@endsection

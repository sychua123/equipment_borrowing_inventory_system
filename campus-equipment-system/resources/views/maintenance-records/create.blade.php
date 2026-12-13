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

        {{-- Equipment --}}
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

        {{-- Maintenance Type --}}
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

        {{-- Maintenance Schedule --}}
        <div id="schedule-section">
            <label for="maintenance_schedule_id"
                   class="mb-2 block text-sm font-semibold text-gray-700">
                Maintenance Schedule
            </label>

            <select id="maintenance_schedule_id"
                    name="maintenance_schedule_id"
                    class="w-full rounded-lg border-gray-300">
                <option value="">No active schedule</option>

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

        {{-- Related Damage Report --}}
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
                        {{ $report->public_id ?? '#' . $report->id }}
                        - {{ $report->equipment?->equipment_name }}
                        - {{ ucfirst(str_replace('_', ' ', $report->incident_type)) }}
                    </option>
                @endforeach

            </select>

            <p id="damage-report-help" class="mt-1 text-xs text-gray-500">
                Select equipment first to view its related damage reports.
            </p>

            @error('damage_report_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Maintenance Description --}}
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

        {{-- Scheduled Date --}}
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

        {{-- Buttons --}}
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

    const equipmentSelect = document.getElementById('equipment_id');
    const typeSelect = document.getElementById('maintenance_type');

    const scheduleSection = document.getElementById('schedule-section');
    const damageReportSection = document.getElementById('damage-report-section');

    const scheduleSelect = document.getElementById('maintenance_schedule_id');
    const scheduleHelp = scheduleSection.querySelector('p');

    const damageReportSelect = document.getElementById('damage_report_id');
    const damageReportHelp = document.getElementById('damage-report-help');

    const scheduleOptions = Array.from(
        scheduleSelect.querySelectorAll('option[data-equipment]')
    );

    const damageReportOptions = Array.from(
        damageReportSelect.querySelectorAll('option[data-equipment]')
    );

    /**
     * Filter maintenance schedules according to selected equipment.
     */
    function filterSchedules() {

        const selectedEquipment = equipmentSelect.value;
        let matchingSchedules = 0;

        scheduleOptions.forEach(function (option) {

            const matchesEquipment =
                selectedEquipment !== '' &&
                option.dataset.equipment === selectedEquipment;

            option.hidden = !matchesEquipment;
            option.disabled = !matchesEquipment;

            if (matchesEquipment) {
                matchingSchedules++;
            }
        });

        const selectedOption = scheduleSelect.selectedOptions[0];

        if (
            selectedOption &&
            selectedOption.dataset.equipment &&
            selectedOption.dataset.equipment !== selectedEquipment
        ) {
            scheduleSelect.value = '';
        }

        if (selectedEquipment === '') {

            scheduleHelp.textContent =
                'Select equipment first to view its available maintenance schedules.';

            scheduleSelect.value = '';

        } else if (matchingSchedules === 0) {

            scheduleHelp.textContent =
                'No active maintenance schedules are available for the selected equipment.';

            scheduleSelect.value = '';

        } else {

            scheduleHelp.textContent =
                'Only active maintenance schedules belonging to the selected equipment are displayed.';
        }
    }

    /**
     * Filter damage reports according to selected equipment.
     */
    function filterDamageReports() {

        const selectedEquipment = equipmentSelect.value;
        let matchingReports = 0;

        damageReportOptions.forEach(function (option) {

            const matchesEquipment =
                selectedEquipment !== '' &&
                option.dataset.equipment === selectedEquipment;

            option.hidden = !matchesEquipment;
            option.disabled = !matchesEquipment;

            if (matchesEquipment) {
                matchingReports++;
            }
        });

        const selectedOption = damageReportSelect.selectedOptions[0];

        if (
            selectedOption &&
            selectedOption.dataset.equipment &&
            selectedOption.dataset.equipment !== selectedEquipment
        ) {
            damageReportSelect.value = '';
        }

        if (selectedEquipment === '') {

            damageReportHelp.textContent =
                'Select equipment first to view its related damage reports.';

            damageReportSelect.value = '';

        } else if (matchingReports === 0) {

            damageReportHelp.textContent =
                'No damage reports are available for the selected equipment.';

            damageReportSelect.value = '';

        } else {

            damageReportHelp.textContent =
                'Only damage reports belonging to the selected equipment are displayed.';
        }
    }

    /**
     * Show the appropriate maintenance sections.
     */
    function updateSections() {

        const isPreventive = typeSelect.value === 'preventive';
        const isCorrective = typeSelect.value === 'corrective';

        scheduleSection.style.display =
            isPreventive ? 'block' : 'none';

        damageReportSection.style.display =
            isCorrective ? 'block' : 'none';
    }

    // Update both dropdowns whenever equipment changes.
    equipmentSelect.addEventListener('change', function () {
        filterSchedules();
        filterDamageReports();
    });

    // Update sections whenever maintenance type changes.
    typeSelect.addEventListener('change', updateSections);

    // Initialize when the page loads.
    filterSchedules();
    filterDamageReports();
    updateSections();
});
</script>
@endsection

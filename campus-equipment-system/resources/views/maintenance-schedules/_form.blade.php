@php
    $schedule = $maintenanceSchedule ?? null;
@endphp

<div class="space-y-5">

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
                    @selected(old('equipment_id', $schedule?->equipment_id) == $item->id)>
                    {{ $item->asset_tag }} - {{ $item->equipment_name }}
                </option>
            @endforeach
        </select>

        @error('equipment_id')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="schedule_name" class="mb-2 block text-sm font-semibold text-gray-700">
            Schedule Name
        </label>

        <input type="text"
               id="schedule_name"
               name="schedule_name"
               value="{{ old('schedule_name', $schedule?->schedule_name) }}"
               maxlength="255"
               required
               class="w-full rounded-lg border-gray-300"
               placeholder="e.g. Projector Inspection">

        @error('schedule_name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="mb-2 block text-sm font-semibold text-gray-700">
            Description (Optional)
        </label>

        <textarea id="description"
                  name="description"
                  rows="3"
                  maxlength="5000"
                  class="w-full rounded-lg border-gray-300"
                  placeholder="Describe the preventive maintenance activities...">{{ old('description', $schedule?->description) }}</textarea>

        @error('description')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="interval_months" class="mb-2 block text-sm font-semibold text-gray-700">
            Maintenance Interval (Months)
        </label>

        <input type="number"
               id="interval_months"
               name="interval_months"
               value="{{ old('interval_months', $schedule?->interval_months) }}"
               min="1"
               max="120"
               required
               class="w-full rounded-lg border-gray-300"
               placeholder="e.g. 6">

        <p class="mt-1 text-xs text-gray-500">
            Enter how frequently this equipment should be inspected.
        </p>

        @error('interval_months')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="last_maintenance_date" class="mb-2 block text-sm font-semibold text-gray-700">
            Last Maintenance Date (Optional)
        </label>

        <input type="date"
               id="last_maintenance_date"
               name="last_maintenance_date"
               value="{{ old('last_maintenance_date', $schedule?->last_maintenance_date?->format('Y-m-d')) }}"
               class="w-full rounded-lg border-gray-300">

        @error('last_maintenance_date')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="next_maintenance_date" class="mb-2 block text-sm font-semibold text-gray-700">
            Next Maintenance Date
        </label>

        <input type="date"
               id="next_maintenance_date"
               name="next_maintenance_date"
               value="{{ old('next_maintenance_date', $schedule?->next_maintenance_date?->format('Y-m-d')) }}"
               required
               class="w-full rounded-lg border-gray-300">

        @error('next_maintenance_date')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-wrap justify-end gap-3 pt-4">
        <a href="{{ $schedule ? route('maintenance-schedules.show', $schedule) : route('maintenance-schedules.index') }}"
           class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            Cancel
        </a>

        <button type="submit"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            {{ $schedule ? 'Update Schedule' : 'Create Schedule' }}
        </button>
    </div>

</div>

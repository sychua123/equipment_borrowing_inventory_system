@extends('layouts.app')

@section('title', 'Create Damage Report')

@section('content')
<div class="max-w-3xl space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">
            Create Damage Report
        </h1>
        <p class="mt-1 text-sm text-gray-500">
            Record a damaged or lost equipment incident.
        </p>
    </div>

    <form method="POST"
          action="{{ route('damage-reports.store') }}"
          enctype="multipart/form-data"
          class="space-y-5">

        @csrf

        <div>
            <label for="equipment_id" class="block text-sm font-medium mb-2">
                Equipment
            </label>

            <select id="equipment_id"
                    name="equipment_id"
                    required
                    class="w-full rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600">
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
            <label for="incident_type" class="block text-sm font-medium mb-2">
                Incident Type
            </label>

            <select id="incident_type"
                    name="incident_type"
                    required
                    class="w-full rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600">
                <option value="">Select incident type</option>

                <option value="minor_damage" @selected(old('incident_type') === 'minor_damage')>
                    Minor Damage
                </option>

                <option value="major_damage" @selected(old('incident_type') === 'major_damage')>
                    Major Damage
                </option>

                <option value="lost" @selected(old('incident_type') === 'lost')>
                    Lost Equipment
                </option>
            </select>

            @error('incident_type')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="block text-sm font-medium mb-2">
                Incident Description
            </label>

            <textarea id="description"
                      name="description"
                      rows="5"
                      required
                      maxlength="5000"
                      class="w-full rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600"
                      placeholder="Describe the damage or incident...">{{ old('description') }}</textarea>

            @error('description')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="evidence" class="block text-sm font-medium mb-2">
                Evidence Image (Optional)
            </label>

            <input type="file"
                   id="evidence"
                   name="evidence"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   class="w-full rounded-lg border border-gray-300 dark:border-gray-600 p-2 dark:bg-gray-700">

            <p class="mt-1 text-xs text-gray-500">
                Accepted formats: JPG, JPEG, PNG and WebP. Maximum size: 5 MB.
            </p>

            @error('evidence')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('damage-reports.index') }}"
               class="px-4 py-2 border rounded-lg text-gray-700 dark:text-gray-200">
                Cancel
            </a>

            <button type="submit"
                    class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                Submit Report
            </button>
        </div>

    </form>
</div>
@endsection

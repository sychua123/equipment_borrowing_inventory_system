@php
    $input = 'mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm';
    $isEdit = $equipment->exists;

    // Extract active list query parameters (pagination, filters, sort) to restore list position on cancel
    $listState = request()->only(['search', 'status', 'category_id', 'sort', 'direction', 'page']);
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <x-input-label for="asset_tag" :value="__('Asset Tag')" />
        <x-text-input id="asset_tag" name="asset_tag" type="text" class="mt-1 block w-full" :value="old('asset_tag', $equipment->asset_tag)" maxlength="40" required />
        <x-input-error :messages="$errors->get('asset_tag')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="equipment_name" :value="__('Equipment Name')" />
        <x-text-input id="equipment_name" name="equipment_name" type="text" class="mt-1 block w-full"
            :value="old('equipment_name', $equipment->equipment_name)" maxlength="100" required />
        <x-input-error :messages="$errors->get('equipment_name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="category_id" :value="__('Category')" />
        <select id="category_id" name="category_id" class="{{ $input }}" required>
            <option value="">-- Select --</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $equipment->category_id) == $category->id)>
                    {{ $category->category_name }}</option>
            @endforeach
        </select>
        <a href="{{ route('categories.index') }}" class="text-xs underline">Add or manage categories</a>
        <a href="{{ route('locations.index') }}" class="text-xs underline">Add or manage locations</a>
        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="location_id" :value="__('Location')" />
        <select id="location_id" name="location_id" class="{{ $input }}" required>
            <option value="">-- Select --</option>
            @foreach ($locations as $location)
                <option value="{{ $location->id }}" @selected(old('location_id', $equipment->location_id) == $location->id)>
                    {{ $location->location_name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('location_id')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="brand" :value="__('Brand')" />
        <x-text-input id="brand" name="brand" type="text" class="mt-1 block w-full" :value="old('brand', $equipment->brand)" maxlength="60" />
        <x-input-error :messages="$errors->get('brand')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="model" :value="__('Model')" />
        <x-text-input id="model" name="model" type="text" class="mt-1 block w-full" :value="old('model', $equipment->model)" maxlength="80" />
        <x-input-error :messages="$errors->get('model')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="serial_number" :value="__('Serial Number')" />
        <x-text-input id="serial_number" name="serial_number" type="text" class="mt-1 block w-full"
            :value="old('serial_number', $equipment->serial_number)" maxlength="80" />
        <x-input-error :messages="$errors->get('serial_number')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="equipment_condition" :value="__('Condition')" />
        <select id="equipment_condition" name="equipment_condition" class="{{ $input }}" required>
            @foreach ($conditions as $condition)
                <option value="{{ $condition }}" @selected(old('equipment_condition', $equipment->equipment_condition ?? 'good') === $condition)>{{ ucwords(str_replace('_', ' ', $condition)) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('equipment_condition')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="purchase_date" :value="__('Purchase Date')" />
        <x-text-input id="purchase_date" name="purchase_date" type="date" class="mt-1 block w-full"
            :value="old('purchase_date', $equipment->purchase_date?->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('purchase_date')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="purchase_cost" :value="__('Price (RM)')" />
        <x-text-input id="purchase_cost" name="purchase_cost" type="number" step="0.01" min="0"
            class="mt-1 block w-full" :value="old('purchase_cost', $equipment->purchase_cost)" />
        <x-input-error :messages="$errors->get('purchase_cost')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="description" :value="__('Description')" />
        <textarea id="description" name="description" rows="3" maxlength="2000"
            class="{{ $input }}">{{ old('description', $equipment->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="image" :value="__('Image (JPG, PNG or WEBP, max 2 MB)')" />
        @if ($isEdit && $equipment->image_path)
            <img src="{{ route('equipment.image', $equipment) }}" alt="{{ $equipment->equipment_name }}"
                class="h-24 w-24 object-cover rounded mt-2">
        @endif
        <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp"
            class="mt-2 block w-full text-sm text-gray-600 dark:text-gray-400">
        <x-input-error :messages="$errors->get('image')" class="mt-2" />
    </div>

    @if ($isEdit)
        <div>
            <x-input-label for="status" :value="__('Status')" />
            <select id="status" name="status" class="{{ $input }}" required>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(old('status', $equipment->status) === $status)>
                        {{ ucwords(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('status')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="remarks" :value="__('Reason for status change (optional)')" />
            <x-text-input id="remarks" name="remarks" type="text" class="mt-1 block w-full" :value="old('remarks')"
                maxlength="255" />
            <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
        </div>
    @endif
</div>

{{-- Form action buttons matching the unified equipment button styles --}}
<div class="flex items-center gap-3 mt-6">
    <button type="submit" class="eq-btn eq-btn-primary">
        {{ $isEdit ? __('Update Equipment') : __('Save Equipment') }}
    </button>
    <a href="{{ route('equipment.index', $listState) }}" class="eq-btn eq-btn-secondary">
        {{ __('Cancel') }}
    </a>
</div>
@extends('layouts.app')

@section('title', 'Locations')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">Equipment Locations</h2>
        <a href="{{ route('equipment.index') }}" class="eq-btn eq-btn-secondary">Back to equipment</a>
    </div>

    @if (session('success'))
        <div class="mb-4 p-3 rounded bg-green-100 text-green-800 text-sm">{{ session('success') }}</div>
    @endif
    @error('delete')
        <div class="mb-4 p-3 rounded bg-red-100 text-red-800 text-sm">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('locations.store') }}" class="mb-8 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
        @csrf
        <div>
            <x-input-label for="location_name" :value="__('Location Name')" />
            <x-text-input id="location_name" name="location_name" type="text" class="mt-1 block w-full" :value="old('location_name')" maxlength="100" required />
            <x-input-error :messages="$errors->get('location_name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="building" :value="__('Building')" />
            <x-text-input id="building" name="building" type="text" class="mt-1 block w-full" :value="old('building')" maxlength="80" />
            <x-input-error :messages="$errors->get('building')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="room_number" :value="__('Room Number')" />
            <x-text-input id="room_number" name="room_number" type="text" class="mt-1 block w-full" :value="old('room_number')" maxlength="20" />
            <x-input-error :messages="$errors->get('room_number')" class="mt-2" />
        </div>
        <div>
            <button type="submit" class="eq-btn eq-btn-primary">{{ __('Add Location') }}</button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="eq-table min-w-full text-sm text-left text-gray-700 dark:text-gray-300">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                <tr>
                    <th class="py-2 pe-3">Name</th>
                    <th class="py-2 pe-3">Building</th>
                    <th class="py-2 pe-3">Room</th>
                    <th class="py-2 pe-3">Equipment</th>
                    <th class="py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($locations as $location)
                    <tr class="border-b dark:border-gray-700">
                        <td class="py-2 pe-3">{{ $location->location_name }}</td>
                        <td class="py-2 pe-3">{{ $location->building ?? '-' }}</td>
                        <td class="py-2 pe-3">{{ $location->room_number ?? '-' }}</td>
                        <td class="py-2 pe-3">{{ $counts[$location->id] ?? 0 }}</td>
                        <td class="py-2">
                            <div class="flex items-center gap-2 whitespace-nowrap">
                                <a href="{{ route('locations.edit', $location) }}" class="eq-btn eq-btn-primary eq-btn-sm">Edit</a>
                                <form method="POST" action="{{ route('locations.destroy', $location) }}" onsubmit="return confirm('Delete this location?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="eq-btn eq-btn-danger eq-btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-gray-500">No locations yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
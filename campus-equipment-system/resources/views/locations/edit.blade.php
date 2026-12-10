@extends('layouts.app')

@section('title', 'Edit Location')

@section('content')
    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200 mb-6">Edit Location</h2>

    <form method="POST" action="{{ route('locations.update', $location) }}" class="max-w-lg">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="location_name" :value="__('Location Name')" />
            <x-text-input id="location_name" name="location_name" type="text" class="mt-1 block w-full" :value="old('location_name', $location->location_name)" maxlength="100" required />
            <x-input-error :messages="$errors->get('location_name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="building" :value="__('Building')" />
            <x-text-input id="building" name="building" type="text" class="mt-1 block w-full" :value="old('building', $location->building)" maxlength="80" />
            <x-input-error :messages="$errors->get('building')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="room_number" :value="__('Room Number')" />
            <x-text-input id="room_number" name="room_number" type="text" class="mt-1 block w-full" :value="old('room_number', $location->room_number)" maxlength="20" />
            <x-input-error :messages="$errors->get('room_number')" class="mt-2" />
        </div>

        <div class="flex items-center gap-3 mt-6">
            <x-primary-button>{{ __('Save') }}</x-primary-button>
            <a href="{{ route('locations.index') }}" class="text-sm text-gray-600 dark:text-gray-400 underline">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
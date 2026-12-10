@extends('layouts.app')

@section('title', 'Categories')

@section('content')
    @php
        $input = 'mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm';
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">Equipment Categories</h2>
        <a href="{{ route('equipment.index') }}" class="text-sm underline">Back to equipment</a>
    </div>

    @if (session('success'))
        <div class="mb-4 p-3 rounded bg-green-100 text-green-800 text-sm">{{ session('success') }}</div>
    @endif
    @error('delete')
        <div class="mb-4 p-3 rounded bg-red-100 text-red-800 text-sm">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('categories.store') }}" class="mb-8 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
        @csrf
        <div>
            <x-input-label for="category_name" :value="__('Category Name')" />
            <x-text-input id="category_name" name="category_name" type="text" class="mt-1 block w-full" :value="old('category_name')" maxlength="80" required />
            <x-input-error :messages="$errors->get('category_name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="description" :value="__('Description (optional)')" />
            <x-text-input id="description" name="description" type="text" class="mt-1 block w-full" :value="old('description')" maxlength="500" />
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>
        <div>
            <x-primary-button>{{ __('Add Category') }}</x-primary-button>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm text-left text-gray-700 dark:text-gray-300">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                <tr>
                    <th class="py-2 pe-3">Name</th>
                    <th class="py-2 pe-3">Description</th>
                    <th class="py-2 pe-3">Equipment</th>
                    <th class="py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr class="border-b dark:border-gray-700">
                        <td class="py-2 pe-3">{{ $category->category_name }}</td>
                        <td class="py-2 pe-3">{{ $category->description ?? '-' }}</td>
                        <td class="py-2 pe-3">{{ $counts[$category->id] ?? 0 }}</td>
                        <td class="py-2">
                            <div class="flex gap-3 whitespace-nowrap">
                                <a href="{{ route('categories.edit', $category) }}" class="underline">Edit</a>
                                <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="underline text-red-600 dark:text-red-400">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-gray-500">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
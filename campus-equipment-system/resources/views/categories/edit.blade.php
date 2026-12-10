@extends('layouts.app')

@section('title', 'Edit Category')

@section('content')
    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200 mb-6">Edit Category</h2>

    <form method="POST" action="{{ route('categories.update', $category) }}" class="max-w-lg">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="category_name" :value="__('Category Name')" />
            <x-text-input id="category_name" name="category_name" type="text" class="mt-1 block w-full" :value="old('category_name', $category->category_name)" maxlength="80" required />
            <x-input-error :messages="$errors->get('category_name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="description" :value="__('Description (optional)')" />
            <x-text-input id="description" name="description" type="text" class="mt-1 block w-full" :value="old('description', $category->description)" maxlength="500" />
            <x-input-error :messages="$errors->get('description')" class="mt-2" />
        </div>

        <div class="flex items-center gap-3 mt-6">
            <x-primary-button>{{ __('Save') }}</x-primary-button>
            <a href="{{ route('categories.index') }}" class="text-sm text-gray-600 dark:text-gray-400 underline">{{ __('Cancel') }}</a>
        </div>
    </form>
@endsection
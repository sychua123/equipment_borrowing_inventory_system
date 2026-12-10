@extends('layouts.app')

@section('title', 'Edit Equipment')

@section('content')
    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200 mb-6">Edit Equipment</h2>

    <form method="POST" action="{{ route('equipment.update', $equipment) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('equipment._form')
    </form>
@endsection
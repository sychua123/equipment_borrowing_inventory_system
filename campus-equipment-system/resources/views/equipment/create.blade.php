@extends('layouts.app')

@section('title', 'Add Equipment')

@section('content')
    <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200 mb-6">Add Equipment</h2>

    <form method="POST" action="{{ route('equipment.store') }}" enctype="multipart/form-data">
        @csrf
        @include('equipment._form')
    </form>
@endsection
@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">Edit Maintenance Schedule</h1>
        <p class="mt-1 text-sm text-gray-600">
            Update the preventive maintenance schedule details.
        </p>
    </div>

    @if ($errors->any())
        <div class="rounded-lg bg-red-100 p-4 text-red-800">
            <ul class="list-inside list-disc text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST"
          action="{{ route('maintenance-schedules.update', $maintenanceSchedule) }}"
          class="rounded-lg border border-gray-200 bg-white p-6">
        @csrf
        @method('PUT')

        @include('maintenance-schedules._form')
    </form>

</div>
@endsection

{{-- Author: Lai Chee Kit · Module 4: edit ticket form (only while the ticket is Open) --}}
@extends('layouts.app')
@section('title', 'Edit Ticket #' . $ticket->id)

@section('content')
<div class="m4-ui">
  <div class="page-head">
    <h1>Edit Ticket #{{ $ticket->id }}</h1>
    <div class="tools"><a href="{{ route('tickets.show', $ticket) }}" class="eq-btn eq-btn-secondary">Back to the ticket</a></div>
  </div>
  @include('tickets._toast')

  <form method="POST" action="{{ route('tickets.update', $ticket) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('tickets._form')
    <button type="submit" class="primary">Save changes</button>
  </form>
</div>
@endsection

{{-- Author: Lai Chee Kit · Module 4: submit ticket form --}}
@extends('layouts.app')
@section('title', 'Submit a Ticket')

@section('content')
<div class="m4-ui">
  <div class="page-head">
    <h1>Submit a Ticket</h1>
    <div class="tools"><a href="{{ route('tickets.index') }}" class="eq-btn eq-btn-secondary">Back to list</a></div>
  </div>
  @include('tickets._toast')

  {{-- enctype is needed so the photos are sent with the form --}}
  <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data">
    @csrf
    @include('tickets._form')
    <button type="submit" class="primary">Submit ticket</button>
  </form>
</div>
@endsection

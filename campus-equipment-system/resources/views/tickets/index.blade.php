{{-- Author: Lai Chee Kit · Module 4: ticket list with filters --}}
@extends('layouts.app')
@section('title', 'Tickets')

@section('content')
<div class="m4-ui">
  @php($isAdmin = auth()->user()->isAdmin())
  <div class="page-head">
    <h1>{{ $isAdmin ? 'All Tickets' : 'My Tickets' }}</h1>
    <div class="tools">
      <a href="{{ route('tickets.create') }}" class="button primary">+ Submit Ticket</a>
    </div>
  </div>

  @include('tickets._toast')

  @if ($errors->any())
    <p class="error">Some filter values were not valid, so all tickets are shown.</p>
  @endif

  {{-- Filters use GET, so the choices stay in the URL. The labels are for screen readers only. --}}
  <form method="GET" action="{{ route('tickets.index') }}" class="filters" data-auto-apply>
    <label><span class="sr-only">Search</span>
      <input name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="Search tickets">
    </label>
    <label><span class="sr-only">Status</span>
      <select name="status">
        <option value="">All statuses</option>
        @foreach (array_keys(\App\Models\Ticket::STATES) as $status)
          <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ \App\Models\Ticket::label($status) }}</option>
        @endforeach
      </select>
    </label>
    <label><span class="sr-only">Category</span>
      <select name="category">
        <option value="">All categories</option>
        @foreach (\App\Models\Ticket::CATEGORIES as $category)
          <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
        @endforeach
      </select>
    </label>
    <label><span class="sr-only">Priority</span>
      <select name="priority">
        <option value="">All priorities</option>
        @foreach (\App\Models\Ticket::PRIORITIES as $priority)
          <option value="{{ $priority }}" @selected(($filters['priority'] ?? '') === $priority)>{{ \App\Models\Ticket::label($priority) }}</option>
        @endforeach
      </select>
    </label>
    <label><span class="sr-only">Sort by</span>
      <select name="sort">
        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Newest first</option>
        <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest first</option>
        <option value="updated" @selected(($filters['sort'] ?? '') === 'updated')>Recently updated</option>
      </select>
    </label>
    <div class="filter-buttons">
      <button type="submit" class="primary">Filter</button>
      <a href="{{ route('tickets.index') }}" class="button">Reset</a>
    </div>
  </form>

  {{-- Admin bulk action: tick tickets, then Start them all at once --}}
  @if ($isAdmin)
    <form method="POST" action="{{ route('tickets.bulk-status') }}" id="bulk-form" class="bulk-bar">
      @csrf
      <span class="hint">With the ticked tickets:</span>
      <button type="submit" name="action" value="start" class="small">Start selected</button>
      <span class="hint">Start works on Open tickets. Others are skipped.</span>
    </form>
  @endif

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          @if ($isAdmin)
            <th><input type="checkbox" id="bulk-all" aria-label="Tick all tickets on this page"></th>
          @endif
          <th>#</th>
          <th>Title</th>
          <th>Category</th>
          <th>Equipment</th>
          <th>Priority</th>
          <th>Status</th>
          @if ($isAdmin) <th>Submitted by</th> @endif
          <th>Submitted</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($tickets as $ticket)
          <tr>
            @if ($isAdmin)
              <td><input type="checkbox" name="ticket_ids[]" value="{{ $ticket->id }}" form="bulk-form" class="bulk-item" aria-label="Tick ticket #{{ $ticket->id }}"></td>
            @endif
            <td>{{ $ticket->id }}</td>
            <td><a class="title" href="{{ route('tickets.show', $ticket) }}">{{ $ticket->subject }}</a></td>
            <td>{{ $ticket->category }}</td>
            <td>{{ $ticket->equipment_id ? $equipment->label($ticket->equipment_id) : '-' }}</td>
            <td><span class="badge badge-{{ $ticket->priority }}">{{ \App\Models\Ticket::label($ticket->priority) }}</span></td>
            <td><span class="badge badge-{{ $ticket->status }}">{{ \App\Models\Ticket::label($ticket->status) }}</span></td>
            @if ($isAdmin) <td>{{ $ticket->user->name }}</td> @endif
            <td>{{ $ticket->created_at->format('d M Y, H:i') }}</td>
            <td><a href="{{ route('tickets.show', $ticket) }}" class="button small">View</a></td>
          </tr>
        @empty
          <tr><td colspan="10">No tickets found. <a href="{{ route('tickets.create') }}">Submit a ticket.</a></td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- Previous / next page links (10 tickets per page) --}}
  <div class="pager">
    @if ($tickets->previousPageUrl()) <a href="{{ $tickets->previousPageUrl() }}" class="button small">← Previous</a> @endif
    @if ($tickets->hasMorePages()) <a href="{{ $tickets->nextPageUrl() }}" class="button small">Next →</a> @endif
  </div>

  @if ($isAdmin)
    {{-- The "tick all" box ticks or unticks every ticket on this page --}}
    <script>
      document.getElementById('bulk-all').addEventListener('change', function () {
        document.querySelectorAll('.bulk-item').forEach((box) => { box.checked = this.checked; });
      });
    </script>
  @endif
  @include('tickets._auto_apply')
</div>
@endsection

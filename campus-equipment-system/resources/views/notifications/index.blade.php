{{-- Author: Lai Chee Kit · Module 4: in-app notification list --}}
@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
<div class="m4-ui">
  <div class="page-head">
    <h1>Notifications</h1>
    <div class="tools">
      <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button type="submit" class="primary">Mark all as read</button>
      </form>
    </div>
  </div>

  @include('tickets._toast')

  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Message</th><th>When</th><th>Actions</th></tr>
      </thead>
      <tbody>
        @forelse ($notifications as $notification)
          <tr class="{{ $notification->isUnread() ? 'unread' : '' }}">
            <td>
              {{ $notification->message }}
              @if ($notification->isUnread()) <span class="badge badge-new">New</span> @endif
            </td>
            <td class="hint">{{ $notification->created_at->diffForHumans() }}</td>
            <td><a href="{{ route('notifications.open', $notification) }}" class="button small">Open</a></td>
          </tr>
        @empty
          <tr><td colspan="3">You have no notifications.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="pager">
    @if ($notifications->previousPageUrl()) <a href="{{ $notifications->previousPageUrl() }}" class="button small">← Newer</a> @endif
    @if ($notifications->hasMorePages()) <a href="{{ $notifications->nextPageUrl() }}" class="button small">Older →</a> @endif
  </div>
</div>
@endsection

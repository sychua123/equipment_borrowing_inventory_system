{{-- Author: Lai Chee Kit · Module 4: the message from the last action (status change, bulk action) --}}
@if (session('success'))
  <p class="good" role="status">{{ session('success') }}</p>
@endif
@if (session('error'))
  <p class="error" role="alert">{{ session('error') }}</p>
@endif

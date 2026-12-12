@extends('layouts.app')

@section('title', 'Equipment')

@section('content')
    @php
        $badge = [
            'available' => 'bg-green-100 text-green-800',
            'borrowed' => 'bg-blue-100 text-blue-800',
            'under_maintenance' => 'bg-yellow-100 text-yellow-800',
            'lost' => 'bg-red-100 text-red-800',
            'retired' => 'bg-gray-200 text-gray-700',
        ];
        $field = 'w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 rounded-md shadow-sm text-sm';

        $currentSort = request('sort', 'asset_tag');
        $currentDirection = request('direction', 'asc') === 'desc' ? 'desc' : 'asc';

        // Build sort toggle URL for table headers while keeping active filters
        $sortUrl = function (string $column) use ($currentSort, $currentDirection) {
            $nextDirection = ($currentSort === $column && $currentDirection === 'asc') ? 'desc' : 'asc';
            return route('equipment.index', array_merge(
                request()->only(['search', 'status', 'category_id']),
                ['sort' => $column, 'direction' => $nextDirection]
            ));
        };

        // Current list query parameters passed to View/Edit pages to restore position on return
        $listState = request()->only(['search', 'status', 'category_id', 'sort', 'direction', 'page']);
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">Equipment</h2>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('categories.index') }}" class="eq-btn eq-btn-secondary">Manage Categories</a>
            <a href="{{ route('locations.index') }}" class="eq-btn eq-btn-secondary">Manage Locations</a>
            <a href="{{ route('equipment.create') }}" class="eq-btn eq-btn-primary">+ Add Equipment</a>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-4 p-3 rounded bg-green-100 text-green-800 text-sm">{{ session('success') }}</div>
    @endif

    <form method="GET" action="{{ route('equipment.index') }}"
        class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
        {{-- Preserve active sort state when submitting filter form --}}
        @if (request()->filled('sort'))
            <input type="hidden" name="sort" value="{{ $currentSort }}">
            <input type="hidden" name="direction" value="{{ $currentDirection }}">
        @endif

        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, tag or serial"
            class="{{ $field }}">

        <select name="status" class="{{ $field }}">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>
                    {{ ucwords(str_replace('_', ' ', $status)) }}
                </option>
            @endforeach
        </select>

        <select name="category_id" class="{{ $field }}">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                    {{ $category->category_name }}
                </option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="eq-btn eq-btn-primary">Filter</button>
            <a href="{{ route('equipment.index') }}" class="eq-btn eq-btn-secondary">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="eq-table min-w-full text-sm text-left text-gray-700 dark:text-gray-300">
            <thead class="text-xs uppercase text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                <tr>
                    <th class="py-2 pe-3">Image</th>
                    <th class="py-2 pe-3">
                        <a href="{{ $sortUrl('asset_tag') }}" class="inline-flex items-center gap-1 hover:text-indigo-400">
                            <span>Asset Tag</span>
                            <span>{{ $currentSort === 'asset_tag' ? ($currentDirection === 'asc' ? '▲' : '▼') : '⇅' }}</span>
                        </a>
                    </th>
                    <th class="py-2 pe-3">
                        <a href="{{ $sortUrl('equipment_name') }}"
                            class="inline-flex items-center gap-1 hover:text-indigo-400">
                            <span>Name</span>
                            <span>{{ $currentSort === 'equipment_name' ? ($currentDirection === 'asc' ? '▲' : '▼') : '⇅' }}</span>
                        </a>
                    </th>
                    <th class="py-2 pe-3">
                        <a href="{{ $sortUrl('category') }}" class="inline-flex items-center gap-1 hover:text-indigo-400">
                            <span>Category</span>
                            <span>{{ $currentSort === 'category' ? ($currentDirection === 'asc' ? '▲' : '▼') : '⇅' }}</span>
                        </a>
                    </th>
                    <th class="py-2 pe-3">
                        <a href="{{ $sortUrl('location') }}" class="inline-flex items-center gap-1 hover:text-indigo-400">
                            <span>Location</span>
                            <span>{{ $currentSort === 'location' ? ($currentDirection === 'asc' ? '▲' : '▼') : '⇅' }}</span>
                        </a>
                    </th>
                    <th class="py-2 pe-3">
                        <a href="{{ $sortUrl('status') }}" class="inline-flex items-center gap-1 hover:text-indigo-400">
                            <span>Status</span>
                            <span>{{ $currentSort === 'status' ? ($currentDirection === 'asc' ? '▲' : '▼') : '⇅' }}</span>
                        </a>
                    </th>
                    <th class="py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($equipment as $item)
                    <tr class="border-b dark:border-gray-700">
                        <td class="py-2 pe-3" style="width: 56px;">
                            @if ($item->image_path)
                                <img src="{{ route('equipment.image', $item) }}" alt="{{ $item->equipment_name }}" class="eq-thumb"
                                    loading="lazy">
                            @else
                                <div class="eq-thumb-empty"></div>
                            @endif
                        </td>
                        <td class="py-2 pe-3">{{ $item->asset_tag }}</td>
                        <td class="py-2 pe-3">{{ $item->equipment_name }}</td>
                        <td class="py-2 pe-3">{{ $item->category?->category_name }}</td>
                        <td class="py-2 pe-3">{{ $item->location?->location_name }}</td>
                        <td class="py-2 pe-3">
                            <span
                                class="px-2 py-1 rounded text-xs font-medium {{ $badge[$item->status] ?? 'bg-gray-100 text-gray-700' }}">
                                {{ ucwords(str_replace('_', ' ', $item->status)) }}
                            </span>
                        </td>
                        <td class="py-2">
                            <div class="flex gap-2">
                                <a href="{{ route('equipment.show', array_merge(['equipment' => $item], $listState)) }}"
                                    class="eq-btn eq-btn-secondary eq-btn-sm">View</a>
                                <a href="{{ route('equipment.edit', array_merge(['equipment' => $item], $listState)) }}"
                                    class="eq-btn eq-btn-primary eq-btn-sm">Edit</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-4 text-gray-500">No equipment found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $equipment->links() }}</div>
@endsection
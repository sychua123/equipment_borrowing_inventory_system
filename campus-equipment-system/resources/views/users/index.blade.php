<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ auth()->user()->isAdmin() ? __('User Management (Staff & Students)') : __('Student Management') }}
            </h2>
            <a href="{{ route('users.create') }}" class="m1-btn m1-btn-primary">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add {{ auth()->user()->isAdmin() ? 'User' : 'Student' }}
            </a>
        </div>
    </x-slot>

    <div class="m1-container" x-data="{
             confirmOpen: false,
             actionUrl: '',
             targetName: '',
             targetEmail: '',
             isDeactivating: true,
             openConfirm(url, name, email, isActive) {
                 this.actionUrl = url;
                 this.targetName = name;
                 this.targetEmail = email;
                 this.isDeactivating = isActive;
                 this.confirmOpen = true;
             }
         }" @keydown.escape.window="confirmOpen = false">

        @if (session('success'))
            <div class="m1-alert-success">
                {{ session('success') }}
            </div>
        @endif

        <form method="GET" action="{{ route('users.index') }}" class="m1-card m1-filter-bar">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, email, or ID..."
                class="m1-input flex-1 min-w-[200px]">

            @if (auth()->user()->isAdmin())
                <select name="role" class="m1-select">
                    <option value="">All Roles</option>
                    <option value="staff" @selected(request('role') === 'staff')>Staff</option>
                    <option value="student" @selected(request('role') === 'student')>Student</option>
                </select>
            @endif

            <select name="status" class="m1-select">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Deactivated</option>
            </select>

            <button type="submit" class="m1-btn m1-btn-secondary">Filter</button>

            @if (request()->hasAny(['search', 'role', 'status']))
                <a href="{{ route('users.index') }}" class="m1-btn m1-btn-secondary">Reset</a>
            @endif
        </form>

        <div class="m1-card">
            <div class="m1-table-wrapper">
                <table class="m1-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name & Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $managedUser)
                            <tr>
                                <td class="whitespace-nowrap font-mono">
                                    {{ $managedUser->student_staff_id ?? '-' }}
                                </td>
                                <td>
                                    <div class="m1-user-name">{{ $managedUser->name }}</div>
                                    <div class="m1-user-email">{{ $managedUser->email }}</div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span
                                        class="m1-badge {{ $managedUser->isStaff() ? 'm1-badge-staff' : 'm1-badge-student' }}">
                                        {{ ucfirst($managedUser->role) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap">
                                    @if ($managedUser->account_status === 'active')
                                        <span class="m1-badge m1-badge-active">Active</span>
                                    @else
                                        <span class="m1-badge m1-badge-inactive">Deactivated</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="m1-actions-cell">
                                        @can('update', $managedUser)
                                            <a href="{{ route('users.edit', $managedUser) }}"
                                                class="m1-action-btn m1-action-edit">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                                Edit
                                            </a>
                                        @endcan

                                        @can('toggleActive', $managedUser)
                                            <button type="button" @click="openConfirm(
                                                                '{{ route('users.toggle-status', $managedUser) }}',
                                                                @js($managedUser->name),
                                                                @js($managedUser->email),
                                                                {{ $managedUser->account_status === 'active' ? 'true' : 'false' }}
                                                            )"
                                                class="m1-action-btn {{ $managedUser->account_status === 'active' ? 'm1-action-deactivate' : 'm1-action-activate' }}">
                                                @if ($managedUser->account_status === 'active')
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                                    </svg>
                                                    Deactivate
                                                @else
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    Activate
                                                @endif
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                                    No user records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        <div x-cloak x-show="confirmOpen" x-transition.opacity class="m1-modal-backdrop" style="display: none;">
            <div @click.outside="confirmOpen = false" class="m1-modal-box">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100"
                    x-text="isDeactivating ? 'Confirm Account Deactivation' : 'Confirm Account Activation'">
                </h3>

                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                    <span x-show="isDeactivating">
                        Are you sure you want to deactivate <strong x-text="targetName"></strong> (<span
                            x-text="targetEmail"></span>)? They will be logged out immediately and unable to sign in.
                    </span>
                    <span x-show="!isDeactivating">
                        Are you sure you want to reactivate <strong x-text="targetName"></strong> (<span
                            x-text="targetEmail"></span>)? They will regain access to the system.
                    </span>
                </p>

                <form :action="actionUrl" method="POST" class="mt-6 flex justify-end gap-3">
                    @csrf
                    @method('PATCH')

                    <button type="button" @click="confirmOpen = false" class="m1-btn m1-btn-secondary">
                        Cancel
                    </button>

                    <button type="submit" class="m1-btn text-white"
                        :class="isDeactivating ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'"
                        x-text="isDeactivating ? 'Yes, Deactivate' : 'Yes, Activate'">
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
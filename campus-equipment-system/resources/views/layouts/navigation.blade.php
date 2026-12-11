{{-- Module 4: Unread notification count --}}
@php
    $user = Auth::user();
    $isAdmin = $user->isAdmin();
    $isStaff = $user->isStaff();

    $unreadCount = $user->ticketNotifications()
        ->where('is_read', false)
        ->count();

    // Number of unpaid fines belonging to the signed-in student or staff member.
    $unpaidFineCount = 0;

    if (!$isAdmin) {
        $unpaidFineCount = \App\Models\Fine::query()
            ->where('payment_status', 'unpaid')
            ->whereHas('borrowingItem.borrowingRequest', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->count();
    }
@endphp

<nav x-data="{ open: false, borrowingOpen: false }"
    class="bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="flex justify-between h-16">

            {{-- Logo and Navigation --}}
            <div class="flex">

                <div class="shrink-0 flex items-center">
                    <a href="{{ route('home') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800 dark:text-gray-200" />
                    </a>
                </div>

                {{-- Desktop Navigation --}}
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">

                    {{-- Admin Navigation --}}
                    @if ($isAdmin)

                                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                                        {{ __('Dashboard') }}
                                    </x-nav-link>

                                    <x-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')">
                                        {{ __('Reports') }}
                                    </x-nav-link>

                                    <x-nav-link :href="route('equipment.index')" :active="request()->routeIs('equipment.*')">
                                        {{ __('Equipment') }}
                                    </x-nav-link>

                                    <x-nav-link :href="route('damage-reports.index')" :active="request()->routeIs('damage-reports.*')" class="whitespace-nowrap">
                                        {{ __('Damage Reports') }}
                                    </x-nav-link>

                                    {{-- Module 3: Combined Maintenance Dropdown --}}
                                    <div class="relative inline-flex items-center" x-data="{ maintenanceOpen: false }"
                                        @mouseenter="maintenanceOpen = true" @mouseleave="maintenanceOpen = false"
                                        @keydown.escape.window="maintenanceOpen = false">

                                        <button type="button" @click="maintenanceOpen = !maintenanceOpen"
                                            @focus="maintenanceOpen = true" :aria-expanded="maintenanceOpen" aria-haspopup="true"
                                            class="inline-flex items-center gap-2 px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out
                                                {{ request()->routeIs('maintenance-records.*', 'maintenance-schedules.*')
                        ? 'border-indigo-400 text-gray-900 dark:text-gray-100'
                        : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600' }}">
                                            {{ __('Maintenance') }}
                                            <svg class="w-4 h-4 transition-transform duration-200"
                                                :class="{ 'rotate-180': maintenanceOpen }" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>

                                        <div x-cloak x-show="maintenanceOpen" x-transition
                                            @click.outside="maintenanceOpen = false"
                                            class="absolute left-0 top-full z-50 min-w-[15rem] w-max whitespace-nowrap rounded-lg bg-white dark:bg-gray-800 shadow-lg ring-1 ring-black ring-opacity-5 dark:ring-gray-700 py-2"
                                            style="display: none;">

                                            <a href="{{ route('maintenance-records.index') }}"
                                                class="block whitespace-nowrap px-4 py-3 text-sm transition
                                                    {{ request()->routeIs('maintenance-records.*')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                Maintenance Records
                                            </a>

                                            <a href="{{ route('maintenance-schedules.index') }}"
                                                class="block whitespace-nowrap px-4 py-3 text-sm transition
                                                    {{ request()->routeIs('maintenance-schedules.index')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                Maintenance Schedules
                                            </a>

                                            <a href="{{ route('maintenance-schedules.upcoming') }}"
                                                class="block whitespace-nowrap px-4 py-3 text-sm transition
                                                    {{ request()->routeIs('maintenance-schedules.upcoming')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                Upcoming Maintenance
                                            </a>
                                        </div>
                                    </div>

                                    {{-- Admin Borrowing Dropdown --}}
                                    <div class="relative inline-flex items-center" @mouseenter="borrowingOpen = true"
                                        @mouseleave="borrowingOpen = false" @keydown.escape.window="borrowingOpen = false">

                                        <button type="button" @click="borrowingOpen = !borrowingOpen" @focus="borrowingOpen = true"
                                            :aria-expanded="borrowingOpen" aria-haspopup="true"
                                            class="inline-flex items-center gap-2 px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out
                                                                {{ request()->routeIs('admin.borrowings.*')
                        ? 'border-indigo-400 text-gray-900 dark:text-gray-100 focus:border-indigo-700'
                        : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600 focus:text-gray-700 focus:border-gray-300' }}">
                                            {{ __('Borrowing') }}

                                            <svg class="w-4 h-4 transition-transform duration-200"
                                                :class="{ 'rotate-180': borrowingOpen }" xmlns="http://www.w3.org/2000/svg" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>

                                        {{-- Dropdown Menu --}}
                                        <div x-cloak x-show="borrowingOpen" x-transition:enter="transition ease-out duration-150"
                                            x-transition:enter-start="opacity-0 translate-y-1"
                                            x-transition:enter-end="opacity-100 translate-y-0"
                                            x-transition:leave="transition ease-in duration-100"
                                            x-transition:leave-start="opacity-100 translate-y-0"
                                            x-transition:leave-end="opacity-0 translate-y-1" @click.outside="borrowingOpen = false"
                                            class="absolute left-0 top-full z-50 mt-0 min-w-[15rem] w-max whitespace-nowrap rounded-lg bg-white dark:bg-gray-800 shadow-lg ring-1 ring-black ring-opacity-5 dark:ring-gray-700 py-2"
                                            style="display: none;">

                                            <a href="{{ route('admin.borrowings.index') }}" class="flex items-center gap-3 whitespace-nowrap px-4 py-3 text-sm transition
                                                                    {{ request()->routeIs('admin.borrowings.*')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9h6m-6 4h6" />
                                                </svg>

                                                <span>{{ __('Borrowing Requests') }}</span>
                                            </a>

                                        </div>
                                    </div>

                                    {{-- Admin Ticket Dropdown --}}
                                    <div class="relative inline-flex items-center" x-data="{ ticketOpen: false }"
                                        @mouseenter="ticketOpen = true" @mouseleave="ticketOpen = false"
                                        @keydown.escape.window="ticketOpen = false">
                                        <button type="button" @click="ticketOpen = !ticketOpen" @focus="ticketOpen = true"
                                            :aria-expanded="ticketOpen" aria-haspopup="true"
                                            class="inline-flex items-center gap-2 px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out
                                                                {{ request()->routeIs('tickets.*')
                        ? 'border-indigo-400 text-gray-900 dark:text-gray-100'
                        : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600' }}">
                                            {{ __('Ticket') }}

                                            <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': ticketOpen }"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>

                                        <div x-cloak x-show="ticketOpen" x-transition @click.outside="ticketOpen = false"
                                            class="absolute left-0 top-full z-50 min-w-[15rem] w-max whitespace-nowrap rounded-lg bg-white dark:bg-gray-800 shadow-lg ring-1 ring-black ring-opacity-5 dark:ring-gray-700 py-2"
                                            style="display: none;">
                                            <a href="{{ route('tickets.index') }}" class="block whitespace-nowrap px-4 py-3 text-sm transition
                                                                    {{ request()->routeIs('tickets.index')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                Manage Tickets
                                            </a>
                                        </div>
                                    </div>


                    @else

                                    {{-- Student and Staff Borrowing Dropdown --}}
                                    <div class="relative inline-flex items-center" x-data="{ studentBorrowingOpen: false }"
                                        @mouseenter="studentBorrowingOpen = true" @mouseleave="studentBorrowingOpen = false"
                                        @keydown.escape.window="studentBorrowingOpen = false">

                                        <button type="button" @click="studentBorrowingOpen = !studentBorrowingOpen"
                                            @focus="studentBorrowingOpen = true" :aria-expanded="studentBorrowingOpen"
                                            aria-haspopup="true"
                                            class="inline-flex items-center gap-2 px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out
                                                            {{ request()->routeIs('borrowings.*')
                        ? 'border-indigo-400 text-gray-900 dark:text-gray-100'
                        : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600' }}">
                                            {{ __('Borrowing') }}

                                            <svg class="w-4 h-4 transition-transform duration-200"
                                                :class="{ 'rotate-180': studentBorrowingOpen }" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>

                                        {{-- Student and Staff Dropdown --}}
                                        <div x-cloak x-show="studentBorrowingOpen" x-transition
                                            @click.outside="studentBorrowingOpen = false"
                                            class="absolute left-0 top-full z-50 min-w-[15rem] w-max whitespace-nowrap rounded-lg bg-white dark:bg-gray-800 shadow-lg ring-1 ring-black ring-opacity-5 dark:ring-gray-700 py-2"
                                            style="display: none;">

                                            <a href="{{ route('borrowings.index') }}" class="block whitespace-nowrap px-4 py-3 text-sm transition
                                                                {{ request()->routeIs('borrowings.index')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                My Borrowings
                                            </a>

                                            <a href="{{ route('borrowings.create') }}" class="block px-4 py-3 text-sm transition
                                                                {{ request()->routeIs('borrowings.create')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                Request Equipment
                                            </a>

                                            <a href="{{ route('fines.index') }}" class="flex items-center justify-between gap-4 px-4 py-3 text-sm transition
                                                                {{ request()->routeIs('fines.*')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                <span>My Fines</span>
                                                @if ($unpaidFineCount > 0)
                                                    <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white">
                                                        {{ $unpaidFineCount }}
                                                    </span>
                                                @endif
                                            </a>

                                        </div>
                                    </div>

                                    {{-- Student and Staff Ticket Dropdown --}}
                                    <div class="relative inline-flex items-center" x-data="{ ticketOpen: false }"
                                        @mouseenter="ticketOpen = true" @mouseleave="ticketOpen = false"
                                        @keydown.escape.window="ticketOpen = false">
                                        <button type="button" @click="ticketOpen = !ticketOpen" @focus="ticketOpen = true"
                                            :aria-expanded="ticketOpen" aria-haspopup="true"
                                            class="inline-flex items-center gap-2 px-1 pt-1 border-b-2 text-sm font-medium leading-5 transition duration-150 ease-in-out
                                                            {{ request()->routeIs('tickets.*')
                        ? 'border-indigo-400 text-gray-900 dark:text-gray-100'
                        : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-600' }}">
                                            Ticket

                                            <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': ticketOpen }"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>

                                        <div x-cloak x-show="ticketOpen" x-transition @click.outside="ticketOpen = false"
                                            class="absolute left-0 top-full z-50 min-w-[15rem] w-max whitespace-nowrap rounded-lg bg-white dark:bg-gray-800 shadow-lg ring-1 ring-black ring-opacity-5 dark:ring-gray-700 py-2"
                                            style="display: none;">
                                            <a href="{{ route('tickets.index') }}" class="block whitespace-nowrap px-4 py-3 text-sm transition
                                                                {{ request()->routeIs('tickets.index')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                My Tickets
                                            </a>

                                            <a href="{{ route('tickets.create') }}" class="block whitespace-nowrap px-4 py-3 text-sm transition
                                                                {{ request()->routeIs('tickets.create')
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                                                Submit a Ticket
                                            </a>
                                        </div>
                                    </div>

                    @endif

                    @if ($isAdmin || $isStaff)
                        <x-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                            {{ $isAdmin ? __('Users') : __('Students') }}
                        </x-nav-link>
                    @endif

                    {{-- Notifications: All Roles --}}
                    <x-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                        {{ __('Notifications') }}

                        @if ($unreadCount > 0)
                            <span class="ms-1 inline-flex items-center rounded-full bg-red-600 px-1.5 text-xs text-white">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </x-nav-link>

                </div>
            </div>

            {{-- Desktop User Dropdown --}}
            <div class="hidden sm:flex sm:items-center sm:ms-6">

                <x-dropdown align="right" width="48">

                    <x-slot name="trigger">
                        <button
                            class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none transition ease-in-out duration-150">

                            <div>{{ $user->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                        clip-rule="evenodd" />
                                </svg>
                            </div>

                        </button>
                    </x-slot>

                    <x-slot name="content">

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>

                    </x-slot>

                </x-dropdown>

            </div>

            {{-- Mobile Hamburger --}}
            <div class="-me-2 flex items-center sm:hidden">

                <button @click="open = !open"
                    class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none transition">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">

                        <path :class="{ 'hidden': open, 'inline-flex': !open }" class="inline-flex"
                            stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />

                        <path :class="{ 'hidden': !open, 'inline-flex': open }" class="hidden" stroke-linecap="round"
                            stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />

                    </svg>
                </button>

            </div>

        </div>
    </div>

    {{-- Mobile Navigation --}}
    <div :class="{ 'block': open, 'hidden': !open }" class="hidden sm:hidden">

        <div class="pt-2 pb-3 space-y-1">

            @if ($isAdmin)

                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    {{ __('Dashboard') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')">
                    {{ __('Reports') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('damage-reports.index')"
                    :active="request()->routeIs('damage-reports.*')">
                    {{ __('Damage Reports') }}
                </x-responsive-nav-link>

                {{-- Mobile Maintenance Dropdown --}}
                <div x-data="{ mobileMaintenanceOpen: false }">
                    <button @click="mobileMaintenanceOpen = !mobileMaintenanceOpen"
                        class="flex w-full items-center justify-between px-4 py-2 text-start text-base font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-900 transition">
                        <span>{{ __('Maintenance') }}</span>
                        <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': mobileMaintenanceOpen }"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="mobileMaintenanceOpen" x-transition x-cloak style="display: none;"
                        class="ps-6 py-1 space-y-1">
                        <x-responsive-nav-link :href="route('maintenance-records.index')"
                            :active="request()->routeIs('maintenance-records.*')">
                            Maintenance Records
                        </x-responsive-nav-link>

                        <x-responsive-nav-link :href="route('maintenance-schedules.index')"
                            :active="request()->routeIs('maintenance-schedules.index')">
                            Maintenance Schedules
                        </x-responsive-nav-link>

                        <x-responsive-nav-link :href="route('maintenance-schedules.upcoming')"
                            :active="request()->routeIs('maintenance-schedules.upcoming')">
                            Upcoming Maintenance
                        </x-responsive-nav-link>
                    </div>
                </div>
                {{-- Mobile Borrowing Dropdown --}}
                <div x-data="{ mobileBorrowingOpen: false }">

                    <button @click="mobileBorrowingOpen = !mobileBorrowingOpen"
                        class="flex w-full items-center justify-between px-4 py-2 text-start text-base font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-900 transition">
                        <span>{{ __('Borrowing') }}</span>

                        <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': mobileBorrowingOpen }" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="mobileBorrowingOpen" x-transition x-cloak style="display: none;"
                        class="ps-6 py-1 space-y-1">

                        <x-responsive-nav-link :href="route('admin.borrowings.index')"
                            :active="request()->routeIs('admin.borrowings.*')">
                            {{ __('Borrowing Requests') }}
                        </x-responsive-nav-link>

                    </div>

                </div>

                <div x-data="{ mobileTicketOpen: false }">
                    <button @click="mobileTicketOpen = !mobileTicketOpen"
                        class="flex w-full items-center justify-between px-4 py-2 text-start text-base font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-900 transition">
                        <span>Ticket</span>

                        <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': mobileTicketOpen }" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="mobileTicketOpen" x-transition x-cloak style="display: none;" class="ps-6 py-1 space-y-1">
                        <x-responsive-nav-link :href="route('tickets.index')">
                            Manage Tickets
                        </x-responsive-nav-link>
                    </div>
                </div>


            @else

                {{-- Student and Staff Mobile Borrowing Dropdown --}}
                <div x-data="{ mobileStudentBorrowingOpen: false }">

                    <button @click="mobileStudentBorrowingOpen = !mobileStudentBorrowingOpen"
                        class="flex w-full items-center justify-between px-4 py-2 text-start text-base font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-900 transition">
                        <span>Borrowing</span>

                        <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': mobileStudentBorrowingOpen }"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="mobileStudentBorrowingOpen" x-transition x-cloak style="display: none;"
                        class="ps-6 py-1 space-y-1">

                        <x-responsive-nav-link :href="route('borrowings.index')"
                            :active="request()->routeIs('borrowings.index')">
                            My Borrowings
                        </x-responsive-nav-link>

                        <x-responsive-nav-link :href="route('borrowings.create')"
                            :active="request()->routeIs('borrowings.create')">
                            Request Equipment
                        </x-responsive-nav-link>

                        <x-responsive-nav-link :href="route('fines.index')"
                            :active="request()->routeIs('fines.*')">
                            <span class="flex w-full items-center justify-between gap-4">
                                <span>My Fines</span>
                                @if ($unpaidFineCount > 0)
                                    <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white">
                                        {{ $unpaidFineCount }}
                                    </span>
                                @endif
                            </span>
                        </x-responsive-nav-link>

                    </div>

                </div>

                <div x-data="{ mobileTicketOpen: false }">
                    <button @click="mobileTicketOpen = !mobileTicketOpen"
                        class="flex w-full items-center justify-between px-4 py-2 text-start text-base font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-900 transition">
                        <span>Ticket</span>

                        <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-180': mobileTicketOpen }" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="mobileTicketOpen" x-transition x-cloak style="display: none;" class="ps-6 py-1 space-y-1">
                        <x-responsive-nav-link :href="route('tickets.index')">
                            My Tickets
                        </x-responsive-nav-link>

                        <x-responsive-nav-link :href="route('tickets.create')">
                            Submit a Ticket
                        </x-responsive-nav-link>
                    </div>
                </div>

            @endif

            {{-- Notifications: All Roles --}}
            <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                {{ __('Notifications') }}

                @if ($unreadCount > 0)
                    ({{ $unreadCount }})
                @endif
            </x-responsive-nav-link>

        </div>

        {{-- Mobile User Information --}}
        <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600">

            <div class="px-4">
                <div class="font-medium text-base text-gray-800 dark:text-gray-200">
                    {{ $user->name }}
                </div>

                <div class="font-medium text-sm text-gray-500">
                    {{ $user->email }}
                </div>
            </div>

            <div class="mt-3 space-y-1">

                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                        onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>

            </div>

        </div>

    </div>

</nav>
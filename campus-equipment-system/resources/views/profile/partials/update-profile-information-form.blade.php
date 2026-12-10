<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __("Update your account's display name and phone number.") }}
        </p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <x-input-label for="role_display" :value="__('Role')" />
                <x-text-input id="role_display" type="text"
                    class="mt-1 block w-full bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 cursor-not-allowed"
                    :value="ucfirst($user->role)" disabled readonly />
            </div>

            <div>
                <x-input-label for="student_staff_id_display" :value="__('Student / Staff ID')" />
                <x-text-input id="student_staff_id_display" type="text"
                    class="mt-1 block w-full bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 cursor-not-allowed"
                    :value="$user->student_staff_id ?? 'Not Assigned'" disabled readonly />
            </div>

            <div>
                <x-input-label for="account_status_display" :value="__('Account Status')" />
                <x-text-input id="account_status_display" type="text"
                    class="mt-1 block w-full bg-gray-100 dark:bg-gray-700 font-medium cursor-not-allowed {{ $user->account_status === 'active' ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}"
                    :value="ucfirst($user->account_status)" disabled readonly />
            </div>
        </div>

        <div>
            <x-input-label for="email_display" :value="__('Email')" />
            <x-text-input id="email_display" type="email"
                class="mt-1 block w-full bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 cursor-not-allowed"
                :value="$user->email" disabled readonly />
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                :value="old('name', $user->name)" maxlength="100" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div x-data="{
            phone: @js(old('phone', $user->phone ?? '')),
            formatPhone() {
                let digits = (this.phone || '').replace(/\D/g, '');
                if (!digits) { this.phone = ''; return; }
                const isEleven = /^01[15]/.test(digits);
                digits = digits.slice(0, isEleven ? 11 : 10);
                if (digits.length <= 3) { this.phone = digits; return; }
                const prefix = digits.slice(0, 3);
                const rest = digits.slice(3);
                this.phone = isEleven
                    ? (rest.length > 4 ? `${prefix}-${rest.slice(0, 4)} ${rest.slice(4)}` : `${prefix}-${rest}`)
                    : (rest.length > 3 ? `${prefix}-${rest.slice(0, 3)} ${rest.slice(3)}` : `${prefix}-${rest}`);
            }
        }" x-init="formatPhone()">
            <x-input-label for="phone" :value="__('Phone Number')" />
            <x-text-input id="phone" name="phone" type="tel" inputmode="numeric" class="mt-1 block w-full"
                x-model="phone" x-on:input="formatPhone()" maxlength="13"
                placeholder="e.g. 011-2345 2698 or 016-247 1782" autocomplete="tel" />
            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600 dark:text-gray-400"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
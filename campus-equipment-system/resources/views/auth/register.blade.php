<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required
                autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required
                autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Student / Staff ID -->
        <div class="mt-4">
            <x-input-label for="student_staff_id" :value="__('Student / Staff ID (Optional)')" />
            <x-text-input id="student_staff_id" class="block mt-1 w-full" type="text" name="student_staff_id"
                :value="old('student_staff_id')" maxlength="30" autocomplete="off"
                placeholder="Leave blank to auto-generate (e.g. STU-2026-0001)" />
            <x-input-error :messages="$errors->get('student_staff_id')" class="mt-2" />
        </div>

        <!-- Phone -->
        <div class="mt-4" x-data="{
            phone: @js(old('phone', '')),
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
            <x-input-label for="phone" :value="__('Phone Number (Optional)')" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" inputmode="numeric" name="phone"
                x-model="phone" x-on:input="formatPhone()" maxlength="13"
                placeholder="e.g. 011-2345 2698 or 016-247 1782" autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required
                autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password"
                name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800"
                href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
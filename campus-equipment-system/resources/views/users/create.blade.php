<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Add New User') }}
        </h2>
    </x-slot>

    <div class="m1-form-container">
        <div class="m1-card p-6">
            <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
                @csrf

                <div>
                    <x-input-label for="name" :value="__('Full Name')" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="student_staff_id" :value="__('Student / Staff ID (Optional)')" />
                    <x-text-input id="student_staff_id" name="student_staff_id" type="text" class="mt-1 block w-full"
                        :value="old('student_staff_id')" placeholder="Leave blank to auto-generate (e.g. STU-2026-0001)" />
                    <x-input-error :messages="$errors->get('student_staff_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div x-data="{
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
                    <x-input-label for="phone" :value="__('Phone (Optional)')" />
                    <x-text-input id="phone" name="phone" type="tel" inputmode="numeric" class="mt-1 block w-full"
                        x-model="phone" x-on:input="formatPhone()" maxlength="13"
                        placeholder="e.g. 011-2345 2698 or 016-247 1782" autocomplete="tel" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="role" :value="__('Role')" />
                    <select id="role" name="role" class="m1-select mt-1 block w-full">
                        @foreach ($allowedRoles as $roleOption)
                            <option value="{{ $roleOption }}" @selected(old('role') === $roleOption)>
                                {{ ucfirst($roleOption) }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('role')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="password" :value="__('Password')" />
                    <x-password-input id="password" name="password" required />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                    <x-password-input id="password_confirmation" name="password_confirmation" required />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <a href="{{ route('users.index') }}" class="m1-btn m1-btn-secondary">Cancel</a>
                    <button type="submit" class="m1-btn m1-btn-primary">{{ __('Create User') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
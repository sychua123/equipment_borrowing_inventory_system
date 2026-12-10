<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Edit User') }}: {{ $user->name }}
            </h2>
            <span class="m1-badge {{ $user->account_status === 'active' ? 'm1-badge-active' : 'm1-badge-inactive' }}">
                {{ ucfirst($user->account_status) }}
            </span>
        </div>
    </x-slot>

    <div class="m1-form-container">
        <div class="m1-card p-6">
            <form method="POST" action="{{ route('users.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <x-input-label for="name" :value="__('Full Name')" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                        :value="old('name', $user->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="student_staff_id" :value="__('Student / Staff ID')" />
                    <x-text-input id="student_staff_id" name="student_staff_id" type="text" class="mt-1 block w-full"
                        :value="old('student_staff_id', $user->student_staff_id)" required />
                    <x-input-error :messages="$errors->get('student_staff_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full"
                        :value="old('email', $user->email)" required />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="phone" :value="__('Phone (Optional)')" />
                    <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full"
                        :value="old('phone', $user->phone)" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="role" :value="__('Role')" />
                    <select id="role" name="role" class="m1-select mt-1 block w-full">
                        @foreach ($allowedRoles as $roleOption)
                            <option value="{{ $roleOption }}" @selected(old('role', $user->role) === $roleOption)>
                                {{ ucfirst($roleOption) }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('role')" class="mt-2" />
                </div>

                <div class="pt-3 border-t border-gray-200 dark:border-gray-700">
                    <x-input-label for="password" :value="__('New Password (Leave blank to keep current password)')" />
                    <x-text-input id="password" name="password" type="password" class="mt-1 block w-full"
                        autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="password_confirmation" :value="__('Confirm New Password')" />
                    <x-text-input id="password_confirmation" name="password_confirmation" type="password"
                        class="mt-1 block w-full" autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <a href="{{ route('users.index') }}" class="m1-btn m1-btn-secondary">Cancel</a>
                    <button type="submit" class="m1-btn m1-btn-primary">{{ __('Update User') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
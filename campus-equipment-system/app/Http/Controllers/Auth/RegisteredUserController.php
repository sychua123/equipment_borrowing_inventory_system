<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    
    public function store(Request $request): RedirectResponse
    {
        // Normalize input before validation.
        $request->merge([
            'phone' => User::formatMalaysianPhone($request->input('phone')),
            'student_staff_id' => $request->filled('student_staff_id')
                ? strtoupper(trim($request->student_staff_id))
                : null,
        ]);

        // Validate only once, before creating the user.
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:254', 'unique:users,email'],
            'student_staff_id' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[A-Z0-9\-]+$/',
                'unique:users,student_staff_id',
            ],
            'phone' => [
                'nullable',
                'string',
                'max:13',
                'regex:' . User::PHONE_REGEX,
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'phone.regex' => 'Phone number must start with 01 and follow the format 011-2345 2698 or 016-247 1782.',
        ]);

        // Create the user after successful validation.
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'student_staff_id' => $validated['student_staff_id'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('home', absolute: false));
    }
}
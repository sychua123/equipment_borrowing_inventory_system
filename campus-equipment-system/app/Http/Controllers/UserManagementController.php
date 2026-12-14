<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $actor = $request->user();
        $allowedRoles = $actor->isAdmin() ? ['staff', 'student'] : ['student'];

        $query = User::query()
            ->whereIn('role', $allowedRoles)
            ->orderByDesc('created_at');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('student_staff_id', 'like', "%{$search}%");
            });
        }

        if ($actor->isAdmin() && $request->filled('role') && in_array($request->input('role'), $allowedRoles, true)) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('account_status', 'active');
            } elseif ($request->input('status') === 'inactive') {
                $query->where('account_status', '!=', 'active');
            }
        }

        $users = $query->paginate(10)->withQueryString();

        return view('users.index', compact('users', 'allowedRoles'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $allowedRoles = $request->user()->isAdmin() ? ['staff', 'student'] : ['student'];

        return view('users.create', compact('allowedRoles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $allowedRoles = $actor->isAdmin() ? ['staff', 'student'] : ['student'];
        $request->merge(['phone' => User::formatMalaysianPhone($request->input('phone'))]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'student_staff_id' => ['nullable', 'string', 'max:50', 'unique:users,student_staff_id'],
            'phone' => ['nullable', 'string', 'max:13', 'regex:' . User::PHONE_REGEX],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        Gate::authorize('createWithRole', [User::class, $validated['role']]);

        DB::transaction(function () use ($validated, $actor) {
            // Ordinary fields go through mass assignment (they are in $fillable).
            // The password is hashed automatically by the 'hashed' cast on the User model.
            $user = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'student_staff_id' => $validated['student_staff_id'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
            ]);

            // Protected fields are NOT in $fillable, so they are assigned explicitly here.
            // The role was already validated against $allowedRoles, and the status is
            // set by the server, never taken from user input.
            // This must happen before save() because the creating hook uses the role
            // to build the ID prefix.
            $user->forceFill([
                'role' => $validated['role'],
                'account_status' => 'active',
            ])->save();

            $user->notifyUserObservers('created', $actor, ['role' => $user->role]);
        });

        return redirect()->route('users.index')
            ->with('success', ucfirst($validated['role']) . ' account created successfully.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $allowedRoles = request()->user()->isAdmin() ? ['staff', 'student'] : ['student'];

        return view('users.edit', compact('user', 'allowedRoles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $actor = $request->user();
        $allowedRoles = $actor->isAdmin() ? ['staff', 'student'] : ['student'];

        // Same phone formatting and validation as store()
        $request->merge(['phone' => User::formatMalaysianPhone($request->input('phone'))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'student_staff_id' => ['required', 'string', 'max:50', Rule::unique('users', 'student_staff_id')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:13', 'regex:' . User::PHONE_REGEX],
            'role' => ['required', Rule::in($allowedRoles)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        Gate::authorize('createWithRole', [User::class, $validated['role']]);

        DB::transaction(function () use ($user, $validated, $actor) {
            // Ordinary fields go through mass assignment
            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'student_staff_id' => $validated['student_staff_id'],
                'phone' => $validated['phone'] ?? null,
            ]);

            // The role is not in $fillable, so it is assigned explicitly.
            // The value was already validated against $allowedRoles.
            $user->forceFill(['role' => $validated['role']]);

            // The 'hashed' cast on the User model encrypts the password automatically
            if (!empty($validated['password'])) {
                $user->password = $validated['password'];
            }

            // Do not log the password hash in the change notification
            $dirty = $user->getDirty();
            unset($dirty['password']);

            $user->save();

            if (!empty($dirty)) {
                $user->notifyUserObservers('updated', $actor, $dirty);
            }
        });

        return redirect()->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $activate = $user->account_status !== 'active';
        $user->changeActiveStatus($activate, $request->user());

        $label = $activate ? 'activated' : 'deactivated';

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} has been {$label}.");
    }
}
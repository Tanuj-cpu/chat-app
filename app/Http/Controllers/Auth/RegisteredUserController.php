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
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'username' => cleanUsername($request->name),
            'slug' => generateUniqueSlug(User::class, $request->name),
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        notifyAdmins([
            'type' => 'user_registration',
            'title' => '🎉 New User Registered',
            'message' => $user->name.' has created a new account.',
            'user_id' => $user->id,
            'image' => $user->avatar,
            'url' => route('profile.show', $user),
            'icon' => 'bi bi-person-plus-fill',
            'priority' => 'normal',
            'extra' => [
                'username' => $user->username,
                'email' => $user->email,
            ],
        ]);

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}

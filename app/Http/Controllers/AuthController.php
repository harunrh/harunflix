<?php

// responsible for all authentication logic - showing the login and register forms,
// validating credentials, creating new user accounts, logging users in and out,
// and managing session security.

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin()
    {
        // redirect already logged-in users away from the login page
        if (Auth::check()) {
            return redirect('/');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $credentials = [
            'username' => $request->username,
            'password' => $request->password
        ];

        // Auth::attempt checks the credentials against the database and
        // logs the user in if they match
        if (Auth::attempt($credentials)) {
            // regenerate session ID after login to prevent session fixation attacks
            $request->session()->regenerate();
            return redirect()->intended('/');
        }

        return back()->withErrors([
            'username' => 'Invalid username or password.',
        ])->onlyInput('username');
    }

    public function showRegister()
    {
        // redirect already logged-in users away from the register page
        if (Auth::check()) {
            return redirect('/');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        // honeypot: the hidden "website" field is only ever filled in by bots.
        // pretend it worked so the bot moves on, but create nothing
        if (filled($request->input('website'))) {
            return redirect('/');
        }

        // validate uniqueness of username and email before creating the account
        $request->validate([
            // restrict usernames to letters, numbers and underscores so they are
            // always safe to display and can never carry markup/scripts
            'username' => ['required', 'unique:users', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_]+$/'],
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:6|confirmed',
        ], [
            'username.regex' => 'Username may only contain letters, numbers and underscores.',
        ]);

        $user = User::create([
            'username' => $request->username,
            'email'    => $request->email,
            // Hash::make encrypts the password - it is never stored as plain text
            'password' => Hash::make($request->password),
        ]);

        // log the user in immediately after registration
        Auth::login($user);

        return redirect('/')->with('success', 'Registration successful!');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        // invalidate the session and regenerate CSRF token for security
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
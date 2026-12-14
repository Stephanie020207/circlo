<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // UI-01 Log in tab
    public function showLogin(Request $request)
    {
        // Laravel stores url.intended when a guest opens a protected page.
        // If this browser has logged in before, we call it an expired session.
        $hadSession = session()->has('url.intended');
        $expired = $hadSession && $request->cookie('circlo_was_signed_in');
        $needsLogin = $hadSession && ! $expired;

        return view('auth.login', compact('expired', 'needsLogin'));
    }

    // UI-01 Create account tab
    public function showRegister()
    {
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ], [
            'login.required' => 'Enter your email or Student ID.',
            'password.required' => 'Enter your password.',
        ]);

        $identifier = trim($request->input('login'));
        $throttleKey = 'login:' . Str::lower($identifier) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withInput($request->only('login'))
                ->withErrors(['credentials' => "Too many attempts. Try again in {$seconds} seconds."]);
        }

        $query = filter_var($identifier, FILTER_VALIDATE_EMAIL)
            ? User::whereRaw('lower(email) = ?', [Str::lower($identifier)])
            : User::where('student_id', $identifier);
        $user = $query->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withInput($request->only('login'))
                ->withErrors(['credentials' => 'Incorrect email/Student ID or password.']);
        }

        $status = $user->account_status ?? 'Active';
        if ($status === 'Suspended') {
            return back()->withInput($request->only('login'))
                ->withErrors(['account' => 'Your account has been suspended. Contact the admin.']);
        }
        if ($status === 'Removed') {
            return back()->withInput($request->only('login'))
                ->withErrors(['account' => 'This account has been removed.']);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user);
        $request->session()->regenerate();
        Cookie::queue('circlo_was_signed_in', '1', 60 * 24 * 30);

        // Admins land on the dashboard, students on Home
        return Roles::isAdmin($user)
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('home'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'student_id' => ['required', 'string', 'regex:/^[0-9]{8,15}$/'],
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8',
            'password_confirmation' => 'required|same:password',
        ], [
            'name.required' => 'Enter your full name.',
            'student_id.required' => 'Enter your Student ID.',
            'student_id.regex' => 'Enter a valid Student ID (digits only).',
            'email.required' => 'Enter your email.',
            'email.email' => 'Enter a valid email address.',
            'password.required' => 'Create a password.',
            'password.min' => 'Use at least 8 characters.',
            'password_confirmation.required' => 'Type your password again.',
            'password_confirmation.same' => 'Passwords do not match.',
        ]);

        $email = Str::lower(trim($data['email']));
        $errors = [];
        if (User::where('student_id', $data['student_id'])->exists()) {
            $errors['student_id'] = 'This Student ID is already registered.';
        }
        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            $errors['email'] = 'This email is already registered.';
        }
        if ($errors) {
            return back()->withInput($request->only('name', 'student_id', 'email'))
                ->withErrors($errors)
                ->with('duplicate', true);
        }

        $user = new User();
        $user->name = trim($data['name']);
        $user->student_id = $data['student_id'];
        $user->email = $email;
        $user->password = Hash::make($data['password']);
        if (Schema::hasColumn('users', 'account_status')) {
            $user->account_status = 'Active';
        }
        if (Schema::hasColumn('users', 'member_since')) {
            $user->member_since = today()->toDateString();
        }
        $user->save();

        return redirect()->route('login')->with('status', 'Account created. Log in to continue.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Cookie::queue(Cookie::forget('circlo_was_signed_in'));

        return redirect()->route('login')->with('status', 'You have been logged out.');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        // 1. STUDENT LOGIN - LRN and password
        if ($request->input('login_type') === 'student' || $request->filled('lrn')) {
            $request->validate([
                'lrn' => ['required', 'digits:12'],
                'password' => ['required', 'string'],
            ], [
                'lrn.required' => 'Please enter your 12-digit LRN.',
                'lrn.digits' => 'Your LRN must contain exactly 12 digits.',
                'password.required' => 'Please enter your password.',
            ]);

            $user = User::where('lrn', $request->lrn)
                ->where('role', 'student')
                ->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                return back()->withErrors([
                    'lrn' => 'Invalid LRN or password.',
                ])->onlyInput('lrn');
            }

            Auth::guard('web')->login($user, false);
            $request->session()->regenerate();

            return redirect()->route('student.dashboard');
        }

        // 2. TEACHER LOGIN - Employee ID and password
        if ($request->input('login_type') === 'teacher' || $request->filled('employee_id')) {
            $request->validate([
                'employee_id' => ['required', 'string'],
                'password' => ['required', 'string'],
            ]);

            $teacher = Teacher::where('employee_id', $request->employee_id)->first();

            if ($teacher && Hash::check($request->password, $teacher->password)) {
                Auth::guard('web')->logout();
                Auth::guard('teacher')->login($teacher, false);

                $request->session()->regenerate();

                return redirect()->route('teacher.dashboard');
            }

            return back()->withErrors([
                'employee_id' => 'Invalid Employee ID or password.',
            ])->onlyInput('employee_id');
        }

        // 3. EMAIL / USERNAME LOGIN
        $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = $request->input('email');

        $field = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'username';

        if (Auth::guard('web')->attempt([
            $field => $login,
            'password' => $request->password,
        ], $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard', absolute: false));
        }

        return back()->withErrors([
            'email' => 'Invalid email/username or password.',
        ])->onlyInput('email');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        Auth::guard('teacher')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

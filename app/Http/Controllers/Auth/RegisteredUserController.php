<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\AccessLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, AccessLogger $accessLogger): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'whatsapp_number' => $request->validated('whatsapp_number'),
            'address' => $request->validated('address'),
            'password' => $request->validated('password'),
        ]);

        $accessLogger->record($user, 'register', $request);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}

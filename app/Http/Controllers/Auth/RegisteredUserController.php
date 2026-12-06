<?php

namespace App\Http\Controllers\Auth;

use App\Enums\EgyptGovernorate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\AccessLogger;
use App\Support\LegalPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(LegalPages $legalPages): View
    {
        return view('auth.register', [
            'legalPagesAvailable' => $legalPages->publishedPair() !== null,
            'governorates' => EgyptGovernorate::options(),
        ]);
    }

    public function store(RegisterRequest $request, AccessLogger $accessLogger, LegalPages $legalPages): RedirectResponse
    {
        $pages = $legalPages->publishedPair();

        if ($pages === null) {
            return redirect()->route('register')->withErrors([
                'terms_consent' => 'التسجيل غير متاح حاليًا حتى يتم نشر الشروط وسياسة الخصوصية.',
            ]);
        }

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'whatsapp_number' => $request->validated('whatsapp_number'),
            'address' => $request->validated('address'),
            'governorate' => $request->validated('governorate'),
            'password' => $request->validated('password'),
            'terms_accepted_at' => now(),
            'terms_version' => $pages['terms']->version,
            'privacy_version' => $pages['privacy']->version,
        ]);

        $accessLogger->record($user, 'register', $request);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcceptLegalConsentRequest;
use App\Models\User;
use App\Support\LegalPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LegalConsentController extends Controller
{
    public function show(LegalPages $legalPages): View
    {
        return view('legal.accept-updated', [
            'pages' => $legalPages->publishedPair(),
        ]);
    }

    public function store(AcceptLegalConsentRequest $request, LegalPages $legalPages): RedirectResponse
    {
        $pages = $legalPages->publishedPair();

        if ($pages === null) {
            return back()->withErrors([
                'terms_consent' => 'لا يمكن إتمام الموافقة حاليًا. يرجى المحاولة لاحقًا.',
            ]);
        }

        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $user->forceFill([
            'terms_accepted_at' => now(),
            'terms_version' => $pages['terms']->version,
            'privacy_version' => $pages['privacy']->version,
        ])->save();

        return redirect()->route('home');
    }
}

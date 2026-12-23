<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Post;
use App\Models\User;
use App\Support\AccessLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): View
    {
        $commentPostId = filter_var($request->query('comment_post'), FILTER_VALIDATE_INT);

        if (is_int($commentPostId) && $commentPostId > 0) {
            $post = Post::query()
                ->where('status', PostStatus::Published->value)
                ->whereNotNull('published_at')
                ->find($commentPostId);

            if ($post instanceof Post) {
                $request->session()->put('url.intended', route('home').'#post-'.$post->getKey().'-comments');
            }
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request, AccessLogger $accessLogger): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);
        $user = Auth::getProvider()->retrieveByCredentials($credentials);

        if (! $user instanceof User) {
            // Spend the same time as a real password check so response times do not reveal which emails exist.
            Hash::make($credentials['password']);
        }

        if (! $user instanceof User || ! Auth::getProvider()->validateCredentials($user, $credentials)) {
            return back()
                ->withErrors(['email' => __('auth.failed')])
                ->onlyInput('email');
        }

        if ($user->isBlocked()) {
            return back()
                ->withErrors(['email' => __('ui.account_suspended')])
                ->onlyInput('email');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        DB::table('users')
            ->where('id', Auth::id())
            ->update(['last_seen_at' => now()]);

        $accessLogger->record(User::query()->findOrFail(Auth::id()), 'login', $request);

        return redirect()->intended(route('home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        if ($userId !== null) {
            DB::table('users')
                ->where('id', $userId)
                ->update(['last_seen_at' => null]);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

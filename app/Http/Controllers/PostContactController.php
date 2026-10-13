<?php

namespace App\Http\Controllers;

use App\Actions\ContactPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PostContactController extends Controller
{
    public function store(Request $request, Post $post, ContactPost $contactPost): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            $request->session()->put('url.intended', route('home'));

            return redirect()->route('login');
        }

        abort_unless($user instanceof User, 403);

        return redirect()->away($contactPost->handle($user, $post));
    }
}

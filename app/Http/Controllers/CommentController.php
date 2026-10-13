<?php

namespace App\Http\Controllers;

use App\Actions\CreateComment;
use App\Actions\DeleteComment;
use App\Enums\PostStatus;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class CommentController extends Controller
{
    public function store(Request $request, Post $post, CreateComment $createComment): RedirectResponse
    {
        abort_unless($post->status === PostStatus::Published && $post->published_at !== null, 404);

        $user = $request->user();

        if (! $user instanceof User) {
            $request->session()->put('url.intended', route('posts.show', $post).'#comments');

            return redirect()->route('login');
        }

        $body = $request->input('body');
        $body = is_string($body)
            ? trim(preg_replace(
                '/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/u',
                '',
                str_replace(["\r\n", "\r"], "\n", $body),
            ) ?? '')
            : $body;

        $validated = Validator::make(
            ['body' => $body],
            ['body' => ['required', 'string', 'max:'.(int) config('souq.comments.max_length')]],
            [
                'body.required' => __('validation.comments.body_required'),
                'body.string' => __('validation.comments.body_string'),
                'body.max' => __('validation.comments.body_max', [
                    'max' => (int) config('souq.comments.max_length'),
                ]),
            ],
            ['body' => __('validation.attributes.comment')],
        )->validate();

        Gate::forUser($user)->authorize('create', [Comment::class, $post]);
        $createComment->handle($user, $post, $validated['body']);

        return redirect()
            ->to(route('posts.show', $post).'#comments')
            ->with('status', __('ui.comment_added'));
    }

    public function destroy(Request $request, Comment $comment, DeleteComment $deleteComment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $deleteComment->handle($user, $comment);

        return back()->with('status', __('ui.comment_deleted'));
    }
}

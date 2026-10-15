<?php

namespace App\Http\Controllers;

use App\Actions\CreateComment;
use App\Actions\DeleteComment;
use App\Actions\UpdateComment;
use App\Enums\CommentStatus;
use App\Enums\PostStatus;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    public function index(Request $request, Post $post): JsonResponse|HttpResponse
    {
        abort_unless($post->status === PostStatus::Published && $post->published_at !== null, 404);

        $page = max(1, $request->integer('page', 1));
        $pageSize = $page === 1 ? 5 : 10;
        $offset = $page === 1 ? 0 : 5 + (($page - 2) * 10);
        $comments = $post->comments()
            ->visible()
            ->visibleInThread()
            ->whereNull('parent_id')
            ->with([
                'user:id,name,avatar_path',
                'replies' => fn ($query) => $query->visible()
                    ->with('user:id,name,avatar_path')
                    ->oldest('created_at')
                    ->oldest('id'),
            ])
            ->latest('created_at')
            ->latest('id')
            ->offset($offset)
            ->limit($pageSize + 1)
            ->get();
        $hasMore = $comments->count() > $pageSize;

        if ($hasMore) {
            $comments->pop();
        }

        $html = view('posts._comments-fragment', compact('comments', 'post', 'page', 'hasMore'))->render();
        $nextPage = $hasMore ? $page + 1 : null;

        if ($request->expectsJson()) {
            return response()->json([
                'html' => $html,
                'page' => $page,
                'has_more' => $hasMore,
                'next_page' => $nextPage,
            ]);
        }

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function storeReply(
        Request $request,
        Comment $comment,
        CreateComment $createComment,
    ): RedirectResponse|JsonResponse {
        $comment->loadMissing('post');
        $post = $comment->post;
        abort_unless(
            $comment->parent_id === null
                && $comment->status === CommentStatus::Visible
                && $post?->status === PostStatus::Published
                && $post->published_at !== null,
            404,
        );

        $user = $request->user();

        if (! $user instanceof User) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('ui.login_to_comment')], 401);
            }

            $request->session()->put('url.intended', route('home').'#post-'.$post->getKey().'-comments');

            return redirect()->route('login');
        }

        try {
            $reply = $createComment->handle(
                $user,
                $post,
                $this->validatedCommentBody($request),
                $comment,
            );
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            throw $exception->redirectTo(route('home').'#post-'.$post->getKey().'-comments');
        }

        if ($request->expectsJson()) {
            $reply->load(['user:id,name,avatar_path', 'post:id,user_id']);

            return response()->json([
                'html' => view('posts._comment-item', [
                    'comment' => $reply,
                    'isReply' => true,
                ])->render(),
                'reply_count' => $comment->replies()->visible()->count(),
                'count' => $post->comments()->visible()->visibleInThread()->count(),
            ]);
        }

        return redirect()
            ->to(route('posts.show', $post).'#comments')
            ->with('status', __('ui.comment_reply_added'));
    }

    public function store(Request $request, Post $post, CreateComment $createComment): RedirectResponse|JsonResponse
    {
        abort_unless($post->status === PostStatus::Published && $post->published_at !== null, 404);

        $user = $request->user();

        if (! $user instanceof User) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('ui.login_to_comment')], 401);
            }

            $request->session()->put('url.intended', route('home').'#post-'.$post->getKey().'-comments');

            return redirect()->route('login');
        }

        try {
            $body = $this->validatedCommentBody($request);
            Gate::forUser($user)->authorize('create', [Comment::class, $post]);
            $comment = $createComment->handle($user, $post, $body);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            throw $exception->redirectTo(route('home').'#post-'.$post->getKey().'-comments');
        }

        if ($request->expectsJson()) {
            $comment->load([
                'user:id,name,avatar_path',
                'replies' => fn ($query) => $query->visible()
                    ->with('user:id,name,avatar_path')
                    ->oldest('created_at')
                    ->oldest('id'),
            ]);

            return response()->json([
                'html' => view('posts._comment-item', compact('comment'))->render(),
                'count' => $post->comments()->visible()->visibleInThread()->count(),
            ]);
        }

        return redirect()
            ->to(route('home').'#post-'.$post->getKey().'-comments')
            ->with('status', __('ui.comment_added'));
    }

    public function update(Request $request, Comment $comment, UpdateComment $updateComment): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            $updatedComment = $updateComment->handle(
                $user,
                $comment,
                $this->validatedCommentBody($request),
            );
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            throw $exception->redirectTo(route('home').'#post-'.$comment->post_id.'-comments');
        }

        if ($request->expectsJson()) {
            $updatedComment->load([
                'user:id,name,avatar_path',
                'post:id,user_id',
                'replies' => fn ($query) => $query->visible()
                    ->with('user:id,name,avatar_path')
                    ->oldest('created_at')
                    ->oldest('id'),
            ]);

            return response()->json([
                'html' => view('posts._comment-item', [
                    'comment' => $updatedComment,
                    'isReply' => $updatedComment->parent_id !== null,
                ])->render(),
                'count' => Comment::query()
                    ->visible()
                    ->visibleInThread()
                    ->where('post_id', $comment->post_id)
                    ->count(),
            ]);
        }

        return redirect()
            ->to(route('home').'#post-'.$comment->post_id.'-comments')
            ->with('status', __('ui.comment_updated'));
    }

    public function destroy(Request $request, Comment $comment, DeleteComment $deleteComment): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $postId = $comment->post_id;

        $deleteComment->handle($user, $comment);

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'count' => Comment::query()
                    ->visible()
                    ->visibleInThread()
                    ->where('post_id', $postId)
                    ->count(),
            ]);
        }

        return back()->with('status', __('ui.comment_deleted'));
    }

    private function validatedCommentBody(Request $request): string
    {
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

        return $validated['body'];
    }
}

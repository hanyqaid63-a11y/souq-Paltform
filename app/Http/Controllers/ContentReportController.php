<?php

namespace App\Http\Controllers;

use App\Actions\CreateContentReport;
use App\Enums\PostStatus;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ContentReportController extends Controller
{
    public function createPost(Post $post): View
    {
        abort_unless($post->status === PostStatus::Published && $post->published_at !== null, 404);

        $post->loadMissing([
            'user:id,name,avatar_path',
            'images:id,post_id,path,width,height,size_bytes,sort_order',
        ]);

        return view('posts.reports.create', compact('post'));
    }

    public function storePost(Request $request, Post $post, CreateContentReport $createContentReport): RedirectResponse
    {
        return $this->store($request, $post, $createContentReport);
    }

    public function storeComment(
        Request $request,
        Comment $comment,
        CreateContentReport $createContentReport,
    ): RedirectResponse {
        return $this->store($request, $comment, $createContentReport);
    }

    private function store(
        Request $request,
        Post|Comment $reportable,
        CreateContentReport $createContentReport,
    ): RedirectResponse {
        $reporter = $request->user();
        abort_unless($reporter instanceof User, 403);

        $validated = Validator::make(
            $request->only('reason'),
            ['reason' => ['required', 'string', 'max:2000']],
            [
                'reason.required' => __('ui.report_reason_required'),
                'reason.string' => __('ui.report_reason_required'),
                'reason.max' => __('ui.report_reason_too_long'),
            ],
        )->validate();

        $createContentReport->handle($reporter, $reportable, $validated['reason']);

        return redirect()->route('home')->with('status', __('ui.report_submitted'));
    }
}

<?php

namespace App\Policies;

use App\Enums\CommentStatus;
use App\Enums\PostStatus;
use App\Models\Admin;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;

class CommentPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function view(Admin $admin, Comment $comment): bool
    {
        return true;
    }

    public function create(User $user, Post $post): bool
    {
        return ! $user->isBlocked() && $post->status === PostStatus::Published;
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $user->getKey() === $comment->user_id;
    }

    public function report(User $user, Comment $comment): bool
    {
        return $user->getKey() !== $comment->user_id;
    }

    public function forceDelete(Admin $admin, Comment $comment): bool
    {
        return true;
    }

    public function update(User $user, Comment $comment): bool
    {
        return $user->getKey() === $comment->user_id
            && ! $user->isBlocked()
            && $comment->status === CommentStatus::Visible;
    }

    public function remove(Admin $admin, Comment $comment): bool
    {
        return $comment->status === CommentStatus::Visible;
    }

    public function restore(Admin $admin, Comment $comment): bool
    {
        return $comment->status === CommentStatus::Removed;
    }
}

<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Models\Admin;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function view(Admin $admin, Post $post): bool
    {
        return true;
    }

    public function viewImage(Admin|User $actor, Post $post): bool
    {
        return $actor instanceof Admin
            || ($actor instanceof User && $actor->getKey() === $post->user_id);
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->getKey() === $post->user_id;
    }

    public function forceDelete(Admin $admin, Post $post): bool
    {
        return true;
    }

    public function viewContactMetrics(User $user, Post $post): bool
    {
        return $user->getKey() === $post->user_id
            && $post->status === PostStatus::Published;
    }

    public function approve(Admin $admin, Post $post): bool
    {
        return $post->status === PostStatus::Pending;
    }

    public function reject(Admin $admin, Post $post): bool
    {
        return $post->status === PostStatus::Pending;
    }

    public function remove(Admin $admin, Post $post): bool
    {
        return $post->status === PostStatus::Published;
    }
}

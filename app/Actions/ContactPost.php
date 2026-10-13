<?php

namespace App\Actions;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostContactClick;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ContactPost
{
    public function handle(User $clicker, Post $post): string
    {
        return DB::transaction(function () use ($clicker, $post): string {
            $lockedClicker = User::query()
                ->lockForUpdate()
                ->findOrFail($clicker->getKey());
            abort_if($lockedClicker->isBlocked(), 403);

            $lockedPost = Post::query()
                ->lockForUpdate()
                ->findOrFail($post->getKey());

            abort_unless($lockedPost->status === PostStatus::Published, 404);
            abort_if($lockedPost->user_id === $lockedClicker->getKey(), 403);

            $publisher = $lockedPost->user()->firstOrFail();
            $whatsappNumber = $publisher->whatsapp_number;
            abort_unless(
                is_string($whatsappNumber)
                    && preg_match('/\A01[0125]\d{8}\z/', $whatsappNumber) === 1,
                409,
                __('ui.post_contact_unavailable'),
            );

            PostContactClick::query()->create([
                'post_id' => $lockedPost->getKey(),
                'clicker_id' => $lockedClicker->getKey(),
                'publisher_id' => $publisher->getKey(),
                'created_at' => now(),
            ]);

            $captionExcerpt = Str::limit(trim(strip_tags($lockedPost->caption)), 120, '…');
            $message = 'مرحباً، أود الاستفسار عن منشورك: '.$captionExcerpt;
            $internationalNumber = '20'.substr($whatsappNumber, 1);

            return 'https://wa.me/'.$internationalNumber.'?text='.rawurlencode($message);
        });
    }
}

<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentReport>
 */
class ContentReportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'reportable_type' => Post::class,
            'reportable_id' => Post::factory(),
            'reported_content' => fake()->paragraph(),
            'reason' => fake()->sentence(),
        ];
    }

    public function forComment(Comment $comment): static
    {
        return $this->state([
            'reported_user_id' => $comment->user_id,
            'reported_user_name' => $comment->user->name,
            'reportable_type' => Comment::class,
            'reportable_id' => $comment->getKey(),
            'reported_content' => $comment->body,
        ]);
    }
}

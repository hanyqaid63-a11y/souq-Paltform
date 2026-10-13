<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\PostContactClick;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostContactClick>
 */
class PostContactClickFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'clicker_id' => User::factory(),
            'publisher_id' => User::factory(),
            'created_at' => now(),
        ];
    }
}

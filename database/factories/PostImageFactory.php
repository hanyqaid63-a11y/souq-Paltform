<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\PostImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostImage>
 */
class PostImageFactory extends Factory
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
            'path' => 'posts/1/01J9Y6N1TW2GRQF8P0WSH3J7CA.webp',
            'width' => 1200,
            'height' => 800,
            'size_bytes' => 1024,
            'sort_order' => 0,
        ];
    }
}

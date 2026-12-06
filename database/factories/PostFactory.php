<?php

namespace Database\Factories;

use App\Enums\EgyptGovernorate;
use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'caption' => fake()->paragraph(),
            'governorate' => fake()->randomElement(EgyptGovernorate::cases()),
            'status' => PostStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'published_at' => null,
            'rejection_reason' => null,
        ];
    }
}

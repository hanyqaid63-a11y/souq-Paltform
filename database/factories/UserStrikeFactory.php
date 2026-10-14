<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\Comment;
use App\Models\User;
use App\Models\UserStrike;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserStrike>
 */
class UserStrikeFactory extends Factory
{
    protected $model = UserStrike::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'comment_id' => Comment::factory(),
            'issued_by' => Admin::factory(),
            'reason' => fake()->sentence(),
            'comment_body_snapshot' => fake()->sentence(),
            'revoked_at' => null,
            'revoked_by' => null,
            'revoke_reason' => null,
        ];
    }
}

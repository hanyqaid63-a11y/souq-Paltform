<?php

return [
    'legal' => [
        'require_reacceptance' => false,
    ],
    'access_log_retention_days' => 180,
    'stats' => [
        'new_accounts_7_days' => 7,
        'new_accounts_30_days' => 30,
        'active_user_days' => 7,
        'online_user_minutes' => 5,
    ],
    'presence_heartbeat_seconds' => 45,
    'profile_image' => [
        'avatar_max_kb' => 2048,
        'cover_max_kb' => 4096,
        'avatar_min_px' => 200,
        'cover_min_width_px' => 800,
        'max_dimension_px' => 4000,
        'avatar_output_px' => 400,
        'cover_output_width_px' => 1600,
        'cover_output_height_px' => 600,
    ],
    'posts' => [
        'max_images' => 8,
        'per_day' => 10,
        'max_image_kb' => 5120,
        'min_dimension_px' => 300,
        'max_dimension_px' => 6000,
        'max_pixels' => 24000000,
        'max_png_pixels' => 10000000,
        'output_longest_side_px' => 1600,
    ],
    'contact_tracking' => [
        'today_timezone' => 'Africa/Cairo',
        'unique_clickers_days' => 7,
    ],
    'comments' => [
        'max_length' => 500,
        'per_day' => 100,
        'today_timezone' => 'Africa/Cairo',
        'last_7_days' => 7,
    ],
    'moderation' => [
        'strike_limit' => 3,
    ],
];

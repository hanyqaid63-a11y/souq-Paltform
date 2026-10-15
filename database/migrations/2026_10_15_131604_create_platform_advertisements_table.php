<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('platform_advertisements', function (Blueprint $table) {
            $table->id();
            $table->string('side', 5);
            $table->unsignedTinyInteger('sort_order');
            $table->string('image_path')->nullable();
            $table->string('alt_text')->nullable();
            $table->string('target_url', 2048)->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->unique(['side', 'sort_order']);
        });

        $now = now();
        $positions = [
            ['side' => 'right', 'sort_order' => 1],
            ['side' => 'right', 'sort_order' => 2],
            ['side' => 'right', 'sort_order' => 3],
            ['side' => 'left', 'sort_order' => 1],
            ['side' => 'left', 'sort_order' => 2],
            ['side' => 'left', 'sort_order' => 3],
        ];

        DB::table('platform_advertisements')->insert(array_map(
            fn (array $position): array => [
                ...$position,
                'image_path' => null,
                'alt_text' => null,
                'target_url' => null,
                'is_active' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $positions,
        ));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_advertisements');
    }
};

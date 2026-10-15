<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('platform_advertisements', function (Blueprint $table) {
            $table->renameColumn('target_url', 'whatsapp_number');
        });

        Schema::create('platform_advertisement_clicks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('platform_advertisement_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_advertisement_clicks');

        Schema::table('platform_advertisements', function (Blueprint $table) {
            $table->renameColumn('whatsapp_number', 'target_url');
        });
    }
};

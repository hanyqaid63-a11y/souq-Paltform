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
        Schema::create('site_brandings', function (Blueprint $table): void {
            $table->id();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });

        DB::table('site_brandings')->insert([
            'id' => 1,
            'logo_path' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_brandings');
    }
};

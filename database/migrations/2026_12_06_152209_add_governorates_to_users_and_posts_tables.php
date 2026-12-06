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
        Schema::table('users', function (Blueprint $table) {
            $table->string('governorate', 32)->nullable()->after('address');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->string('governorate', 32)->nullable()->after('caption');
            $table->index(['governorate', 'status', 'published_at'], 'posts_governorate_status_published_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex('posts_governorate_status_published_at_index');
            $table->dropColumn('governorate');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('governorate');
        });
    }
};

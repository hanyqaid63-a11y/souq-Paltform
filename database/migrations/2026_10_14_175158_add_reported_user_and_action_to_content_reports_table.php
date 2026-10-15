<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_reports', function (Blueprint $table): void {
            $table->foreignId('reported_user_id')
                ->nullable()
                ->after('reason')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('reported_user_name')->nullable()->after('reported_user_id');
            $table->string('moderation_action')->nullable()->after('review_note');
        });

        DB::table('content_reports')
            ->orderBy('id')
            ->chunkById(100, function ($reports): void {
                foreach ($reports as $report) {
                    $targetTable = match ($report->reportable_type) {
                        'App\\Models\\Post' => 'posts',
                        'App\\Models\\Comment' => 'comments',
                        default => null,
                    };

                    if ($targetTable === null) {
                        continue;
                    }

                    $userId = DB::table($targetTable)
                        ->where('id', $report->reportable_id)
                        ->value('user_id');
                    $userName = $userId === null
                        ? null
                        : DB::table('users')->where('id', $userId)->value('name');

                    if ($userName !== null) {
                        DB::table('content_reports')
                            ->where('id', $report->id)
                            ->update([
                                'reported_user_id' => $userId,
                                'reported_user_name' => $userName,
                            ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('content_reports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reported_user_id');
            $table->dropColumn(['reported_user_name', 'moderation_action']);
        });
    }
};

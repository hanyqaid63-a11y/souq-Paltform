<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('admins')) {
            throw new RuntimeException('The admins table already exists; refusing to overwrite it.');
        }

        $this->assertActorReferencesAreLegacySupervisors();

        Schema::create('admins', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        DB::table('users')
            ->where('is_admin', true)
            ->orderBy('id')
            ->chunkById(500, function (Collection $legacySupervisors): void {
                DB::table('admins')->insert(
                    $legacySupervisors
                        ->map(fn (object $user): array => [
                            'name' => $user->name,
                            'email' => $user->email,
                            'password' => $user->password,
                            'remember_token' => $user->remember_token,
                            'created_at' => $user->created_at,
                            'updated_at' => $user->updated_at,
                        ])
                        ->all(),
                );
            });

        $this->dropSupervisorForeignKeys();
        $this->remapSupervisorReferences($this->legacyUserIdToAdminIdMap());
        $this->addAdminForeignKeys();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $adminIdToLegacyUserId = $this->adminIdToLegacyUserIdMap();

        $this->dropSupervisorForeignKeys();
        $this->remapSupervisorReferences($adminIdToLegacyUserId);
        $this->addLegacyUserForeignKeys();

        Schema::drop('admins');
    }

    private function assertActorReferencesAreLegacySupervisors(): void
    {
        $invalidBlockedByReference = DB::table('users as blocked_users')
            ->leftJoin('users as actors', 'actors.id', '=', 'blocked_users.blocked_by')
            ->whereNotNull('blocked_users.blocked_by')
            ->where(fn ($query) => $query
                ->whereNull('actors.id')
                ->orWhere('actors.is_admin', false))
            ->exists();

        $invalidModerationActorReference = DB::table('user_moderation_logs as moderation_logs')
            ->leftJoin('users as actors', 'actors.id', '=', 'moderation_logs.admin_id')
            ->whereNotNull('moderation_logs.admin_id')
            ->where(fn ($query) => $query
                ->whereNull('actors.id')
                ->orWhere('actors.is_admin', false))
            ->exists();

        if ($invalidBlockedByReference || $invalidModerationActorReference) {
            throw new RuntimeException(
                'Cannot separate supervisor accounts: an acting-supervisor reference points to a non-supervisor user.',
            );
        }
    }

    /**
     * @return array<int, int>
     */
    private function legacyUserIdToAdminIdMap(): array
    {
        return DB::table('users as legacy_supervisors')
            ->join('admins', 'admins.email', '=', 'legacy_supervisors.email')
            ->where('legacy_supervisors.is_admin', true)
            ->pluck('admins.id', 'legacy_supervisors.id')
            ->mapWithKeys(fn (mixed $adminId, mixed $userId): array => [(int) $userId => (int) $adminId])
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function adminIdToLegacyUserIdMap(): array
    {
        $accounts = DB::table('admins')
            ->leftJoin('users as legacy_supervisors', function ($join): void {
                $join
                    ->on('legacy_supervisors.email', '=', 'admins.email')
                    ->where('legacy_supervisors.is_admin', true);
            })
            ->select([
                'admins.id as admin_id',
                'admins.name as admin_name',
                'admins.email as admin_email',
                'admins.password as admin_password',
                'admins.remember_token as admin_remember_token',
                'admins.created_at as admin_created_at',
                'admins.updated_at as admin_updated_at',
                'legacy_supervisors.id as legacy_user_id',
                'legacy_supervisors.name as legacy_name',
                'legacy_supervisors.password as legacy_password',
                'legacy_supervisors.remember_token as legacy_remember_token',
                'legacy_supervisors.created_at as legacy_created_at',
                'legacy_supervisors.updated_at as legacy_updated_at',
            ])
            ->orderBy('admins.id')
            ->get();

        foreach ($accounts as $account) {
            if (
                $account->legacy_user_id === null
                || $account->admin_name !== $account->legacy_name
                || $account->admin_password !== $account->legacy_password
                || $account->admin_remember_token !== $account->legacy_remember_token
                || $account->admin_created_at !== $account->legacy_created_at
                || $account->admin_updated_at !== $account->legacy_updated_at
            ) {
                throw new RuntimeException(
                    'Cannot roll back supervisor separation safely: an admin no longer matches its legacy user row.',
                );
            }
        }

        return $accounts
            ->mapWithKeys(fn (object $account): array => [
                (int) $account->admin_id => (int) $account->legacy_user_id,
            ])
            ->all();
    }

    /**
     * @param  array<int, int>  $actorIdMap
     */
    private function remapSupervisorReferences(array $actorIdMap): void
    {
        if ($actorIdMap === []) {
            return;
        }

        foreach ([
            'users' => 'blocked_by',
            'user_moderation_logs' => 'admin_id',
        ] as $table => $column) {
            $case = 'CASE '.$column.' ';

            foreach ($actorIdMap as $oldId => $newId) {
                $case .= 'WHEN '.(int) $oldId.' THEN '.(int) $newId.' ';
            }

            $case .= 'END';

            DB::table($table)
                ->whereIn($column, array_map('intval', array_keys($actorIdMap)))
                ->update([$column => DB::raw($case)]);
        }
    }

    private function dropSupervisorForeignKeys(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['blocked_by']);
        });

        Schema::table('user_moderation_logs', function (Blueprint $table): void {
            $table->dropForeign(['admin_id']);
        });
    }

    private function addAdminForeignKeys(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('blocked_by', 'users_blocked_by_admin_foreign')
                ->references('id')
                ->on('admins')
                ->nullOnDelete();
        });

        Schema::table('user_moderation_logs', function (Blueprint $table): void {
            $table->foreign('admin_id', 'user_moderation_logs_admin_id_admin_foreign')
                ->references('id')
                ->on('admins')
                ->nullOnDelete();
        });
    }

    private function addLegacyUserForeignKeys(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('blocked_by', 'users_blocked_by_foreign')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        Schema::table('user_moderation_logs', function (Blueprint $table): void {
            $table->foreign('admin_id', 'user_moderation_logs_admin_id_foreign')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }
};

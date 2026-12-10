<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'portal_user_id')) {
                $table->unsignedBigInteger('portal_user_id')->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('users', 'avatar_url')) {
                $table->text('avatar_url')->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('avatar_url');
            }
            if (!Schema::hasColumn('users', 'is_forum_restricted')) {
                $table->boolean('is_forum_restricted')->default(false)->after('is_verified');
            }
            if (!Schema::hasColumn('users', 'is_blocked')) {
                $table->boolean('is_blocked')->default(false)->after('is_forum_restricted');
            }
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role', 50)->default('Peserta')->after('is_blocked');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['portal_user_id', 'avatar_url', 'is_verified', 'is_forum_restricted', 'is_blocked', 'role'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('direct_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('direct_messages', 'edited_at')) {
                $table->timestamp('edited_at')->nullable()->after('read_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('direct_messages', function (Blueprint $table) {
            if (Schema::hasColumn('direct_messages', 'edited_at')) {
                $table->dropColumn('edited_at');
            }
        });
    }
};

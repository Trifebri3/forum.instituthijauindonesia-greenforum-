<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('is_radar_enabled')->default(false);
            $table->string('visibility_scope', 24)->default('everyone'); // everyone, followers, same_program, hidden
            $table->timestamp('consent_accepted_at')->nullable();
            $table->string('city', 120)->nullable()->index();
            $table->string('province', 120)->nullable()->index();
            $table->text('encrypted_coordinates')->nullable();
            $table->decimal('lat_rounded', 7, 3)->nullable();
            $table->decimal('lng_rounded', 8, 3)->nullable();
            $table->timestamp('last_active_at')->nullable()->index();
            $table->timestamps();

            $table->index(['is_radar_enabled', 'lat_rounded', 'lng_rounded'], 'idx_radar_geo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_locations');
    }
};

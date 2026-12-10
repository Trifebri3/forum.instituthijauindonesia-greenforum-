<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username', 80)->nullable()->unique()->after('name');
            }
            if (!Schema::hasColumn('users', 'bio')) {
                $table->string('bio', 300)->nullable()->after('avatar_url');
            }
            if (!Schema::hasColumn('users', 'location')) {
                $table->string('location', 120)->nullable()->after('bio');
            }
            if (!Schema::hasColumn('users', 'managed_program_ids')) {
                $table->json('managed_program_ids')->nullable()->after('role');
            }
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('following_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['follower_id', 'following_id']);
        });

        Schema::create('communities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('category', 80)->default('Climate & Environment');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_official')->default(true);
            $table->timestamps();
        });

        Schema::create('community_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 24)->default('member'); // member, admin
            $table->timestamps();
            $table->unique(['community_id', 'user_id']);
        });

        Schema::table('discussions', function (Blueprint $table) {
            if (!Schema::hasColumn('discussions', 'community_id')) {
                $table->foreignId('community_id')->nullable()->after('repost_of_id')->constrained('communities')->nullOnDelete();
            }
            if (!Schema::hasColumn('discussions', 'is_pinned')) {
                $table->boolean('is_pinned')->default(false)->after('image_path');
            }
            if (!Schema::hasColumn('discussions', 'views_count')) {
                $table->unsignedInteger('views_count')->default(0)->after('shares_count');
            }
        });

        Schema::create('discussion_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_id')->constrained('discussions')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('media_type', 20)->default('image');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('hashtags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->unsignedInteger('posts_count')->default(0);
            $table->timestamps();
        });

        Schema::create('discussion_hashtags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_id')->constrained('discussions')->cascadeOnDelete();
            $table->foreignId('hashtag_id')->constrained('hashtags')->cascadeOnDelete();
            $table->unique(['discussion_id', 'hashtag_id']);
        });

        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_id')->constrained('discussions')->cascadeOnDelete();
            $table->string('question', 255);
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('poll_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->string('label', 160);
            $table->unsignedInteger('votes_count')->default(0);
            $table->timestamps();
        });

        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->foreignId('poll_option_id')->constrained('poll_options')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['poll_id', 'user_id']);
        });

        Schema::create('direct_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['sender_id', 'recipient_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('direct_messages');
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');
        Schema::dropIfExists('discussion_hashtags');
        Schema::dropIfExists('hashtags');
        Schema::dropIfExists('discussion_media');
        Schema::table('discussions', function (Blueprint $table) {
            if (Schema::hasColumn('discussions', 'community_id')) {
                $table->dropConstrainedForeignId('community_id');
            }
            foreach (['is_pinned', 'views_count'] as $col) {
                if (Schema::hasColumn('discussions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('community_members');
        Schema::dropIfExists('communities');
        Schema::dropIfExists('follows');
        Schema::table('users', function (Blueprint $table) {
            foreach (['username', 'bio', 'location', 'managed_program_ids'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

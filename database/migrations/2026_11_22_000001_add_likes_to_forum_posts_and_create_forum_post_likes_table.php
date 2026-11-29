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
        if (!Schema::hasColumn('forum_posts', 'likes')) {
            Schema::table('forum_posts', function (Blueprint $table) {
                $table->unsignedBigInteger('likes')->default(0)->after('views');
            });
        }

        if (!Schema::hasTable('forum_post_likes')) {
            Schema::create('forum_post_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_forum_post')->constrained('forum_posts')->onDelete('cascade');
                $table->foreignId('id_user')->constrained('users')->onDelete('cascade');
                $table->timestamps();

                $table->unique(['id_forum_post', 'id_user']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forum_post_likes');

        if (Schema::hasColumn('forum_posts', 'likes')) {
            Schema::table('forum_posts', function (Blueprint $table) {
                $table->dropColumn('likes');
            });
        }
    }
};

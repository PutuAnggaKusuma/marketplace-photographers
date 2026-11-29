<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_post_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_forum_post')->constrained('forum_posts')->onDelete('cascade');
            $table->foreignId('id_user')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['id_forum_post', 'id_user']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_post_likes');
    }
};

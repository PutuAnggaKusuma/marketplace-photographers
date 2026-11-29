<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ForumPostLike extends Model
{
    use HasFactory;

    protected $table = 'forum_post_likes';

    protected $fillable = [
        'id_forum_post',
        'id_user',
    ];

    public function post()
    {
        return $this->belongsTo(ForumPost::class, 'id_forum_post');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}

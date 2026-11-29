<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ForumPost;
use App\Models\ForumComment;
use App\Models\ForumPostMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ForumController extends Controller
{
    /**
     * Tampilkan Halaman Utama Komunitas Forum Diskusi (Mirip AnalisAnggaran UI).
     */
    public function index(Request $request)
    {
        $search = $request->query('q', '');
        $category = $request->query('cat', 'semua');
        $sort = $request->query('sort', 'terbaru');

        $query = ForumPost::with(['user', 'comments.user', 'medias']);

        if ($sort === 'terpopuler') {
            $query->withCount('comments')->orderBy('comments_count', 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if (!empty($category) && $category !== 'semua') {
            $query->where('kategori', $category);
        }

        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 10;
        }

        $posts = $query->paginate($perPage)->withQueryString();
        $totalPosts = ForumPost::count();

        // Popular Categories List for Sidebar (Real Accurate Counts)
        $categoriesList = [
            ['name' => 'Teknik Fotografi', 'slug' => 'teknis', 'count' => ForumPost::where('kategori', 'teknis')->count()],
            ['name' => 'Spot Foto', 'slug' => 'spot_foto', 'count' => ForumPost::where('kategori', 'spot_foto')->count()],
            ['name' => 'Peralatan Kamera', 'slug' => 'peralatan', 'count' => ForumPost::where('kategori', 'peralatan')->count()],
            ['name' => 'Diskusi Umum', 'slug' => 'lainnya', 'count' => ForumPost::where('kategori', 'lainnya')->count()],
        ];

        return view('public.forum.index', compact('posts', 'search', 'category', 'sort', 'totalPosts', 'categoriesList'));
    }

    /**
     * Tampilkan Detail Postingan & Diskusi Komentar.
     */
    public function show(Request $request, $id)
    {
        $commentSort = $request->query('comment_sort', 'newest');

        $post = ForumPost::withCount(['comments' => fn ($q) => $q->whereNull('parent_id')])
            ->with([
                'user', 
                'medias',
                'comments' => function ($q) use ($commentSort) {
                    $q->whereNull('parent_id');
                    if ($commentSort === 'popular') {
                        $q->orderBy('likes', 'desc')->orderBy('created_at', 'desc');
                    } else {
                        $q->orderBy('created_at', 'desc');
                    }
                    $q->with(['user', 'replies.user']);
                }
            ])->findOrFail($id);

        // Catat views secara kredibel: kecualikan author sendiri & cegah manipulasi spam F5 per sesi browser
        $sessionKey = 'viewed_forum_topic_' . $post->id;
        $isAuthor = Auth::check() && ((int) Auth::id() === (int) $post->id_user);

        if (!$isAuthor && !session()->has($sessionKey)) {
            $post->increment('views');
            session()->put($sessionKey, true);
        }
        
        $isLikedByCurrentUser = Auth::check() ? $post->isLikedBy(Auth::user()) : false;

        // Rekomendasi Topik Forum: Kategori Serupa Terlebih Dahulu, Fallback Topik Terbaru
        $limit = 5;
        $relatedPosts = ForumPost::with('medias')
            ->where('id', '!=', $post->id)
            ->where('kategori', $post->kategori)
            ->latest()
            ->take($limit)
            ->get();

        if ($relatedPosts->count() < $limit) {
            $needed = $limit - $relatedPosts->count();
            $excludeIds = $relatedPosts->pluck('id')->push($post->id)->all();

            $fallbackPosts = ForumPost::with('medias')
                ->whereNotIn('id', $excludeIds)
                ->latest()
                ->take($needed)
                ->get();

            $relatedPosts = $relatedPosts->concat($fallbackPosts);
        }

        $categoriesList = [
            ['name' => 'Teknik Fotografi', 'slug' => 'teknis', 'count' => ForumPost::where('kategori', 'teknis')->count()],
            ['name' => 'Spot Foto', 'slug' => 'spot_foto', 'count' => ForumPost::where('kategori', 'spot_foto')->count()],
            ['name' => 'Peralatan Kamera', 'slug' => 'peralatan', 'count' => ForumPost::where('kategori', 'peralatan')->count()],
            ['name' => 'Diskusi Umum', 'slug' => 'lainnya', 'count' => ForumPost::where('kategori', 'lainnya')->count()],
        ];

        return view('public.forum.show', compact('post', 'relatedPosts', 'categoriesList', 'commentSort', 'isLikedByCurrentUser'));
    }

    /**
     * Buat Topik Diskusi Baru di Forum.
     */
    public function storePost(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->guest(route('login'))->with('error', 'Silakan login terlebih dahulu untuk berdiskusi.');
        }

        $request->validate([
            'judul' => 'required|string|min:5|max:255',
            'kategori' => 'nullable|string|in:teknis,spot_foto,peralatan,lainnya',
            'deskripsi' => 'required|string|min:10',
            'foto_files' => 'nullable|array|max:5',
            'foto_files.*' => 'image|mimes:jpeg,jpg,png,webp|max:10240',
        ], [
            'judul.required' => 'Judul diskusi harus diisi.',
            'deskripsi.required' => 'Isi topik diskusi harus dituliskan.',
            'foto_files.max' => 'Maksimal 5 foto yang dapat diunggah.',
            'foto_files.*.image' => 'File harus berupa gambar.',
            'foto_files.*.mimes' => 'Format foto harus berupa JPG, JPEG, PNG, atau WEBP.',
            'foto_files.*.max' => 'Ukuran setiap foto maksimal 10MB.',
        ]);

        $post = ForumPost::create([
            'id_user' => $user->id,
            'judul' => trim($request->judul),
            'kategori' => $request->input('kategori', 'lainnya'),
            'deskripsi' => trim($request->deskripsi),
        ]);

        if ($request->hasFile('foto_files')) {
            $files = array_slice($request->file('foto_files'), 0, 5);
            foreach ($files as $file) {
                if ($file && $file->isValid()) {
                    $path = $file->store('forum/posts', 'public');
                    ForumPostMedia::create([
                        'id_forum_post' => $post->id,
                        'foto' => $path,
                    ]);
                }
            }
        }

        return redirect()->route('public.forum.show', $post->id)->with('success', 'Topik diskusi baru berhasil diterbitkan di forum!');
    }

    /**
     * Tambah Balasan Komentar pada Postingan Forum.
     */
    public function storeComment(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan masuk ke akun Anda untuk memberikan komentar.'
                ], 401);
            }
            return redirect()->guest(route('login'))->with('error', 'Silakan login untuk membalas diskusi.');
        }

        $post = ForumPost::findOrFail($id);

        $request->validate([
            'comment' => 'required|string|min:3|max:1000',
            'parent_id' => 'nullable|exists:forum_comments,id',
        ], [
            'comment.required' => 'Tuliskan balasan komentar Anda.',
            'comment.min' => 'Komentar minimal 3 karakter.',
            'comment.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $parentId = null;
        if ($request->filled('parent_id')) {
            $parentComment = ForumComment::where('id', $request->parent_id)
                ->where('id_forum_post', $post->id)
                ->first();
            if ($parentComment) {
                // If the target comment is already a reply, link to root comment to maintain 1-level clean indentation
                $parentId = $parentComment->parent_id ?? $parentComment->id;
            }
        }

        $comment = ForumComment::create([
            'id_forum_post' => $post->id,
            'id_user' => $user->id,
            'parent_id' => $parentId,
            'comment' => trim($request->comment),
        ]);

        if ($post->id_user && (int) $post->id_user !== (int) $user->id) {
            \App\Models\Notification::send(
                $post->id_user,
                $parentId ? 'Tanggapan Baru di Topik Forum' : 'Balasan Baru di Forum',
                "{$user->nama} menanggapi topik diskusi Anda: '{$post->judul}'.",
                'forum_reply',
                route('public.forum.show', $post->id)
            );
        }

        if ($parentId) {
            $parent = ForumComment::find($parentId);
            if ($parent && $parent->id_user && (int) $parent->id_user !== (int) $user->id && (int) $parent->id_user !== (int) $post->id_user) {
                \App\Models\Notification::send(
                    $parent->id_user,
                    'Balasan Komentar di Forum',
                    "{$user->nama} membalas komentar Anda pada topik: '{$post->judul}'.",
                    'forum_reply',
                    route('public.forum.show', $post->id)
                );
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            $comment->load(['user', 'replies.user']);
            $isHoldPhotographer = $user->isHoldPhotographer();
            $isClientUser = $user->isClient();
            $totalCommentsCount = $post->comments()->whereNull('parent_id')->count();

            if ($parentId) {
                return response()->json([
                    'success' => true,
                    'message' => 'Balasan komentar berhasil dikirimkan.',
                    'is_reply' => true,
                    'parent_id' => $parentId,
                    'reply_html' => view('public.forum._reply_item', [
                        'reply' => $comment,
                        'isHoldPhotographer' => $isHoldPhotographer,
                    ])->render(),
                    'comments_count' => $totalCommentsCount,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Komentar berhasil dikirimkan.',
                'is_reply' => false,
                'comment_html' => view('public.forum._comment_item', [
                    'comment' => $comment,
                    'post' => $post,
                    'isHoldPhotographer' => $isHoldPhotographer,
                    'isClientUser' => $isClientUser,
                ])->render(),
                'comments_count' => $totalCommentsCount,
            ]);
        }

        return redirect()->back()->with('success', 'Balasan komentar berhasil dikirimkan.');
    }

    public function likePost($id)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan masuk ke akun Anda terlebih dahulu.'
            ], 401);
        }

        $userId = Auth::id();

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $userId) {
            $post = ForumPost::where('id', $id)->lockForUpdate()->firstOrFail();

            $existingLike = \App\Models\ForumPostLike::where('id_forum_post', $post->id)
                ->where('id_user', $userId)
                ->first();

            if ($existingLike) {
                $existingLike->delete();
                $isLiked = false;
                $message = 'Batal menyukai diskusi.';
            } else {
                \App\Models\ForumPostLike::firstOrCreate([
                    'id_forum_post' => $post->id,
                    'id_user' => $userId,
                ]);
                $isLiked = true;
                $message = 'Diskusi berhasil disukai.';
            }

            $likesCount = \App\Models\ForumPostLike::where('id_forum_post', $post->id)->count();
            $post->update(['likes' => $likesCount]);

            return [
                'post' => $post,
                'isLiked' => $isLiked,
                'message' => $message,
                'likesCount' => $likesCount,
            ];
        });

        $post = $result['post'];
        $isLiked = $result['isLiked'];
        $message = $result['message'];

        // Notifikasi hanya saat menyukai postingan (bukan unlike), dan bukan postingan sendiri
        if ($isLiked && $post->id_user && (int) $post->id_user !== (int) $userId) {
            $user = Auth::user();
            \App\Models\Notification::send(
                $post->id_user,
                'Suka Baru pada Diskusi',
                "{$user->nama} menyukai topik diskusi Anda: '{$post->judul}'.",
                'forum_like',
                route('public.forum.show', $post->id)
            );
        }

        return response()->json([
            'success' => true,
            'is_liked' => $isLiked,
            'likes_count' => (int) $result['likesCount'],
            'message' => $message,
        ]);
    }

    public function likeComment($id)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $userId = Auth::id();
        $result = $this->toggleCommentVote((int) $id, $userId, 'like');
        $comment = $result['comment'];
        $userVote = $result['user_vote'];

        // Notifikasi hanya saat menyukai komentar/balasan (bukan unlike atau dislike), dan bukan komentar sendiri
        if ($userVote === 'like' && $comment->id_user && (int) $comment->id_user !== (int) $userId) {
            $user = Auth::user();
            $post = $comment->post;
            $postTitle = $post ? $post->judul : 'diskusi';
            $isReply = !empty($comment->parent_id);

            \App\Models\Notification::send(
                $comment->id_user,
                $isReply ? 'Suka Baru pada Balasan' : 'Suka Baru pada Komentar',
                $isReply 
                    ? "{$user->nama} menyukai balasan komentar Anda di topik: '{$postTitle}'."
                    : "{$user->nama} menyukai komentar Anda di topik: '{$postTitle}'.",
                'forum_like',
                $post ? route('public.forum.show', $post->id) : null
            );
        }

        return response()->json([
            'success' => true,
            'user_vote' => $userVote,
            'likes' => (int) $comment->likes,
            'dislikes' => (int) $comment->dislikes
        ]);
    }

    public function dislikeComment($id)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $result = $this->toggleCommentVote((int) $id, (int) Auth::id(), 'dislike');
        $comment = $result['comment'];

        return response()->json([
            'success' => true,
            'user_vote' => $result['user_vote'],
            'likes' => (int) $comment->likes,
            'dislikes' => (int) $comment->dislikes
        ]);
    }

    /**
     * Toggle vote like/dislike komentar secara atomik untuk mencegah race condition.
     */
    private function toggleCommentVote(int $commentId, int $userId, string $targetVote): array
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($commentId, $userId, $targetVote) {
            $comment = ForumComment::where('id', $commentId)->lockForUpdate()->firstOrFail();
            $voteKey = "forum_comment_vote_{$userId}_{$commentId}";
            $existingVote = Cache::get($voteKey);

            $oppositeVote = $targetVote === 'like' ? 'dislike' : 'like';
            $targetCol = $targetVote === 'like' ? 'likes' : 'dislikes';
            $oppositeCol = $targetVote === 'like' ? 'dislikes' : 'likes';

            if ($existingVote === $targetVote) {
                if ($comment->{$targetCol} > 0) {
                    $comment->decrement($targetCol);
                }
                Cache::forget($voteKey);
                $userVote = null;
            } elseif ($existingVote === $oppositeVote) {
                if ($comment->{$oppositeCol} > 0) {
                    $comment->decrement($oppositeCol);
                }
                $comment->increment($targetCol);
                Cache::put($voteKey, $targetVote, now()->addYear());
                $userVote = $targetVote;
            } else {
                $comment->increment($targetCol);
                Cache::put($voteKey, $targetVote, now()->addYear());
                $userVote = $targetVote;
            }

            $comment->refresh();

            return [
                'comment' => $comment,
                'user_vote' => $userVote,
            ];
        });
    }

    /**
     * Laporkan Komentar yang Melanggar Pedoman Komunitas.
     */
    public function reportComment(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->guest(route('login'))->with('error', 'Silakan login untuk melaporkan komentar.');
        }

        $request->validate([
            'kategori' => 'required|string|in:spam,harassment,inappropriate,misinformation,other',
            'alasan' => 'nullable|string|max:500',
        ], [
            'kategori.required' => 'Pilih kategori pelanggaran.',
            'kategori.in' => 'Kategori pelanggaran tidak valid.',
        ]);

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id, $user) {
            $comment = ForumComment::lockForUpdate()->findOrFail($id);

            if ((int) $comment->id_user === (int) $user->id) {
                return ['error' => 'Anda tidak dapat melaporkan komentar Anda sendiri.'];
            }

            $alreadyReported = \App\Models\ForumCommentReport::where('id_comment', $comment->id)
                ->where('id_user', $user->id)
                ->where('status', 'pending')
                ->exists();

            if ($alreadyReported) {
                return ['error' => 'Anda sudah pernah melaporkan komentar ini sebelumnya.'];
            }

            \App\Models\ForumCommentReport::create([
                'id_comment' => $comment->id,
                'id_user' => $user->id,
                'kategori' => $request->kategori,
                'alasan' => trim((string) $request->alasan),
                'status' => 'pending',
            ]);

            // Auto-flagging / Soft-hide jika mencapai threshold >= 3 laporan pending aktif
            $totalReports = \App\Models\ForumCommentReport::where('id_comment', $comment->id)
                ->where('status', 'pending')
                ->count();

            $justHidden = false;
            if ($totalReports >= 3 && !$comment->is_hidden) {
                $comment->update(['is_hidden' => true]);
                $justHidden = true;
            }

            return ['ok' => true, 'comment' => $comment, 'totalReports' => $totalReports, 'justHidden' => $justHidden];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        if (!empty($txResult['justHidden'])) {
            $comment = $txResult['comment'];
            $totalReports = $txResult['totalReports'];
            $admins = \App\Models\User::whereIn('role', ['admin', 'super_admin'])->get();
            foreach ($admins as $adm) {
                \App\Models\Notification::create([
                    'id_user' => $adm->id,
                    'type' => 'forum_report',
                    'title' => 'Komentar Forum Disembunyikan',
                    'message' => "Komentar telah menerima {$totalReports} laporan dan disembunyikan otomatis. Menunggu peninjauan admin.",
                    'data' => [
                        'comment_id' => $comment->id,
                        'url' => route('admin.forum', ['tab' => 'reports'])
                    ],
                    'is_read' => false,
                ]);
            }
        }

        return redirect()->back()->with('success', 'Laporan berhasil dikirim dan akan ditinjau oleh tim admin.');
    }

    /**
     * Hapus Komentar oleh Pembuat Komentar Sendiri.
     */
    public function deleteComment(Request $request, $id)
    {
        $user = Auth::user();
        $comment = ForumComment::findOrFail($id);

        if ((int) $comment->id_user !== (int) $user->id && !in_array($user->role, ['admin', 'super_admin'])) {
            abort(403, 'Aksi tidak diizinkan.');
        }

        $targetIds = $comment->replies()->pluck('id')->push($comment->id)->all();
        \App\Models\ForumCommentReport::whereIn('id_comment', $targetIds)
            ->where('status', 'pending')
            ->update(['status' => 'dismissed']);

        $comment->replies()->delete();
        $comment->delete();
        return redirect()->back()->with('success', 'Komentar Anda berhasil dihapus.');
    }

    /**
     * Hapus Topik Diskusi oleh Pembuat Topik Sendiri.
     */
    public function deletePost($id)
    {
        $user = Auth::user();
        $post = ForumPost::with('medias')->findOrFail($id);

        if ((int) $post->id_user !== (int) $user->id && !in_array($user->role, ['admin', 'super_admin'])) {
            abort(403, 'Aksi tidak diizinkan.');
        }

        foreach ($post->medias as $media) {
            if ($media->foto) {
                $storagePath = str_contains($media->foto, '/storage/')
                    ? ltrim(str_replace(asset('storage/'), '', $media->foto), '/')
                    : ltrim($media->foto, '/');

                if ($storagePath && \Illuminate\Support\Facades\Storage::disk('public')->exists($storagePath)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($storagePath);
                }
            }
        }

        $commentIds = $post->comments()->pluck('id');
        if ($commentIds->isNotEmpty()) {
            \App\Models\ForumCommentReport::whereIn('id_comment', $commentIds)->delete();
        }
        \App\Models\ForumPostLike::where('id_forum_post', $post->id)->delete();

        $post->medias()->delete();
        $post->comments()->delete();
        $post->delete();

        return redirect()->route('public.forum.index')->with('success', 'Topik diskusi berhasil dihapus.');
    }
}
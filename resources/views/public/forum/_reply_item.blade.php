@php
  $isHoldPhotographer = $isHoldPhotographer ?? (auth()->check() && auth()->user()->isHoldPhotographer());
@endphp

<div class="pt-2 first:pt-0" 
     x-data="{ 
       replyLikes: {{ $reply->likes ?? 0 }}, 
       replyDislikes: {{ $reply->dislikes ?? 0 }}, 
       rLiked: {{ (auth()->check() && \Illuminate\Support\Facades\Cache::get('forum_comment_vote_' . auth()->id() . '_' . $reply->id) === 'like') ? 'true' : 'false' }}, 
       rDisliked: {{ (auth()->check() && \Illuminate\Support\Facades\Cache::get('forum_comment_vote_' . auth()->id() . '_' . $reply->id) === 'dislike') ? 'true' : 'false' }}, 
       rMenuOpen: false,
       toggleReplyLike() {
         fetch('/forum/comment/{{ $reply->id }}/like', {
           method: 'POST',
           headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
         })
         .then(res => {
           if (res.status === 401) { handleGuestClick(); throw new Error('Unauthorized'); }
           return res.json();
         })
         .then(data => {
           if (data.success) {
             this.replyLikes = data.likes;
             this.replyDislikes = data.dislikes;
             this.rLiked = (data.user_vote === 'like');
             this.rDisliked = (data.user_vote === 'dislike');
           }
         })
         .catch(() => {});
       },
       toggleReplyDislike() {
         fetch('/forum/comment/{{ $reply->id }}/dislike', {
           method: 'POST',
           headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
         })
         .then(res => {
           if (res.status === 401) { handleGuestClick(); throw new Error('Unauthorized'); }
           return res.json();
         })
         .then(data => {
           if (data.success) {
             this.replyLikes = data.likes;
             this.replyDislikes = data.dislikes;
             this.rLiked = (data.user_vote === 'like');
             this.rDisliked = (data.user_vote === 'dislike');
           }
         })
         .catch(() => {});
       }
     }">
  <div class="flex items-start gap-2.5">
    <x-user-avatar :user="$reply->user" size="w-7 h-7 sm:w-8 sm:h-8" class="mt-0.5" />
    <div class="flex-1 min-w-0">
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 flex-wrap">
          <h5 class="font-extrabold text-xs text-gray-900 dark:text-white line-clamp-1">{{ $reply->user->nama ?? 'Anggota Komunitas' }}</h5>
          <span class="text-[10px] font-bold text-gray-400 dark:text-gray-500">{{ $reply->created_at->format('M d, Y') }}</span>
        </div>
        
        <!-- Three-dots kebab menu for reply -->
        <div class="relative" @click.away="rMenuOpen = false">
          <button type="button" @click="rMenuOpen = !rMenuOpen" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700/50 transition cursor-pointer">
            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>
          </button>
          <div x-show="rMenuOpen" x-cloak class="absolute right-0 mt-1 w-40 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-100 dark:border-gray-700/80 py-1 z-30 divide-y divide-gray-100 dark:divide-gray-700/50">
            <div class="py-0.5">
              <button type="button" @click="copyComment({{ json_encode($reply->comment) }}); rMenuOpen = false;" class="w-full text-left px-3 py-1.5 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">Salin Teks</button>
            </div>
            @auth
              @if(auth()->id() !== $reply->id_user)
                <div class="py-0.5">
                  @if($isHoldPhotographer)
                    <button type="button" @click="rMenuOpen = false; openPhotographerHoldModal('melaporkan komentar forum');" class="w-full text-left px-3 py-1.5 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">Laporkan</button>
                  @else
                    <button type="button" @click="openReportModal({{ $reply->id }}, {{ json_encode($reply->user->nama ?? 'Anggota Komunitas') }}, {{ json_encode(Str::limit($reply->comment, 80)) }}); rMenuOpen = false;" class="w-full text-left px-3 py-1.5 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">Laporkan</button>
                  @endif
                </div>
              @else
                <div class="py-0.5">
                  <button type="button" @click="$dispatch('open-confirm-modal', { title: 'Hapus Balasan?', message: 'Apakah Anda yakin ingin menghapus balasan komentar ini?', confirmText: 'Ya, Hapus Balasan', type: 'danger', actionUrl: '{{ route('public.forum.comment.delete', $reply->id) }}', method: 'POST' })" class="w-full text-left px-3 py-1.5 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer">Hapus</button>
                </div>
              @endif
            @else
              <div class="py-0.5">
                <button type="button" @click="rMenuOpen = false; handleGuestClick();" class="w-full text-left px-3 py-1.5 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">Laporkan</button>
              </div>
            @endauth
          </div>
        </div>
      </div>

      <!-- Reply Comment Text -->
      @if($reply->is_hidden)
        <div class="mt-0.5 p-2 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 text-[11px] text-gray-500 italic">
          Komentar ini disembunyikan sementara.
        </div>
      @else
        <p class="mt-0.5 text-xs text-gray-800 dark:text-gray-200 leading-relaxed whitespace-pre-line">{{ trim($reply->comment) }}</p>
      @endif

      <!-- Reply Action Row (Likes, Dislikes, Reply back) -->
      <div class="mt-1 flex items-center gap-3.5 text-[11px] font-semibold text-gray-500 dark:text-gray-400">
        @auth
          @if($isHoldPhotographer)
            <button type="button"
                    @click="openPhotographerHoldModal('menyukai komentar forum')"
                    class="flex items-center gap-1 text-gray-600 dark:text-gray-300 hover:text-amber-500 transition cursor-pointer">
              <svg class="w-3.5 h-3.5 text-gray-400 hover:text-amber-500" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
              <span x-text="replyLikes"></span>
            </button>
            <button type="button"
                    @click="openPhotographerHoldModal('memberi tanda tidak suka pada komentar forum')"
                    class="flex items-center gap-1 text-gray-600 dark:text-gray-300 hover:text-red-500 transition cursor-pointer">
              <svg class="w-3.5 h-3.5 transform rotate-180 text-gray-400 hover:text-red-500" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
              <span x-text="replyDislikes"></span>
            </button>
            <button type="button" @click="openPhotographerHoldModal('membalas komentar forum')" class="flex items-center gap-1 hover:text-amber-500 transition cursor-pointer">
              <span>Reply</span>
            </button>
          @else
            <button type="button" 
                    @click="toggleReplyLike()" 
                    :class="rLiked ? 'text-amber-500 font-black' : 'text-gray-600 dark:text-gray-300 hover:text-amber-500'" 
                    class="flex items-center gap-1 transition cursor-pointer">
              <svg class="w-3.5 h-3.5" :class="rLiked ? 'text-amber-500 fill-current' : 'text-gray-400 hover:text-amber-500'" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
              <span x-text="replyLikes"></span>
            </button>
            <button type="button" 
                    @click="toggleReplyDislike()" 
                    :class="rDisliked ? 'text-red-500 font-black' : 'text-gray-600 dark:text-gray-300 hover:text-red-500'" 
                    class="flex items-center gap-1 transition cursor-pointer">
              <svg class="w-3.5 h-3.5 transform rotate-180" :class="rDisliked ? 'text-red-500 fill-current' : 'text-gray-400 hover:text-red-500'" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
              <span x-text="replyDislikes"></span>
            </button>
            <button type="button" @click="replyOpen = true" class="flex items-center gap-1 hover:text-amber-500 transition cursor-pointer">
              <span>Reply</span>
            </button>
          @endif
        @else
          <button type="button" @click="handleGuestClick()" class="flex items-center gap-1 hover:text-amber-500 transition cursor-pointer">
            <svg class="w-3.5 h-3.5 text-gray-400" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
            <span x-text="replyLikes"></span>
          </button>
          <button type="button" @click="handleGuestClick()" class="flex items-center gap-1 hover:text-red-500 transition cursor-pointer">
            <svg class="w-3.5 h-3.5 text-gray-400 transform rotate-180" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
            <span x-text="replyDislikes"></span>
          </button>
          <button type="button" @click="handleGuestClick()" class="flex items-center gap-1 hover:text-amber-500 transition cursor-pointer">
            <span>Reply</span>
          </button>
        @endauth
      </div>
    </div>
  </div>
</div>

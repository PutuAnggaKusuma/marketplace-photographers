@php
  $isHoldPhotographer = $isHoldPhotographer ?? (auth()->check() && auth()->user()->isHoldPhotographer());
@endphp

<div class="py-4 first:pt-0 last:pb-0" 
     data-likes="{{ $comment->likes ?? 0 }}"
     :data-likes="likesCount"
     data-time="{{ $comment->created_at->timestamp }}"
     x-data="{ 
       likesCount: {{ $comment->likes ?? 0 }}, 
       dislikesCount: {{ $comment->dislikes ?? 0 }}, 
       liked: {{ (auth()->check() && \Illuminate\Support\Facades\Cache::get('forum_comment_vote_' . auth()->id() . '_' . $comment->id) === 'like') ? 'true' : 'false' }}, 
       disliked: {{ (auth()->check() && \Illuminate\Support\Facades\Cache::get('forum_comment_vote_' . auth()->id() . '_' . $comment->id) === 'dislike') ? 'true' : 'false' }}, 
       menuOpen: false, 
       replyOpen: false, 
       showReplies: false,
       repliesCount: {{ $comment->replies ? $comment->replies->count() : 0 }},
       toggleLike() {
         fetch('/forum/comment/{{ $comment->id }}/like', {
           method: 'POST',
           headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
         })
         .then(res => {
           if (res.status === 401) { handleGuestClick(); throw new Error('Unauthorized'); }
           return res.json();
         })
         .then(data => {
           if (data.success) {
             this.likesCount = data.likes;
             this.dislikesCount = data.dislikes;
             this.liked = (data.user_vote === 'like');
             this.disliked = (data.user_vote === 'dislike');
           }
         })
         .catch(() => {});
       },
       toggleDislike() {
         fetch('/forum/comment/{{ $comment->id }}/dislike', {
           method: 'POST',
           headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
         })
         .then(res => {
           if (res.status === 401) { handleGuestClick(); throw new Error('Unauthorized'); }
           return res.json();
         })
         .then(data => {
           if (data.success) {
             this.likesCount = data.likes;
             this.dislikesCount = data.dislikes;
             this.liked = (data.user_vote === 'like');
             this.disliked = (data.user_vote === 'dislike');
           }
         })
         .catch(() => {});
       }
     }">

  <div class="flex items-start gap-3">
    <!-- Avatar Circle (x-user-avatar: foto or initials) -->
    <x-user-avatar :user="$comment->user" size="w-9 h-9 sm:w-10 sm:h-10" class="mt-0.5" />

    <!-- Comment Main Content Block -->
    <div class="flex-1 min-w-0">
      <!-- Author Name, Date & Three-Dots Menu -->
      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 flex-wrap">
          <h4 class="font-extrabold text-xs sm:text-sm text-gray-900 dark:text-white line-clamp-1">{{ $comment->user->nama ?? 'Anggota Komunitas' }}</h4>
          <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500">{{ $comment->created_at->format('M d, Y') }}</span>
        </div>

        <!-- Three-Dots Kebab Action Menu -->
        <div class="relative" @click.away="menuOpen = false">
          <button type="button" 
                  @click="menuOpen = !menuOpen" 
                  class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700/50 transition cursor-pointer"
                  title="Opsi Komentar">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>
          </button>

          <div x-show="menuOpen" 
               x-cloak 
               x-transition:enter="transition ease-out duration-100"
               x-transition:enter-start="opacity-0 scale-95"
               x-transition:enter-end="opacity-100 scale-100"
               x-transition:leave="transition ease-in duration-75"
               x-transition:leave-start="opacity-100 scale-100"
               x-transition:leave-end="opacity-0 scale-95"
               class="absolute right-0 mt-1 w-44 bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-100 dark:border-gray-700/80 py-1 z-30 divide-y divide-gray-100 dark:divide-gray-700/50">
            
            <!-- Option 1: Salin Teks -->
            <div class="py-0.5">
              <button type="button" 
                      @click="copyComment({{ json_encode($comment->comment) }}); menuOpen = false;"
                      class="w-full text-left px-3.5 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">
                Salin Teks Komentar
              </button>
            </div>

            <!-- Option 2: Laporkan Komentar -->
            @auth
              @if(auth()->id() !== $comment->id_user)
                <div class="py-0.5">
                  @if($isHoldPhotographer)
                    <button type="button"
                            @click="menuOpen = false; openPhotographerHoldModal('melaporkan komentar forum');"
                            class="w-full text-left px-3.5 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">
                      Laporkan Komentar
                    </button>
                  @else
                    <button type="button" 
                            @click="openReportModal({{ $comment->id }}, {{ json_encode($comment->user->nama ?? 'Anggota Komunitas') }}, {{ json_encode(Str::limit($comment->comment, 80)) }}); menuOpen = false;"
                            class="w-full text-left px-3.5 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">
                      Laporkan Komentar
                    </button>
                  @endif
                </div>
              @endif
            @else
              <div class="py-0.5">
                <button type="button" 
                        @click="menuOpen = false; handleGuestClick();"
                        class="w-full text-left px-3.5 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition cursor-pointer">
                  Laporkan Komentar
                </button>
              </div>
            @endauth

            <!-- Option 3: Hapus Komentar (Author or Admin) -->
            @auth
              @if(auth()->id() === $comment->id_user || auth()->user()->isAdmin())
                <div class="py-0.5">
                  <button type="button" 
                          @click="$dispatch('open-confirm-modal', {
                              title: 'Hapus Komentar Forum?',
                              message: 'Apakah Anda yakin ingin menghapus komentar ini dari topik diskusi?',
                              confirmText: 'Ya, Hapus Komentar',
                              type: 'danger',
                              actionUrl: '{{ route('public.forum.comment.delete', $comment->id) }}',
                              method: 'POST'
                          })"
                          class="w-full text-left px-3.5 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer">Hapus</button>
                </div>
              @endif
            @endauth

          </div>
        </div>
      </div>

      <!-- Comment Body Paragraph (Crisp Layout) -->
      @if($comment->is_hidden)
        <div class="mt-1 p-3 rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 text-xs text-gray-500 dark:text-gray-400 italic leading-relaxed">
          Komentar ini disembunyikan sementara karena menerima banyak laporan dari komunitas dan sedang ditinjau oleh admin.
        </div>
      @else
        <p class="mt-0.5 text-xs sm:text-sm text-gray-800 dark:text-gray-200 leading-relaxed whitespace-pre-line">{{ trim($comment->comment) }}</p>
      @endif

      <!-- Bottom Action Row: Dynamic Likes, Dislikes, Reply -->
      <div class="mt-1.5 flex items-center gap-4 text-xs font-semibold text-gray-500 dark:text-gray-400">
        @auth
          @if($isHoldPhotographer)
            <button type="button"
                    @click="openPhotographerHoldModal('menyukai komentar forum')"
                    class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300 hover:text-amber-500 transition cursor-pointer">
              <svg class="w-4 h-4 text-gray-400 hover:text-amber-500" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
              <span x-text="likesCount"></span>
            </button>
            <button type="button"
                    @click="openPhotographerHoldModal('memberi tanda tidak suka pada komentar forum')"
                    class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300 hover:text-red-500 transition cursor-pointer">
              <svg class="w-4 h-4 transform rotate-180 text-gray-400 hover:text-red-500" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
              <span x-text="dislikesCount"></span>
            </button>
            <button type="button"
                    @click="openPhotographerHoldModal('membalas komentar forum')"
                    class="flex items-center gap-1.5 hover:text-amber-500 transition cursor-pointer">
              <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
              <span>Reply</span>
            </button>
          @else
            <button type="button" 
                    @click="toggleLike()" 
                    :class="liked ? 'text-amber-500 font-black' : 'text-gray-600 dark:text-gray-300 hover:text-amber-500'" 
                    class="flex items-center gap-1.5 transition cursor-pointer">
              <svg class="w-4 h-4" :class="liked ? 'text-amber-500 fill-current' : 'text-gray-400 hover:text-amber-500'" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
              <span x-text="likesCount"></span>
            </button>

            <button type="button" 
                    @click="toggleDislike()" 
                    :class="disliked ? 'text-red-500 font-black' : 'text-gray-600 dark:text-gray-300 hover:text-red-500'" 
                    class="flex items-center gap-1.5 transition cursor-pointer">
              <svg class="w-4 h-4 transform rotate-180" :class="disliked ? 'text-red-500 fill-current' : 'text-gray-400 hover:text-red-500'" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
              <span x-text="dislikesCount"></span>
            </button>

            <button type="button" @click="replyOpen = !replyOpen" class="flex items-center gap-1.5 hover:text-amber-500 transition cursor-pointer">
              <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
              <span>Reply</span>
            </button>
          @endif
        @else
          <button type="button" @click="handleGuestClick()" class="flex items-center gap-1.5 hover:text-amber-500 transition cursor-pointer">
            <svg class="w-4 h-4 text-gray-400" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
            <span x-text="likesCount"></span>
          </button>

          <button type="button" @click="handleGuestClick()" class="flex items-center gap-1.5 hover:text-red-500 transition cursor-pointer">
            <svg class="w-4 h-4 text-gray-400 transform rotate-180" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
            <span x-text="dislikesCount"></span>
          </button>

          <button type="button" @click="handleGuestClick()" class="flex items-center gap-1.5 hover:text-amber-500 transition cursor-pointer">
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
            <span>Reply</span>
          </button>
        @endauth
      </div>

      <!-- Inline Reply Form (Shown when user clicks Reply) -->
      @if(auth()->check() && !$isHoldPhotographer)
        <div x-show="replyOpen" x-cloak class="mt-2.5">
          <form action="{{ route('public.forum.comment', $post->id) }}" method="POST"
                x-data="{
                  replyComment: '',
                  touched: false,
                  error: '',
                  submitting: false,
                  validateReply() {
                    if (!this.replyComment || !this.replyComment.trim()) {
                      this.error = 'Balasan komentar tidak boleh kosong.';
                      return false;
                    }
                    if (this.replyComment.trim().length < 2) {
                      this.error = 'Balasan minimal 2 karakter.';
                      return false;
                    }
                    this.error = '';
                    return true;
                  },
                  validateReplyIfNotEmpty() {
                    if (!this.replyComment || !this.replyComment.trim()) {
                      this.touched = false;
                      this.error = '';
                      return;
                    }
                    this.touched = true;
                    this.validateReply();
                  },
                  submitReply(e) {
                    e.preventDefault();
                    this.touched = true;
                    if (!this.validateReply() || this.submitting) {
                      this.$refs.replyInput?.focus();
                      return false;
                    }
                    this.submitting = true;

                    const formData = new FormData();
                    formData.append('_token', '{{ csrf_token() }}');
                    formData.append('parent_id', '{{ $comment->id }}');
                    formData.append('comment', this.replyComment.trim());

                    fetch('{{ route('public.forum.comment', $post->id) }}', {
                      method: 'POST',
                      headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                      },
                      body: formData
                    })
                    .then(async response => {
                      const data = await response.json().catch(() => ({}));
                      if (!response.ok) {
                        throw new Error(data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Gagal mengirim balasan.'));
                      }
                      return data;
                    })
                    .then(data => {
                      this.replyComment = '';
                      this.touched = false;
                      this.error = '';
                      this.replyOpen = false;
                      if (this.$refs.replyInput) {
                        this.$refs.replyInput.style.height = 'auto';
                      }

                      if (data.reply_html && this.$refs.repliesList) {
                        const temp = document.createElement('div');
                        temp.innerHTML = data.reply_html.trim();
                        const newReplyEl = temp.firstElementChild;
                        if (newReplyEl) {
                          this.$refs.repliesList.appendChild(newReplyEl);
                          if (window.Alpine) {
                            window.Alpine.initTree(newReplyEl);
                          }
                        }
                      }

                      this.repliesCount++;
                      this.showReplies = true;

                      window.dispatchEvent(new CustomEvent('show-toast', {
                        detail: { type: 'success', message: data.message || 'Balasan komentar berhasil dikirimkan.' }
                      }));
                    })
                    .catch(err => {
                      this.error = err.message || 'Terjadi kesalahan saat mengirim balasan.';
                      window.dispatchEvent(new CustomEvent('show-toast', {
                        detail: { type: 'error', message: this.error }
                      }));
                    })
                    .finally(() => {
                      this.submitting = false;
                    });
                  }
                }"
                @submit="submitReply($event)"
                novalidate
                class="flex items-start gap-2.5">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $comment->id }}">
            <x-user-avatar :user="auth()->user()" size="w-7 h-7 sm:w-8 sm:h-8" bg="bg-amber-400" textColor="text-gray-900" class="mt-0.5" />
            <div class="flex-1 min-w-0">
              <textarea name="comment" 
                        x-ref="replyInput"
                        x-model="replyComment"
                        @input="validateReplyIfNotEmpty(); $el.style.height = 'auto'; $el.style.height = Math.max(38, $el.scrollHeight) + 'px';"
                        @blur="validateReplyIfNotEmpty()"
                        rows="1" 
                        placeholder="Balas komentar {{ $comment->user->nama ?? 'pengguna' }}..." 
                        :class="touched && error ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-400 focus:border-amber-400'"
                        class="w-full text-xs sm:text-sm p-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900/50 text-gray-900 dark:text-white focus:outline-none resize-none overflow-hidden transition-all duration-100"></textarea>
              <p x-show="touched && error" x-text="error" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
              <div class="mt-1 flex items-center justify-end gap-2">
                <button type="button" @click="replyOpen = false; replyComment = ''; touched = false; error = ''; if ($refs.replyInput) { $refs.replyInput.style.height = 'auto'; }" class="px-2.5 py-1 text-xs font-bold text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 transition cursor-pointer">Batal</button>
                <button type="submit" :disabled="submitting || !replyComment.trim()" class="px-3 py-1 text-xs font-bold bg-amber-400 hover:bg-amber-500 disabled:opacity-50 disabled:cursor-not-allowed text-gray-900 rounded-lg shadow-xs transition cursor-pointer">Balas</button>
              </div>
            </div>
          </form>
        </div>
      @endif

      {{-- Toggle Balasan --}}
      <div x-show="repliesCount > 0" x-cloak class="mt-1.5">
        <button type="button" 
                @click="showReplies = !showReplies" 
                class="text-xs font-bold text-gray-500 hover:text-gray-900 dark:hover:text-white flex items-center gap-1 focus:outline-none border-0 outline-none cursor-pointer transition">
          <span x-text="showReplies ? '▴ Sembunyikan Balasan' : '▾ Lihat Balasan (' + repliesCount + ')'">▾ Lihat Balasan ({{ $comment->replies ? $comment->replies->count() : 0 }})</span>
        </button>
      </div>

      <!-- Nested Child Replies List -->
      <div x-show="repliesCount > 0 && showReplies" x-ref="repliesList" x-cloak class="mt-2.5 ml-2 sm:ml-4 pl-3.5 border-l-2 border-gray-100 dark:border-gray-700 space-y-3">
        @foreach($comment->replies ?? [] as $reply)
          @include('public.forum._reply_item', ['reply' => $reply, 'isHoldPhotographer' => $isHoldPhotographer])
        @endforeach
      </div>

    </div>
  </div>

</div>
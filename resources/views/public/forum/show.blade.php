@extends('layouts.app')



@section('title', $post->judul . ' — Forum Komunitas LensMatch')



@section('content')

<section class="py-10 bg-white dark:bg-gray-900 min-h-screen">

  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">



    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center gap-1.5 min-w-0 overflow-hidden text-xs text-gray-500 dark:text-gray-400">
      <a href="{{ url('/') }}" class="hover:text-amber-500 transition whitespace-nowrap shrink-0">Beranda</a>
      <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
      <a href="{{ route('public.forum.index') }}" class="hover:text-amber-500 transition whitespace-nowrap shrink-0">Forum Diskusi</a>
      <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
      <span class="text-gray-400 dark:text-gray-500 font-bold truncate min-w-0 max-w-[150px] sm:max-w-xs md:max-w-md">{{ $post->judul }}</span>
    </nav>



    <!-- 2-Column Main Layout Grid (8 Cols Left + 4 Cols Sidebar Right) -->

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">



      <!-- Left Main Thread Column (8 Cols) -->

      <div class="lg:col-span-8 space-y-6">

        

        <!-- Main Thread Content Card -->

        <div class="bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700/80 shadow-sm p-5 sm:p-8 space-y-6">

          

          <!-- Meta Header: "Diskusi Forum" Badge on Top, Date & Author Row Below It -->

          <div class="space-y-2.5">

            <div class="flex items-center justify-between gap-3">

              <span class="px-4 py-1.5 rounded-full font-black uppercase tracking-widest text-[10px] bg-gray-900 text-white dark:bg-amber-400 dark:text-gray-900 shadow-xs inline-block">

                Diskusi Forum

              </span>

              @if(auth()->check() && ((int) auth()->id() === (int) $post->id_user || in_array(auth()->user()->role, ['admin', 'super_admin'])))
                <button type="button"
                        @click="$dispatch('open-confirm-modal', { title: 'Hapus Topik Diskusi?', message: 'Apakah Anda yakin ingin menghapus topik diskusi ini beserta seluruh komentarnya?', confirmText: 'Ya, Hapus', type: 'danger', actionUrl: '{{ route('public.forum.post.delete', $post->id) }}', method: 'POST' })"
                        class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400 font-bold text-xs transition cursor-pointer">
                  Hapus
                </button>
              @endif

            </div>



            <div class="flex flex-wrap items-center gap-2.5 text-[11px] text-gray-500 dark:text-gray-400 font-bold">

              <span>{{ strtoupper($post->created_at->format('d F Y H:i:s')) }}</span>

              <span>|</span>

              <div class="flex items-center gap-1.5 font-extrabold text-gray-700 dark:text-gray-300">

                <span>DITULIS OLEH {{ strtoupper($post->user->nama ?? 'ADMIN') }}</span>

              </div>

            </div>

          </div>



          <!-- Title & Post Description (Unified Editorial Unit, Proportional Micro-Spacing) -->
          <div class="space-y-3 sm:space-y-3.5">
            <h1 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white leading-tight tracking-tight">
              {{ $post->judul }}
            </h1>

            <div class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-line">
              {{ $post->deskripsi }}
            </div>
          </div>



          @if($post->medias->isNotEmpty())

            <!-- Media Gallery (1 to 5 Photos) with Responsive Layout & Interactive Lightbox -->

            <div x-data="{

              lightboxOpen: false,

              activeIdx: 0,

              photos: [

                @foreach($post->medias as $m)

                  '{{ $m->foto_url }}',

                @endforeach

              ],

              openLightbox(idx) {

                this.activeIdx = idx;

                this.lightboxOpen = true;

              },

              nextPhoto() {

                this.activeIdx = (this.activeIdx + 1) % this.photos.length;

              },

              prevPhoto() {

                this.activeIdx = (this.activeIdx - 1 + this.photos.length) % this.photos.length;

              }

            }" class="space-y-3 pb-6">

              

              <div class="flex items-center justify-between">

                <span class="text-xs font-black uppercase tracking-wider text-gray-600 dark:text-gray-300 flex items-center gap-2">

                  <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>

                  <span>Lampiran Foto ({{ $post->medias->count() }})</span>

                </span>

                <span class="text-[11px] text-gray-400 font-medium">Klik foto untuk melihat ukuran penuh</span>

              </div>



              @php $totalMedia = $post->medias->count(); @endphp



              @if($totalMedia === 1)

                <!-- 1 Single Large Photo -->

                <div @click="openLightbox(0)" class="relative rounded-3xl overflow-hidden border border-gray-200/80 dark:border-gray-700/80 bg-gray-900 group cursor-pointer max-h-[520px] flex items-center justify-center">

                  <img src="{{ $post->medias[0]->foto_url }}" alt="{{ $post->judul }}" class="w-full h-full max-h-[520px] object-cover sm:object-contain group-hover:scale-102 transition duration-300">

                  <div class="absolute bottom-3 right-3 px-3 py-1.5 rounded-xl bg-black/70 backdrop-blur-sm text-white text-xs font-bold flex items-center gap-1.5 opacity-90 group-hover:opacity-100 transition shadow-sm">

                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"></path></svg>

                    <span>Perbesar</span>

                  </div>

                </div>

              @elseif($totalMedia === 2)

                <!-- 2 Photos Equal Grid -->

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">

                  @foreach($post->medias as $idx => $m)

                    <div @click="openLightbox({{ $idx }})" class="relative h-64 sm:h-72 rounded-2xl overflow-hidden border border-gray-200/80 dark:border-gray-700/80 bg-gray-100 dark:bg-gray-900 group cursor-pointer">

                      <img src="{{ $m->foto_url }}" alt="Foto {{ $idx + 1 }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">

                      <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">

                        <span class="p-2.5 rounded-full bg-black/60 text-white shadow"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg></span>

                      </div>

                    </div>

                  @endforeach

                </div>

              @elseif($totalMedia === 3)

                <!-- 3 Photos: 1 Hero Left + 2 Right -->

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 h-auto sm:h-80">

                  <div @click="openLightbox(0)" class="sm:col-span-2 relative h-64 sm:h-full rounded-2xl overflow-hidden border border-gray-200/80 dark:border-gray-700/80 bg-gray-100 dark:bg-gray-900 group cursor-pointer">

                    <img src="{{ $post->medias[0]->foto_url }}" alt="Foto 1" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">

                    <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">

                      <span class="p-2.5 rounded-full bg-black/60 text-white shadow"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg></span>

                    </div>

                  </div>

                  <div class="grid grid-cols-2 sm:grid-cols-1 gap-3.5 h-full">

                    @foreach($post->medias->slice(1, 2) as $idx => $m)

                      <div @click="openLightbox({{ $idx + 1 }})" class="relative h-32 sm:h-full rounded-2xl overflow-hidden border border-gray-200/80 dark:border-gray-700/80 bg-gray-100 dark:bg-gray-900 group cursor-pointer">

                        <img src="{{ $m->foto_url }}" alt="Foto {{ $idx + 2 }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">

                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">

                          <span class="p-2 rounded-full bg-black/60 text-white shadow"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg></span>

                        </div>

                      </div>

                    @endforeach

                  </div>

                </div>

              @elseif($totalMedia === 4)

                <!-- 4 Photos: 2x2 Grid -->

                <div class="grid grid-cols-2 gap-3.5">

                  @foreach($post->medias as $idx => $m)

                    <div @click="openLightbox({{ $idx }})" class="relative h-36 sm:h-60 rounded-2xl overflow-hidden border border-gray-200/80 dark:border-gray-700/80 bg-gray-100 dark:bg-gray-900 group cursor-pointer">

                      <img src="{{ $m->foto_url }}" alt="Foto {{ $idx + 1 }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">

                      <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">

                        <span class="p-2.5 rounded-full bg-black/60 text-white shadow"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg></span>

                      </div>

                    </div>

                  @endforeach

                </div>

              @else

                <!-- 5 Photos: 2 Top + 3 Bottom -->

                <div class="space-y-3.5">

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">

                    @foreach($post->medias->take(2) as $idx => $m)

                      <div @click="openLightbox({{ $idx }})" class="relative h-56 sm:h-64 rounded-2xl overflow-hidden border border-gray-200/80 dark:border-gray-700/80 bg-gray-100 dark:bg-gray-900 group cursor-pointer">

                        <img src="{{ $m->foto_url }}" alt="Foto {{ $idx + 1 }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">

                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">

                          <span class="p-2.5 rounded-full bg-black/60 text-white shadow"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg></span>

                        </div>

                      </div>

                    @endforeach

                  </div>

                  <div class="grid grid-cols-2 sm:grid-cols-3 gap-3.5">

                    @foreach($post->medias->slice(2, 3) as $idx => $m)

                      <div @click="openLightbox({{ $idx + 2 }})" class="relative h-32 sm:h-44 rounded-2xl overflow-hidden border border-gray-200/80 dark:border-gray-700/80 bg-gray-100 dark:bg-gray-900 group cursor-pointer">

                        <img src="{{ $m->foto_url }}" alt="Foto {{ $idx + 3 }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">

                        <div class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">

                          <span class="p-2 rounded-full bg-black/60 text-white shadow"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg></span>

                        </div>

                      </div>

                    @endforeach

                  </div>

                </div>

              @endif



              <!-- Fullscreen Lightbox Modal -->

              <div x-show="lightboxOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 backdrop-blur-md p-4" @keydown.escape.window="lightboxOpen = false" @keydown.right.window="nextPhoto()" @keydown.left.window="prevPhoto()">

                <!-- Close Button -->

                <button type="button" @click="lightboxOpen = false" class="absolute top-5 right-5 text-white/80 hover:text-white p-2.5 rounded-full bg-white/10 hover:bg-white/20 transition z-50 cursor-pointer">

                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>

                </button>



                <!-- Navigation Previous -->

                <button x-show="photos.length > 1" type="button" @click="prevPhoto()" class="absolute left-4 top-1/2 -translate-y-1/2 text-white/80 hover:text-white p-3 rounded-full bg-white/10 hover:bg-white/20 transition z-50 cursor-pointer">

                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>

                </button>



                <!-- Current Image & Counter -->

                <div class="max-w-5xl max-h-[85vh] flex flex-col items-center gap-3">

                  <img :src="photos[activeIdx]" class="max-h-[80vh] max-w-full rounded-2xl object-contain shadow-2xl">

                  <div class="px-4 py-1.5 rounded-full bg-white/15 text-white text-xs font-bold">

                    <span x-text="(activeIdx + 1) + ' / ' + photos.length"></span>

                  </div>

                </div>



                <!-- Navigation Next -->

                <button x-show="photos.length > 1" type="button" @click="nextPhoto()" class="absolute right-4 top-1/2 -translate-y-1/2 text-white/80 hover:text-white p-3 rounded-full bg-white/10 hover:bg-white/20 transition z-50 cursor-pointer">

                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>

                </button>

              </div>



            </div>

          @endif



          <!-- Action & View Counter Row (Positioned After Sub-Text Content) -->

          <div class="pt-6 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between flex-wrap gap-4">

            <div class="flex items-center gap-3">

              <!-- Sukai Diskusi Button (Dynamic Toggle with Counter & Real Database Persistence) -->
              <div x-data="{
                isLiked: {{ ($isLikedByCurrentUser ?? false) ? 'true' : 'false' }},
                likesCount: {{ (int) ($post->likes ?? 0) }},
                loading: false,
                toggleLike() {
                  @guest
                    $dispatch('open-login-modal', {
                      message: 'Untuk dapat menyukai topik diskusi ini, Anda harus masuk ke akun LensMatch terlebih dahulu.',
                      redirectUrl: window.location.href
                    });
                    return;
                  @endguest

                  if (this.loading) return;
                  this.loading = true;

                  fetch('{{ route('public.forum.like', $post->id) }}', {
                    method: 'POST',
                    headers: {
                      'Content-Type': 'application/json',
                      'X-CSRF-TOKEN': '{{ csrf_token() }}',
                      'Accept': 'application/json'
                    }
                  })
                  .then(res => {
                    if (res.status === 401) {
                      $dispatch('open-login-modal', {
                        message: 'Sesi Anda telah berakhir. Silakan masuk kembali untuk menyukai topik diskusi ini.',
                        redirectUrl: window.location.href
                      });
                      throw new Error('Unauthorized');
                    }
                    if (!res.ok) throw new Error('Network error');
                    return res.json();
                  })
                  .then(data => {
                    if (data.success) {
                      this.isLiked = data.is_liked;
                      this.likesCount = data.likes_count;
                      $dispatch('show-toast', {
                        message: data.message,
                        type: 'success'
                      });
                    }
                  })
                  .catch(err => {
                    if (err.message !== 'Unauthorized') {
                      $dispatch('show-toast', {
                        message: 'Gagal memproses suka.',
                        type: 'error'
                      });
                    }
                  })
                  .finally(() => {
                    this.loading = false;
                  });
                }
              }">
                <button type="button" 
                        @click="toggleLike()"
                        :disabled="loading"
                        class="px-4 py-2 rounded-xl border font-bold text-xs transition flex items-center gap-2 shadow-xs group cursor-pointer focus:outline-none"
                        :class="isLiked 
                          ? 'bg-amber-50 hover:bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300 border-amber-300 dark:border-amber-800' 
                          : 'bg-white hover:bg-gray-50 text-gray-700 dark:bg-gray-800 dark:hover:bg-gray-750 dark:text-gray-300 border-gray-200 dark:border-gray-700'">
                  <svg class="w-4 h-4 transition-transform group-hover:scale-110" 
                       :class="isLiked ? 'text-amber-500 fill-current' : 'text-gray-400 dark:text-gray-500 fill-none stroke-current stroke-2'" 
                       viewBox="0 0 24 24">
                    <path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/>
                  </svg>
                  <span x-text="isLiked ? ('Disukai (' + likesCount + ')') : ('Suka (' + likesCount + ')')"></span>
                </button>
              </div>



              <!-- Bagikan Tautan Button (Positioned After Sub-Text Content) -->

              <button type="button" 

                      @click="navigator.clipboard.writeText(window.location.href); $dispatch('show-toast', { message: 'Tautan forum berhasil disalin!', type: 'success' })" 

                      class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-500 text-gray-900 font-extrabold text-xs transition flex items-center gap-2 shadow-xs" 

                      title="Salin Tautan Forum">

                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">

                  <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>

                </svg>

                <span>Bagikan Tautan</span>

              </button>

            </div>



            <!-- View Counter -->

            <div class="text-xs font-bold text-gray-500 dark:text-gray-400 flex items-center gap-1.5">

              <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>

              <span>Dilihat {{ number_format($post->views ?? 0) }} kali</span>

            </div>

          </div>



        </div>



        <!-- Ethics Warning Banner -->

        <div class="bg-amber-500/10 border border-amber-500/30 p-5 rounded-2xl text-center space-y-1">

          <p class="text-[11px] text-gray-400 dark:text-gray-500 font-medium">

            Dimohon untuk tetap mengikuti Aturan Berkomunikasi dalam Forum

          </p>

          <p class="text-[11px] text-gray-400 dark:text-gray-500 font-medium">

            Gunakan bahasa yang santun, saling menghargai pendapat anggota komunitas, dan hindari konten spam.

          </p>

        </div>



        <!-- Comments Section Main Card Container -->

        <div x-data="{

          totalCommentsCount: {{ (int) ($post->comments_count ?? $post->comments->whereNull('parent_id')->count()) }},

          loginModal: false,

          reportModalOpen: false,

          reportCommentId: null,

          reportAuthor: '',

          reportSnippet: '',

          reportActionUrl: '',

          reportKategori: '',

          reportTouched: false,

          reportError: '',

          validateReportKategori() {
            if (!this.reportKategori) {
              this.reportError = 'Silakan pilih salah satu kategori pelanggaran.';
              return false;
            }
            this.reportError = '';
            return true;
          },

          submitReport(e) {
            this.reportTouched = true;
            if (!this.validateReportKategori()) {
              e.preventDefault();
              return false;
            }
            return true;
          },

          copyComment(text) {

            if (navigator.clipboard && navigator.clipboard.writeText) {

              navigator.clipboard.writeText(text);

            } else {

              const el = document.createElement('textarea');

              el.value = text;

              document.body.appendChild(el);

              el.select();

              document.execCommand('copy');

              document.body.removeChild(el);

            }

            window.dispatchEvent(new CustomEvent('show-toast', {

              detail: { type: 'success', message: 'Teks komentar berhasil disalin ke clipboard.' }

            }));

          },

          openReportModal(id, author, snippet) {

            this.reportCommentId = id;

            this.reportAuthor = author;

            this.reportSnippet = snippet;

            this.reportActionUrl = '/forum/comment/' + id + '/report';

            this.reportKategori = '';

            this.reportTouched = false;

            this.reportError = '';

            this.reportModalOpen = true;

          },

          handleGuestClick() {

            this.loginModal = true;

          },

          closeModal() {

            this.loginModal = false;

          },

          commentSort: '{{ $commentSort ?? 'newest' }}',

          sortComments(mode) {

            this.commentSort = mode;

            const list = this.$refs.commentsList;

            if (!list) return;

            const items = Array.from(list.children).filter(el => el.id !== 'emptyCommentsPlaceholder');

            items.sort((a, b) => {

              const timeA = parseInt(a.dataset.time || '0', 10);

              const timeB = parseInt(b.dataset.time || '0', 10);

              if (mode === 'popular') {

                const likesA = parseInt(a.dataset.likes || '0', 10);

                const likesB = parseInt(b.dataset.likes || '0', 10);

                if (likesB !== likesA) return likesB - likesA;

              }

              return timeB - timeA;

            });

            items.forEach(item => list.appendChild(item));

            const url = new URL(window.location.href);

            url.searchParams.set('comment_sort', mode);

            window.history.replaceState({}, '', url.toString());

          }

        }" @open-login-modal.window="loginModal = true" class="bg-white dark:bg-gray-800 p-7 sm:p-9 rounded-3xl border border-gray-200/80 dark:border-gray-700/80 shadow-xs space-y-7 relative">

          

          <!-- Header Row: Comments (Count) Title Left + Popular/Newest Filter Pills Right -->

          <div class="flex items-center justify-between flex-wrap gap-4 border-b border-gray-100 dark:border-gray-700/60 pb-5">

            <h3 class="text-xl font-black text-gray-900 dark:text-white flex items-center gap-2">

              <span>Comments</span>

              <span class="text-gray-400 font-extrabold text-base" x-text="'(' + totalCommentsCount + ')'">({{ number_format($post->comments_count ?? $post->comments->whereNull('parent_id')->count()) }})</span>

            </h3>



            <!-- Filter Toggle Pills: Popular vs Newest (Real Dynamic Sorting) -->

            <div class="bg-gray-100 dark:bg-gray-700/60 p-1 rounded-2xl flex items-center gap-1 text-xs font-extrabold shadow-inner">

              <button type="button" 

                      @click="sortComments('popular')" 

                      :class="commentSort === 'popular' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-xs' : 'text-gray-500 hover:text-gray-800 dark:hover:text-white'" 

                      class="px-3.5 py-1.5 rounded-xl transition flex items-center gap-1.5 cursor-pointer">

                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>

                <span>Popular</span>

              </button>



              <button type="button" 

                      @click="sortComments('newest')" 

                      :class="commentSort === 'newest' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-xs' : 'text-gray-500 hover:text-gray-800 dark:hover:text-white'" 

                      class="px-3.5 py-1.5 rounded-xl transition flex items-center gap-1.5 cursor-pointer">

                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>

                <span>Newest</span>

              </button>

            </div>

          </div>



          <!-- Write Comment Box Container -->

          @php
            $isHoldPhotographer = auth()->check() && auth()->user()->isHoldPhotographer();
          @endphp

          @auth

            @if($isHoldPhotographer)

              <button type="button"
                      @click="openPhotographerHoldModal('menulis komentar forum')"
                      class="w-full text-left flex items-center justify-between p-4 sm:p-5 bg-gray-50/90 dark:bg-gray-800/60 border border-dashed border-gray-300 dark:border-gray-700 hover:border-amber-400 dark:hover:border-amber-500 hover:bg-amber-50/40 dark:hover:bg-amber-950/20 rounded-2xl sm:rounded-3xl transition duration-200 group cursor-pointer">

                <div class="flex items-center gap-3 sm:gap-3.5">
                  <div class="w-10 h-10 rounded-xl bg-gray-200/80 dark:bg-gray-700/80 text-gray-500 dark:text-gray-400 group-hover:text-amber-600 dark:group-hover:text-amber-400 group-hover:bg-amber-100 dark:group-hover:bg-amber-900/40 flex items-center justify-center shrink-0 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                    </svg>
                  </div>

                  <div>
                    <h4 class="text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-200 group-hover:text-amber-600 dark:group-hover:text-amber-400 transition">
                      Verifikasi Akun untuk Menulis Komentar
                    </h4>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400">
                      Klik di sini untuk melihat status akun fotografer Anda
                    </p>
                  </div>
                </div>

                <div class="shrink-0 pl-2">
                  <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-amber-400 group-hover:bg-amber-500 text-gray-900 font-extrabold text-xs rounded-xl shadow-xs transition">
                    <span>Lihat Status</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                  </span>
                </div>

              </button>

            @else

              <form action="{{ route('public.forum.comment', $post->id) }}" method="POST"
                  x-data="{
                    comment: '',
                    touched: {{ $errors->has('comment') ? 'true' : 'false' }},
                    error: '{{ $errors->first('comment') ?: '' }}',
                    submitting: false,
                    validateComment() {
                      if (!this.comment || !this.comment.trim()) {
                        this.error = 'Komentar tidak boleh kosong.';
                        return false;
                      }
                      if (this.comment.trim().length < 3) {
                        this.error = 'Komentar minimal 3 karakter.';
                        return false;
                      }
                      this.error = '';
                      return true;
                    },
                    validateIfNotEmpty() {
                      if (!this.comment || !this.comment.trim()) {
                        this.touched = false;
                        this.error = '';
                        return;
                      }
                      this.touched = true;
                      this.validateComment();
                    },
                    submitComment(e) {
                      e.preventDefault();
                      this.touched = true;
                      if (!this.validateComment() || this.submitting) {
                        this.$refs.commentInput?.focus();
                        return false;
                      }
                      this.submitting = true;

                      const formData = new FormData();
                      formData.append('_token', '{{ csrf_token() }}');
                      formData.append('comment', this.comment.trim());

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
                          throw new Error(data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Gagal mengirim komentar.'));
                        }
                        return data;
                      })
                      .then(data => {
                        this.comment = '';
                        this.touched = false;
                        this.error = '';
                        if (this.$refs.commentInput) {
                          this.$refs.commentInput.style.height = 'auto';
                        }
                        
                        const placeholder = document.getElementById('emptyCommentsPlaceholder');
                        if (placeholder) {
                          placeholder.remove();
                        }

                        if (data.comment_html && this.$refs.commentsList) {
                          const temp = document.createElement('div');
                          temp.innerHTML = data.comment_html.trim();
                          const newCommentEl = temp.firstElementChild;
                          if (newCommentEl) {
                            this.$refs.commentsList.prepend(newCommentEl);
                            if (window.Alpine) {
                              window.Alpine.initTree(newCommentEl);
                            }
                          }
                        }

                        if (data.comments_count !== undefined) {
                          this.totalCommentsCount = data.comments_count;
                        } else {
                          this.totalCommentsCount++;
                        }

                        window.dispatchEvent(new CustomEvent('show-toast', {
                          detail: { type: 'success', message: data.message || 'Komentar berhasil dikirimkan.' }
                        }));
                      })
                      .catch(err => {
                        this.error = err.message || 'Terjadi kesalahan saat mengirim komentar.';
                        window.dispatchEvent(new CustomEvent('show-toast', {
                          detail: { type: 'error', message: this.error }
                        }));
                      })
                      .finally(() => {
                        this.submitting = false;
                      });
                    }
                  }"
                  @submit="submitComment($event)"
                  novalidate
                  class="flex items-start gap-3.5">

              @csrf

              <!-- User Avatar Circle (x-user-avatar: foto or initials) -->

              <x-user-avatar :user="auth()->user()" size="w-10 h-10" bg="bg-amber-400" textColor="text-gray-900" class="mt-1" />



              <!-- Spacious Input Textarea Container Box -->

              <div class="flex-1 space-y-1">
                <div class="flex flex-col bg-gray-50/80 dark:bg-gray-900/60 border rounded-2xl sm:rounded-3xl p-3.5 sm:p-4 transition focus-within:ring-2 focus-within:bg-white dark:focus-within:bg-gray-900 focus-within:border-transparent min-h-[95px]"
                     :class="touched && error ? 'border-red-400 focus-within:ring-red-400' : 'border-gray-200 dark:border-gray-700/80 focus-within:ring-amber-500'">

                  <textarea name="comment" 
                            x-ref="commentInput"
                            x-model="comment"
                            @input="validateIfNotEmpty(); $el.style.height = 'auto'; $el.style.height = Math.max(48, $el.scrollHeight) + 'px';"
                            @blur="validateIfNotEmpty()"
                            rows="1" 
                            placeholder="Tulis komentar atau tanggapan Anda di sini..." 
                            class="w-full bg-transparent border-0 outline-none resize-none text-xs sm:text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:ring-0 p-0 leading-relaxed overflow-hidden transition-all duration-100"></textarea>

                  <!-- Dedicated Bottom Action Row: YouTube Style Natural Flow -->
                  <div class="flex items-center justify-between pt-2.5 mt-2 border-t border-gray-100 dark:border-gray-800/80">
                    <div class="text-[11px] text-gray-400 dark:text-gray-500 font-medium">
                      <span x-text="comment.length"></span>/1000
                    </div>

                    <div class="flex items-center gap-2">
                      <button type="button" 
                              x-show="comment.trim().length > 0" 
                              @click="comment = ''; touched = false; error = ''; if ($refs.commentInput) { $refs.commentInput.style.height = 'auto'; }"
                              class="px-3 py-1.5 text-xs font-bold text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 transition cursor-pointer">
                        Batal
                      </button>

                      <button type="submit" 
                              :disabled="submitting || !comment.trim()"
                              :class="!comment.trim() || submitting ? 'opacity-40 cursor-not-allowed bg-amber-300 text-gray-700' : 'bg-amber-400 hover:bg-amber-500 text-gray-900 cursor-pointer shadow-xs hover:scale-[1.02]'"
                              class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-xl font-bold text-xs transition shrink-0" 
                              title="Kirim Komentar">
                        <span x-text="submitting ? 'Mengirim...' : 'Kirim'">Kirim</span>
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                          <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                        </svg>
                      </button>
                    </div>
                  </div>

                </div>
                <p x-show="touched && error" x-text="error" x-cloak class="text-[11px] font-bold text-red-500 pl-3"></p>
              </div>

            </form>

            @endif

          @else

            <!-- Locked Guest Comment Container (Clean & Simple Anti-AI-Slop State with Universal Modal Trigger) -->
            <button type="button" 
                    @click="handleGuestClick()" 
                    class="w-full text-left flex items-center justify-between p-4 sm:p-5 bg-gray-50/90 dark:bg-gray-800/60 border border-dashed border-gray-300 dark:border-gray-700 hover:border-amber-400 dark:hover:border-amber-500 hover:bg-amber-50/40 dark:hover:bg-amber-950/20 rounded-2xl sm:rounded-3xl transition duration-200 group cursor-pointer">
              
              <div class="flex items-center gap-3 sm:gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-gray-200/80 dark:bg-gray-700/80 text-gray-500 dark:text-gray-400 group-hover:text-amber-600 dark:group-hover:text-amber-400 group-hover:bg-amber-100 dark:group-hover:bg-amber-900/40 flex items-center justify-center shrink-0 transition">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                  </svg>
                </div>
                
                <div>
                  <h4 class="text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-200 group-hover:text-amber-600 dark:group-hover:text-amber-400 transition">
                    Masuk untuk Menulis Komentar
                  </h4>
                  <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400">
                    Klik di sini untuk login dan berinteraksi di topik ini
                  </p>
                </div>
              </div>

              <div class="shrink-0 pl-2">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-amber-400 group-hover:bg-amber-500 text-gray-900 font-extrabold text-xs rounded-xl shadow-xs transition">
                  <span>Masuk</span>
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </span>
              </div>

            </button>

          @endauth



          <!-- Comments Timeline List (Real Dynamic MySQL Data for Likes & Dislikes) -->

          <div x-ref="commentsList" class="divide-y divide-gray-100 dark:divide-gray-700/60 pt-2">

            @forelse($post->comments as $index => $comment)
              @include('public.forum._comment_item', ['comment' => $comment, 'post' => $post, 'isHoldPhotographer' => $isHoldPhotographer])
            @empty
              <div id="emptyCommentsPlaceholder" class="py-12 text-center text-xs text-gray-400 font-bold">
                Belum ada balasan komentar pada topik ini. Jadilah yang pertama memberikan tanggapan!
              </div>
            @endforelse

          </div>



          <!-- Report Comment Modal (Rule #59 Compliant: Centered Title without Icon, Centered 2 Action Buttons, No 'X' Close Button) -->

          <div x-show="reportModalOpen" 

               x-cloak 

               x-transition:enter="transition ease-out duration-300"

               x-transition:enter-start="opacity-0 scale-95"

               x-transition:enter-end="opacity-100 scale-100"

               x-transition:leave="transition ease-in duration-200"

               x-transition:leave-start="opacity-100 scale-100"

               x-transition:leave-end="opacity-0 scale-95"

               class="fixed inset-0 z-[100] overflow-y-auto" 

               role="dialog" 

               aria-modal="true">

            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" @click="reportModalOpen = false"></div>

            <div class="flex min-h-full items-center justify-center p-4">

              <div class="relative transform overflow-y-auto max-h-[85vh] rounded-2xl bg-white dark:bg-gray-800 text-center shadow-xl transition-all sm:my-8 w-full max-w-[460px] border border-gray-200 dark:border-gray-700 p-6 sm:p-8 flex flex-col gap-5">



                

                <!-- Centered Header without Icon (Rule #59) -->

                <div class="text-center flex flex-col gap-1">

                  <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white">Laporkan Komentar</h3>

                  <p class="text-xs text-gray-500 dark:text-gray-400">

                    Bantu kami menjaga ruang diskusi komunitas tetap aman dan nyaman.

                  </p>

                </div>



                <!-- Comment Snippet Preview -->

                <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/60 text-left space-y-1">

                  <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500 block" x-text="'Penulis: ' + reportAuthor"></span>

                  <p class="text-xs text-gray-700 dark:text-gray-300 italic line-clamp-2" x-text="'“' + reportSnippet + '”'"></p>

                </div>



                <!-- Report Form -->

                <form :action="reportActionUrl" method="POST" @submit="submitReport($event)" novalidate class="flex flex-col gap-4">

                  @csrf



                  <!-- Violation Category Radios -->

                  <div class="flex flex-col gap-2 text-left">

                    <label class="text-xs font-bold text-gray-700 dark:text-gray-300 block">

                      Kategori Pelanggaran <span class="text-rose-500">*</span>

                    </label>

                    <div class="space-y-1.5 text-xs text-gray-700 dark:text-gray-300">

                      <label class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/40 cursor-pointer">

                        <input type="radio" name="kategori" value="spam" x-model="reportKategori" @change="reportKategori = 'spam'; reportTouched = true; validateReportKategori()" class="text-amber-500 accent-amber-500 focus:ring-amber-400">

                        <span>Spam atau Promosi Tidak Relevan</span>

                      </label>

                      <label class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/40 cursor-pointer">

                        <input type="radio" name="kategori" value="harassment" x-model="reportKategori" @change="reportKategori = 'harassment'; reportTouched = true; validateReportKategori()" class="text-amber-500 accent-amber-500 focus:ring-amber-400">

                        <span>Pelecehan atau Ujaran Kebencian</span>

                      </label>

                      <label class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/40 cursor-pointer">

                        <input type="radio" name="kategori" value="inappropriate" x-model="reportKategori" @change="reportKategori = 'inappropriate'; reportTouched = true; validateReportKategori()" class="text-amber-500 accent-amber-500 focus:ring-amber-400">

                        <span>Konten Tidak Pantas atau Asusila</span>

                      </label>

                      <label class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/40 cursor-pointer">

                        <input type="radio" name="kategori" value="misinformation" x-model="reportKategori" @change="reportKategori = 'misinformation'; reportTouched = true; validateReportKategori()" class="text-amber-500 accent-amber-500 focus:ring-amber-400">

                        <span>Informasi Menyesatkan atau Penipuan</span>

                      </label>

                      <label class="flex items-center gap-2.5 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/40 cursor-pointer">

                        <input type="radio" name="kategori" value="other" x-model="reportKategori" @change="reportKategori = 'other'; reportTouched = true; validateReportKategori()" class="text-amber-500 accent-amber-500 focus:ring-amber-400">

                        <span>Lainnya</span>

                      </label>

                    </div>
                    <p x-show="reportTouched && reportError" x-text="reportError" x-cloak class="text-[11px] font-bold text-red-500"></p>

                  </div>



                  <!-- Optional Notes Textarea -->

                  <div class="flex flex-col gap-1.5 text-left">

                    <label class="text-xs font-bold text-gray-700 dark:text-gray-300 block">Catatan Tambahan (Opsional)</label>

                    <textarea name="alasan" rows="2" placeholder="Berikan rincian singkat alasan laporan jika diperlukan..." class="w-full text-xs p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white outline-none focus:ring-2 focus:ring-amber-400 resize-none"></textarea>

                  </div>



                  <!-- Modal Action Buttons (Centered, Max 2 Buttons, Gap-3, No 'X' Button - Rule #59) -->

                  <div class="flex items-center justify-center gap-3">

                    <button type="button" @click="reportModalOpen = false" class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700 text-gray-700 dark:text-gray-300 font-bold text-xs hover:bg-gray-100 dark:hover:bg-gray-600 transition cursor-pointer">

                      Batal

                    </button>

                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-500 text-gray-900 font-extrabold text-xs shadow-xs transition cursor-pointer">

                      Kirim Laporan

                    </button>

                  </div>

                </form>



              </div>

            </div>

          </div>



          <!-- Clean Login Requirement Modal (Clean Action Buttons Only) -->

          <div x-show="loginModal" 

               x-cloak 

               x-transition:enter="transition ease-out duration-300"

               x-transition:enter-start="opacity-0 scale-95"

               x-transition:enter-end="opacity-100 scale-100"

               x-transition:leave="transition ease-in duration-200"

               x-transition:leave-start="opacity-100 scale-100"

               x-transition:leave-end="opacity-0 scale-95"

               class="fixed inset-0 z-[100] overflow-y-auto" 

               role="dialog" 

               aria-modal="true">

            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" @click="closeModal()"></div>

            <div class="flex min-h-full items-center justify-center p-4">

              <div class="relative transform max-h-[85vh] overflow-y-auto rounded-2xl bg-white dark:bg-gray-800 text-center shadow-xl transition-all sm:my-8 w-full max-w-[420px] border border-gray-200 dark:border-gray-700 p-7 sm:p-8 flex flex-col gap-4">

                

                <!-- Plain Close Button Absolute Top Right (SVG Vector per Rule #6 & #59) -->

                <button type="button" @click="closeModal()" class="absolute top-5 right-5 text-gray-400 hover:text-gray-600 dark:hover:text-white transition cursor-pointer p-1">

                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>

                </button>



                <!-- Header without Icon & Centered -->

                <div class="text-center">

                  <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white">Login Diperlukan</h3>

                </div>



                <!-- Body Text (Centered) -->

                <p class="text-xs sm:text-[13px] text-gray-600 dark:text-gray-300 leading-relaxed text-center">

                  Untuk dapat menuliskan balasan komentar atau berinteraksi di forum ini, Anda harus masuk ke akun LensMatch terlebih dahulu.

                </p>



                <!-- Action Button -->

                <div>

                  <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="w-full py-3 px-4 bg-amber-400 hover:bg-amber-500 text-gray-900 font-extrabold text-xs sm:text-sm rounded-xl shadow-xs transition hover:scale-[1.01] flex items-center justify-center cursor-pointer">

                    Masuk ke Akun

                  </a>

                </div>



              </div>

            </div>

          </div>



        </div>



      </div>



      <!-- Right Sidebar Column (4 Cols) -->

      <div class="lg:col-span-4 space-y-6">

        

        <!-- Sidebar Widget 1: Kategori Populer -->

        <div class="bg-white dark:bg-gray-800 p-6 rounded-3xl border border-gray-200 dark:border-gray-700/80 shadow-sm space-y-4">

          <h3 class="text-xs font-black uppercase tracking-wider text-gray-900 dark:text-white border-l-4 border-amber-500 pl-2">

            Kategori Populer

          </h3>



          <div class="divide-y divide-gray-100 dark:divide-gray-700/60 text-xs">

            @foreach($categoriesList as $catItem)

              <a href="{{ route('public.forum.index', ['cat' => $catItem['slug']]) }}" class="py-3 flex items-center justify-between text-gray-700 dark:text-gray-300 hover:text-amber-500 transition font-bold">

                <span>{{ $catItem['name'] }}</span>

                <span class="text-xs font-black text-gray-400 dark:text-gray-500">

                  {{ $catItem['count'] }}

                </span>

              </a>

            @endforeach

          </div>

        </div>



        <!-- Sidebar Widget 2: Forum Lainnya (Hanya Muncul Jika Terdapat Minimal 1 Topik Lain) -->
        @if($relatedPosts->isNotEmpty())
        <div class="bg-white dark:bg-gray-800 p-6 rounded-3xl border border-gray-200 dark:border-gray-700/80 shadow-xs space-y-4">

          <h3 class="text-xs font-black uppercase tracking-wider text-gray-900 dark:text-white border-l-4 border-amber-500 pl-2">

            Forum Lainnya

          </h3>



          <div class="divide-y divide-gray-100 dark:divide-gray-700/60 text-xs space-y-1">

            @foreach($relatedPosts as $relPost)

              <a href="{{ route('public.forum.show', $relPost->id) }}" class="py-3 first:pt-1 last:pb-1 block space-y-1 group">

                <h4 class="font-extrabold text-xs text-gray-900 dark:text-white group-hover:text-amber-500 transition line-clamp-2 leading-snug">

                  {{ $relPost->judul }}

                </h4>

                <p class="text-[10px] text-gray-400 flex items-center gap-1">

                  <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>

                  <span>{{ $relPost->created_at->format('d M Y') }}</span>

                </p>

              </a>

            @endforeach

          </div>

        </div>
        @endif



      </div>



    </div>



  </div>

</section>

@endsection
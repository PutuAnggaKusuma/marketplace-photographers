<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-gray-100 dark:bg-gray-900/95 dark:border-gray-800 shrink-0" x-data="{ mobileMenuOpen: false }">
@if(request()->routeIs('public.elearning.show'))
  <div 
    class="w-full mx-auto transition-all duration-500 ease-in-out"
    :class="classroomSidebarOpen ? 'max-w-full px-4 sm:px-8' : 'max-w-[1380px] px-4 sm:px-6 lg:px-8'"
  >
@else
  <div class="{{ (request()->routeIs('client.chat*') || request()->is('chat*')) ? 'w-full px-4 sm:px-8' : 'max-w-7xl mx-auto px-4 sm:px-6 lg:px-8' }}">
@endif
    <div class="flex items-center justify-between {{ (request()->routeIs('public.elearning.show') || request()->routeIs('public.elearning.checkout') || request()->routeIs('client.chat*') || request()->is('chat*')) ? 'h-16' : 'h-16 sm:h-20' }}">
      @if(request()->routeIs('public.elearning.show') || request()->routeIs('public.elearning.checkout'))
        <!-- Dedicated Learning Classroom Top Bar (Full-Width & Focused) -->
        <div class="flex items-center gap-4 min-w-0">
          <a href="{{ url('/') }}" class="flex items-center gap-2 shrink-0" title="Ke Beranda LensMatch">
            <img onerror="this.onerror=null;this.src=window.SVG_IMAGE_FALLBACK||'data:image/svg+xml;charset=UTF-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'800\' height=\'600\' viewBox=\'0 0 800 600\' fill=\'none\'%3E%3Crect width=\'800\' height=\'600\' fill=\'%23F3F4F6\'/%3E%3Cpath d=\'M360 260C360 248.954 368.954 240 380 240H420C431.046 240 440 248.954 440 260V265H450C466.569 265 480 278.431 480 295V345C480 361.569 466.569 375 450 375H350C333.431 375 320 361.569 320 345V295C320 278.431 333.431 265 350 265H360V260Z\' stroke=\'%239CA3AF\' stroke-width=\'12\' stroke-linecap=\'round\' stroke-linejoin=\'round\'/%3E%3Ccircle cx=\'400\' cy=\'320\' r=\'30\' stroke=\'%239CA3AF\' stroke-width=\'12\'/%3E%3Cline x1=\'310\' y1=\'240\' x2=\'490\' y2=\'390\' stroke=\'%23EF4444\' stroke-width=\'10\' stroke-linecap=\'round\'/%3E%3Ctext x=\'400\' y=\'450\' font-family=\'sans-serif\' font-size=\'22\' font-weight=\'700\' fill=\'%236B7280\' text-anchor=\'middle\'%3EGambar Tidak Dapat Dimuat%3C/text%3E%3C/svg%3E';" src="{{ asset('images/logo/lensmatch_logo_transparent_yellow.png') }}" class="h-9 sm:h-10 w-auto" alt="LensMatch Logo" />
          </a>
          <span class="text-gray-300 dark:text-gray-700 hidden sm:inline">|</span>
          @if(request()->routeIs('public.elearning.checkout') && isset($course))
            <a href="{{ route('public.elearning.show', $course->slug) }}" class="text-xs font-bold text-gray-700 dark:text-gray-300 hover:text-amber-400 dark:hover:text-amber-400 transition inline-flex items-center gap-1.5 shrink-0">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
              <span>Kembali ke Ruang Belajar</span>
            </a>
          @else
            <a href="{{ route('public.elearning.katalog') }}" class="text-xs font-bold text-gray-700 dark:text-gray-300 hover:text-amber-400 dark:hover:text-amber-400 transition inline-flex items-center gap-1.5 shrink-0">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
              <span>Katalog Akademi</span>
            </a>
          @endif
        </div>

        <!-- Center Course Title in Classroom Navbar -->
        <div class="hidden md:flex items-center min-w-0 px-4">
          <span class="text-xs font-bold text-gray-700 dark:text-gray-200 truncate max-w-md lg:max-w-lg">
            @if(request()->routeIs('public.elearning.checkout'))
              Checkout Akses Kursus
            @else
              {{ isset($course) ? $course->judul : 'Akademi LensMatch' }}
            @endif
          </span>
        </div>
      @elseif(request()->routeIs('client.chat*') || request()->is('chat*'))
        <!-- Dedicated Chat Room Top Bar (Full-Width & Focused) -->
        <div class="flex items-center gap-4 min-w-0">
          <a href="{{ url('/') }}" class="flex items-center gap-2 shrink-0" title="Ke Beranda LensMatch">
            <img onerror="this.onerror=null;this.src=window.SVG_IMAGE_FALLBACK||'data:image/svg+xml;charset=UTF-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'800\' height=\'600\' viewBox=\'0 0 800 600\' fill=\'none\'%3E%3Crect width=\'800\' height=\'600\' fill=\'%23F3F4F6\'/%3E%3Cpath d=\'M360 260C360 248.954 368.954 240 380 240H420C431.046 240 440 248.954 440 260V265H450C466.569 265 480 278.431 480 295V345C480 361.569 466.569 375 450 375H350C333.431 375 320 361.569 320 345V295C320 278.431 333.431 265 350 265H360V260Z\' stroke=\'%239CA3AF\' stroke-width=\'12\' stroke-linecap=\'round\' stroke-linejoin=\'round\'/%3E%3Ccircle cx=\'400\' cy=\'320\' r=\'30\' stroke=\'%239CA3AF\' stroke-width=\'12\'/%3E%3Cline x1=\'310\' y1=\'240\' x2=\'490\' y2=\'390\' stroke=\'%23EF4444\' stroke-width=\'10\' stroke-linecap=\'round\'/%3E%3Ctext x=\'400\' y=\'450\' font-family=\'sans-serif\' font-size=\'22\' font-weight=\'700\' fill=\'%236B7280\' text-anchor=\'middle\'%3EGambar Tidak Dapat Dimuat%3C/text%3E%3C/svg%3E';" src="{{ asset('images/logo/lensmatch_logo_transparent_yellow.png') }}" class="h-9 sm:h-10 w-auto" alt="LensMatch Logo" />
          </a>
          <span class="text-gray-300 dark:text-gray-700 hidden sm:inline">|</span>
          <a href="{{ url()->previous() != url()->current() ? url()->previous() : route('client.bookings') }}" 
             onclick="if (window.history.length > 1 && document.referrer && document.referrer !== window.location.href) { event.preventDefault(); window.history.back(); }" 
             class="text-xs font-bold text-gray-700 dark:text-gray-300 hover:text-amber-400 dark:hover:text-amber-400 transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" /></svg>
            <span>Kembali</span>
          </a>
        </div>

        <!-- Center Title in Chat Navbar -->
        <div class="hidden md:flex items-center min-w-0 px-4">
          <span class="text-xs font-bold text-gray-700 dark:text-gray-200 truncate max-w-md lg:max-w-lg">
            Ruang Diskusi & Chat Fotografer
          </span>
        </div>
      @else
        <!-- Logo -->
        <div class="flex items-center gap-3">
          <a href="{{ url('/') }}" class="flex items-center gap-2">
            <img onerror="this.onerror=null;this.src=window.SVG_IMAGE_FALLBACK||'data:image/svg+xml;charset=UTF-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'800\' height=\'600\' viewBox=\'0 0 800 600\' fill=\'none\'%3E%3Crect width=\'800\' height=\'600\' fill=\'%23F3F4F6\'/%3E%3Cpath d=\'M360 260C360 248.954 368.954 240 380 240H420C431.046 240 440 248.954 440 260V265H450C466.569 265 480 278.431 480 295V345C480 361.569 466.569 375 450 375H350C333.431 375 320 361.569 320 345V295C320 278.431 333.431 265 350 265H360V260Z\' stroke=\'%239CA3AF\' stroke-width=\'12\' stroke-linecap=\'round\' stroke-linejoin=\'round\'/%3E%3Ccircle cx=\'400\' cy=\'320\' r=\'30\' stroke=\'%239CA3AF\' stroke-width=\'12\'/%3E%3Cline x1=\'310\' y1=\'240\' x2=\'490\' y2=\'390\' stroke=\'%23EF4444\' stroke-width=\'10\' stroke-linecap=\'round\'/%3E%3Ctext x=\'400\' y=\'450\' font-family=\'sans-serif\' font-size=\'22\' font-weight=\'700\' fill=\'%236B7280\' text-anchor=\'middle\'%3EGambar Tidak Dapat Dimuat%3C/text%3E%3C/svg%3E';" src="{{ asset('images/logo/lensmatch_logo_transparent_yellow.png') }}" class="h-9 sm:h-10 w-auto" alt="LensMatch Logo" />
          </a>
        </div>

        <!-- Navigation Links with Pure Yellow Text Active Highlight -->
        <nav class="hidden md:flex items-center gap-8 text-sm font-semibold">
          <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'text-amber-400 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:text-amber-400 dark:hover:text-amber-400 transition' }}">
            Beranda
          </a>
          <a href="{{ url('/fotografer') }}" class="{{ request()->is('fotografer*') ? 'text-amber-400 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:text-amber-400 dark:hover:text-amber-400 transition' }}">
            Cari Fotografer
          </a>
          <a href="{{ url('/forum') }}" class="{{ request()->is('forum*') ? 'text-amber-400 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:text-amber-400 dark:hover:text-amber-400 transition' }}">
            Komunitas Forum
          </a>
          <a href="{{ url('/lomba') }}" class="{{ request()->is('lomba*') ? 'text-amber-400 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:text-amber-400 dark:hover:text-amber-400 transition' }}">
            Informasi Lomba
          </a>
          <a href="{{ url('/elearning') }}" class="{{ request()->is('elearning*') ? 'text-amber-400 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:text-amber-400 dark:hover:text-amber-400 transition' }}">
            E-Learning
          </a>
        </nav>
      @endif

      <!-- Auth Buttons, Notifications & User Profile Dropdown -->
      <div class="flex items-center gap-3 sm:gap-4">
        @auth

          <!-- Dedicated Chat Icon with Live Unread Counter -->
          <div class="relative">
            <a href="{{ auth()->user()->role === 'photographer' ? route('photographer.chat') : route('client.chat') }}" 
               title="Pesan Chat"
               class="relative p-2 rounded-xl text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-amber-400 dark:hover:text-amber-400 focus:outline-none transition block">
              <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a.75.75 0 01-.874-.913l.633-2.316C3.766 16.275 3 14.238 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
              </svg>
              <!-- Unread Red Indicator Badge -->
              <span x-show="$store.chatNotifier && $store.chatNotifier.unreadCount > 0" 
                    x-cloak 
                    class="absolute top-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[9px] font-black text-white ring-2 ring-white dark:ring-gray-900 animate-pulse">
                <span x-text="$store.chatNotifier.unreadCount > 9 ? '9+' : $store.chatNotifier.unreadCount"></span>
              </span>
            </a>
          </div>

          <!-- Dynamic Real-Time Notification Bell Dropdown -->
          <div class="relative" x-data="headerNotifApp()">
            <button @click="notifOpen = !notifOpen" class="relative p-2 rounded-xl text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-amber-400 dark:hover:text-amber-400 focus:outline-none transition">
              <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
              </svg>
              <!-- Unread Red Pulse Indicator Badge -->
              <span x-show="unreadCount > 0" 
                    x-cloak 
                    class="absolute top-1 right-1 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[9px] font-black text-white ring-2 ring-white dark:ring-gray-900 animate-pulse">
                <span x-text="unreadCount > 9 ? '9+' : unreadCount"></span>
              </span>
            </button>

            <!-- Notifications Dropdown List -->
            <div x-show="notifOpen" @click.away="notifOpen = false" x-cloak x-transition class="fixed left-4 right-4 top-[4.25rem] sm:left-auto sm:top-auto sm:absolute sm:right-0 sm:mt-3 sm:w-96 bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-700/80 py-2 z-50 overflow-hidden text-left">
              <div class="px-5 py-3.5 flex items-center justify-between border-b border-gray-100 dark:border-gray-700/60 bg-white dark:bg-gray-800">
                <div class="flex items-center gap-2">
                  <h3 class="text-sm font-black text-gray-900 dark:text-white">Notifikasi Saya</h3>
                  <span x-show="unreadCount > 0" class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 font-extrabold text-[10px]" x-text="unreadCount + ' Baru'"></span>
                </div>
                <button type="button" 
                        @click="if (unreadCount > 0 && !isMarkingAll) markAllRead()" 
                        :disabled="isMarkingAll || unreadCount === 0"
                        class="inline-flex items-center gap-1.5 text-[11px] font-bold transition select-none"
                        :class="unreadCount > 0 
                            ? 'text-amber-500 dark:text-amber-400 underline underline-offset-4 decoration-amber-400 hover:text-amber-600 hover:decoration-amber-500 cursor-pointer' 
                            : 'text-gray-400 dark:text-gray-500 no-underline cursor-default'">
                  <svg x-show="isMarkingAll" 
                       x-cloak 
                       class="animate-spin h-3 w-3 text-amber-500 dark:text-amber-400 shrink-0" 
                       xmlns="http://www.w3.org/2000/svg" 
                       fill="none" 
                       viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  <span>Tandai dibaca</span>
                </button>
              </div>

              <div class="max-h-80 overflow-y-auto overflow-x-hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                <template x-for="notif in notifications" :key="notif.id">
                  <div @click="openNotif(notif)" 
                       class="px-5 py-3.5 transition cursor-pointer flex items-start gap-3 hover:bg-gray-50/80 dark:hover:bg-gray-700/40 relative"
                       :class="!notif.is_read ? 'bg-amber-50/30 dark:bg-amber-950/20' : 'bg-white dark:bg-gray-800'">
                    
                    <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                         :class="{
                            'bg-amber-100 text-amber-600 dark:bg-amber-900/60 dark:text-amber-300': notif.type === 'booking' || notif.type === 'forum_like' || notif.type === 'forum_reply',
                            'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/60 dark:text-emerald-300': notif.type === 'payout' || notif.type === 'payment',
                            'bg-blue-100 text-blue-600 dark:bg-blue-900/60 dark:text-blue-300': notif.type === 'gallery',
                            'bg-purple-100 text-purple-600 dark:bg-purple-900/60 dark:text-purple-300': notif.type === 'chat',
                            'bg-rose-100 text-rose-600 dark:bg-rose-900/60 dark:text-rose-300': notif.type === 'security'
                         }">
                      <template x-if="notif.type === 'booking'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                      </template>
                      <template x-if="notif.type === 'forum_like'">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.58 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>
                      </template>
                      <template x-if="notif.type === 'forum_reply'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                      </template>
                      <template x-if="notif.type === 'payout' || notif.type === 'payment'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                      </template>
                      <template x-if="notif.type === 'gallery'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                      </template>
                      <template x-if="notif.type !== 'booking' && notif.type !== 'payout' && notif.type !== 'payment' && notif.type !== 'gallery' && notif.type !== 'forum_like' && notif.type !== 'forum_reply'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                      </template>
                    </div>

                    <div class="min-w-0 flex-1 space-y-1">
                      <div class="flex items-start justify-between gap-2">
                        <h4 class="text-xs font-bold text-gray-900 dark:text-white leading-snug break-words [overflow-wrap:anywhere]" x-text="notif.title || 'Notifikasi'"></h4>
                      </div>
                      <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed font-normal break-words [overflow-wrap:anywhere]" x-text="notif.message"></p>
                      <p class="text-[10px] text-gray-400 font-medium" x-text="notif.created_at"></p>
                    </div>
                  </div>
                </template>

                <template x-if="notifications.length === 0">
                  <div class="px-5 py-8 text-center text-gray-400 space-y-1 bg-white dark:bg-gray-800">
                    <p class="text-xs font-bold">Belum ada notifikasi baru.</p>
                  </div>
                </template>
              </div>
            </div>
          </div>

<script>
function headerNotifApp() {
    return {
        notifOpen: false,
        unreadCount: 0,
        notifications: [],
        isMarkingAll: false,
        _pollTimer: null,
        _abortController: null,
        _isUnloading: false,
        _initialized: false,
        init() {
            if (this._initialized) return;
            this._initialized = true;

            this.fetchNotifs();
            this._pollTimer = setInterval(() => this.fetchNotifs(), 30000);

            const stopPolling = () => {
                this._isUnloading = true;
                if (this._pollTimer) {
                    clearInterval(this._pollTimer);
                    this._pollTimer = null;
                }
                if (this._abortController) {
                    this._abortController.abort();
                    this._abortController = null;
                }
            };
            window.addEventListener('beforeunload', stopPolling);
            window.addEventListener('pagehide', stopPolling);

            @auth
            const listenEcho = () => {
                if (window.Echo) {
                    window.Echo.private('user.{{ auth()->id() }}')
                        .listen('.notification.received', (e) => {
                            if (e.notification) {
                                this.notifications.unshift(e.notification);
                                this.unreadCount++;
                            }
                        });
                } else {
                    setTimeout(listenEcho, 500);
                }
            };
            listenEcho();
            @endauth
        },
        fetchNotifs() {
            if (this._isUnloading) return;
            if (this._abortController) {
                this._abortController.abort();
            }
            this._abortController = new AbortController();
            fetch('{{ route("notifications.unread") }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                signal: this._abortController.signal
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.unreadCount = data.unread_count || 0;
                    this.notifications = data.notifications || [];
                }
            })
            .catch(err => {
                if (err && err.name === 'AbortError') return;
                console.error(err);
            });
        },
        markAllRead() {
            if (this.isMarkingAll || this.unreadCount === 0) return;
            this.isMarkingAll = true;
            const start = Date.now();
            fetch('{{ route("notifications.read-all") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.unreadCount = 0;
                    this.notifications.forEach(n => n.is_read = true);
                }
            })
            .catch(err => console.error(err))
            .finally(() => {
                const elapsed = Date.now() - start;
                const remaining = Math.max(0, 450 - elapsed);
                setTimeout(() => {
                    this.isMarkingAll = false;
                }, remaining);
            });
        },
        openNotif(notif) {
            fetch(`/notifications/${notif.id}/read`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(() => {
                const targetUrl = notif.url || (notif.data && notif.data.url);
                if (targetUrl) {
                    window.location.href = targetUrl;
                }
            });
        }
    };
}
</script>

          <!-- User Profile Dropdown -->
          <div class="relative" x-data="{ open: false }">
            <button @click="open = !open" 
                    class="group flex items-center gap-2.5 text-xs sm:text-sm font-bold text-gray-800 dark:text-white hover:text-amber-500 dark:hover:text-amber-400 focus:outline-none p-1 rounded-xl transition cursor-pointer"
                    :class="open ? 'text-amber-500 dark:text-amber-400' : ''">
              <!-- Navbar Avatar (x-user-avatar: foto or initials) -->
              <x-user-avatar :user="auth()->user()" size="w-9 h-9 sm:w-10 sm:h-10" bg="bg-amber-400" textColor="text-gray-900" textSize="text-sm" />
              <span class="hidden sm:inline font-extrabold text-sm transition-colors duration-200">{{ auth()->user()->nama }}</span>
              <svg class="w-4 h-4 text-gray-500 group-hover:text-amber-500 dark:group-hover:text-amber-400 transition duration-200" 
                   :class="open ? 'rotate-180 !text-amber-500 dark:!text-amber-400' : ''" 
                   fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
              </svg>
            </button>

            <!-- Enlarged Proportional User Dropdown Menu -->
            <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 mt-3 w-72 sm:w-80 bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-700/80 z-50 overflow-hidden">
              
              <!-- User Header Card -->
              <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 flex items-center gap-3.5">
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-black text-gray-900 dark:text-white truncate">{{ auth()->user()->nama }}</p>
                  <p class="text-xs text-gray-500 truncate">{{ auth()->user()->email }}</p>
                </div>
              </div>
              
              <!-- Client Specific Menu Links with Clean Vector SVG Icons -->
              @if(auth()->user()->role === 'client')
                <a href="{{ url('/client/bookings') }}" class="px-5 py-3.5 text-xs sm:text-sm text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 border-b border-gray-100 dark:border-gray-700/60 transition flex items-center gap-3 font-bold group">
                  <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-400 dark:hover:text-amber-400 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                  <span>Reservasi Saya</span>
                </a>
                <a href="{{ url('/client/favorites') }}" class="px-5 py-3.5 text-xs sm:text-sm text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 border-b border-gray-100 dark:border-gray-700/60 transition flex items-center gap-3 font-bold group">
                  <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-400 dark:hover:text-amber-400 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z" /></svg>
                  <span>Fotografer Favorit</span>
                </a>
                <a href="{{ url('/client/invoices') }}" class="px-5 py-3.5 text-xs sm:text-sm text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 border-b border-gray-100 dark:border-gray-700/60 transition flex items-center gap-3 font-bold group">
                  <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-400 dark:hover:text-amber-400 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                  <span>Riwayat Pembayaran</span>
                </a>
                <a href="{{ url('/client/galleries') }}" class="px-5 py-3.5 text-xs sm:text-sm text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 border-b border-gray-100 dark:border-gray-700/60 transition flex items-center gap-3 font-bold group">
                  <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-400 dark:hover:text-amber-400 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                  <span>Galeri Hasil Foto Saya</span>
                </a>
                <a href="{{ route('client.activities') }}" class="px-5 py-3.5 text-xs sm:text-sm text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 border-b border-gray-100 dark:border-gray-700/60 transition flex items-center gap-3 font-bold group">
                  <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-400 dark:hover:text-amber-400 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                  <span>Aktivitas Komunitas</span>
                </a>
                <a href="{{ url('/chat') }}" class="px-5 py-3.5 text-xs sm:text-sm text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 border-b border-gray-100 dark:border-gray-700/60 transition flex items-center gap-3 font-bold group">
                  <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-400 dark:hover:text-amber-400 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                  <span>Ruang Chat</span>
                </a>
                <a href="{{ url('/profile') }}" class="px-5 py-3.5 text-xs sm:text-sm text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 border-b border-gray-100 dark:border-gray-700/60 transition flex items-center gap-3 font-bold group">
                  <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-400 dark:hover:text-amber-400 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                  <span>Pengaturan Profil</span>
                </a>
              @elseif(auth()->user()->role === 'photographer')
                <a href="{{ route('photographer.dashboard') }}" class="px-5 py-3.5 text-xs sm:text-sm text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 border-b border-gray-100 dark:border-gray-700/60 transition flex items-center gap-3 font-bold group">
                  <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-400 dark:hover:text-amber-400 transition" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
                  <span>Dashboard</span>
                </a>
              @else
                <a href="{{ route('admin.dashboard') }}" class="px-5 py-3.5 text-xs sm:text-sm text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 border-b border-gray-100 dark:border-gray-700/60 transition flex items-center gap-3 font-bold group">
                  <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-400 dark:hover:text-amber-400 transition" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
                  <span>Dashboard</span>
                </a>
              @endif
              
              <!-- Logout Action Button with Confirmation Modal Trigger (Full-Bleed Rounded Bottom & Generous Spacing) -->
              <button type="button" 
                      @click="open = false; $dispatch('open-confirm-modal', { title: 'Konfirmasi Keluar Akun', message: 'Apakah Anda yakin ingin keluar dari akun LensMatch?', actionUrl: '{{ route('logout') }}', method: 'POST', buttonText: 'Ya, Keluar Akun', iconType: 'logout', buttonClass: 'bg-red-600 hover:bg-red-700 text-white' })" 
                      class="w-full text-left px-5 pt-4 pb-5 text-xs sm:text-sm font-extrabold text-red-600 hover:bg-red-50 dark:hover:bg-red-950/50 transition flex items-center gap-3 group cursor-pointer">
                <svg class="w-4 h-4 text-red-500 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                <span>Keluar Akun</span>
              </button>
            </div>
          </div>
        @else
          <a href="{{ url('/login') }}" class="text-xs font-bold text-gray-700 hover:text-amber-400 dark:hover:text-amber-400 dark:text-gray-300 px-3 py-2 transition">Masuk</a>
          <a href="{{ url('/register') }}" class="px-5 py-2 text-xs font-extrabold text-gray-900 bg-amber-400 hover:bg-amber-500 rounded-xl shadow-xs transition">Daftar</a>
        @endauth

        @if(!request()->routeIs('public.elearning.show') && !request()->routeIs('public.elearning.checkout') && !request()->routeIs('client.chat*') && !request()->is('chat*'))
          <!-- Mobile Hamburger Menu Button -->
          <button type="button" 
                  @click="mobileMenuOpen = !mobileMenuOpen" 
                  class="md:hidden p-2 rounded-xl text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-amber-500 focus:outline-none transition cursor-pointer"
                  aria-label="Menu Navigasi Mobile">
            <svg x-show="!mobileMenuOpen" class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
            <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5 sm:w-6 sm:h-6 text-rose-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        @endif
      </div>
    </div>
  </div>

  @if(!request()->routeIs('public.elearning.show') && !request()->routeIs('public.elearning.checkout') && !request()->routeIs('client.chat*') && !request()->is('chat*'))
    <!-- Mobile Navigation Drawer -->
    <div x-show="mobileMenuOpen" 
         x-cloak 
         @click.away="mobileMenuOpen = false" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="md:hidden border-t border-gray-100 dark:border-gray-800 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md px-4 py-3 space-y-1 shadow-lg">
      <a href="{{ url('/') }}" class="block px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ request()->is('/') ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
        Beranda
      </a>
      <a href="{{ url('/fotografer') }}" class="block px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ request()->is('fotografer*') ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
        Cari Fotografer
      </a>
      <a href="{{ url('/forum') }}" class="block px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ request()->is('forum*') ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
        Komunitas Forum
      </a>
      <a href="{{ url('/lomba') }}" class="block px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ request()->is('lomba*') ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
        Informasi Lomba
      </a>
      <a href="{{ url('/elearning') }}" class="block px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ request()->is('elearning*') ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 font-extrabold' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800' }}">
        E-Learning
      </a>
    </div>
  @endif
</header>
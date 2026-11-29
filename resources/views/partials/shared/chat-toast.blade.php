<!-- Floating Real-Time Chat Notification Toast (Proportional & Anti-AI Slop) -->
<div 
  x-data="{
    toasts: [],
    addToast(chat) {
      if (!chat) return;

      // Sembunyikan toast jika pengguna sedang membuka thread obrolan yang sama
      const path = window.location.pathname;
      const currentThread = new URLSearchParams(window.location.search).get('thread');
      if (path.includes('/chat') && currentThread && String(currentThread) === String(chat.thread_id)) {
        return;
      }

      const id = Date.now() + Math.random();
      const toast = {
        id: id,
        thread_id: chat.thread_id,
        sender_name: chat.sender_name || 'Pengguna',
        sender_avatar: chat.sender_avatar || null,
        message: chat.message || 'Pesan baru masuk.',
        url: chat.url || ('/chat?thread=' + chat.thread_id),
        time: chat.time || 'Baru saja'
      };

      // Maksimal 2 kartu mengambang agar tidak menutupi layar
      if (this.toasts.length >= 2) {
        this.toasts.shift();
      }
      this.toasts.push(toast);

      // Auto dismiss setelah 6 detik
      setTimeout(() => {
        this.removeToast(id);
      }, 6000);
    },
    removeToast(id) {
      this.toasts = this.toasts.filter(t => t.id !== id);
    },
    goToChat(toast) {
      this.removeToast(toast.id);
      window.location.href = toast.url;
    }
  }"
  @show-chat-toast.window="addToast($event.detail)"
  class="fixed bottom-6 right-6 z-[9998] space-y-3 max-w-sm w-full pointer-events-none"
>
  <template x-for="t in toasts" :key="t.id">
    <div 
      x-transition:enter="transition ease-out duration-300 transform"
      x-transition:enter-start="translate-y-4 opacity-0 scale-95"
      x-transition:enter-end="translate-y-0 opacity-100 scale-100"
      x-transition:leave="transition ease-in duration-200 transform"
      x-transition:leave-start="translate-y-0 opacity-100 scale-100"
      x-transition:leave-end="translate-y-4 opacity-0 scale-95"
      @click="goToChat(t)"
      class="pointer-events-auto bg-white dark:bg-gray-800 rounded-2xl p-4 shadow-2xl border border-gray-200 dark:border-gray-700 flex items-start gap-3.5 cursor-pointer hover:border-amber-400 dark:hover:border-amber-400 transition group select-none relative overflow-hidden"
    >
      <!-- Garis Aksen Kiri Brand Amber -->
      <div class="absolute left-0 top-0 bottom-0 w-1 bg-amber-400"></div>

      <!-- Avatar Pengirim -->
      <div class="shrink-0 relative mt-0.5">
        <template x-if="t.sender_avatar">
          <img :src="t.sender_avatar" :alt="t.sender_name" class="w-10 h-10 rounded-full object-cover ring-2 ring-gray-100 dark:ring-gray-700" />
        </template>
        <template x-if="!t.sender_avatar">
          <div class="w-10 h-10 rounded-full bg-amber-400 text-gray-950 font-black text-xs flex items-center justify-center">
            <span x-text="t.sender_name.substring(0, 2).toUpperCase()"></span>
          </div>
        </template>
      </div>

      <!-- Ringkasan Pesan -->
      <div class="flex-1 min-w-0 pr-1">
        <div class="flex items-center justify-between gap-2">
          <h4 class="text-xs font-black text-gray-900 dark:text-white truncate group-hover:text-amber-600 dark:group-hover:text-amber-400 transition" x-text="t.sender_name"></h4>
          <span class="text-[10px] text-gray-400 font-medium shrink-0" x-text="t.time"></span>
        </div>
        <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 line-clamp-2 leading-relaxed" x-text="t.message"></p>
        <div class="mt-2.5 flex items-center justify-between">
          <span class="text-[11px] font-bold text-amber-600 dark:text-amber-400 inline-flex items-center gap-1 group-hover:underline">
            <span>Buka Obrolan</span>
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
          </span>
        </div>
      </div>

      <!-- Tombol Tutup X -->
      <button type="button" @click.stop="removeToast(t.id)" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 shrink-0 p-1 rounded-lg transition cursor-pointer" title="Tutup Notifikasi">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
    </div>
  </template>
</div>

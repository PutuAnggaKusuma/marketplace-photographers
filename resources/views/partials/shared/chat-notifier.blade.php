@auth
<script>
document.addEventListener('alpine:init', () => {
  if (Alpine.store('chatNotifier')) return;

  Alpine.store('chatNotifier', {
    unreadCount: 0,
    _pollTimer: null,
    _abortController: null,
    _isUnloading: false,

    init() {
      this.fetchUnread();
      this._pollTimer = setInterval(() => {
        this.fetchUnread();
      }, 15000);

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

      const listenChatEcho = () => {
        if (window.Echo) {
          window.Echo.private('user.{{ auth()->id() }}')
            .listen('.chat.received', (e) => {
              if (e && e.chat) {
                this.unreadCount++;
                window.dispatchEvent(new CustomEvent('show-chat-toast', { detail: e.chat }));
              }
            });
        } else {
          setTimeout(listenChatEcho, 600);
        }
      };
      listenChatEcho();
    },

    async fetchUnread() {
      if (this._isUnloading) return;
      try {
        if (this._abortController) {
          this._abortController.abort();
        }
        this._abortController = new AbortController();
        const res = await fetch('{{ route('chat.unread-count') }}', {
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          },
          signal: this._abortController.signal
        });
        if (res.ok) {
          const data = await res.json();
          this.unreadCount = data.unread_count || 0;
        }
      } catch (err) {
        // silent
      }
    }
  });
});
</script>

@include('partials.shared.chat-toast')
@endauth

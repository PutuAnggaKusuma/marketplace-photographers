<footer class="bg-[#222222] text-zinc-400 py-14 mt-0 border-t border-zinc-800">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-10 text-center md:text-left">
      <!-- Brand Column -->
      <div class="space-y-4 flex flex-col items-center md:items-start text-center md:text-left">
        <a href="{{ url('/') }}" class="inline-block">
          <img onerror="this.onerror=null;this.src=window.SVG_IMAGE_FALLBACK||'data:image/svg+xml;charset=UTF-8,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'800\' height=\'600\' viewBox=\'0 0 800 600\' fill=\'none\'%3E%3Crect width=\'800\' height=\'600\' fill=\'%23F3F4F6\'/%3E%3Cpath d=\'M360 260C360 248.954 368.954 240 380 240H420C431.046 240 440 248.954 440 260V265H450C466.569 265 480 278.431 480 295V345C480 361.569 466.569 375 450 375H350C333.431 375 320 361.569 320 345V295C320 278.431 333.431 265 350 265H360V260Z\' stroke=\'%239CA3AF\' stroke-width=\'12\' stroke-linecap=\'round\' stroke-linejoin=\'round\'/%3E%3Ccircle cx=\'400\' cy=\'320\' r=\'30\' stroke=\'%239CA3AF\' stroke-width=\'12\'/%3E%3Cline x1=\'310\' y1=\'240\' x2=\'490\' y2=\'390\' stroke=\'%23EF4444\' stroke-width=\'10\' stroke-linecap=\'round\'/%3E%3Ctext x=\'400\' y=\'450\' font-family=\'sans-serif\' font-size=\'22\' font-weight=\'700\' fill=\'%236B7280\' text-anchor=\'middle\'%3EGambar Tidak Dapat Dimuat%3C/text%3E%3C/svg%3E';" src="{{ asset('images/logo/lensmatch_logo_transparent_yellow.png') }}" class="h-9 w-auto mx-auto md:mx-0" alt="LensMatch Logo" />
        </a>
        <p class="text-xs text-zinc-400 leading-relaxed max-w-sm mx-auto md:mx-0 text-center md:text-left">
          Platform marketplace booking fotografer terpercaya. Cari fotografer profesional, buat kontrak aman, serta gabung komunitas fotografi dalam satu tempat.
        </p>
      </div>

      <!-- Marketplace Links -->
      <div class="flex flex-col items-center md:items-start text-center md:text-left">
        <h4 class="w-full text-white text-xs font-bold uppercase tracking-wider mb-4 border-b border-zinc-700/60 pb-2 text-center md:text-left">Marketplace</h4>
        <ul class="w-full space-y-2.5 text-xs text-center md:text-left">
          <li><a href="{{ url('/fotografer') }}" class="hover:text-amber-400 transition">Cari Fotografer</a></li>
          <li><a href="{{ url('/fotografer?cat=wedding') }}" class="hover:text-amber-400 transition">Fotografi Wedding</a></li>
          <li><a href="{{ url('/fotografer?cat=event') }}" class="hover:text-amber-400 transition">Fotografi Event</a></li>
          <li><a href="{{ url('/fotografer?cat=portrait') }}" class="hover:text-amber-400 transition">Fotografi Portrait</a></li>
        </ul>
      </div>

      <!-- Komunitas Links -->
      <div class="flex flex-col items-center md:items-start text-center md:text-left">
        <h4 class="w-full text-white text-xs font-bold uppercase tracking-wider mb-4 border-b border-zinc-700/60 pb-2 text-center md:text-left">Komunitas</h4>
        <ul class="w-full space-y-2.5 text-xs text-center md:text-left">
          <li><a href="{{ url('/forum') }}" class="hover:text-amber-400 transition">Forum Diskusi Komunitas</a></li>
          <li><a href="{{ url('/lomba') }}" class="hover:text-amber-400 transition">Informasi Lomba</a></li>
          <li><a href="{{ url('/e-learning') }}" class="hover:text-amber-400 transition">E-Learning</a></li>
        </ul>
      </div>

      <!-- Bantuan Links -->
      <div class="flex flex-col items-center md:items-start text-center md:text-left">
        <h4 class="w-full text-white text-xs font-bold uppercase tracking-wider mb-4 border-b border-zinc-700/60 pb-2 text-center md:text-left">Bantuan</h4>
        <ul class="w-full space-y-2.5 text-xs text-center md:text-left">
          <li><a href="{{ route('public.faq') }}" class="hover:text-amber-400 transition">Pusat Bantuan</a></li>
          <li><a href="{{ route('public.privacy') }}" class="hover:text-amber-400 transition">Kebijakan Privasi</a></li>
          <li><a href="{{ route('public.terms') }}" class="hover:text-amber-400 transition">Syarat Ketentuan</a></li>
        </ul>
      </div>
    </div>

    <div class="border-t border-zinc-800 mt-12 pt-6 flex flex-col sm:flex-row justify-between items-center text-xs text-zinc-500 gap-4 text-center sm:text-left">
      <p class="text-center sm:text-left">&copy; 2026 LensMatch Platform Booking Fotografer — All rights reserved.</p>
      <div class="flex flex-wrap justify-center sm:justify-end gap-6 w-full sm:w-auto">
        <a href="{{ route('public.privacy') }}" class="hover:text-amber-400 transition">Kebijakan Privasi</a>
        <a href="{{ route('public.terms') }}" class="hover:text-amber-400 transition">Syarat Ketentuan</a>
      </div>
    </div>
  </div>
</footer>

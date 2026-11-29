@extends('layouts.app')

@section('title', 'Galeri Hasil Foto Saya — LensMatch')

@section('content')

<section class="py-12 bg-white dark:bg-gray-900 min-h-screen" x-data="{ 
  openRevisionModal: null,
  isLoading: false,
  currentStatus: '{{ $filterStatus ?? 'all' }}',
  searchTimer: null,

  applyFilter(val) {
    this.currentStatus = val;
    let url = new URL(window.location.href);
    if (val && val !== 'all') {
      url.searchParams.set('status', val);
    } else {
      url.searchParams.delete('status');
    }
    url.searchParams.set('page', '1');
    this.fetchTable(url.toString());
  },

  handleSearch(e) {
    clearTimeout(this.searchTimer);
    let q = e.target.value.trim();
    this.searchTimer = setTimeout(() => {
      let url = new URL(window.location.href);
      if (q !== '') {
        url.searchParams.set('q', q);
      } else {
        url.searchParams.delete('q');
      }
      url.searchParams.set('page', '1');
      this.fetchTable(url.toString());
    }, 350);
  },

  fetchTable(url) {
    this.isLoading = true;
    window.history.pushState({}, '', url);
    fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(res => {
        if (!res.ok) throw new Error('Network error');
        return res.text();
      })
      .then(html => {
        let parser = new DOMParser();
        let doc = parser.parseFromString(html, 'text/html');
        let newTable = doc.querySelector('#dashboard-table-container');
        let curTable = document.querySelector('#dashboard-table-container');
        if (newTable && curTable) {
          curTable.innerHTML = newTable.innerHTML;
          if (window.Alpine) window.Alpine.initTree(curTable);
        }
        let newStats = doc.querySelector('#dashboard-stats-container');
        let curStats = document.querySelector('#dashboard-stats-container');
        if (newStats && curStats) {
          curStats.innerHTML = newStats.innerHTML;
        }
      })
      .catch(err => {
        console.error(err);
      })
      .finally(() => {
        this.isLoading = false;
      });
  }
}">

  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-3xl font-black text-gray-900 dark:text-white">
          Galeri Hasil Foto Saya
        </h1>
      </div>
    </div>

    <!-- 4 Clean Summary Metric Cards (Matching Dashboard & Table Standard - Rule #64) -->
    <div id="dashboard-stats-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
      <!-- Card 1: Total Galeri -->
      <div class="bg-white dark:bg-gray-800 p-3.5 sm:p-5 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs space-y-2">
        <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Total Galeri</span>
        <h2 class="text-xs font-black text-gray-900 dark:text-white tracking-tight">{{ $stats['total'] ?? 0 }} Sesi</h2>
      </div>

      <!-- Card 2: Menunggu Konfirmasi -->
      <div class="bg-white dark:bg-gray-800 p-3.5 sm:p-5 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs space-y-2">
        <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Menunggu Konfirmasi</span>
        <h2 class="text-xs font-black text-gray-900 dark:text-white tracking-tight">{{ $stats['pending_client'] ?? 0 }} Sesi</h2>
      </div>

      <!-- Card 3: Selesai Disetujui -->
      <div class="bg-white dark:bg-gray-800 p-3.5 sm:p-5 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs space-y-2">
        <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Selesai Disetujui</span>
        <h2 class="text-xs font-black text-gray-900 dark:text-white tracking-tight">{{ $stats['completed'] ?? 0 }} Sesi</h2>
      </div>

      <!-- Card 4: Belum Diulas -->
      <div class="bg-white dark:bg-gray-800 p-3.5 sm:p-5 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs space-y-2">
        <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Belum Diulas</span>
        <h2 class="text-xs font-black text-gray-900 dark:text-white tracking-tight">{{ $stats['unreviewed'] ?? 0 }} Sesi</h2>
      </div>
    </div>

    <!-- Toolbar: Filter Status di Kiri, Search Bar di Kanan (Rule #107 Standard) -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs p-4 flex flex-col md:flex-row items-center justify-between gap-4">
      
      <!-- Filter Status (Alpine.js Custom Floating Dropdown) -->
      <div class="flex items-center gap-3 w-full md:w-auto">
        @php
          $statusLabels = [
            'all' => 'Semua Status Galeri',
            'pending' => 'Menunggu Konfirmasi Klien',
            'revision' => 'Menunggu Revisi Fotografer',
            'completed' => 'Selesai Disetujui',
            'unreviewed' => 'Belum Diulas',
            'reviewed' => 'Sudah Diulas'
          ];
          $curStatName = $statusLabels[$filterStatus ?? 'all'] ?? 'Semua Status Galeri';
        @endphp
        <div class="relative w-full sm:w-auto min-w-[220px]" x-data="{ open: false, selectedId: '{{ $filterStatus ?? 'all' }}', selectedName: '{{ $curStatName }}' }">
          <button @click="open = !open" type="button" 
                  class="w-full px-3.5 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs font-bold text-gray-800 dark:text-white flex items-center justify-between gap-2 shadow-2xs hover:border-amber-400 dark:hover:border-amber-500 cursor-pointer transition">
            <span x-text="selectedName" class="truncate"></span>
            <svg class="w-3.5 h-3.5 text-gray-400 shrink-0 transition-transform duration-200" :class="open ? 'rotate-180 text-amber-500' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
          </button>
          <div x-show="open" @click.away="open = false" x-transition 
               class="absolute z-50 left-0 mt-2 min-w-[220px] w-full bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-100 dark:border-gray-700/80 py-1 max-h-60 overflow-y-auto" style="display: none;">
            @foreach($statusLabels as $stKey => $stVal)
              <button type="button" 
                      @click="selectedId = '{{ $stKey }}'; selectedName = '{{ $stVal }}'; open = false; applyFilter('{{ $stKey }}')"
                      class="w-full px-3.5 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600 transition flex items-center justify-between text-left cursor-pointer border-b border-gray-50 dark:border-gray-700/40 last:border-0"
                      :class="selectedId === '{{ $stKey }}' ? 'bg-amber-50/70 dark:bg-amber-950/30 text-amber-600 font-extrabold' : ''">
                <span>{{ $stVal }}</span>
              </button>
            @endforeach
          </div>
        </div>
      </div>

      <!-- Search Bar di Kanan -->
      <div class="relative w-full md:w-80">
        <input type="text" 
               @input="handleSearch($event)" 
               placeholder="Cari fotografer, layanan, lokasi..." 
               value="{{ $searchQuery ?? '' }}"
               class="w-full pl-4 pr-10 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-500 focus:border-amber-500 outline-none transition">
        <svg class="w-4 h-4 text-gray-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
      </div>
    </div>

    <div id="dashboard-table-container" class="transition-opacity duration-200" :class="isLoading ? 'opacity-40 pointer-events-none' : 'opacity-100'">

    <!-- Galleries Card Grid (2 Kolom Horizontal, Diperpanjang ke Bawah / Vertikal) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">

      @forelse($contracts as $c)

        @php
          $detail = $c->bookingDetail;
          $photographer = $c->photographer;
          $testimonial = $c->testimonial;
        @endphp

        <div class="gallery-card bg-white dark:bg-gray-800 p-6 sm:p-7 rounded-3xl border border-gray-200 dark:border-gray-700/80 shadow-xs transition hover:border-amber-400/60 flex flex-col h-auto">

          

          <!-- Upper Section: Info & Meta -->

          <div class="space-y-6 sm:space-y-7">

            

            <!-- Header: Photographer Info + Review CTA -->

            <div class="flex items-start justify-between gap-4">

              <div class="flex items-center gap-3.5 min-w-0">

                <div class="w-12 h-12 rounded-full overflow-hidden bg-gray-100 dark:bg-gray-700 border-2 border-amber-400 shrink-0">

                  @if($photographer && $photographer->foto)

                    <img onerror="this.onerror=null;this.src=window.SVG_IMAGE_FALLBACK;" src="{{ $photographer->foto }}" alt="{{ $photographer->nama }}" class="w-full h-full object-cover">

                  @else

                    <div class="w-full h-full flex items-center justify-center bg-amber-400 text-gray-900 font-black text-sm">

                      {{ $photographer ? substr($photographer->nama, 0, 2) : 'FT' }}

                    </div>

                  @endif

                </div>

                <div class="min-w-0">

                  <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">

                    {{ $photographer->nama ?? 'Mitra Fotografer' }}

                  </h3>

                  <p class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5">
                    {{ $detail?->service?->nama_layanan ?? 'Penawaran Khusus' }}
                  </p>
                </div>
              </div>

              @if($c->status_contract === 'completed' && $c->is_validated_client)
                @if(!$testimonial)
                  <button type="button" 
                          @click="$dispatch('open-review-modal', {
                              contractId: {{ $c->id }},
                              photoName: '{{ addslashes($photographer->nama ?? 'Fotografer') }}',
                              serviceName: '{{ addslashes($detail?->service?->nama_layanan ?? 'Penawaran Khusus') }}',
                              isEdit: false
                          })"
                          class="text-xs font-extrabold text-amber-500 dark:text-amber-400 underline underline-offset-4 decoration-amber-500 hover:text-amber-600 hover:decoration-amber-600 transition cursor-pointer shrink-0">
                    Beri Ulasan
                  </button>
                @else
                  <button type="button" 
                          @click="$dispatch('open-review-modal', {
                              contractId: {{ $c->id }},
                              testimonialId: {{ $testimonial->id }},
                              photoName: '{{ addslashes($photographer->nama ?? 'Fotografer') }}',
                              serviceName: '{{ addslashes($detail?->service?->nama_layanan ?? 'Penawaran Khusus') }}',
                              rating: {{ (int) $testimonial->rating }},
                              reviewText: '{{ addslashes($testimonial->deskripsi_review) }}',
                              isEdit: true
                          })"
                          class="text-xs font-bold text-gray-500 dark:text-gray-400 hover:text-amber-600 dark:hover:text-amber-400 underline underline-offset-4 decoration-gray-400/60 hover:decoration-amber-500 transition cursor-pointer shrink-0">
                    Edit Ulasan
                  </button>
                @endif
              @endif

            </div>

            <!-- Session Date, Location & Status Meta (Vertically Spaced with Aligned Colons) -->

            <table class="text-xs text-gray-600 dark:text-gray-300 border-collapse">

              <tbody>

                <tr class="align-baseline">

                  <td class="text-gray-400 font-medium whitespace-nowrap pr-2.5 py-1.5">Tanggal Sesi</td>

                  <td class="text-gray-400 font-medium px-1 py-1.5">:</td>

                  <td class="font-bold text-gray-900 dark:text-white pl-2 py-1.5">{{ $detail && $detail->booking_date ? \Carbon\Carbon::parse($detail->booking_date)->translatedFormat('d F Y') : '-' }}</td>

                </tr>

                @if($detail && $detail->lokasi)

                  <tr class="align-baseline">

                    <td class="text-gray-400 font-medium whitespace-nowrap pr-2.5 py-1.5">Lokasi</td>

                    <td class="text-gray-400 font-medium px-1 py-1.5">:</td>

                    <td class="font-bold text-gray-900 dark:text-white pl-2 py-1.5 max-w-[170px] sm:max-w-xs truncate" title="{{ $detail->lokasi }}">{{ $detail->lokasi }}</td>

                  </tr>

                @endif

                @php
                  $isRevisionPending = str_starts_with($detail?->catatan_fotografer ?? '', 'Klien meminta revisi:');
                @endphp
                <tr class="align-baseline">
                  <td class="text-gray-400 font-medium whitespace-nowrap pr-2.5 py-1.5">Status</td>
                  <td class="text-gray-400 font-medium px-1 py-1.5">:</td>
                  <td class="font-bold pl-2 py-1.5 {{ $c->is_validated_client ? 'text-emerald-600 dark:text-emerald-400' : ($isRevisionPending ? 'text-amber-600 dark:text-amber-400' : 'text-blue-600 dark:text-blue-400') }}">
                    {{ $c->is_validated_client ? 'Selesai' : ($isRevisionPending ? 'Menunggu Revisi Fotografer' : 'Menunggu Konfirmasi Klien') }}
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Tautan Album Google Drive -->
            <div class="space-y-1.5 text-xs">
              <span class="text-[10px] font-medium uppercase tracking-wider text-gray-400 dark:text-gray-500 block">
                Tautan Album Google Drive:
              </span>
              <a href="{{ $detail->hasil_foto_url }}" target="_blank" class="font-mono text-xs text-gray-900 dark:text-white font-bold underline underline-offset-4 decoration-gray-900/40 dark:decoration-white/40 hover:text-gray-600 dark:hover:text-gray-300 inline-flex items-center gap-1.5 break-all leading-relaxed transition group">
                <span class="break-all">{{ $detail->hasil_foto_url }}</span>
                <svg class="w-3.5 h-3.5 shrink-0 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 text-gray-900 dark:text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                </svg>
              </a>
            </div>

            <!-- Pesan Pengantar / Catatan Revisi (Clean Text / Tanpa Kotak Badge) -->
            <div class="space-y-1.5 pt-1">
              <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-amber-600 dark:text-amber-400 block">
                  {{ $isRevisionPending ? 'Catatan Permintaan Revisi' : 'Pesan Pengantar Fotografer' }}
                </span>
                <span class="text-[10px] font-bold text-gray-400 dark:text-gray-500 shrink-0">
                  {{ $isRevisionPending ? 'Oleh Anda' : ($photographer->nama ?? 'Fotografer') }}
                </span>
              </div>

              @if(!empty($detail->catatan_fotografer))
                <p class="text-xs sm:text-[13px] text-gray-700 dark:text-gray-300 leading-relaxed italic font-normal">
                  “{{ $isRevisionPending ? str_replace('Klien meminta revisi: ', '', $detail->catatan_fotografer) : $detail->catatan_fotografer }}”
                </p>
              @else
                <p class="text-xs text-gray-400 dark:text-gray-500 leading-relaxed italic font-normal">
                  Fotografer tidak menyematkan pesan pengantar khusus. Silakan langsung mengunduh hasil foto Anda melalui tautan album di atas.
                </p>
              @endif
            </div>

            <!-- Status & Aksi Penyelesaian Pesanan -->
            @if(!$c->is_validated_client)
              <div class="pt-2">
                <div class="space-y-3 p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700">
                  @php
                    $isRevisionPending = str_starts_with($detail?->catatan_fotografer ?? '', 'Klien meminta revisi:');
                    $isDpBooking = $c->payment_type === 'dp';
                    $fullPayment = $c->payments->where('contract_payment_type', 'full')->first();
                    $isPelunasanPending = $isDpBooking && (!$fullPayment || $fullPayment->payment_status !== 'completed');
                  @endphp
                  @if($isRevisionPending)
                    <div class="space-y-0.5">
                      <span class="text-xs font-black text-amber-600 dark:text-amber-400 block">Permintaan Revisi Sedang Diproses</span>
                      <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                        Anda telah mengajukan permintaan revisi. Mitra fotografer sedang memperbaharui hasil foto sesuai catatan Anda.
                      </p>
                    </div>
                  @elseif($isPelunasanPending)
                    <div class="space-y-0.5">
                      <span class="text-xs font-black text-amber-600 dark:text-amber-400 block">Pelunasan Pembayaran Diperlukan</span>
                      <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                        Sesi ini menggunakan skema uang muka (DP). Silakan selesaikan pelunasan sisa pembayaran untuk dapat mengonfirmasi penerimaan hasil foto.
                      </p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1">
                      <!-- Tombol Pelunasan (Amber LensMatch) -->
                      <a href="{{ route('booking.invoice', $c->id) }}"
                         class="flex-1 py-2.5 px-4 rounded-xl bg-amber-400 hover:bg-amber-500 text-gray-950 font-extrabold text-xs shadow-xs transition text-center cursor-pointer">
                        Selesaikan Pelunasan
                      </a>

                      <!-- Tombol Minta Revisi -->
                      <button type="button" 
                              @click="openRevisionModal = {{ $c->id }}"
                              class="py-2.5 px-4 rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 font-extrabold text-xs transition text-center cursor-pointer">
                        Minta Revisi
                      </button>
                    </div>
                  @else
                    <div class="space-y-0.5">
                      <span class="text-xs font-black text-gray-900 dark:text-white block">Konfirmasi Hasil Pemotretan</span>
                      <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                        Silakan periksa album foto di atas. Jika Anda puas, klik tombol konfirmasi untuk menyelesaikan pesanan dan merilis pencairan dana mitra fotografer.
                      </p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1">
                      <!-- Tombol 1: Konfirmasi Selesai -->
                      <button type="button" 
                              @click="$dispatch('open-confirm-modal', {
                                  title: 'Konfirmasi Terima Hasil Foto?',
                                  message: 'Apakah Anda sudah memeriksa album foto dan puas dengan hasilnya? Setelah dikonfirmasi, pesanan akan diselesaikan dan dana pembayaran akan diteruskan ke mitra fotografer.',
                                  confirmText: 'Ya, Selesaikan Pesanan',
                                  type: 'success',
                                  actionUrl: '{{ route('client.bookings.confirm-gallery', $c->id) }}',
                                  method: 'POST'
                              })"
                              class="flex-1 py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-xs transition text-center cursor-pointer">
                        Konfirmasi Selesai
                      </button>

                      <!-- Tombol 2: Minta Revisi -->
                      <button type="button" 
                              @click="openRevisionModal = {{ $c->id }}"
                              class="py-2.5 px-4 rounded-xl border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 font-extrabold text-xs transition text-center cursor-pointer">
                        Minta Revisi
                      </button>
                    </div>
                  @endif
                </div>
              </div>
            @endif</div>

        </div>

      @empty

        <div class="col-span-1 md:col-span-2 bg-white dark:bg-gray-800 p-12 text-center rounded-3xl border border-gray-200 dark:border-gray-700/80 space-y-4">
          <div class="w-14 h-14 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 flex items-center justify-center mx-auto">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
          </div>

          <div class="space-y-1">
            <h4 class="text-xs font-black text-gray-900 dark:text-white">
              @if(($filterStatus ?? 'all') !== 'all' || ($searchQuery ?? '') !== '')
                Tidak Ada Galeri Foto yang Sesuai Filter
              @else
                Belum Ada Galeri Foto Yang Selesai
              @endif
            </h4>
            <p class="text-xs text-gray-400 max-w-md mx-auto">
              @if(($filterStatus ?? 'all') !== 'all' || ($searchQuery ?? '') !== '')
                Tidak ditemukan sesi hasil foto dengan kriteria filter atau pencarian saat ini.
              @else
                Tautan galeri foto hasil sesi pemotretan Anda akan tampil otomatis di halaman ini setelah fotografer mengunggah link album foto.
              @endif
            </p>
          </div>

          <div class="pt-1">
            @if(($filterStatus ?? 'all') !== 'all' || ($searchQuery ?? '') !== '')
              <a href="{{ route('client.galleries') }}" class="inline-block px-5 py-2.5 bg-amber-400 hover:bg-amber-500 text-gray-950 font-extrabold text-xs rounded-xl shadow-xs transition cursor-pointer">
                Reset Filter
              </a>
            @else
              <a href="{{ route('client.bookings') }}" class="inline-block px-5 py-2.5 bg-amber-400 hover:bg-amber-500 text-gray-950 font-extrabold text-xs rounded-xl shadow-xs transition">
                Lihat Status Reservasi Saya
              </a>
            @endif
          </div>
        </div>

      @endforelse

    </div>

    @if($contracts->total() > 0)

      <div class="pt-4">

        {{ $contracts->links('partials.dashboard.pagination') }}

      </div>

    @endif

    </div>

  <!-- Modal Permintaan Revisi Klien -->

  <div x-show="openRevisionModal" 

       x-cloak 

       @keydown.escape.window="openRevisionModal = null" 

       class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs overflow-y-auto"

       x-transition>

    <div @click.away="openRevisionModal = null" 
         class="relative bg-white dark:bg-gray-800 max-w-md w-full max-h-[85vh] overflow-y-auto p-6 sm:p-7 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-2xl flex flex-col gap-5 my-auto">



      <div class="flex flex-col gap-1 text-center">

        <h3 class="text-base font-black text-gray-900 dark:text-white">Ajukan Permintaan Revisi Foto</h3>

        <p class="text-xs text-gray-500">Tuliskan bagian foto yang perlu perbaikan, penyesuaian retouching, atau warna.</p>

      </div>

      <form :action="'{{ url('/client/bookings') }}/' + openRevisionModal + '/request-revision'" method="POST"
            x-data="{
              catatan: '',
              touched: false,
              error: '',
              validateCatatan() {
                if (!this.catatan || !this.catatan.trim()) {
                  this.error = 'Rincian catatan revisi wajib diisi.';
                  return false;
                }
                if (this.catatan.trim().length < 5) {
                  this.error = 'Catatan revisi minimal 5 karakter.';
                  return false;
                }
                this.error = '';
                return true;
              },
              submitRevision(e) {
                this.touched = true;
                if (!this.validateCatatan()) {
                  e.preventDefault();
                  this.$refs.revisiInput?.focus();
                  return false;
                }
                return true;
              }
            }"
            @submit="submitRevision($event)"
            novalidate
            class="flex flex-col gap-4">

        @csrf

        <div>

          <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">Rincian Catatan Revisi <span class="text-rose-500">*</span></label>

          <textarea name="catatan_revisi" 
                    x-ref="revisiInput"
                    x-model="catatan"
                    @input="touched = true; validateCatatan()"
                    @blur="touched = true; validateCatatan()"
                    rows="4" 
                    placeholder="Contoh: Mohon penyesuaian tone warna pada foto keluarga di luar ruangan agak sedikit terang..." 
                    :class="touched && error ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
                    class="w-full px-3.5 py-2.5 text-xs rounded-xl border bg-gray-50 dark:bg-gray-900 text-gray-800 dark:text-white focus:outline-none focus:ring-2"></textarea>
          <p x-show="touched && error" x-text="error" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>

        </div>

        <div class="flex items-center justify-center gap-3">

          <button type="button" @click="openRevisionModal = null" class="px-5 py-2.5 border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700 text-xs font-bold text-gray-700 dark:text-gray-300 rounded-xl hover:bg-gray-100 transition cursor-pointer">

            Batal

          </button>

          <button type="submit" class="px-6 py-2.5 bg-amber-400 hover:bg-amber-500 text-gray-950 font-extrabold text-xs rounded-xl shadow-xs transition cursor-pointer">

            Kirim Permintaan

          </button>

        </div>

      </form>

    </div>

  </div>

  @if(session('open_review_modal') && session('review_contract_id'))

    @php

      $revContract = $contracts->firstWhere('id', session('review_contract_id'));

    @endphp

    @if($revContract)

      <div x-init="setTimeout(() => {

        $dispatch('open-review-modal', {

          contractId: {{ $revContract->id }},

          photoName: '{{ addslashes($revContract->photographer->nama ?? 'Fotografer') }}',

          serviceName: '{{ addslashes($revContract->bookingDetail?->service?->nama_layanan ?? 'Penawaran Khusus') }}',

          isEdit: false

        });

      }, 500)"></div>

    @endif

  @endif

  </div>

</section>

@include('partials.client.review-modal')

@endsection
@extends('layouts.app')

@section('title', 'Kelola Lomba — ' . $contest->judul_lomba)

@section('content')
<section class="pt-8 pb-16 bg-gray-50/50 dark:bg-gray-900/50 min-h-screen">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    <!-- Header & Breadcrumb (Rule #62 & #109) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div class="space-y-1 min-w-0">
        <nav class="flex items-center gap-1.5 min-w-0 overflow-hidden text-xs text-gray-400 dark:text-gray-500 font-bold mb-1.5">
          <a href="{{ route('public.contests.propose.history') }}" class="hover:text-amber-500 transition whitespace-nowrap shrink-0">Riwayat Pengajuan</a>
          <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
          <span class="text-gray-400 dark:text-gray-500 font-bold truncate min-w-0 max-w-[150px] sm:max-w-xs md:max-w-md">{{ $contest->judul_lomba }}</span>
        </nav>
        <h1 class="text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
          Kelola Lomba Penyelenggara
        </h1>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('public.contests.show', $contest->id) }}" class="px-4 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 transition">
          Lihat
        </a>
      </div>
    </div>

    @if($contest->admin_intervention_note)
      <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-900 dark:text-rose-200 space-y-1">
        <strong class="font-extrabold block text-rose-700 dark:text-rose-300">Catatan Intervensi Admin:</strong>
        <p>{{ $contest->admin_intervention_note }}</p>
      </div>
    @endif

    <!-- Metric Cards (Rule #64: 2 lines pure text-xs) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs space-y-1">
        <span class="text-xs font-bold text-gray-500 uppercase block">Total Pendaftar</span>
        <span class="text-xs font-black text-gray-900 dark:text-white block">{{ $contest->registrations->count() }} Peserta</span>
      </div>
      <div class="bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs space-y-1">
        <span class="text-xs font-bold text-gray-500 uppercase block">Karya Masuk</span>
        <span class="text-xs font-black text-gray-900 dark:text-white block">{{ $contest->submissions->count() }} Karya</span>
      </div>
      <div class="bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs space-y-1">
        <span class="text-xs font-bold text-gray-500 uppercase block">Hak Penyelenggara (90%)</span>
        <span class="text-xs font-black text-gray-900 dark:text-white block">
          {{ $contest->biaya_pendaftaran > 0 ? 'Rp ' . number_format($escrow['net_payout'], 0, ',', '.') : 'Gratis' }}
        </span>
      </div>
      <div class="bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs space-y-1">
        <span class="text-xs font-bold text-gray-500 uppercase block">Status Pencairan</span>
        <span class="text-xs font-black text-gray-900 dark:text-white block">
          @if($contest->biaya_pendaftaran <= 0)
            Tidak Berlaku
          @elseif($contest->payout_status === 'paid')
            Sudah Dicairkan
          @elseif($contest->payout_status === 'ready')
            Siap Dicairkan
          @elseif($contest->payout_status === 'held_by_admin')
            Ditahan Admin
          @else
            Menunggu Penjurian
          @endif
        </span>
      </div>
    </div>

    <!-- Tabel Seleksi Calon Peserta -->
    <div class="bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700/80 shadow-xs overflow-hidden">
      <div class="px-6 py-4">
        <h2 class="text-sm font-black text-gray-900 dark:text-white">Daftar Pendaftar Lomba</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-gray-50/70 dark:bg-gray-900/40 text-gray-500 dark:text-gray-400 uppercase font-bold">
              <th class="py-3 px-6">Peserta</th>
              <th class="py-3 px-4">Asal / Instansi</th>
              <th class="py-3 px-4">Status</th>
              @if($contest->biaya_pendaftaran > 0)
                <th class="py-3 px-4">Pembayaran</th>
              @endif
              <th class="py-3 px-6 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
            @forelse($contest->registrations as $reg)
              <tr class="hover:bg-amber-50/20 dark:hover:bg-amber-950/10">
                <td class="py-3.5 px-6">
                  <div class="font-extrabold text-gray-900 dark:text-white">{{ $reg->nama_lengkap }}</div>
                  <div class="text-[11px] text-gray-400">{{ $reg->email }}</div>
                </td>
                <td class="py-3.5 px-4 text-gray-600 dark:text-gray-300">
                  {{ $reg->asal_kota ?: '-' }} {{ $reg->instansi ? '(' . $reg->instansi . ')' : '' }}
                </td>
                <td class="py-3.5 px-4">
                  @if($reg->status_pendaftaran === 'disetujui')
                    <span class="text-emerald-600 dark:text-emerald-400 font-bold text-xs">Disetujui</span>
                  @elseif($reg->status_pendaftaran === 'ditolak')
                    <span class="text-rose-600 dark:text-rose-400 font-bold text-xs">Ditolak</span>
                  @else
                    <span class="text-amber-600 dark:text-amber-400 font-bold text-xs">Menunggu Seleksi</span>
                  @endif
                </td>
                @if($contest->biaya_pendaftaran > 0)
                  <td class="py-3.5 px-4">
                    @if($reg->status_pembayaran === 'lunas')
                      <span class="text-emerald-600 dark:text-emerald-400 font-bold text-xs">Lunas</span>
                    @elseif($reg->status_pembayaran === 'menunggu_konfirmasi')
                      <span class="text-amber-600 dark:text-amber-400 font-bold text-xs">Dicek Admin</span>
                    @else
                      <span class="text-gray-500 font-bold text-xs">Belum Bayar</span>
                    @endif
                  </td>
                @endif
                <td class="py-3.5 px-6 text-right">
                  @if($reg->status_pendaftaran === 'menunggu_verifikasi')
                    <div class="inline-flex items-center gap-1.5">
                      <form action="{{ route('public.contests.organizer.approve_participant', $reg->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 text-xs font-bold cursor-pointer">
                          Terima
                        </button>
                      </form>
                      <form action="{{ route('public.contests.organizer.reject_participant', $reg->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-bold cursor-pointer">
                          Tolak
                        </button>
                      </form>
                    </div>
                  @else
                    <span class="text-gray-400 text-xs">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="{{ $contest->biaya_pendaftaran > 0 ? 5 : 4 }}" class="py-8 text-center text-xs text-gray-400">
                  Belum ada peserta yang mendaftar pada lomba ini.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- Tabel Penjurian Karya & Penetapan Pemenang -->
    <div class="bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700/80 shadow-xs overflow-hidden">
      <div class="px-6 py-4">
        <h2 class="text-sm font-black text-gray-900 dark:text-white">Penjurian Karya Peserta</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-gray-50/70 dark:bg-gray-900/40 text-gray-500 dark:text-gray-400 uppercase font-bold">
              <th class="py-3 px-6">Karya</th>
              <th class="py-3 px-4">Peserta</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-6 text-right">Peringkat</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
            @forelse($contest->submissions as $sub)
              <tr class="hover:bg-amber-50/20 dark:hover:bg-amber-950/10">
                <td class="py-3.5 px-6">
                  <div class="flex items-center gap-3">
                    <img src="{{ $sub->image_url }}" onerror="this.onerror=null;this.src=window.SVG_IMAGE_FALLBACK;" alt="{{ $sub->judul_karya }}" class="w-12 h-10 rounded-lg object-cover bg-gray-100 shrink-0">
                    <div>
                      <div class="font-extrabold text-gray-900 dark:text-white">{{ $sub->judul_karya }}</div>
                      <a href="{{ $sub->image_url }}" target="_blank" class="text-[11px] font-bold text-blue-600 hover:underline">Buka Foto</a>
                    </div>
                  </div>
                </td>
                <td class="py-3.5 px-4 font-bold text-gray-700 dark:text-gray-200">
                  {{ $sub->user->nama ?? 'Peserta' }}
                </td>
                <td class="py-3.5 px-4">
                  @if($sub->status_submission === 'winner_1')
                    <span class="text-amber-600 dark:text-amber-400 font-extrabold text-xs">Juara 1</span>
                  @elseif($sub->status_submission === 'winner_2')
                    <span class="text-amber-600 dark:text-amber-400 font-bold text-xs">Juara 2</span>
                  @elseif($sub->status_submission === 'winner_3')
                    <span class="text-amber-600 dark:text-amber-400 font-bold text-xs">Juara 3</span>
                  @elseif($sub->status_submission === 'rejected')
                    <span class="text-rose-600 dark:text-rose-400 font-bold text-xs">Didiskualifikasi</span>
                  @else
                    <span class="text-emerald-600 dark:text-emerald-400 font-bold text-xs">Terverifikasi</span>
                  @endif
                </td>
                <td class="py-3.5 px-6 text-right">
                  @if($sub->status_submission !== 'rejected' && $contest->status !== 'ditutup')
                    <form action="{{ route('public.contests.organizer.set_winner', $sub->id) }}" method="POST" class="inline-flex items-center gap-1.5">
                      @csrf
                      <select name="rank" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-800 dark:text-white">
                        <option value="none" {{ $sub->status_submission === 'verified' ? 'selected' : '' }}>Peserta</option>
                        <option value="winner_1" {{ $sub->status_submission === 'winner_1' ? 'selected' : '' }}>Juara 1</option>
                        <option value="winner_2" {{ $sub->status_submission === 'winner_2' ? 'selected' : '' }}>Juara 2</option>
                        <option value="winner_3" {{ $sub->status_submission === 'winner_3' ? 'selected' : '' }}>Juara 3</option>
                      </select>
                      <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-400 hover:bg-amber-500 text-gray-950 text-xs font-extrabold cursor-pointer">
                        Simpan
                      </button>
                    </form>
                  @else
                    <span class="text-gray-400 text-xs">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="py-8 text-center text-xs text-gray-400">
                  Belum ada karya foto yang diunggah peserta.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </div>
</section>
@endsection

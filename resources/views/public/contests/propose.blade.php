@extends('layouts.app')

@php
  $isEdit = isset($contest);
  $presetCategories = \App\Http\Controllers\Public\ContestProposalController::CONTEST_CATEGORIES;
  $existingKategori = $isEdit ? ($contest->kategori ?? '') : '';
  $isExistingCustomKategori = $isEdit && $existingKategori !== '' && !in_array($existingKategori, $presetCategories, true);
  $initialKategori = old('kategori', $isExistingCustomKategori ? 'Lainnya' : $existingKategori);
  $initialKategoriCustom = old('kategori_custom', $isExistingCustomKategori ? $existingKategori : '');
  $initialFeeType = old('fee_type', ($isEdit && (float) $contest->biaya_pendaftaran > 0) ? 'berbayar' : 'gratis');
@endphp

@section('title', $isEdit ? 'Revisi Pengajuan Lomba Foto — LensMatch' : 'Ajukan Event Lomba Foto — LensMatch')



@section('content')

<section class="pt-8 pb-16 lg:pt-10 lg:pb-24 bg-gray-50/50 dark:bg-gray-900/50 min-h-screen">

  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">



    <!-- Top Navigation Breadcrumb & Back -->

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

      <div class="space-y-1">

        <!-- Breadcrumb Navigation -->
        <nav class="flex items-center gap-1.5 min-w-0 overflow-hidden text-xs text-gray-500 dark:text-gray-400 mb-1.5">
          <a href="{{ route('public.contests.index') }}" class="hover:text-amber-500 transition whitespace-nowrap shrink-0">Informasi Lomba</a>
          <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
          <span class="text-gray-400 dark:text-gray-500 font-bold truncate min-w-0 max-w-[150px] sm:max-w-xs md:max-w-md">{{ $isEdit ? 'Revisi Pengajuan' : 'Ajukan Event Lomba' }}</span>
        </nav>

        <h1 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">

          {{ $isEdit ? 'Revisi Pengajuan Event Lomba Foto' : 'Formulir Pengajuan Event Lomba Foto' }}

        </h1>
      </div>



      <div class="flex items-center gap-3 shrink-0">

        <a href="{{ route('public.contests.propose.history') }}" class="px-5 py-2.5 bg-amber-400 hover:bg-amber-500 text-gray-900 font-extrabold text-xs rounded-xl shadow-xs transition inline-flex items-center gap-2">

          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>

          <span>Riwayat Pengajuan Saya</span>

        </a>

      </div>

    </div>



    <div x-data="proposeContestApp()" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">



      <!-- Left Column (8 cols): Main Form -->

      <div class="lg:col-span-8 bg-white dark:bg-gray-800 p-5 sm:p-8 lg:p-10 rounded-3xl border border-gray-200 dark:border-gray-700/80 shadow-xs space-y-6">

        

        <form 
          action="{{ $isEdit ? route('public.contests.propose.update', $contest->id) : route('public.contests.propose.store') }}" 
          method="POST" 
          enctype="multipart/form-data" 
          class="space-y-6"
          @submit="submitForm($event)"
          novalidate
        >
          @csrf

          @if($isEdit && $contest->status === 'ditolak' && $contest->catatan_admin)
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-900 dark:text-rose-200 space-y-1">
              <strong class="font-extrabold block text-rose-700 dark:text-rose-300">Catatan Revisi dari Admin:</strong>
              <p class="leading-relaxed">{{ $contest->catatan_admin }}</p>
            </div>
          @endif

          <!-- Section 1: Informasi Dasar Lomba -->
          <div class="space-y-4">
            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">
              1. Informasi Utama Event Lomba
            </h3>

            <div>
              <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                Judul Lomba Foto <span class="text-rose-500">*</span>
              </label>
              <input 
                type="text" 
                name="judul_lomba" 
                x-ref="fieldJudul"
                x-model="form.judul_lomba"
                @input="touched.judul_lomba = true; validateJudul()"
                @blur="touched.judul_lomba = true; validateJudul()"
                placeholder="mis. Bali Cultural & Heritage Photography Contest 2026" 
                class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs text-gray-900 dark:text-white outline-none focus:ring-2 transition"
                :class="touched.judul_lomba && errors.judul_lomba ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
              >
              <p x-show="touched.judul_lomba && errors.judul_lomba" x-text="errors.judul_lomba" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                  Kategori Lomba <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                  <input type="hidden" name="kategori" :value="form.kategori">
                  <button 
                    type="button" 
                    x-ref="fieldKategori"
                    @click="categoryDropdownOpen = !categoryDropdownOpen" 
                    @click.away="categoryDropdownOpen = false" 
                    class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition cursor-pointer flex items-center justify-between"
                    :class="touched.kategori && errors.kategori ? 'border-red-400 focus:ring-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
                  >
                    <span x-text="form.kategori || 'Pilih Kategori...'" :class="form.kategori ? 'text-gray-900 dark:text-white' : 'text-gray-400 font-normal'"></span>
                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="categoryDropdownOpen ? 'rotate-180 text-amber-500' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                  </button>

                  <div 
                    x-show="categoryDropdownOpen" 
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-1"
                    class="absolute left-0 right-0 mt-1.5 max-h-56 overflow-y-auto bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-100 dark:border-gray-700 py-1 z-30 divide-y divide-gray-50 dark:divide-gray-700/50"
                    style="display: none;"
                  >
                    @php
                      $contestCategories = $contestCategories ?? ['Landscape', 'Street Photography', 'Portrait', 'Budaya', 'Wildlife', 'Arsitektur', 'Jurnalistik', 'Komersial', 'Lainnya'];
                    @endphp
                    @foreach($contestCategories as $cName)
                      <button 
                        type="button" 
                        @click="selectKategori('{{ $cName }}')" 
                        class="w-full px-4 py-2 text-xs font-bold text-left transition flex items-center justify-between cursor-pointer hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-600"
                        :class="form.kategori === '{{ $cName }}' ? 'bg-amber-50/70 text-amber-600 font-black' : 'text-gray-700 dark:text-gray-300'"
                      >
                        <span>{{ $cName }}</span>
                        <span x-show="form.kategori === '{{ $cName }}'" class="shrink-0"><svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                      </button>
                    @endforeach
                  </div>
                </div>
                <p x-show="touched.kategori && errors.kategori" x-text="errors.kategori" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>

                <div x-show="form.kategori === 'Lainnya'" x-cloak class="mt-2.5">
                  <input 
                    type="text" 
                    name="kategori_custom" 
                    x-ref="fieldKategoriCustom"
                    x-model="form.kategori_custom"
                    @input="touched.kategori_custom = true; validateKategoriCustom()"
                    @blur="touched.kategori_custom = true; validateKategoriCustom()"
                    placeholder="Masukkan kategori lomba" 
                    class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs text-gray-900 dark:text-white outline-none focus:ring-2 transition"
                    :class="touched.kategori_custom && errors.kategori_custom ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
                  >
                  <p x-show="touched.kategori_custom && errors.kategori_custom" x-text="errors.kategori_custom" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>
              </div>

              <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                  Pengaju (Akun Login)
                </label>
                <input 
                  type="text" 
                  value="{{ auth()->user()->nama ?? '' }}" 
                  readonly
                  tabindex="-1"
                  class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/80 text-xs font-bold text-gray-600 dark:text-gray-300 outline-none cursor-not-allowed"
                >
                <span class="text-[11px] text-gray-400 block mt-1">Tercatat otomatis dari akun yang sedang login.</span>
              </div>
            </div>

            <div>
              <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                  Penyelenggara Lomba <span class="text-rose-500">*</span>
                </label>
                <div class="flex items-center gap-4 text-xs font-bold text-gray-600 dark:text-gray-300">
                  <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                    <input type="radio" name="organizer_mode" value="account" :checked="organizerMode === 'account'" @change="setOrganizerMode('account')" class="sr-only peer">
                    <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400"
                          :class="organizerMode === 'account' ? 'border-amber-500 bg-white dark:bg-gray-800' : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900'">
                      <span class="w-2 h-2 rounded-full bg-amber-500" x-show="organizerMode === 'account'"></span>
                    </span>
                    <span>Akun Saya</span>
                  </label>
                  <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                    <input type="radio" name="organizer_mode" value="community" :checked="organizerMode === 'community'" @change="setOrganizerMode('community')" class="sr-only peer">
                    <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400"
                          :class="organizerMode === 'community' ? 'border-amber-500 bg-white dark:bg-gray-800' : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900'">
                      <span class="w-2 h-2 rounded-full bg-amber-500" x-show="organizerMode === 'community'"></span>
                    </span>
                    <span>Komunitas / Brand</span>
                  </label>
                </div>
              </div>
              <input 
                type="text" 
                name="penyelenggara" 
                x-ref="fieldPenyelenggara"
                x-model="form.penyelenggara"
                :readonly="organizerMode === 'account'"
                @input="touched.penyelenggara = true; validatePenyelenggara()"
                @blur="touched.penyelenggara = true; validatePenyelenggara()"
                placeholder="Masukkan nama komunitas atau brand penyelenggara" 
                class="w-full px-4 py-2.5 rounded-xl border text-xs outline-none focus:ring-2 transition"
                :class="[
                  organizerMode === 'account' ? 'bg-gray-100 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 cursor-not-allowed' : 'bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-white',
                  touched.penyelenggara && errors.penyelenggara ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'
                ]"
              >
              <p x-show="touched.penyelenggara && errors.penyelenggara" x-text="errors.penyelenggara" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
            </div>

            <div>
              <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                Total Hadiah Lomba <span class="text-rose-500">*</span>
              </label>
              <input 
                type="text" 
                name="hadiah" 
                x-ref="fieldHadiah"
                x-model="form.hadiah"
                @input="touched.hadiah = true; validateHadiah()"
                @blur="touched.hadiah = true; validateHadiah()"
                placeholder="mis. Rp 15.000.000, sertifikat digital, dan publikasi media" 
                class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs text-gray-900 dark:text-white outline-none focus:ring-2 transition"
                :class="touched.hadiah && errors.hadiah ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
              >
              <p x-show="touched.hadiah && errors.hadiah" x-text="errors.hadiah" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                  Biaya Pendaftaran Peserta <span class="text-rose-500">*</span>
                </label>
                <div class="flex items-center gap-5 pt-2 text-xs font-bold text-gray-700 dark:text-gray-300">
                  <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                    <input type="radio" name="fee_type" value="gratis" x-model="form.fee_type" @change="setFeeType('gratis')" class="sr-only peer">
                    <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400"
                          :class="form.fee_type === 'gratis' ? 'border-amber-500 bg-white dark:bg-gray-800' : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900'">
                      <span class="w-2 h-2 rounded-full bg-amber-500" x-show="form.fee_type === 'gratis'"></span>
                    </span>
                    <span>Gratis</span>
                  </label>
                  <label class="inline-flex items-center gap-1.5 cursor-pointer select-none">
                    <input type="radio" name="fee_type" value="berbayar" x-model="form.fee_type" @change="setFeeType('berbayar')" class="sr-only peer">
                    <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400"
                          :class="form.fee_type === 'berbayar' ? 'border-amber-500 bg-white dark:bg-gray-800' : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900'">
                      <span class="w-2 h-2 rounded-full bg-amber-500" x-show="form.fee_type === 'berbayar'"></span>
                    </span>
                    <span>Berbayar</span>
                  </label>
                </div>
              </div>

              <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                  Maksimal Karya per Peserta <span class="text-rose-500">*</span>
                </label>
                <input 
                  type="number" 
                  name="max_submissions" 
                  min="1" 
                  max="5"
                  x-ref="fieldMaxSubmissions"
                  x-model="form.max_submissions"
                  @input="touched.max_submissions = true; validateFeeAndBank()"
                  @blur="touched.max_submissions = true; validateFeeAndBank()"
                  class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition"
                  :class="touched.max_submissions && errors.max_submissions ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
                >
                <p x-show="touched.max_submissions && errors.max_submissions" x-text="errors.max_submissions" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
              </div>
            </div>

            <div x-show="form.fee_type === 'berbayar'" x-cloak class="p-4 rounded-2xl bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-800/40 space-y-3">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Nominal Biaya Pendaftaran (Rp) <span class="text-rose-500">*</span>
                  </label>
                  <input type="number" name="biaya_pendaftaran" min="10000" step="1000" x-ref="fieldBiaya" x-model="form.biaya_pendaftaran" @input="touched.biaya_pendaftaran = true; validateFeeAndBank()" @blur="touched.biaya_pendaftaran = true; validateFeeAndBank()" placeholder="mis. 50000" class="w-full px-4 py-2.5 rounded-xl border bg-white dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.biaya_pendaftaran && errors.biaya_pendaftaran ? 'border-red-400 focus:ring-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.biaya_pendaftaran && errors.biaya_pendaftaran" x-text="errors.biaya_pendaftaran" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>
                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Nama Bank Pencairan <span class="text-rose-500">*</span>
                  </label>
                  <input type="text" name="bank_name" x-ref="fieldBankName" x-model="form.bank_name" @input="touched.bank_name = true; validateFeeAndBank()" @blur="touched.bank_name = true; validateFeeAndBank()" placeholder="mis. BCA / Mandiri / BNI" class="w-full px-4 py-2.5 rounded-xl border bg-white dark:bg-gray-900 text-xs text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.bank_name && errors.bank_name ? 'border-red-400 focus:ring-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.bank_name && errors.bank_name" x-text="errors.bank_name" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>
                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Nomor Rekening Pencairan <span class="text-rose-500">*</span>
                  </label>
                  <input type="text" name="bank_account_number" x-ref="fieldBankNumber" x-model="form.bank_account_number" @input="touched.bank_account_number = true; validateFeeAndBank()" @blur="touched.bank_account_number = true; validateFeeAndBank()" placeholder="Masukkan nomor rekening" class="w-full px-4 py-2.5 rounded-xl border bg-white dark:bg-gray-900 text-xs font-mono text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.bank_account_number && errors.bank_account_number ? 'border-red-400 focus:ring-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.bank_account_number && errors.bank_account_number" x-text="errors.bank_account_number" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>
                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Atas Nama Rekening <span class="text-rose-500">*</span>
                  </label>
                  <input type="text" name="bank_account_holder" x-ref="fieldBankHolder" x-model="form.bank_account_holder" @input="touched.bank_account_holder = true; validateFeeAndBank()" @blur="touched.bank_account_holder = true; validateFeeAndBank()" placeholder="Nama sesuai buku tabungan" class="w-full px-4 py-2.5 rounded-xl border bg-white dark:bg-gray-900 text-xs text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.bank_account_holder && errors.bank_account_holder ? 'border-red-400 focus:ring-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.bank_account_holder && errors.bank_account_holder" x-text="errors.bank_account_holder" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>
              </div>
              <p class="text-[11px] text-gray-500 dark:text-gray-400">
                Pembayaran peserta ditampung di platform. Komisi platform 10%, pencairan 90% dikirim ke rekening ini setelah pemenang ditetapkan.
              </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                  Tanggal Mulai Event <span class="text-rose-500">*</span>
                </label>
                <input 
                  type="date" 
                  name="start_date" 
                  x-ref="fieldStartDate"
                  x-model="form.start_date"
                  @input="touched.start_date = true; validateDates()"
                  @blur="touched.start_date = true; validateDates()"
                  class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition"
                  :class="touched.start_date && errors.start_date ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
                >
                <p x-show="touched.start_date && errors.start_date" x-text="errors.start_date" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
              </div>

              <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                  Tanggal Selesai Event <span class="text-rose-500">*</span>
                </label>
                <input 
                  type="date" 
                  name="end_date" 
                  x-ref="fieldEndDate"
                  x-model="form.end_date"
                  @input="touched.end_date = true; validateDates()"
                  @blur="touched.end_date = true; validateDates()"
                  class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition"
                  :class="touched.end_date && errors.end_date ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
                >
                <p x-show="touched.end_date && errors.end_date" x-text="errors.end_date" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
              </div>
            </div>

            <div class="pt-2 space-y-3">
              <span class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-wider block">
                Rincian Timeline Lomba
              </span>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Mulai Pendaftaran <span class="text-rose-500">*</span>
                  </label>
                  <input type="date" name="registration_start" x-ref="fieldRegStart" x-model="form.registration_start" @input="touched.registration_start = true; validateDates()" @blur="touched.registration_start = true; validateDates()" class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.registration_start && errors.registration_start ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.registration_start && errors.registration_start" x-text="errors.registration_start" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>
                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Tutup Pendaftaran <span class="text-rose-500">*</span>
                  </label>
                  <input type="date" name="registration_end" x-ref="fieldRegEnd" x-model="form.registration_end" @input="touched.registration_end = true; validateDates()" @blur="touched.registration_end = true; validateDates()" class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.registration_end && errors.registration_end ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.registration_end && errors.registration_end" x-text="errors.registration_end" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>

                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Mulai Submisi Karya <span class="text-rose-500">*</span>
                  </label>
                  <input type="date" name="submission_start" x-ref="fieldSubStart" x-model="form.submission_start" @input="touched.submission_start = true; validateDates()" @blur="touched.submission_start = true; validateDates()" class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.submission_start && errors.submission_start ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.submission_start && errors.submission_start" x-text="errors.submission_start" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>
                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Batas Akhir Submisi <span class="text-rose-500">*</span>
                  </label>
                  <input type="date" name="submission_end" x-ref="fieldSubEnd" x-model="form.submission_end" @input="touched.submission_end = true; validateDates()" @blur="touched.submission_end = true; validateDates()" class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.submission_end && errors.submission_end ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.submission_end && errors.submission_end" x-text="errors.submission_end" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>

                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Mulai Penjurian <span class="text-rose-500">*</span>
                  </label>
                  <input type="date" name="judging_start" x-ref="fieldJudgeStart" x-model="form.judging_start" @input="touched.judging_start = true; validateDates()" @blur="touched.judging_start = true; validateDates()" class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.judging_start && errors.judging_start ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.judging_start && errors.judging_start" x-text="errors.judging_start" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>
                <div>
                  <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    Selesai Penjurian <span class="text-rose-500">*</span>
                  </label>
                  <input type="date" name="judging_end" x-ref="fieldJudgeEnd" x-model="form.judging_end" @input="touched.judging_end = true; validateDates()" @blur="touched.judging_end = true; validateDates()" class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.judging_end && errors.judging_end ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                  <p x-show="touched.judging_end && errors.judging_end" x-text="errors.judging_end" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
                </div>
              </div>

              <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                  Tanggal Pengumuman Pemenang <span class="text-rose-500">*</span>
                </label>
                <input type="date" name="announcement_date" x-ref="fieldAnnouncement" x-model="form.announcement_date" @input="touched.announcement_date = true; validateDates()" @blur="touched.announcement_date = true; validateDates()" class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white outline-none focus:ring-2 transition" :class="touched.announcement_date && errors.announcement_date ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'">
                <p x-show="touched.announcement_date && errors.announcement_date" x-text="errors.announcement_date" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
              </div>
            </div>
          </div>

          <!-- Section 2: Banner Gambar Lomba (Rule #22 Pure-Text Dropzone & Rule #97 Lightbox) -->
          <div class="space-y-4 pt-2">
            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">
              2. Banner Visual Event Lomba
            </h3>

            <div class="space-y-4">
              <!-- 1. Pratinjau Foto di ATAS (Jika ada banner dipilih) -->
              <template x-if="preview">
                <div class="rounded-xl overflow-hidden bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 max-w-sm mx-auto shadow-2xs">
                  <div @click="bannerLightboxOpen = true"
                       class="relative aspect-[16/9] w-full overflow-hidden bg-gray-100 dark:bg-gray-900 cursor-pointer group">
                    <img :src="preview" alt="Preview Banner Lomba" onerror="this.onerror=null;this.src=window.SVG_IMAGE_FALLBACK;" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    <div class="absolute inset-0 bg-black/45 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                      <span class="text-xs font-bold text-white tracking-wide">Pratinjau</span>
                    </div>
                  </div>
                  <div class="px-3.5 py-2 flex items-center justify-between gap-2 border-t border-gray-100 dark:border-gray-700/80">
                    <span class="text-[11px] font-bold text-gray-700 dark:text-gray-300 truncate" x-text="bannerFileName || 'Banner Lomba'"></span>
                    <button type="button" @click="removeBanner()" class="text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline shrink-0 cursor-pointer">Hapus</button>
                  </div>
                </div>
              </template>

              <!-- 2. Kotak Unggah Berkas di BAWAH -->
              <div tabindex="0"
                   role="button"
                   @click="$refs.bannerFileInput.click()"
                   @keydown.enter.prevent="$refs.bannerFileInput.click()"
                   @keydown.space.prevent="$refs.bannerFileInput.click()"
                   @dragover.prevent="isBannerDragging = true"
                   @dragleave.prevent="isBannerDragging = false"
                   @drop.prevent="handleBannerDrop($event)"
                   class="w-full min-h-[150px] px-6 py-8 rounded-2xl border-2 border-dashed flex flex-col items-center justify-center text-center gap-2 cursor-pointer transition outline-none"
                   :class="isBannerDragging
                       ? 'border-amber-500 bg-amber-50/70 dark:bg-amber-950/25'
                       : (bannerError
                           ? 'border-red-400 bg-red-50/40 dark:bg-red-950/20 focus:ring-2 focus:ring-red-400'
                           : 'border-gray-200 dark:border-gray-700 bg-gray-50/80 dark:bg-gray-900/60 hover:border-amber-400 dark:hover:border-amber-500 hover:bg-amber-50/30 dark:hover:bg-amber-950/20 focus:ring-2 focus:ring-amber-500')">
                <input type="file"
                       name="banner_file"
                       x-ref="bannerFileInput"
                       accept="image/jpeg,image/png,image/webp"
                       @change="handleBanner($event)"
                       class="sr-only">
                <svg class="w-7 h-7 sm:w-8 sm:h-8 transition-colors" :class="isBannerDragging ? 'text-amber-500' : 'text-gray-400 dark:text-gray-500'" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                </svg>
                <p class="text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-200">
                  Seret dan lepas di sini
                </p>
                <p class="text-xs text-gray-400 dark:text-gray-500 font-medium">
                  Disarankan rasio horizontal 16:9 (min. 1200x675 px). Format JPG, PNG, WEBP maksimal 5 MB.
                </p>
              </div>

              <p x-show="bannerError" x-text="bannerError" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
              @error('banner_file')
                <p class="text-[11px] font-bold text-red-500 mt-1">{{ $message }}</p>
              @enderror

              <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">
                  Atau Gunakan Direct URL Gambar Banner (Opsional)
                </label>
                <input 
                  type="url" 
                  name="banner_url" 
                  x-model="form.banner_url"
                  @input="if (!bannerFileName) preview = form.banner_url || null"
                  placeholder="https://..." 
                  class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs text-gray-900 dark:text-white outline-none focus:ring-2 focus:ring-amber-500 transition"
                >
                @error('banner_url')
                  <p class="text-[11px] font-bold text-red-500 mt-1">{{ $message }}</p>
                @enderror
              </div>
            </div>
          </div>

          <!-- Section 3: Deskripsi & Syarat Ketentuan Dinamis -->
          <div class="space-y-4 pt-2">
            <h3 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">
              3. Deskripsi dan Ketentuan Lomba
            </h3>

            <div>
              <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                Deskripsi Tema Lomba <span class="text-rose-500">*</span>
              </label>
              <textarea 
                name="deskrpisi_lomba" 
                rows="6" 
                x-ref="fieldDeskripsi"
                x-model="form.deskrpisi_lomba"
                @input="touched.deskrpisi_lomba = true; validateDeskripsi()"
                @blur="touched.deskrpisi_lomba = true; validateDeskripsi()"
                placeholder="Tuliskan latar belakang, tujuan, tema eksplorasi foto, dan sasaran peserta kompetisi ini..." 
                class="w-full min-h-[150px] px-4 py-3 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs text-gray-900 dark:text-white outline-none focus:ring-2 transition resize-y leading-relaxed"
                :class="touched.deskrpisi_lomba && errors.deskrpisi_lomba ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
              ></textarea>
              <p x-show="touched.deskrpisi_lomba && errors.deskrpisi_lomba" x-text="errors.deskrpisi_lomba" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
            </div>

            <div>
              <div class="flex items-center justify-between gap-2 mb-1.5">
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                  Syarat dan Ketentuan Lomba <span class="text-rose-500">*</span>
                </label>
                <button
                  type="button"
                  x-show="!(form.syarat_ketentuan || '').trim()"
                  @mousedown.prevent
                  @click="useSyaratTemplate()"
                  class="text-[11px] font-bold text-amber-600 dark:text-amber-400 hover:text-amber-700 dark:hover:text-amber-300 transition cursor-pointer"
                >
                  Gunakan Template
                </button>
                <button
                  type="button"
                  x-show="(form.syarat_ketentuan || '').trim().length > 0"
                  x-cloak
                  @mousedown.prevent
                  @click="clearSyarat()"
                  class="text-[11px] font-bold text-gray-500 hover:text-rose-600 dark:text-gray-400 dark:hover:text-rose-400 transition cursor-pointer"
                >
                  Kosongkan
                </button>
              </div>
              <textarea 
                name="syarat_ketentuan" 
                rows="6" 
                x-ref="fieldSyarat"
                x-model="form.syarat_ketentuan"
                @input="touched.syarat_ketentuan = true; validateSyarat()"
                @blur="touched.syarat_ketentuan = true; validateSyarat()"
                placeholder="1. Orisinalitas karya foto dan kepemilikan hak cipta.&#10;2. Ketentuan teknis file (resolusi, format gambar, batas olah digital dasar).&#10;3. Kriteria penilaian dewan juri (storytelling, komposisi, pencahayaan).&#10;4. Mekanisme pengumuman pemenang dan distribusi hadiah.&#10;5. Keputusan juri bersifat mutlak." 
                class="w-full px-4 py-2.5 rounded-xl border bg-gray-50 dark:bg-gray-900 text-xs text-gray-900 dark:text-white outline-none focus:ring-2 transition resize-y leading-relaxed font-mono"
                :class="touched.syarat_ketentuan && errors.syarat_ketentuan ? 'border-red-400 focus:ring-red-400 focus:border-red-400' : 'border-gray-200 dark:border-gray-700 focus:ring-amber-500'"
              ></textarea>
              <span class="text-[11px] text-gray-400 block mt-1">Syarat dan ketentuan ini akan ditampilkan pada halaman detail lomba.</span>
              <p x-show="touched.syarat_ketentuan && errors.syarat_ketentuan" x-text="errors.syarat_ketentuan" x-cloak class="text-[11px] font-bold text-red-500 mt-1"></p>
            </div>
          </div>

          <!-- Action Button Footer (Rule #74 Standard: Batal di samping kiri tombol submit, rata kanan gap-3, Rule #41: No border-t Divider) -->
          <div class="flex items-center justify-end gap-3 pt-4">
            <a href="{{ $isEdit ? route('public.contests.propose.history') : route('public.contests.index') }}" class="px-5 py-2.5 rounded-xl bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-750 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700 font-bold text-xs transition text-center shadow-2xs cursor-pointer">
              Batal
            </a>
            <button type="submit" class="px-6 py-2.5 bg-amber-400 hover:bg-amber-500 text-gray-950 font-extrabold text-xs rounded-xl shadow-xs transition cursor-pointer">
              {{ $isEdit ? 'Perbaharui Data' : 'Simpan Data' }}
            </button>
          </div>
        </form>

        <!-- Lightbox Pratinjau Banner Lomba (Rule #97) -->
        <div x-show="bannerLightboxOpen"
             x-cloak
             @keydown.escape.window="bannerLightboxOpen = false"
             @click.self="bannerLightboxOpen = false"
             class="fixed inset-0 z-[9999] bg-black/90 backdrop-blur-md flex flex-col items-center justify-center p-4 sm:p-8">
          <button type="button"
                  @click="bannerLightboxOpen = false"
                  aria-label="Tutup pratinjau"
                  class="absolute top-4 right-4 sm:top-6 sm:right-6 w-11 h-11 rounded-full bg-white/10 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
          <img :src="preview" alt="Banner Event Lomba" class="max-w-full max-h-[82vh] object-contain rounded-2xl shadow-2xl border border-white/10 select-none">
        </div>

      </div>



      <!-- Right Column (4 cols): Detailed Approval Criteria Sidebar Guide -->

      <div class="lg:col-span-4 space-y-6">



        <!-- Card: Standar Kelayakan Lomba Disetujui Admin -->

        <div class="bg-white dark:bg-gray-800 p-5 sm:p-6 rounded-3xl border border-gray-200 dark:border-gray-700/80 shadow-xs space-y-4">

          <h4 class="text-sm font-black text-gray-900 dark:text-white">Standar Kelayakan Lomba</h4>



          <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">

            Agar pengajuan lomba Anda segera disetujui dan langsung tayang di katalog publik, pastikan memenuhi kriteria berikut:

          </p>



          <div class="space-y-3.5 text-xs text-gray-600 dark:text-gray-300">

            <div class="flex items-start gap-2.5">

              <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 transition-colors"
                    :class="(form.penyelenggara || '').trim().length >= 3 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-gray-100 text-gray-400 dark:bg-gray-700/60 dark:text-gray-500'">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
              </span>

              <div>

                <strong class="font-bold text-gray-900 dark:text-white">Identitas Penyelenggara Jelas:</strong>

                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Mencantumkan nama studio, komunitas, atau brand yang kredibel dan dapat dipertanggungjawabkan.</p>

              </div>

            </div>



            <div class="flex items-start gap-2.5">

              <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 transition-colors"
                    :class="!!preview && !bannerError ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-gray-100 text-gray-400 dark:bg-gray-700/60 dark:text-gray-500'">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
              </span>

              <div>

                <strong class="font-bold text-gray-900 dark:text-white">Kualitas Banner Profesional:</strong>

                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Gambar banner memiliki rasio horizontal jelas, tidak blur, dan bebas dari muatan SARA atau pornografi.</p>

              </div>

            </div>



            <div class="flex items-start gap-2.5">

              <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 transition-colors"
                    :class="(form.hadiah || '').trim().length > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-gray-100 text-gray-400 dark:bg-gray-700/60 dark:text-gray-500'">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
              </span>

              <div>

                <strong class="font-bold text-gray-900 dark:text-white">Transparansi Hadiah:</strong>

                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Menyebutkan prize pool atau bentuk penghargaan nyata bagi pemenang juara kompetisi.</p>

              </div>

            </div>



            <div class="flex items-start gap-2.5">

              <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 mt-0.5 transition-colors"
                    :class="(form.syarat_ketentuan || '').trim().length >= 30 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-gray-100 text-gray-400 dark:bg-gray-700/60 dark:text-gray-500'">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
              </span>

              <div>

                <strong class="font-bold text-gray-900 dark:text-white">Syarat Teknis yang Adil:</strong>

                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Hak cipta tetap milik fotografer peserta, dan aturan penilaian juri tertera secara transparan.</p>

              </div>

            </div>

          </div>

        </div>



        <!-- Card: Alur Verifikasi -->

        <div class="bg-amber-50/70 dark:bg-amber-950/30 p-6 rounded-3xl border border-amber-200/80 dark:border-amber-800/50 space-y-3">

          <h4 class="text-xs font-black uppercase tracking-wider text-amber-800 dark:text-amber-300">

            Alur Proses Verifikasi

          </h4>

          <ol class="list-decimal list-inside space-y-2 text-xs text-amber-950 dark:text-amber-200 font-medium">

            <li>Formulir dikirim dengan status <span class="font-bold">Pending Review</span>.</li>

            <li>Admin melakukan verifikasi kelengkapan dalam 1x24 jam.</li>

            <li>Jika disetujui, event otomatis <span class="font-bold">Buka</span> dan tayang di katalog lomba publik.</li>

          </ol>

        </div>

      </div>

    </div>

  </div>

</section>

<script>
function proposeContestApp() {
  return {
    preview: {!! json_encode(old('banner_url', $isEdit ? ($contest->banner_url ?? '') : '') ?: null) !!},
    bannerFileName: '',
    isBannerDragging: false,
    bannerLightboxOpen: false,
    bannerError: '',
    handleBanner(e) {
      this.applyBannerFiles(e.target.files);
    },
    handleBannerDrop(e) {
      this.isBannerDragging = false;
      if (e.dataTransfer && e.dataTransfer.files) {
        this.applyBannerFiles(e.dataTransfer.files);
      }
    },
    applyBannerFiles(fileList) {
      const incoming = Array.from(fileList || []);
      if (incoming.length === 0) return;
      const res = window.validateUploadFiles(incoming, { maxMB: 5 });
      if (res.hasErrors) {
        this.bannerError = res.errorMessage;
        return;
      }
      const file = res.validFiles[0];
      if (file) {
        if (this.preview && this.preview.startsWith('blob:')) {
          URL.revokeObjectURL(this.preview);
        }
        if (typeof DataTransfer !== 'undefined' && this.$refs.bannerFileInput) {
          const dt = new DataTransfer();
          dt.items.add(file);
          this.$refs.bannerFileInput.files = dt.files;
        }
        this.bannerError = '';
        this.bannerFileName = file.name;
        this.preview = URL.createObjectURL(file);
      }
    },
    removeBanner() {
      if (this.preview && this.preview.startsWith('blob:')) {
        URL.revokeObjectURL(this.preview);
      }
      this.bannerFileName = '';
      this.bannerError = '';
      if (this.$refs.bannerFileInput) this.$refs.bannerFileInput.value = '';
      this.preview = this.form.banner_url || null;
    },
    categoryDropdownOpen: false,
    accountName: {!! json_encode(auth()->user()->nama ?? '') !!},
    organizerMode: {!! json_encode(old('penyelenggara', $isEdit ? $contest->penyelenggara : '') && old('penyelenggara', $isEdit ? $contest->penyelenggara : '') !== (auth()->user()->nama ?? '') ? 'community' : 'account') !!},
    setOrganizerMode(mode) {
      this.organizerMode = mode;
      if (mode === 'account') {
        this.form.penyelenggara = this.accountName;
        this.validatePenyelenggara();
      } else {
        if (this.form.penyelenggara === this.accountName) {
          this.form.penyelenggara = '';
        }
        this.touched.penyelenggara = false;
        this.errors.penyelenggara = '';
        this.$nextTick(() => this.$refs.fieldPenyelenggara?.focus());
      }
    },
    setFeeType(type) {
      this.form.fee_type = type;
      if (type === 'gratis') {
        this.form.biaya_pendaftaran = '';
        this.errors.biaya_pendaftaran = '';
        this.errors.bank_name = '';
        this.errors.bank_account_number = '';
        this.errors.bank_account_holder = '';
      }
      this.validateFeeAndBank();
    },
    form: {
      judul_lomba: {!! json_encode(old('judul_lomba', $isEdit ? $contest->judul_lomba : '')) !!},
      kategori: {!! json_encode($initialKategori) !!},
      kategori_custom: {!! json_encode($initialKategoriCustom) !!},
      penyelenggara: {!! json_encode(old('penyelenggara', $isEdit ? $contest->penyelenggara : (auth()->user()->nama ?? ''))) !!},
      hadiah: {!! json_encode(old('hadiah', $isEdit ? $contest->hadiah : '')) !!},
      fee_type: {!! json_encode($initialFeeType) !!},
      biaya_pendaftaran: {!! json_encode(old('biaya_pendaftaran', ($isEdit && (float) $contest->biaya_pendaftaran > 0) ? (int) $contest->biaya_pendaftaran : '')) !!},
      bank_name: {!! json_encode(old('bank_name', $isEdit ? ($contest->bank_name ?? '') : '')) !!},
      bank_account_number: {!! json_encode(old('bank_account_number', $isEdit ? ($contest->bank_account_number ?? '') : '')) !!},
      bank_account_holder: {!! json_encode(old('bank_account_holder', $isEdit ? ($contest->bank_account_holder ?? '') : '')) !!},
      max_submissions: {!! json_encode((int) old('max_submissions', $isEdit ? ($contest->max_submissions ?? 1) : 1)) !!},
      start_date: {!! json_encode(old('start_date', ($isEdit && $contest->start_date) ? $contest->start_date->format('Y-m-d') : date('Y-m-d'))) !!},
      end_date: {!! json_encode(old('end_date', ($isEdit && $contest->end_date) ? $contest->end_date->format('Y-m-d') : date('Y-m-d', strtotime('+30 days')))) !!},
      registration_start: {!! json_encode(old('registration_start', ($isEdit && $contest->registration_start) ? $contest->registration_start->format('Y-m-d') : date('Y-m-d'))) !!},
      registration_end: {!! json_encode(old('registration_end', ($isEdit && $contest->registration_end) ? $contest->registration_end->format('Y-m-d') : date('Y-m-d', strtotime('+7 days')))) !!},
      submission_start: {!! json_encode(old('submission_start', ($isEdit && $contest->submission_start) ? $contest->submission_start->format('Y-m-d') : date('Y-m-d', strtotime('+8 days')))) !!},
      submission_end: {!! json_encode(old('submission_end', ($isEdit && $contest->submission_end) ? $contest->submission_end->format('Y-m-d') : date('Y-m-d', strtotime('+20 days')))) !!},
      judging_start: {!! json_encode(old('judging_start', ($isEdit && $contest->judging_start) ? $contest->judging_start->format('Y-m-d') : date('Y-m-d', strtotime('+21 days')))) !!},
      judging_end: {!! json_encode(old('judging_end', ($isEdit && $contest->judging_end) ? $contest->judging_end->format('Y-m-d') : date('Y-m-d', strtotime('+27 days')))) !!},
      announcement_date: {!! json_encode(old('announcement_date', ($isEdit && $contest->announcement_date) ? $contest->announcement_date->format('Y-m-d') : date('Y-m-d', strtotime('+28 days')))) !!},
      banner_url: {!! json_encode(old('banner_url', $isEdit ? ($contest->banner_url ?? '') : '')) !!},
      deskrpisi_lomba: {!! json_encode(old('deskrpisi_lomba', $isEdit ? $contest->deskrpisi_lomba : '')) !!},
      syarat_ketentuan: {!! json_encode(old('syarat_ketentuan', $isEdit ? $contest->syarat_ketentuan : '')) !!},
    },
    touched: {
      judul_lomba: {{ $errors->has('judul_lomba') ? 'true' : 'false' }},
      kategori: {{ $errors->has('kategori') ? 'true' : 'false' }},
      kategori_custom: {{ $errors->has('kategori_custom') ? 'true' : 'false' }},
      penyelenggara: {{ $errors->has('penyelenggara') ? 'true' : 'false' }},
      hadiah: {{ $errors->has('hadiah') ? 'true' : 'false' }},
      biaya_pendaftaran: {{ $errors->has('biaya_pendaftaran') ? 'true' : 'false' }},
      bank_name: {{ $errors->has('bank_name') ? 'true' : 'false' }},
      bank_account_number: {{ $errors->has('bank_account_number') ? 'true' : 'false' }},
      bank_account_holder: {{ $errors->has('bank_account_holder') ? 'true' : 'false' }},
      max_submissions: {{ $errors->has('max_submissions') ? 'true' : 'false' }},
      start_date: {{ $errors->has('start_date') ? 'true' : 'false' }},
      end_date: {{ $errors->has('end_date') ? 'true' : 'false' }},
      registration_start: {{ $errors->has('registration_start') ? 'true' : 'false' }},
      registration_end: {{ $errors->has('registration_end') ? 'true' : 'false' }},
      submission_start: {{ $errors->has('submission_start') ? 'true' : 'false' }},
      submission_end: {{ $errors->has('submission_end') ? 'true' : 'false' }},
      judging_start: {{ $errors->has('judging_start') ? 'true' : 'false' }},
      judging_end: {{ $errors->has('judging_end') ? 'true' : 'false' }},
      announcement_date: {{ $errors->has('announcement_date') ? 'true' : 'false' }},
      deskrpisi_lomba: {{ $errors->has('deskrpisi_lomba') ? 'true' : 'false' }},
      syarat_ketentuan: {{ $errors->has('syarat_ketentuan') ? 'true' : 'false' }},
    },
    errors: {
      judul_lomba: {!! json_encode($errors->first('judul_lomba') ?: '') !!},
      kategori: {!! json_encode($errors->first('kategori') ?: '') !!},
      kategori_custom: {!! json_encode($errors->first('kategori_custom') ?: '') !!},
      penyelenggara: {!! json_encode($errors->first('penyelenggara') ?: '') !!},
      hadiah: {!! json_encode($errors->first('hadiah') ?: '') !!},
      biaya_pendaftaran: {!! json_encode($errors->first('biaya_pendaftaran') ?: '') !!},
      bank_name: {!! json_encode($errors->first('bank_name') ?: '') !!},
      bank_account_number: {!! json_encode($errors->first('bank_account_number') ?: '') !!},
      bank_account_holder: {!! json_encode($errors->first('bank_account_holder') ?: '') !!},
      max_submissions: {!! json_encode($errors->first('max_submissions') ?: '') !!},
      start_date: {!! json_encode($errors->first('start_date') ?: '') !!},
      end_date: {!! json_encode($errors->first('end_date') ?: '') !!},
      registration_start: {!! json_encode($errors->first('registration_start') ?: '') !!},
      registration_end: {!! json_encode($errors->first('registration_end') ?: '') !!},
      submission_start: {!! json_encode($errors->first('submission_start') ?: '') !!},
      submission_end: {!! json_encode($errors->first('submission_end') ?: '') !!},
      judging_start: {!! json_encode($errors->first('judging_start') ?: '') !!},
      judging_end: {!! json_encode($errors->first('judging_end') ?: '') !!},
      announcement_date: {!! json_encode($errors->first('announcement_date') ?: '') !!},
      deskrpisi_lomba: {!! json_encode($errors->first('deskrpisi_lomba') ?: '') !!},
      syarat_ketentuan: {!! json_encode($errors->first('syarat_ketentuan') ?: '') !!},
    },
    validateJudul() {
      const val = (this.form.judul_lomba || '').trim();
      if (!val) this.errors.judul_lomba = 'Judul lomba foto wajib diisi.';
      else if (val.length < 5) this.errors.judul_lomba = 'Judul lomba minimal 5 karakter.';
      else this.errors.judul_lomba = '';
    },
    selectKategori(name) {
      this.form.kategori = name;
      this.touched.kategori = true;
      this.validateKategori();
      this.categoryDropdownOpen = false;
      if (name === 'Lainnya') {
        this.$nextTick(() => this.$refs.fieldKategoriCustom?.focus());
      } else {
        this.form.kategori_custom = '';
        this.touched.kategori_custom = false;
        this.errors.kategori_custom = '';
      }
    },
    validateKategori() {
      if (!this.form.kategori) this.errors.kategori = 'Kategori lomba wajib dipilih.';
      else this.errors.kategori = '';
    },
    validateKategoriCustom() {
      if (this.form.kategori !== 'Lainnya') {
        this.errors.kategori_custom = '';
        return;
      }
      const val = (this.form.kategori_custom || '').trim();
      const existing = {!! json_encode(array_map('mb_strtolower', $contestCategories)) !!};
      if (!val) this.errors.kategori_custom = 'Kategori lomba kustom wajib diisi.';
      else if (val.length < 3) this.errors.kategori_custom = 'Kategori lomba kustom minimal 3 karakter.';
      else if (existing.includes(val.toLowerCase())) this.errors.kategori_custom = 'Kategori ini sudah tersedia di pilihan. Silakan pilih langsung dari daftar.';
      else this.errors.kategori_custom = '';
    },
    validatePenyelenggara() {
      const val = (this.form.penyelenggara || '').trim();
      if (!val) this.errors.penyelenggara = 'Penyelenggara lomba wajib diisi.';
      else if (val.length < 3) this.errors.penyelenggara = 'Nama penyelenggara minimal 3 karakter.';
      else this.errors.penyelenggara = '';
    },
    validateHadiah() {
      const val = (this.form.hadiah || '').trim();
      if (!val) this.errors.hadiah = 'Total hadiah lomba wajib diisi.';
      else this.errors.hadiah = '';
    },
    validateDates() {
      const todayStr = '{{ date('Y-m-d') }}';
      const f = this.form;

      if (!f.start_date) {
        this.errors.start_date = 'Tanggal mulai event wajib diisi.';
      } else if (f.start_date < todayStr) {
        this.errors.start_date = 'Tanggal mulai event minimal hari ini.';
      } else {
        this.errors.start_date = '';
      }

      if (!f.end_date) {
        this.errors.end_date = 'Tanggal selesai event wajib diisi.';
      } else if (f.start_date && f.end_date <= f.start_date) {
        this.errors.end_date = 'Tanggal selesai event harus setelah tanggal mulai event.';
      } else {
        this.errors.end_date = '';
      }

      if (!f.registration_start) {
        this.errors.registration_start = 'Tanggal mulai pendaftaran wajib diisi.';
      } else if (f.start_date && f.registration_start < f.start_date) {
        this.errors.registration_start = 'Mulai pendaftaran minimal sama dengan tanggal mulai event.';
      } else {
        this.errors.registration_start = '';
      }

      if (!f.registration_end) {
        this.errors.registration_end = 'Tanggal tutup pendaftaran wajib diisi.';
      } else if (f.registration_start && f.registration_end <= f.registration_start) {
        this.errors.registration_end = 'Tutup pendaftaran harus setelah mulai pendaftaran.';
      } else {
        this.errors.registration_end = '';
      }

      if (!f.submission_start) {
        this.errors.submission_start = 'Tanggal mulai submisi karya wajib diisi.';
      } else if (f.registration_end && f.submission_start <= f.registration_end) {
        this.errors.submission_start = 'Mulai submisi harus setelah pendaftaran ditutup (tidak boleh beririsan).';
      } else {
        this.errors.submission_start = '';
      }

      if (!f.submission_end) {
        this.errors.submission_end = 'Tanggal batas akhir submisi wajib diisi.';
      } else if (f.submission_start && f.submission_end <= f.submission_start) {
        this.errors.submission_end = 'Batas akhir submisi harus setelah mulai submisi.';
      } else {
        this.errors.submission_end = '';
      }

      if (!f.judging_start) {
        this.errors.judging_start = 'Tanggal mulai penjurian wajib diisi.';
      } else if (f.submission_end && f.judging_start <= f.submission_end) {
        this.errors.judging_start = 'Mulai penjurian harus setelah submisi karya ditutup.';
      } else {
        this.errors.judging_start = '';
      }

      if (!f.judging_end) {
        this.errors.judging_end = 'Tanggal selesai penjurian wajib diisi.';
      } else if (f.judging_start && f.judging_end <= f.judging_start) {
        this.errors.judging_end = 'Selesai penjurian harus setelah mulai penjurian.';
      } else {
        this.errors.judging_end = '';
      }

      if (!f.announcement_date) {
        this.errors.announcement_date = 'Tanggal pengumuman pemenang wajib diisi.';
      } else if (f.judging_end && f.announcement_date <= f.judging_end) {
        this.errors.announcement_date = 'Pengumuman pemenang harus setelah penjurian selesai.';
      } else if (f.end_date && f.announcement_date > f.end_date) {
        this.errors.announcement_date = 'Pengumuman pemenang tidak boleh melewati tanggal selesai event.';
      } else {
        this.errors.announcement_date = '';
      }
    },
    validateDeskripsi() {
      const val = (this.form.deskrpisi_lomba || '').trim();
      if (!val) this.errors.deskrpisi_lomba = 'Deskripsi lomba wajib diisi.';
      else if (val.length < 30) this.errors.deskrpisi_lomba = 'Deskripsi lomba minimal 30 karakter.';
      else this.errors.deskrpisi_lomba = '';
    },
    validateSyarat() {
      const val = (this.form.syarat_ketentuan || '').trim();
      if (!val) this.errors.syarat_ketentuan = 'Syarat dan ketentuan lomba wajib diisi.';
      else if (val.length < 30) this.errors.syarat_ketentuan = 'Syarat dan ketentuan minimal 30 karakter.';
      else this.errors.syarat_ketentuan = '';
    },
    validateFeeAndBank() {
      const maxSub = parseInt(this.form.max_submissions || '0', 10);
      if (!maxSub || maxSub < 1 || maxSub > 5) {
        this.errors.max_submissions = 'Maksimal karya antara 1 sampai 5.';
      } else {
        this.errors.max_submissions = '';
      }

      if (this.form.fee_type !== 'berbayar') {
        this.errors.biaya_pendaftaran = '';
        this.errors.bank_name = '';
        this.errors.bank_account_number = '';
        this.errors.bank_account_holder = '';
        return;
      }

      const fee = Number(this.form.biaya_pendaftaran || 0);
      if (!fee || fee < 10000) this.errors.biaya_pendaftaran = 'Biaya pendaftaran minimal Rp 10.000.';
      else this.errors.biaya_pendaftaran = '';

      this.errors.bank_name = !(this.form.bank_name || '').trim() ? 'Nama bank pencairan wajib diisi.' : '';
      this.errors.bank_account_number = !(this.form.bank_account_number || '').trim() ? 'Nomor rekening wajib diisi.' : '';
      this.errors.bank_account_holder = !(this.form.bank_account_holder || '').trim() ? 'Atas nama rekening wajib diisi.' : '';
    },
    useSyaratTemplate() {
      this.form.syarat_ketentuan = "1. Orisinalitas karya foto dan kepemilikan hak cipta.\n2. Ketentuan teknis file (resolusi, format gambar, batas olah digital dasar).\n3. Kriteria penilaian dewan juri (storytelling, komposisi, pencahayaan).\n4. Mekanisme pengumuman pemenang dan distribusi hadiah.\n5. Keputusan juri bersifat mutlak.";
      this.touched.syarat_ketentuan = true;
      this.validateSyarat();
      this.$nextTick(() => this.$refs.fieldSyarat?.focus());
    },
    clearSyarat() {
      this.form.syarat_ketentuan = '';
      this.touched.syarat_ketentuan = false;
      this.errors.syarat_ketentuan = '';
      this.$nextTick(() => this.$refs.fieldSyarat?.focus());
    },
    submitForm(e) {
      this.touched.judul_lomba = true;
      this.touched.kategori = true;
      if (this.form.kategori === 'Lainnya') this.touched.kategori_custom = true;
      this.touched.penyelenggara = true;
      this.touched.hadiah = true;
      this.touched.max_submissions = true;
      if (this.form.fee_type === 'berbayar') {
        this.touched.biaya_pendaftaran = true;
        this.touched.bank_name = true;
        this.touched.bank_account_number = true;
        this.touched.bank_account_holder = true;
      }
      this.touched.start_date = true;
      this.touched.end_date = true;
      this.touched.registration_start = true;
      this.touched.registration_end = true;
      this.touched.submission_start = true;
      this.touched.submission_end = true;
      this.touched.judging_start = true;
      this.touched.judging_end = true;
      this.touched.announcement_date = true;
      this.touched.deskrpisi_lomba = true;
      this.touched.syarat_ketentuan = true;

      this.validateJudul();
      this.validateKategori();
      this.validateKategoriCustom();
      this.validatePenyelenggara();
      this.validateHadiah();
      this.validateFeeAndBank();
      this.validateDates();
      this.validateDeskripsi();
      this.validateSyarat();

      const errorKeys = Object.keys(this.errors).filter(k => !!this.errors[k]);
      if (errorKeys.length > 0) {
        e.preventDefault();
        const refMap = {
          judul_lomba: this.$refs.fieldJudul,
          kategori: this.$refs.fieldKategori,
          kategori_custom: this.$refs.fieldKategoriCustom,
          penyelenggara: this.$refs.fieldPenyelenggara,
          hadiah: this.$refs.fieldHadiah,
          max_submissions: this.$refs.fieldMaxSubmissions,
          biaya_pendaftaran: this.$refs.fieldBiaya,
          bank_name: this.$refs.fieldBankName,
          bank_account_number: this.$refs.fieldBankNumber,
          bank_account_holder: this.$refs.fieldBankHolder,
          start_date: this.$refs.fieldStartDate,
          end_date: this.$refs.fieldEndDate,
          registration_start: this.$refs.fieldRegStart,
          registration_end: this.$refs.fieldRegEnd,
          submission_start: this.$refs.fieldSubStart,
          submission_end: this.$refs.fieldSubEnd,
          judging_start: this.$refs.fieldJudgeStart,
          judging_end: this.$refs.fieldJudgeEnd,
          announcement_date: this.$refs.fieldAnnouncement,
          deskrpisi_lomba: this.$refs.fieldDeskripsi,
          syarat_ketentuan: this.$refs.fieldSyarat
        };
        const target = refMap[errorKeys[0]];
        if (target) {
          target.focus?.();
          target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return false;
      }
    }
  };
}
</script>

@endsection


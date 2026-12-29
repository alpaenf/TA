<template>
    <AppLayout>
        <div class="min-h-screen bg-slate-50 pb-12 pt-4 sm:py-8">
            <div class="max-w-2xl mx-auto px-3 sm:px-6">
                <!-- Top Navigation & Page Title -->
                <div class="flex items-center justify-between gap-3 mb-4">
                    <button
                        type="button"
                        @click="goBack"
                        class="min-h-[44px] inline-flex items-center gap-1.5 px-2 -ml-2 rounded-lg text-sm font-semibold text-slate-700 hover:text-slate-900 hover:bg-slate-200/70 transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        <span>Scanner QR</span>
                    </button>
                    <span class="text-xs font-medium text-slate-600 tabular-nums">
                        {{ formatBulan(form.bulan) }}
                    </span>
                </div>

                <!-- Ringkasan Pelanggan & Meteran Terakhir (1 kartu ringkas, langsung terlihat tanpa scroll jauh di HP) -->
                <section aria-label="Data pelanggan" class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 mb-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-mono font-semibold text-blue-700">{{ pelanggan.id_pelanggan }}</p>
                            <h1 class="text-lg sm:text-xl font-bold text-slate-900 leading-snug break-words">
                                {{ pelanggan.nama_pelanggan }}
                            </h1>
                            <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                                RT {{ pelanggan.rt }} / RW {{ pelanggan.rw }}
                                <span v-if="pelanggan.wilayah"> &middot; {{ pelanggan.wilayah }}</span>
                            </p>
                        </div>
                        <span
                            v-if="pelanggan.kategori"
                            class="shrink-0 px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 capitalize"
                        >
                            {{ pelanggan.kategori }}
                        </span>
                    </div>

                    <!-- Baris Referensi Meteran Sebelumnya -->
                    <div class="mt-3.5 pt-3.5 border-t border-slate-200 grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <div>
                            <p class="text-xs text-slate-600">Meteran Sebelum</p>
                            <p class="text-base sm:text-lg font-bold text-slate-900 tabular-nums mt-0.5">
                                {{ meteranSebelum }} <span class="text-xs font-medium text-slate-600">m³</span>
                            </p>
                        </div>
                        <div v-if="tagihan_terbaru">
                            <p class="text-xs text-slate-600">Periode Terakhir</p>
                            <p class="text-sm font-semibold text-slate-800 mt-1">
                                {{ formatBulan(tagihan_terbaru.bulan) }}
                            </p>
                        </div>
                        <div v-if="tagihan_terbaru" class="col-span-2 sm:col-span-1 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                            <p class="text-xs text-slate-600">Pemakaian Lalu</p>
                            <p class="text-sm font-semibold text-slate-800 tabular-nums mt-0.5">
                                {{ tagihan_terbaru.pemakaian_kubik }} m³
                            </p>
                        </div>
                        <div v-else class="flex items-center">
                            <p class="text-xs text-slate-600">Belum ada riwayat pencatatan</p>
                        </div>
                    </div>
                </section>

                <!-- Form Pencatatan & Scan OCR -->
                <form @submit.prevent="submitForm" class="bg-white border border-slate-200 rounded-xl divide-y divide-slate-200">
                    <!-- Bagian 1: Scan Kamera & Hasil OCR (Aksi utama petugas di lapangan) -->
                    <div class="p-4 sm:p-5 space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-slate-900">1. Foto & Baca Meteran</h2>
                            <span class="text-xs text-slate-600">Opsional jika ketik manual</span>
                        </div>

                        <button
                            type="button"
                            @click="startLiveCamera"
                            :disabled="isOpeningCamera || isScanningOCR"
                            class="min-h-[48px] w-full inline-flex items-center justify-center gap-2.5 px-4 py-3 rounded-lg bg-blue-700 text-white font-semibold text-sm sm:text-base hover:bg-blue-800 active:bg-blue-900 transition disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h2l1.172-1.172A2 2 0 019.586 5h4.828a2 2 0 011.414.586L17 7h2a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16a3 3 0 100-6 3 3 0 000 6z" />
                            </svg>
                            <span>{{ isOpeningCamera ? 'Membuka Kamera...' : (fotoMeteranPreview ? 'Foto Ulang Meteran' : 'Buka Kamera & Scan Angka') }}</span>
                        </button>

                        <!-- Fallback input kamera bawaan HP (hanya dipakai jika live camera tidak didukung/ditolak) -->
                        <input
                            ref="inputFotoKamera"
                            type="file"
                            accept="image/*"
                            capture="environment"
                            @change="handleNativeCameraCapture"
                            class="hidden"
                        />

                        <p v-if="!fotoMeteranPreview && !cameraError" class="text-xs text-slate-600 leading-relaxed">
                            Paskan deretan angka odometer ke dalam kotak panduan. Foto diperkecil otomatis agar cepat diunggah dan langsung dibaca OCR.
                        </p>

                        <!-- Error Kamera Inline -->
                        <div
                            v-if="cameraError"
                            role="alert"
                            class="p-3 bg-amber-50 border border-amber-300 border-l-4 border-l-amber-600 rounded-lg text-xs sm:text-sm text-amber-900 space-y-2.5"
                        >
                            <p class="font-medium leading-snug">{{ cameraError }}</p>
                            <button
                                type="button"
                                @click="openNativeCameraFallback"
                                class="min-h-[44px] w-full sm:w-auto px-4 py-2 bg-amber-800 text-white text-xs font-semibold rounded-lg hover:bg-amber-900 transition"
                            >
                                Gunakan Kamera Bawaan HP
                            </button>
                        </div>

                        <!-- Preview Foto & Status Pembacaan OCR -->
                        <div v-if="fotoMeteranPreview" class="rounded-lg border border-slate-200 bg-slate-50 p-3 sm:p-4 space-y-3">
                            <!-- Mode Scanning: Panggung 3D Optical Scan + Roda Odometer Mekanik -->
                            <div v-if="isScanningOCR" aria-live="polite" class="space-y-3">
                                <div class="ocr-stage-perspective">
                                    <div class="ocr-stage-card relative rounded-xl overflow-hidden bg-slate-900 border border-slate-700 shadow-lg">
                                        <div class="relative aspect-[16/7] w-full bg-slate-950 overflow-hidden">
                                            <img
                                                :src="fotoMeteranPreview"
                                                alt="Memindai angka meteran air"
                                                width="640"
                                                height="280"
                                                class="w-full h-full object-cover opacity-90"
                                            />
                                            <!-- Bingkai sudut optik -->
                                            <div class="absolute inset-2.5 pointer-events-none">
                                                <div class="absolute top-0 left-0 w-4 h-4 border-t-2 border-l-2 border-blue-400 rounded-tl-sm"></div>
                                                <div class="absolute top-0 right-0 w-4 h-4 border-t-2 border-r-2 border-blue-400 rounded-tr-sm"></div>
                                                <div class="absolute bottom-0 left-0 w-4 h-4 border-b-2 border-l-2 border-blue-400 rounded-bl-sm"></div>
                                                <div class="absolute bottom-0 right-0 w-4 h-4 border-b-2 border-r-2 border-blue-400 rounded-br-sm"></div>
                                            </div>
                                            <!-- Sinar sapuan optik horizontal -->
                                            <div class="ocr-scan-beam" aria-hidden="true"></div>
                                            <!-- Label tahap pemindaian -->
                                            <div class="absolute bottom-2 left-2.5 right-2.5 flex items-center justify-between gap-2">
                                                <span class="px-2 py-0.5 rounded bg-slate-950/85 text-[11px] font-semibold text-white truncate">
                                                    {{ ocrStatusText || 'Memindai kotak digit odometer...' }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded bg-blue-700 text-[11px] font-bold text-white tabular-nums shrink-0">
                                                    {{ ocrProgress }}%
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Roda Odometer 3D berputar seperti meteran air mekanik asli -->
                                        <div class="px-3 py-2.5 bg-slate-900 border-t border-slate-800 flex items-center justify-between gap-3">
                                            <span class="text-[11px] font-semibold text-slate-300 tracking-wide">
                                                ODOMETER OCR
                                            </span>
                                            <div class="flex items-center gap-1" aria-hidden="true">
                                                <div
                                                    v-for="(wheel, idx) in odometerWheels"
                                                    :key="idx"
                                                    class="ocr-drum-window"
                                                    :class="wheel.isRed ? 'ocr-drum-red' : 'ocr-drum-black'"
                                                >
                                                    <div
                                                        class="ocr-drum-strip"
                                                        :style="{
                                                            animationDuration: wheel.duration,
                                                            animationDelay: wheel.delay,
                                                        }"
                                                    >
                                                        <span v-for="d in 10" :key="d" class="ocr-drum-digit">{{ d - 1 }}</span>
                                                        <span class="ocr-drum-digit">0</span>
                                                    </div>
                                                </div>
                                                <span class="text-[11px] font-semibold text-slate-300 ml-1">m³</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bar progres halus -->
                                <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                                    <div class="bg-blue-700 h-1.5 rounded-full transition-all duration-300" :style="{ width: ocrProgress + '%' }"></div>
                                </div>
                            </div>

                            <!-- Mode Selesai / Siap: Preview Ringkas + Aksi -->
                            <div v-else class="flex items-start gap-3">
                                <img
                                    :src="fotoMeteranPreview"
                                    alt="Foto angka meteran air"
                                    width="96"
                                    height="64"
                                    class="w-24 h-16 object-cover rounded-md border border-slate-300 bg-slate-200 shrink-0"
                                />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-slate-900">Foto meteran siap</p>
                                    <p v-if="fotoSizeKB" class="text-xs text-slate-600 tabular-nums mt-0.5">
                                        Ukuran file: {{ fotoSizeKB }} KB
                                    </p>
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1.5">
                                        <button
                                            type="button"
                                            @click="runOCRScan"
                                            :disabled="isScanningOCR"
                                            class="min-h-[44px] sm:min-h-[36px] inline-flex items-center gap-1.5 text-xs font-semibold text-blue-700 hover:text-blue-900 disabled:opacity-50"
                                        >
                                            <span>Baca Ulang OCR</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="clearFotoMeteran"
                                            :disabled="isScanningOCR"
                                            class="min-h-[44px] sm:min-h-[36px] inline-flex items-center text-xs font-semibold text-red-700 hover:text-red-900 disabled:opacity-50"
                                        >
                                            Hapus Foto
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Error / Peringatan OCR -->
                            <div
                                v-if="ocrError"
                                role="alert"
                                class="p-2.5 bg-amber-50 border border-amber-300 border-l-4 border-l-amber-600 rounded-md text-xs text-amber-900 font-medium leading-relaxed"
                            >
                                {{ ocrError }}
                            </div>

                            <!-- Hasil OCR Sukses (ringkas, tampilkan digit hitam vs merah + opsi koreksi cepat di HP) -->
                            <div
                                v-if="!isScanningOCR && ocrConfidence !== null && ocrConfidence > 0"
                                class="p-3 bg-white border border-blue-200 border-l-4 border-l-blue-700 rounded-md space-y-2.5"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p class="text-[11px] font-semibold text-slate-600">Angka Terbaca ({{ ocrEngineLabel }})</p>
                                        <p class="text-lg font-bold font-mono text-slate-900 tabular-nums leading-tight mt-0.5">
                                            {{ ocrNumericValue }} <span class="text-xs font-sans font-medium text-slate-600">m³</span>
                                        </p>
                                    </div>
                                    <span class="text-xs font-semibold text-blue-800 bg-blue-50 border border-blue-200 px-2.5 py-1 rounded-md tabular-nums">
                                        Akurasi {{ ocrConfidence }}%
                                    </span>
                                </div>

                                <!-- Rincian digit hitam & merah (atasi beda standar meteran) -->
                                <div
                                    v-if="ocrBlackDigits && ocrRedDigits"
                                    class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs"
                                >
                                    <span class="font-mono text-slate-700">
                                        Hitam: <strong class="text-slate-900">{{ ocrBlackDigits }}</strong>
                                        &middot;
                                        Merah: <strong class="text-red-700">{{ ocrRedDigits }}</strong>
                                    </span>
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="applyOcrDigitMode('all')"
                                            class="min-h-[36px] px-2.5 py-1 rounded border text-xs font-semibold transition"
                                            :class="ocrDigitMode === 'all' ? 'bg-blue-700 border-blue-700 text-white' : 'bg-slate-50 border-slate-300 text-slate-700 hover:bg-slate-100'"
                                        >
                                            Semua ({{ parseInt(ocrBlackDigits + ocrRedDigits, 10) }})
                                        </button>
                                        <button
                                            type="button"
                                            @click="applyOcrDigitMode('black')"
                                            class="min-h-[36px] px-2.5 py-1 rounded border text-xs font-semibold transition"
                                            :class="ocrDigitMode === 'black' ? 'bg-blue-700 border-blue-700 text-white' : 'bg-slate-50 border-slate-300 text-slate-700 hover:bg-slate-100'"
                                        >
                                            Hitam saja ({{ parseInt(ocrBlackDigits, 10) }})
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 2: Verifikasi Angka Meteran & Validasi Kewajaran -->
                    <div class="p-4 sm:p-5 space-y-4">
                        <h2 class="text-base font-bold text-slate-900">2. Angka Meteran & Validasi</h2>

                        <div>
                            <label for="input-meteran-sesudah" class="block text-sm font-semibold text-slate-800 mb-1.5">
                                Angka Meteran Sekarang <span class="text-red-700">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="input-meteran-sesudah"
                                    v-model.number="form.meteran_sesudah"
                                    type="number"
                                    inputmode="decimal"
                                    step="0.01"
                                    min="0"
                                    required
                                    placeholder="0"
                                    class="w-full min-h-[52px] px-4 pr-14 py-3 border rounded-lg text-2xl font-bold tabular-nums text-slate-900 bg-white focus:ring-2 focus:ring-blue-600 focus:border-blue-700 transition"
                                    :class="isMeteranInvalid ? 'border-red-500 bg-red-50/40' : 'border-slate-300'"
                                />
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-sm font-semibold text-slate-600 pointer-events-none">
                                    m³
                                </span>
                            </div>

                            <p v-if="isMeteranInvalid" role="alert" class="text-xs font-semibold text-red-700 mt-1.5">
                                Angka meteran sekarang tidak boleh lebih kecil dari meteran sebelum ({{ meteranSebelum }} m³).
                            </p>
                            <p v-else class="text-xs text-slate-600 mt-1.5">
                                Pastikan angka sesuai dengan odometer fisik. Anda tetap dapat mengoreksi angka hasil OCR.
                            </p>

                            <!-- Status Validasi Anomali (Isolation Forest / Z-Score) -->
                            <div
                                v-if="isAnalyzingAnomaly"
                                aria-live="polite"
                                class="mt-3 p-3 bg-slate-50 border border-slate-200 rounded-lg flex items-center gap-2 text-xs font-medium text-slate-700"
                            >
                                <svg class="w-4 h-4 animate-spin text-blue-700 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                                </svg>
                                <span>Memeriksa kewajaran pemakaian terhadap riwayat pelanggan...</span>
                            </div>

                            <div
                                v-else-if="anomalyAnalysis && !isMeteranInvalid"
                                :role="anomalyAnalysis.status === 'TERINDIKASI_ANOMALI' ? 'alert' : 'status'"
                                class="mt-3 p-3.5 rounded-lg border border-l-4"
                                :class="anomalyAnalysis.status === 'TERINDIKASI_ANOMALI'
                                    ? 'bg-amber-50 border-amber-200 border-l-amber-600 text-amber-950'
                                    : 'bg-emerald-50 border-emerald-200 border-l-emerald-700 text-emerald-950'"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold flex items-center gap-1.5">
                                        <svg
                                            v-if="anomalyAnalysis.status === 'TERINDIKASI_ANOMALI'"
                                            class="w-4 h-4 text-amber-700 shrink-0"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                        <svg
                                            v-else
                                            class="w-4 h-4 text-emerald-700 shrink-0"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span>{{ anomalyAnalysis.status === 'TERINDIKASI_ANOMALI' ? 'Perlu Verifikasi (Terindikasi Anomali)' : 'Pemakaian Wajar (Normal)' }}</span>
                                    </span>
                                    <span class="text-[11px] font-semibold tabular-nums px-2 py-0.5 rounded bg-white/80 border border-current/20">
                                        Skor {{ anomalyAnalysis.anomaly_score }}
                                    </span>
                                </div>
                                <p class="text-xs mt-1.5 leading-relaxed">
                                    {{ anomalyAnalysis.catatan }}
                                </p>
                            </div>
                        </div>

                        <!-- Rincian Tagihan (Struk ringkas, anti-tabrakan di HP 360px) -->
                        <div
                            v-if="hasValidReading"
                            class="rounded-lg bg-slate-50 border border-slate-200 p-3.5 sm:p-4"
                        >
                            <div class="flex items-baseline justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-200">
                                <span class="text-xs font-semibold text-slate-600">Estimasi Tagihan</span>
                                <span class="text-xs font-semibold text-slate-700 tabular-nums">
                                    Pemakaian {{ pemakaianKubik.toFixed(2) }} m³
                                </span>
                            </div>

                            <dl class="space-y-2 text-xs sm:text-sm">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
                                    <dt class="text-slate-600">
                                        Air ({{ pemakaianDitagih.toFixed(2) }} m³ &times; Rp {{ formatRupiah(tarif_aktif.tarif_per_kubik) }})
                                    </dt>
                                    <dd class="font-semibold text-slate-900 tabular-nums">
                                        Rp {{ formatRupiah(biayaPemakaian) }}
                                    </dd>
                                </div>
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
                                    <dt class="text-slate-600">Biaya Abunemen</dt>
                                    <dd class="font-semibold text-slate-900 tabular-nums">
                                        Rp {{ formatRupiah(form.ada_abunemen ? tarif_aktif.biaya_abunemen : 0) }}
                                    </dd>
                                </div>
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 pt-2.5 mt-1 border-t border-slate-200">
                                    <dt class="text-sm font-bold text-slate-900">Total Tagihan</dt>
                                    <dd class="text-xl font-bold text-emerald-800 tabular-nums">
                                        Rp {{ formatRupiah(estimasiTagihan) }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <!-- Bagian 3: Periode, Abunemen & Catatan -->
                    <div class="p-4 sm:p-5 space-y-4">
                        <h2 class="text-base font-bold text-slate-900">3. Detail Pencatatan</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="input-bulan" class="block text-sm font-semibold text-slate-800 mb-1.5">
                                    Bulan Tagihan <span class="text-red-700">*</span>
                                </label>
                                <input
                                    id="input-bulan"
                                    v-model="form.bulan"
                                    type="month"
                                    :max="getCurrentMonth()"
                                    required
                                    class="w-full min-h-[44px] px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm text-slate-900 bg-white focus:ring-2 focus:ring-blue-600 focus:border-blue-700 transition"
                                />
                            </div>

                            <div class="flex flex-col justify-end">
                                <label
                                    for="toggle-abunemen"
                                    class="min-h-[44px] flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-lg border border-slate-300 bg-slate-50 cursor-pointer"
                                >
                                    <span class="text-sm font-semibold text-slate-800">Kenakan Abunemen</span>
                                    <span class="inline-flex items-center gap-2 shrink-0">
                                        <span class="text-xs font-semibold tabular-nums" :class="form.ada_abunemen ? 'text-blue-700' : 'text-slate-600'">
                                            {{ form.ada_abunemen ? `Rp ${formatRupiah(tarif_aktif.biaya_abunemen)}` : 'Tidak' }}
                                        </span>
                                        <input
                                            id="toggle-abunemen"
                                            v-model="form.ada_abunemen"
                                            type="checkbox"
                                            class="h-5 w-5 rounded border-slate-400 text-blue-700 focus:ring-blue-600"
                                        />
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label for="input-keterangan" class="block text-sm font-semibold text-slate-800 mb-1.5">
                                Catatan Lapangan <span class="font-normal text-slate-600">(Opsional)</span>
                            </label>
                            <textarea
                                id="input-keterangan"
                                v-model="form.keterangan"
                                rows="2"
                                placeholder="Contoh: meteran berembun, rumah kosong, atau pipa bocor"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg text-sm text-slate-900 bg-white focus:ring-2 focus:ring-blue-600 focus:border-blue-700 transition resize-none"
                            ></textarea>
                        </div>

                        <!-- Action Buttons -->
                        <div class="pt-2 flex flex-col-reverse sm:flex-row gap-3">
                            <button
                                type="button"
                                @click="goBack"
                                class="min-h-[48px] sm:flex-1 px-5 py-3 bg-white border border-slate-300 text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-100 active:bg-slate-200 transition"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="loading || !isFormValid"
                                class="min-h-[48px] sm:flex-[2] px-5 py-3 bg-blue-700 text-white rounded-lg font-semibold text-sm hover:bg-blue-800 active:bg-blue-900 transition disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-2"
                            >
                                <svg v-if="loading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                                </svg>
                                <span>{{ loading ? 'Menyimpan...' : 'Simpan Pencatatan Meteran' }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Sukses Simpan -->
        <div
            v-if="showSuccessModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="success-modal-title"
            class="fixed inset-0 bg-slate-900/60 flex items-end sm:items-center justify-center z-50 p-0 sm:p-4"
        >
            <div class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-xl border border-slate-200 shadow-xl p-5 sm:p-6 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
                <div class="flex items-start gap-3 mb-4">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="success-modal-title" class="text-lg font-bold text-slate-900">Pencatatan Tersimpan</h3>
                        <p class="text-sm text-slate-600 mt-0.5">
                            {{ pelanggan.nama_pelanggan }} &middot; {{ formatBulan(savedTagihan?.bulan || form.bulan) }}
                        </p>
                    </div>
                </div>

                <dl v-if="savedTagihan" class="rounded-lg bg-slate-50 border border-slate-200 p-4 mb-5 space-y-2.5 text-sm">
                    <div class="flex items-baseline justify-between gap-3">
                        <dt class="text-slate-600">Meteran</dt>
                        <dd class="font-semibold text-slate-900 tabular-nums">
                            {{ savedTagihan.meteran_sebelum }} &rarr; {{ savedTagihan.meteran_sesudah }} m³
                        </dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <dt class="text-slate-600">Pemakaian Air</dt>
                        <dd class="font-semibold text-slate-900 tabular-nums">{{ savedTagihan.pemakaian_kubik }} m³</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-3 pt-2.5 border-t border-slate-200">
                        <dt class="font-bold text-slate-900">Total Tagihan</dt>
                        <dd class="text-lg font-bold text-emerald-800 tabular-nums">
                            Rp {{ formatRupiah(savedTagihan.total_tagihan) }}
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-col sm:flex-row gap-2.5">
                    <button
                        type="button"
                        @click="scanAnother"
                        class="min-h-[48px] flex-1 px-4 py-3 bg-blue-700 text-white rounded-lg font-semibold text-sm hover:bg-blue-800 transition"
                    >
                        Scan Pelanggan Lain
                    </button>
                    <button
                        type="button"
                        @click="goToDashboard"
                        class="min-h-[48px] flex-1 px-4 py-3 bg-white border border-slate-300 text-slate-700 rounded-lg font-semibold text-sm hover:bg-slate-100 transition"
                    >
                        Ke Dashboard
                    </button>
                </div>
            </div>
        </div>

        <!-- Live Camera Modal (Full-screen di HP agar viewfinder luas & nyaman satu tangan) -->
        <div
            v-if="showCameraModal"
            role="dialog"
            aria-modal="true"
            aria-label="Kamera scan meteran air"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black sm:bg-black/85 sm:p-4"
        >
            <div class="relative w-full h-[100dvh] sm:h-auto sm:max-w-lg bg-slate-950 sm:rounded-xl overflow-hidden flex flex-col">
                <div class="w-full px-4 py-3 bg-slate-900 border-b border-slate-800 flex items-center justify-between text-white shrink-0">
                    <div>
                        <p class="font-semibold text-sm">Scan Angka Meteran</p>
                        <p class="text-xs text-slate-300">Paskan kotak angka di dalam bingkai</p>
                    </div>
                    <button
                        type="button"
                        @click="closeLiveCamera"
                        aria-label="Tutup kamera"
                        class="min-w-[44px] min-h-[44px] -mr-2 flex items-center justify-center text-slate-200 hover:text-white hover:bg-slate-800 rounded-lg"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="relative flex-1 sm:flex-none w-full bg-black sm:aspect-[4/3] flex items-center justify-center overflow-hidden">
                    <video
                        ref="videoWebcam"
                        autoplay
                        playsinline
                        muted
                        class="w-full h-full object-cover transition-transform duration-150"
                        :style="{ transform: `scale(${digitalZoomFactor})` }"
                    ></video>

                    <div v-if="isOpeningCamera" class="absolute inset-0 flex flex-col items-center justify-center bg-black/75 text-white text-sm gap-2">
                        <svg class="w-6 h-6 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                        </svg>
                        <span>Menyalakan kamera...</span>
                    </div>

                    <!-- Indikator kualitas frame real-time (gelap / silau / buram / siap) -->
                    <div
                        v-if="!isOpeningCamera && isCameraReady && frameQuality.label"
                        class="absolute top-3 inset-x-0 flex justify-center z-10 px-3 pointer-events-none"
                    >
                        <span
                            class="px-3 py-1 rounded-md text-xs font-semibold border shadow-sm"
                            :class="frameQuality.status === 'ok'
                                ? 'bg-emerald-950/85 border-emerald-400/60 text-emerald-100'
                                : 'bg-amber-950/90 border-amber-400/70 text-amber-100'"
                        >
                            {{ frameQuality.label }}
                        </span>
                    </div>

                    <!-- Kotak panduan ROI angka odometer (crop tepat sesuai kotak 82% x 42% ini) -->
                    <div
                        v-if="!isOpeningCamera"
                        class="absolute inset-0 pointer-events-none flex items-center justify-center"
                    >
                        <div
                            class="w-[82%] h-[42%] relative border-2 rounded-lg shadow-[0_0_0_9999px_rgba(0,0,0,0.52)] transition-colors"
                            :class="frameQuality.status === 'ok' ? 'border-emerald-300' : 'border-white/95'"
                        >
                            <div class="absolute -top-0.5 -left-0.5 w-5 h-5 border-t-4 border-l-4 border-blue-400 rounded-tl-md"></div>
                            <div class="absolute -top-0.5 -right-0.5 w-5 h-5 border-t-4 border-r-4 border-blue-400 rounded-tr-md"></div>
                            <div class="absolute -bottom-0.5 -left-0.5 w-5 h-5 border-b-4 border-l-4 border-blue-400 rounded-bl-md"></div>
                            <div class="absolute -bottom-0.5 -right-0.5 w-5 h-5 border-b-4 border-r-4 border-blue-400 rounded-br-md"></div>
                            <!-- Garis bantu horizontal agar deretan angka sejajar tidak miring -->
                            <div class="absolute inset-x-3 top-1/2 -translate-y-1/2 border-t border-dashed border-white/40"></div>
                            <span class="absolute -bottom-8 left-1/2 -translate-x-1/2 whitespace-nowrap bg-black/80 text-white text-xs font-medium px-2.5 py-1 rounded">
                                Sejajarkan deretan angka di dalam kotak
                            </span>
                        </div>
                    </div>

                    <!-- Kontrol Zoom & Senter (Torch) cepat untuk meteran jauh atau gelap -->
                    <div v-if="!isOpeningCamera && isCameraReady" class="absolute bottom-3 inset-x-0 flex items-center justify-center gap-2 z-10 px-3">
                        <div class="inline-flex items-center gap-1 bg-black/75 border border-white/20 rounded-lg p-1">
                            <button
                                v-for="level in zoomLevels"
                                :key="level"
                                type="button"
                                @click="setCameraZoom(level)"
                                :aria-pressed="cameraZoom === level ? 'true' : 'false'"
                                class="min-w-[44px] min-h-[36px] px-2.5 rounded-md text-xs font-bold tabular-nums transition"
                                :class="cameraZoom === level ? 'bg-blue-600 text-white' : 'text-slate-200 hover:bg-white/15'"
                            >
                                {{ level }}x
                            </button>
                        </div>

                        <button
                            v-if="torchSupported"
                            type="button"
                            @click="toggleCameraTorch"
                            :aria-pressed="torchEnabled ? 'true' : 'false'"
                            class="min-h-[44px] px-3 rounded-lg border text-xs font-semibold inline-flex items-center gap-1.5 transition"
                            :class="torchEnabled
                                ? 'bg-amber-400 border-amber-300 text-slate-950'
                                : 'bg-black/75 border-white/20 text-white hover:bg-white/15'"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            <span>{{ torchEnabled ? 'Senter Nyala' : 'Senter' }}</span>
                        </button>
                    </div>
                </div>

                <div class="w-full px-4 pt-3.5 pb-[max(1rem,env(safe-area-inset-bottom))] bg-slate-900 border-t border-slate-800 flex items-center justify-between gap-3 shrink-0">
                    <button
                        type="button"
                        @click="closeLiveCamera"
                        class="min-h-[48px] px-4 py-2.5 bg-slate-800 text-slate-100 rounded-lg text-sm font-semibold hover:bg-slate-700"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="captureFromLiveCamera"
                        :disabled="isOpeningCamera || !isCameraReady"
                        class="min-h-[48px] flex-1 sm:flex-none px-6 py-2.5 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-500 active:bg-blue-700 inline-flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <span class="w-3 h-3 bg-white rounded-full inline-block" aria-hidden="true"></span>
                        <span>Jepret & Baca Angka</span>
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, nextTick, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { createWorker } from 'tesseract.js';
import AppLayout from '@/Layouts/AppLayout.vue';
import { notify } from '@/composables/useFeedback';

const props = defineProps({
    pelanggan: Object,
    tagihan_terbaru: Object,
    tarif_aktif: Object,
});

const form = ref({
    pelanggan_id: props.pelanggan.id,
    bulan: getCurrentMonth(),
    meteran_sesudah: null,
    ada_abunemen: true,
    keterangan: '',
});

const loading = ref(false);
const showSuccessModal = ref(false);
const savedTagihan = ref(null);
const meteranSebelumValue = ref(props.tagihan_terbaru ? props.tagihan_terbaru.meteran_sesudah : 0);
const fotoMeteranFile = ref(null);
const fotoMeteranPreview = ref(null);
const fotoSizeKB = ref(0);
const fotoIsCropped = ref(false);
const inputFotoKamera = ref(null);

// OCR Engine State
const isScanningOCR = ref(false);
const ocrProgress = ref(0);
const ocrConfidence = ref(null);
const ocrTextExtracted = ref('');
const ocrBlackDigits = ref('');
const ocrRedDigits = ref('');
const ocrDigitMode = ref('all');
const ocrStatusText = ref('');
const ocrError = ref('');
let ocrProgressTimer = null;

// Konfigurasi 5 roda odometer mekanik (3 hitam + 2 merah) untuk animasi loading presisi
const odometerWheels = [
    { isRed: false, duration: '1.15s', delay: '0s' },
    { isRed: false, duration: '0.95s', delay: '-0.25s' },
    { isRed: false, duration: '0.82s', delay: '-0.5s' },
    { isRed: true, duration: '0.70s', delay: '-0.15s' },
    { isRed: true, duration: '0.60s', delay: '-0.4s' },
];

function startOcrProgressTicker() {
    stopOcrProgressTicker();
    const started = Date.now();
    ocrProgressTimer = setInterval(() => {
        const elapsed = Date.now() - started;
        // Naik halus 18% -> 89% agar loading terasa hidup & responsif
        if (ocrProgress.value < 89) {
            const step = ocrProgress.value < 55 ? 5 : (ocrProgress.value < 78 ? 3 : 1);
            ocrProgress.value = Math.min(89, ocrProgress.value + step);
        }
        if (elapsed < 450) {
            ocrStatusText.value = 'Menyesuaikan ketajaman & kontras foto...';
        } else if (elapsed < 1500) {
            ocrStatusText.value = 'Memindai kotak digit odometer...';
        } else {
            ocrStatusText.value = 'Memverifikasi akurasi angka...';
        }
    }, 180);
}

function stopOcrProgressTicker() {
    if (ocrProgressTimer) {
        clearInterval(ocrProgressTimer);
        ocrProgressTimer = null;
    }
}

function applyOcrDigitMode(mode) {
    ocrDigitMode.value = mode;
    if (mode === 'black' && ocrBlackDigits.value) {
        const val = parseInt(ocrBlackDigits.value, 10);
        if (!Number.isNaN(val)) {
            form.value.meteran_sesudah = val;
            clearTimeout(anomalyDebounceTimer);
            checkAnomalyRealtime();
        }
    } else if (ocrBlackDigits.value || ocrRedDigits.value) {
        const val = parseInt(ocrBlackDigits.value + ocrRedDigits.value, 10);
        if (!Number.isNaN(val)) {
            form.value.meteran_sesudah = val;
            clearTimeout(anomalyDebounceTimer);
            checkAnomalyRealtime();
        }
    }
}

// AI Anomaly Detection State
const anomalyAnalysis = ref(null);
const isAnalyzingAnomaly = ref(false);

const MAX_SAFE_UPLOAD_BYTES = 180 * 1024;
const MAX_DIMENSION = 960;
const MIN_DIMENSION = 520;
const OCR_MAX_WIDTH = 800;
const OCR_JPEG_QUALITY = 0.85;
let cachedOcrBase64 = null;

const meteranSebelum = computed(() => {
    return meteranSebelumValue.value;
});

const pemakaianKubik = computed(() => {
    const meteran = parseFloat(form.value.meteran_sesudah);
    if (!meteran || isNaN(meteran) || form.value.meteran_sesudah === '' || form.value.meteran_sesudah === null) {
        return 0;
    }
    const pemakaian = meteran - meteranSebelum.value;
    return Math.max(0, pemakaian);
});

const pemakaianDitagih = computed(() => {
    const pemakaian = pemakaianKubik.value;
    const minimal = props.tarif_aktif.minimal_pemakaian || 10;
    return Math.max(pemakaian, minimal);
});

const biayaPemakaian = computed(() => {
    return pemakaianDitagih.value * props.tarif_aktif.tarif_per_kubik;
});

const estimasiTagihan = computed(() => {
    if (!form.value.meteran_sesudah || form.value.meteran_sesudah === '') return 0;
    return biayaPemakaian.value + (form.value.ada_abunemen ? props.tarif_aktif.biaya_abunemen : 0);
});

const isMeteranInvalid = computed(() => {
    const val = form.value.meteran_sesudah;
    return val !== null && val !== '' && !isNaN(parseFloat(val)) && parseFloat(val) < meteranSebelum.value;
});

const hasValidReading = computed(() => {
    const val = form.value.meteran_sesudah;
    return val !== null && val !== '' && !isNaN(parseFloat(val)) && parseFloat(val) >= meteranSebelum.value;
});

const ocrNumericValue = computed(() => {
    const match = String(ocrTextExtracted.value || '').match(/^\s*([0-9]+(?:\.[0-9]+)?)/);
    return match ? match[1] : ocrTextExtracted.value;
});

const ocrEngineLabel = computed(() => {
    const raw = String(ocrTextExtracted.value || '').toLowerCase();
    if (raw.includes('tesseract')) return 'OCR Browser';
    if (raw.includes('python') || raw.includes('easyocr')) return 'AI Engine';
    return 'Vision AI';
});

const isFormValid = computed(() => {
    const meteran = parseFloat(form.value.meteran_sesudah);
    return Boolean(form.value.bulan) &&
           form.value.meteran_sesudah !== '' &&
           form.value.meteran_sesudah !== null &&
           !isNaN(meteran) &&
           meteran >= meteranSebelum.value;
});

function getCurrentMonth() {
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    return `${year}-${month}`;
}

/**
 * Crop dan persiapkan citra ROI area digit odometer meteran air
 * Menggunakan Otsu binarization untuk memisahkan digit gelap dari latar putih
 */
async function cropMeterOdometer(imageSrc, skipCrop = false) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.crossOrigin = 'Anonymous';
        img.onload = () => {
            try {
                // Jika gambar sudah di-crop dari kotak panduan live camera, pakai seluruh frame
                const cropW = skipCrop ? img.width : Math.max(50, Math.floor(img.width * 0.72));
                const cropH = skipCrop ? img.height : Math.max(30, Math.floor(img.height * 0.38));
                const cropX = skipCrop ? 0 : Math.floor(img.width * 0.14);
                const cropY = skipCrop ? 0 : Math.floor(img.height * 0.13);

                // Step 2: Upscale ke 1800px lebar untuk resolusi tinggi
                const TARGET_W = 1800;
                const scale = TARGET_W / cropW;
                const outW = Math.max(100, Math.round(cropW * scale));
                const outH = Math.max(50, Math.round(cropH * scale));

                const canvas = document.createElement('canvas');
                canvas.width = outW;
                canvas.height = outH;
                const ctx = canvas.getContext('2d');
                ctx.imageSmoothingEnabled = false; // Nearest-neighbor untuk digit
                ctx.drawImage(img, cropX, cropY, cropW, cropH, 0, 0, outW, outH);

                // Step 3: Ambil pixel dan konversi ke grayscale
                const imageData = ctx.getImageData(0, 0, outW, outH);
                const data = imageData.data;
                const grayArr = new Uint8Array(outW * outH);

                for (let i = 0; i < outW * outH; i++) {
                    const r = data[i * 4];
                    const g = data[i * 4 + 1];
                    const b = data[i * 4 + 2];
                    grayArr[i] = Math.round(r * 0.299 + g * 0.587 + b * 0.114);
                }

                // Step 4: Hitung threshold Otsu
                const hist = new Array(256).fill(0);
                for (let i = 0; i < grayArr.length; i++) hist[grayArr[i]]++;
                const total = grayArr.length;
                let sum = 0;
                for (let i = 0; i < 256; i++) sum += i * hist[i];

                let sumB = 0, wB = 0, wF = 0;
                let maxVar = 0, threshold = 128;
                for (let t = 0; t < 256; t++) {
                    wB += hist[t];
                    if (wB === 0) continue;
                    wF = total - wB;
                    if (wF === 0) break;
                    sumB += t * hist[t];
                    const mB = sumB / wB;
                    const mF = (sum - sumB) / wF;
                    const varBetween = wB * wF * (mB - mF) ** 2;
                    if (varBetween > maxVar) { maxVar = varBetween; threshold = t; }
                }

                // Step 5: Binarisasi (hitam-putih bersih): digit putih pada latar hitam
                // Counter odometer umumnya: digit PUTIH/KREM pada latar HITAM
                // Deteksi apakah latar lebih terang atau lebih gelap
                let brightCount = 0;
                for (let i = 0; i < grayArr.length; i++) if (grayArr[i] > threshold) brightCount++;
                const bgIsBright = (brightCount / total) > 0.5;

                for (let i = 0; i < outW * outH; i++) {
                    // Jika latar terang → digit gelap → biarkan gelap tetap gelap
                    // Jika latar gelap → digit terang → invert supaya digit jadi hitam
                    let px = grayArr[i];
                    if (!bgIsBright) {
                        // Invert: digit terang → jadi gelap agar Tesseract baca dengan benar
                        px = 255 - px;
                    }
                    const bin = px > threshold ? 255 : 0;
                    data[i * 4] = bin;
                    data[i * 4 + 1] = bin;
                    data[i * 4 + 2] = bin;
                    data[i * 4 + 3] = 255;
                }

                ctx.putImageData(imageData, 0, 0);
                resolve(canvas.toDataURL('image/png'));
            } catch (err) {
                resolve(imageSrc);
            }
        };
        img.onerror = reject;
        img.src = imageSrc;
    });
}

/**
 * Kumpulkan semua kandidat deret digit (4–6 karakter) dari teks OCR
 */
function collectOdometerCandidates(text, confBase = 70) {
    const candidates = [];
    if (!text) return candidates;
    const matches = text.match(/\d{1,6}/g);
    if (matches) {
        matches.forEach(m => {
            const val = parseInt(m, 10);
            if (!isNaN(val) && val >= 0 && val <= 999999) {
                candidates.push({ raw: m, val, len: m.length, conf: confBase });
            }
        });
    }
    return candidates;
}

async function getBase64Image() {
    if (fotoMeteranFile.value) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsDataURL(fotoMeteranFile.value);
        });
    }
    if (fotoMeteranPreview.value) {
        try {
            const res = await fetch(fotoMeteranPreview.value);
            const blob = await res.blob();
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = reject;
                reader.readAsDataURL(blob);
            });
        } catch (e) {
            console.error('Failed to convert preview to base64', e);
        }
    }
    return null;
}

async function getOcrBase64Image() {
    if (cachedOcrBase64) {
        return cachedOcrBase64;
    }

    const rawDataUrl = await getBase64Image();
    if (!rawDataUrl) return null;

    // Perkecil payload khusus pengiriman OCR (maks 480px lebar, JPEG 0.74 -> ~12-22 KB)
    // agar upload cepat di jaringan 3G/4G HP dan hemat token Vision AI.
    return new Promise((resolve) => {
        const img = new Image();
        img.onload = () => {
            try {
                let w = img.width;
                let h = img.height;
                if (w > OCR_MAX_WIDTH) {
                    const scale = OCR_MAX_WIDTH / w;
                    w = Math.round(w * scale);
                    h = Math.max(80, Math.round(h * scale));
                }
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, w, h);
                cachedOcrBase64 = canvas.toDataURL('image/jpeg', OCR_JPEG_QUALITY);
                resolve(cachedOcrBase64);
            } catch (e) {
                resolve(rawDataUrl);
            }
        };
        img.onerror = () => resolve(rawDataUrl);
        img.src = rawDataUrl;
    });
}
async function runTesseractFallback(imageSrc) {
    let worker = null;
    try {
        ocrStatusText.value = 'Server sibuk, mencoba OCR lokal di browser...';
        ocrProgress.value = 65;
        const processedDataUrl = await cropMeterOdometer(imageSrc, fotoIsCropped.value);
        worker = await createWorker('eng');
        await worker.setParameters({
            tessedit_char_whitelist: '0123456789',
        });
        const { data } = await worker.recognize(processedDataUrl);
        ocrProgress.value = 92;

        const candidates = collectOdometerCandidates(data?.text || '', Math.round(data?.confidence || 60));
        if (candidates.length === 0) {
            return null;
        }
        candidates.sort((a, b) => b.len - a.len || b.conf - a.conf);
        const best = candidates[0];
        return {
            value: best.val,
            confidence: Math.min(95, Math.max(40, Math.round(data?.confidence || 60))),
            engine: 'tesseract-browser',
        };
    } catch (e) {
        console.warn('[OCR] Tesseract fallback failed:', e);
        return null;
    } finally {
        if (worker) {
            try {
                await worker.terminate();
            } catch (e) {}
        }
    }
}

/**
 * OCR Utama: Kirim foto terkompresi ke backend Laravel (Gemini -> Groq -> Python AI)
 * lalu fallback ke Tesseract.js di browser jika backend tidak tersedia.
 */
async function runOCRScan() {
    if (!fotoMeteranPreview.value && !fotoMeteranFile.value) {
        ocrError.value = 'Silakan ambil foto meteran terlebih dahulu menggunakan kamera.';
        return;
    }

    isScanningOCR.value = true;
    ocrProgress.value = 18;
    ocrConfidence.value = null;
    ocrTextExtracted.value = '';
    ocrError.value = '';
    ocrStatusText.value = 'Menyesuaikan ketajaman & kontras foto...';
    startOcrProgressTicker();

    let base64Data = null;
    try {
        base64Data = await getOcrBase64Image();

        if (!base64Data) {
            throw new Error('Gagal mengonversi gambar ke format Base64');
        }

        if (ocrProgress.value < 38) {
            ocrProgress.value = 38;
        }
        ocrStatusText.value = 'Memindai kotak digit odometer...';

        let csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const ocrPayload = JSON.stringify({
            image: base64Data,
            meteran_sebelum: meteranSebelum.value,
        });

        let response = await fetch('/api/ocr/read-meter', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
            body: ocrPayload,
        });

        // Handle CSRF 419 Auto Refresh & Retry once
        if (response.status === 419) {
            console.warn('[OCR] CSRF Token expired, refreshing token...');
            try {
                const csrfRes = await fetch('/api/csrf-token', { credentials: 'same-origin' });
                if (csrfRes.ok) {
                    const csrfJson = await csrfRes.json();
                    if (csrfJson?.token) {
                        csrfToken = csrfJson.token;
                    }
                }
            } catch (e) {}

            response = await fetch('/api/ocr/read-meter', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                credentials: 'same-origin',
                body: ocrPayload,
            });
        }

        ocrProgress.value = 85;
        let json = null;
        try {
            json = await response.json();
        } catch (e) {
            json = null;
        }

        if (response.ok && json?.success && json.value !== undefined && json.value !== null) {
            ocrProgress.value = 100;
            ocrConfidence.value = json.confidence || 95;
            ocrTextExtracted.value = `${json.value} (${json.engine || 'AI'})`;
            ocrBlackDigits.value = json.black_digits || '';
            ocrRedDigits.value = json.red_digits || '';
            ocrDigitMode.value = 'all';
            form.value.meteran_sesudah = json.value;
            if (json.needs_review) {
                ocrError.value = json.review_reason || 'Angka terbaca berbeda jauh dari bulan lalu. Mohon periksa kembali atau foto lebih dekat.';
            }
            // Langsung jalankan pengecekan anomali tanpa tunggu debounce ketik 650ms
            clearTimeout(anomalyDebounceTimer);
            checkAnomalyRealtime();
            return;
        }

        // PENTING: Jika Vision AI di server secara sadar menolak karena foto terlalu jauh/buram (HTTP 422),
        // JANGAN jalankan fallback Tesseract.js karena hanya akan menghasilkan angka acak/ngaco.
        if (response.status === 422 || json?.reason === 'unreadable') {
            ocrTextExtracted.value = '';
            ocrConfidence.value = 0;
            ocrError.value = json?.message || 'Angka meteran terlalu jauh atau buram. Dekatkan kamera / pakai Zoom (2x) lalu foto ulang.';
            return;
        }

        // Hanya pakai fallback Tesseract.js jika server sedang tidak tersedia (5xx / 429)
        const localResult = await runTesseractFallback(base64Data);
        if (localResult && localResult.value !== null) {
            ocrProgress.value = 100;
            ocrConfidence.value = localResult.confidence;
            ocrTextExtracted.value = `${localResult.value} (${localResult.engine})`;
            form.value.meteran_sesudah = localResult.value;
            return;
        }

        ocrTextExtracted.value = '';
        ocrConfidence.value = 0;
        ocrError.value = json?.message || 'Angka belum terbaca otomatis. Foto ulang lebih dekat atau ketik angka secara manual.';
    } catch (err) {
        console.error('[OCR Error]:', err);
        if (base64Data) {
            const localResult = await runTesseractFallback(base64Data);
            if (localResult && localResult.value !== null) {
                ocrProgress.value = 100;
                ocrConfidence.value = localResult.confidence;
                ocrTextExtracted.value = `${localResult.value} (${localResult.engine})`;
                form.value.meteran_sesudah = localResult.value;
                return;
            }
        }
        ocrTextExtracted.value = '';
        ocrError.value = 'Gagal membaca foto meteran. Periksa koneksi atau ketik angka secara manual.';
    } finally {
        stopOcrProgressTicker();
        isScanningOCR.value = false;
        ocrStatusText.value = '';
    }
}

/**
 * Validasi Real-time Anomali AI berdasarkan histori pemakaian
 */
let anomalyDebounceTimer = null;
let lastCheckedReadingKey = null;

async function checkAnomalyRealtime() {
    const val = parseFloat(form.value.meteran_sesudah);
    if (isNaN(val) || form.value.meteran_sesudah === '' || form.value.meteran_sesudah === null) {
        anomalyAnalysis.value = null;
        lastCheckedReadingKey = null;
        return;
    }

    const readingKey = `${props.pelanggan.id}:${meteranSebelum.value}:${val}`;
    if (readingKey === lastCheckedReadingKey) {
        return;
    }
    lastCheckedReadingKey = readingKey;

    isAnalyzingAnomaly.value = true;
    try {
        const response = await axios.post('/api/qr-scanner/check-anomaly', {
            pelanggan_id: props.pelanggan.id,
            meteran_sebelum: meteranSebelum.value,
            meteran_sesudah: val,
        });

        if (response.data && response.data.success) {
            anomalyAnalysis.value = response.data.data;
        }
    } catch (err) {
        console.error('Error checking anomaly:', err);
        lastCheckedReadingKey = null;
    } finally {
        isAnalyzingAnomaly.value = false;
    }
}

watch(() => form.value.meteran_sesudah, () => {
    clearTimeout(anomalyDebounceTimer);
    anomalyDebounceTimer = setTimeout(checkAnomalyRealtime, 650);
});

async function submitForm() {
    if (!isFormValid.value || loading.value) return;
    
    loading.value = true;
    
    try {
        const formData = new FormData();
        formData.append('pelanggan_id', String(form.value.pelanggan_id));
        formData.append('bulan', form.value.bulan);
        formData.append('meteran_sesudah', String(form.value.meteran_sesudah));
        formData.append('ada_abunemen', form.value.ada_abunemen ? '1' : '0');
        formData.append('keterangan', form.value.keterangan || '');
        if (ocrConfidence.value !== null) {
            formData.append('ocr_confidence', String(ocrConfidence.value));
        }
        if (fotoMeteranFile.value) {
            formData.append('foto_meteran', fotoMeteranFile.value);
        }

        const response = await fetch('/api/qr-scanner/store-meteran', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            credentials: 'same-origin', // FIX: Include cookies untuk session/CSRF
            body: formData,
        });
        
        const data = await response.json();
        
        if (data.success) {
            savedTagihan.value = data.tagihan;
            showSuccessModal.value = true;
        } else {
            notify(data.message || 'Terjadi kesalahan saat menyimpan data.', 'error');
        }
    } catch (error) {
        console.error('Error submitting form:', error);
        notify('Terjadi kesalahan saat menyimpan data.', 'error');
    } finally {
        loading.value = false;
    }
}

async function setCapturedFile(rawFile, autoScan = true, alreadyCropped = false, precomputedOcrBase64 = null) {
    if (!rawFile) return;

    // Jika sudah hasil crop live camera berukuran kecil, lewati kompresi ulang agar 0ms overhead
    const file = (alreadyCropped && rawFile.size <= MAX_SAFE_UPLOAD_BYTES)
        ? rawFile
        : await compressImageIfNeeded(rawFile);

    if (file.size > 5 * 1024 * 1024) {
        cameraError.value = 'Ukuran foto masih terlalu besar. Dekatkan kamera ke kotak angka lalu jepret ulang.';
        return;
    }

    fotoMeteranFile.value = file;
    fotoSizeKB.value = Math.max(1, Math.round(file.size / 1024));
    fotoIsCropped.value = alreadyCropped;
    cachedOcrBase64 = precomputedOcrBase64;
    ocrError.value = '';
    ocrConfidence.value = null;
    ocrTextExtracted.value = '';

    if (fotoMeteranPreview.value) {
        URL.revokeObjectURL(fotoMeteranPreview.value);
        fotoMeteranPreview.value = null;
    }

    fotoMeteranPreview.value = URL.createObjectURL(file);

    if (autoScan) {
        await runOCRScan();
    }
}

async function handleNativeCameraCapture(event) {
    const rawFile = event.target.files?.[0] || null;
    event.target.value = '';
    if (!rawFile) return;
    cameraError.value = '';
    await setCapturedFile(rawFile, true, false);
}

async function compressImageIfNeeded(file) {
    if (!file.type.startsWith('image/')) return file;

    const objectUrl = URL.createObjectURL(file);

    try {
        const image = await new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = reject;
            img.src = objectUrl;
        });

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');

        let targetWidth = image.width;
        let targetHeight = image.height;

        const maxSide = Math.max(targetWidth, targetHeight);
        if (maxSide > MAX_DIMENSION) {
            const scale = MAX_DIMENSION / maxSide;
            targetWidth = Math.round(targetWidth * scale);
            targetHeight = Math.round(targetHeight * scale);
        }

        canvas.width = targetWidth;
        canvas.height = targetHeight;
        ctx.drawImage(image, 0, 0, targetWidth, targetHeight);

        let quality = 0.72;
        let blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

        // Tahap 1: turunkan quality dulu
        while (blob && blob.size > MAX_SAFE_UPLOAD_BYTES && quality > 0.25) {
            quality -= 0.1;
            blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
        }

        // Tahap 2: jika masih besar, perkecil dimensi bertahap lalu encode ulang
        while (blob && blob.size > MAX_SAFE_UPLOAD_BYTES && Math.max(targetWidth, targetHeight) > MIN_DIMENSION) {
            targetWidth = Math.round(targetWidth * 0.85);
            targetHeight = Math.round(targetHeight * 0.85);

            canvas.width = targetWidth;
            canvas.height = targetHeight;
            ctx.drawImage(image, 0, 0, targetWidth, targetHeight);

            // reset sedikit quality agar detail tetap kebaca setelah resize
            quality = Math.min(0.6, quality + 0.1);
            blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

            while (blob && blob.size > MAX_SAFE_UPLOAD_BYTES && quality > 0.2) {
                quality -= 0.08;
                blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
            }
        }

        if (!blob) {
            return file;
        }

        const optimizedName = file.name.replace(/\.[^.]+$/, '') + '.jpg';
        return new File([blob], optimizedName, {
            type: 'image/jpeg',
            lastModified: Date.now(),
        });
    } catch (error) {
        console.error('Image compression failed, using original file:', error);
        return file;
    } finally {
        URL.revokeObjectURL(objectUrl);
    }
}

function clearFotoMeteran() {
    if (fotoMeteranPreview.value) {
        URL.revokeObjectURL(fotoMeteranPreview.value);
    }
    fotoMeteranFile.value = null;
    fotoMeteranPreview.value = null;
    fotoSizeKB.value = 0;
    fotoIsCropped.value = false;
    cachedOcrBase64 = null;
    ocrConfidence.value = null;
    ocrTextExtracted.value = '';
    ocrBlackDigits.value = '';
    ocrRedDigits.value = '';
    ocrDigitMode.value = 'all';
    ocrError.value = '';
}

const showCameraModal = ref(false);
const isOpeningCamera = ref(false);
const isCameraReady = ref(false);
const cameraError = ref('');
const videoWebcam = ref(null);
const zoomLevels = [1, 1.5, 2, 3];
const cameraZoom = ref(1);
const hardwareZoomActive = ref(false);
const torchSupported = ref(false);
const torchEnabled = ref(false);
const frameQuality = ref({ status: 'ok', label: '' });
const digitalZoomFactor = computed(() => (hardwareZoomActive.value ? 1 : cameraZoom.value));
let mediaStream = null;
let qualityCheckInterval = null;

async function toggleCameraTorch() {
    const track = mediaStream?.getVideoTracks?.()[0];
    if (!track) return;
    const nextState = !torchEnabled.value;
    try {
        await track.applyConstraints({ advanced: [{ torch: nextState }] });
        torchEnabled.value = nextState;
    } catch (e) {
        torchSupported.value = false;
        torchEnabled.value = false;
    }
}

/**
 * Analisis kualitas frame ROI secara real-time (gelap, silau, buram) pada canvas kecil 160x90 (< 1.5 ms).
 */
function startFrameQualityMonitor() {
    stopFrameQualityMonitor();
    const qCanvas = document.createElement('canvas');
    qCanvas.width = 160;
    qCanvas.height = 90;
    const qCtx = qCanvas.getContext('2d', { willReadFrequently: true });

    qualityCheckInterval = setInterval(() => {
        const video = videoWebcam.value;
        if (!video || !isCameraReady.value || video.readyState < 2 || !video.videoWidth) {
            return;
        }

        try {
            const srcW = video.videoWidth;
            const srcH = video.videoHeight;
            const z = Math.max(1, digitalZoomFactor.value);
            const roiW = Math.max(40, Math.round((srcW * 0.72) / z));
            const roiH = Math.max(24, Math.round((srcH * 0.36) / z));
            const roiX = Math.round((srcW - roiW) / 2);
            const roiY = Math.round((srcH - roiH) / 2);

            qCtx.drawImage(video, roiX, roiY, roiW, roiH, 0, 0, 160, 90);
            const data = qCtx.getImageData(0, 0, 160, 90).data;

            const n = 160 * 90;
            const luma = new Float32Array(n);
            let sumLuma = 0;
            let glarePixels = 0;

            for (let i = 0; i < n; i++) {
                const r = data[i * 4];
                const g = data[i * 4 + 1];
                const b = data[i * 4 + 2];
                const y = 0.299 * r + 0.587 * g + 0.114 * b;
                luma[i] = y;
                sumLuma += y;
                if (r >= 248 && g >= 248 && b >= 248) {
                    glarePixels++;
                }
            }

            const meanLuma = sumLuma / n;
            const glareRatio = glarePixels / n;

            // Laplacian variance (ketajaman tepi digit)
            let lapSum = 0;
            let lapSqSum = 0;
            let lapCount = 0;
            for (let row = 1; row < 89; row++) {
                const rowOff = row * 160;
                for (let col = 1; col < 159; col++) {
                    const idx = rowOff + col;
                    const lap =
                        4 * luma[idx] -
                        luma[idx - 1] -
                        luma[idx + 1] -
                        luma[idx - 160] -
                        luma[idx + 160];
                    lapSum += lap;
                    lapSqSum += lap * lap;
                    lapCount++;
                }
            }
            const lapMean = lapSum / lapCount;
            const sharpness = lapSqSum / lapCount - lapMean * lapMean;

            if (meanLuma < 52) {
                frameQuality.value = {
                    status: 'warn',
                    label: torchSupported.value
                        ? 'Terlalu gelap: nyalakan tombol Senter'
                        : 'Cahaya terlalu gelap: beri penerangan tambahan',
                };
            } else if (glareRatio > 0.22) {
                frameQuality.value = {
                    status: 'warn',
                    label: 'Silau di kaca: miringkan sedikit sudut HP',
                };
            } else if (sharpness < 38) {
                frameQuality.value = {
                    status: 'warn',
                    label: 'Kurang fokus / buram: tahan HP atau mundur sedikit',
                };
            } else {
                frameQuality.value = {
                    status: 'ok',
                    label: 'Pencahayaan & fokus bagus: siap jepret',
                };
            }
        } catch (e) {
            // Abaikan error sementara saat frame belum siap
        }
    }, 450);
}

function stopFrameQualityMonitor() {
    if (qualityCheckInterval) {
        clearInterval(qualityCheckInterval);
        qualityCheckInterval = null;
    }
    frameQuality.value = { status: 'ok', label: '' };
}

/**
 * Perbaiki kontras secara halus hanya jika foto redup atau berkabut ringan (percentile stretch).
 */
function enhanceLowContrastCanvasIfNeeded(ctx, width, height) {
    try {
        const imgData = ctx.getImageData(0, 0, width, height);
        const d = imgData.data;
        const hist = new Uint32Array(256);
        const total = width * height;
        let sum = 0;

        for (let i = 0; i < d.length; i += 4) {
            const y = Math.round(0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]);
            hist[y]++;
            sum += y;
        }

        const mean = sum / total;
        // Cari persentil 2% dan 98%
        let acc = 0;
        let pLow = 0;
        let pHigh = 255;
        const lowCut = total * 0.02;
        const highCut = total * 0.98;
        for (let v = 0; v < 256; v++) {
            acc += hist[v];
            if (acc <= lowCut) pLow = v;
            if (acc <= highCut) pHigh = v;
        }

        const span = pHigh - pLow;
        // Hanya terapkan jika gambar benar-benar gelap (mean < 90) atau kontras sempit (span < 135)
        if ((mean >= 90 && span >= 135) || span < 15) {
            return;
        }

        const scale = 240 / span;
        for (let i = 0; i < d.length; i += 4) {
            d[i] = Math.max(0, Math.min(255, Math.round((d[i] - pLow) * scale + 8)));
            d[i + 1] = Math.max(0, Math.min(255, Math.round((d[i + 1] - pLow) * scale + 8)));
            d[i + 2] = Math.max(0, Math.min(255, Math.round((d[i + 2] - pLow) * scale + 8)));
        }
        ctx.putImageData(imgData, 0, 0);
    } catch (e) {
        // Biarkan gambar asli bila gagal
    }
}

async function setCameraZoom(level) {
    cameraZoom.value = level;
    hardwareZoomActive.value = false;

    const track = mediaStream?.getVideoTracks?.()[0];
    if (!track || typeof track.getCapabilities !== 'function') {
        return;
    }

    try {
        const caps = track.getCapabilities();
        if (caps?.zoom) {
            const clamped = Math.max(caps.zoom.min ?? 1, Math.min(caps.zoom.max ?? level, level));
            await track.applyConstraints({ advanced: [{ zoom: clamped }] });
            if (Math.abs(clamped - level) < 0.15) {
                hardwareZoomActive.value = true;
            }
        }
    } catch (e) {
        // Browser/kamera tidak mendukung hardware zoom -> otomatis pakai digital crop zoom
        hardwareZoomActive.value = false;
    }
}

function openNativeCameraFallback() {
    if (inputFotoKamera.value) {
        inputFotoKamera.value.click();
    }
}

function handleCameraKeydown(event) {
    if (event.key === 'Escape') {
        if (showCameraModal.value) {
            closeLiveCamera();
        } else if (showSuccessModal.value) {
            showSuccessModal.value = false;
        }
    }
}

async function startLiveCamera() {
    cameraError.value = '';

    if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
        cameraError.value = 'Live kamera membutuhkan koneksi HTTPS di HP. Gunakan kamera bawaan HP di samping.';
        return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        cameraError.value = 'Browser ini tidak mendukung akses live kamera. Gunakan kamera bawaan HP di samping.';
        return;
    }

    closeLiveCamera();
    showCameraModal.value = true;
    isOpeningCamera.value = true;
    isCameraReady.value = false;

    try {
        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                },
                audio: false,
            });
        } catch (e1) {
            console.warn('[Webcam] Environment camera failed, trying default camera...', e1);
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: true,
                audio: false,
            });
        }

        await nextTick();
        const video = videoWebcam.value;
        if (!video || !mediaStream) {
            throw new Error('Elemen video kamera belum siap.');
        }

        video.srcObject = mediaStream;
        await new Promise((resolve) => {
            if (video.readyState >= 2) {
                resolve();
                return;
            }
            const onReady = () => {
                video.removeEventListener('loadedmetadata', onReady);
                resolve();
            };
            video.addEventListener('loadedmetadata', onReady);
            setTimeout(resolve, 1500);
        });

        await video.play().catch((pe) => console.warn('Video play warning:', pe));
        isCameraReady.value = true;

        // Deteksi dukungan lampu senter (torch) perangkat
        const track = mediaStream.getVideoTracks?.()[0];
        if (track && typeof track.getCapabilities === 'function') {
            try {
                const caps = track.getCapabilities();
                torchSupported.value = Boolean(caps?.torch);
            } catch (e) {
                torchSupported.value = false;
            }
        }

        startFrameQualityMonitor();
    } catch (err) {
        console.error('[Webcam Error]:', err);
        closeLiveCamera();
        cameraError.value = 'Tidak bisa membuka live kamera. Pastikan izin kamera diizinkan, atau pakai kamera bawaan HP.';
    } finally {
        isOpeningCamera.value = false;
    }
}

function captureFromLiveCamera() {
    const video = videoWebcam.value;
    if (!video || !isCameraReady.value || !video.videoWidth || !video.videoHeight) {
        cameraError.value = 'Kamera belum siap. Tunggu sebentar lalu coba jepret ulang.';
        return;
    }

    const srcW = video.videoWidth;
    const srcH = video.videoHeight;

    // Hitung area video yang benar-benar tampil akibat object-cover di container
    const rect = video.getBoundingClientRect();
    const viewRatio = rect.width && rect.height ? rect.width / rect.height : 16 / 9;
    const srcRatio = srcW / srcH;

    let visibleW = srcW;
    let visibleH = srcH;
    let offsetX = 0;
    let offsetY = 0;

    if (srcRatio > viewRatio) {
        visibleW = srcH * viewRatio;
        offsetX = (srcW - visibleW) / 2;
    } else {
        visibleH = srcW / viewRatio;
        offsetY = (srcH - visibleH) / 2;
    }

    // Crop tepat sesuai kotak panduan (82% lebar x 42% tinggi di tengah area tampil)
    // dan perhitungkan digital zoom jika hardware zoom tidak dipakai.
    const z = Math.max(1, digitalZoomFactor.value);
    const cropW = Math.max(80, Math.round((visibleW * 0.82) / z));
    const cropH = Math.max(40, Math.round((visibleH * 0.42) / z));
    const cropX = Math.max(0, Math.round(offsetX + (visibleW - cropW) / 2));
    const cropY = Math.max(0, Math.round(offsetY + (visibleH - cropH) / 2));

    // Resolusi OCR hingga 800px (tajam meski foto agak jauh, ukuran tetap ringan ~25-45 KB)
    const outW = Math.min(OCR_MAX_WIDTH, Math.max(480, cropW));
    const outH = Math.max(120, Math.round(cropH * (outW / cropW)));

    const canvas = document.createElement('canvas');
    canvas.width = outW;
    canvas.height = outH;
    const ctx = canvas.getContext('2d');
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(video, cropX, cropY, cropW, cropH, 0, 0, outW, outH);

    // Tingkatkan kontras secara adaptif hanya bila foto gelap/berkabut ringan
    enhanceLowContrastCanvasIfNeeded(ctx, outW, outH);

    // Payload OCR langsung dari memori (0ms FileReader/re-decode)
    const directOcrBase64 = canvas.toDataURL('image/jpeg', OCR_JPEG_QUALITY);

    canvas.toBlob(async (blob) => {
        if (!blob) {
            cameraError.value = 'Gagal mengambil gambar dari kamera. Silakan coba lagi.';
            return;
        }
        const file = new File([blob], `foto_meteran_${Date.now()}.jpg`, { type: 'image/jpeg' });
        closeLiveCamera();
        await setCapturedFile(file, true, true, directOcrBase64);
    }, 'image/jpeg', 0.8);
}

function closeLiveCamera() {
    stopFrameQualityMonitor();
    if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
    }
    if (videoWebcam.value) {
        videoWebcam.value.srcObject = null;
    }
    cameraZoom.value = 1;
    hardwareZoomActive.value = false;
    torchSupported.value = false;
    torchEnabled.value = false;
    isCameraReady.value = false;
    isOpeningCamera.value = false;
    showCameraModal.value = false;
}

function scanAnother() {
    router.visit('/qr-scanner');
}

async function fetchMeteranSebelum(bulan) {
    if (!bulan) return;
    
    // Reset nilai ke 0 dulu sebelum fetch data baru
    // meteranSebelumValue.value = 0; // Komentari ini agar tidak ada blink/flicker jika tidak perlu

    try {
        // Panggil endpoint baru untuk mendapatkan meteran terakhir sebelum bulan yang dipilih
        const response = await axios.get(`/api/qr-scanner/last-meteran/${props.pelanggan.id}/${bulan}`);
        
        if (response.data && response.data.meteran_terakhir !== undefined) {
             meteranSebelumValue.value = Number(response.data.meteran_terakhir);
        } else {
             meteranSebelumValue.value = 0;
        }
    } catch (error) {
        console.error('Error fetching meteran sebelum:', error);
        // Jangan reset ke 0 jika error, mungkin koneksi putus, biarkan nilai lama atau set ke 0 jika perlu
        meteranSebelumValue.value = 0;
    }
}

// Watch bulan, jika berubah maka fetch meteran sebelum otomatis
watch(() => form.value.bulan, (newBulan) => {
    if (newBulan) {
        fetchMeteranSebelum(newBulan);
    }
}, { immediate: true });

function goToDashboard() {
    router.visit('/dashboard');
}

function goBack() {
    router.visit('/qr-scanner');
}

function formatBulan(bulan) {
    if (!bulan) return '-';
    const match = String(bulan).match(/^(\d{4})-(\d{2})/);
    if (match) {
        const bulanNames = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        const idx = parseInt(match[2], 10) - 1;
        if (idx >= 0 && idx < 12) {
            return `${bulanNames[idx]} ${match[1]}`;
        }
    }
    const date = new Date(bulan);
    return Number.isNaN(date.getTime())
        ? String(bulan)
        : date.toLocaleDateString('id-ID', { year: 'numeric', month: 'long' });
}

function formatRupiah(angka) {
    return new Intl.NumberFormat('id-ID').format(angka);
}

onMounted(() => {
    if ((props.pelanggan?.kategori || '').toLowerCase() === 'sosial') {
        form.value.ada_abunemen = false;
    }
    window.addEventListener('keydown', handleCameraKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleCameraKeydown);
    stopOcrProgressTicker();
    closeLiveCamera();
    if (fotoMeteranPreview.value) {
        URL.revokeObjectURL(fotoMeteranPreview.value);
    }
});
</script>

<style scoped>
.ocr-stage-perspective {
    perspective: 760px;
}

.ocr-stage-card {
    transform-style: preserve-3d;
    animation: ocrStageTilt 3.2s ease-in-out infinite;
    will-change: transform;
}

.ocr-scan-beam {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 0;
    width: 34%;
    background: linear-gradient(
        90deg,
        rgba(37, 99, 235, 0) 0%,
        rgba(59, 130, 246, 0.24) 72%,
        rgba(147, 197, 253, 0.85) 97%,
        rgba(255, 255, 255, 0.95) 100%
    );
    animation: ocrBeamSweep 1.35s cubic-bezier(0.45, 0.05, 0.55, 0.95) infinite;
    will-change: transform;
}

.ocr-drum-window {
    width: 1.45rem;
    height: 1.85rem;
    border-radius: 0.3rem;
    overflow: hidden;
    position: relative;
    box-shadow:
        inset 0 5px 6px rgba(0, 0, 0, 0.55),
        inset 0 -5px 6px rgba(0, 0, 0, 0.55);
}

.ocr-drum-black {
    background-color: #0f172a;
    border: 1px solid #475569;
    color: #f8fafc;
}

.ocr-drum-red {
    background-color: #7f1d1d;
    border: 1px solid #dc2626;
    color: #fef2f2;
}

.ocr-drum-strip {
    display: flex;
    flex-direction: column;
    align-items: center;
    animation-name: ocrDrumRoll;
    animation-timing-function: linear;
    animation-iteration-count: infinite;
    will-change: transform;
}

.ocr-drum-digit {
    height: 1.85rem;
    line-height: 1.85rem;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.95rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

@keyframes ocrStageTilt {
    0%, 100% {
        transform: rotateX(4deg) rotateY(-3deg);
    }
    50% {
        transform: rotateX(1.5deg) rotateY(3deg);
    }
}

@keyframes ocrBeamSweep {
    0% {
        transform: translateX(-110%);
    }
    100% {
        transform: translateX(310%);
    }
}

@keyframes ocrDrumRoll {
    0% {
        transform: translateY(0);
    }
    100% {
        transform: translateY(calc(-1.85rem * 10));
    }
}

@media (prefers-reduced-motion: reduce) {
    .ocr-stage-card,
    .ocr-scan-beam,
    .ocr-drum-strip {
        animation: none !important;
        transform: none !important;
    }
}
</style>

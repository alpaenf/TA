<template>
    <AppLayout>
        <div class="min-h-screen bg-gradient-to-br from-blue-50 to-blue-50 py-8 px-4">
            <div class="max-w-4xl mx-auto">
                <!-- Header -->
                <div class="mb-6">
                    <button
                        @click="goBack"
                        class="text-blue-600 hover:text-blue-800 mb-4 flex items-center gap-2 font-medium"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                        </svg>
                        Kembali ke Scanner
                    </button>
                    <div class="text-center">
                        <h1 class="text-3xl font-bold text-gray-800 mb-2">Input Meteran Air</h1>
                        <p class="text-gray-600">Masukkan pembacaan meteran air bulan ini</p>
                    </div>
                </div>

                <!-- Info Pelanggan Card -->
                <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        Informasi Pelanggan
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-500">ID Pelanggan</p>
                            <p class="font-bold text-gray-800">{{ pelanggan.id_pelanggan }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Nama</p>
                            <p class="font-bold text-gray-800">{{ pelanggan.nama_pelanggan }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">RT / RW</p>
                            <p class="font-bold text-gray-800">RT {{ pelanggan.rt }} / RW {{ pelanggan.rw }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Wilayah</p>
                            <p class="font-bold text-gray-800">{{ pelanggan.wilayah || '-' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Meteran Terakhir -->
                <div v-if="tagihan_terbaru" class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-2xl shadow-lg p-6 mb-6 text-white">
                    <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        Meteran Terakhir
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                            <p class="text-blue-100 text-sm mb-1">Bulan</p>
                            <p class="text-xl font-bold">{{ formatBulan(tagihan_terbaru.bulan) }}</p>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                            <p class="text-blue-100 text-sm mb-1">Meteran Akhir</p>
                            <p class="text-3xl font-bold">{{ tagihan_terbaru.meteran_sesudah }}</p>
                            <p class="text-blue-100 text-xs">m³</p>
                        </div>
                        <div class="bg-white/10 backdrop-blur rounded-lg p-4">
                            <p class="text-blue-100 text-sm mb-1">Pemakaian</p>
                            <p class="text-2xl font-bold">{{ tagihan_terbaru.pemakaian_kubik }}</p>
                            <p class="text-blue-100 text-xs">m³</p>
                        </div>
                    </div>
                </div>

                <!-- Form Input Meteran -->
                <div class="bg-white rounded-2xl shadow-lg p-6 mb-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Form Input Meteran Baru
                    </h2>
                    
                    <form @submit.prevent="submitForm" class="space-y-6">
                        <!-- Bulan -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Bulan <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.bulan"
                                type="month"
                                :max="getCurrentMonth()"
                                required
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                            />
                            <p class="text-xs text-gray-500 mt-1">Anda dapat memilih bulan sebelumnya jika belum tercatat</p>
                        </div>

                        <!-- Meteran Sebelum (Read Only) -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Meteran Sebelum
                            </label>
                            <div class="flex items-center gap-3 px-4 py-3 bg-gray-50 border-2 border-gray-200 rounded-lg">
                                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <span class="text-2xl font-bold text-gray-600">{{ meteranSebelum }}</span>
                                <span class="text-sm text-gray-500 ml-auto">m³</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Meteran terakhir yang tercatat</p>
                        </div>

                        <!-- Meteran Sesudah -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Meteran Sesudah (Pembacaan Baru) <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    v-model.number="form.meteran_sesudah"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    required
                                    placeholder="Masukkan angka meteran saat ini"
                                    class="w-full px-4 py-3 pr-12 border-2 border-blue-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-lg font-semibold"
                                    :class="{ 'border-red-500': form.meteran_sesudah && form.meteran_sesudah < meteranSebelum }"
                                />
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-500 font-medium">m³</span>
                            </div>
                            <p v-if="form.meteran_sesudah && form.meteran_sesudah < meteranSebelum" class="text-xs text-red-500 mt-1 flex items-center gap-1">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                </svg>
                                Meteran sesudah harus lebih besar atau sama dengan meteran sebelum!
                            </p>
                            <p v-else class="text-xs text-gray-500 mt-1">Masukkan angka yang tertera pada meteran air atau gunakan scan OCR otomatis di bawah.</p>

                            <!-- AI Anomaly Detection Card -->
                            <div v-if="isAnalyzingAnomaly" class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg animate-pulse flex items-center gap-2 text-xs text-blue-700">
                                <svg class="w-4 h-4 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                AI sedang mengevaluasi histori pemakaian...
                            </div>

                            <div v-else-if="anomalyAnalysis" class="mt-3 p-4 rounded-xl border-2 transition" :class="anomalyAnalysis.status === 'TERINDIKASI_ANOMALI' ? 'bg-amber-50 border-amber-300 text-amber-900' : 'bg-emerald-50 border-emerald-300 text-emerald-900'">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-2 font-bold text-sm">
                                        <span v-if="anomalyAnalysis.status === 'TERINDIKASI_ANOMALI'" class="px-2.5 py-1 bg-amber-500 text-white rounded-full text-xs uppercase tracking-wider flex items-center gap-1.5">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                            </svg>
                                            PERLU VERIFIKASI (ANOMALI)
                                        </span>
                                        <span v-else class="px-2.5 py-1 bg-emerald-600 text-white rounded-full text-xs uppercase tracking-wider flex items-center gap-1.5">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            PEMAKAIAN NORMAL
                                        </span>
                                    </div>
                                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-white/70 border border-current">
                                        Skor AI: {{ anomalyAnalysis.anomaly_score }}
                                    </span>
                                </div>
                                <p class="text-xs mt-2 font-medium leading-relaxed">
                                    {{ anomalyAnalysis.catatan }}
                                </p>
                            </div>
                        </div>

                        <!-- Opsi Abunemen -->
                        <div class="bg-blue-50 border-2 border-blue-200 rounded-xl p-4">
                            <label class="flex items-center justify-between gap-4 cursor-pointer">
                                <div>
                                    <p class="text-sm font-semibold text-gray-800">Kenakan Biaya Abunemen</p>
                                    <p class="text-xs text-gray-600 mt-1">Nonaktifkan jika bulan ini tidak dikenakan abunemen</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-sm font-semibold" :class="form.ada_abunemen ? 'text-green-700' : 'text-gray-600'">
                                        {{ form.ada_abunemen ? 'Ya' : 'Tidak' }}
                                    </span>
                                    <input
                                        v-model="form.ada_abunemen"
                                        type="checkbox"
                                        class="h-5 w-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    />
                                </div>
                            </label>
                        </div>

                        <!-- Live Scan Kamera Meteran & OCR -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Scan Langsung Angka Meteran (Kamera + OCR)
                            </label>

                            <div class="flex flex-col sm:flex-row gap-3">
                                <button
                                    type="button"
                                    @click="startLiveCamera"
                                    :disabled="isOpeningCamera || isScanningOCR"
                                    class="min-h-[44px] flex-1 inline-flex items-center justify-center gap-2 px-4 py-3 rounded-lg bg-blue-600 text-white font-semibold hover:bg-blue-700 active:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h2l1.172-1.172A2 2 0 019.586 5h4.828a2 2 0 011.414.586L17 7h2a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16a3 3 0 100-6 3 3 0 000 6z"/>
                                    </svg>
                                    <span>{{ isOpeningCamera ? 'Membuka Kamera...' : (fotoMeteranPreview ? 'Foto Ulang dengan Kamera' : 'Buka Kamera & Scan Meteran') }}</span>
                                </button>
                            </div>

                            <!-- Fallback input kamera bawaan HP (hanya dipakai jika live camera tidak didukung/ditolak) -->
                            <input
                                ref="inputFotoKamera"
                                type="file"
                                accept="image/*"
                                capture="environment"
                                @change="handleNativeCameraCapture"
                                class="hidden"
                            />

                            <p class="text-xs text-gray-600 mt-1.5">Arahkan kamera langsung ke kotak angka meteran. Begitu dijepret, foto diperkecil otomatis agar ringan di HP dan angka langsung dibaca OCR.</p>

                            <!-- Pesan error kamera inline -->
                            <div v-if="cameraError" role="alert" class="mt-3 p-3 bg-amber-50 border border-amber-300 rounded-lg text-sm text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <span>{{ cameraError }}</span>
                                <button
                                    type="button"
                                    @click="openNativeCameraFallback"
                                    class="min-h-[44px] sm:min-h-[36px] px-3 py-1.5 bg-amber-700 text-white text-xs font-semibold rounded-md hover:bg-amber-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800 cursor-pointer shrink-0"
                                >
                                    Pakai Kamera Bawaan HP
                                </button>
                            </div>

                            <!-- Preview & Status OCR -->
                            <div v-if="fotoMeteranPreview" class="mt-4 p-4 bg-gray-50 border border-gray-300 rounded-xl">
                                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <img
                                            :src="fotoMeteranPreview"
                                            alt="Hasil jepretan angka meteran air"
                                            width="112"
                                            height="72"
                                            class="w-28 h-[72px] object-cover rounded-lg border border-gray-300 bg-gray-100 shrink-0"
                                        />
                                        <div>
                                            <p class="text-sm font-semibold text-gray-800">Foto Meteran Tersimpan</p>
                                            <p v-if="fotoSizeKB" class="text-xs text-gray-600">Ukuran ringkas: {{ fotoSizeKB }} KB</p>
                                            <button
                                                type="button"
                                                @click="clearFotoMeteran"
                                                class="min-h-[44px] sm:min-h-0 -ml-2 sm:ml-0 px-2 sm:px-0 text-xs font-semibold text-red-700 hover:text-red-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700 mt-0.5 cursor-pointer"
                                            >
                                                Hapus Foto
                                            </button>
                                        </div>
                                    </div>

                                    <!-- OCR Retry / Scan Ulang Button -->
                                    <button
                                        type="button"
                                        @click="runOCRScan"
                                        :disabled="isScanningOCR"
                                        class="min-h-[44px] w-full sm:w-auto px-4 py-2.5 bg-blue-700 text-white font-semibold text-sm rounded-lg hover:bg-blue-800 active:bg-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-800 transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        <svg v-if="isScanningOCR" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        <span>{{ isScanningOCR ? 'Membaca Angka...' : 'Scan Ulang OCR' }}</span>
                                    </button>
                                </div>

                                <!-- Progress Bar OCR -->
                                <div v-if="isScanningOCR" class="mt-3" aria-live="polite">
                                    <div class="flex justify-between text-xs font-semibold text-blue-800 mb-1">
                                        <span>{{ ocrStatusText || 'Memproses gambar & membaca angka...' }}</span>
                                        <span>{{ ocrProgress }}%</span>
                                    </div>
                                    <div class="w-full bg-blue-100 rounded-full h-2 overflow-hidden">
                                        <div class="bg-blue-700 h-2 rounded-full transition-all duration-300" :style="{ width: ocrProgress + '%' }"></div>
                                    </div>
                                </div>

                                <!-- OCR Error inline -->
                                <div v-else-if="ocrError" role="alert" class="mt-3 p-3 bg-amber-50 border border-amber-300 rounded-lg text-xs text-amber-900 font-medium">
                                    {{ ocrError }}
                                </div>

                                <!-- OCR Result Confidence Badge -->
                                <div v-else-if="ocrConfidence !== null && ocrConfidence > 0" class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg flex flex-wrap items-center justify-between gap-2 text-xs text-blue-900 font-medium">
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <svg class="w-4 h-4 text-blue-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>Hasil OCR: <strong class="font-mono text-sm text-blue-900">{{ ocrTextExtracted }}</strong></span>
                                    </span>
                                    <span class="px-2 py-0.5 bg-blue-700 text-white font-semibold rounded text-[11px]">
                                        Kepercayaan: {{ ocrConfidence }}%
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Perhitungan Otomatis -->
                        <div v-if="form.meteran_sesudah >= meteranSebelum" class="bg-gradient-to-r from-green-50 to-emerald-50 border-2 border-green-200 rounded-xl p-6">
                            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                                Perhitungan Tagihan
                            </h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div class="bg-white rounded-lg p-4 border border-green-100">
                                    <p class="text-sm text-gray-600 mb-1">Pemakaian Air</p>
                                    <p class="text-3xl font-bold text-green-600">{{ pemakaianKubik.toFixed(2) }}</p>
                                    <p class="text-xs text-gray-500">m³</p>
                                </div>
                                <div class="bg-white rounded-lg p-4 border border-green-100">
                                    <p class="text-sm text-gray-600 mb-1">Tarif per m³</p>
                                    <p class="text-2xl font-bold text-gray-800">{{ formatRupiah(tarif_aktif.tarif_per_kubik) }}</p>
                                </div>
                            </div>

                            <div class="bg-white rounded-lg p-4 border-2 border-green-200">
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center">
                                        <span class="text-gray-600">Biaya Pemakaian</span>
                                        <span class="font-semibold">{{ pemakaianDitagih.toFixed(2) }} m³ × {{ formatRupiah(tarif_aktif.tarif_per_kubik) }} = {{ formatRupiah(biayaPemakaian) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-gray-600">Biaya Abunemen</span>
                                        <span class="font-semibold">{{ formatRupiah(form.ada_abunemen ? tarif_aktif.biaya_abunemen : 0) }}</span>
                                    </div>
                                    <div class="border-t-2 border-gray-200 pt-3">
                                        <div class="flex justify-between items-center">
                                            <span class="text-lg font-bold text-gray-800">Total Tagihan</span>
                                            <span class="text-2xl font-bold text-green-600">{{ formatRupiah(estimasiTagihan) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Keterangan -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Keterangan (Opsional)
                            </label>
                            <textarea
                                v-model="form.keterangan"
                                rows="3"
                                placeholder="Catatan tambahan (jika ada)..."
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition resize-none"
                            ></textarea>
                        </div>

                        <!-- Submit Button -->
                        <div class="flex gap-4">
                            <button
                                type="button"
                                @click="goBack"
                                class="flex-1 px-6 py-4 bg-gray-200 text-gray-700 rounded-xl font-semibold hover:bg-gray-300 transition"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="loading || !form.meteran_sesudah || form.meteran_sesudah < meteranSebelum"
                                class="flex-1 px-6 py-4 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl font-semibold hover:from-blue-700 hover:to-blue-800 transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>{{ loading ? 'Menyimpan...' : 'Simpan Meteran' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Success Modal -->
        <div v-if="showSuccessModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6">
                <div class="text-center">
                    <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-green-100 mb-4">
                        <svg class="h-8 w-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">Berhasil Disimpan!</h3>
                    <p class="text-gray-600 mb-6">Data meteran berhasil dicatat dan tagihan telah dibuat</p>
                    
                    <div v-if="savedTagihan" class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl p-5 mb-6 border-2 border-green-200">
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Pemakaian Air</span>
                                <span class="text-lg font-bold text-gray-800">{{ savedTagihan.pemakaian_kubik }} m³</span>
                            </div>
                            <div class="border-t border-green-200 pt-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-700 font-semibold">Total Tagihan</span>
                                    <span class="text-2xl font-bold text-green-600">Rp {{ formatRupiah(savedTagihan.total_tagihan) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="flex gap-3">
                        <button
                            @click="scanAnother"
                            class="flex-1 px-5 py-3 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 transition"
                        >
                            Scan Lagi
                        </button>
                        <button
                            @click="goToDashboard"
                            class="flex-1 px-5 py-3 bg-gray-200 text-gray-700 rounded-xl font-semibold hover:bg-gray-300 transition"
                        >
                            Dashboard
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Camera Modal (dipisah dari modal sukses agar selalu tampil saat kamera dibuka) -->
        <div
            v-if="showCameraModal"
            role="dialog"
            aria-modal="true"
            aria-label="Kamera scan meteran air"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 p-3 sm:p-4"
        >
            <div class="relative w-full max-w-lg bg-gray-900 rounded-2xl overflow-hidden shadow-2xl flex flex-col">
                <div class="w-full px-4 py-3 bg-gray-800 flex items-center justify-between text-white">
                    <span class="font-semibold text-sm">Arahkan ke Angka Meteran</span>
                    <button
                        type="button"
                        @click="closeLiveCamera"
                        aria-label="Tutup kamera"
                        class="min-w-[44px] min-h-[44px] flex items-center justify-center text-gray-200 hover:text-white hover:bg-gray-700 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="relative w-full bg-black aspect-video flex items-center justify-center overflow-hidden">
                    <video
                        ref="videoWebcam"
                        autoplay
                        playsinline
                        muted
                        class="w-full h-full object-cover"
                    ></video>

                    <div v-if="isOpeningCamera" class="absolute inset-0 flex flex-col items-center justify-center bg-black/70 text-white text-sm gap-2">
                        <svg class="w-6 h-6 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Menyalakan kamera...</span>
                    </div>

                    <!-- Kotak panduan ROI angka odometer (crop dikirim sesuai kotak ini) -->
                    <div
                        v-else
                        class="absolute inset-0 pointer-events-none flex items-center justify-center p-4"
                    >
                        <div class="w-[82%] h-[42%] border-2 border-white rounded-lg shadow-[0_0_0_9999px_rgba(0,0,0,0.45)] flex items-end justify-center pb-1.5">
                            <span class="bg-black/75 text-white text-[11px] font-medium px-2.5 py-0.5 rounded">
                                Paskan deretan angka di dalam kotak
                            </span>
                        </div>
                    </div>
                </div>

                <div class="w-full px-4 py-4 bg-gray-800 flex items-center justify-center gap-3">
                    <button
                        type="button"
                        @click="closeLiveCamera"
                        class="min-h-[44px] px-4 py-2.5 bg-gray-700 text-gray-100 rounded-lg text-sm font-semibold hover:bg-gray-600 active:bg-gray-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="captureFromLiveCamera"
                        :disabled="isOpeningCamera || !isCameraReady"
                        class="min-h-[44px] px-6 py-2.5 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-500 active:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white flex items-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <span class="w-3 h-3 bg-white rounded-full inline-block" aria-hidden="true"></span>
                        <span>Jepret & Scan</span>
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
const ocrStatusText = ref('');
const ocrError = ref('');

// AI Anomaly Detection State
const anomalyAnalysis = ref(null);
const isAnalyzingAnomaly = ref(false);

const MAX_SAFE_UPLOAD_BYTES = 160 * 1024;
const MAX_DIMENSION = 960;
const MIN_DIMENSION = 520;
const OCR_MAX_WIDTH = 640;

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

const isFormValid = computed(() => {
    const meteran = parseFloat(form.value.meteran_sesudah);
    return form.value.bulan && 
           form.value.meteran_sesudah !== '' && 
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
    const rawDataUrl = await getBase64Image();
    if (!rawDataUrl) return null;

    // Perkecil payload khusus pengiriman OCR (maks 640px lebar, JPEG 0.78)
    // agar upload cepat di HP/jaringan lambat dan hemat token gambar Vision AI.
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
                resolve(canvas.toDataURL('image/jpeg', 0.78));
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
    ocrProgress.value = 15;
    ocrConfidence.value = null;
    ocrTextExtracted.value = '';
    ocrError.value = '';
    ocrStatusText.value = 'Menyiapkan foto ringkas...';

    let base64Data = null;
    try {
        base64Data = await getOcrBase64Image();

        if (!base64Data) {
            throw new Error('Gagal mengonversi gambar ke format Base64');
        }

        ocrProgress.value = 40;
        ocrStatusText.value = 'Membaca angka meteran dengan AI Vision...';

        let csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        let response = await fetch('/api/ocr/read-meter', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
            body: JSON.stringify({ image: base64Data }),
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
                body: JSON.stringify({ image: base64Data }),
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
            form.value.meteran_sesudah = json.value;
            return;
        }

        // Backend gagal: fallback otomatis ke Tesseract.js di browser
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

async function setCapturedFile(rawFile, autoScan = true, alreadyCropped = false) {
    if (!rawFile) return;

    const file = await compressImageIfNeeded(rawFile);

    if (file.size > 5 * 1024 * 1024) {
        cameraError.value = 'Ukuran foto masih terlalu besar. Dekatkan kamera ke kotak angka lalu jepret ulang.';
        return;
    }

    fotoMeteranFile.value = file;
    fotoSizeKB.value = Math.max(1, Math.round(file.size / 1024));
    fotoIsCropped.value = alreadyCropped;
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
    ocrConfidence.value = null;
    ocrTextExtracted.value = '';
    ocrError.value = '';
}

const showCameraModal = ref(false);
const isOpeningCamera = ref(false);
const isCameraReady = ref(false);
const cameraError = ref('');
const videoWebcam = ref(null);
let mediaStream = null;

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
    const cropW = Math.max(80, Math.round(visibleW * 0.82));
    const cropH = Math.max(40, Math.round(visibleH * 0.42));
    const cropX = Math.max(0, Math.round(offsetX + (visibleW - cropW) / 2));
    const cropY = Math.max(0, Math.round(offsetY + (visibleH - cropH) / 2));

    const outW = Math.min(MAX_DIMENSION, cropW);
    const outH = Math.max(120, Math.round(cropH * (outW / cropW)));

    const canvas = document.createElement('canvas');
    canvas.width = outW;
    canvas.height = outH;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, cropX, cropY, cropW, cropH, 0, 0, outW, outH);

    canvas.toBlob(async (blob) => {
        if (!blob) {
            cameraError.value = 'Gagal mengambil gambar dari kamera. Silakan coba lagi.';
            return;
        }
        const file = new File([blob], `foto_meteran_${Date.now()}.jpg`, { type: 'image/jpeg' });
        closeLiveCamera();
        await setCapturedFile(file, true, true);
    }, 'image/jpeg', 0.8);
}

function closeLiveCamera() {
    if (mediaStream) {
        mediaStream.getTracks().forEach((track) => track.stop());
        mediaStream = null;
    }
    if (videoWebcam.value) {
        videoWebcam.value.srcObject = null;
    }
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
    const date = new Date(bulan);
    return date.toLocaleDateString('id-ID', { year: 'numeric', month: 'long' });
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
    closeLiveCamera();
    if (fotoMeteranPreview.value) {
        URL.revokeObjectURL(fotoMeteranPreview.value);
    }
});
</script>

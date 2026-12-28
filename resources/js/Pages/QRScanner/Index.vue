<template>
    <AppLayout>
        <div class="min-h-screen bg-slate-50 pb-12 pt-4 sm:py-8">
            <div class="max-w-2xl mx-auto px-3 sm:px-6">
                <!-- Header -->
                <div class="mb-4 sm:mb-6">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Pindai QR Pelanggan</h1>
                    <p class="mt-1 text-xs sm:text-sm text-slate-600">
                        Scan QR pada kartu pelanggan untuk membuka form pencatatan meteran.
                    </p>
                </div>

                <!-- Main Scanner Card -->
                <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-6 mb-4">
                    <div class="space-y-4">
                        <!-- Loading overlay during QR lookup / image processing -->
                        <div v-if="loading" class="fixed inset-0 bg-slate-900/60 flex items-center justify-center z-50 p-4">
                            <div class="bg-white border border-slate-200 rounded-xl px-6 py-5 text-center shadow-lg max-w-xs w-full">
                                <div class="animate-spin rounded-full h-9 w-9 border-2 border-slate-200 border-t-blue-700 mx-auto mb-3"></div>
                                <p class="text-sm text-slate-800 font-semibold">{{ loadingMessage }}</p>
                            </div>
                        </div>

                        <!-- Pilihan Metode Scan -->
                        <div v-if="!scannedData && !cameraLoading && !cameraStarted && !showManualInput" class="space-y-3">
                            <!-- Aksi Utama: Scan Kamera Langsung -->
                            <button
                                type="button"
                                @click="requestCameraPermission"
                                class="min-h-[56px] w-full flex items-center justify-center gap-3 px-5 py-4 rounded-xl bg-blue-700 text-white font-semibold text-base hover:bg-blue-800 active:bg-blue-900 transition"
                            >
                                <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Buka Kamera & Scan QR</span>
                            </button>

                            <!-- Alternatif Sekunder -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    @click="triggerFileInput"
                                    class="min-h-[48px] flex items-center gap-3 px-4 py-3 rounded-lg border border-slate-300 bg-slate-50 hover:bg-slate-100 active:bg-slate-200 text-left transition"
                                >
                                    <svg class="w-5 h-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <div>
                                        <div class="text-sm font-semibold text-slate-900">Upload Foto QR</div>
                                        <div class="text-xs text-slate-600">Pilih gambar dari galeri</div>
                                    </div>
                                </button>

                                <button
                                    type="button"
                                    @click="openManualInput"
                                    class="min-h-[48px] flex items-center gap-3 px-4 py-3 rounded-lg border border-slate-300 bg-slate-50 hover:bg-slate-100 active:bg-slate-200 text-left transition"
                                >
                                    <svg class="w-5 h-5 text-slate-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    <div>
                                        <div class="text-sm font-semibold text-slate-900">Ketik ID Pelanggan</div>
                                        <div class="text-xs text-slate-600">Cari manual tanpa kamera</div>
                                    </div>
                                </button>
                            </div>

                            <!-- Hidden File Input -->
                            <input
                                ref="fileInput"
                                type="file"
                                accept="image/*"
                                @change="handleImageUpload"
                                class="hidden"
                            />

                            <!-- Error Display -->
                            <div v-if="cameraError" role="alert" class="p-3.5 bg-red-50 border border-red-200 border-l-4 border-l-red-700 rounded-lg text-left space-y-2">
                                <p class="text-sm font-semibold text-red-900">{{ cameraError }}</p>
                                <p class="text-xs text-red-800">
                                    Anda tetap dapat menggunakan opsi Upload Foto QR atau Ketik ID Pelanggan di atas.
                                </p>
                                <button
                                    type="button"
                                    @click="cameraError = ''"
                                    class="min-h-[36px] px-3 py-1 bg-white border border-red-300 text-red-800 rounded-md hover:bg-red-100 text-xs font-semibold"
                                >
                                    Tutup Pesan
                                </button>
                            </div>

                            <!-- Bantuan Izin Kamera (ringkas & terlipat) -->
                            <details class="pt-2 text-xs text-slate-600">
                                <summary class="min-h-[36px] inline-flex items-center font-semibold text-slate-700 hover:text-slate-900">
                                    Kamera tidak mau terbuka? Lihat cara aktifkan izin
                                </summary>
                                <ul class="mt-2 space-y-1.5 ml-4 list-disc text-slate-700 leading-relaxed">
                                    <li><strong>Chrome Desktop:</strong> klik ikon izin di sebelah kiri URL, pilih Kamera, lalu Izinkan dan muat ulang.</li>
                                    <li><strong>Chrome HP:</strong> buka menu tiga titik, Setelan Situs, Kamera, lalu Izinkan dan muat ulang.</li>
                                    <li><strong>Safari iOS:</strong> buka Settings, Safari, Camera, lalu pilih Allow.</li>
                                </ul>
                            </details>
                        </div>

                        <!-- Camera View -->
                        <div v-if="!scannedData && (cameraLoading || cameraStarted)" class="space-y-3">
                            <div class="relative aspect-[3/4] sm:aspect-[4/3] bg-black rounded-xl overflow-hidden">
                                <div v-if="cameraLoading" class="absolute inset-0 bg-black/75 flex items-center justify-center z-10">
                                    <div class="text-center text-white">
                                        <div class="animate-spin rounded-full h-10 w-10 border-2 border-white/30 border-t-white mx-auto mb-3"></div>
                                        <p class="text-sm font-medium">Membuka kamera...</p>
                                    </div>
                                </div>

                                <video
                                    ref="videoElement"
                                    class="w-full h-full object-cover"
                                    autoplay
                                    playsinline
                                    muted
                                ></video>

                                <!-- Scanning Overlay -->
                                <div class="absolute inset-0 flex items-center justify-center pointer-events-none p-6">
                                    <div class="w-56 h-56 sm:w-64 sm:h-64 relative">
                                        <div class="absolute top-0 left-0 w-9 h-9 border-t-4 border-l-4 border-white rounded-tl-md"></div>
                                        <div class="absolute top-0 right-0 w-9 h-9 border-t-4 border-r-4 border-white rounded-tr-md"></div>
                                        <div class="absolute bottom-0 left-0 w-9 h-9 border-b-4 border-l-4 border-white rounded-bl-md"></div>
                                        <div class="absolute bottom-0 right-0 w-9 h-9 border-b-4 border-r-4 border-white rounded-br-md"></div>
                                    </div>
                                </div>

                                <div class="absolute bottom-3 inset-x-0 flex justify-center pointer-events-none">
                                    <p class="text-white text-xs font-medium bg-black/75 px-3 py-1.5 rounded-md">
                                        Arahkan kamera ke QR kartu pelanggan
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-3">
                                <button
                                    type="button"
                                    @click="backToOptions"
                                    class="min-h-[44px] px-3 text-sm font-semibold text-slate-700 hover:text-slate-900 hover:bg-slate-100 rounded-lg"
                                >
                                    &larr; Ganti Metode
                                </button>
                                <span v-if="!cameraError && !cameraLoading" class="text-xs font-medium text-slate-600">
                                    Memindai otomatis...
                                </span>
                            </div>

                            <div v-if="cameraError" role="alert" class="p-3.5 bg-amber-50 border border-amber-300 border-l-4 border-l-amber-600 rounded-lg space-y-3">
                                <p class="text-sm font-semibold text-amber-950">{{ cameraError }}</p>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <button
                                        type="button"
                                        @click="retryCamera"
                                        class="min-h-[44px] flex-1 px-4 py-2 bg-amber-800 text-white rounded-lg hover:bg-amber-900 text-sm font-semibold"
                                    >
                                        Coba Lagi
                                    </button>
                                    <button
                                        type="button"
                                        @click="reloadPage"
                                        class="min-h-[44px] flex-1 px-4 py-2 bg-white border border-slate-300 text-slate-800 rounded-lg hover:bg-slate-100 text-sm font-semibold"
                                    >
                                        Muat Ulang Halaman
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Manual Input -->
                        <div v-if="showManualInput && !scannedData" class="space-y-4">
                            <button
                                type="button"
                                @click="backToOptions"
                                class="min-h-[44px] px-2 -ml-2 text-sm font-semibold text-slate-700 hover:text-slate-900 rounded-lg"
                            >
                                &larr; Kembali ke Pilihan Scan
                            </button>

                            <div class="space-y-2">
                                <label for="manual-id-pelanggan" class="block text-sm font-semibold text-slate-800">
                                    ID Pelanggan
                                </label>
                                <div class="flex flex-col sm:flex-row gap-2.5">
                                    <input
                                        id="manual-id-pelanggan"
                                        v-model="manualIdPelanggan"
                                        type="text"
                                        placeholder="Masukkan ID Pelanggan"
                                        class="min-h-[48px] flex-1 px-3.5 py-2.5 rounded-lg border border-slate-300 text-base text-slate-900 focus:border-blue-700 focus:ring-2 focus:ring-blue-600"
                                        @keyup.enter="scanManual"
                                    />
                                    <button
                                        type="button"
                                        @click="scanManual"
                                        :disabled="!manualIdPelanggan.trim() || loading"
                                        class="min-h-[48px] px-6 py-2.5 bg-blue-700 text-white rounded-lg font-semibold text-sm hover:bg-blue-800 disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        {{ loading ? 'Mencari...' : 'Cari Pelanggan' }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Hasil Scan Pelanggan (1 kartu bersih, tidak berlapis-lapis di HP) -->
                        <div v-if="scannedData" class="space-y-4">
                            <div class="p-3 bg-emerald-50 border border-emerald-200 border-l-4 border-l-emerald-700 rounded-lg flex items-center gap-2.5">
                                <svg class="h-5 w-5 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                                <span class="text-sm font-semibold text-emerald-900">Pelanggan ditemukan</span>
                            </div>

                            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-mono font-semibold text-blue-700">{{ scannedData.pelanggan.id_pelanggan }}</p>
                                        <h2 class="text-lg font-bold text-slate-900 break-words">{{ scannedData.pelanggan.nama_pelanggan }}</h2>
                                        <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                                            RT {{ scannedData.pelanggan.rt }} / RW {{ scannedData.pelanggan.rw }}
                                            <span v-if="scannedData.pelanggan.wilayah"> &middot; {{ scannedData.pelanggan.wilayah }}</span>
                                        </p>
                                    </div>
                                    <span
                                        :class="scannedData.pelanggan.status_aktif ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-red-100 text-red-800 border-red-200'"
                                        class="shrink-0 px-2.5 py-1 text-xs font-semibold rounded-md border"
                                    >
                                        {{ scannedData.pelanggan.status_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>

                                <dl v-if="scannedData.tagihan_terbaru" class="pt-3 border-t border-slate-200 grid grid-cols-2 sm:grid-cols-3 gap-3 text-sm">
                                    <div>
                                        <dt class="text-xs text-slate-600">Meteran Terakhir</dt>
                                        <dd class="font-bold text-slate-900 tabular-nums mt-0.5">
                                            {{ scannedData.tagihan_terbaru.meteran_sesudah }} m³
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs text-slate-600">Pemakaian Lalu</dt>
                                        <dd class="font-semibold text-slate-800 tabular-nums mt-0.5">
                                            {{ scannedData.tagihan_terbaru.pemakaian_kubik }} m³
                                        </dd>
                                    </div>
                                    <div class="col-span-2 sm:col-span-1">
                                        <dt class="text-xs text-slate-600">Periode Terakhir</dt>
                                        <dd class="font-semibold text-slate-800 mt-0.5">
                                            {{ formatBulan(scannedData.tagihan_terbaru.bulan) }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <button
                                    type="button"
                                    @click="goToInputMeteran"
                                    class="min-h-[48px] flex-1 px-5 py-3 bg-blue-700 text-white rounded-lg hover:bg-blue-800 font-semibold text-sm transition"
                                >
                                    Lanjut Input & Scan Meteran
                                </button>
                                <button
                                    type="button"
                                    @click="resetScanner"
                                    class="min-h-[48px] px-5 py-3 bg-white border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-100 font-semibold text-sm transition"
                                >
                                    Scan Ulang
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted, onUnmounted, nextTick } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import jsQR from 'jsqr';
import { notify, clearToasts } from '@/composables/useFeedback';

const videoElement = ref(null);
const cameraError = ref('');
const cameraLoading = ref(false);
const cameraStarted = ref(false);
const scannedData = ref(null);
const loading = ref(false);
const loadingMessage = ref('Memproses QR code...');
const showManualInput = ref(false);
const manualIdPelanggan = ref('');
const fileInput = ref(null);

let stream = null;
let scanInterval = null;
let playFallbackTimer = null;
let cameraSessionId = 0;

onMounted(() => {
    checkEnvironment();
});

onUnmounted(() => {
    stopCamera();
});

const openManualInput = () => {
    stopCamera();
    cameraError.value = '';
    showManualInput.value = true;
};

const checkEnvironment = () => {
    // Check HTTPS
    const isHttps = window.location.protocol === 'https:';
    const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
    
    if (!isHttps && !isLocalhost) {
        cameraError.value = 'Kamera hanya dapat diakses melalui HTTPS di production. Gunakan input manual.';
        showManualInput.value = true;
        return false;
    }
    
    // Check if getUserMedia is available
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        cameraError.value = 'Browser tidak mendukung akses kamera. Gunakan input manual.';
        showManualInput.value = true;
        return false;
    }
    
    return true;
};

const requestCameraPermission = async () => {
    if (navigator.permissions) {
        try {
            const permissionStatus = await navigator.permissions.query({ name: 'camera' });
            if (permissionStatus.state === 'denied') {
                cameraError.value = 'Izin kamera diblokir oleh browser. Klik detail di bawah untuk cara membuka blokir, atau gunakan Upload Foto.';
                return;
            }
        } catch (permErr) {
            // Safari/Firefox mungkin tidak mendukung query permission camera
        }
    }
    
    await startCamera();
};

const attachAndPlayStream = (mediaStream, sessionId) => {
    const video = videoElement.value;
    if (!video || sessionId !== cameraSessionId) {
        mediaStream.getTracks().forEach((track) => track.stop());
        return;
    }

    video.srcObject = mediaStream;

    // Satu guard sinkron untuk mencegah multiple play() bersamaan (penyebab AbortError / pesan gagal palsu)
    let playInFlightOrStarted = false;

    const cleanupListeners = () => {
        video.removeEventListener('loadedmetadata', attemptPlay);
        video.removeEventListener('canplay', attemptPlay);
        if (playFallbackTimer) {
            clearTimeout(playFallbackTimer);
            playFallbackTimer = null;
        }
    };

    const attemptPlay = async () => {
        if (playInFlightOrStarted || sessionId !== cameraSessionId || !videoElement.value || !videoElement.value.srcObject) {
            return;
        }

        playInFlightOrStarted = true;
        cleanupListeners();

        try {
            await videoElement.value.play();

            // Jika kamera sudah dihentikan atau QR sudah ter-scan saat play() masih berjalan, abaikan
            if (sessionId !== cameraSessionId || scannedData.value) {
                return;
            }

            cameraError.value = '';
            cameraStarted.value = true;
            cameraLoading.value = false;
            startScanning();
        } catch (playError) {
            // AbortError wajar terjadi jika stream dihentikan segera setelah QR terbaca
            if (sessionId !== cameraSessionId || scannedData.value || playError?.name === 'AbortError') {
                return;
            }
            console.error('[QR Scanner] Video play error:', playError);
            cameraError.value = 'Tidak dapat memulai video. Silakan coba lagi atau gunakan Upload Foto.';
            cameraLoading.value = false;
        }
    };

    video.addEventListener('loadedmetadata', attemptPlay, { once: true });
    video.addEventListener('canplay', attemptPlay, { once: true });

    // Jika metadata sudah tersedia sebelum listener dipasang, langsung jalankan
    if (video.readyState >= 1) {
        attemptPlay();
        return;
    }

    // Fallback jika event browser terlambat/tidak terpicu
    playFallbackTimer = setTimeout(() => {
        attemptPlay();
    }, 1500);
};

const startCamera = async () => {
    if (!checkEnvironment()) {
        return;
    }

    stopCamera();
    const sessionId = ++cameraSessionId;

    showManualInput.value = false;
    cameraLoading.value = true;
    cameraError.value = '';

    await nextTick();
    await new Promise((resolve) => setTimeout(resolve, 60));

    if (sessionId !== cameraSessionId) {
        return;
    }

    try {
        if (!videoElement.value) {
            cameraError.value = 'Elemen video tidak ditemukan. Muat ulang halaman dan coba lagi.';
            cameraLoading.value = false;
            return;
        }

        const constraints = {
            video: {
                facingMode: { ideal: 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 },
            },
            audio: false,
        };

        try {
            stream = await navigator.mediaDevices.getUserMedia(constraints);
        } catch (constraintError) {
            if (constraintError.name === 'OverconstrainedError' || constraintError.name === 'NotFoundError') {
                stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            } else {
                throw constraintError;
            }
        }

        if (sessionId !== cameraSessionId) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
            return;
        }

        attachAndPlayStream(stream, sessionId);
    } catch (error) {
        if (sessionId !== cameraSessionId) {
            return;
        }

        cameraLoading.value = false;
        console.error('[QR Scanner] Camera error:', error);

        let errorMessage = '';
        if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError' || error.message?.includes('permission denied')) {
            errorMessage = 'Izin akses kamera ditolak atau diblokir oleh browser.';
            if (navigator.permissions) {
                try {
                    const permissionStatus = await navigator.permissions.query({ name: 'camera' });
                    if (permissionStatus.state === 'denied') {
                        errorMessage = 'Izin kamera diblokir oleh browser. Ikuti petunjuk di bawah untuk membuka blokir.';
                    } else if (permissionStatus.state === 'prompt') {
                        errorMessage = 'Popup izin kamera tidak diizinkan. Coba lagi atau gunakan metode Upload Foto.';
                    }
                } catch (permErr) {
                    // ignore
                }
            }
        } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
            errorMessage = 'Kamera tidak ditemukan pada perangkat Anda.';
        } else if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
            errorMessage = 'Kamera sedang digunakan oleh aplikasi lain.';
        } else if (error.name === 'TypeError') {
            errorMessage = 'Kamera hanya dapat diakses melalui HTTPS atau localhost.';
        } else {
            errorMessage = `Tidak dapat membuka kamera: ${error.message}`;
        }

        cameraError.value = errorMessage;
    }
};

const stopCamera = () => {
    cameraSessionId++;
    cameraStarted.value = false;
    cameraLoading.value = false;

    if (playFallbackTimer) {
        clearTimeout(playFallbackTimer);
        playFallbackTimer = null;
    }

    if (scanInterval) {
        clearInterval(scanInterval);
        scanInterval = null;
    }

    if (stream) {
        stream.getTracks().forEach((track) => {
            track.stop();
        });
        stream = null;
    }

    if (videoElement.value) {
        videoElement.value.srcObject = null;
    }
};

const startScanning = () => {
    if (scanInterval) {
        clearInterval(scanInterval);
        scanInterval = null;
    }

    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });

    scanInterval = setInterval(() => {
        if (!videoElement.value || loading.value || scannedData.value) {
            return;
        }

        if (videoElement.value.readyState === videoElement.value.HAVE_ENOUGH_DATA) {
            const vw = videoElement.value.videoWidth;
            const vh = videoElement.value.videoHeight;

            if (vw === 0 || vh === 0) {
                return;
            }

            canvas.width = vw;
            canvas.height = vh;

            try {
                context.drawImage(videoElement.value, 0, 0, vw, vh);
                const imageData = context.getImageData(0, 0, vw, vh);
                const code = jsQR(imageData.data, imageData.width, imageData.height, {
                    inversionAttempts: 'attemptBoth',
                });

                if (code && code.data) {
                    processQRCode(code.data, { source: 'camera' });
                }
            } catch (err) {
                console.error('Scanning error:', err);
            }
        }
    }, 250);
};

const processQRCode = async (qrData, options = {}) => {
    const source = options.source || 'camera';
    const cleanedQr = String(qrData || '').trim();

    if (!cleanedQr || loading.value || scannedData.value) return;

    loading.value = true;
    loadingMessage.value = 'Mencari data pelanggan...';
    cameraError.value = '';
    stopCamera();

    try {
        const response = await window.fetchWithCsrfRetry('/api/qr-scanner/scan', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id_pelanggan: cleanedQr }),
        });

        if (response.status === 419) {
            notify('Sesi Anda telah berakhir. Halaman akan dimuat ulang.', 'warning');
            setTimeout(() => window.location.reload(), 1500);
            return;
        }

        if (response.status === 429) {
            const errorData = await response.json().catch(() => ({}));
            notify(errorData.message || 'Terlalu banyak permintaan. Silakan tunggu beberapa saat.', 'warning');
            if (source === 'camera') {
                setTimeout(() => {
                    if (!scannedData.value) startCamera();
                }, 1200);
            }
            return;
        }

        if (!response.ok) {
            const errorData = await response.json().catch(() => ({}));
            throw new Error(errorData.message || `HTTP error! status: ${response.status}`);
        }

        const data = await response.json();

        if (data.success) {
            cameraError.value = '';
            clearToasts();
            scannedData.value = data;
        } else {
            notify(data.message || 'Pelanggan tidak ditemukan.', 'error');
            if (source === 'camera') {
                setTimeout(() => {
                    if (!scannedData.value) startCamera();
                }, 1000);
            }
        }
    } catch (error) {
        console.error('Error processing QR code:', error);

        const errorMessage = error.message?.includes('Failed to fetch')
            ? 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.'
            : `Terjadi kesalahan saat memproses QR code: ${error.message}`;

        notify(errorMessage, 'error');
        if (source === 'camera') {
            setTimeout(() => {
                if (!scannedData.value) startCamera();
            }, 1000);
        }
    } finally {
        loading.value = false;
    }
};

const scanManual = async () => {
    if (!manualIdPelanggan.value.trim()) return;

    await processQRCode(manualIdPelanggan.value, { source: 'manual' });
};

const goToInputMeteran = () => {
    if (scannedData.value) {
        router.visit(`/qr-scanner/input-meteran/${scannedData.value.pelanggan.id}`);
    }
};

const resetScanner = () => {
    scannedData.value = null;
    manualIdPelanggan.value = '';
    showManualInput.value = false;
    cameraError.value = '';
    startCamera();
};

const retryCamera = async () => {
    cameraError.value = '';
    requestCameraPermission();
};

const reloadPage = () => {
    window.location.reload();
};

const backToOptions = () => {
    stopCamera();
    showManualInput.value = false;
    cameraError.value = '';
};

const triggerFileInput = () => {
    cameraError.value = '';
    fileInput.value?.click();
};

const handleImageUpload = async (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    loading.value = true;
    loadingMessage.value = 'Membaca QR code dari gambar...';
    cameraError.value = '';

    let objectUrl = null;
    let decodedQr = null;

    try {
        const img = new Image();
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });

        objectUrl = URL.createObjectURL(file);
        await new Promise((resolve, reject) => {
            img.onload = resolve;
            img.onerror = reject;
            img.src = objectUrl;
        });

        // Batasi resolusi maksimum agar decode jsQR cepat & hemat memori di HP
        const maxSide = 1400;
        const scale = Math.min(1, maxSide / Math.max(img.width, img.height));
        canvas.width = Math.max(1, Math.round(img.width * scale));
        canvas.height = Math.max(1, Math.round(img.height * scale));

        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);

        const code = jsQR(imageData.data, imageData.width, imageData.height, {
            inversionAttempts: 'attemptBoth',
        });

        if (code && code.data) {
            decodedQr = code.data;
        } else {
            cameraError.value = 'Tidak dapat mendeteksi QR code pada gambar. Pastikan foto jelas dan QR code terlihat utuh.';
        }
    } catch (error) {
        console.error('Image upload error:', error);
        cameraError.value = 'Gagal memproses gambar. Silakan coba lagi dengan foto yang lebih jelas.';
    } finally {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }
        loading.value = false;
        if (fileInput.value) {
            fileInput.value.value = '';
        }
    }

    // Panggil processQRCode SETELAH loading.value = false agar tidak terblokir guard loading
    if (decodedQr) {
        await processQRCode(decodedQr, { source: 'upload' });
    }
};

const formatBulan = (bulan) => {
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
};
</script>

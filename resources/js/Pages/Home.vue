<template>
    <AppLayout>
        <!-- Hero Section with Background Video -->
        <div id="cek-tagihan" class="relative min-h-[82vh] flex items-center justify-center overflow-hidden">
            <!-- Background Video -->
            <div class="absolute inset-0 z-0">
                <video 
                    autoplay 
                    loop 
                    muted 
                    playsinline 
                    aria-hidden="true"
                    class="w-full h-full object-cover"
                >
                    <source src="/images/video1.mp4" type="video/mp4">
                </video>
                <div class="absolute inset-0 bg-gradient-to-b from-blue-950/85 via-blue-900/65 to-white"></div>
            </div>

            <!-- Hero Content -->
            <div class="relative z-10 pt-20 pb-28 md:pb-32">
                <!-- Title & Description -->
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center mb-10">
                    <h1 class="text-4xl sm:text-5xl md:text-6xl font-bold text-white mb-5 tracking-tight text-shadow-lg">
                        KP-SPAMS
                        <span class="block sm:inline text-blue-200 mt-1 sm:mt-0">DAMAR WULAN</span>
                    </h1>
                    <p class="text-lg md:text-2xl text-blue-50 max-w-3xl mx-auto font-normal text-shadow">
                        Mewujudkan akses air bersih yang berkelanjutan untuk kesehatan dan kesejahteraan masyarakat Desa Ciwuni.
                    </p>
                </div>
                
                <!-- Search Box -->
                <div class="px-4">
                    <div style="max-width: 540px; margin: 0 auto;">
                        <div class="glass-card rounded-2xl p-6 md:p-8">
                    <div class="text-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-900 mb-2">Cek Data Pelanggan</h2>
                        <p class="text-gray-600 text-sm">Masukkan ID Pelanggan Anda untuk melihat tagihan dan riwayat pemakaian</p>
                    </div>

                    <form @submit.prevent="cekPelanggan" class="space-y-4">
                        <div class="relative">
                            <label for="id_pelanggan" class="sr-only">ID Pelanggan</label>
                            <input
                                type="text"
                                id="id_pelanggan"
                                v-model="form.id_pelanggan"
                                placeholder="Contoh: PLG001"
                                class="w-full pl-12 pr-4 py-4 bg-white border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-600 focus:border-blue-600 transition text-lg placeholder:text-gray-500"
                                required
                            />
                            <div class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 pointer-events-none" aria-hidden="true">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                        </div>
                        
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="min-h-[48px] w-full py-3.5 bg-blue-700 hover:bg-blue-800 active:bg-blue-900 text-white rounded-xl font-bold text-lg shadow-sm transition disabled:opacity-70 flex justify-center items-center gap-2"
                        >
                            <span v-if="!form.processing">Cek Tagihan Saya</span>
                            <span v-else class="flex items-center gap-2">
                                <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Sedang Memproses...
                            </span>
                        </button>

                        <p v-if="error" role="alert" class="text-red-700 text-sm font-medium bg-red-50 p-3 rounded-lg border border-red-200 flex items-center gap-2">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            {{ error }}
                        </p>
                    </form>
                    </div>
                    </div>
                </div>
            </div>
            
            <!-- Ringkasan Data Pelanggan (dari database) -->
            <div class="absolute bottom-0 w-full bg-blue-950/75 border-t border-white/15 py-5 hidden md:block">
                 <div class="max-w-7xl mx-auto px-6 grid grid-cols-3 gap-8 text-white text-center">
                    <div>
                        <div class="text-3xl font-bold">{{ stats.totalPelanggan }}</div>
                        <div class="text-sm text-blue-100">Total Pelanggan</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold">{{ stats.pelangganAktif }}</div>
                        <div class="text-sm text-blue-100">Pelanggan Aktif</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold">{{ stats.cakupanArea }}</div>
                        <div class="text-sm text-blue-100">Cakupan Area</div>
                    </div>
                 </div>
            </div>
        </div>

        <!-- Result Section (Conditional) -->
        <section v-if="pelanggan" id="result" class="py-12 bg-gray-50 scroll-mt-20">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-gray-100">
                    <div class="bg-gradient-to-r from-blue-800 to-blue-700 text-white px-8 py-6 flex justify-between items-center">
                        <h3 class="text-2xl font-bold flex items-center gap-3">
                            <svg class="w-8 h-8 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                            Informasi Pelanggan
                        </h3>
                        <div class="flex items-center gap-3">
                            <span class="px-4 py-1 bg-white/20 rounded-full text-sm font-medium backdrop-blur-sm">
                                {{ pelanggan.id_pelanggan }}
                            </span>
                            <a :href="`/download-pdf/${pelanggan.id_pelanggan}`" target="_blank" class="px-3 py-1 bg-white/20 hover:bg-white/30 rounded-full text-sm font-medium backdrop-blur-sm transition flex items-center gap-1" title="Unduh Bukti PDF">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                PDF
                            </a>
                            <a v-if="$page.props.auth?.user" :href="`/pelanggan/${pelanggan.id}/download-qr`" target="_blank" class="px-3 py-1 bg-white/20 hover:bg-white/30 rounded-full text-sm font-medium backdrop-blur-sm transition flex items-center gap-1" title="Unduh QR Code">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4h-4v-2h-2v4h6v-2h2v-2zm-6 8h2v2h-2v-2zm-2-2h2v2h-2v-2zm-2 2h2v2H2v-2zm2-2h2v2H4v-2zm2 2h2v2H6v-2zm2 2h2v2H8v-2zm-2-4h2v2H6v-2zm-2-2h2v2H4v-2zm4-2v2H6v-2h2zm-2-2h2v2H6v-2zm4 2v2H8v-2h2zm-2-2h2v2H8v-2zm2-2h2v2h-2V4zm2 2v2h-2v-2h2zm-2-2v2h-2V4h2zm2 2v2h-2V6h2z"></path></svg>
                                QR
                            </a>
                        </div>
                    </div>
                    
                    <div class="p-8 space-y-8">
                        <!-- Profile Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div class="space-y-1">
                                <span class="text-xs font-semibold text-gray-600 uppercase tracking-wider block">Nama Pelanggan</span>
                                <p class="text-xl font-bold text-gray-900">{{ pelanggan.nama_pelanggan }}</p>
                            </div>
                            
                            <div class="space-y-1">
                                <span class="text-xs font-semibold text-gray-600 uppercase tracking-wider block">Lokasi</span>
                                <p class="text-lg font-medium text-gray-800">
                                    {{ pelanggan.rt ? `RT ${pelanggan.rt}` : '' }}
                                    {{ pelanggan.rt && pelanggan.rw ? '/' : '' }}
                                    {{ pelanggan.rw ? `RW ${pelanggan.rw}` : '' }}
                                </p>
                            </div>
                            
                            <div class="space-y-1">
                                <span class="text-xs font-semibold text-gray-600 uppercase tracking-wider block">Status Langganan</span>
                                <div>
                                    <span v-if="pelanggan.status_aktif" class="inline-flex items-center px-3.5 py-1 rounded-full text-sm font-semibold bg-blue-50 text-blue-800 border border-blue-200">
                                        <span class="w-2 h-2 rounded-full bg-blue-600 mr-2" aria-hidden="true"></span> Aktif
                                    </span>
                                    <span v-else class="inline-flex items-center px-3.5 py-1 rounded-full text-sm font-semibold bg-red-50 text-red-800 border border-red-200">
                                        <span class="w-2 h-2 rounded-full bg-red-600 mr-2" aria-hidden="true"></span> Nonaktif
                                    </span>
                                </div>
                            </div>
                            
                            <div class="space-y-1">
                                <span class="text-xs font-semibold text-gray-600 uppercase tracking-wider block">Kategori Tarif</span>
                                <div class="flex items-center gap-2">
                                    <span v-if="pelanggan.kategori === 'sosial'" class="text-blue-800 font-semibold bg-blue-50 border border-blue-200 px-3 py-1 rounded-lg text-sm">Sosial (Gratis)</span>
                                    <span v-else class="text-gray-800 font-semibold bg-gray-100 border border-gray-200 px-3 py-1 rounded-lg text-sm">Umum</span>
                                </div>
                            </div>
                        </div>

                        <!-- Tagihan Section -->
                        <div v-if="pelanggan.tagihan_bulan_ini" class="bg-gray-50 rounded-xl p-6 border border-gray-100 shadow-inner">
                            <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                Tagihan {{ pelanggan.tagihan_bulan_ini }}
                            </h4>
                            
                            <!-- Info Kategori Sosial -->
                            <div v-if="pelanggan.kategori === 'sosial'" class="mb-4 bg-purple-50 border border-purple-200 rounded-lg p-4 flex items-start gap-3">
                                <svg class="w-6 h-6 text-purple-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span class="text-purple-800 font-medium text-sm leading-relaxed">Pelanggan Kategori Sosial dibebaskan dari biaya tagihan bulanan. Tetap gunakan air dengan bijak.</span>
                            </div>
                            
                            <div class="flex flex-col md:flex-row justify-between items-center gap-6 bg-white p-6 rounded-lg border border-gray-200 shadow-sm">
                                <div class="text-center md:text-left">
                                    <p class="text-sm text-gray-500 mb-1">Total Tagihan</p>
                                    <p class="text-3xl font-bold text-gray-900 tracking-tight">{{ formatRupiah(pelanggan.jumlah_bayar) }}</p>
                                </div>
                                
                                <div>
                                    <span v-if="pelanggan.status_bayar === 'Lunas'" class="inline-flex items-center px-6 py-2 rounded-full text-base font-bold bg-blue-100 text-blue-700 border border-blue-200 shadow-sm">
                                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg> Lunas
                                    </span>
                                    <span v-else class="inline-flex items-center px-5 py-2 rounded-full text-base font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Belum Dibayar
                                    </span>
                                </div>
                            </div>
                            
                             <div v-if="pelanggan.status_bayar === 'Lunas'" class="mt-4 text-center text-sm text-gray-500">
                                Dibayar pada: <span class="font-semibold text-gray-700">{{ pelanggan.tanggal_bayar }}</span>
                            </div>

                            <!-- Info Cicilan (jika ada) -->
                            <InfoCicilan
                                v-if="pelanggan.tagihan_bulan_ini"
                                :total-tagihan="pelanggan.jumlah_bayar || 0"
                                :jumlah-terbayar="pelanggan.jumlah_terbayar || 0"
                                :status-bayar="pelanggan.status_bayar"
                                class="mt-4"
                            />

                            <!-- Tombol Konfirmasi Pembayaran untuk yang Belum Bayar -->
                            <div v-if="pelanggan.status_bayar !== 'Lunas' && pelanggan.kategori !== 'sosial'" class="mt-6 space-y-3">
                                <!-- Tombol Bayar Sekarang (Primary Action) -->
                                <a 
                                    :href="`/pembayaran/${pelanggan.id_pelanggan}`"
                                    class="flex items-center justify-center gap-3 px-8 py-5 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl font-bold shadow-lg hover:shadow-xl transition-all duration-300 group text-lg"
                                >
                                    <svg class="w-7 h-7 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                    <span>Bayar Sekarang</span>
                                </a>

                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                    <h5 class="font-bold text-blue-900 mb-2 flex items-center gap-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        Cara Pembayaran
                                    </h5>
                                    <p v-if="paymentSettings.payment_instructions" class="text-sm text-blue-800 mb-2">{{ paymentSettings.payment_instructions }}</p>
                                    <ol class="text-sm text-blue-800 space-y-2 ml-7 list-decimal">
                                        <li>Klik tombol <strong>"Bayar Sekarang"</strong> di atas</li>
                                        <li v-if="paymentSettings.qris_enabled">Scan QRIS atau transfer ke rekening</li>
                                        <li v-else-if="paymentSettings.bank_transfer_enabled">Transfer ke rekening KP-SPAMS</li>
                                        <li v-else>Bayar langsung ke petugas</li>
                                        <li>Simpan bukti pembayaran</li>
                                        <li>Konfirmasi via WhatsApp dengan mengirim bukti</li>
                                    </ol>
                                </div>
                            </div>
                        </div>

                        <!-- Detail Pembayaran Terakhir (Jika ada pembayaran bulan ini) -->
                        <div v-if="pelanggan.pembayaran_terakhir && pelanggan.pembayaran_terakhir.length > 0" class="bg-blue-50 rounded-xl p-6 border border-blue-100">
                            <h4 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                Pembayaran Terakhir (Bulan Ini)
                            </h4>
                            <div class="space-y-3">
                                <div v-for="(item, idx) in pelanggan.pembayaran_terakhir" :key="idx" class="flex justify-between items-center bg-white p-3 rounded-lg border border-blue-200">
                                    <div>
                                        <div class="font-bold text-gray-800">{{ item.bulan }}</div>
                                        <div class="text-xs text-gray-500">Dibayar tgl: {{ item.tanggal_bayar }}</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-bold text-blue-700">{{ formatRupiah(item.jumlah_bayar) }}</div>
                                        <span v-if="item.is_tunggakan" class="text-[10px] font-bold uppercase tracking-wider text-white bg-yellow-500 px-2 py-0.5 rounded-full">Tunggakan</span>
                                        <span v-else class="text-[10px] font-bold uppercase tracking-wider text-white bg-blue-500 px-2 py-0.5 rounded-full">Tagihan</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Daftar Tunggakan (Jika ada) -->
                        <div v-if="pelanggan.tunggakan && pelanggan.tunggakan.length > 0" class="bg-red-50 rounded-xl p-6 border border-red-100">
                            <h4 class="text-lg font-bold text-red-800 mb-4 flex items-center gap-2">
                                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                Tunggakan Belum Dibayar
                            </h4>
                            <div class="space-y-2">
                                <div v-for="(item, idx) in pelanggan.tunggakan" :key="idx" class="flex justify-between items-center bg-white p-3 rounded-lg border border-red-200">
                                    <div class="font-medium text-gray-700">{{ item.bulan }}</div>
                                    <span class="text-xs font-bold text-red-600 bg-red-100 px-2 py-1 rounded-full">{{ item.status }}</span>
                                </div>
                            </div>
                            <p class="text-xs text-red-600 mt-3 italic">* Mohon segera lakukan pembayaran untuk menghindari pemutusan sementara.</p>
                        </div>

                        <!-- Riwayat Table -->
                        <div v-if="pelanggan.riwayat && pelanggan.riwayat.length > 0" class="pt-4 mt-6">
                            <h4 class="text-lg font-bold text-gray-800 mb-4">Riwayat Pemakaian</h4>
                            <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 rounded-lg">
                                <table class="min-w-full divide-y divide-gray-300">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-xs font-bold uppercase tracking-wide text-gray-500 sm:pl-6">Bulan</th>
                                            <th scope="col" class="px-3 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-gray-500">Pemakaian</th>
                                            <th scope="col" class="px-3 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-gray-500">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        <tr v-for="(item, index) in pelanggan.riwayat" :key="index" class="hover:bg-gray-50">
                                            <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">{{ item.bulan }}</td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ item.kubik }} m³</td>
                                            <td class="whitespace-nowrap px-3 py-4 text-sm font-semibold text-gray-900">{{ formatRupiah(item.rupiah) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- About Section with Image -->
        <section class="py-16 md:py-24 bg-white overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col md:flex-row items-center gap-12 lg:gap-16">
                    <div class="w-full md:w-1/2 animate-on-scroll">
                        <div class="grid grid-cols-1 gap-4 justify-items-center">
                            <img 
                                src="/images/tentangprogram1.jpeg" 
                                alt="Dokumentasi kegiatan masyarakat KP-SPAMS Damar Wulan" 
                                width="560"
                                height="320"
                                loading="lazy"
                                class="rounded-2xl shadow-md h-64 w-full object-cover"
                            />
                            <img 
                                src="/images/tentangprogram2.jpeg" 
                                alt="Infrastruktur penyediaan air bersih KP-SPAMS Damar Wulan" 
                                width="560"
                                height="320"
                                loading="lazy"
                                class="rounded-2xl shadow-md h-64 w-full object-cover"
                            />
                        </div>
                    </div>
                    
                    <div class="w-full md:w-1/2 animate-on-scroll">
                        <p class="text-blue-700 font-semibold text-sm mb-2">Tentang Program</p>
                        <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-6 leading-tight">
                            Bersama Membangun <br/>
                            <span class="text-blue-700">Sanitasi & Air Bersih</span>
                        </h2>
                        <p class="text-gray-700 mb-6 text-base md:text-lg leading-relaxed">
                            KP-SPAMS (Kelompok Pengelola Sistem Penyediaan Air Minum dan Sanitasi) adalah program pengelola air minum dan sanitasi perdesaan yang dijalankan bersama masyarakat Desa Ciwuni.
                        </p>
                        
                        <div class="space-y-4">
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-blue-50 text-blue-700">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <h3 class="text-lg font-bold text-gray-900">Pengelolaan Berbasis Masyarakat</h3>
                                    <p class="text-gray-600 text-sm">Dikelola langsung oleh pengurus dan petugas lapangan desa untuk melayani warga.</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <div class="flex items-center justify-center w-10 h-10 rounded-lg bg-blue-50 text-blue-700">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <h3 class="text-lg font-bold text-gray-900">Pencatatan & Tagihan Transparan</h3>
                                    <p class="text-gray-600 text-sm">Pemakaian dicatat per meter kubik dan riwayat tagihan dapat dicek langsung secara online.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Panduan Layanan Section -->
        <section id="panduan-layanan" class="py-16 bg-gray-50 scroll-mt-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12">
                    <h2 class="text-3xl font-bold text-gray-900">Panduan Layanan</h2>
                    <p class="mt-3 text-gray-600 max-w-2xl mx-auto">Langkah pendaftaran sambungan baru dan pelaporan kendala air bersih di KP-SPAMS Damar Wulan.</p>
                </div>

                <div class="grid md:grid-cols-2 gap-8 items-start">
                    <!-- Card Cara Daftar -->
                    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-200 shadow-sm animate-on-scroll">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-11 h-11 bg-blue-700 rounded-xl flex items-center justify-center text-white shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                            </div>
                            <h3 class="text-xl sm:text-2xl font-bold text-gray-900">Cara Daftar Pasang Baru</h3>
                        </div>

                        <ol class="space-y-5">
                            <li class="flex gap-4">
                                <span class="flex-shrink-0 w-8 h-8 rounded-full bg-blue-100 text-blue-800 font-bold flex items-center justify-center text-sm">1</span>
                                <div>
                                    <h4 class="font-bold text-gray-900">Siapkan Berkas</h4>
                                    <p class="text-gray-600 text-sm mt-1">Siapkan fotokopi KTP dan Kartu Keluarga (KK).</p>
                                </div>
                            </li>
                            <li class="flex gap-4">
                                <span class="flex-shrink-0 w-8 h-8 rounded-full bg-blue-100 text-blue-800 font-bold flex items-center justify-center text-sm">2</span>
                                <div>
                                    <h4 class="font-bold text-gray-900">Hubungi Admin</h4>
                                    <p class="text-gray-600 text-sm mt-1">Kirim pesan WhatsApp ke Admin KP-SPAMS untuk formulir pendaftaran.</p>
                                </div>
                            </li>
                            <li class="flex gap-4">
                                <span class="flex-shrink-0 w-8 h-8 rounded-full bg-blue-100 text-blue-800 font-bold flex items-center justify-center text-sm">3</span>
                                <div>
                                    <h4 class="font-bold text-gray-900">Verifikasi Lapangan</h4>
                                    <p class="text-gray-600 text-sm mt-1">Tim teknis akan survei lokasi untuk menentukan jalur pipa.</p>
                                </div>
                            </li>
                            <li class="flex gap-4">
                                <span class="flex-shrink-0 w-8 h-8 rounded-full bg-blue-100 text-blue-800 font-bold flex items-center justify-center text-sm">4</span>
                                <div>
                                    <h4 class="font-bold text-gray-900">Pemasangan & Aktivasi</h4>
                                    <p class="text-gray-600 text-sm mt-1">Pembayaran administrasi dan pemasangan meteran air siap pakai.</p>
                                </div>
                            </li>
                        </ol>
                    </div>

                    <!-- Card Cara Lapor -->
                    <div id="lapor-gangguan" class="bg-white rounded-2xl p-6 sm:p-8 border border-gray-200 shadow-sm scroll-mt-24">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-11 h-11 bg-red-600 rounded-xl flex items-center justify-center text-white shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            </div>
                            <h3 class="text-xl sm:text-2xl font-bold text-gray-900">Cara Pelaporan Gangguan</h3>
                        </div>

                        <ol class="space-y-5">
                            <li class="flex gap-4">
                                <span class="flex-shrink-0 w-8 h-8 rounded-full bg-red-100 text-red-800 font-bold flex items-center justify-center text-sm">1</span>
                                <div>
                                    <h4 class="font-bold text-gray-900">Siapkan ID Pelanggan</h4>
                                    <p class="text-gray-600 text-sm mt-1">Cek ID Pelanggan Anda pada struk pembayaran terakhir.</p>
                                </div>
                            </li>
                            <li class="flex gap-4">
                                <span class="flex-shrink-0 w-8 h-8 rounded-full bg-red-100 text-red-800 font-bold flex items-center justify-center text-sm">2</span>
                                <div>
                                    <h4 class="font-bold text-gray-900">Foto Kendala</h4>
                                    <p class="text-gray-600 text-sm mt-1">Ambil foto kerusakan (pipa bocor, meteran macet, dll).</p>
                                </div>
                            </li>
                            <li class="flex gap-4">
                                <span class="flex-shrink-0 w-8 h-8 rounded-full bg-red-100 text-red-800 font-bold flex items-center justify-center text-sm">3</span>
                                <div>
                                    <h4 class="font-bold text-gray-900">Kirim Laporan</h4>
                                    <p class="text-gray-600 text-sm mt-1">Kirim detail dan foto ke WhatsApp Admin KP-SPAMS.</p>
                                </div>
                            </li>
                            <li class="flex gap-4">
                                <span class="flex-shrink-0 w-8 h-8 rounded-full bg-red-100 text-red-800 font-bold flex items-center justify-center text-sm">4</span>
                                <div>
                                    <h4 class="font-bold text-gray-900">Penanganan Teknisi</h4>
                                    <p class="text-gray-600 text-sm mt-1">Tim kami akan segera datang melakukan perbaikan.</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Info Tarif & Biaya Section -->
        <section id="info-tarif" class="py-16 md:py-20 bg-white scroll-mt-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12 animate-on-scroll">
                    <h2 class="text-3xl font-bold text-gray-900 mb-3">Informasi Tarif & Biaya</h2>
                    <p class="text-gray-600 max-w-2xl mx-auto">Struktur biaya layanan air bersih KP-SPAMS Damar Wulan</p>
                </div>

                <!-- Tarif Cards -->
                <div v-if="tarifLoading" class="grid md:grid-cols-3 gap-6" aria-live="polite">
                    <div v-for="n in 3" :key="n" class="bg-gray-50 rounded-xl p-6 border border-gray-200">
                        <div class="h-6 bg-gray-200 rounded w-1/3 mb-3"></div>
                        <div class="h-6 bg-gray-200 rounded w-3/4 mb-2"></div>
                        <div class="h-10 bg-gray-200 rounded mt-4"></div>
                    </div>
                </div>

                <div v-else-if="tarifError" role="alert" class="max-w-xl mx-auto bg-amber-50 border border-amber-300 text-amber-900 rounded-xl p-4 text-center text-sm">
                    {{ tarifError }}
                </div>

                <div v-else-if="tarifs.length > 0" class="grid md:grid-cols-3 gap-6 animate-on-scroll">
                    <div
                        v-for="tarif in tarifs"
                        :key="tarif.id"
                        class="bg-white rounded-xl p-6 border border-gray-200 hover:border-blue-300 transition"
                    >
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <span class="text-xs px-2.5 py-1 rounded-md bg-blue-50 text-blue-800 font-semibold border border-blue-200">{{ tarif.kategori }}</span>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">{{ tarif.judul }}</h3>
                        <p v-if="tarif.deskripsi" class="text-sm text-gray-600 mb-4">{{ tarif.deskripsi }}</p>
                        <div class="bg-gray-50 rounded-lg p-3.5 border border-gray-200">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-2xl font-bold text-blue-700">{{ formatRupiah(tarif.harga) }}</span>
                                <span class="text-gray-600 text-sm">/ {{ tarif.satuan }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="max-w-xl mx-auto bg-gray-50 border border-gray-200 rounded-xl p-6 text-center text-sm text-gray-600">
                    Data tarif belum diatur oleh pengelola. Hubungi admin KP-SPAMS untuk informasi tarif terbaru.
                </div>
            </div>
        </section>

        <!-- Landing Page Sections (Dynamic Content) -->
        <VisiMisiSection />
        <LayananSection />
        <SejarahSection />
        <GaleriSection />
        <BeritaSection />
        <TestimoniSection />

        <!-- FAQ Section (Dinamis dari /api/faqs dengan fallback sesuai tarif kubik) -->
        <section id="faq" class="py-16 md:py-20 bg-white scroll-mt-20">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12 animate-on-scroll">
                    <h2 class="text-3xl font-bold text-gray-900 mb-3">Pertanyaan Umum (FAQ)</h2>
                    <p class="text-gray-600">Jawaban cepat untuk pertanyaan yang sering diajukan pelanggan</p>
                </div>

                <div v-if="faqLoading" class="space-y-3 text-center text-sm text-gray-600" aria-live="polite">
                    Memuat daftar pertanyaan...
                </div>

                <div v-else class="space-y-4">
                    <details
                        v-for="faq in displayFaqs"
                        :key="faq.id"
                        class="group bg-gray-50 rounded-xl p-5 sm:p-6 border border-gray-200 hover:border-blue-300 transition"
                    >
                        <summary class="flex justify-between items-center gap-4 font-bold text-gray-900 text-base sm:text-lg list-none">
                            <span>{{ faq.pertanyaan }}</span>
                            <svg class="w-5 h-5 text-gray-600 group-open:rotate-180 transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </summary>
                        <p class="mt-3 text-gray-700 leading-relaxed text-sm sm:text-base">{{ faq.jawaban }}</p>
                    </details>
                </div>
            </div>
        </section>

        <!-- CTA Section -->
        <section id="kontak" class="bg-blue-900 text-white py-16 scroll-mt-20">
             <div class="max-w-4xl mx-auto text-center px-4">
                 <h2 class="text-3xl font-bold mb-4">Butuh Bantuan atau Informasi Lebih Lanjut?</h2>
                 <p class="text-blue-100 mb-8 text-base sm:text-lg">Hubungi tim pengelola kami jika Anda mengalami gangguan layanan atau memiliki pertanyaan seputar pendaftaran pelanggan baru.</p>
                 <div class="flex flex-col sm:flex-row justify-center gap-4">
                     <a 
                         href="https://wa.me/6285228357400?text=Halo%20Admin%20KP-SPAMS,%20saya%20ingin%20bertanya%20seputar%20pendaftaran%20dan%20pelaporan%20layanan."
                         target="_blank"
                         rel="noopener noreferrer"
                         class="min-h-[44px] px-8 py-3 bg-white text-blue-900 rounded-lg font-bold hover:bg-gray-100 transition flex items-center justify-center gap-2"
                     >
                         <svg class="w-5 h-5 text-blue-700" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.008-.57-.008-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                         <span>Hubungi WhatsApp</span>
                     </a>
                     <a
                         href="#lokasi-kantor"
                         class="min-h-[44px] px-8 py-3 border-2 border-blue-200 text-white rounded-lg font-bold hover:bg-blue-800 transition inline-flex items-center justify-center"
                     >
                         Lihat Lokasi Kantor
                     </a>
                 </div>
             </div>
        </section>

        <!-- Developer Credit Section -->
        <section class="py-12 bg-white border-t border-gray-200">
            <div class="max-w-4xl mx-auto px-4 text-center">
                <p class="text-sm font-semibold text-gray-600 uppercase tracking-wider mb-6">Dikembangkan Oleh</p>
                <div class="flex flex-col md:flex-row items-center justify-center gap-8">
                    <!-- Profile Photo -->
                    <div class="relative mb-4 md:mb-0">
                        <img 
                            src="/images/saya.png" 
                            alt="Mukhammad Alfaen Fadillah" 
                            width="176"
                            height="176"
                            loading="lazy"
                            class="w-44 h-44 rounded-full border-4 border-blue-100 shadow-md object-cover"
                        />
                    </div>
                    
                    <!-- Text Info -->
                    <div class="text-center md:text-left">
                        <h3 class="text-2xl font-bold text-gray-900">Mukhammad Alfaen Fadillah</h3>
                        <p class="text-blue-700 font-medium mb-2">Mahasiswa KKN Universitas Jenderal Soedirman (UNSOED)</p>
                        <p class="text-gray-600 text-sm leading-relaxed max-w-lg">
                            Website ini dikembangkan sebagai bentuk pengabdian masyarakat bekerja sama dengan 
                            <span class="font-semibold text-gray-800">Unit KP-SPAMS Desa Ciwuni</span>, 
                            untuk mempermudah digitalisasi layanan air bersih desa.
                        </p>
                    </div>
                </div>

                <!-- Team KKN Photo Section -->
                <div class="mt-12 pt-10 border-t border-gray-200">
                    <div class="flex flex-col items-center gap-6">
                        <img 
                            src="/images/team.png" 
                            alt="Tim KKN UNSOED Desa Ciwuni" 
                            width="768"
                            height="432"
                            loading="lazy"
                            class="w-full max-w-3xl h-auto rounded-xl shadow-md object-cover"
                        />
                        
                        <div class="text-center max-w-2xl">
                            <h4 class="text-xl font-bold text-gray-900 mb-2">Dibantu oleh Rekan-Rekan Pengembang</h4>
                            <p class="text-gray-600 text-sm leading-relaxed">
                                Terima kasih kepada seluruh anggota <span class="font-semibold text-gray-800">Tim KKN UNSOED Desa Ciwuni</span> 
                                yang telah memberikan dukungan dan masukan dalam pengembangan sistem informasi KP-SPAMS ini.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Peta Lokasi Kantor Section -->
        <section id="lokasi-kantor" class="py-16 md:py-20 bg-gray-50 scroll-mt-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-10">
                    <h2 class="text-3xl font-bold text-gray-900 mb-3">Lokasi Kantor KP-SPAMS</h2>
                    <p class="text-gray-600 max-w-2xl mx-auto">Kunjungi kantor kami untuk informasi lebih lanjut atau pengaduan</p>
                </div>

                <div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-200">
                    <!-- Google Maps Embed -->
                    <div class="w-full h-[460px] bg-gray-100">
                        <iframe 
                            title="Peta Lokasi Kantor KP-SPAMS Damar Wulan"
                            src="https://www.google.com/maps/embed?pb=!1m17!1m12!1m3!1d3953.6!2d109.081529!3d-7.603492!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m2!1m1!2zN8KwMzYnMTIuNiJTIDEwOcKwMDQnNTMuNSJF!5e0!3m2!1sid!2sid!4v1707307890123!5m2!1sid!2sid"
                            width="100%" 
                            height="460" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade"
                            class="w-full h-full"
                        ></iframe>
                    </div>

                    <!-- Info Kantor -->
                    <div class="p-6 bg-white border-t border-gray-200">
                        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 bg-red-50 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                </div>
                                <div>
                                    <p class="font-bold text-gray-900 text-lg">Kantor KP-SPAMS DAMAR WULAN</p>
                                    <p class="text-sm text-gray-600 mt-1">Desa Ciwuni, Kec. Kesugihan</p>
                                    <p class="text-sm text-gray-600">Kab. Cilacap, Jawa Tengah</p>
                                </div>
                            </div>
                            <a 
                                href="https://maps.app.goo.gl/dCMnJs3RFM7WJAjh7" 
                                target="_blank"
                                rel="noopener noreferrer"
                                class="min-h-[44px] inline-flex items-center gap-2 px-6 py-3 bg-blue-700 hover:bg-blue-800 text-white rounded-lg font-semibold transition whitespace-nowrap"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                Buka di Google Maps
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Partner/Dukungan Logos -->
                <div class="mt-12">
                    <h3 class="text-center text-2xl font-bold text-gray-900 mb-8">Didukung Oleh</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 items-center">
                        <div class="flex items-center justify-center p-5 bg-white rounded-xl border border-gray-200">
                            <img 
                                src="/images/logo_partner1.png" 
                                alt="Logo mitra KP-SPAMS 1" 
                                width="160"
                                height="80"
                                loading="lazy"
                                class="max-h-20 w-auto object-contain"
                            >
                        </div>
                        <div class="flex items-center justify-center p-5 bg-white rounded-xl border border-gray-200">
                            <img 
                                src="/images/logo_partner2.png" 
                                alt="Logo mitra KP-SPAMS 2" 
                                width="160"
                                height="80"
                                loading="lazy"
                                class="max-h-20 w-auto object-contain"
                            >
                        </div>
                        <div class="flex items-center justify-center p-5 bg-white rounded-xl border border-gray-200">
                            <img 
                                src="/images/logo_partner3.png" 
                                alt="Logo mitra KP-SPAMS 3" 
                                width="160"
                                height="80"
                                loading="lazy"
                                class="max-h-20 w-auto object-contain"
                            >
                        </div>
                        <div class="flex items-center justify-center p-5 bg-white rounded-xl border border-gray-200">
                            <img 
                                src="/images/logo_partner4.png" 
                                alt="Logo mitra KP-SPAMS 4" 
                                width="160"
                                height="80"
                                loading="lazy"
                                class="max-h-20 w-auto object-contain"
                            >
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Floating WhatsApp Button -->
        <a 
            href="https://wa.me/6285228357400?text=Halo%20Admin%20KP-SPAMS,%20saya%20ingin%20bertanya%20seputar%20pendaftaran%20dan%20pelaporan%20layanan."
            target="_blank"
            rel="noopener noreferrer"
            class="fixed bottom-6 right-6 z-50 bg-[#15803d] hover:bg-[#166534] text-white p-3.5 rounded-full shadow-lg transition flex items-center justify-center min-w-[52px] min-h-[52px]"
            aria-label="Chat WhatsApp Admin KP-SPAMS"
        >
            <svg class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.008-.57-.008-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
        </a>

        <!-- Footer -->
        <footer class="bg-gray-900 text-white py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid md:grid-cols-4 gap-8">
                    <!-- Tentang -->
                    <div>
                        <h3 class="text-xl font-bold mb-4">KP-SPAMS Damar Wulan</h3>
                        <p class="text-gray-300 text-sm leading-relaxed mb-4">
                            Menyediakan layanan air bersih untuk masyarakat Desa Ciwuni, Kec. Kesugihan, Kab. Cilacap.
                        </p>
                    </div>

                    <!-- Kontak -->
                    <div>
                        <h4 class="text-lg font-bold mb-4">Hubungi Kami</h4>
                        <div class="space-y-3 text-sm text-gray-300">
                            <div class="flex items-start gap-3">
                                <svg class="w-5 h-5 text-blue-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                <span>Jalan Raya Pasar Jagang No. 15<br>RT 05 RW 03 Desa Ciwuni<br>Kec. Kesugihan, Kab. Cilacap</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                <a href="tel:085228357400" class="hover:text-white transition">085228357400</a>
                            </div>
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                <a href="mailto:Kpspamsdamarwulan@gmail.com" class="hover:text-white transition">Kpspamsdamarwulan@gmail.com</a>
                            </div>
                        </div>
                    </div>

                    <!-- Jam Operasional -->
                    <div>
                        <h4 class="text-lg font-bold mb-4">Jam Operasional</h4>
                        <div class="space-y-2 text-sm text-gray-300">
                            <div class="flex justify-between">
                                <span>Senin - Jumat</span>
                                <span class="text-blue-300 font-medium">08.00 - 15.00</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Sabtu</span>
                                <span class="text-blue-300 font-medium">08.00 - 12.00</span>
                            </div>
                            <div class="flex justify-between">
                                <span>Minggu</span>
                                <span class="text-blue-300 font-medium">08.00 - 12.00</span>
                            </div>
                        </div>
                        <div class="mt-4 p-3 bg-gray-800 rounded-lg text-xs">
                            <p class="text-white font-semibold">Pengaduan Gangguan</p>
                            <p class="text-gray-300 mt-1">Untuk kendala mendesak hubungi WhatsApp admin.</p>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div>
                        <h4 class="text-lg font-bold mb-4">Tautan Cepat</h4>
                        <ul class="space-y-2 text-sm">
                            <li>
                                <a href="#panduan-layanan" class="text-gray-300 hover:text-white transition inline-flex items-center gap-2 py-1">
                                    Cara Pendaftaran
                                </a>
                            </li>
                            <li>
                                <a href="#cek-tagihan" class="text-gray-300 hover:text-white transition inline-flex items-center gap-2 py-1">
                                    Cek Tagihan
                                </a>
                            </li>
                            <li>
                                <a href="#lapor-gangguan" class="text-gray-300 hover:text-white transition inline-flex items-center gap-2 py-1">
                                    Lapor Gangguan
                                </a>
                            </li>
                            <li>
                                <a href="#info-tarif" class="text-gray-300 hover:text-white transition inline-flex items-center gap-2 py-1">
                                    Info Tarif
                                </a>
                            </li>
                            <li>
                                <a href="#lokasi-kantor" class="text-gray-300 hover:text-white transition inline-flex items-center gap-2 py-1">
                                    Lokasi Kantor
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Bottom Footer -->
                <div class="border-t border-gray-800 mt-8 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                    <p class="text-gray-300 text-sm text-center md:text-left">
                        © 2026 <span class="text-white font-semibold">KP-SPAMS Damar Wulan</span>.
                    </p>
                    <p class="text-sm text-gray-300">
                        Dikembangkan bersama <span class="text-white font-semibold">Tim KKN UNSOED Desa Ciwuni</span>
                    </p>
                </div>
            </div>
        </footer>
    </AppLayout>
</template>

<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import InfoCicilan from '@/Components/InfoCicilan.vue';
import VisiMisiSection from '@/Components/LandingPage/VisiMisiSection.vue';
import LayananSection from '@/Components/LandingPage/LayananSection.vue';
import SejarahSection from '@/Components/LandingPage/SejarahSection.vue';
import GaleriSection from '@/Components/LandingPage/GaleriSection.vue';
import BeritaSection from '@/Components/LandingPage/BeritaSection.vue';
import TestimoniSection from '@/Components/LandingPage/TestimoniSection.vue';
import { Link, router } from '@inertiajs/vue3';
import { ref, reactive, computed, onMounted } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            totalPelanggan: 0,
            pelangganAktif: 0,
            cakupanArea: '0 RT/RW',
        }),
    },
    pelanggan: Object,
    error: String,
    paymentSettings: {
        type: Object,
        default: () => ({
            qris_enabled: false,
            bank_transfer_enabled: true,
            qris_image: null,
            bank_name: 'BRI',
            account_number: '1234-5678-9012',
            account_name: 'KP-SPAMS Desa',
            payment_instructions: 'Transfer ke rekening atau scan QRIS',
        }),
    },
});

const form = reactive({
    id_pelanggan: '',
    processing: false,
});

const error = ref(props.error);
const pelanggan = ref(props.pelanggan);
const tarifs = ref([]);
const tarifLoading = ref(true);
const tarifError = ref('');
const faqs = ref([]);
const faqLoading = ref(true);

const fallbackFaqs = [
    {
        id: 'default-1',
        pertanyaan: 'Bagaimana cara menghitung tagihan bulanan?',
        jawaban: 'Tagihan dihitung dari selisih angka meteran air bulan ini dan bulan sebelumnya (m³) dikalikan tarif per m³ yang berlaku (dengan batas pemakaian minimal), ditambah biaya abunemen bulanan. Pelanggan kategori sosial dibebaskan dari biaya sesuai ketentuan desa.',
    },
    {
        id: 'default-2',
        pertanyaan: 'Apa yang harus dilakukan jika air tidak mengalir?',
        jawaban: 'Hubungi admin KP-SPAMS melalui WhatsApp dengan melampirkan ID Pelanggan dan foto kondisi meteran atau pipa agar tim teknis dapat menjadwalkan pengecekan.',
    },
    {
        id: 'default-3',
        pertanyaan: 'Bagaimana cara melakukan pembayaran tagihan?',
        jawaban: 'Pembayaran dapat dilakukan melalui petugas penarik di wilayah masing-masing, langsung di kantor KP-SPAMS pada jam operasional, atau melalui transfer/QRIS yang tersedia di halaman pembayaran.',
    },
    {
        id: 'default-4',
        pertanyaan: 'Bagaimana cara mendaftar sambungan baru?',
        jawaban: 'Siapkan fotokopi KTP dan KK, lalu hubungi admin KP-SPAMS via WhatsApp atau datang ke kantor untuk penjadwalan survei lapangan dan pemasangan meteran.',
    },
];

const displayFaqs = computed(() => (faqs.value.length > 0 ? faqs.value : fallbackFaqs));

const fetchTarifs = async () => {
    tarifLoading.value = true;
    tarifError.value = '';
    try {
        const response = await fetch('/api/informasi-tarif');
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        const data = await response.json();
        tarifs.value = Array.isArray(data) ? data : [];
    } catch (err) {
        tarifError.value = 'Gagal memuat informasi tarif. Silakan muat ulang halaman.';
    } finally {
        tarifLoading.value = false;
    }
};

const fetchFaqs = async () => {
    faqLoading.value = true;
    try {
        const response = await fetch('/api/faqs');
        if (response.ok) {
            const data = await response.json();
            if (Array.isArray(data)) {
                faqs.value = data;
            }
        }
    } catch (err) {
        // Gunakan fallback FAQ bila API gagal
    } finally {
        faqLoading.value = false;
    }
};

const formatRupiah = (value) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(value);
};

const cekPelanggan = () => {
    error.value = null;
    form.processing = true;
    
    router.get('/', { id_pelanggan: form.id_pelanggan }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: (page) => {
            pelanggan.value = page.props.pelanggan;
            error.value = page.props.error;
        },
        onFinish: () => {
            form.processing = false;
        },
    });
};

// Scroll Animation Observer
onMounted(() => {
    fetchTarifs();
    fetchFaqs();
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1
    });

    document.querySelectorAll('.animate-on-scroll').forEach((el) => {
        observer.observe(el);
    });
});
</script>

<style scoped>
.animate-on-scroll {
    opacity: 0;
    transform: translateY(16px);
    transition: opacity 0.45s ease-out, transform 0.45s ease-out;
}

.animate-in {
    opacity: 1;
    transform: translateY(0);
}

.text-shadow {
    text-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
}

.text-shadow-lg {
    text-shadow: 0 4px 16px rgba(0, 0, 0, 0.5);
}

.glass-card {
    background: rgba(255, 255, 255, 0.96);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
}
</style>

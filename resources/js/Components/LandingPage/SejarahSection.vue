<template>
  <section id="sejarah" class="py-16 bg-white scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center mb-12 animate-on-scroll">
        <h2 class="text-3xl font-bold text-gray-900 mb-3">Sejarah & Latar Belakang</h2>
        <p class="text-base sm:text-lg text-gray-600">Perjalanan KP-SPAMS Damar Wulan dalam menyediakan air bersih desa</p>
      </div>

      <div v-if="loading" class="text-center py-8 text-sm text-gray-600" aria-live="polite">
        Memuat sejarah...
      </div>

      <div v-else-if="errorMsg" role="alert" class="max-w-xl mx-auto bg-amber-50 border border-amber-300 text-amber-900 rounded-xl p-4 text-center text-sm">
        {{ errorMsg }}
      </div>

      <div v-else-if="sejarah" class="bg-gray-50 rounded-2xl border border-gray-200 overflow-hidden animate-on-scroll">
        <div class="grid md:grid-cols-2 gap-6 items-center">
          <div class="p-6 sm:p-10">
            <p class="text-gray-800 text-base sm:text-lg leading-relaxed whitespace-pre-wrap">{{ sejarah.konten }}</p>
          </div>

          <div v-if="sejarah.foto" class="relative h-80 md:h-full overflow-hidden">
            <img
              :src="`/storage/${sejarah.foto}`"
              alt="Dokumentasi sejarah KP-SPAMS Damar Wulan"
              width="640"
              height="420"
              loading="lazy"
              class="w-full h-full object-cover"
            />
          </div>
          <div v-else class="h-72 bg-blue-50 flex items-center justify-center" aria-hidden="true">
            <svg class="w-16 h-16 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
          </div>
        </div>
      </div>

      <div v-else class="max-w-xl mx-auto bg-gray-50 border border-gray-200 rounded-xl p-6 text-center text-sm text-gray-600">
        Informasi sejarah belum ditambahkan oleh pengelola.
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const sejarah = ref(null);
const loading = ref(true);
const errorMsg = ref('');

onMounted(async () => {
  try {
    const response = await fetch(`/api/sejarah?t=${Date.now()}`);
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    const data = await response.json();
    if (data && data.konten) {
      sejarah.value = data;
    }
  } catch (error) {
    errorMsg.value = 'Gagal memuat informasi sejarah. Silakan muat ulang halaman.';
  } finally {
    loading.value = false;
  }
});
</script>

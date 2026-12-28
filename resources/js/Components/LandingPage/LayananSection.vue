<template>
  <section id="layanan" class="py-16 bg-gray-50 scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center mb-12 animate-on-scroll">
        <h2 class="text-3xl font-bold text-gray-900 mb-3">Layanan Kami</h2>
        <p class="text-base sm:text-lg text-gray-600">Layanan pengelolaan air bersih untuk warga Desa Ciwuni</p>
      </div>

      <div v-if="loading" class="text-center py-8 text-sm text-gray-600" aria-live="polite">
        Memuat daftar layanan...
      </div>

      <div v-else-if="errorMsg" role="alert" class="max-w-xl mx-auto bg-amber-50 border border-amber-300 text-amber-900 rounded-xl p-4 text-center text-sm">
        {{ errorMsg }}
      </div>

      <div v-else-if="layanans.length > 0" class="grid md:grid-cols-3 gap-6 animate-on-scroll">
        <div
          v-for="layanan in layanans"
          :key="layanan.id"
          class="bg-white p-6 rounded-xl border border-gray-200 hover:border-blue-300 transition"
        >
          <div v-if="layanan.foto" class="mb-4 h-44 rounded-lg overflow-hidden bg-gray-100">
            <img
              :src="`/storage/${layanan.foto}`"
              :alt="layanan.judul"
              width="400"
              height="176"
              loading="lazy"
              class="w-full h-full object-cover"
            />
          </div>
          <div v-else class="mb-4 w-11 h-11 bg-blue-50 rounded-lg flex items-center justify-center text-blue-700" aria-hidden="true">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3.25C12 3.25 6 10.1 6 14.5a6 6 0 1012 0C18 10.1 12 3.25 12 3.25z" />
            </svg>
          </div>

          <h3 class="text-xl font-bold text-gray-900 mb-2">{{ layanan.judul }}</h3>
          <p class="text-sm text-gray-600 leading-relaxed">{{ layanan.deskripsi }}</p>
        </div>
      </div>

      <div v-else class="max-w-xl mx-auto bg-white border border-gray-200 rounded-xl p-6 text-center text-sm text-gray-600">
        Daftar layanan belum ditambahkan oleh pengelola.
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const layanans = ref([]);
const loading = ref(true);
const errorMsg = ref('');

onMounted(async () => {
  try {
    const response = await fetch(`/api/layanan?t=${Date.now()}`);
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    const data = await response.json();
    layanans.value = Array.isArray(data) ? data : [];
  } catch (error) {
    errorMsg.value = 'Gagal memuat daftar layanan. Silakan muat ulang halaman.';
  } finally {
    loading.value = false;
  }
});
</script>

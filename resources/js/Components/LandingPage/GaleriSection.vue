<template>
  <section id="galeri" class="py-16 bg-gray-50 scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center mb-12">
        <h2 class="text-3xl font-bold text-gray-900 mb-3">Galeri</h2>
        <p class="text-base sm:text-lg text-gray-600">Dokumentasi kegiatan dan infrastruktur KP-SPAMS</p>
      </div>

      <div v-if="loading" class="text-center py-8 text-sm text-gray-600" aria-live="polite">
        Memuat galeri foto...
      </div>

      <div v-else-if="errorMsg" role="alert" class="max-w-xl mx-auto bg-amber-50 border border-amber-300 text-amber-900 rounded-xl p-4 text-center text-sm">
        {{ errorMsg }}
      </div>

      <div v-else-if="galeris.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <figure
          v-for="galeri in galeris"
          :key="galeri.id"
          class="bg-white rounded-xl border border-gray-200 overflow-hidden"
        >
          <div class="h-64 bg-gray-100 overflow-hidden">
            <img
              :src="`/storage/${galeri.foto}`"
              :alt="galeri.caption || 'Dokumentasi KP-SPAMS Damar Wulan'"
              width="480"
              height="256"
              loading="lazy"
              class="w-full h-full object-cover"
            />
          </div>
          <figcaption v-if="galeri.caption || galeri.kategori" class="p-4">
            <p v-if="galeri.caption" class="text-gray-900 font-semibold text-sm">{{ galeri.caption }}</p>
            <p v-if="galeri.kategori" class="text-gray-600 text-xs mt-1">{{ galeri.kategori }}</p>
          </figcaption>
        </figure>
      </div>

      <div v-else class="max-w-xl mx-auto bg-white border border-gray-200 rounded-xl p-6 text-center text-sm text-gray-600">
        Belum ada foto galeri yang dipublikasikan.
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const galeris = ref([]);
const loading = ref(true);
const errorMsg = ref('');

onMounted(async () => {
  try {
    const response = await fetch(`/api/galeri?t=${Date.now()}`);
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    const data = await response.json();
    galeris.value = Array.isArray(data) ? data : [];
  } catch (error) {
    errorMsg.value = 'Gagal memuat galeri foto. Silakan muat ulang halaman.';
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <section id="berita" class="py-16 bg-white scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center mb-12">
        <h2 class="text-3xl font-bold text-gray-900 mb-3">Berita & Pengumuman</h2>
        <p class="text-base sm:text-lg text-gray-600">Informasi terbaru dari pengurus KP-SPAMS</p>
      </div>

      <div v-if="loading" class="text-center py-8 text-sm text-gray-600" aria-live="polite">
        Memuat berita dan pengumuman...
      </div>

      <div v-else-if="errorMsg" role="alert" class="max-w-xl mx-auto bg-amber-50 border border-amber-300 text-amber-900 rounded-xl p-4 text-center text-sm">
        {{ errorMsg }}
      </div>

      <div v-else-if="beritas.length > 0" class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
        <article
          v-for="berita in beritas"
          :key="berita.id"
          class="bg-white rounded-xl border border-gray-200 hover:border-blue-300 transition overflow-hidden flex flex-col"
        >
          <div v-if="berita.thumbnail" class="h-48 overflow-hidden bg-gray-100">
            <img
              :src="`/storage/${berita.thumbnail}`"
              :alt="berita.judul"
              width="420"
              height="192"
              loading="lazy"
              class="w-full h-full object-cover"
            />
          </div>
          <div v-else class="h-48 bg-blue-50 flex items-center justify-center" aria-hidden="true">
            <svg class="w-12 h-12 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2v-5.5a2.972 2.972 0 002-2.5V9"></path>
            </svg>
          </div>

          <div class="p-6 flex-1 flex flex-col">
            <div class="flex items-center justify-between gap-2 mb-3">
              <span class="text-xs sm:text-sm text-blue-700 font-semibold">{{ formatDate(berita.tanggal_posting) }}</span>
              <span v-if="berita.kategori" class="text-xs px-2.5 py-0.5 bg-blue-50 text-blue-800 border border-blue-200 rounded-md font-medium">
                {{ berita.kategori }}
              </span>
            </div>

            <h3 class="text-lg font-bold text-gray-900 mb-2 line-clamp-2">{{ berita.judul }}</h3>
            <p class="text-gray-600 text-sm line-clamp-3 mb-4 flex-1">{{ berita.konten }}</p>

            <button
              type="button"
              @click="openModal(berita)"
              class="min-h-[44px] self-start text-blue-700 font-semibold inline-flex items-center gap-1.5 hover:text-blue-900 transition text-sm"
            >
              Baca Berita
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
              </svg>
            </button>
          </div>
        </article>
      </div>

      <div v-else class="max-w-xl mx-auto bg-gray-50 border border-gray-200 rounded-xl p-6 text-center text-sm text-gray-600">
        Belum ada berita atau pengumuman yang dipublikasikan.
      </div>
    </div>

    <!-- Modal Detail Berita -->
    <div
      v-if="showModal && selectedBerita"
      role="dialog"
      aria-modal="true"
      :aria-label="selectedBerita.judul"
      class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4"
      @click.self="closeModal"
    >
      <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto shadow-2xl">
        <div class="sticky top-0 bg-white border-b border-gray-200 p-5 sm:p-6 flex justify-between items-start gap-4">
          <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
              <span class="text-sm text-blue-700 font-semibold">{{ formatDate(selectedBerita.tanggal_posting) }}</span>
              <span v-if="selectedBerita.kategori" class="text-xs px-2.5 py-0.5 bg-blue-50 text-blue-800 border border-blue-200 rounded-md">
                {{ selectedBerita.kategori }}
              </span>
            </div>
            <h2 class="text-2xl sm:text-3xl font-bold text-gray-900">{{ selectedBerita.judul }}</h2>
          </div>
          <button
            type="button"
            @click="closeModal"
            aria-label="Tutup detail berita"
            class="min-w-[44px] min-h-[44px] flex items-center justify-center hover:bg-gray-100 rounded-lg transition text-gray-600 hover:text-gray-900 shrink-0"
          >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
          </button>
        </div>

        <div v-if="selectedBerita.thumbnail" class="w-full">
          <img
            :src="`/storage/${selectedBerita.thumbnail}`"
            :alt="selectedBerita.judul"
            width="768"
            height="384"
            class="w-full h-auto max-h-96 object-cover"
          />
        </div>

        <div class="p-6">
          <p class="text-gray-700 leading-relaxed whitespace-pre-line text-base">{{ selectedBerita.konten }}</p>
        </div>

        <div class="border-t border-gray-200 p-5 bg-gray-50">
          <button
            type="button"
            @click="closeModal"
            class="min-h-[44px] w-full sm:w-auto px-6 py-2.5 bg-blue-700 text-white rounded-lg hover:bg-blue-800 transition font-semibold text-sm"
          >
            Tutup
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const beritas = ref([]);
const loading = ref(true);
const errorMsg = ref('');
const showModal = ref(false);
const selectedBerita = ref(null);

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('id-ID', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  });
};

const openModal = (berita) => {
  selectedBerita.value = berita;
  showModal.value = true;
  document.body.style.overflow = 'hidden';
};

const closeModal = () => {
  showModal.value = false;
  selectedBerita.value = null;
  document.body.style.overflow = '';
};

const handleKeydown = (event) => {
  if (event.key === 'Escape' && showModal.value) {
    closeModal();
  }
};

onMounted(async () => {
  window.addEventListener('keydown', handleKeydown);
  try {
    const response = await fetch(`/api/berita?t=${Date.now()}`);
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    const data = await response.json();
    beritas.value = Array.isArray(data) ? data : [];
  } catch (error) {
    errorMsg.value = 'Gagal memuat daftar berita. Silakan muat ulang halaman.';
  } finally {
    loading.value = false;
  }
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown);
  document.body.style.overflow = '';
});
</script>

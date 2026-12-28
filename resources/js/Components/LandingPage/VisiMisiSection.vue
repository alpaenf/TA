<template>
  <section id="visi-misi" class="py-16 bg-white scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="text-center mb-12 animate-on-scroll">
        <h2 class="text-3xl font-bold text-gray-900 mb-3">Visi & Misi</h2>
        <p class="text-base sm:text-lg text-gray-600">Arah pengelolaan air bersih KP-SPAMS Damar Wulan</p>
      </div>

      <div v-if="loading" class="text-center py-8 text-sm text-gray-600" aria-live="polite">
        Memuat visi dan misi...
      </div>

      <div v-else-if="errorMsg" role="alert" class="max-w-xl mx-auto bg-amber-50 border border-amber-300 text-amber-900 rounded-xl p-4 text-center text-sm">
        {{ errorMsg }}
      </div>

      <div v-else-if="visiMisi" class="grid md:grid-cols-2 gap-10 items-start animate-on-scroll">
        <!-- Visi -->
        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-6 sm:p-8">
          <h3 class="text-2xl font-bold text-blue-900 mb-4 flex items-center gap-3">
            <svg class="w-7 h-7 text-blue-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
            </svg>
            Visi
          </h3>
          <p class="text-gray-800 text-base sm:text-lg leading-relaxed">{{ visiMisi.visi }}</p>
        </div>

        <!-- Misi -->
        <div class="space-y-4">
          <h3 class="text-2xl font-bold text-gray-900 mb-4 flex items-center gap-3">
            <svg class="w-7 h-7 text-blue-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            Misi
          </h3>
          <ol v-if="visiMisi.misi && visiMisi.misi.length > 0" class="space-y-3">
            <li
              v-for="(misi, index) in visiMisi.misi"
              :key="index"
              class="bg-gray-50 p-4 rounded-xl border border-gray-200 flex items-start gap-3"
            >
              <span class="w-6 h-6 rounded-full bg-blue-100 text-blue-800 font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">{{ index + 1 }}</span>
              <p class="text-gray-800 text-sm sm:text-base">{{ misi }}</p>
            </li>
          </ol>
        </div>
      </div>

      <div v-else class="max-w-xl mx-auto bg-gray-50 border border-gray-200 rounded-xl p-6 text-center text-sm text-gray-600">
        Visi dan misi belum diisi oleh pengelola.
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue';

const visiMisi = ref(null);
const loading = ref(true);
const errorMsg = ref('');

const loadVisiMisi = async () => {
  try {
    const response = await fetch(`/api/visi-misi?t=${Date.now()}`);
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    const data = await response.json();
    if (data && (data.visi || (Array.isArray(data.misi) && data.misi.length > 0))) {
      visiMisi.value = {
        ...data,
        misi: Array.isArray(data.misi)
          ? data.misi.filter((m) => m && typeof m === 'string' && m.trim() !== '')
          : [],
      };
    }
  } catch (error) {
    errorMsg.value = 'Gagal memuat data visi dan misi. Silakan muat ulang halaman.';
  } finally {
    loading.value = false;
  }
};

onMounted(loadVisiMisi);
</script>

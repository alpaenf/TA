<template>
  <section id="testimoni" class="py-16 md:py-20 bg-gray-50 scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <!-- Header -->
      <div class="text-center mb-12">
        <h2 class="text-3xl font-bold text-gray-900 mb-3">Testimoni Pelanggan</h2>
        <p class="text-gray-600 max-w-2xl mx-auto">Pengalaman warga menggunakan layanan air bersih KP-SPAMS</p>
      </div>

      <div v-if="loading" class="text-center py-6 text-sm text-gray-600 mb-8" aria-live="polite">
        Memuat testimoni pelanggan...
      </div>

      <div v-else-if="loadError" role="alert" class="max-w-xl mx-auto mb-8 bg-amber-50 border border-amber-300 text-amber-900 rounded-xl p-4 text-center text-sm">
        {{ loadError }}
      </div>

      <!-- Testimoni List -->
      <div v-else-if="testimonis.length > 0" class="grid md:grid-cols-3 gap-6 mb-12">
        <div
          v-for="testimoni in testimonis"
          :key="testimoni.id"
          class="bg-white rounded-xl border border-gray-200 p-6"
        >
          <div class="flex items-center gap-1 mb-3" :aria-label="`Rating ${testimoni.rating} dari 5`">
            <svg
              v-for="i in 5"
              :key="i"
              :class="['w-5 h-5', i <= testimoni.rating ? 'text-amber-500' : 'text-gray-300']"
              fill="currentColor"
              viewBox="0 0 20 20"
              aria-hidden="true"
            >
              <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
            </svg>
          </div>

          <p class="text-gray-700 mb-4 text-sm leading-relaxed">"{{ testimoni.isi_testimoni }}"</p>

          <div class="border-t border-gray-200 pt-3">
            <p class="font-bold text-gray-900 text-sm">{{ testimoni.nama }}</p>
            <p class="text-xs text-gray-600">{{ testimoni.pekerjaan || 'Pelanggan KP-SPAMS' }}</p>
          </div>
        </div>
      </div>

      <!-- Form Testimoni -->
      <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-gray-200 shadow-sm p-6 sm:p-8">
        <h3 class="text-2xl font-bold text-gray-900 mb-2 text-center">Bagikan Pengalaman Anda</h3>
        <p class="text-gray-600 text-sm text-center mb-6">Masukan Anda membantu kami menjaga kualitas layanan air bersih</p>

        <form @submit.prevent="submitTestimoni" class="space-y-5">
          <div>
            <label for="testimoni-nama" class="block text-sm font-medium text-gray-700 mb-1.5">
              Nama <span class="text-red-600">*</span>
            </label>
            <input
              id="testimoni-nama"
              v-model="form.nama"
              type="text"
              required
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-600 focus:border-blue-600"
              placeholder="Nama lengkap Anda"
            />
          </div>

          <div>
            <label for="testimoni-pekerjaan" class="block text-sm font-medium text-gray-700 mb-1.5">
              Pekerjaan (Opsional)
            </label>
            <input
              id="testimoni-pekerjaan"
              v-model="form.pekerjaan"
              type="text"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-600 focus:border-blue-600"
              placeholder="Contoh: Ibu Rumah Tangga, Petani"
            />
          </div>

          <div>
            <span class="block text-sm font-medium text-gray-700 mb-1.5">
              Rating <span class="text-red-600">*</span>
            </span>
            <div class="flex gap-1" role="radiogroup" aria-label="Pilih rating layanan">
              <button
                v-for="i in 5"
                :key="i"
                type="button"
                @click="form.rating = i"
                :aria-label="`Beri rating ${i} dari 5 bintang`"
                :aria-pressed="form.rating === i ? 'true' : 'false'"
                class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg focus-visible:ring-2 focus-visible:ring-blue-600"
              >
                <svg
                  :class="['w-8 h-8 transition-colors', i <= form.rating ? 'text-amber-500 hover:text-amber-600' : 'text-gray-300 hover:text-gray-500']"
                  fill="currentColor"
                  viewBox="0 0 20 20"
                  aria-hidden="true"
                >
                  <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                </svg>
              </button>
            </div>
            <p class="text-xs text-gray-600 mt-1">Dipilih: {{ form.rating }} dari 5 bintang</p>
          </div>

          <div>
            <label for="testimoni-isi" class="block text-sm font-medium text-gray-700 mb-1.5">
              Testimoni <span class="text-red-600">*</span>
            </label>
            <textarea
              id="testimoni-isi"
              v-model="form.isi_testimoni"
              required
              rows="4"
              maxlength="1000"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-600 focus:border-blue-600"
              placeholder="Ceritakan pengalaman Anda menggunakan layanan KP-SPAMS..."
            ></textarea>
            <p class="text-xs text-gray-600 mt-1">{{ form.isi_testimoni.length }}/1000 karakter</p>
          </div>

          <button
            type="submit"
            :disabled="isSubmitting"
            class="min-h-[48px] w-full py-3.5 bg-blue-700 hover:bg-blue-800 active:bg-blue-900 text-white rounded-xl font-bold transition disabled:opacity-50"
          >
            {{ isSubmitting ? 'Mengirim...' : 'Kirim Testimoni' }}
          </button>
        </form>

        <div v-if="submitError" role="alert" class="mt-5 bg-red-50 border border-red-200 text-red-800 rounded-lg p-4 text-sm font-medium">
          {{ submitError }}
        </div>

        <div v-if="showSuccessMessage" role="status" class="mt-5 bg-blue-50 border border-blue-200 rounded-lg p-4 flex items-start gap-3">
          <svg class="w-5 h-5 text-blue-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
          <div>
            <p class="font-semibold text-blue-900 text-sm">Terima kasih atas testimoni Anda.</p>
            <p class="text-xs sm:text-sm text-blue-800">Testimoni sedang menunggu verifikasi admin sebelum ditampilkan.</p>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';

const testimonis = ref([]);
const loading = ref(true);
const loadError = ref('');
const isSubmitting = ref(false);
const showSuccessMessage = ref(false);
const submitError = ref('');

const form = ref({
  nama: '',
  pekerjaan: '',
  rating: 5,
  isi_testimoni: '',
});

const loadTestimoni = async () => {
  try {
    const response = await fetch('/api/testimoni');
    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }
    const data = await response.json();
    testimonis.value = Array.isArray(data) ? data : [];
  } catch (error) {
    loadError.value = 'Gagal memuat testimoni pelanggan.';
  } finally {
    loading.value = false;
  }
};

const submitTestimoni = () => {
  isSubmitting.value = true;
  submitError.value = '';
  showSuccessMessage.value = false;

  router.post('/testimoni', form.value, {
    preserveScroll: true,
    onSuccess: () => {
      form.value = {
        nama: '',
        pekerjaan: '',
        rating: 5,
        isi_testimoni: '',
      };
      showSuccessMessage.value = true;
      isSubmitting.value = false;
      setTimeout(() => {
        showSuccessMessage.value = false;
      }, 6000);
    },
    onError: () => {
      isSubmitting.value = false;
      submitError.value = 'Gagal mengirim testimoni. Periksa isian Anda lalu coba lagi.';
    },
  });
};

onMounted(loadTestimoni);
</script>

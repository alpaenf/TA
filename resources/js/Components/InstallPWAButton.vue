<template>
    <div v-if="showInstallButton">
        <button
            @click="installPWA"
            class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-lg transition-all duration-200 transform hover:scale-105"
        >
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m0 0l-4-4m4 4l4-4M3 20h18"/>
            </svg>
            Install Aplikasi
        </button>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { notify } from '@/composables/useFeedback';

const showInstallButton = ref(false);
let deferredPrompt = null;

onMounted(() => {
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        showInstallButton.value = true;
    });

    window.addEventListener('appinstalled', () => {
        showInstallButton.value = false;
        deferredPrompt = null;
    });

    if (window.matchMedia('(display-mode: standalone)').matches) {
        showInstallButton.value = false;
    }
});

const installPWA = async () => {
    if (!deferredPrompt) {
        notify(
            'Cara install aplikasi:\nAndroid Chrome: Menu titik tiga > "Install app"\niPhone Safari: Share > "Add to Home Screen"',
            'info',
            7000
        );
        return;
    }

    deferredPrompt.prompt();
    const { outcome } = await deferredPrompt.userChoice;
    deferredPrompt = null;
    if (outcome === 'accepted') {
        showInstallButton.value = false;
    }
};
</script>

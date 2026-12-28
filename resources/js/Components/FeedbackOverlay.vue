<template>
    <!-- Toast Stack -->
    <div
        class="fixed top-4 right-4 z-[500] flex flex-col gap-2.5 w-[calc(100vw-2rem)] max-w-sm pointer-events-none"
        aria-live="polite"
    >
        <div
            v-for="toast in feedbackState.toasts"
            :key="toast.id"
            :role="toast.type === 'error' ? 'alert' : 'status'"
            :class="[
                'pointer-events-auto rounded-xl border shadow-lg px-4 py-3 flex items-start gap-3 text-sm',
                toastClasses(toast.type),
            ]"
        >
            <svg
                v-if="toast.type === 'success'"
                class="w-5 h-5 shrink-0 mt-0.5 text-emerald-700"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <svg
                v-else-if="toast.type === 'error'"
                class="w-5 h-5 shrink-0 mt-0.5 text-red-700"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <svg
                v-else-if="toast.type === 'warning'"
                class="w-5 h-5 shrink-0 mt-0.5 text-amber-800"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <svg
                v-else
                class="w-5 h-5 shrink-0 mt-0.5 text-blue-700"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>

            <p class="flex-1 font-medium whitespace-pre-line leading-snug">{{ toast.message }}</p>

            <button
                type="button"
                @click="dismissToast(toast.id)"
                aria-label="Tutup notifikasi"
                class="min-w-[36px] min-h-[36px] -mr-2 -mt-1 flex items-center justify-center rounded-lg hover:bg-black/5 transition shrink-0"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Global Confirm Dialog -->
    <div
        v-if="feedbackState.confirm.open"
        role="alertdialog"
        aria-modal="true"
        :aria-label="feedbackState.confirm.title"
        class="fixed inset-0 z-[550] flex items-center justify-center bg-black/60 p-4"
        @click.self="resolveConfirm(false)"
    >
        <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
            <div class="p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-2">{{ feedbackState.confirm.title }}</h3>
                <p class="text-sm text-gray-700 whitespace-pre-line leading-relaxed">{{ feedbackState.confirm.message }}</p>
            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-end gap-3">
                <button
                    type="button"
                    @click="resolveConfirm(false)"
                    class="min-h-[44px] px-4 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 font-semibold text-sm hover:bg-gray-100 transition"
                >
                    {{ feedbackState.confirm.cancelLabel }}
                </button>
                <button
                    ref="confirmBtnRef"
                    type="button"
                    @click="resolveConfirm(true)"
                    :class="[
                        'min-h-[44px] px-5 py-2 rounded-lg text-white font-semibold text-sm transition',
                        feedbackState.confirm.danger
                            ? 'bg-red-600 hover:bg-red-700'
                            : 'bg-blue-700 hover:bg-blue-800',
                    ]"
                >
                    {{ feedbackState.confirm.confirmLabel }}
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, watch, nextTick, onMounted, onUnmounted } from 'vue';
import { feedbackState, dismissToast, resolveConfirm } from '@/composables/useFeedback';

const confirmBtnRef = ref(null);

function toastClasses(type) {
    switch (type) {
        case 'success':
            return 'bg-emerald-50 border-emerald-300 text-emerald-950';
        case 'error':
            return 'bg-red-50 border-red-300 text-red-950';
        case 'warning':
            return 'bg-amber-50 border-amber-300 text-amber-950';
        default:
            return 'bg-blue-50 border-blue-300 text-blue-950';
    }
}

watch(
    () => feedbackState.confirm.open,
    async (open) => {
        if (open) {
            await nextTick();
            confirmBtnRef.value?.focus();
        }
    }
);

function handleConfirmKeydown(event) {
    if (event.key === 'Escape' && feedbackState.confirm.open) {
        event.stopImmediatePropagation();
        resolveConfirm(false);
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleConfirmKeydown, true);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleConfirmKeydown, true);
});
</script>

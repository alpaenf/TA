import { reactive, onMounted, onUnmounted } from 'vue';

let nextToastId = 1;

export const feedbackState = reactive({
    toasts: [],
    confirm: {
        open: false,
        title: 'Konfirmasi',
        message: '',
        confirmLabel: 'Ya, Lanjutkan',
        cancelLabel: 'Batal',
        danger: false,
        resolve: null,
    },
});

export function dismissToast(id) {
    const idx = feedbackState.toasts.findIndex((t) => t.id === id);
    if (idx !== -1) {
        feedbackState.toasts.splice(idx, 1);
    }
}

export function clearToasts() {
    feedbackState.toasts.splice(0, feedbackState.toasts.length);
}

export function notify(message, type = 'info', duration = 4500) {
    if (!message) return;
    const id = nextToastId++;
    feedbackState.toasts.push({
        id,
        type,
        message: String(message),
    });

    if (duration > 0) {
        setTimeout(() => dismissToast(id), duration);
    }
}

export function askConfirm(message, options = {}) {
    if (feedbackState.confirm.open && typeof feedbackState.confirm.resolve === 'function') {
        feedbackState.confirm.resolve(false);
    }

    return new Promise((resolve) => {
        feedbackState.confirm.open = true;
        feedbackState.confirm.title = options.title || 'Konfirmasi';
        feedbackState.confirm.message = String(message || 'Lanjutkan tindakan ini?');
        feedbackState.confirm.confirmLabel = options.confirmLabel || (options.danger ? 'Ya, Hapus' : 'Ya, Lanjutkan');
        feedbackState.confirm.cancelLabel = options.cancelLabel || 'Batal';
        feedbackState.confirm.danger = Boolean(options.danger);
        feedbackState.confirm.resolve = resolve;
    });
}

export function resolveConfirm(result) {
    const resolver = feedbackState.confirm.resolve;
    feedbackState.confirm.open = false;
    feedbackState.confirm.resolve = null;
    if (typeof resolver === 'function') {
        resolver(Boolean(result));
    }
}

export function useEscapeKey(onEscape) {
    const listener = (event) => {
        if (event.key !== 'Escape') return;
        // Biarkan dialog konfirmasi global menutup dirinya terlebih dulu
        if (feedbackState.confirm.open) return;
        onEscape(event);
    };

    onMounted(() => {
        window.addEventListener('keydown', listener);
    });

    onUnmounted(() => {
        window.removeEventListener('keydown', listener);
    });
}

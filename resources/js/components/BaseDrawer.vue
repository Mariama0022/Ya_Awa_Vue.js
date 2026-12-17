<script setup>
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
});
const emit = defineEmits(['close']);
const titleId = `drawer-title-${useId()}`;
const drawer = ref(null);
const closeButton = ref(null);
let previousFocus = null;
let previousBodyOverflow = '';

function getFocusableElements() {
    return [...(drawer.value?.querySelectorAll(
        'a[href], button:not(:disabled), input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])'
    ) ?? [])].filter((element) => element.getClientRects().length > 0);
}

function onKeydown(event) {
    if (!props.open) return;
    if (event.key === 'Escape') {
        event.preventDefault();
        emit('close');
        return;
    }
    if (event.key !== 'Tab') return;

    const focusable = getFocusableElements();
    const first = focusable[0];
    const last = focusable.at(-1);
    if (!first || !last) {
        event.preventDefault();
        drawer.value?.focus();
    } else if (!drawer.value?.contains(document.activeElement)) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    } else if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

function restoreFocusAndScroll() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = previousBodyOverflow;
    if (previousFocus instanceof HTMLElement && previousFocus.isConnected) previousFocus.focus();
    previousFocus = null;
}

watch(() => props.open, async (open) => {
    if (open) {
        previousFocus = document.activeElement;
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKeydown);
        await nextTick();
        closeButton.value?.focus();
    } else if (previousFocus) {
        restoreFocusAndScroll();
    }
}, { immediate: true });

onBeforeUnmount(() => {
    if (previousFocus) restoreFocusAndScroll();
});
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="drawer-overlay" @click.self="emit('close')">
            <aside
                ref="drawer"
                class="base-drawer"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="titleId"
                tabindex="-1"
            >
                <header class="drawer-header">
                    <div :id="titleId" class="drawer-title">
                        <slot name="header"><h2>{{ title }}</h2></slot>
                    </div>
                    <button
                        ref="closeButton"
                        class="icon-button drawer-close"
                        type="button"
                        aria-label="Fermer le panneau"
                        @click="emit('close')"
                    >×</button>
                </header>
                <div class="drawer-content">
                    <slot name="content"><slot /></slot>
                </div>
                <footer class="drawer-footer"><slot name="footer" /></footer>
            </aside>
        </div>
    </Teleport>
</template>

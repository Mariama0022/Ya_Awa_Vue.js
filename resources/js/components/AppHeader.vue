<script setup>
import { RouterLink } from 'vue-router';

const props = defineProps({
    store: { type: Object, required: true },
    cartCount: { type: Number, default: 0 },
    searchOpen: { type: Boolean, default: false },
    showStoreActions: { type: Boolean, default: true },
});
const emit = defineEmits(['open-cart', 'open-search']);
</script>

<template>
    <a class="skip-link" href="#main-content"> Aller au contenu </a>

    <!-- Topbar -->
    <div class="topbar">
        {{ props.store.slogan }}
        <span>{{ props.store.location || 'Castors · Dakar · Démonstration' }}</span>
    </div>

    <!-- Header principal avec logo, nom et navigation Vue Router -->
    <header class="site-header" data-component="AppHeader">
        <div class="header-inner container">
            <RouterLink
                to="/"
                class="brand"
                :aria-label="props.store.name"
            >
                <img
                    :src="props.store.logo"
                    :alt="`Logo ${props.store.name}`"
                    width="42"
                    height="42"
                />
                <span>{{ props.store.name }}</span>
            </RouterLink>

            <nav aria-label="Navigation principale">
                <RouterLink to="/boutique"> Le marché </RouterLink>
                <RouterLink to="/suivre"> Suivre ma commande </RouterLink>
                <RouterLink to="/admin"> Espace Awa </RouterLink>
            </nav>

            <div v-if="props.showStoreActions" class="header-actions">
                <button
                    type="button"
                    class="icon-button"
                    aria-label="Recherche rapide"
                    :aria-expanded="props.searchOpen"
                    aria-controls="quick-search"
                    @click="emit('open-search')"
                >
                    <svg
                        aria-hidden="true"
                        class="icon"
                        fill="none"
                        height="20"
                        stroke="currentColor"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.7"
                        viewBox="0 0 24 24"
                        width="20"
                    >
                        <path
                            d="m21 21-5-5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0"
                        />
                    </svg>
                </button>

                <button
                    type="button"
                    class="btn small-btn"
                    :aria-label="`Mon panier, ${props.cartCount} article(s)`"
                    @click="emit('open-cart')"
                >
                    <svg
                        aria-hidden="true"
                        class="icon"
                        fill="none"
                        height="20"
                        stroke="currentColor"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.7"
                        viewBox="0 0 24 24"
                        width="20"
                    >
                        <path d="M6 7h12l2 14H4L6 7Zm3 0V5a3 3 0 0 1 6 0v2" />
                    </svg>
                    <span>Mon panier</span>
                    <b class="cart-count">{{ cartCount ?? 0 }}</b>
                </button>
            </div>
        </div>
    </header>
</template>

<script setup>
import { computed, onMounted, provide, ref, watch } from 'vue';
import { RouterView, useRoute } from 'vue-router';
import AppHeader from './components/AppHeader.vue';
import AppFooter from './components/AppFooter.vue';
import BaseDrawer from './components/BaseDrawer.vue';
import { defaultStoreInfo, formatPrice } from './data/marketData';
import { getStoreInfo } from './services/marketApi';
import { useCartStore } from './stores/cart';

const cart = useCartStore();
const route = useRoute();
const showStoreActions = computed(() => route.meta.storeActions !== false);
const store = ref(defaultStoreInfo);
provide('storeInfo', store);
const drawerOpen = ref(false);
const searchOpen = ref(false);
const searchText = ref('');
const cartTotal = computed(() => formatPrice(cart.total));

watch(showStoreActions, (visible) => {
    if (!visible) {
        drawerOpen.value = false;
        searchOpen.value = false;
    }
}, { immediate: true });

onMounted(async () => {
    store.value = await getStoreInfo();
});

function addToCart(product) {
    if (cart.add(product)) drawerOpen.value = true;
}

function clearCart() {
    if (window.confirm('Voulez-vous vraiment vider votre panier ?')) cart.clear();
}
</script>

<template>
    <AppHeader :store="store" :cart-count="cart.count" :search-open="searchOpen" :show-store-actions="showStoreActions" @open-cart="drawerOpen = true" @open-search="searchOpen = !searchOpen" />
    <div v-if="showStoreActions && searchOpen" id="quick-search" class="quick-search container">
        <label for="quick-search-input">Recherche rapide</label>
        <input id="quick-search-input" v-model="searchText" type="search" placeholder="Ex. riz, sucre, huile..." @keyup.enter="$router.push({ path: '/boutique', query: { q: searchText } }); searchOpen = false" />
        <button class="btn small-btn" @click="$router.push({ path: '/boutique', query: { q: searchText } }); searchOpen = false">Rechercher</button>
    </div>
    <main id="main-content">
        <RouterView v-slot="{ Component }">
            <component :is="Component" @add-to-cart="addToCart" />
        </RouterView>
    </main>
    <AppFooter :store="store" />
    <BaseDrawer v-if="showStoreActions" :open="drawerOpen" title="Mon panier" @close="drawerOpen = false">
        <template #header><h2>Mon panier <small>({{ cart.count }} article(s))</small></h2></template>
        <template #content>
        <div v-if="cart.items.length === 0" class="cart-empty">
            <p>Votre panier est vide pour le moment.</p>
            <button class="btn" @click="drawerOpen = false">Continuer mes achats</button>
        </div>
        <div v-else class="cart-lines">
            <article v-for="line in cart.items" :key="line.product.id" class="cart-line">
                <img :src="line.product.image" :alt="line.product.name" width="68" height="68">
                <div class="cart-line-info">
                    <strong>{{ line.product.name }}</strong>
                    <small>{{ formatPrice(cart.effectivePrice(line.product)) }} / {{ line.product.unit }}</small>
                    <div class="quantity-controls">
                        <button type="button" :aria-label="'Diminuer ' + line.product.name" @click="cart.decrease(line.product.id)">−</button>
                        <span>{{ line.quantity }}</span>
                        <button type="button" :disabled="line.quantity >= Number(line.product.stock)" :aria-label="'Augmenter ' + line.product.name" @click="cart.increase(line.product.id)">+</button>
                    </div>
                </div>
                <div class="cart-line-end">
                    <strong>{{ formatPrice(cart.effectivePrice(line.product) * line.quantity) }}</strong>
                    <button type="button" class="text-button danger-text" @click="cart.remove(line.product.id)">Supprimer</button>
                </div>
            </article>
        </div>
        </template>
        <template #footer>
            <div v-if="cart.items.length" class="cart-total"><span>Total</span><strong>{{ cartTotal }}</strong></div>
            <div v-if="cart.items.length" class="drawer-actions">
                <button class="btn secondary" type="button" @click="clearCart">Vider le panier</button>
                <button class="btn" type="button" @click="drawerOpen = false">Continuer mes achats</button>
            </div>
        </template>
    </BaseDrawer>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { defaultCategories, defaultProducts } from '../data/marketData';
import { getCategories, getProducts } from '../services/marketApi';
import ProductCard from '../components/ProductCard.vue';
import ProductFilters from '../components/ProductFilters.vue';

const emit = defineEmits(['add-to-cart']);
const route = useRoute();
const router = useRouter();
const categories = ref(defaultCategories);
const products = ref(defaultProducts);
const isLoading = ref(true);
function categoryIdFromQuery(value) {
    if (typeof value !== 'string') return null;
    const categoryId = Number(value);
    return Number.isInteger(categoryId) && categories.value.some((category) => Number(category.id) === categoryId)
        ? categoryId
        : null;
}
const filters = reactive({
    search: typeof route.query.q === 'string' ? route.query.q : '',
    categoryId: categoryIdFromQuery(route.query.category),
    status: 'all',
    sort: 'default',
});
watch(() => route.query.q, (query) => { filters.search = typeof query === 'string' ? query : ''; });
watch(() => route.query.category, (categoryId) => { filters.categoryId = categoryIdFromQuery(categoryId); });

onMounted(async () => {
    isLoading.value = true;
    try {
        const [categoryData, productData] = await Promise.all([getCategories(), getProducts()]);
        if (Array.isArray(categoryData)) categories.value = categoryData;
        filters.categoryId = categoryIdFromQuery(route.query.category);
        if (Array.isArray(productData)) products.value = productData;
    } finally { isLoading.value = false; }
});

const activeProducts = computed(() => products.value.filter((product) => product.active !== false));
const normalizeSearch = (value) => String(value ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLocaleLowerCase('fr');
const filteredProducts = computed(() => {
    let list = [...activeProducts.value];
    const search = normalizeSearch(filters.search.trim());
    if (search) list = list.filter((product) => normalizeSearch(product.name).includes(search));
    if (filters.categoryId !== null) list = list.filter((product) => Number(product.category_id) === Number(filters.categoryId));
    if (filters.status === 'available') list = list.filter((product) => Number(product.stock) > 0);
    if (filters.status === 'promo') list = list.filter((product) => Number(product.sale_price) > 0 && Number(product.sale_price) < Number(product.price));
    const price = (product) => Number(product.sale_price) > 0 && Number(product.sale_price) < Number(product.price) ? Number(product.sale_price) : Number(product.price);
    if (filters.sort === 'price-asc') list.sort((a, b) => price(a) - price(b));
    if (filters.sort === 'price-desc') list.sort((a, b) => price(b) - price(a));
    if (filters.sort === 'name-asc') list.sort((a, b) => a.name.localeCompare(b.name, 'fr', { sensitivity: 'base' }));
    return list;
});
function syncCategoryQuery(categoryId) {
    const query = { ...route.query };
    if (categoryId === null) delete query.category;
    else query.category = String(categoryId);
    router.replace({ query, hash: route.hash });
}
function updateFilters(nextFilters) {
    const previousCategoryId = filters.categoryId;
    Object.assign(filters, nextFilters);

    if (filters.categoryId !== previousCategoryId) {
        syncCategoryQuery(filters.categoryId);
    }
}
function resetFilters() {
    Object.assign(filters, { search: '', categoryId: null, status: 'all', sort: 'default' });
    const query = { ...route.query };
    delete query.q;
    delete query.category;
    router.replace({ query, hash: route.hash });
}
function toggleCategory(id) {
    filters.categoryId = Number(filters.categoryId) === Number(id) ? null : Number(id);
    syncCategoryQuery(filters.categoryId);
}
</script>

<template>
    <div class="page-space container" id="page-top">
        <nav class="market-breadcrumb" aria-label="Fil d’Ariane">
            <a href="/boutique">Accueil</a>
            <span aria-hidden="true">›</span>
            <span aria-current="page">Tout le marché</span>
        </nav>

        <header class="market-intro">
            <p class="overline">FAITES VOTRE MARCHÉ</p>
            <h1>Tout le marché</h1>
            <p class="market-subtitle">
                Les essentiels du quotidien, sélectionnés avec attention.
            </p>
        </header>

        <section class="categories-section" aria-label="Catégories du marché">
            <div class="categories">
                <button
                    v-for="cat in categories"
                    :key="cat.id"
                    type="button"
                    class="category"
                    :class="{ selected: filters.categoryId === cat.id }"
                    :style="{ '--category-color': cat.color }"
                    :aria-label="`Filtrer par la catégorie ${cat.name}`"
                    :aria-pressed="filters.categoryId === cat.id"
                    @click="toggleCategory(cat.id)"
                >
                    <img
                        :src="cat.image"
                        :alt="`Rayon ${cat.name}`"
                        width="56"
                        height="48"
                        loading="lazy"
                    />
                    <span>{{ cat.name }}</span>
                </button>
            </div>
        </section>

        <!-- Recherche, filtres, tri et comptage dynamique -->
        <section id="catalogue">
            <!-- Composant de filtres, tri et recherche (Demande 03) -->
            <ProductFilters
                :model-value="filters"
                @update:model-value="updateFilters"
                :categories="categories"
                :result-count="filteredProducts.length"
                :total-count="activeProducts.length"
                @reset="resetFilters"
            />

            <!-- État de chargement -->
            <div v-if="isLoading" class="state">
                <div class="spinner"></div>
                <h3>Actualisation du marché...</h3>
            </div>

            <!-- État vide : Aucun produit ne correspond aux filtres -->
            <div
                v-else-if="filteredProducts.length === 0"
                class="state"
                role="status"
            >
                <svg
                    aria-hidden="true"
                    class="icon"
                    fill="none"
                    height="42"
                    stroke="currentColor"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.5"
                    viewBox="0 0 24 24"
                    width="42"
                >
                    <path d="M21 21-5-5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0" />
                </svg>
                <h3>Aucun produit ne correspond à vos critères</h3>
                <p>
                    Essayez de modifier votre recherche ou de réinitialiser vos
                    filtres pour afficher l'ensemble du catalogue.
                </p>
                <button type="button" class="btn mt" @click="resetFilters">
                    Réinitialiser les filtres
                </button>
            </div>

            <!-- Grille de produits : composant réutilisable ProductCard (Demande 02) -->
            <div v-else class="product-grid">
                <ProductCard
                    v-for="prod in filteredProducts"
                    :key="prod.id"
                    :product="prod"
                    @add-to-cart="emit('add-to-cart', $event)"
                />
            </div>
        </section>

        <!-- Engagements du marché -->
        <section class="promise-strip">
            <div>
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
                <strong>Votre marché, à votre rythme</strong>
                <span>Préparez votre panier depuis chez vous.</span>
            </div>
            <div>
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
                        d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Zm-5 0a3 3 0 1 1-6 0 3 3 0 0 1 6 0"
                    />
                </svg>
                <strong>Au cœur du quartier</strong>
                <span>Retrait à Castors ou livraison à domicile.</span>
            </div>
            <div>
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
                    <path d="M20 3C8 2 2 8 5 15s17 4 15-12ZM5 20l10-10" />
                </svg>
                <strong>Le plaisir de partager</strong>
                <span>Des essentiels et des saveurs bien de chez nous.</span>
            </div>
        </section>
    </div>
</template>

<style scoped>
.market-breadcrumb {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 14px;
    color: var(--muted);
    font-size: 10px;
}

.market-breadcrumb a {
    color: inherit;
}

.market-intro .overline {
    margin-bottom: 6px;
}

.market-intro h1 {
    margin: 0 0 4px;
    font-size: clamp(24px, 2.5vw, 32px);
    letter-spacing: -0.8px;
}

.market-subtitle {
    margin: 0;
    color: var(--muted);
    font-size: 12px;
}

.category {
    cursor: pointer;
    font: inherit;
    border: 1px solid var(--line);
    transition: all 0.2s ease;
}

.category.selected {
    border-color: var(--category-color);
    background: color-mix(in srgb, var(--category-color) 12%, var(--surface));
    box-shadow: 0 4px 12px
        color-mix(in srgb, var(--category-color) 20%, transparent);
}

.hidden-mobile {
    display: block;
}

@media (max-width: 800px) {
    .hidden-mobile {
        display: none;
    }
}
</style>

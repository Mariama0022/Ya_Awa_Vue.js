<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    resultCount: { type: Number, default: 0 },
    totalCount: { type: Number, default: 0 },
});
const emit = defineEmits(['update:modelValue', 'reset']);
function updateSearch(event) { emit('update:modelValue', { ...props.modelValue, search: event.target.value }); }
function updateCategory(event) { emit('update:modelValue', { ...props.modelValue, categoryId: event.target.value === '' ? null : Number(event.target.value) }); }
function updateStatus(event) { emit('update:modelValue', { ...props.modelValue, status: event.target.value }); }
function updateSort(event) { emit('update:modelValue', { ...props.modelValue, sort: event.target.value }); }
const isFiltered = computed(() => Boolean(
    props.modelValue.search?.trim()
    || props.modelValue.categoryId !== null
    || props.modelValue.status !== 'all'
    || props.modelValue.sort !== 'default'
));
function handleReset() { emit('reset'); }
</script>

<template>
    <div class="filters-container">
        <!-- Barre de filtres et recherche -->
        <div class="filters">
            <!-- 1. Recherche par partie du nom d'un produit (insensible à la casse) -->
            <div class="search-field">
                <svg
                    aria-hidden="true"
                    class="icon"
                    fill="none"
                    height="18"
                    stroke="currentColor"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    viewBox="0 0 24 24"
                    width="18"
                >
                    <path d="m21 21-5-5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0" />
                </svg>
                <input
                    type="search"
                    :value="modelValue.search"
                    placeholder="Rechercher un produit (riz, sucre, huile...)"
                    aria-label="Recherche par nom de produit"
                    @input="updateSearch"
                />
                <button
                    v-if="modelValue.search"
                    type="button"
                    class="clear-search-btn"
                    aria-label="Effacer la recherche"
                    @click="
                        emit('update:modelValue', {
                            ...modelValue,
                            search: '',
                        })
                    "
                >
                    ×
                </button>
            </div>

            <!-- 2. Filtrage par catégorie -->
            <select
                :value="modelValue.categoryId ?? ''"
                aria-label="Filtrer par catégorie"
                @change="updateCategory"
            >
                <option value="">Toutes les catégories</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                    {{ cat.name }}
                </option>
            </select>

            <!-- 3. Filtres : Tous, Disponibles et En promotion -->
            <select
                :value="modelValue.status"
                aria-label="Filtrer par disponibilité ou promotion"
                @change="updateStatus"
            >
                <option value="all">Tous les produits</option>
                <option value="available">Disponibles uniquement</option>
                <option value="promo">En promotion uniquement</option>
            </select>

            <!-- 4. Tri par prix croissant, décroissant et ordre alphabétique -->
            <select
                :value="modelValue.sort"
                aria-label="Trier les produits"
                @change="updateSort"
            >
                <option value="default">Tri : Recommandés</option>
                <option value="price-asc">Prix : croissant</option>
                <option value="price-desc">Prix : décroissant</option>
                <option value="name-asc">Nom : A à Z</option>
            </select>

            <!-- 7. Bouton Réinitialiser les filtres -->
            <button
                v-if="isFiltered"
                type="button"
                class="btn secondary small-btn reset-btn"
                @click="handleReset"
            >
                <svg
                    aria-hidden="true"
                    class="icon"
                    fill="none"
                    height="14"
                    stroke="currentColor"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="1.7"
                    viewBox="0 0 24 24"
                    width="14"
                >
                    <path
                        d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"
                    />
                    <path d="M3 3v5h5" />
                </svg>
                Réinitialiser
            </button>
        </div>

        <!-- 6. Compteur de résultats -->
        <div class="filters-meta">
            <span class="results-badge">
                <strong>{{ resultCount }}</strong>
                {{ resultCount > 1 ? 'produits trouvés' : 'produit trouvé' }}
                <span v-if="resultCount !== totalCount" class="muted">
                    sur {{ totalCount }}
                </span>
            </span>
        </div>
    </div>
</template>

<style scoped>
.filters-container {
    margin-bottom: 24px;
}

.filters-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    margin-top: 10px;
    color: var(--muted);
}

.results-badge strong {
    color: var(--ink);
}

.clear-search-btn {
    border: none;
    background: transparent;
    font-size: 18px;
    line-height: 1;
    color: var(--muted);
    cursor: pointer;
    padding: 0 4px;
}

.clear-search-btn:hover {
    color: var(--ink);
}

.reset-btn {
    cursor: pointer;
}
</style>

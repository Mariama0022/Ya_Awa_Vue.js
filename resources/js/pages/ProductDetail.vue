<script setup>
import { ref, computed, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { getProductById } from '../services/marketApi';
import { formatPrice } from '../data/marketData';

const emit = defineEmits(['add-to-cart']);
const route = useRoute();
const router = useRouter();
function goBack() {
    if (window.history.state?.back) router.back();
    else router.push('/boutique');
}
function addToCart() {
    if (product.value && Number(product.value.stock) > 0) {
        emit('add-to-cart', product.value);
    }
}
const product = ref(null);
const isLoading = ref(true);
const errorMessage = ref(null);
let requestNumber = 0;
async function loadProduct(id) {
    const currentRequest = ++requestNumber;
    isLoading.value = true;
    errorMessage.value = null;
    product.value = null;
    window.scrollTo({ top: 0, behavior: 'smooth' });
    try {
        const result = await getProductById(id);
        if (currentRequest === requestNumber) product.value = result;
    } catch (error) {
        if (currentRequest === requestNumber) {
            errorMessage.value = error.message === 'Produit introuvable'
                ? "Ce produit n'existe pas ou n'est plus disponible au marché."
                : 'Une erreur est survenue lors de la récupération des détails du produit.';
        }
    } finally { if (currentRequest === requestNumber) isLoading.value = false; }
}
watch(() => route.params.id, (id) => { if (id) loadProduct(id); }, { immediate: true });
const stockStatus = computed(() => !product.value ? '' : Number(product.value.stock) <= 0 ? 'Rupture de stock' : Number(product.value.stock) <= 5 ? 'Stock faible' : 'Disponible');
const stockClass = computed(() => !product.value ? '' : Number(product.value.stock) <= 0 ? 'empty' : Number(product.value.stock) <= 5 ? 'low' : 'good');
const hasPromo = computed(() => !!product.value && Number(product.value.sale_price) > 0 && Number(product.value.sale_price) < Number(product.value.price));
const discountPercentage = computed(() => hasPromo.value ? Math.round((Number(product.value.price) - Number(product.value.sale_price)) / Number(product.value.price) * 100) : 0);
</script>

<template>
    <div class="page-space container">
        <!-- 4. Lien de retour à la boutique -->
        <button
            type="button"
            class="text-button back-link"
            aria-label="Retour à la boutique"
            @click="goBack"
        >
            <svg
                aria-hidden="true"
                class="icon"
                fill="none"
                height="16"
                stroke="currentColor"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="1.7"
                viewBox="0 0 24 24"
                width="16"
            >
                <path d="M19 12H5m7 7-7-7 7-7" />
            </svg>
            Retour à la boutique
        </button>

        <!-- 5. Indicateur de chargement pendant la récupération des données -->
        <div v-if="isLoading" class="state" role="status" aria-live="polite">
            <div class="spinner"></div>
            <h3>Chargement du produit...</h3>
            <p>Veuillez patienter pendant que nous préparons les détails.</p>
        </div>

        <!-- 3. Affichage d'une erreur compréhensible lorsque le produit n'existe pas -->
        <div
            v-else-if="errorMessage || !product"
            class="state state-error"
            role="alert"
        >
            <p class="giant-number">404</p>
            <h3>Produit introuvable</h3>
            <p>{{ errorMessage || "Le produit demandé n'existe pas." }}</p>
            <button type="button" class="btn mt" @click="goBack">
                Retourner à la boutique
            </button>
        </div>

        <!-- Fiche produit détaillée -->
        <article v-else class="product-detail">
            <!-- Grande photo du produit -->
            <div class="detail-image">
                <img
                    :src="product.image"
                    :alt="product.name"
                    width="500"
                    height="450"
                />
            </div>

            <!-- Informations et actions -->
            <div class="detail-info">
                <p
                    v-if="product.category"
                    class="overline"
                    :style="{ color: product.category.color }"
                >
                    Rayon {{ product.category.name }}
                </p>

                <h1>{{ product.name }}</h1>

                <!-- Origine du produit -->
                <p v-if="product.origin" class="eyebrow origin-tag">
                    <span></span>
                    Origine : {{ product.origin }}
                </p>

                <!-- Prix et remise promotionnelle -->
                <div class="detail-price mt">
                    <template v-if="hasPromo && product.sale_price">
                        <span class="promo-tag mb">
                            Promotion −{{ discountPercentage }} %
                        </span>
                        <del>{{ formatPrice(product.price) }}</del>
                        <strong class="sale-price">
                            {{ formatPrice(product.sale_price) }}
                        </strong>
                    </template>
                    <template v-else>
                        <strong>{{ formatPrice(product.price) }}</strong>
                    </template>
                    <small class="muted block">
                        Prix au {{ product.unit }}
                    </small>
                </div>

                <!-- Disponibilité et niveau de stock -->
                <div class="stock-status-box mt">
                    <span class="stock" :class="stockClass">
                        <span aria-hidden="true"></span>
                        {{ stockStatus }}
                    </span>
                    <span class="muted small">
                        ({{ product.stock }}
                        {{
                            product.stock > 1
                                ? 'unités restantes'
                                : 'unité restante'
                        }})
                    </span>
                </div>

                <!-- Description complète du produit -->
                <div class="description">
                    <p>
                        {{
                            product.description ||
                            'Produit frais et authentique, sélectionné chez nos producteurs partenaires.'
                        }}
                    </p>
                </div>

                <!-- Boutons d'action -->
                <div class="detail-actions mt">
                    <button
                        type="button"
                        class="btn"
                        :disabled="Number(product.stock) <= 0"
                        @click="addToCart"
                    >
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
                            <path
                                d="M6 7h12l2 14H4L6 7Zm3 0V5a3 3 0 0 1 6 0v2"
                            />
                        </svg>
                        {{
                            product.stock <= 0
                                ? 'Indisponible'
                                : 'Ajouter à mon marché'
                        }}
                    </button>

                    <button type="button" class="btn secondary" @click="goBack">
                        Continuer mes achats
                    </button>
                </div>
            </div>
        </article>
    </div>
</template>

<style scoped>
.back-link {
    cursor: pointer;
    font-size: 13px;
    margin-bottom: 24px;
}

.back-link:hover {
    text-decoration: underline;
}

.detail-info h1 {
    margin-top: 6px;
    margin-bottom: 12px;
}

.origin-tag {
    color: var(--green);
    margin-bottom: 18px;
}

.detail-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.stock-status-box {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

.sale-price {
    color: var(--brand);
}
</style>

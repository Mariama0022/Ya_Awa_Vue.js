<script setup>
import { computed } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { formatPrice } from '../data/marketData';

const props = defineProps({
    product: {
        type: Object,
        required: true,
        validator(product) {
            return product && product.id !== undefined && typeof product.name === 'string'
                && Number.isFinite(Number(product.price)) && Number.isFinite(Number(product.stock))
                && typeof product.unit === 'string' && typeof product.image === 'string';
        },
    },
});
const emit = defineEmits(['add-to-cart']);
const router = useRouter();
function openProduct(event) {
    if (event.target.closest('a, button')) return;
    router.push(`/produits/${props.product.id}`);
}
const stockStatus = computed(() => Number(props.product.stock) <= 0 ? 'Rupture' : Number(props.product.stock) <= 5 ? 'Stock faible' : 'Disponible');
const stockClass = computed(() => Number(props.product.stock) <= 0 ? 'empty' : Number(props.product.stock) <= 5 ? 'low' : 'good');
const hasPromo = computed(() => Number(props.product.sale_price) > 0 && Number(props.product.sale_price) < Number(props.product.price));
const discountPercentage = computed(() => hasPromo.value ? Math.round((Number(props.product.price) - Number(props.product.sale_price)) / Number(props.product.price) * 100) : 0);
const displayPrice = computed(() => formatPrice(props.product.price));
const displaySalePrice = computed(() => hasPromo.value ? formatPrice(props.product.sale_price) : '');
function handleAddToCart(event) { event.preventDefault(); event.stopPropagation(); if (Number(props.product.stock) > 0) emit('add-to-cart', props.product); }
</script>

<template>
    <article
        class="product-card"
        @click="openProduct"
        :class="{ 'out-of-stock': product.stock <= 0 }"
        :data-product-id="product.id"
    >
        <!-- Média du produit : Image liée dynamiquement avec alt renseigne -->
        <div class="product-media">
            <RouterLink
                :to="`/produits/${product.id}`"
                :aria-label="`Voir la fiche détaillée de ${product.name}`"
            >
                <img
                    :src="product.image"
                    :alt="product.name"
                    width="360"
                    height="240"
                    loading="lazy"
                />
            </RouterLink>

            <!-- Pastille Promo : affichée uniquement si promotion valide -->
            <span v-if="hasPromo" class="promo-tag">
                Promo −{{ discountPercentage }} %
            </span>
        </div>

        <!-- Corps de la carte -->
        <div class="product-body">
            <p v-if="product.origin" class="overline">
                {{ product.origin }}
            </p>

            <h3>
                <RouterLink :to="`/produits/${product.id}`">
                    {{ product.name }}
                </RouterLink>
            </h3>

            <!-- Unité de vente et quantité disponible -->
            <p class="muted small">
                {{ product.unit }} · {{ product.stock }} disponible(s)
            </p>

            <!-- Étiquette de disponibilité adaptée dynamiquement au niveau de stock -->
            <span class="stock" :class="stockClass">
                <span aria-hidden="true"></span>
                {{ stockStatus }}
            </span>

            <!-- Pied de carte : Prix et bouton d'ajout -->
            <div class="product-bottom">
                <div>
                    <!-- En promotion : ancien prix barré et nouveau prix -->
                    <template v-if="hasPromo">
                        <del>{{ displayPrice }}</del>
                        <strong>{{ displaySalePrice }}</strong>
                    </template>
                    <!-- Prix normal -->
                    <template v-else>
                        <strong>{{ displayPrice }}</strong>
                    </template>
                </div>

                <!-- Bouton d'ajout : désactivé si stock nul -->
                <button
                    type="button"
                    class="add-button"
                    :disabled="product.stock <= 0"
                    :aria-label="`Ajouter ${product.name} au panier`"
                    :title="
                        product.stock <= 0
                            ? 'Produit en rupture'
                            : 'Ajouter au panier'
                    "
                    @click="handleAddToCart"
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
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                </button>
            </div>
        </div>
    </article>
</template>

<style scoped>
/* Animation discrète au survol de la carte (Demande 02) */
.product-card {
    transition:
        transform 0.22s cubic-bezier(0.16, 1, 0.3, 1),
        box-shadow 0.22s cubic-bezier(0.16, 1, 0.3, 1),
        border-color 0.22s ease;
}

.product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 28px rgba(34, 43, 23, 0.08);
    border-color: color-mix(in srgb, var(--brand) 40%, var(--line));
}

.product-card.out-of-stock {
    opacity: 0.85;
}

.product-media img {
    transition: transform 0.25s ease;
}

.product-card:hover .product-media img {
    transform: scale(1.03);
}

.product-card h3 a {
    color: inherit;
    text-decoration: none;
    transition: color 0.15s ease;
}

.product-card h3 a:hover {
    color: var(--brand);
}
</style>

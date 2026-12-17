<script setup>
import { nextTick, ref } from 'vue';
import { trackOrder } from '../services/marketApi';
import { formatPrice } from '../data/marketData';

const form = ref({ reference: '', phone: '' });
const referenceInput = ref(null);
const resultHeading = ref(null);
const isLoading = ref(false);
const errorMessage = ref('');
const order = ref(null);

async function submitTracking() {
    errorMessage.value = '';
    order.value = null;

    if (!form.value.reference.trim() || !form.value.phone.trim()) {
        errorMessage.value = 'Saisissez la référence et le téléphone associé à votre compte.';
        return;
    }

    isLoading.value = true;

    try {
        order.value = await trackOrder({
            reference: form.value.reference.trim(),
            phone: form.value.phone.trim(),
        });
        await nextTick();
        resultHeading.value?.focus();
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isLoading.value = false;
    }
}

async function searchAnotherOrder() {
    order.value = null;
    errorMessage.value = '';
    await nextTick();
    referenceInput.value?.focus();
}

function formatDate(value) {
    if (!value) return null;

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return null;

    return new Intl.DateTimeFormat('fr-FR', {
        dateStyle: 'long',
        timeStyle: 'short',
    }).format(date);
}
</script>

<template>
    <div class="container narrow page-space order-tracking-page">
        <template v-if="!order">
            <h1>Suivre ma commande</h1>
            <p class="tracking-intro">Saisissez votre référence de commande et le téléphone associé à votre compte.</p>

            <form class="panel tracking-form" @submit.prevent="submitTracking">
                <label class="field" for="tracking-reference">
                    Référence de commande
                    <input
                        id="tracking-reference"
                        ref="referenceInput"
                        v-model="form.reference"
                        name="reference"
                        type="text"
                        autocomplete="off"
                        placeholder="Ex. TM-2026-001"
                        required
                        :disabled="isLoading"
                    />
                </label>

                <label class="field" for="tracking-phone">
                    Téléphone du compte
                    <input
                        id="tracking-phone"
                        v-model="form.phone"
                        name="phone"
                        type="tel"
                        autocomplete="tel"
                        placeholder="Le numéro utilisé lors de la commande"
                        required
                        :disabled="isLoading"
                    />
                </label>

                <p v-if="errorMessage" class="notice danger" role="alert" aria-live="assertive">
                    {{ errorMessage }}
                </p>

                <button class="btn tracking-submit" type="submit" :disabled="isLoading">
                    <span v-if="isLoading" class="spinner" aria-hidden="true"></span>
                    {{ isLoading ? 'Recherche en cours…' : 'Rechercher ma commande' }}
                </button>
            </form>
        </template>

        <section v-else class="tracking-result" aria-labelledby="tracking-result-title">
            <button class="text-button back-link" type="button" @click="searchAnotherOrder">
                ← Rechercher une autre commande
            </button>

            <div class="result-heading">
                <div>
                    <h1 id="tracking-result-title" ref="resultHeading" tabindex="-1">Commande {{ order.reference }}</h1>
                    <p v-if="formatDate(order.created_at)" class="muted">Commandée le {{ formatDate(order.created_at) }}</p>
                </div>
                <span class="status-badge" :class="order.status.tone">{{ order.status.label }}</span>
            </div>

            <section class="panel status-panel" aria-labelledby="order-status-heading">
                <h2 id="order-status-heading">Statut de la commande</h2>
                <p>{{ order.status.label }}</p>
            </section>

            <section class="order-items-section" aria-labelledby="order-items-heading">
                <h2 id="order-items-heading">Articles commandés</h2>
                <ul class="tracking-items">
                    <li v-for="(item, index) in order.items" :key="`${item.name}-${index}`" class="tracking-item">
                        <div class="tracking-item-name">
                            <strong>{{ item.name }}</strong>
                            <span class="muted">{{ item.quantity }} × {{ item.unit_price ? formatPrice(item.unit_price) : '' }} <span v-if="item.unit">/ {{ item.unit }}</span></span>
                        </div>
                        <strong class="tracking-line-total">{{ formatPrice(item.line_total) }}</strong>
                    </li>
                </ul>
            </section>

            <dl class="tracking-total">
                <dt>Total de la commande</dt>
                <dd>{{ formatPrice(order.total) }}</dd>
            </dl>
        </section>
    </div>
</template>

<style scoped>
.order-tracking-page {
    max-width: 760px;
}

.tracking-intro {
    max-width: 60ch;
    color: var(--muted);
    margin-bottom: 24px;
}

.tracking-form {
    display: grid;
    gap: 18px;
}

.tracking-form input {
    width: 100%;
    margin-top: 4px;
}

.tracking-submit {
    justify-self: start;
    min-height: 46px;
}

.tracking-submit .spinner {
    width: 17px;
    height: 17px;
    border-color: #ffffff55;
    border-top-color: white;
}

.result-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 18px;
    margin-bottom: 24px;
}

.result-heading h1 {
    overflow-wrap: anywhere;
}

.result-heading p {
    margin-bottom: 0;
}

.status-panel {
    margin-bottom: 30px;
}

.status-panel h2,
.order-items-section h2 {
    font-size: 18px;
    margin-bottom: 14px;
}

.status-panel p {
    font-size: 18px;
    font-weight: 650;
    margin-bottom: 0;
}

.tracking-items {
    list-style: none;
    margin: 0;
    padding: 0;
}

.tracking-item {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    padding: 15px 0;
    border-bottom: 1px solid var(--line);
}

.tracking-item-name {
    display: grid;
    gap: 5px;
}

.tracking-item-name span {
    font-size: 13px;
}

.tracking-line-total {
    white-space: nowrap;
}

.tracking-total {
    display: flex;
    justify-content: space-between;
    gap: 20px;
    padding-top: 18px;
    margin-top: 10px;
    border-top: 1px solid var(--line);
    font-weight: 700;
}

.tracking-total dd {
    margin: 0;
    white-space: nowrap;
}

@media (max-width: 600px) {
    .tracking-submit {
        width: 100%;
    }

    .result-heading {
        flex-direction: column;
    }
}
</style>

<script setup>
import { onMounted, ref } from 'vue';
import { getCurrentAdmin, loginAdmin, logoutAdmin } from '../services/marketApi';

const email = ref('');
const password = ref('');
const admin = ref(null);
const isCheckingSession = ref(true);
const isSubmitting = ref(false);
const errorMessage = ref('');
const logoutError = ref('');

onMounted(async () => {
    try {
        admin.value = await getCurrentAdmin();
    } catch (error) {
        if (error.status !== 401) errorMessage.value = error.message;
    } finally {
        isCheckingSession.value = false;
    }
});

async function submitLogin() {
    isSubmitting.value = true;
    errorMessage.value = '';

    try {
        admin.value = await loginAdmin({ email: email.value, password: password.value });
        password.value = '';
    } catch (error) {
        errorMessage.value = error.message;
    } finally {
        isSubmitting.value = false;
    }
}

async function submitLogout() {
    logoutError.value = '';

    try {
        await logoutAdmin();
        admin.value = null;
        password.value = '';
    } catch (error) {
        logoutError.value = error.message;
    }
}
</script>

<template>
    <div class="container narrow page-space admin-login-page">
        <div v-if="isCheckingSession" class="state" role="status" aria-live="polite">
            <div class="spinner" aria-hidden="true"></div>
            <p>Vérification de votre session…</p>
        </div>

        <section v-else-if="admin" class="panel admin-session" aria-labelledby="admin-title">
            <h1 id="admin-title">Vous êtes connecté à l’espace Awa</h1>
            <p class="admin-identity">{{ admin.name }} · {{ admin.email }}</p>
            <p class="muted">Votre session administrateur est ouverte.</p>
            <p v-if="logoutError" class="notice danger" role="alert">{{ logoutError }}</p>
            <button class="btn secondary" type="button" @click="submitLogout">Se déconnecter</button>
        </section>

        <section v-else aria-labelledby="admin-title">
            <h1 id="admin-title">Connexion à l’espace Awa</h1>
            <p class="admin-login-intro">Connectez-vous avec votre compte administrateur.</p>

            <form class="panel admin-login-form" @submit.prevent="submitLogin">
                <label class="field" for="admin-email">
                    Adresse email
                    <input
                        id="admin-email"
                        v-model="email"
                        type="email"
                        name="email"
                        autocomplete="username"
                        required
                        :disabled="isSubmitting"
                    />
                </label>

                <label class="field" for="admin-password">
                    Mot de passe
                    <input
                        id="admin-password"
                        v-model="password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        required
                        :disabled="isSubmitting"
                    />
                </label>

                <p v-if="errorMessage" class="notice danger" role="alert" aria-live="assertive">
                    {{ errorMessage }}
                </p>

                <button class="btn admin-login-submit" type="submit" :disabled="isSubmitting">
                    <span v-if="isSubmitting" class="spinner" aria-hidden="true"></span>
                    {{ isSubmitting ? 'Connexion en cours…' : 'Se connecter' }}
                </button>
            </form>
        </section>
    </div>
</template>

<style scoped>
.admin-login-page {
    max-width: 560px;
}

.admin-login-intro,
.admin-identity {
    color: var(--muted);
    max-width: 60ch;
    margin-bottom: 24px;
}

.admin-login-form {
    display: grid;
    gap: 18px;
}

.admin-login-form input {
    width: 100%;
    margin-top: 4px;
}

.admin-login-submit {
    justify-self: start;
    min-height: 46px;
}

.admin-login-submit .spinner {
    width: 17px;
    height: 17px;
    border-color: #ffffff55;
    border-top-color: white;
}

.admin-session .admin-identity {
    margin-bottom: 8px;
}

@media (max-width: 600px) {
    .admin-login-submit {
        width: 100%;
    }
}
</style>

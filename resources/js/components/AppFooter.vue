<script setup>
import { RouterLink } from 'vue-router';
defineProps({ store: { type: Object, required: true } });
</script>

<template>
    <footer class="site-footer container" data-component="AppFooter">
        <div>
            <strong>
                teranga
                <span>market.</span>
            </strong>
            <p>
                {{
                    store.description ||
                    'Une boutique de quartier. Toute la teranga.'
                }}
            </p>
        </div>

        <div class="footer-links">
            <RouterLink to="/boutique">Boutique</RouterLink>
            <RouterLink to="/boutique#page-top">Haut de page</RouterLink>
        </div>

        <p>
            {{ store.name }} · {{ store.location || 'Dakar, Sénégal' }}
            <br />
            M. Aly Tall Niang · Projet Vue 3
        </p>
    </footer>
</template>

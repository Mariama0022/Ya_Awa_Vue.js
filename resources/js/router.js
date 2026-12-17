import { createRouter, createWebHistory } from 'vue-router';

const routes = [
    { path: '/', redirect: '/boutique' },
    { path: '/boutique', name: 'boutique', component: () => import('./pages/Home.vue'), meta: { title: 'Le marché — Teranga Market' } },
    { path: '/produits/:id', name: 'product-detail', component: () => import('./pages/ProductDetail.vue'), meta: { title: 'Fiche produit — Teranga Market' } },
    { path: '/suivre', name: 'order-tracking', component: () => import('./pages/OrderTracking.vue'), meta: { title: 'Suivre ma commande — Teranga Market' } },
    { path: '/admin', name: 'admin-login', component: () => import('./pages/AdminLogin.vue'), meta: { title: 'Espace Awa — Teranga Market', storeActions: false } },
    { path: '/produit/:id', redirect: (to) => `/produits/${to.params.id}` },
    { path: '/:pathMatch(.*)*', redirect: '/boutique' },
];
const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) return savedPosition;
        if (to.hash) return { el: to.hash, behavior: 'smooth' };
        return { top: 0, behavior: 'smooth' };
    },
});
router.afterEach((to) => { document.title = `${to.meta.title || 'Teranga Market'}`; });
export default router;

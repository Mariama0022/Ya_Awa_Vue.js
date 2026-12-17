import { defaultCategories, defaultProducts, defaultStoreInfo } from '../data/marketData';

export async function getStoreInfo() {
    try {
        const response = await fetch('/api/store', { headers: { Accept: 'application/json' } });
        if (response.ok) return await response.json();
    } catch (error) { console.warn('API boutique indisponible, données locales utilisées.', error); }
    return defaultStoreInfo;
}

export async function getCategories() {
    try {
        const response = await fetch('/api/categories', { headers: { Accept: 'application/json' } });
        if (response.ok) {
            const data = await response.json();
            if (Array.isArray(data) && data.length > 0) return data;
        }
    } catch (error) { console.warn('API catégories indisponible.', error); }
    return defaultCategories;
}

export async function getProducts(options = {}) {
    try {
        const url = new URL('/api/products', window.location.origin);
        if (options.categoryId) url.searchParams.set('category_id', String(options.categoryId));
        if (options.featured !== undefined) url.searchParams.set('featured', String(options.featured));
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (response.ok) {
            const data = await response.json();
            if (Array.isArray(data) && data.length > 0) return data;
        }
    } catch (error) { console.warn('API produits indisponible, données locales utilisées.', error); }
    let result = defaultProducts.filter((product) => product.active !== false);
    if (options.categoryId) result = result.filter((product) => Number(product.category_id) === Number(options.categoryId));
    if (options.featured !== undefined) result = result.filter((product) => Boolean(product.featured) === options.featured);
    return result;
}

export async function getProductById(id) {
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) throw new Error('Produit introuvable');

    const fallback = defaultProducts.find((item) => Number(item.id) === numericId && item.active !== false);

    try {
        const response = await fetch(`/api/products/${numericId}`, { headers: { Accept: 'application/json' } });
        if (response.ok) return await response.json();

        if (response.status === 404) throw new Error('Produit introuvable');

        if (fallback) {
            console.warn('API produit indisponible, données locales utilisées.');
            return fallback;
        }
        throw new Error('Impossible de récupérer ce produit.');
    } catch (error) {
        if (error.message === 'Produit introuvable') throw error;
        console.warn('API produit indisponible, données locales utilisées.', error);
        if (fallback) return fallback;
        throw new Error('Impossible de récupérer ce produit.');
    }
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function requestPrivateJson(url, options = {}) {
    let response;

    try {
        response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                ...(options.headers ?? {}),
            },
        });
    } catch {
        throw new Error('Impossible de joindre le serveur. Réessayez.');
    }

    let payload = {};
    try {
        payload = await response.json();
    } catch {
        // Les réponses d'erreur sans JSON sont traduites par leur code HTTP ci-dessous.
    }

    if (!response.ok) {
        const message = response.status === 429
            ? 'Trop de tentatives. Réessayez dans une minute.'
            : payload.message || 'La demande n’a pas abouti. Réessayez.';
        const error = new Error(message);
        error.status = response.status;
        throw error;
    }

    return payload;
}

export async function trackOrder({ reference, phone }) {
    const payload = await requestPrivateJson('/api/order-tracking', {
        method: 'POST',
        body: JSON.stringify({ reference, phone }),
    });

    return payload.order;
}

export async function getCurrentAdmin() {
    const payload = await requestPrivateJson('/api/auth/me');

    return payload.user;
}

export async function loginAdmin(credentials) {
    const payload = await requestPrivateJson('/api/auth/login', {
        method: 'POST',
        body: JSON.stringify(credentials),
    });

    return payload.user;
}

export async function logoutAdmin() {
    const payload = await requestPrivateJson('/api/auth/logout', {
        method: 'POST',
        body: JSON.stringify({}),
    });

    if (payload.csrf_token) {
        document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', payload.csrf_token);
    }
}

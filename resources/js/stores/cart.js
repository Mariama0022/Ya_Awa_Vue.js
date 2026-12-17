import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

export const useCartStore = defineStore('cart', () => {
    const items = ref([]);
    const count = computed(() => items.value.reduce((sum, item) => sum + item.quantity, 0));
    const total = computed(() => items.value.reduce((sum, item) => sum + effectivePrice(item.product) * item.quantity, 0));
    function effectivePrice(product) {
        const sale = Number(product.sale_price);
        return sale > 0 && sale < Number(product.price) ? sale : Number(product.price);
    }
    function add(product) {
        const stock = Number(product?.stock);
        if (!product || stock <= 0) return false;

        const existing = items.value.find((item) => Number(item.product.id) === Number(product.id));
        if (existing) {
            const previousQuantity = existing.quantity;
            existing.product = product;
            existing.quantity = Math.min(previousQuantity + 1, stock);
            return existing.quantity > previousQuantity;
        }

        items.value.push({ product, quantity: 1 });
        return true;
    }
    function increase(id) {
        const item = items.value.find((line) => Number(line.product.id) === Number(id));
        if (item && item.quantity < Number(item.product.stock)) item.quantity++;
    }
    function decrease(id) {
        const item = items.value.find((line) => Number(line.product.id) === Number(id));
        if (!item) return;
        item.quantity--;
        if (item.quantity <= 0) remove(id);
    }
    function remove(id) { items.value = items.value.filter((item) => Number(item.product.id) !== Number(id)); }
    function clear() { items.value = []; }
    return { items, count, total, add, increase, decrease, remove, clear, effectivePrice };
});

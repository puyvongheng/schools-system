<template>
    <a-drawer :open="open" @close="$emit('close')" :placement="isMobile ? 'bottom' : 'right'"
        :width="isMobile ? '100%' : 450" :height="isMobile ? '80%' : '100%'" :closable="false"
        class="modern-variant-drawer" :bodyStyle="{ padding: '0', display: 'flex', flexDirection: 'column' }">
        <div class="drawer-header">
            <div class="header-content">
                <h3 class="header-title">Select Options</h3>
                <p class="header-subtitle">Choose your preferred variants</p>
            </div>
            <button class="drawer-close-btn" @click="$emit('close')">
                <CloseOutlined />
            </button>
        </div>

        <div class="drawer-body custom-scroll">
            <div v-if="loadingProduct" class="loading-state">
                <a-spin size="large" />
            </div>

            <div v-else-if="productData">
                <div class="product-summary">
                    <img :src="imageSrc(productData.image)" class="summary-img" />
                    <div class="summary-info">
                        <div class="summary-name">{{ productData.name }}</div>
                        <div class="summary-price">{{ getPriceRange() }}</div>
                    </div>
                </div>

                <div class="section-label">Available Options</div>

                <div v-if="hasVariants" class="variant-stack">
                    <div v-for="variant in productData.variants" :key="variant.id" class="v-card"
                        :class="{ 'v-selected': quantities[variant.id] > 0, 'v-disabled': variant.stock === 0 }">
                        <div class="v-card-left">
                            <img :src="imageSrc(variant.images?.[0]?.image_path) || imageSrc(productData.image)"
                                class="v-img" />
                            <div class="v-details">
                                <span class="v-name">{{ variant.variant_name }}</span>
                                <span class="v-price">${{ variant.price }}</span>
                                <span class="v-stock" :class="variant.stock > 0 ? 'in' : 'out'">
                                    {{ variant.stock > 0 ? `${variant.stock} in stock` : 'Out of Stock' }}
                                </span>
                            </div>
                        </div>

                        <div class="v-action">
                            <div v-if="variant.stock > 0" class="mini-stepper">
                                <button class="s-btn" @click="decreaseQty(variant.id)">−</button>
                                <span class="s-value">{{ quantities[variant.id] || 0 }}</span>
                                <button class="s-btn" @click="increaseQty(variant.id)"
                                    :disabled="quantities[variant.id] >= variant.stock">+</button>
                            </div>
                            <span v-else class="out-tag">Sold Out</span>
                        </div>
                    </div>
                </div>

                <div v-else class="simple-qty-box">
                    <div class="qty-label">Quantity</div>
                    <div class="mini-stepper large">
                        <button class="s-btn" @click="singleQty--" :disabled="singleQty <= 1">−</button>
                        <span class="s-value">{{ singleQty }}</span>
                        <button class="s-btn" @click="singleQty++">+</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="drawer-footer">
            <div class="footer-summary">
                <span class="f-label">Total Amount</span>
                <div class="f-price-row">
                    <span class="f-price">${{ totalPrice.toFixed(2) }}</span>
                    <span class="f-count" v-if="totalQuantity > 0">{{ totalQuantity }} units</span>
                </div>
            </div>

            <a-button type="primary" block size="large" class="main-submit-btn" :loading="loadingSubmit"
                :disabled="totalQuantity === 0" @click="handleSubmit">
                Confirm & Add to Cart
            </a-button>
        </div>
    </a-drawer>

</template>

<script setup>
    import { ref, computed, watch, onMounted, onUnmounted } from "vue";
    import axios from "axios";
    import { message } from "ant-design-vue";
    import { CloseOutlined } from '@ant-design/icons-vue';

    const props = defineProps({ product: Object, open: Boolean });
    const emit = defineEmits(["close", "added"]);

    const productData = ref(null);
    const loadingProduct = ref(false);
    const loadingSubmit = ref(false);
    const quantities = ref({});
    const singleQty = ref(1);
    const isMobile = ref(window.innerWidth <= 768);

    // 📱 Handle Window Resize
    const updateBreakpoint = () => { isMobile.value = window.innerWidth <= 768; };
    onMounted(() => window.addEventListener('resize', updateBreakpoint));
    onUnmounted(() => window.removeEventListener('resize', updateBreakpoint));

    const imageSrc = (img) => {
        if (!img) return 'https://via.placeholder.com/100';
        return img.startsWith("http") ? img : `/storage/${img}`;
    };

    const loadProduct = async () => {
        if (!props.product?.id) return;
        loadingProduct.value = true;
        try {
            const res = await axios.get(`/products/${props.product.id}`);
            productData.value = res.data;
            quantities.value = {};
            singleQty.value = 1;
            if (productData.value.variants) {
                productData.value.variants.forEach(v => quantities.value[v.id] = 0);
            }
        } catch (err) { message.error("Failed to load"); }
        loadingProduct.value = false;
    };

    watch(() => props.open, (isOpen) => { if (isOpen) loadProduct(); });

    const hasVariants = computed(() => productData.value?.variants?.length > 0);
    const totalQuantity = computed(() => hasVariants.value ? Object.values(quantities.value).reduce((s, v) => s + v, 0) : singleQty.value);
    const totalPrice = computed(() => {
        if (!productData.value) return 0;
        if (!hasVariants.value) return productData.value.price * singleQty.value;
        return productData.value.variants.reduce((s, v) => s + (v.price * (quantities.value[v.id] || 0)), 0);
    });

    const getPriceRange = () => {
        if (!hasVariants.value) return `$${productData.value.price}`;
        const prices = productData.value.variants.map(v => v.price);
        return `$${Math.min(...prices)} - $${Math.max(...prices)}`;
    };

    const increaseQty = (id) => quantities.value[id]++;
    const decreaseQty = (id) => { if (quantities.value[id] > 0) quantities.value[id]--; };


    import { usePage } from '@inertiajs/vue3';

    const page = usePage(); // access auth info



    const handleSubmit = async () => {
            if (!page.props.auth.user) {
            window.location.href = '/login';
            return;
        }
        
        loadingSubmit.value = true;
        try {
            if (hasVariants.value) {
                const items = productData.value.variants
                    .filter(v => quantities.value[v.id] > 0)
                    .map(v => ({ variant_id: v.id, qty: quantities.value[v.id] }));
                for (const item of items) await axios.post("/cart/add", item);
            } else {
                await axios.post("/cart/add", { product_id: productData.value.id, qty: singleQty.value });
            }
            message.success("Added to Cart");
            emit("added");
            emit("close");
        } catch (e) { message.error("Error adding to cart"); }
        loadingSubmit.value = false;
    };
</script>

<style scoped>

    /* 🟢 Header Section */
    .drawer-header {
        padding: 20px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        background: #fff;
        border-bottom: 1px solid #f3f4f6;
    }

    .header-title {
        margin: 0;
        font-size: 18px;
        font-weight: 800;
        color: #111827;
    }

    .header-subtitle {
        margin: 0;
        font-size: 13px;
        color: #6b7280;
    }

    .drawer-close-btn {
        background: #f3f4f6;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #374151;
    }

    /* 🟡 Body Section */
    .drawer-body {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
    }

    .product-summary {
        display: flex;
        gap: 15px;
        background: #f9fafb;
        padding: 12px;
        border-radius: 12px;
        margin-bottom: 24px;
    }

    .summary-img {
        width: 64px;
        height: 64px;
        border-radius: 8px;
        object-fit: cover;
    }

    .summary-name {
        font-weight: 700;
        color: #111827;
        margin-bottom: 4px;
    }

    .summary-price {
        color: #2563eb;
        font-weight: 800;
        font-size: 16px;
    }

    .section-label {
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 12px;
        color: #374151;
    }

    /* 🎨 Variant Cards */
    .variant-stack {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .v-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px;
        border: 1.5px solid #f3f4f6;
        border-radius: 16px;
        transition: 0.2s;
    }

    .v-selected {
        border-color: #3b82f6;
        background: #eff6ff;
    }

    .v-disabled {
        opacity: 0.5;
        background: #f9fafb;
    }

    .v-card-left {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    .v-img {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        object-fit: cover;
    }

    .v-details {
        display: flex;
        flex-direction: column;
    }

    .v-name {
        font-size: 14px;
        font-weight: 600;
        color: #1f2937;
    }

    .v-price {
        font-size: 13px;
        font-weight: 700;
        color: #2563eb;
    }

    .v-stock {
        font-size: 11px;
    }

    .v-stock.in {
        color: #10b981;
    }

    .v-stock.out {
        color: #ef4444;
    }

    /* 🎮 Stepper */
    .mini-stepper {
        display: flex;
        align-items: center;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 20px;
        padding: 2px;
    }

    .s-btn {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        border: none;
        background: transparent;
        cursor: pointer;
        font-weight: bold;
    }

    .s-btn:hover:not(:disabled) {
        background: #f3f4f6;
    }

    .s-value {
        width: 28px;
        text-align: center;
        font-weight: 700;
        font-size: 14px;
    }

    /* 🔴 Footer */
    .drawer-footer {
        padding: 20px;
        border-top: 1px solid #f3f4f6;
        background: #fff;
    }

    .footer-summary {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 16px;
    }

    .f-label {
        font-size: 13px;
        color: #6b7280;
        font-weight: 500;
    }

    .f-price {
        font-size: 24px;
        font-weight: 900;
        color: #111827;
        line-height: 1;
        display: block;
    }

    .f-count {
        font-size: 12px;
        color: #3b82f6;
        font-weight: 600;
    }

    .main-submit-btn {
        height: 52px !important;
        border-radius: 16px !important;
        font-weight: 700 !important;
        font-size: 16px !important;
        box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.2);
    }

    .custom-scroll::-webkit-scrollbar {
        width: 4px;
    }

    .custom-scroll::-webkit-scrollbar-thumb {
        border-radius: 10px;
    }

    /* Mobile Bottom Sheet Styles */
    :deep(.ant-drawer-bottom .ant-drawer-content) {
        border-radius: 24px 24px 0 0;
    }
</style>

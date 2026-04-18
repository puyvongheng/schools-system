<template>
    <a-drawer
        :open="open"
        @close="$emit('close')"
        :placement="isMobile ? 'bottom' : 'right'"
        :width="isMobile ? '100%' : 480"
        :height="isMobile ? '85%' : '100%'"
        :closable="false"
        :bodyStyle="{ padding: '0', display: 'flex', flexDirection: 'column', overflow: 'hidden' }"
    >

        <!-- ─── HEADER ─────────────────────────────────────────── -->
        <div class="drawer-header">
            <a-row align="middle" justify="space-between" style="width:100%;">
                <a-col :flex="1">
                    <a-typography-title :level="4" style="margin:0;">Select Options</a-typography-title>
                    <a-typography-text type="secondary" style="font-size:13px;">Choose your preferred variants</a-typography-text>
                </a-col>
                <a-col>
                    <a-button shape="circle" type="text" @click="$emit('close')">
                        <template #icon><CloseOutlined /></template>
                    </a-button>
                </a-col>
            </a-row>
        </div>

        <!-- ─── BODY ──────────────────────────────────────────── -->
        <div class="drawer-body custom-scroll">

            <!-- Loading -->
            <div v-if="loadingProduct" style="padding: 48px; text-align: center;">
                <a-spin size="large" tip="Loading product..." />
            </div>

            <div v-else-if="productData">

                <!-- Product Summary -->
                <a-card :bordered="false" class="product-summary-card">
                    <a-row :gutter="16" align="middle">
                        <a-col :flex="'72px'">
                            <a-image
                                :src="imageSrc(productData.image)"
                                :preview="false"
                                :width="64"
                                :height="64"
                                style="border-radius: 10px; object-fit: cover;"
                            />
                        </a-col>
                        <a-col :flex="1">
                            <a-typography-text strong style="font-size:15px; display:block; line-height:1.3;">
                                {{ productData.name }}
                            </a-typography-text>
                            <a-typography-text style="color: #2563eb; font-weight: 800; font-size: 16px;">
                                {{ getPriceRange() }}
                            </a-typography-text>
                        </a-col>
                    </a-row>
                </a-card>

                <a-divider style="margin: 12px 0;" />

                <!-- Section Label -->
                <a-typography-text strong style="font-size:14px; display:block; margin-bottom:12px;">
                    Available Options
                </a-typography-text>

                <!-- Variant Cards -->
                <div v-if="hasVariants">
                    <a-card
                        v-for="variant in productData.variants"
                        :key="variant.id"
                        class="variant-card"
                        :class="{
                            'variant-selected': quantities[variant.id] > 0,
                            'variant-disabled': variant.stock === 0
                        }"
                        size="small"
                        :bordered="true"
                        style="margin-bottom: 10px; border-radius: 14px;"
                    >
                        <a-row align="middle" :gutter="12">
                            <!-- Image -->
                            <a-col :flex="'56px'">
                                <a-image
                                    :src="imageSrc(variant.images?.[0]?.image_path) || imageSrc(productData.image)"
                                    :preview="false"
                                    :width="48"
                                    :height="48"
                                    style="border-radius: 8px; object-fit: cover;"
                                />
                            </a-col>

                            <!-- Info -->
                            <a-col :flex="1">
                                <a-row>
                                    <a-col :span="24">
                                        <a-typography-text strong style="font-size:14px;">
                                            {{ variant.variant_name }}
                                        </a-typography-text>
                                    </a-col>
                                    <a-col :span="24">
                                        <a-space size="small">
                                            <a-typography-text style="color: #2563eb; font-weight:700; font-size:13px;">
                                                ${{ variant.price }}
                                            </a-typography-text>
                                            <a-tag :color="variant.stock > 0 ? 'success' : 'error'" style="margin:0;">
                                                {{ variant.stock > 0 ? `${variant.stock} left` : 'Out of Stock' }}
                                            </a-tag>
                                        </a-space>
                                    </a-col>
                                </a-row>
                            </a-col>

                            <!-- Qty Stepper -->
                            <a-col :flex="'auto'" style="text-align:right;">
                                <div v-if="variant.stock > 0" class="mini-stepper">
                                    <a-button size="small" shape="circle" type="text" @click="decreaseQty(variant.id)">−</a-button>
                                    <span class="s-value">{{ quantities[variant.id] || 0 }}</span>
                                    <a-button size="small" shape="circle" type="primary"
                                        :disabled="quantities[variant.id] >= variant.stock"
                                        @click="increaseQty(variant.id)">+</a-button>
                                </div>
                                <a-tag v-else color="default">Sold Out</a-tag>
                            </a-col>
                        </a-row>
                    </a-card>
                </div>

                <!-- Simple Qty (no variants) -->
                <div v-else>
                    <a-card :bordered="false" style="text-align:center; padding: 16px;">
                        <a-typography-text type="secondary" style="display:block; margin-bottom: 12px;">
                            Quantity
                        </a-typography-text>
                        <a-row justify="center" align="middle" :gutter="16">
                            <a-col>
                                <a-button shape="circle" :disabled="singleQty <= 1" @click="singleQty--">−</a-button>
                            </a-col>
                            <a-col>
                                <a-typography-title :level="3" style="margin:0; min-width: 40px; text-align:center;">
                                    {{ singleQty }}
                                </a-typography-title>
                            </a-col>
                            <a-col>
                                <a-button shape="circle" type="primary" @click="singleQty++">+</a-button>
                            </a-col>
                        </a-row>
                    </a-card>
                </div>

            </div>
        </div>

        <!-- ─── FOOTER ────────────────────────────────────────── -->
        <div class="drawer-footer">
            <a-row justify="space-between" align="middle" style="margin-bottom: 14px;">
                <a-col>
                    <a-typography-text type="secondary">Total Amount</a-typography-text>
                </a-col>
                <a-col style="text-align:right;">
                    <a-typography-title :level="3" style="margin:0; line-height:1;">
                        ${{ totalPrice.toFixed(2) }}
                    </a-typography-title>
                    <a-tag v-if="totalQuantity > 0" color="blue">{{ totalQuantity }} units</a-tag>
                </a-col>
            </a-row>

            <a-button
                type="primary"
                block
                size="large"
                class="main-submit-btn"
                :loading="loadingSubmit"
                :disabled="totalQuantity === 0"
                @click="handleSubmit"
            >
                <template #icon>
                    <ShoppingCartOutlined v-if="mode === 'cart'" />
                    <ThunderboltOutlined v-else />
                </template>
                {{ mode === 'cart' ? 'Confirm & Add to Cart' : 'Proceed to Checkout' }}
            </a-button>
        </div>

    </a-drawer>
</template>

<script setup>
    import { ref, computed, watch, onMounted, onUnmounted } from "vue";
    import axios from "axios";
    import { message } from "ant-design-vue";
    import { CloseOutlined, ShoppingCartOutlined, ThunderboltOutlined } from '@ant-design/icons-vue';
    import { usePage, router } from '@inertiajs/vue3';

    const props = defineProps({ 
        product: Object, 
        open: Boolean,
        mode: { type: String, default: 'cart' } // 'cart' or 'buy'
    });
    const emit = defineEmits(["close", "added"]);

    const productData    = ref(null);
    const loadingProduct = ref(false);
    const loadingSubmit  = ref(false);
    const quantities     = ref({});
    const singleQty      = ref(1);
    const isMobile       = ref(window.innerWidth <= 768);
    const page           = usePage();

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
            quantities.value  = {};
            singleQty.value   = 1;
            if (productData.value.variants) {
                productData.value.variants.forEach(v => quantities.value[v.id] = 0);
            }
        } catch (err) { message.error("Failed to load product"); }
        loadingProduct.value = false;
    };

    watch(() => props.open, (isOpen) => { if (isOpen) loadProduct(); });

    const hasVariants    = computed(() => productData.value?.variants?.length > 0);
    const totalQuantity  = computed(() => hasVariants.value ? Object.values(quantities.value).reduce((s, v) => s + v, 0) : singleQty.value);
    const totalPrice     = computed(() => {
        if (!productData.value) return 0;
        if (!hasVariants.value) return productData.value.price * singleQty.value;
        return productData.value.variants.reduce((s, v) => s + (v.price * (quantities.value[v.id] || 0)), 0);
    });

    const getPriceRange = () => {
        if (!hasVariants.value) return `$${productData.value.price}`;
        const prices = productData.value.variants.map(v => v.price);
        return `$${Math.min(...prices)} – $${Math.max(...prices)}`;
    };

    const increaseQty = (id) => quantities.value[id]++;
    const decreaseQty = (id) => { if (quantities.value[id] > 0) quantities.value[id]--; };

    const handleSubmit = async () => {
        if (!page.props.auth?.user) { window.location.href = '/login'; return; }
        loadingSubmit.value = true;
        try {
            let addedVariantId = null;
            if (hasVariants.value) {
                const items = productData.value.variants
                    .filter(v => quantities.value[v.id] > 0)
                    .map(v => ({ variant_id: v.id, qty: quantities.value[v.id] }));
                for (const item of items) await axios.post("/cart/add", item);
            } else {
                const res = await axios.post("/cart/add", { product_id: productData.value.id, qty: singleQty.value });
                addedVariantId = res.data.variant_id;
            }
            
            emit("added", { mode: props.mode });
            emit("close");

            if (props.mode === 'buy') {
                // Construct items for checkout
                let checkoutItems = [];
                if (hasVariants.value) {
                    checkoutItems = productData.value.variants
                        .filter(v => quantities.value[v.id] > 0)
                        .map(v => ({
                            variant_id: v.id,
                            qty: quantities.value[v.id],
                            name: productData.value.name,
                            price: Number(v.price),
                            image: imageSrc(v.images?.[0]?.image_path) || imageSrc(productData.value.image),
                            variant: v.variant_name,
                            product_type: productData.value.product_type,
                            shop_id: productData.value.shop?.id,
                            shop_name: productData.value.shop?.name
                        }));
                } else {
                    checkoutItems = [{
                        variant_id: addedVariantId || (productData.value.variants?.[0]?.id || productData.value.id),
                        qty: singleQty.value,
                        name: productData.value.name,
                        price: Number(productData.value.price),
                        image: imageSrc(productData.value.image),
                        variant: 'Default',
                        product_type: productData.value.product_type,
                        shop_id: productData.value.shop?.id,
                        shop_name: productData.value.shop?.name
                    }];
                }
                router.post('/checkout', { items: checkoutItems });
            } else {
                message.success("Added to Cart! 🛒");
            }
        } catch (e) { 
            console.error(e);
            message.error("Error adding to cart"); 
        }
        loadingSubmit.value = false;
    };
</script>

<style scoped>
    .drawer-header {
        padding: 16px 20px;
        border-bottom: 1px solid v-bind("'var(--ant-color-border-secondary, #f0f0f0)'");
    }

    .drawer-body {
        flex: 1;
        overflow-y: auto;
        padding: 16px 20px;
    }

    .product-summary-card {
        border-radius: 12px;
        margin-bottom: 4px;
    }

    /* Variant cards */
    .variant-card {
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .variant-card:hover {
        box-shadow: 0 2px 10px rgba(37, 99, 235, 0.1);
    }
    .variant-selected {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
    }
    .variant-disabled {
        opacity: 0.5;
        pointer-events: none;
    }

    /* Qty stepper */
    .mini-stepper {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border: 1px solid #e5e7eb;
        border-radius: 24px;
        padding: 2px 6px;
    }
    .s-value {
        min-width: 24px;
        text-align: center;
        font-weight: 700;
        font-size: 14px;
    }

    /* Footer */
    .drawer-footer {
        padding: 16px 20px;
        border-top: 1px solid v-bind("'var(--ant-color-border-secondary, #f0f0f0)'");
    }

    .main-submit-btn {
        height: 52px !important;
        border-radius: 16px !important;
        font-weight: 700 !important;
        font-size: 16px !important;
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.25);
    }

    .custom-scroll::-webkit-scrollbar { width: 4px; }
    .custom-scroll::-webkit-scrollbar-thumb { border-radius: 10px; }

    :deep(.ant-drawer-bottom .ant-drawer-content) {
        border-radius: 24px 24px 0 0;
    }
</style>

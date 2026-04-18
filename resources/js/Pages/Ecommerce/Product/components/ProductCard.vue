
<template>
    <a-card hoverable :bordered="true" :class="['modern-card', layout]" @click="$emit('view', props.product.slug)">

        <!-- 1. IMAGE SECTION -->
       <div class="image-wrapper">

        <img v-if="imageSrc && !imageError"
            :src="imageSrc"
            @error="imageError = true"
            @load="imageLoaded = true"
            />

<a-skeleton-image v-if="!imageLoaded || imageError" class="full-skeleton" />


            <div v-else class="placeholder-img">
               <a-skeleton-image />

           </div>


            <!-- 🛒 Action Buttons Overlay (Grid Only) -->
           <!-- <div class="action-overlay" v-if="layout !== 'list'">
                <a-button type="primary" class="action-btn cart-btn" block @click.stop="showVariantModal = true">
                    Add to Cart
                </a-button>
                <a-button class="action-btn buy-btn" block @click.stop="$emit('buyNow', product)">
                    Buy Now
                </a-button>
        </div> -->
        </div>

        <!-- 2. INFO SECTION -->
        <div class="card-info">
            <div class="product-name" :title="props.product.name">
                <img v-if="props.product.shop?.shop_type === 'mall'" 
                    src="https://img.lazcdn.com/us/lazgcp/b22f4136-5e54-461f-9d87-37c012f6ffbc_ALL-204-52.png"
                    class="title-badge" alt="mall-badge" />
                {{ props.product.name }}
            </div>

            <div class="social-proof-row">
                <div class="rating-box">
                    <StarFilled class="star-icon" />
                    <span class="rating-num">4.8</span>
                </div>
                <div class="divider">|</div>
                <div class="sold-count">1.2k Sold</div>
            </div>

            <div class="price-row">
                <span class="current-price" :style="{ color: token.colorPrimary }">
                    ${{ props.product.price }}
                </span>
                <span v-if="product.original_price" class="old-price">
                    ${{ product.original_price }}
                </span>
            </div>

            <!-- 🛒 Action Row (List Only - visible without hover) -->
            <div class="list-action-row" v-if="layout === 'list'">
                <a-button type="primary" size="small" @click.stop="showVariantModal = true">
                    Add to Cart
                </a-button>
                <a-button size="small" @click.stop="$emit('buyNow', product)">
                    Buy Now
                </a-button>
            </div>
        </div>
    </a-card>

    <VariantModal :product="props.product" :open="showVariantModal" @close="showVariantModal = false"
        @addToCart="handleAddToCart" />
</template>

<script setup>
    import { computed, ref } from "vue";
    import { StarFilled } from "@ant-design/icons-vue";
    import { theme } from 'ant-design-vue';
    import VariantModal from '@/Pages/Ecommerce/Product/components/VariantModal.vue';
    import { isDarkMode } from '@/theme/store/theme';

    const props = defineProps({
        product: { type: Object, required: true },
        layout: { type: String, default: 'grid' }
    });

    const imageLoaded = ref(false)
    const imageError = ref(false)

    const emit = defineEmits(['view', 'wishlist', 'buyNow', 'addToCart']);
    const showVariantModal = ref(false);
    const { useToken } = theme;
    const { token } = useToken();

    const imageSrc = computed(() => {
        const img = props.product.image;
        if (!img) return null;
        if (img.startsWith("http") || img.startsWith("//")) return img;
        return `/storage/${img}`;
    });

    const handleAddToCart = (variantData) => {
        emit('addToCart', { product: props.product, ...variantData });
        showVariantModal.value = false;
    };
</script>

<style scoped>
    .image-wrapper {
        width: 100%;
        aspect-ratio: 3 / 4;
        /* very popular for products */
        position: relative;
        overflow: hidden;
        background: v-bind('token.colorFillQuaternary');
    }

    .product-image,
    .full-skeleton {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Make sure skeleton really fills */
    :deep(.ant-skeleton-image) {
        width: 100% !important;
        height: 100% !important;
    }
</style>


<style scoped>


    .modern-card {
        overflow: hidden;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
    }

    :deep(.ant-card-body) {
        padding: 0;
        display: flex;
        flex-direction: column;
    }
    .image-wrapper {
        position: relative;
        width: 100%;
        aspect-ratio: 1 / 1;
        overflow: hidden;
        background: v-bind('token.colorFillQuaternary');
    }
    .product-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
       transition: transform 0.4s ease;
    }
    .product-img:hover {
        transform: scale(1.08);
        filter: brightness(0.9);
    }
    .card-info {
        padding: 12px 14px;
    }

    .product-name {
        font-weight: 500;
        font-size: 13px;
        line-height: 1.4;
        margin-bottom: 6px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .title-badge {
        height: 14px;
        margin-right: 6px;
        vertical-align: middle;
    }

    .price-row {
        display: flex;
        align-items: baseline;
        gap: 8px;
        margin-top: 4px;
    }

    .current-price {
        font-size: 18px;
        font-weight: 700;
    }

    .old-price {
        font-size: 12px;
        text-decoration: line-through;
        color: v-bind('token.colorTextDescription');
    }

    .social-proof-row {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
    }

    /* Action Overlay for Grid */
    .action-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        padding: 10px;
        background: v-bind('isDarkMode ? "rgba(30, 41, 59, 0.9)" : "rgba(255, 255, 255, 0.9)"');
        backdrop-filter: blur(10px);
        display: flex;
        flex-direction: column;
        gap: 6px;
        transform: translateY(100%);
        transition: 0.3s ease;
    }

    .modern-card:not(.list):hover .action-overlay {
        transform: translateY(0);
    }

    .wishlist-btn-wrapper {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 32px;
        height: 32px;
        background: v-bind('token.colorBgContainer');
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        z-index: 5;
    }

    /* ==========================================
   LIST VIEW OVERRIDES
   ========================================== */
    .modern-card.list :deep(.ant-card-body) {
        flex-direction: row;
        /* Side by side */
    }

    .modern-card.list .image-wrapper {
        width: 140px;
        /* Smaller, fixed size */
        height: 140px;
        aspect-ratio: auto;
        /* Cancel the square constraint */
        flex-shrink: 0;
    }

    .modern-card.list .card-info {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 12px 16px;
    }

    .modern-card.list .product-name {
        font-size: 15px;
        /* Slightly larger for list */
        -webkit-line-clamp: 1;
        line-clamp: 1;
        /* One line only in list usually looks cleaner */
    }

    .list-action-row {
        margin-top: 12px;
        display: flex;
        gap: 10px;
    }

    .modern-card.list .wishlist-btn-wrapper {
        opacity: 1;
        transform: none;
        /* Always visible in list mode */
    }
</style>
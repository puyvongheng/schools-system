<template>
    <div class="product-info-minimal">
        <div class="top-meta">
            <span class="category-link">{{ product.category?.name || 'General' }}</span>
            <span class="meta-divider">•</span>
            <div class="rating-mini">
                <StarFilled class="star-icon" />
                <span class="score">4.8</span>
                <span class="count">(1.2k reviews)</span>
            </div>
            <div class="action-buttons-mini ms-auto d-flex gap-2">
                <a-button type="text" shape="circle" @click="$emit('wishlist')">
                    <template #icon>
                        <HeartFilled v-if="isWishlisted" style="color: #ff4d4f" />
                        <HeartOutlined v-else />
                    </template>
                </a-button>
                <a-button type="text" shape="circle" @click="$emit('favorite')">
                    <template #icon>
                        <StarFilled v-if="isFavorited" style="color: #faad14" />
                        <StarOutlined v-else />
                    </template>
                </a-button>
            </div>
        </div>

        <h1 class="product-title">{{ product.name }}</h1>

        <div class="price-display">
            <div class="main-price">
                <span class="currency">$</span>
                <span class="amount">{{ product.price }}</span>
            </div>

            <div class="discount-logic" v-if="displayOriginalPrice">
                <span class="old-price-line">${{ displayOriginalPrice }}</span>
                <span class="percent-tag">{{ calculatedDiscountPercent }}% OFF</span>
            </div>
        </div>

        <div class="inventory-info">
            <div class="stock-badge">
                <span class="dot"></span>
                In Stock
            </div>
            <span class="sales-count">Sold: 2.5k units</span>
        </div>

     

        <div class="shop-slot-area">
            <slot name="shop-card"></slot>
        </div>
    </div>
</template>

<script setup>
    import { computed } from 'vue'
    import { 
        StarFilled, StarOutlined, HeartFilled, HeartOutlined, 
        ThunderboltOutlined, SafetyOutlined 
    } from '@ant-design/icons-vue'

    const props = defineProps({ 
        product: Object,
        isWishlisted: Boolean,
        isFavorited: Boolean
    })


    // 🎯 Fake Discount Logic: បើអត់មានតម្លៃដើមទេ ប្អូននឹងបូកថែម ២០% បញ្ឆោត
    const displayOriginalPrice = computed(() => {
        if (props.product.original_price) {
            return props.product.original_price;
        }
        // បើអត់មានតម្លៃដើម បង្កើតតម្លៃបញ្ឆោត (តម្លៃលក់ + ២០%)
        return (props.product.price * 1.25).toFixed(2);
    })

    const calculatedDiscountPercent = computed(() => {
        const original = parseFloat(displayOriginalPrice.value);
        const current = parseFloat(props.product.price);
        return Math.round(((original - current) / original) * 100);
    })
</script>

<style scoped>
    .product-info-minimal {
        padding: 0;
    }

    /* 🏷️ Top Meta */
    .top-meta {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 8px;
    }

    .category-link {
        font-weight: 600;
        color: #3b82f6;
        font-size: 13px;
        text-transform: uppercase;
    }

    .meta-divider {
        color: #d1d5db;
    }

    .rating-mini {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 13px;
    }

    .star-icon {
        color: #facc15;
    }

    .score {
        font-weight: 700;
        color: #111827;
    }

    .count {
        color: #6b7280;
    }

    /* 🏷️ Title */
    .product-title {
        font-size: 30px;
        font-weight: 800;
        color: #111827;
        line-height: 1.2;
        margin-bottom: 20px;
    }

    /* 💰 Price Display (No BG) */
    .price-display {
        display: flex;
        flex-direction: column;
        gap: 4px;
        margin-bottom: 20px;
    }

    .main-price {
        display: flex;
        align-items: flex-start;
        gap: 2px;
    }

    .currency {
        font-size: 20px;
        font-weight: 700;
        margin-top: 4px;
    }

    .amount {
        font-size: 46px;
        font-weight: 900;
        line-height: 1;
        letter-spacing: -1px;
    }

    .discount-logic {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .old-price-line {
        text-decoration: line-through;
        color: #9ca3af;
        font-size: 16px;
    }

    .percent-tag {
        color: #ef4444;
        font-weight: 700;
        font-size: 14px;
    }

    /* 📊 Inventory info */
    .inventory-info {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 24px;
        font-size: 13px;
    }

    .stock-badge {
        display: flex;
        align-items: center;
        gap: 6px;
        color: #059669;
        font-weight: 600;
    }

    .dot {
        width: 8px;
        height: 8px;
        background: #10b981;
        border-radius: 50%;
    }

    .sales-count {
        color: #6b7280;
    }

    .section-divider {
        border: 0;
        border-top: 1px solid #f3f4f6;
        margin: 24px 0;
    }

    /* 🚚 Benefits */
    .benefit-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-bottom: 30px;
    }

    .benefit-item {
        display: flex;
        gap: 12px;
    }

    .b-icon {
        font-size: 20px;
        color: #111827;
        margin-top: 3px;
    }

    .b-text {
        display: flex;
        flex-direction: column;
    }

    .b-title {
        font-size: 14px;
        font-weight: 700;
        color: #111827;
    }

    .b-sub {
        font-size: 12px;
        color: #6b7280;
    }

    @media (max-width: 768px) {
        .product-title {
            font-size: 22px;
        }

        .amount {
            font-size: 34px;
        }
    }
</style>

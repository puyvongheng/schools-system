<template>
    <div :class="['ad-card-container', `variant-${variant}`]">
        <template v-if="variant === 'tiktok'">
            <div class="tiktok-content">
                <div class="sponsored-badge">Sponsored</div>
                <img :src="adImage" class="full-img" />
                <div class="bottom-overlay">
                    <h4 class="ad-name">{{ adTitle }}</h4>
                    <p class="ad-sub">{{ description }}</p>
                    <button class="shop-now-btn" @click="$emit('click')">Shop Now</button>
                </div>
            </div>
        </template>

        <template v-else-if="variant === 'flash_sale'">
            <div class="flash-sale-content">
                <div class="flash-header">
                    <span class="bolt-icon">⚡</span>
                    <span class="title">FLASH SALE</span>
                </div>
                <div class="product-preview">
                    <img :src="adImage" class="preview-img" />
                    <div class="sale-tag">Up to 50% OFF</div>
                </div>
                <div class="flash-footer">
                    <h4 class="ad-name">{{ adTitle }}</h4>
                    <div class="timer">Ends in: 02:45:10</div>
                </div>
            </div>
        </template>

        <template v-else-if="variant === 'minimal'">
            <div class="minimal-content">
                <div class="text-side">
                    <span class="label">New Arrival</span>
                    <h4 class="ad-name">{{ adTitle }}</h4>
                    <a class="discover-link" @click="$emit('click')">Discover ></a>
                </div>
                <img :src="adImage" class="side-img" />
            </div>
        </template>
    </div>
</template>

<script setup>
    defineProps({
        variant: { type: String, default: 'tiktok' }, // tiktok, flash_sale, minimal
        adTitle: String,
        adImage: String,
        description: String,
    });
    defineEmits(['click']);
</script>

<style scoped>
    .ad-card-container {
        width: 100%;
        border-radius: 16px;
        overflow: hidden;
        position: relative;
        cursor: pointer;
        transition: transform 0.2s ease;
    }

    .ad-card-container:active {
        transform: scale(0.98);
    }

    /* --- 🟢 TikTok Style --- */
    .variant-tiktok .tiktok-content {
        position: relative;
        height: 100%;
    }

    .variant-tiktok .full-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        min-height: 220px;
    }

    .variant-tiktok .sponsored-badge {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(0, 0, 0, 0.5);
        color: #fff;
        font-size: 10px;
        padding: 2px 8px;
        border-radius: 4px;
        z-index: 2;
    }

    .variant-tiktok .bottom-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        padding: 15px;
        background: linear-gradient(transparent, rgba(0, 0, 0, 0.85));
        color: #fff;
    }

    .shop-now-btn {
        width: 100%;
        background: #ff0050;
        color: #fff;
        border: none;
        padding: 8px;
        border-radius: 8px;
        font-weight: 700;
        margin-top: 10px;
    }

    /* --- 🟡 Flash Sale (Yellow Style) --- */
    .variant-flash_sale {
        background: #F1E47000;
        border: 2px solid #000;
    }

    .flash-header {
        padding: 8px;
        background: #000;
        color: #FFEB3B05;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        font-weight: 900;
    }

    .product-preview {
        position: relative;
        padding: 10px;
    }

    .preview-img {
        width: 100%;
        height: 120px;
        object-fit: contain;
    }

    .sale-tag {
        position: absolute;
        bottom: 0;
        right: 10px;
        background: #ff4d4f;
        color: #fff;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: bold;
    }

    .flash-footer {
        padding: 10px;
        text-align: center;
    }

    .timer {
        font-size: 12px;
        color: #333;
        font-weight: bold;
        margin-top: 4px;
    }

    /* --- 🔵 Minimal Style --- */
    .variant-minimal {
        background: #f0f7ff;
        padding: 15px;
    }

    .minimal-content {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .text-side {
        flex: 1;
    }

    .text-side .label {
        font-size: 10px;
        color: #1677ff;
        font-weight: 700;
        text-transform: uppercase;
    }

    .side-img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 12px;
    }

    .discover-link {
        font-size: 12px;
        font-weight: 700;
        color: #000;
        margin-top: 5px;
        display: block;
    }
</style>
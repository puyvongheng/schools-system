<template>
    <div class="gallery-wrapper">
        <div class="main-image-container shadow-sm">
            <a-image :src="mainImage" class="main-img" :preview="{ src: mainImage }"
                fallback="https://via.placeholder.com/500x500?text=No+Image" />


       

            <div class="image-count-badge">
                {{ allImages.indexOf(mainImage) + 1 }} / {{ allImages.length }}
            </div>
        </div>

        <div class="thumbnails-container">
            <div class="thumbnails-scroll">
                <div v-for="img in allImages" :key="img" class="thumb-item"
                    :class="{ 'active-thumb': mainImage === img }" @click="$emit('update:mainImage', img)">
                    <img :src="img" class="thumb-img" />
                    <div class="active-overlay" v-if="mainImage === img"></div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
    defineProps(['mainImage', 'allImages']);
</script>

<style scoped>
    .gallery-wrapper {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    /* 🖼️ Main Image Container */
    .main-image-container {
        position: relative;
        /* កោងធំបែបទំនើប */
        overflow: hidden;
        aspect-ratio: 1/1;
        transition: transform 0.3s ease;
    }

    /* Zoom effect on main image */
    :deep(.ant-image) {
        width: 100%;
        height: 100%;
    }

    :deep(.ant-image-img) {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .main-image-container:hover :deep(.ant-image-img) {
        transform: scale(1.05);
    }


    .modern-wishlist-btn:hover {
        transform: scale(1.1);
        background: #ffffff;
    }

    /* 🔢 Image Counter Tag */
    .image-count-badge {
        position: absolute;
        bottom: 16px;
        right: 16px;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
        color: #fff;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
        pointer-events: none;
    }

    /* 🎞️ Thumbnails Section */
    .thumbnails-container {
        width: 100%;
    }

    .thumbnails-scroll {
        display: flex;
        gap: 12px;
        overflow-x: auto;
        padding: 4px 2px;
        scrollbar-width: none;
        /* Firefox */
    }

    .thumbnails-scroll::-webkit-scrollbar {
        display: none;
        /* Chrome, Safari, Opera */
    }

    .thumb-item {
        position: relative;
        width: 76px;
        height: 76px;
        flex-shrink: 0;
        overflow: hidden;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        background: #fff;
        
    }

    .thumb-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Active State Style */
    .active-thumb {
        border-color: #3b82f6;
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(59, 130, 246, 0.2);
    }

    .active-overlay {
        position: absolute;
        inset: 0;
        background: rgba(59, 130, 246, 0.05);
    }

    /* 📱 Mobile Adjustments */
    @media (max-width: 640px) {
        .main-image-container {
            border-radius: 0;
        }

        /* លើទូរស័ព្ទឱ្យវាពេញអេក្រង់ */
        .thumb-item {
            width: 64px;
            height: 64px;
            border-radius: 12px;
        }

        .modern-wishlist-btn {
            width: 38px;
            height: 38px;
            font-size: 18px;
        }
    }
</style>

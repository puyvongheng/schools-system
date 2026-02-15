<template>
    <div class="product-feed-container">
        <!-- HEADER WITH SWITCHER -->
        <div class="feed-header mb-4">
            <div class="title-section">
                <h2 class="main-title mb-0" :style="{ color: token.colorTextHeading }">Recommended For You</h2>
                <span class="subtitle" :style="{ color: token.colorTextDescription }">{{ products.length }} items found</span>
            </div>

            <div class="view-switcher">
                <a-radio-group v-model:value="viewMode" button-style="solid">
                    <a-radio-button value="grid">
                        <AppstoreOutlined />
                    </a-radio-button>
                    <a-radio-button value="list">
                        <BarsOutlined />
                    </a-radio-button>
                </a-radio-group>
            </div>
        </div>

        <!-- 📦 Product Layout Logic -->
        <a-row :gutter="[16, 16]">
            <!-- Check if list mode is simpler to render as a column -->
            <template v-if="viewMode === 'list'">
                 <a-col :span="24" v-for="(item, index) in enrichedProducts" :key="item.id || index">
                    <div v-if="item.isAd" class="item-wrapper ad-item-box mb-3">
                         <AdCard 
                            v-if="index % 12 === 0" 
                            variant="minimal" 
                            :adTitle="item.adTitle"
                            :adImage="item.adImage" 
                        />
                         <AdCard 
                            v-else 
                            variant="minimal" 
                            :adTitle="item.adTitle" 
                            :adImage="item.adImage"
                            description="Check out our latest collection!" 
                        />
                    </div>
                    <div v-else class="item-wrapper product-item-box" @click="viewProduct(item)">
                        <ProductCard 
                            layout="list" 
                            :product="item"
                            @view="() => $inertia.visit(`/product/${item.slug}`)" 
                            @wishlist="addToWishlist(item.id)" 
                        />
                    </div>
                 </a-col>
            </template>

            <!-- Grid Mode (Default) -->
            <template v-else>
                <a-col 
                    v-for="(item, index) in enrichedProducts" 
                    :key="item.id || index"
                    :xs="12" 
                    :sm="8" 
                    :md="6" 
                    :lg="4"
                    :xl="4"
                    class="d-flex"
                >
                    <div v-if="item.isAd" class="item-wrapper ad-item-box w-100">
                        <AdCard 
                            v-if="index % 12 === 0" 
                            variant="flash_sale" 
                            :adTitle="item.adTitle"
                            :adImage="item.adImage" 
                        />
                        <AdCard 
                            v-else 
                            variant="tiktok" 
                            :adTitle="item.adTitle" 
                            :adImage="item.adImage"
                            description="Check out our latest collection!" 
                        />
                    </div>
                    <div v-else class="item-wrapper product-item-box w-100 clickable-card" @click="viewProduct(item)">
                        <ProductCard 
                            layout="grid" 
                            :product="item"
                            @view="() => $inertia.visit(`/product/${item.slug}`)" 
                            @wishlist="addToWishlist(item.id)" 
                        />
                        <div class="tiktok-tag" v-if="index % 5 === 0" :style="{ background: token.colorText, color: token.colorBgContainer }">TRENDING</div>
                    </div>
                </a-col>
            </template>
        </a-row>
    </div>
</template>

<script setup>
    import { ref, computed } from 'vue';
    import AdCard from './AdCard.vue';
    import ProductCard from './ProductCard.vue';
    import { message, theme } from 'ant-design-vue';
    import { AppstoreOutlined, BarsOutlined } from '@ant-design/icons-vue';
    import { isDarkMode } from '@/theme/store/theme';

    const { useToken } = theme;
    const { token } = useToken();

    const props = defineProps({
        products: { type: Array, required: true }
    });

    const viewMode = ref('grid');

    const enrichedProducts = computed(() => {
        let result = [];
        const ads = [
            { isAd: true, adTitle: "Exclusive Member Deals", adImage: "https://picsum.photos/400/300?sig=11" },
        ];

        props.products.forEach((p, index) => {
            result.push(p);
            if ((index + 1) % 8 === 0) { // Insert ad every 8 items
                result.push({ ...ads[0], id: `ad-${index}` });
            }
        });
        return result;
    });

    const addToWishlist = (id) => { message.success("❤️ Added to Wishlist"); };
    
    // Helper to navigate via click on container
    const viewProduct = (item) => {
        // Handled by ProductCard emit usually, but good for backup or container click
    };

</script>

<style scoped>
    .product-feed-container {
        max-width: 1400px; /* Increased max-width for better large screen use */
        margin: 0 auto;
    }

    .feed-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .main-title {
        font-size: 20px;
        font-weight: 700;
    }

    .subtitle {
        font-size: 12px;
    }

    /* Common Card Styling */
    .item-wrapper {
        position: relative;
        transition: transform 0.2s;
        height: 100%; /* Ensure full height in flex col */
    }

    .clickable-card {
        cursor: pointer;
    }
    
    /* Ensure AdCard fills height */
    .ad-item-box {
        display: flex;
        flex-direction: column;
    }
    
    .ad-item-box :deep(.ad-card-container) {
        height: 100%;
        min-height: 280px; /* Match product card height roughly */
    }

    .tiktok-tag {
        position: absolute;
        top: 8px;
        left: 8px;
        font-size: 9px;
        padding: 2px 6px;
        border-radius: 4px;
        font-weight: bold;
        z-index: 5;
    }
    
    /* Responsive tweaks */
    @media (max-width: 576px) {
        .product-feed-container {
            padding: 0 4px; /* Minimal padding on mobile */
        }
    }
</style>











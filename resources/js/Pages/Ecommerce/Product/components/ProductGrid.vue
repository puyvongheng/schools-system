<template>
    <div class="product-feed-container">




         <!-- HEADER WITH SWITCHER -->
        <div class="feed-header">
            <div class="title-section">
                <h2 class="main-title">Recommended For You</h2>
                <span class="subtitle">{{ products.length }} items found</span>
            </div>

            <div class="view-switcher">
                <a-radio-group v-model:value="viewMode" button-style="solid">
                    <a-radio-button value="">
                        <template #default>
                            <AppstoreOutlined />
                        </template>
                    </a-radio-button>
                    <a-radio-button value="list">
                        <template #default>
                            <BarsOutlined />
                        </template>
                    </a-radio-button>
                </a-radio-group>
            </div>
        </div>






        

        <div :class="['product-layout-logic', viewMode]">
            <template v-for="(item, index) in enrichedProducts" :key="index">
                <div v-if="item.isAd" class="item-wrapper ad-item-box">
                    <div v-if="item.isAd" class="item-wrapper">
                        <AdCard v-if="index % 12 === 0" variant="flash_sale" :adTitle="item.adTitle"
                            :adImage="item.adImage" />
                        <AdCard v-else variant="tiktok" :adTitle="item.adTitle" :adImage="item.adImage"
                            description="Check out our latest collection!" />
                    </div>
                </div>
                <div v-else class="item-wrapper product-item-box" @click="viewProduct(item)">
                    <ProductCard :layout="viewMode" :product="item"
                        @view="() => $inertia.visit(`/product/${item.slug}`)" @wishlist="addToWishlist(item.id)" />
                    <div class="tiktok-tag" v-if="index % 5 === 0">TRENDING </div>
                </div>
            </template>
        </div>



     <!-- <div class="product-layout-logic">
            <template v-for="(item, index) in enrichedProducts" :key="index">
                <div v-if="item.isAd" class="item-wrapper ad-item-box">
                    <div v-if="item.isAd" class="item-wrapper">
                       <AdCard v-if="index % 12 === 0" variant="flash_sale" :adTitle="item.adTitle"
                            :adImage="item.adImage" />
                        <AdCard v-else variant="tiktok" :adTitle="item.adTitle" :adImage="item.adImage"
                            description="Check out our latest collection!" />
                    </div>
                </div>

                <div v-else class="item-wrapper product-item-box" @click="viewProduct(item)">
                    <ProductCard :layout="viewMode"  :product="item" @view="() => $inertia.visit(`/product/${item.slug}`)"@wishlist="addToWishlist(item.id)" />
                    <div class="tiktok-tag" v-if="index % 5 === 0">TRENDING </div>
                </div>
            </template>
        </div> -->
    </div>

    
</template>

<script setup>
    import { ref, computed } from 'vue';
    import AdCard from './AdCard.vue';

    import ProductCard from './ProductCard.vue';
    import { message } from 'ant-design-vue';

    const props = defineProps({
        products: { type: Array, required: true }
    });

    const enrichedProducts = computed(() => {
        let result = [];
        const ads = [
            { isAd: true, adTitle: "Exclusive Member Deals", adImage: "https://picsum.photos/400/300?sig=11" },
        ];

        props.products.forEach((p, index) => {
            result.push(p);
            if ((index + 1) % 6 === 0) {
                result.push(ads[0]);
            }
        });
        return result;
    });



    const addToWishlist = (id) => { message.success("❤️ Added to Wishlist"); };



    const viewMode = ref('');

</script>






<style scoped>



    /* 📝 ALL DEVICES: List Mode */
    .product-layout-logic.list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .product-layout-logic.list .item-wrapper {
        width: 100%;
        display: block;
    }


</style>


<style scoped>




    .product-feed-container {
        max-width: 1200px;
        margin: 0 auto;
   
    }

    .feed-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .main-title {
        font-size: 20px;
        font-weight: 700;
        margin: 0;
    }

    .subtitle {
        font-size: 12px;
        color: #8c8c8c;
    }

    /* --- LAYOUT LOGIC --- */

    /* 1. GRID MODE */
    .product-layout-logic.grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 16px;
    }

    /* 2. LIST MODE */
    .product-layout-logic.list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }


    /* 📱 MOBILE VIEW: Masonry (ខ្លីវែង) */
    @media (max-width: 767px) {
        .product-layout-logic {
            column-count: 2;
            /* បង្ហាញ ២ ជួរខ្លីវែង */
            column-gap: 10px;
            padding: 10px;
        }

        .item-wrapper {
            break-inside: avoid;
            margin-bottom: 10px;
            display: inline-block;
            /* ចាំបាច់សម្រាប់ masonry លើ mobile */
            width: 100%;
        }
    }

    /* 💻 DESKTOP VIEW: Normal Grid (ជួរស្មើគ្នា) */
    @media (min-width: 768px) {
        .product-layout-logic {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 20px;
            padding: 20px;
        }

        .item-wrapper {
            display: block;
            height: 100%;
            /* ឱ្យកម្ពស់ស្មើៗគ្នា */
        }

        /* ឱ្យ Card ក្នុង Grid មានកម្ពស់ស្មើគ្នា */
        :deep(.ant-card) {
            height: 100%;
        }
    }

    /* ✨ Common Styling */
    .item-wrapper {
        position: relative;
        transition: transform 0.2s;
    }

    .ad-item-box {
        background: #FFEB3B56;
        /* ពណ៌លឿងដូចក្នុងរូបបង */
        border-radius: 12px;
        overflow: hidden;
    }

    .ad-visual {
        width: 100%;
        height: auto;
        object-fit: cover;
    }

    .ad-footer {
        padding: 12px;
        text-align: center;
    }

    .ad-title {
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .ad-action-btn {
        background: #000;
        color: #fff;
        border: none;
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 12px;
    }

    .tiktok-tag {
        position: absolute;
        top: 8px;
        left: 8px;
        background: #000;
        color: #fff;
        font-size: 9px;
        padding: 2px 6px;
        border-radius: 4px;
        font-weight: bold;
    }
</style>





<!--  n -->









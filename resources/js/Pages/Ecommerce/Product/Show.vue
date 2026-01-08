<template>


    <AuthenticatedLayout :nav_buttom_phone='false'>


        <div class="product-page-container">

            <a-row :gutter="[32, 32]">


                <a-col :xs="24" :md="10" :lg="9">
                    <ProductGallery v-model:mainImage="mainImage" :allImages="allImages" @wishlist="addToWishlist" />
                </a-col>

                <!-- 📝 RIGHT COLUMN: PRODUCT INFO -->
                <a-col :xs="24" :md="14" :lg="15">

                    <ProductInfo :product="product" :discount="calculateDiscount" :primaryColor="token.colorPrimary"
                        @wishlist="addToWishlist" @openVariant="showVariantModal = true">

                    </ProductInfo>

                    <div class="product-info-wrapper">









                        <ShopCardMini :shop="product.shop" />

                        <!-- Desktop Actions (Hidden on Mobile) -->
                        <div class="desktop-actions">
                            <a-space size="middle">
                                <a-button size="large" @click="addToWishlist">
                                    <template #icon>
                                        <HeartOutlined />
                                    </template>
                                    Wishlist
                                </a-button>
                                <a-button size="large" type="primary" ghost @click="showVariantModal = true">
                                    Add to Cart
                                </a-button>
                                <a-button size="large" type="primary" @click="showVariantModal = true">
                                    Buy Now
                                </a-button>
                            </a-space>
                        </div>

                   
                    </div>
                </a-col>
            </a-row>

            <!-- 📄 TABS SECTION (Details, Comments, Related) -->
                <a-tabs default-active-key="1" size="large" :tabBarStyle="{ fontWeight: '600' }">

                    <a-tab-pane key="1" tab="Product Details">
                        <ProductDetailInfo :product="product" />
                    </a-tab-pane>

                    <a-tab-pane key="2" tab="Reviews (124)">
                        <comment />
                    </a-tab-pane>

                    <a-tab-pane key="3" tab="Related Products">

                        <ProductGrid :products="products" />
                        <!-- Load More Button -->
                        <div v-if="hasMore" class="text-center mt-4">
                            <a-button :loading="loading" @click="fetchProducts" shape="round">Load More</a-button>
                        </div>
                    </a-tab-pane>

                </a-tabs>


            <!-- 📱 MOBILE FIXED BOTTOM BAR -->
            <div class="mobile-bottom-bar">
                <div class="icon-actions">
                    <a-button type="primary" @click="goToShop">

                        <span>Shop</span>
                    </a-button>

                    <!-- Shop -->
                    <a-button type="primary" @click="openChat">

                        <span>Chat</span>
                    </a-button>

                </div>
                <div class="main-actions">
                    <button class="action-btn cart-btn" @click="showVariantModal = true">
                        Add to Cart
                    </button>
                    <button class="action-btn buy-btn" @click="showVariantModal = true">
                        Buy Now
                    </button>
                </div>
            </div>



            <!-- MODALS & DRAWERS -->
            <VariantModal :product="product" :open="showVariantModal" @close="showVariantModal = false"
                @addToCart="handleAddToCart" />


            <CartDrawer />

            <!-- Floating Cart Bubble -->
            <a-float-button shape="circle" type="primary" @click="showDrawer" class="cart-float-btn"
                :badge="{ count: 0, color: 'red' }">
                <template #icon>🛒</template>
            </a-float-button>


        </div>



    </AuthenticatedLayout>
</template>

<script setup>
    import { useHead } from '@vueuse/head'



    import ProductGallery from '@/Pages/Ecommerce/Product/components/ProductGallery.vue'

    import ProductInfo from '@/Pages/Ecommerce/Product/components/ProductInfo.vue'
    import ShopCardMini from '@/Pages/Ecommerce/Product/components/ShopCardMini.vue';
    import { ref, computed, onMounted, watch } from 'vue'
    import axios from 'axios'
    import { message, theme } from 'ant-design-vue'
    import { HeartOutlined } from '@ant-design/icons-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import ProductDetailInfo from "./ProductDetailInfo.vue"
    import comment from './comment.vue'
    import VariantModal from '@/Pages/Ecommerce/Product/components/VariantModal.vue'
    import CartDrawer from './components/CartDrawer.vue'
    import ProductGrid from './components/ProductGrid.vue'

    const { useToken } = theme
    const { token } = useToken()


    const props = defineProps({
        product: Object,
        shop: Array,

        seoTitle: String,
        seoDescription: String

    })





    // State
    const product = ref(props.product)


    const showVariantModal = ref(false)


    const products = ref([])
    const page = ref(1)
    const loading = ref(false)
    const hasMore = ref(true)




    const seoTitle = computed(() =>
        product.value?.name
            ? `${product.value.name} | KoyKoy Online`
            : 'Product | KoyKoy Online'
    )

    const seoDescription = computed(() =>
        product.value?.description
            ? product.value.description.substring(0, 160)
            : 'Buy products online with best price on KoyKoy Online'
    )

    const seoImage = computed(() =>
        mainImage.value
            ? mainImage.value
            : 'https://koykoy.online/default-og.png'
    )

    const canonicalUrl = computed(() =>
        `https://koykoy.online/products/$`
    )

    const seoKeywords = computed(() =>
        product.value?.name
            ? `${product.value.name}, online shopping, e-commerce, Cambodia`
            : 'online shopping, e-commerce, Cambodia'
    )





    // Image Helper
    const imageSrc = (img) => {
        if (!img) return null;
        if (img.startsWith("http")) return img;
        return `/storage/${img}`;
    };
    const mainImage = ref(imageSrc(props.product.image));

    // Computed
    const allImages = computed(() => {
        const images = [];
        if (product.value.image) images.push(imageSrc(product.value.image));
        product.value.variants?.forEach((v) => {
            v.images?.forEach((img) => images.push(imageSrc(img.image_path)));
        });
        // Remove duplicates
        return [...new Set(images)];
    });

    const calculateDiscount = computed(() => {
        if (product.value.original_price && product.value.price) {
            return Math.round(((product.value.original_price - product.value.price) / product.value.original_price) * 100)
        }
        return 0
    })

    // Lifecycle
    onMounted(async () => {
        // await loadProductData()
        fetchProducts()
    })




    const addToWishlist = () => message.success('❤️ Added to wishlist!')
    const goToShop = () => window.location.href = `/shop/${product.value.shop?.slug}`
    const openChat = () => message.info('Chat feature coming soon!')

    const fetchProducts = async () => {
        if (loading.value || !hasMore.value) return
        loading.value = true
        try {
            const res = await axios.get(`/products?page=${page.value}`)
            const newProducts = res.data.data || res.data
            if (newProducts.length > 0) {
                products.value.push(...newProducts)
                page.value++
            } else {
                hasMore.value = false
            }
        } catch (error) {
            console.error(error)
        } finally {
            loading.value = false
        }
    }














    useHead({
        title: `${seoTitle.value}`, // use backticks ` not single quotes '
        meta: [
            { name: 'description', content: seoDescription.value },
            { name: 'keywords', content: seoKeywords.value },

            // Open Graph / Social Media
            { property: 'og:type', content: 'product' },
            { property: 'og:title', content: seoTitle.value },
            { property: 'og:description', content: seoDescription.value },
            { property: 'og:image', content: seoImage.value },
            { property: 'og:url', content: canonicalUrl.value },

            // Twitter Card
            { name: 'twitter:card', content: 'summary_large_image' },
            { name: 'twitter:title', content: seoTitle.value },
            { name: 'twitter:description', content: seoDescription.value },
            { name: 'twitter:image', content: seoImage.value },
        ],
        link: [
            { rel: 'canonical', href: canonicalUrl.value },
        ],
    })
</script>


<style scoped>

    /* 🎨 CONTAINER & LAYOUT */
    .product-page-container {
        width: 100%;
        max-width: 1200px;
        /* optional, page center */
        margin: 0 auto;
        padding: 16px;
        box-sizing: border-box;
        overflow-x: hidden;
        /* prevent horizontal scroll */
    }


    /* 🖼️ GALLERY STYLES */
    .gallery-wrapper {
        position: sticky;
        top: 20px;
    }

    .main-image-container {
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 12px;
        aspect-ratio: 1/1;
    }

    /* Force Ant Image to fill container */
    :deep(.ant-image),
    :deep(.ant-image-img) {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .thumbnails-scroll {
        display: flex;
        gap: 10px;
        overflow-x: auto;
        padding-bottom: 4px;
    }

    /* Hide scrollbar */
    .thumbnails-scroll::-webkit-scrollbar {
        height: 4px;
    }

    .thumbnails-scroll::-webkit-scrollbar-thumb {
        background: #ddd;
        border-radius: 4px;
    }

    .thumb-item {
        width: 70px;
        height: 70px;
        flex-shrink: 0;
        border-radius: 8px;
        overflow: hidden;
        cursor: pointer;
        border: 2px solid transparent;
        transition: all 0.2s;
    }

    .thumb-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .thumb-item.active-thumb {
        border-color: v-bind('token.colorPrimary');
        opacity: 0.8;
    }

    /* 📝 INFO STYLES */
    .product-title {
        font-size: 24px;
        font-weight: 600;
        line-height: 1.3;
        margin-bottom: 8px;
        color: #333;
    }

    .meta-row {
        font-size: 13px;
        color: #888;
        margin-bottom: 16px;
        display: flex;
        gap: 15px;
        align-items: center;
    }

    .category-tag {
        background: #f0f0f0;
        padding: 2px 8px;
        border-radius: 4px;
        color: #555;
    }

    .price-box {
        padding: 16px;
        border-radius: 8px;
        margin-bottom: 24px;
        display: flex;
        align-items: baseline;
        gap: 12px;
    }

    .current-price {
        font-size: 32px;
        font-weight: 700;
        line-height: 1;
    }

    .original-price {
        text-decoration: line-through;
        color: #999;
        font-size: 16px;
    }

    /* 🏪 SHOP CARD */
    .shop-card {
        border: 1px solid #eee;
        margin-bottom: 24px;
        border-radius: 8px;
    }

    .shop-card-inner {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .shop-details {
        flex: 1;
    }

    .shop-name {
        margin: 0;
        font-size: 15px;
        font-weight: 600;
    }

    .shop-status {
        font-size: 12px;
        color: #666;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .status-dot {
        width: 6px;
        height: 6px;
        background: #52c41a;
        border-radius: 50%;
        display: inline-block;
    }

    /* 🖥️ DESKTOP ACTIONS */
    .desktop-actions {
        display: block;
        margin-top: 24px;
    }

    /* 📱 MOBILE BOTTOM BAR (The App Feel) */
    .mobile-bottom-bar {
        display: none;
        /* Hidden on Desktop */
        position: fixed;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 60px;

        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
        z-index: 100;
        padding: 0 10px;
        align-items: center;
        gap: 10px;
    }

    .icon-actions {
        display: flex;
        gap: 15px;
        padding: 0 10px;
    }

    .icon-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        font-size: 10px;
        color: #666;
        cursor: pointer;
    }

    .icon-btn i {
        font-size: 20px;
        margin-bottom: 2px;
    }

    .main-actions {
        flex: 1;
        display: flex;
        height: 40px;
        border-radius: 20px;
        overflow: hidden;
    }

    .action-btn {
        flex: 1;
        border: none;
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
    }

    .cart-btn {
        background: #e6f7ff;
        color: v-bind('token.colorPrimary');
    }

    .buy-btn {
        background: v-bind('token.colorPrimary');
        color: #fff;
    }

    /* 📱 MOBILE RESPONSIVE TWEAKS */
    @media (max-width: 768px) {
        .product-page-container {
            padding: 0;
            padding-bottom: 70px;
        }

        .hidden-mobile {
            display: none;
        }

        .desktop-actions {
            display: none;
        }

        .mobile-bottom-bar {
            display: flex;
        }

        /* Gallery tweaks */
        .main-image-container {
            border-radius: 0;
            margin-bottom: 0;
        }

        .thumbnails-scroll {
            padding: 10px;
        }

    

        .product-title {
            font-size: 12px;
        }

        .price-box {
            padding: 0;
            background: transparent;
            margin-bottom: 16px;
        }

        .current-price {
            font-size: 24px;
        }

        /* Tabs tweaks */
        .tabs-container {
            margin-top: 10px;
            background: #fff;
        }

        :deep(.ant-tabs-nav) {
            margin-bottom: 0;
            padding: 0 16px;
        }

        /* Floating Cart Position */
        .cart-float-btn {
            bottom: 80px !important;
            /* Move above the bottom bar */
            right: 16px !important;
        }

        /* Wishlist Overlay on Image */
        .wishlist-btn-mobile {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 2;
            border: none;
        }
    }

    @media (min-width: 769px) {
        .wishlist-btn-mobile {
            display: none;
        }
    }
</style>
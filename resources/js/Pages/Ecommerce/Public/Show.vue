<template>
    <AuthenticatedLayout :showBottomNav="false">
        <div class="page-wrap" :style="{ background: token.colorBgLayout }">
            <!-- Background Orbs -->
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <div class="page-container" :style="{ background: isDarkMode ? 'transparent' : token.colorBgContainer }">
                <!-- Mobile-Style Top Header (Sticky) -->
                <div class="detail-header sticky-top">
                    <a-flex justify="space-between" align="center" class="px-3 py-2">
                        <a-button type="text" shape="circle" class="glass-btn" @click="$inertia.visit('/shop')">
                            <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                        <a-space>
                            <a-button type="text" shape="circle" class="glass-btn">
                                <template #icon><ShareAltOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                            <a-button type="text" shape="circle" class="glass-btn">
                                <template #icon><EllipsisOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                        </a-space>
                    </a-flex>
                </div>

                <div class="detail-body">
                    <!-- Product Gallery -->
                    <div class="gallery-section" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.3)' : '#fff' }">
                        <ProductGallery v-model:mainImage="mainImage" :allImages="allImages" @wishlist="addToWishlist" />
                    </div>

                    <!-- Product Content -->
                    <div class="px-4 py-4 relative-content">
                        <ProductInfo 
                            :product="product" 
                            :discount="calculateDiscount" 
                            :primaryColor="token.colorPrimary"
                            :isWishlisted="wishlisted"
                            :isFavorited="favorited"
                            @wishlist="toggleWishlist" 
                            @favorite="toggleFavorite"
                            @openVariant="showVariantModal = true" 
                        />

                        <div class="my-6 border-top pt-4" :style="{ borderTopColor: token.colorBorderSecondary }">
                            <ShopCardMini :shop="product.shop" />
                        </div>

                        <!-- Tabs Section -->
                        <div class="tabs-section mt-6">
                            <a-tabs default-active-key="1" size="large" :tabBarStyle="{ fontWeight: '600', color: token.colorText }">
                                <a-tab-pane key="1" tab="Details">
                                    <ProductDetailInfo :product="product" />
                                </a-tab-pane>
                                <a-tab-pane key="2" tab="Reviews">
                                    <comment :productId="product.id" :currentUserId="authUserId" />
                                </a-tab-pane>
                                <a-tab-pane key="3" tab="Recommended">
                                    <div class="grid-title py-3 fw-bold" :style="{ color: token.colorTextHeading }">Similar Products</div>
                                    <ProductGrid :products="products" />
                                    <div v-if="hasMore" class="text-center mt-6 pb-10">
                                        <a-button :loading="loading" @click="fetchProducts" shape="round" :style="{ color: token.colorPrimary, borderColor: token.colorPrimary }">Load More</a-button>
                                    </div>
                                </a-tab-pane>
                            </a-tabs>
                        </div>
                    </div>
                </div>

                <!-- 📱 MOBILE FIXED BOTTOM BAR -->
                <div class="fixed-bottom-actions px-3" :style="{ background: isDarkMode ? 'rgba(15, 23, 42, 0.8)' : 'rgba(255, 255, 255, 0.8)', borderTop: `1px solid ${token.colorBorderSecondary}`, backdropFilter: 'blur(20px)' }">
                    <a-flex align="center" gap="middle" class="h-full">
                        <div class="icon-links d-flex gap-4">
                            <div class="icon-link-item" @click="goToShop" :style="{ color: token.colorTextSecondary }">
                                <ShopOutlined />
                                <span>Shop</span>
                            </div>
                            <div class="icon-link-item" @click="openChat" :style="{ color: token.colorTextSecondary }">
                                <MessageOutlined />
                                <span>Chat</span>
                            </div>
                        </div>
                        <div class="button-actions flex-1">
                            <a-flex gap="small">
                                <a-button 
                                    class="flex-1 rounded-pill" 
                                    style="height: 44px; font-weight: 600;"
                                    :style="{ background: isDarkMode ? 'rgba(255, 77, 79, 0.1)' : '#fff1f0', borderColor: isDarkMode ? 'rgba(255, 77, 79, 0.3)' : '#ffccc7', color: '#ff4d4f' }"
                                    @click="showVariantModal = true"
                                >
                                    Add to Cart
                                </a-button>
                                <a-button 
                                    type="primary" 
                                    danger 
                                    class="flex-1 rounded-pill" 
                                    style="height: 44px; font-weight: 600;"
                                    @click="showVariantModal = true"
                                >
                                    Buy Now
                                </a-button>
                            </a-flex>
                        </div>
                    </a-flex>
                </div>

                <!-- Modals -->
                <VariantModal 
                    :product="product" 
                    :open="showVariantModal" 
                    @close="showVariantModal = false"
                    @addToCart="handleAddToCart" 
                />
                <CartDrawer />

                <!-- Floating Cart Bubble -->
                <a-float-button 
                    shape="circle" 
                    type="primary" 
                    @click="showDrawer" 
                    class="cart-float-btn"
                    :badge="{ count: 0, color: 'red' }"
                    :style="{ bottom: isMobile ? '100px' : '30px' }"
                >
                    <template #icon><ShoppingCartOutlined /></template>
                </a-float-button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { useHead } from '@vueuse/head'
    import ProductGallery from '@/Pages/Ecommerce/Product/components/ProductGallery.vue'
    import ProductInfo from '@/Pages/Ecommerce/Product/components/ProductInfo.vue'
    import ShopCardMini from '@/Pages/Ecommerce/Product/components/ShopCardMini.vue';
    import { ref, computed, onMounted } from 'vue'
    import axios from 'axios'
    import { message, theme } from 'ant-design-vue'
    import { 
        LeftOutlined, ShareAltOutlined, EllipsisOutlined,
        ShopOutlined, MessageOutlined, ShoppingCartOutlined
    } from '@ant-design/icons-vue'
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
    import ProductDetailInfo from "@/Pages/Ecommerce/Product/components/ProductDetailInfo.vue"
    import comment from '@/Pages/Ecommerce/Product/comment.vue'
    import VariantModal from '@/Pages/Ecommerce/Product/components/VariantModal.vue'
    import CartDrawer from '@/Pages/Ecommerce/Product/components/CartDrawer.vue'
    import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'
    import { isDarkMode } from '@/theme/store/theme'

    const { useToken } = theme
    const { token } = useToken()
    const isMobile = ref(window.innerWidth < 768)

    const props = defineProps({
        product: Object,
        shop: Array,
        isWishlisted: Boolean,
        isFavorited: Boolean,
        authUserId: Number,
    })

    // State
    const product = ref(props.product)
    const wishlisted = ref(props.isWishlisted)
    const favorited = ref(props.isFavorited)

    const toggleWishlist = async () => {
        try {
            const url = wishlisted.value ? '/wishlist/remove' : '/wishlist/add';
            await axios.post(url, { product_id: product.value.id });
            wishlisted.value = !wishlisted.value;
            message.success(wishlisted.value ? 'Added to wishlist!' : 'Removed from wishlist');
        } catch (error) {
            message.error('Please login to use wishlist');
        }
    }

    const toggleFavorite = async () => {
        try {
            const url = favorited.value ? '/favorite/remove' : '/favorite/add';
            await axios.post(url, { product_id: product.value.id });
            favorited.value = !favorited.value;
            message.success(favorited.value ? 'Added to favorites!' : 'Removed from favorites');
        } catch (error) {
            message.error('Please login to use favorites');
        }
    }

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
        `https://koykoy.online/products/${product.value?.id}`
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
        return [...new Set(images)];
    });

    const calculateDiscount = computed(() => {
        if (product.value.original_price && product.value.price) {
            return Math.round(((product.value.original_price - product.value.price) / product.value.original_price) * 100)
        }
        return 0
    })

    onMounted(() => {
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
        title: `${seoTitle.value}`,
        meta: [
            { name: 'description', content: seoDescription.value },
            { name: 'keywords', content: seoKeywords.value },
            { property: 'og:type', content: 'product' },
            { property: 'og:title', content: seoTitle.value },
            { property: 'og:description', content: seoDescription.value },
            { property: 'og:image', content: seoImage.value },
            { property: 'og:url', content: canonicalUrl.value },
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
    .page-wrap {
        min-height: 100vh;
        position: relative;
        overflow: hidden;
    }

    .glow-orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(120px);
        z-index: 0;
        opacity: 0.1;
        pointer-events: none;
    }
    .orb-1 { width: 500px; height: 500px; background: v-bind('token.colorPrimary'); top: -100px; right: -100px; }
    .orb-2 { width: 600px; height: 600px; background: #FF3E3E; bottom: -150px; left: -150px; }

    .page-container {
        max-width: 800px;
        margin: 0 auto;
        min-height: 100vh;
        position: relative;
        z-index: 1;
    }

    .sticky-top {
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .detail-header {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        z-index: 10;
        pointer-events: none;
    }

    .detail-header :deep(.ant-btn) {
        pointer-events: auto;
    }

    .glass-btn {
        background: rgba(255, 255, 255, 0.4) !important;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    :deep(.dark-theme) .glass-btn {
        background: rgba(30, 41, 59, 0.4) !important;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .gallery-section {
        border-bottom-left-radius: 30px;
        border-bottom-right-radius: 30px;
        overflow: hidden;
    }

    .fixed-bottom-actions {
        position: fixed;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100%;
        max-width: 800px;
        height: 75px;
        z-index: 1000;
        display: flex;
        align-items: center;
        box-shadow: 0 -4px 15px rgba(0,0,0,0.08);
    }

    .icon-link-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        cursor: pointer;
        transition: transform 0.2s;
    }

    .icon-link-item:hover {
        transform: translateY(-2px);
    }

    .icon-link-item span {
        font-size: 11px;
        margin-top: 2px;
        font-weight: 500;
    }

    .icon-link-item :deep(.anticon) {
        font-size: 20px;
    }

    .grid-title {
        font-size: 18px;
    }

    .tabs-section :deep(.ant-tabs-nav) {
        margin-bottom: 20px;
    }

    .cart-float-btn {
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }

    .relative-content {
        position: relative;
        z-index: 2;
    }

    @media (max-width: 1200px) {
        .page-container, .fixed-bottom-actions {
            max-width: 700px;
        }
    }

    @media (max-width: 768px) {
        .page-container, .fixed-bottom-actions {
            max-width: 100%;
        }
        
        .detail-body {
            padding-bottom: 90px;
        }
    }
</style>

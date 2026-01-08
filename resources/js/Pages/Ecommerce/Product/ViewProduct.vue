<template>
    <AuthenticatedLayout :nav_buttom_phone='false'>

        <!-- Optional: Add Head title for SEO -->

        <Head :title="product.name" />

        <div class="product-page-container">

            <!-- 🍞 Breadcrumb -->
            <a-breadcrumb class="mb-4 hidden-mobile">
                <a-breadcrumb-item href="/">Home</a-breadcrumb-item>
                <a-breadcrumb-item>Product</a-breadcrumb-item>
                <a-breadcrumb-item>{{ product.name }}</a-breadcrumb-item>
            </a-breadcrumb>

            <a-row :gutter="[32, 32]">

                <!-- 🖼️ LEFT COLUMN: IMAGE GALLERY -->
                <a-col :xs="24" :md="10" :lg="9">
                    <div class="gallery-wrapper">
                        <!-- Main Image -->
                        <div class="main-image-container">
                            <a-image :src="mainImage" class="main-img" :preview="{ src: mainImage }"
                                fallback="https://via.placeholder.com/500x500?text=No+Image" />
                            <!-- Mobile Wishlist Button overlay -->
                            <a-button shape="circle" class="wishlist-btn-mobile" @click="addToWishlist">
                                <template #icon>
                                    <HeartOutlined />
                                </template>
                            </a-button>
                        </div>

                        <!-- Thumbnails -->
                        <div class="thumbnails-scroll">
                            <div v-for="img in allImages" :key="img" class="thumb-item"
                                :class="{ 'active-thumb': mainImage === img }" @click="selectMainImage(img)">
                                <img :src="img" />
                            </div>
                        </div>
                    </div>
                </a-col>

                <!-- 📝 RIGHT COLUMN: PRODUCT INFO -->
                <a-col :xs="24" :md="14" :lg="15">
                    <div class="product-info-wrapper">

                        <!-- Title & Share -->
                        <div class="d-flex justify-content-between align-items-start">
                            <h1 class="product-title">{{ product.name }}</h1>
                            <a-button type="text" class="share-btn">
                                <i class="bi bi-share"></i>
                            </a-button>
                        </div>

                        <!-- Category & Rating -->
                        <div class="meta-row">
                            <span class="category-tag">{{ product.category?.name || 'General' }}</span>
                            <span class="rating-stars">⭐⭐⭐⭐⭐ (4.8)</span>
                            <span class="sold-count">1.2k Sold</span>
                        </div>

                        <!-- Price Section -->
                        <div class="price-box">
                            <div class="current-price" :style="{ color: token.colorPrimary }">
                                ${{ product.price }}
                            </div>
                            <div v-if="product.original_price" class="discount-stack">
                                <span class="original-price">${{ product.original_price }}</span>
                                <a-tag color="red" class="discount-tag">-{{ calculateDiscount }}%</a-tag>
                            </div>
                        </div>

                        <!-- Seller / Shop Card -->
                        <a-card class="shop-card" :bordered="false">
                            <div class="shop-card-inner">
                                <a-avatar :size="48" :src="`/storage/${product.shop?.logo}`">
                                    {{ product.shop?.name?.charAt(0) }}
                                </a-avatar>
                                <div class="shop-details">
                                    <h4 class="shop-name">{{ product.shop?.name }}</h4>
                                    <div class="shop-status">
                                        <span class="status-dot"></span> Online
                                    </div>
                                </div>
                                <a-button type="link" size="small" :href="`/shops/${product.shop?.slug}`">
                                    Visit Shop
                                </a-button>
                            </div>
                        </a-card>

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

                        <!-- Product Description Preview -->
                        <div class="short-desc">
                            <p>
                                {{ product.description ? product.description.substring(0, 150) + '...' : 'No descriptionavailable.' }}
                            </p>
                        </div>
                    </div>
                </a-col>
            </a-row>

            <!-- 📄 TABS SECTION (Details, Comments, Related) -->
            <div class="tabs-container mt-5">
                <a-tabs default-active-key="1" size="large" :tabBarStyle="{ fontWeight: '600' }">

                    <a-tab-pane key="1" tab="Product Details">
                        <ProductDetailInfo :product="product" />
                    </a-tab-pane>

                    <a-tab-pane key="2" tab="Reviews (124)">
                        <comment />
                    </a-tab-pane>

                    <a-tab-pane key="3" tab="Related Products">
                        <ProductGrid :products="relatedProducts" />
                        <!-- Load More Button -->
                        <div v-if="hasMore" class="text-center mt-4">
                            <a-button :loading="loading" @click="fetchProducts" shape="round">Load More</a-button>
                        </div>
                    </a-tab-pane>

                </a-tabs>
            </div>

            <!-- 📱 MOBILE FIXED BOTTOM BAR -->
            <div class="mobile-bottom-bar">
                <div class="icon-actions">
                    <a-button type="primary" @click="goToShop">
                        <span>Shop</span>
                    </a-button>
                    <!-- Chat -->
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
    import { Head } from '@inertiajs/vue3';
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

    // 1. Define Props from Inertia/Parent
    const props = defineProps({
        product: {
            type: Object,
            required: true
        },
        shop: Array, // As requested, though typically this comes attached to product
    })

    // State
    const mainImage = ref('')
    const showVariantModal = ref(false)

    // Related Products State
    const relatedProducts = ref([])
    const page = ref(1)
    const loading = ref(false)
    const hasMore = ref(true)

    // 2. Image Helper
    const imageSrc = (img) => {
        if (!img) return null;
        if (img.startsWith("http")) return img;
        return `/storage/${img}`;
    };

    // 3. Computed Properties using props.product
    const allImages = computed(() => {
        const p = props.product;
        if (!p) return [];

        const images = [];
        if (p.image) images.push(imageSrc(p.image));

        p.variants?.forEach((v) => {
            v.images?.forEach((img) => images.push(imageSrc(img.image_path)));
        });

        // Remove duplicates
        return [...new Set(images)];
    });

    const calculateDiscount = computed(() => {
        const p = props.product;
        if (p?.original_price && p?.price) {
            return Math.round(((p.original_price - p.price) / p.original_price) * 100)
        }
        return 0
    })

    // 4. Initialize Main Image immediately when product prop exists
    watch(() => props.product, () => {
        if (allImages.value.length > 0) {
            mainImage.value = allImages.value[0]
        }
    }, { immediate: true })

    // Lifecycle - Fetch only related products, main product data is already here
    onMounted(() => {
        fetchProducts()
    })

    // Methods
    const selectMainImage = (img) => (mainImage.value = img)
    const addToWishlist = () => message.success('❤️ Added to wishlist!')

    const goToShop = () => {
        if (props.product.shop?.id) {
            window.location.href = `/shops?id=${props.product.shop.id}`
        }
    }

    const openChat = () => message.info('Chat feature coming soon!')
    const showDrawer = () => { /* Logic for opening cart drawer */ }
    const handleAddToCart = () => {
        showVariantModal.value = false;
        // Add logic to refresh cart
    }

    // Fetch Related/Other Products
    const fetchProducts = async () => {
        if (loading.value || !hasMore.value) return
        loading.value = true
        try {
            const res = await axios.get(`/products?page=${page.value}`)
            const newProducts = res.data.data || res.data
            if (newProducts.length > 0) {
                // Filter out current product if API returns it
                const filtered = newProducts.filter(p => p.id !== props.product.id)
                relatedProducts.value.push(...filtered)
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
</script>

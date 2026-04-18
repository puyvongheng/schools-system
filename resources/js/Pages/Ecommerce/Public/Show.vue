<template>
     <a-row>
                <a-col :span="24" :xs="0" :lg="24">
                    <ShopHeader />
                </a-col>
            </a-row>
    <Layout :showBottomNav="false">
             

        <div class="lz-page">

      
            
            <!-- ── BREADCRUMB ─────────────────────────────────── -->
            <div class="lz-breadcrumb">
                <div class="lz-breadcrumb-inner">
                    <!-- Back button (desktop) -->
                    <button class="lz-back-btn" @click="goBack">
                         <LeftOutlined />
                        <span>{{ t('back') }}</span>
                    </button>
                    <a-breadcrumb separator=">">
                        <a-breadcrumb-item><a href="/shop">{{ t('shop') }}</a></a-breadcrumb-item>
                        <a-breadcrumb-item v-if="product.category">
                            <a :href="`/shop?category=${product.category?.id}`">{{ product.category?.name }}</a>
                        </a-breadcrumb-item>
                        <a-breadcrumb-item class="lz-breadcrumb-current">{{ product.name }}</a-breadcrumb-item>
                    </a-breadcrumb>
                </div>
            </div>

            <!-- ── MAIN CONTENT ───────────────────────────────── -->
            <div class="lz-main">

                <!-- LEFT: Gallery -->
                <div class="lz-gallery-col">
                    <div class="lz-gallery-sticky">
                        <!-- Main Image -->
                        <div class="lz-main-img-wrap">
                            <!-- Back button overlay (mobile only) -->
                            <button class="lz-mobile-back-btn" @click="goBack">
                                <LeftOutlined />
                            </button>

                            <a-image
                                :src="mainImage"
                                class="lz-main-img"
                                :preview="{ src: mainImage }"
                                fallback="https://via.placeholder.com/500x500?text=No+Image"
                            />
                            <div class="lz-img-badge" v-if="calculateDiscount > 0">-{{ calculateDiscount }}%</div>
                        </div>

                        <!-- Thumbnails -->
                        <div class="lz-thumbs">
                            <button class="lz-thumb-nav" @click="thumbScroll(-1)"><LeftOutlined /></button>
                            <div class="lz-thumbs-track" ref="thumbsTrack">
                                <div
                                    v-for="(img, i) in allImages" :key="i"
                                    class="lz-thumb"
                                    :class="{ 'lz-thumb-active': mainImage === img }"
                                    @click="mainImage = img"
                                >
                                    <img :src="img" />
                                </div>
                            </div>
                            <button class="lz-thumb-nav" @click="thumbScroll(1)"><RightOutlined /></button>
                        </div>

                        <!-- Share / Like actions -->
                        <div class="lz-gallery-actions">
                            <a-button type="text" size="small" @click="toggleWishlist">
                                <HeartFilled v-if="wishlisted" style="color:#ff4d4f" />
                                <HeartOutlined v-else :style="{ color: token.colorTextSecondary }" />
                                <span :style="{ color: token.colorTextSecondary }">{{ wishlisted ? t('wishlisted_label') : t('wishlist_label') }}</span>
                            </a-button>
                            <a-button type="text" size="small">
                                <ShareAltOutlined :style="{ color: token.colorTextSecondary }" />
                                <span :style="{ color: token.colorTextSecondary }">{{ t('share_label') }}</span>
                            </a-button>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: Product Info -->
                <div class="lz-info-col">

                    <!-- Brand + Title -->
                    <div class="lz-title-block">
                        <div v-if="product.shop" class="lz-brand-row">
                            <a-tag color="error" style="font-size:11px;font-weight:700;border-radius:3px;">LazMall</a-tag>
                            <a :href="`/shops/${product.shop?.slug}`" class="lz-brand-name">{{ product.shop?.name }}</a>
                        </div>
                        <h1 class="lz-product-title" :style="{ color: token.colorTextHeading }">{{ product.name }}</h1>

                        <!-- Rating Row -->
                        <a-flex align="center" gap="8" class="lz-rating-row">
                            <a-rate :value="product.averageRating || 0" allow-half disabled class="lz-stars" />
                            <span class="lz-rating-val">{{ (product.averageRating || 0).toFixed(1) }}</span>
                            <span class="lz-rating-count">{{ product.reviewCount || 0 }} {{ t('reviews_label') }}</span>
                            <a-divider type="vertical" />
                            <span class="lz-sold">{{ formatNumber(product.salesCount || 0) }} {{ t('sold_label') }}</span>
                        </a-flex>
                    </div>

                    <!-- Price Block -->
                    <div class="lz-price-block">
                        <div class="lz-price-row">
                            <span class="lz-price-currency">$</span>
                            <span class="lz-price-main">{{ product.price }}</span>
                            <span v-if="displayOriginalPrice" class="lz-price-original">${{ displayOriginalPrice }}</span>
                            <span v-if="calculateDiscount > 0" class="lz-price-disc-badge">-{{ calculateDiscount }}%</span>
                        </div>

                        <!-- Promotions -->
                        <div v-if="product.product_metadata?.promotions" class="lz-promotions">
                            <span class="lz-promo-label" :style="{ color: token.colorTextSecondary }">{{ t('promotions') }}</span>
                            <div class="lz-promo-chips">
                                <span v-for="(promo, idx) in product.product_metadata.promotions.split(',')" :key="idx" class="lz-promo-chip">
                                    {{ promo.trim() }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <a-divider style="margin: 12px 0" />

                    <!-- Delivery -->
                    <div class="lz-meta-row">
                        <span class="lz-meta-label" :style="{ color: token.colorTextSecondary }">{{ t('delivery') }}</span>
                        <div class="lz-meta-value">
                            <EnvironmentOutlined style="color:#ff4d4f" />
                            <span :style="{ color: token.colorText }"> 
                                {{ product.product_metadata?.delivery_method || t('delivered_by_seller') }} 
                                <span v-if="product.product_metadata?.delivery_time" class="opacity-60 ms-1">({{ product.product_metadata.delivery_time }})</span>
                            </span>
                            <RightOutlined :style="{ color: token.colorTextSecondary, fontSize: '11px' }" />
                        </div>
                    </div>

                    <!-- Return & Warranty -->
                    <div class="lz-meta-row mt-2">
                        <span class="lz-meta-label" :style="{ color: token.colorTextSecondary }">{{ t('return_warranty') }}</span>
                        <div class="lz-meta-value">
                            <SafetyCertificateOutlined style="color:#52c41a" />
                            <span :style="{ color: token.colorText }"> 
                                {{ product.product_metadata?.warranty || t('authentic_guaranteed') }} 
                                <span v-if="product.product_metadata?.return_policy" class="opacity-60 ms-1">· {{ product.product_metadata.return_policy }}</span>
                            </span>
                            <RightOutlined :style="{ color: token.colorTextSecondary, fontSize: '11px' }" />
                        </div>
                    </div>

                    <a-divider style="margin: 12px 0" />

                    <!-- Variants -->
                    <div v-if="product.variants?.length" class="lz-variants-block">
                        <div class="lz-variants-label">
                            <span :style="{ color: token.colorTextSecondary }">{{ t('options_label') }}</span>
                            <span class="lz-variant-selected" :style="{ color: token.colorText }">{{ selectedVariant?.name ?? t('select_option') }}</span>
                        </div>
                        <div class="lz-variants-grid">
                            <div
                                v-for="v in product.variants" :key="v.id"
                                class="lz-variant-chip"
                                :class="{ 'lz-variant-active': selectedVariant?.id === v.id }"
                                @click="selectedVariant = v"
                                :style="selectedVariant?.id === v.id ? { borderColor: token.colorPrimary, color: token.colorPrimary } : { borderColor: token.colorBorderSecondary, color: token.colorText }"
                            >
                                <img v-if="v.images?.[0]" :src="`/storage/${v.images[0].image_path}`" class="lz-variant-chip-img" />
                                <span>{{ v.name }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Quantity -->
                    <div class="lz-qty-block">
                        <span class="lz-meta-label" :style="{ color: token.colorTextSecondary }">{{ t('quantity') }}</span>
                        <div class="lz-qty-control">
                            <button class="lz-qty-btn" @click="qty = Math.max(1, qty - 1)">-</button>
                            <input class="lz-qty-input" v-model.number="qty" type="number" min="1" />
                            <button class="lz-qty-btn" @click="qty++">+</button>
                        </div>
                    </div>

                    <a-divider style="margin: 12px 0" />

                    <!-- CTA Buttons (desktop) -->
                    <div class="lz-cta-desktop">
                        <a-flex gap="12" align="center">
                            <a-button
                                size="large"
                                class="lz-btn-buynow"
                                @click="openSelectionModal('buy')"
                            >{{ t('buy_now') }}</a-button>
                            <a-button
                                type="primary"
                                danger
                                size="large"
                                class="lz-btn-cart"
                                @click="openSelectionModal('cart')"
                            >
                                <ShoppingCartOutlined /> {{ t('add_to_cart') }}
                            </a-button>
                            <a-button type="text" shape="circle" @click="toggleFavorite">
                                <StarFilled v-if="favorited" style="color:#faad14;font-size:20px" />
                                <StarOutlined v-else style="font-size:20px" :style="{ color: token.colorTextSecondary }" />
                            </a-button>
                        </a-flex>
                    </div>

                </div>

                <!-- STICKY RIGHT PANEL (shows on scroll, desktop only) -->
                <div class="lz-sticky-panel" :style="{ background: isDarkMode ? '#1e293b' : '#fff', border: `1px solid ${token.colorBorderSecondary}` }">
                    <div class="lz-sticky-price" :style="{ color: '#ff4d4f' }">
                        ${{ product.price }}
                        <span v-if="displayOriginalPrice" class="lz-sticky-original">${{ displayOriginalPrice }}</span>
                        <span v-if="calculateDiscount > 0" class="lz-sticky-disc">-{{ calculateDiscount }}%</span>
                    </div>

                    <div v-if="product.variants?.length" class="lz-sticky-variants">
                        <div class="lz-variants-label mb-2">
                            <span style="font-size:12px;" :style="{ color: token.colorTextSecondary }">{{ t('options_label') }}</span>
                        </div>
                        <div class="lz-sticky-variants-list">
                            <div
                                v-for="v in product.variants" :key="v.id"
                                class="lz-sticky-v-chip"
                                :class="{ 'lz-variant-active': selectedVariant?.id === v.id }"
                                @click="selectedVariant = v"
                                :style="selectedVariant?.id === v.id ? { borderColor: token.colorPrimary } : { borderColor: token.colorBorderSecondary }"
                            >
                                {{ v.name }}
                            </div>
                        </div>
                    </div>

                    <a-flex gap="8" vertical class="mt-3">
                        <a-button block size="large" class="lz-btn-buynow" @click="openSelectionModal('buy')">{{ t('buy_now') }}</a-button>
                        <a-button block type="primary" danger size="large" @click="openSelectionModal('cart')">
                            <ShoppingCartOutlined /> {{ t('add_to_cart') }}
                        </a-button>
                    </a-flex>
                </div>

            </div>

            <!-- ── SHOP CARD ───────────────────────────────────── -->
            <div class="lz-shop-section">
                <div class="lz-shop-card" :style="{ background: isDarkMode ? 'rgba(30,41,59,0.7)' : '#fff', border: `1px solid ${token.colorBorderSecondary}` }">
                    <ShopCardMini :shop="product.shop" />
                </div>
            </div>

            <!-- ── SPONSORED / SIMILAR + TABS ────────────────── -->
            <div class="lz-bottom-section">

                <!-- Sponsored Products (left, desktop) -->
                <div class="lz-sponsored-col" v-if="products.length">
                    <div class="lz-section-header" :style="{ color: token.colorTextHeading }">{{ t('sponsored_products') }}</div>
                    <div class="lz-sponsored-grid">
                        <div v-for="p in products.slice(0, 4)" :key="p.id" class="lz-sponsored-card"
                            :style="{ background: isDarkMode ? 'rgba(30,41,59,0.6)' : '#fff', border: `1px solid ${token.colorBorderSecondary}` }">
                            <div class="lz-sp-img-wrap">
                                <img :src="imageSrc(p.image)" class="lz-sp-img" />
                            </div>
                            <div class="lz-sp-body">
                                <div class="lz-sp-name" :style="{ color: token.colorText }">{{ p.name }}</div>
                                <div class="lz-sp-price">
                                    <span class="lz-sp-main-price">${{ p.price }}</span>
                                    <span v-if="p.original_price" class="lz-sp-old">${{ p.original_price }}</span>
                                    <span v-if="p.original_price" class="lz-sp-pct">
                                        -{{ Math.round(((p.original_price - p.price) / p.original_price) * 100) }}%
                                    </span>
                                </div>
                                <a-rate :value="4.9" disabled allow-half style="font-size:11px" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabs: Reviews | Details | Recommendations -->
                <div class="lz-tabs-col">
                    <div class="lz-tabs-card" :style="{ background: isDarkMode ? 'rgba(30,41,59,0.6)' : '#fff', border: `1px solid ${token.colorBorderSecondary}` }">
                        <a-tabs default-active-key="reviews" size="large"
                            :tabBarStyle="{ fontWeight: '600', padding: '0 24px', marginBottom: 0 }">
                            <a-tab-pane key="reviews" :tab="'⭐ ' + t('reviews_tab')">
                                <div class="lz-tab-body">
                                    <comment :productId="product.id" :currentUserId="authUserId" />
                                </div>
                            </a-tab-pane>
                            <a-tab-pane key="details" :tab="'📋 ' + t('product_details_tab')">
                                <div class="lz-tab-body">
                                    <ProductDetailInfo :product="product" />
                                </div>
                            </a-tab-pane>
                            <a-tab-pane key="recommend" :tab="'🔍 ' + t('recommendations_tab')">
                                <div class="lz-tab-body">
                                    <ProductGrid :products="products" />
                                    <div v-if="hasMore" class="text-center mt-5 pb-4">
                                        <a-button :loading="loading" @click="fetchProducts" shape="round"
                                            :style="{ color: token.colorPrimary, borderColor: token.colorPrimary }">
                                            {{ t('load_more') }}
                                        </a-button>
                                    </div>
                                </div>
                            </a-tab-pane>
                        </a-tabs>
                    </div>
                </div>
            </div>

            <!-- ── MOBILE FIXED BOTTOM BAR ───────────────────── -->
            <div class="lz-mobile-bar"
                :style="{ background: isDarkMode ? 'rgba(15,23,42,0.95)' : 'rgba(255,255,255,0.97)', borderTop: `1px solid ${token.colorBorderSecondary}` }">
                <div class="lz-mobile-icons">
                    <div class="lz-icon-btn" @click="goToShop">
                        <ShopOutlined style="font-size:20px" />
                        <span>{{ t('shop') }}</span>
                    </div>
                    <div class="lz-icon-btn" @click="openChat">
                        <MessageOutlined style="font-size:20px" />
                        <span>{{ t('chat_label') }}</span>
                    </div>
                </div>
                <a-flex gap="8" class="lz-mobile-cta">
                    <a-button class="lz-btn-buynow flex-1" style="height:44px" @click="openSelectionModal('buy')">{{ t('buy_now') }}</a-button>
                    <a-button type="primary" danger class="flex-1" style="height:44px;border-radius:6px;font-weight:700" @click="openSelectionModal('cart')">
                        {{ t('add_to_cart') }}
                    </a-button>
                </a-flex>
            </div>

            <!-- ── MODALS ─────────────────────────────────────── -->
            <VariantModal :product="product" :open="showVariantModal" :mode="modalMode" @close="showVariantModal = false" @added="handleAddToCart" />
            <CartDrawer />

            <!-- Floating Cart -->
            <a-float-button shape="circle" type="primary" @click="showDrawer"
                :badge="{ count: 0, color: 'red' }"
                :style="{ bottom: isMobile ? '88px' : '32px', right: '24px' }">
                <template #icon><ShoppingCartOutlined /></template>
            </a-float-button>

        </div>
    </Layout>
</template>

<script setup>
import { useHead } from '@vueuse/head'
import { useI18n } from 'vue-i18n'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'

import ProductGallery from '@/Pages/Ecommerce/Product/components/ProductGallery.vue'
import ProductInfo from '@/Pages/Ecommerce/Product/components/ProductInfo.vue'
import ShopHeader from '@/Pages/Ecommerce/layout/ShopHeader.vue'
import ShopCardMini from '@/Pages/Ecommerce/Product/components/ShopCardMini.vue'
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import {
    LeftOutlined, RightOutlined,
    ShareAltOutlined, HeartOutlined, HeartFilled,
    StarOutlined, StarFilled,
    ShopOutlined, MessageOutlined, ShoppingCartOutlined,
    SafetyCertificateOutlined, EnvironmentOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
import ProductDetailInfo from '@/Pages/Ecommerce/Product/components/ProductDetailInfo.vue'
import comment from '@/Pages/Ecommerce/Product/comment.vue'
import VariantModal from '@/Pages/Ecommerce/Product/components/VariantModal.vue'
import CartDrawer from '@/Pages/Ecommerce/Product/components/CartDrawer.vue'
import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()
const isMobile = ref(window.innerWidth < 768)
const thumbsTrack = ref(null)

const props = defineProps({
    product: Object,
    shop: Array,
    isWishlisted: Boolean,
    isFavorited: Boolean,
    authUserId: Number,
})

const product = ref(props.product)
const wishlisted = ref(props.isWishlisted)
const favorited = ref(props.isFavorited)
const selectedVariant = ref(props.product.variants?.[0] ?? null)
const qty = ref(1)
const showVariantModal = ref(false)
const modalMode = ref('cart') // 'cart' or 'buy'
const products = ref([])
const page = ref(1)
const loading = ref(false)
const hasMore = ref(true)

const imageSrc = (img) => {
    if (!img) return null
    if (img.startsWith('http')) return img
    return `/storage/${img}`
}

const mainImage = ref(imageSrc(props.product.image))

const allImages = computed(() => {
    const images = []
    if (product.value.image) images.push(imageSrc(product.value.image))
    product.value.variants?.forEach(v => v.images?.forEach(img => images.push(imageSrc(img.image_path))))
    return [...new Set(images)]
})

const calculateDiscount = computed(() => {
    if (product.value.original_price && product.value.price) {
        return Math.round(((product.value.original_price - product.value.price) / product.value.original_price) * 100)
    }
    return 0
})

const formatNumber = (num) => {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M'
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K'
    return num
}

const displayOriginalPrice = computed(() => {
    if (product.value.original_price) return product.value.original_price
    return (product.value.price * 1.25).toFixed(2)
})

const thumbScroll = (dir) => {
    if (thumbsTrack.value) thumbsTrack.value.scrollBy({ left: dir * 120, behavior: 'smooth' })
}

const toggleWishlist = async () => {
    try {
        const url = wishlisted.value ? '/wishlist/remove' : '/wishlist/add'
        await axios.post(url, { product_id: product.value.id })
        wishlisted.value = !wishlisted.value
        message.success(wishlisted.value ? t('msg_added_to_wishlist') : t('msg_removed_from_wishlist'))
    } catch { message.error(t('msg_login_wishlist')) }
}

const toggleFavorite = async () => {
    try {
        const url = favorited.value ? '/favorite/remove' : '/favorite/add'
        await axios.post(url, { product_id: product.value.id })
        favorited.value = !favorited.value
    } catch { message.error(t('msg_login_required')) }
}

const goBack = () => window.history.back()
const goToShop = () => window.location.href = `/shops/${product.value.shop?.slug}`
const openChat = () => message.info(t('msg_chat_soon'))

const openSelectionModal = (mode) => {
    modalMode.value = mode
    showVariantModal.value = true
}

const showDrawer = () => {}

const handleAddToCart = (data) => {
    // If it was a 'buy' mode, the modal already handles redirection usually, 
    // but we can enforce it here if needed.
    // At the very least, refresh cart count.
    message.success(t('msg_added_to_cart'))
}

const fetchProducts = async () => {
    if (loading.value || !hasMore.value) return
    loading.value = true
    try {
        const res = await axios.get(`/products?page=${page.value}`)
        const newProducts = res.data.data || res.data
        if (newProducts.length > 0) { products.value.push(...newProducts); page.value++ }
        else hasMore.value = false
    } catch (e) { console.error(e) }
    finally { loading.value = false }
}

onMounted(() => fetchProducts())

// SEO
const seoTitle = computed(() => product.value?.name ? `${product.value.name} | KoyKoy Online` : 'Product | KoyKoy Online')
const seoDescription = computed(() => product.value?.description?.substring(0, 160) ?? 'Buy products online')
const seoImage = computed(() => mainImage.value ?? 'https://koykoy.online/default-og.png')
const canonicalUrl = computed(() => `https://koykoy.online/products/${product.value?.id}`)

useHead({
    title: seoTitle.value,
    meta: [
        { name: 'description', content: seoDescription.value },
        { property: 'og:title', content: seoTitle.value },
        { property: 'og:description', content: seoDescription.value },
        { property: 'og:image', content: seoImage.value },
        { property: 'og:url', content: canonicalUrl.value },
        { name: 'twitter:card', content: 'summary_large_image' },
    ],
    link: [{ rel: 'canonical', href: canonicalUrl.value }],
})
</script>

<style scoped>
/* ══════════════════════════════════════
   PAGE SHELL
══════════════════════════════════════ */
.lz-page {
    min-height: 100vh;
    padding-bottom: 80px;
}

/* ══════════════════════════════════════
   BREADCRUMB
══════════════════════════════════════ */
.lz-breadcrumb {
    background: v-bind('isDarkMode ? "rgba(30,41,59,0.8)" : "#fff"');
    border-bottom: 1px solid v-bind('token.colorBorderSecondary');
    padding: 10px 0;
}
.lz-breadcrumb-inner {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 24px;
    display: flex;
    align-items: center;
    gap: 14px;
}
.lz-breadcrumb-current {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 400px;
    display: inline-block;
}

/* ── Desktop Back Button ── */
.lz-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: none;
    border: 1px solid v-bind('token.colorBorderSecondary');
    border-radius: 6px;
    padding: 4px 12px;
    font-size: 13px;
    font-weight: 600;
    color: v-bind('token.colorText');
    cursor: pointer;
    flex-shrink: 0;
    transition: all 0.2s;
    white-space: nowrap;
}
.lz-back-btn:hover {
    border-color: #ff4d4f;
    color: #ff4d4f;
    background: #fff1f0;
}

/* ── Mobile Back Button (floating overlay on gallery) ── */
.lz-mobile-back-btn {
    display: none;
    position: absolute;
    top: 12px;
    left: 12px;
    z-index: 10;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.45);
    backdrop-filter: blur(6px);
    border: none;
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    align-items: center;
    justify-content: center;
    transition: background 0.2s;
}
.lz-mobile-back-btn:hover { background: rgba(0,0,0,0.65); }

/* ══════════════════════════════════════
   MAIN GRID  (gallery | info | sticky)
══════════════════════════════════════ */
.lz-main {
    max-width: 1400px;
    margin: 16px auto 0;
    padding: 0 16px;
    display: grid;
    grid-template-columns: 400px 1fr 280px;
    gap: 20px;
    align-items: start;
}

/* ── Gallery ── */
.lz-gallery-col { min-width: 0; }
.lz-gallery-sticky { position: sticky; top: 70px; }

.lz-main-img-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 1/1;
    border: 1px solid v-bind('token.colorBorderSecondary');
    border-radius: 8px;
    overflow: hidden;
    background: v-bind('isDarkMode ? "rgba(30,41,59,0.5)" : "#fff"');
}

:deep(.lz-main-img) { width: 100%; height: 100%; }
:deep(.lz-main-img .ant-image) { width: 100%; height: 100%; }
:deep(.lz-main-img .ant-image-img) {
    width: 100%; height: 100%;
    object-fit: contain;
    transition: transform 0.4s ease;
}
.lz-main-img-wrap:hover :deep(.ant-image-img) { transform: scale(1.06); }

.lz-img-badge {
    position: absolute;
    top: 10px; right: 10px;
    background: #ff4d4f;
    color: #fff;
    font-size: 12px; font-weight: 700;
    padding: 2px 8px;
    border-radius: 4px;
}

/* Thumbnails */
.lz-thumbs {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: 10px;
}
.lz-thumbs-track {
    display: flex;
    gap: 8px;
    overflow-x: auto;
    scroll-behavior: smooth;
    scrollbar-width: none;
    flex: 1;
    padding: 4px 0;
}
.lz-thumbs-track::-webkit-scrollbar { display: none; }
.lz-thumb {
    width: 62px; height: 62px;
    flex-shrink: 0;
    border: 2px solid v-bind('token.colorBorderSecondary');
    border-radius: 6px;
    overflow: hidden;
    cursor: pointer;
    transition: border-color 0.2s;
}
.lz-thumb img { width: 100%; height: 100%; object-fit: cover; }
.lz-thumb-active { border-color: #ff4d4f !important; }

.lz-thumb-nav {
    background: none;
    border: 1px solid v-bind('token.colorBorderSecondary');
    border-radius: 50%;
    width: 28px; height: 28px;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    color: v-bind('token.colorTextSecondary');
    transition: all 0.2s;
}
.lz-thumb-nav:hover { border-color: #ff4d4f; color: #ff4d4f; }

/* Gallery actions (share / like) */
.lz-gallery-actions {
    display: flex;
    gap: 16px;
    margin-top: 12px;
    justify-content: center;
}

/* ── Info Column ── */
.lz-info-col { min-width: 0; }

.lz-title-block {
    background: v-bind('isDarkMode ? "rgba(30,41,59,0.6)" : "#fff"');
    border: 1px solid v-bind('token.colorBorderSecondary');
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 12px;
}

.lz-brand-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}
.lz-brand-name {
    font-size: 13px;
    font-weight: 600;
    color: #1890ff;
    text-decoration: none;
    transition: all 0.2s;
}
.lz-brand-name:hover {
    color: #40a9ff;
    text-decoration: underline;
}
.lz-product-title {
    font-size: 18px;
    font-weight: 700;
    line-height: 1.4;
    margin: 0 0 10px;
}
.lz-rating-row { flex-wrap: wrap; }
.lz-stars { font-size: 14px !important; }
.lz-rating-val { font-weight: 700; color: #faad14; font-size: 14px; }
.lz-rating-count { color: #888; font-size: 13px; }
.lz-sold { color: #888; font-size: 13px; }

/* Price Block */
.lz-price-block {
    background: v-bind('isDarkMode ? "rgba(255,77,79,0.08)" : "#fff5f5"');
    border: 1px solid v-bind('token.colorBorderSecondary');
    border-radius: 8px;
    padding: 16px 20px;
    margin-bottom: 12px;
}
.lz-price-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
    flex-wrap: wrap;
}
.lz-price-currency { font-size: 18px; font-weight: 700; color: #ff4d4f; margin-top: 4px; }
.lz-price-main { font-size: 38px; font-weight: 900; color: #ff4d4f; line-height: 1; }
.lz-price-original { text-decoration: line-through; color: #9ca3af; font-size: 16px; }
.lz-price-disc-badge {
    background: #ff4d4f;
    color: #fff;
    font-size: 12px; font-weight: 700;
    padding: 2px 8px; border-radius: 4px;
}

.lz-promotions {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-top: 12px;
}
.lz-promo-label { font-size: 13px; flex-shrink: 0; margin-top: 3px; }
.lz-promo-chips { display: flex; flex-wrap: wrap; gap: 6px; }
.lz-promo-chip {
    background: v-bind('isDarkMode ? "rgba(255,77,79,0.15)" : "#fff1f0"');
    border: 1px solid #ffccc7;
    color: #ff4d4f;
    font-size: 12px;
    padding: 3px 10px;
    border-radius: 4px;
    white-space: nowrap;
}

/* Meta Rows (Delivery, Warranty) */
.lz-meta-row {
    display: flex;
    gap: 12px;
    align-items: flex-start;
}
.lz-meta-label {
    font-size: 13px;
    min-width: 120px;
    flex-shrink: 0;
}
.lz-meta-value {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 13px;
    flex-wrap: wrap;
}

/* Variant chips */
.lz-variants-block { margin-bottom: 16px; }
.lz-variants-label {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-bottom: 10px;
    font-size: 13px;
}
.lz-variant-selected { font-weight: 600; }
.lz-variants-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.lz-variant-chip {
    display: flex;
    align-items: center;
    gap: 6px;
    border: 1px solid;
    border-radius: 6px;
    padding: 5px 12px;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.2s;
    background: transparent;
}
.lz-variant-chip:hover { opacity: 0.8; }
.lz-variant-chip-img {
    width: 22px; height: 22px;
    border-radius: 4px;
    object-fit: cover;
}
.lz-variant-active { box-shadow: 0 0 0 1px v-bind('token.colorPrimary'); }

/* Quantity */
.lz-qty-block {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 4px;
}
.lz-qty-control {
    display: flex;
    align-items: center;
    border: 1px solid v-bind('token.colorBorderSecondary');
    border-radius: 6px;
    overflow: hidden;
}
.lz-qty-btn {
    width: 36px; height: 36px;
    background: v-bind('isDarkMode ? "rgba(255,255,255,0.05)" : "#f5f5f5"');
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: v-bind('token.colorText');
    transition: background 0.2s;
}
.lz-qty-btn:hover { background: v-bind('isDarkMode ? "rgba(255,255,255,0.1)" : "#e8e8e8"'); }
.lz-qty-input {
    width: 52px;
    text-align: center;
    border: none;
    outline: none;
    font-size: 15px;
    font-weight: 600;
    background: transparent;
    color: v-bind('token.colorText');
}

/* CTA Buttons */
.lz-cta-desktop { margin-top: 4px; }
.lz-btn-buynow {
    height: 48px !important;
    font-weight: 700 !important;
    font-size: 15px !important;
    border-radius: 6px !important;
    background: #fff !important;
    border: 2px solid #ff4d4f !important;
    color: #ff4d4f !important;
    min-width: 140px;
    transition: all 0.2s !important;
}
.lz-btn-buynow:hover { background: #fff1f0 !important; }
.lz-btn-cart {
    height: 48px !important;
    font-weight: 700 !important;
    font-size: 15px !important;
    border-radius: 6px !important;
    min-width: 160px;
}

/* ── Sticky Right Panel ── */
.lz-sticky-panel {
    border-radius: 8px;
    padding: 16px;
    position: sticky;
    top: 70px;
}
.lz-sticky-price {
    font-size: 28px;
    font-weight: 900;
    margin-bottom: 4px;
}
.lz-sticky-original {
    font-size: 14px;
    text-decoration: line-through;
    color: #9ca3af;
    margin-left: 6px;
}
.lz-sticky-disc {
    font-size: 13px;
    color: #ff4d4f;
    font-weight: 700;
    margin-left: 4px;
}
.lz-sticky-variants-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
    max-height: 200px;
    overflow-y: auto;
    scrollbar-width: thin;
}
.lz-sticky-v-chip {
    font-size: 12px;
    padding: 5px 10px;
    border: 1px solid;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* ══════════════════════════════════════
   SHOP SECTION
══════════════════════════════════════ */
.lz-shop-section {
    max-width: 1400px;
    margin: 16px auto 0;
    padding: 0 16px;
}
.lz-shop-card {
    border-radius: 8px;
    padding: 16px;
}

/* ══════════════════════════════════════
   BOTTOM SECTION (sponsored + tabs)
══════════════════════════════════════ */
.lz-bottom-section {
    max-width: 1400px;
    margin: 16px auto 0;
    padding: 0 16px;
    display: grid;
    grid-template-columns: 300px 1fr;
    gap: 20px;
    align-items: start;
}

/* Sponsored */
.lz-section-header {
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 12px;
    padding-left: 4px;
}
.lz-sponsored-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
.lz-sponsored-card {
    border-radius: 8px;
    overflow: hidden;
    cursor: pointer;
    transition: box-shadow 0.2s;
}
.lz-sponsored-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.1); }
.lz-sp-img-wrap { aspect-ratio: 1/1; overflow: hidden; }
.lz-sp-img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s; }
.lz-sponsored-card:hover .lz-sp-img { transform: scale(1.05); }
.lz-sp-body { padding: 8px 10px 10px; }
.lz-sp-name { font-size: 12px; line-height: 1.4; margin-bottom: 4px; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.lz-sp-price { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 4px; }
.lz-sp-main-price { font-weight: 800; color: #ff4d4f; font-size: 14px; }
.lz-sp-old { text-decoration: line-through; color: #9ca3af; font-size: 11px; }
.lz-sp-pct { color: #ff4d4f; font-size: 11px; font-weight: 700; }

/* Tabs */
.lz-tabs-col { min-width: 0; }
.lz-tabs-card { border-radius: 8px; overflow: hidden; }
.lz-tab-body { padding: 16px 24px 24px; }

/* ══════════════════════════════════════
   MOBILE BOTTOM BAR
══════════════════════════════════════ */
.lz-mobile-bar {
    display: none;
    position: fixed;
    bottom: 0; left: 0; right: 0;
    height: 68px;
    z-index: 1000;
    padding: 0 12px;
    align-items: center;
    gap: 12px;
    box-shadow: 0 -4px 16px rgba(0,0,0,0.1);
}
.lz-mobile-icons { display: flex; gap: 20px; }
.lz-icon-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    font-size: 11px;
    color: v-bind('token.colorTextSecondary');
    cursor: pointer;
}
.lz-mobile-cta { flex: 1; }

/* ══════════════════════════════════════
   RESPONSIVE — TABLET  ≤ 1150px
══════════════════════════════════════ */
@media (max-width: 1150px) {
    .lz-main {
        grid-template-columns: 360px 1fr;
    }
    .lz-sticky-panel { display: none; }
    .lz-bottom-section { grid-template-columns: 240px 1fr; }
}

/* ══════════════════════════════════════
   RESPONSIVE — MOBILE  ≤ 768px
══════════════════════════════════════ */
@media (max-width: 768px) {
    .lz-breadcrumb { display: none; }

    .lz-main {
        grid-template-columns: 1fr;
        padding: 0;
        gap: 0;
        margin-top: 0;
    }

    .lz-gallery-sticky { position: static; }
    .lz-main-img-wrap { border-radius: 0; border-left: none; border-right: none; border-top: none; }

    .lz-title-block { border-radius: 0; border-left: none; border-right: none; margin-bottom: 8px; }
    .lz-price-block { border-radius: 0; border-left: none; border-right: none; }
    .lz-cta-desktop { display: none; }
    .lz-sticky-panel { display: none; }

    .lz-thumbs { padding: 0 12px; }

    .lz-shop-section { padding: 8px 0; margin-top: 0; }
    .lz-shop-card { border-radius: 0; border-left: none; border-right: none; }

    .lz-bottom-section {
        grid-template-columns: 1fr;
        padding: 8px 0;
        gap: 8px;
        margin-top: 0;
    }
    .lz-tabs-card { border-radius: 0; border-left: none; border-right: none; }
    .lz-sponsored-col { padding: 0 12px; }

    .lz-mobile-bar { display: flex; }
    .lz-mobile-back-btn { display: flex; }

    .lz-page { padding-bottom: 68px; }
}
</style>

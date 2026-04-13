<template>
    <AuthenticatedLayout :showBottomNav="false">

        <!-- ── Shop Sticky Header ── -->
        <ShopHeader />

        <!-- ══════════════ DESKTOP BREADCRUMB BAR ══════════════ -->
        <div class="cart-breadcrumb-bar d-none d-lg-block"
          >
            <div class="cart-breadcrumb-inner">
                <a-flex align="center" justify="space-between">
                    <!-- Left: back + breadcrumb -->
                    <a-space size="14" align="center">
                        <a-button size="small" @click="router.visit('/shop')" class="cart-back-btn">
                            <template #icon><LeftOutlined /></template>
                            {{ t('back') }}
                        </a-button>
                        <a-breadcrumb separator=">">
                            <a-breadcrumb-item>
                                <a href="/shop"><ShopOutlined style="margin-right:4px" />{{ t('shop') }}</a>
                            </a-breadcrumb-item>
                            <a-breadcrumb-item>
                                <a href="/product"><AppstoreOutlined style="margin-right:4px" />{{ t('products') }}</a>
                            </a-breadcrumb-item>
                            <a-breadcrumb-item>
                                <ShoppingCartOutlined style="margin-right:4px" />
                                {{ t('shopping_cart') }}
                                <a-badge v-if="items.length" :count="items.length" color="#ff4d4f" style="margin-left:6px" />
                            </a-breadcrumb-item>
                        </a-breadcrumb>
                    </a-space>

                    <!-- Right: My Orders link -->
                    <a-button type="default" shape="round" size="small" @click="router.visit('/user/orders')" class="my-orders-btn">
                        <template #icon><OrderedListOutlined /></template>
                        {{ t('my_orders') }}
                    </a-button>
                </a-flex>
            </div>
        </div>

        <div class="cart-page-wrapper">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- ══ MOBILE HEADER (sticky) ══ -->
            <div class="cart-mobile-header d-lg-none sticky-top"
                :style="{ background: isDarkMode ? 'rgba(30,41,59,0.85)' : 'rgba(255,255,255,0.92)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                <div class="px-3 py-3 d-flex align-items-center justify-content-between">
                    <a-button type="text" shape="circle" size="large" @click="router.visit('/product')">
                        <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                    </a-button>
                    <div class="text-center">
                        <span class="fw-bold" style="font-size:18px" :style="{ color: token.colorTextHeading }">{{ t('shopping_cart') }}</span>
                        <span class="ms-2 text-secondary" style="font-size:14px">({{ items.length }})</span>
                    </div>
                    <!-- My Orders shortcut (mobile) -->
                    <a-button type="text" shape="circle" size="large" @click="router.visit('/user/orders')">
                        <template #icon><OrderedListOutlined :style="{ fontSize: '18px', color: token.colorPrimary }" /></template>
                    </a-button>
                </div>
            </div>

            <!-- ══ PAGE BODY ══ -->
            <div class="page-wide-container">
                <div class="cart-body px-4 py-4">

                    <!-- LOADING -->
                    <div v-if="loading" class="center-state py-16">
                        <a-spin size="large" />
                    </div>

                    <!-- EMPTY -->
                    <div v-else-if="items.length === 0" class="center-state py-16" data-aos="fade-up">
                        <a-empty description="Your cart is currently empty">
                            <a-space direction="vertical" size="12" align="center">
                                <a-button type="primary" danger shape="round" size="large" @click="router.visit('/product')">
                                    <template #icon><AppstoreOutlined /></template>
                                    {{ t('browse_products') }}
                                </a-button>
                                <a-button shape="round" @click="router.visit('/user/orders')" :style="{ borderColor: token.colorBorder }">
                                    <template #icon><OrderedListOutlined /></template>
                                    {{ t('view_my_orders') }}
                                </a-button>
                            </a-space>
                        </a-empty>
                    </div>

                    <!-- ══ MAIN CART CONTENT ══ -->
                    <div v-else class="pb-24">
                        <a-row :gutter="[24, 24]">

                            <!-- ──────────────────────────────────────
                                 LEFT COLUMN: Cart items
                            ────────────────────────────────────── -->
                            <a-col :xs="24" :lg="16">

                                <!-- Select-all bar -->
                                <div class="select-bar mb-3 px-3 py-2 rounded-3 d-flex justify-content-between align-items-center"
                                    :style="{ background: isDarkMode ? 'rgba(30,41,59,0.4)' : 'rgba(0,0,0,0.03)', border: `1px solid ${token.colorBorderSecondary}` }">
                                    <a-checkbox
                                        :checked="items.length > 0 && selected.length === items.length"
                                        :indeterminate="selected.length > 0 && selected.length < items.length"
                                        @change="toggleGlobalSelect"
                                        :style="{ color: token.colorText }"
                                    >
                                        <span class="ms-1 fw-semibold">{{ t('select_all_with_count', { n: items.length }) }}</span>
                                    </a-checkbox>
                                    <a-button type="link" danger v-if="selected.length > 0" @click="removeSelected" size="small">
                                        <template #icon><DeleteOutlined /></template>
                                        {{ t('delete_selected') }}
                                    </a-button>
                                </div>

                                <!-- SHOP GROUPS -->
                                <div
                                    v-for="shop in grouped"
                                    :key="shop.shop_id"
                                    class="shop-group mb-4 rounded-4 border glass-card"
                                    :style="{ background: isDarkMode ? 'rgba(30,41,59,0.3)' : 'rgba(255,255,255,0.6)', borderColor: token.colorBorderSecondary }"
                                    data-aos="fade-up"
                                >
                                    <!-- Shop row -->
                                    <div class="shop-header px-4 py-3 d-flex align-items-center gap-3 border-bottom"
                                        :style="{ background: isDarkMode ? 'rgba(0,0,0,0.12)' : 'rgba(0,0,0,0.02)', borderBottomColor: token.colorBorderSecondary }">
                                        <a-checkbox
                                            :checked="isShopFullySelected(shop)"
                                            @click.stop="toggleShopSelect(shop)"
                                        />
                                        <div class="shop-info d-flex align-items-center gap-2 cursor-pointer" @click="visitShop(shop.shop_id)">
                                            <ShopOutlined :style="{ color: token.colorPrimary }" />
                                            <span class="fw-bold" :style="{ color: token.colorTextHeading }">{{ shop.shop_name }}</span>
                                            <RightOutlined style="font-size:10px" :style="{ color: token.colorTextDescription }" />
                                        </div>
                                    </div>

                                    <!-- Items inside shop group -->
                                    <div class="shop-items">
                                        <div
                                            v-for="item in shop.items"
                                            :key="item.variant_id"
                                            class="cart-item px-4 py-3 d-flex gap-3 border-bottom last-child-no-border"
                                            :style="{
                                                background: selected.includes(item.variant_id)
                                                    ? (isDarkMode ? 'rgba(22,119,255,0.08)' : 'rgba(22,119,255,0.04)')
                                                    : 'transparent',
                                                borderBottomColor: token.colorBorderSecondary
                                            }"
                                        >
                                            <!-- Checkbox -->
                                            <div class="d-flex align-items-center">
                                                <a-checkbox
                                                    :checked="selected.includes(item.variant_id)"
                                                    @change="toggleItem(item.variant_id)"
                                                />
                                            </div>

                                            <!-- Product Image -->
                                            <div class="item-img-box rounded-3 border flex-shrink-0"
                                                :style="{ width: '88px', height: '88px', overflow: 'hidden', borderColor: token.colorBorderSecondary }">
                                                <img :src="item.image" class="w-100 h-100 object-fit-cover" />
                                            </div>

                                            <!-- Details -->
                                            <div class="item-content flex-1 d-flex flex-column justify-content-between">
                                                <!-- Name + Delete -->
                                                <div class="d-flex justify-content-between align-items-start gap-2">
                                                    <div class="item-title fw-medium text-truncate-2" :style="{ fontSize: '14px', color: token.colorText }">
                                                        {{ item.name }}
                                                    </div>
                                                    <a-button type="text" size="small" @click="removeItem(item.variant_id)" class="flex-shrink-0">
                                                        <DeleteOutlined :style="{ color: token.colorTextDescription }" />
                                                    </a-button>
                                                </div>

                                                <!-- Variant tag -->
                                                <div v-if="item.variant" class="mt-1">
                                                    <span class="variant-chip" :style="{ background: token.colorFillSecondary, color: token.colorTextSecondary }">
                                                        {{ item.variant }}
                                                    </span>
                                                </div>

                                                <!-- Price + Like | Qty stepper -->
                                                <div class="d-flex justify-content-between align-items-end mt-2">

                                                    <!-- Price + ❤️ Like -->
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="fw-bold" :style="{ fontSize: '18px', color: '#ff4d4f' }">
                                                            ${{ item.price.toFixed(2) }}
                                                        </span>
                                                        <a-tooltip :title="likedItems.has(item.variant_id) ? t('msg_removed_from_wishlist') : t('save_to_wishlist')" placement="top">
                                                            <button
                                                                class="like-btn"
                                                                :class="{ liked: likedItems.has(item.variant_id) }"
                                                                @click.stop="toggleLike(item)"
                                                            >
                                                                <HeartFilled v-if="likedItems.has(item.variant_id)" style="color:#ff4d4f;font-size:15px" />
                                                                <HeartOutlined v-else style="font-size:15px" />
                                                            </button>
                                                        </a-tooltip>
                                                    </div>

                                                    <!-- Qty stepper -->
                                                    <a-button-group size="middle" class="qty-stepper">
                                                        <a-button :disabled="item.qty <= 1" @click="updateQty(item, -1)"
                                                            :style="{ background: token.colorFillSecondary, border: 'none' }">
                                                            <MinusOutlined />
                                                        </a-button>
                                                        <div class="qty-display" :style="{ background: token.colorBgContainer, color: token.colorText }">
                                                            {{ item.qty }}
                                                        </div>
                                                        <a-button @click="updateQty(item, 1)"
                                                            :style="{ background: token.colorFillSecondary, border: 'none' }">
                                                            <PlusOutlined />
                                                        </a-button>
                                                    </a-button-group>
                                                </div>
                                            </div>
                                        </div><!-- end item -->
                                    </div>
                                </div><!-- end shop group -->
                            </a-col>

                            <!-- ──────────────────────────────────────
                                 RIGHT COLUMN: Order Summary (desktop)
                            ────────────────────────────────────── -->
                            <a-col :xs="24" :lg="8" class="d-none d-lg-block">
                                <div class="order-summary-card glass-card rounded-4 border p-4"
                                    :style="{ background: isDarkMode ? 'rgba(30,41,59,0.35)' : 'rgba(255,255,255,0.7)', borderColor: token.colorBorderSecondary, position: 'sticky', top: '80px' }">

                                    <h5 class="fw-bold mb-4" :style="{ color: token.colorTextHeading }">{{ t('order_summary') }}</h5>

                                    <!-- Item count -->
                                    <div class="d-flex justify-content-between mb-2">
                                        <span :style="{ color: token.colorTextSecondary }">{{ t('items_selected') }}</span>
                                        <span class="fw-semibold" :style="{ color: token.colorText }">{{ selected.length }}</span>
                                    </div>
                                    <!-- Subtotal -->
                                    <div class="d-flex justify-content-between mb-2">
                                        <span :style="{ color: token.colorTextSecondary }">{{ t('subtotal_label') }}</span>
                                        <span class="fw-semibold" :style="{ color: token.colorText }">${{ grandTotal.toFixed(2) }}</span>
                                    </div>
                                    <!-- Shipping -->
                                    <div class="d-flex justify-content-between mb-3">
                                        <span :style="{ color: token.colorTextSecondary }">{{ t('shipping') }}</span>
                                        <span class="fw-semibold" :style="{ color: token.colorTextSecondary, fontSize: '12px' }">{{ t('calculated_at_checkout') }}</span>
                                    </div>

                                    <a-divider :style="{ borderColor: token.colorBorderSecondary, margin: '12px 0' }" />

                                    <!-- Total -->
                                    <div class="d-flex justify-content-between align-items-baseline mb-4">
                                        <span class="fw-bold" style="font-size:16px" :style="{ color: token.colorTextHeading }">{{ t('total') }}</span>
                                        <span class="fw-bold" style="font-size:26px" :style="{ color: '#ff4d4f' }">${{ grandTotal.toFixed(2) }}</span>
                                    </div>

                                    <!-- Checkout Button -->
                                    <a-button
                                        type="primary" danger shape="round" size="large" block
                                        style="height:50px; font-weight:700; font-size:15px;"
                                        class="premium-checkout-btn"
                                        :disabled="selected.length === 0"
                                        @click="checkout"
                                    >
                                        <template #icon><ShoppingCartOutlined /></template>
                                        {{ t('checkout_now_with_count', { n: selected.length }) }}
                                    </a-button>

                                    <!-- My Orders link (prominent, desktop) -->
                                    <a-button
                                        block shape="round" size="large" class="mt-3"
                                        :style="{ borderColor: token.colorPrimary, color: token.colorPrimary, background: 'transparent' }"
                                        @click="router.visit('/user/orders')"
                                    >
                                        <template #icon><OrderedListOutlined /></template>
                                        {{ t('view_my_orders') }}
                                    </a-button>

                                    <!-- Secure notice -->
                                    <div class="mt-3 text-center">
                                        <span style="font-size:12px" :style="{ color: token.colorTextDescription }">
                                            <SafetyCertificateOutlined class="me-1" />
                                            {{ t('secure_checkout') }} · {{ t('ssl_encrypted') }}
                                        </span>
                                    </div>
                                </div>
                            </a-col>
                        </a-row>
                    </div>
                </div>
            </div>

            <!-- ══ MOBILE BOTTOM CHECKOUT BAR ══ -->
            <div
                v-if="items.length > 0"
                class="fixed-bottom-checkout d-lg-none border-top"
                :style="{ background: isDarkMode ? 'rgba(15,23,42,0.88)' : 'rgba(255,255,255,0.9)', backdropFilter: 'blur(20px)', borderTopColor: token.colorBorderSecondary }"
            >
                <a-flex align="center" justify="space-between" class="h-100 px-4">
                    <a-checkbox
                        :checked="items.length > 0 && selected.length === items.length"
                        :indeterminate="selected.length > 0 && selected.length < items.length"
                        @change="toggleGlobalSelect"
                        :style="{ color: token.colorText }"
                    >
                        <span class="ms-1" style="font-size:13px">{{ t('all') }}</span>
                    </a-checkbox>

                    <div class="d-flex align-items-center gap-3">
                        <div class="text-end">
                            <div style="font-size:10px" :style="{ color: token.colorTextDescription }">{{ t('total') }}</div>
                            <div class="fw-bold" style="font-size:16px" :style="{ color: '#ff4d4f' }">${{ grandTotal.toFixed(2) }}</div>
                        </div>
                        <a-button
                            type="primary" danger shape="round" size="large"
                            :disabled="selected.length === 0"
                            @click="checkout"
                            class="premium-checkout-btn"
                        >
                            {{ t('checkout_label') }} ({{ selected.length }})
                        </a-button>
                    </div>
                </a-flex>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import ShopHeader from '@/Pages/Ecommerce/layout/ShopHeader.vue'
import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import axios from 'axios'
import { theme, Modal, message } from 'ant-design-vue'
import { router } from '@inertiajs/vue3'
import {
    DeleteOutlined, RightOutlined, MinusOutlined, PlusOutlined,
    ShopOutlined, LeftOutlined, ShoppingCartOutlined, AppstoreOutlined,
    SafetyCertificateOutlined, OrderedListOutlined,
    HeartOutlined, HeartFilled
} from '@ant-design/icons-vue'
import { isDarkMode } from '@/theme/store/theme'
import AOS from 'aos'
import 'aos/dist/aos.css'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

// ── State ─────────────────────────────────────────────────────────
const items     = ref([])
const loading   = ref(true)
const selected  = ref([])
const likedItems = ref(new Set())   // tracks wishlisted variant IDs

// ── Load cart ─────────────────────────────────────────────────────
const loadCart = async () => {
    loading.value = true
    try {
        const res = await axios.get('/cart/list')
        items.value = (res.data.items || []).map(i => ({
            ...i,
            image:     i.image ? (i.image.startsWith('http') ? i.image : `/storage/${i.image}`) : '/images/placeholder.png',
            price:     Number(i.price || 0),
            qty:       Number(i.qty || 1),
            shop_id:   i.shop_id   || 0,
            shop_name: i.shop_name || 'Official Store',
        }))
    } catch (e) {
        console.error('Cart Error', e)
    } finally {
        loading.value = false
        selected.value = selected.value.filter(id => items.value.find(i => i.variant_id === id))
    }
}

onMounted(() => {
    loadCart()
    AOS.init({ duration: 700, once: true })
})

// ── Computed ──────────────────────────────────────────────────────
const grouped = computed(() => {
    const map = {}
    for (const it of items.value) {
        const sid = it.shop_id
        if (!map[sid]) map[sid] = { shop_id: it.shop_id, shop_name: it.shop_name, items: [] }
        map[sid].items.push(it)
    }
    return Object.values(map)
})

const grandTotal = computed(() =>
    items.value.reduce((sum, item) =>
        selected.value.includes(item.variant_id) ? sum + item.price * item.qty : sum, 0)
)

// ── Selection ─────────────────────────────────────────────────────
const toggleItem = (id) => {
    if (selected.value.includes(id)) selected.value = selected.value.filter(i => i !== id)
    else selected.value = [...selected.value, id]
}
const toggleGlobalSelect = () => {
    selected.value = selected.value.length === items.value.length ? [] : items.value.map(i => i.variant_id)
}
const isShopFullySelected = (shop) => shop.items.every(i => selected.value.includes(i.variant_id))
const toggleShopSelect = (shop) => {
    const ids = shop.items.map(i => i.variant_id)
    if (isShopFullySelected(shop)) selected.value = selected.value.filter(id => !ids.includes(id))
    else selected.value = [...new Set([...selected.value, ...ids])]
}

// ── Qty / Remove ──────────────────────────────────────────────────
const updateQty = async (item, change) => {
    const newQty = item.qty + change
    if (newQty < 1) return
    item.qty = newQty
    try { await axios.post(`/cart/update/${item.variant_id}`, { qty: newQty }) } catch {}
}

const removeItem = (id) => {
    Modal.confirm({
        title: t('remove_item_title'),
        content: t('remove_item_content'),
        okText: t('remove'),
        okType: 'danger',
        onOk: async () => {
            try {
                await axios.delete(`/cart/remove/${id}`)
                items.value = items.value.filter(i => i.variant_id !== id)
                selected.value = selected.value.filter(s => s !== id)
                const newSet = new Set(likedItems.value)
                newSet.delete(id)
                likedItems.value = newSet
            } catch {}
        }
    })
}

const removeSelected = () => {
    Modal.confirm({
        title: t('remove_selected_title', { n: selected.value.length }),
        okText: t('remove_all_btn'),
        okType: 'danger',
        onOk: async () => {
            try {
                await Promise.all(selected.value.map(id => axios.delete(`/cart/remove/${id}`)))
                items.value = items.value.filter(i => !selected.value.includes(i.variant_id))
                selected.value = []
            } catch {}
        }
    })
}

// ── Checkout ──────────────────────────────────────────────────────
const checkout = () => {
    if (!selected.value.length) return
    router.post('/checkout', { items: items.value.filter(i => selected.value.includes(i.variant_id)) })
}

// ── Shop visit ────────────────────────────────────────────────────
const visitShop = (id) => window.location.href = `/shops/${id}`

// ── Like / Wishlist ───────────────────────────────────────────────
const toggleLike = async (item) => {
    const id = item.variant_id
    const newSet = new Set(likedItems.value)
    const wasLiked = newSet.has(id)
    wasLiked ? newSet.delete(id) : newSet.add(id)
    likedItems.value = newSet
    message.success(wasLiked ? t('msg_removed_from_wishlist') : t('msg_saved_to_wishlist'))
    try {
        await axios.post('/wishlist/toggle', { product_id: item.product_id ?? id })
    } catch {
        // rollback
        const rb = new Set(likedItems.value)
        wasLiked ? rb.add(id) : rb.delete(id)
        likedItems.value = rb
    }
}
</script>

<style scoped>
/* ══ Wrapper ══════════════════════════════════════════ */
.cart-page-wrapper {
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}
.glow-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(120px);
    z-index: 0;
    opacity: 0.12;
    pointer-events: none;
}
.orb-1 { width: 600px; height: 600px; background: v-bind('token.colorPrimary'); top: -120px; right: -120px; }
.orb-2 { width: 700px; height: 700px; background: #ff4d4f; bottom: -180px; left: -180px; }

/* ══ Breadcrumb (desktop) ═════════════════════════════ */
.cart-breadcrumb-bar {
    padding: 10px 0;
    position: sticky;
    top: 0;
    z-index: 1002;
}
.cart-breadcrumb-inner {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 32px;
}
.cart-back-btn  { font-weight: 600; }
.my-orders-btn  { font-weight: 600; }

/* ══ Wide container for desktop two-column layout ═════ */
.page-wide-container {
    max-width: 1200px;
    margin: 0 auto;
    position: relative;
    z-index: 1;
}

/* ══ Mobile header ════════════════════════════════════ */
.sticky-top {
    position: sticky;
    top: 0;
    z-index: 1001;
}

/* ══ Select bar ═══════════════════════════════════════ */

/* ══ Shop group ═══════════════════════════════════════ */
.shop-info { cursor: pointer; }
.glass-card {
    backdrop-filter: blur(20px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.05);
}

/* ══ Cart item ════════════════════════════════════════ */
.cart-item { transition: background 0.15s; }
.last-child-no-border:last-child { border-bottom: none !important; }


.variant-chip {
    display: inline-block;
    font-size: 11px;
    padding: 2px 9px;
    border-radius: 100px;
}

/* ══ Qty stepper ══════════════════════════════════════ */
.qty-stepper { display: flex; }
.qty-display {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 14px;
    min-width: 40px;
    font-weight: 600;
    font-size: 14px;
}

/* ══ Like / Heart button ══════════════════════════════ */
.like-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 1px solid v-bind('token.colorBorderSecondary');
    background: transparent;
    cursor: pointer;
    transition: transform 0.2s, border-color 0.2s, background 0.2s;
    color: v-bind('token.colorTextSecondary');
    flex-shrink: 0;
}
.like-btn:hover {
    border-color: #ff4d4f;
    background: #fff1f0;
    transform: scale(1.15);
}
.like-btn.liked {
    border-color: #ff4d4f;
    background: #fff1f0;
    animation: heart-pop 0.35s ease;
}
@keyframes heart-pop {
    0%   { transform: scale(1);    }
    40%  { transform: scale(1.45); }
    70%  { transform: scale(0.9);  }
    100% { transform: scale(1);    }
}

/* ══ Order summary card ═══════════════════════════════ */
.premium-checkout-btn {
    box-shadow: 0 8px 20px rgba(255,77,79,0.25);
    font-weight: 700;
}

/* ══ Text helpers ═════════════════════════════════════ */
.text-truncate-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* ══ Mobile bottom bar ════════════════════════════════ */
.fixed-bottom-checkout {
    position: fixed;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 100%;
    max-width: 100%;
    height: 80px;
    z-index: 1000;
    box-shadow: 0 -4px 20px rgba(0,0,0,0.1);
}

/* ══ RESPONSIVE ══════════════════════════════════════ */
@media (max-width: 991px) {
    .page-wide-container {
        max-width: 100%;
    }
    .cart-body {
        padding-bottom: 100px; /* space for bottom bar */
    }
}
</style>

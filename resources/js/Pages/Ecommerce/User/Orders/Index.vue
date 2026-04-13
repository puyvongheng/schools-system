<template>
    <AuthenticatedLayout :showBottomNav="true">

        <!-- ── Shop Header ── -->
        <ShopHeader />

        <div class="orders-page-wrapper" >
            <!-- Background Orbs -->
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- ══ BREADCRUMB (desktop) ══ -->
            <div class="ord-breadcrumb" :style="{ background: isDarkMode ? 'rgba(15,23,42,0.85)' : '#fff', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                <div class="ord-breadcrumb-inner">
                    <a-space size="12" align="center">
                        <a-button size="small" @click="router.visit('/product')" class="ord-back-btn">
                            <template #icon><LeftOutlined /></template>
                            {{ t('back') }}
                        </a-button>
                        <a-breadcrumb separator=">">
                            <a-breadcrumb-item><a href="/shop"><ShopOutlined style="margin-right:4px" />{{ t('shop') }}</a></a-breadcrumb-item>
                            <a-breadcrumb-item><a href="/profile"><UserOutlined style="margin-right:4px" />{{ t('profile_label') }}</a></a-breadcrumb-item>
                            <a-breadcrumb-item>
                                <ShoppingOutlined style="margin-right:4px" />{{ t('my_orders') }}
                                <a-badge v-if="orders.length > 0" :count="orders.length" color="#ff4d4f" style="margin-left:6px" />
                            </a-breadcrumb-item>
                        </a-breadcrumb>
                    </a-space>
                </div>
            </div>

            <div class="ord-container">

                <!-- ══ MOBILE HEADER ══ -->
                <div class="mobile-header sticky-top"
                    :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.8)' : 'rgba(255,255,255,0.9)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                    <a-flex align="center" gap="small" class="px-3 py-2">
                        <a-button type="text" shape="circle" @click="router.visit('/product')">
                            <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                        <div class="flex-1 text-center fw-bold" :style="{ fontSize: '18px', color: token.colorTextHeading }">
                            {{ t('my_orders') }}
                        </div>
                        <a-button type="text" shape="circle" @click="searchVisible = !searchVisible">
                            <template #icon><SearchOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                    </a-flex>

                    <!-- Search bar (mobile toggle) -->
                    <transition name="slide-down">
                        <div v-if="searchVisible" class="px-3 pb-2">
                            <a-input
                                v-model:value="searchQuery"
                                :placeholder="t('search_orders')"
                                allow-clear
                                :style="{ borderRadius: '20px' }"
                                @input="filterOrders"
                            >
                                <template #prefix><SearchOutlined :style="{ color: token.colorTextSecondary }" /></template>
                            </a-input>
                        </div>
                    </transition>

                    <!-- Status Tabs -->
                    <div class="tabs-wrapper border-top" :style="{ borderTopColor: token.colorBorderSecondary }">
                        <a-tabs v-model:activeKey="activeTab" class="premium-order-tabs" @change="filterOrders" :tabBarStyle="{ marginBottom: 0, padding: '0 12px' }">
                            <a-tab-pane key="ALL">
                                <template #tab>{{ t('all') }} <a-badge v-if="tabCounts.ALL" :count="tabCounts.ALL" color="#999" style="margin-left:4px" /></template>
                            </a-tab-pane>
                            <a-tab-pane key="PENDING">
                                <template #tab>{{ t('to_pay') }} <a-badge v-if="tabCounts.PENDING" :count="tabCounts.PENDING" color="#ff4d4f" style="margin-left:4px" /></template>
                            </a-tab-pane>
                            <a-tab-pane key="PROCESSING">
                                <template #tab>{{ t('to_ship') }} <a-badge v-if="tabCounts.PROCESSING" :count="tabCounts.PROCESSING" color="#1890ff" style="margin-left:4px" /></template>
                            </a-tab-pane>
                            <a-tab-pane key="SHIPPED">
                                <template #tab>{{ t('to_receive') }} <a-badge v-if="tabCounts.SHIPPED" :count="tabCounts.SHIPPED" color="#faad14" style="margin-left:4px" /></template>
                            </a-tab-pane>
                            <a-tab-pane key="COMPLETED">
                                <template #tab>{{ t('completed_status') }} <a-badge v-if="tabCounts.COMPLETED" :count="tabCounts.COMPLETED" color="#52c41a" style="margin-left:4px" /></template>
                            </a-tab-pane>
                        </a-tabs>
                    </div>
                </div>

                <!-- ══ DESKTOP SEARCH ══ -->
                <div class="ord-search-bar">
                    <a-input
                        v-model:value="searchQuery"
                        :placeholder="t('search_orders_hint')"
                        allow-clear
                        size="large"
                        class="ord-search-input"
                        @input="filterOrders"
                    >
                        <template #prefix><SearchOutlined :style="{ color: token.colorTextSecondary }" /></template>
                    </a-input>
                </div>

                <!-- ══ BODY ══ -->
                <div class="orders-body">

                    <!-- LOADING SKELETON -->
                    <div v-if="loading">
                        <div v-for="n in 4" :key="n" class="order-card mb-4 glass-card rounded-4"
                            :style="{ background: isDarkMode ? 'rgba(30,41,59,0.5)' : 'rgba(255,255,255,0.6)', border: `1px solid ${token.colorBorderSecondary}` }">
                            <a-skeleton active avatar :paragraph="{ rows: 3 }" class="p-4" />
                        </div>
                    </div>

                    <!-- EMPTY STATE -->
                    <div v-else-if="displayedOrders.length === 0" class="empty-state py-16 text-center glass-card rounded-4"
                        :style="{ background: isDarkMode ? 'rgba(30,41,59,0.5)' : 'rgba(255,255,255,0.6)', border: `1px solid ${token.colorBorderSecondary}` }">
                        <a-empty :description="searchQuery ? t('no_orders_match', { query: searchQuery }) : t('no_orders_yet')" :image-style="{ height: '80px' }">
                            <a href="/product">
                                <a-button type="primary" danger shape="round" size="large">
                                    <template #icon><ShoppingOutlined /></template>
                                    {{ t('shop_now') }}
                                </a-button>
                            </a>
                        </a-empty>
                    </div>

                    <!-- ORDER LIST -->
                    <div v-else class="order-list">
                        <div
                            v-for="order in displayedOrders"
                            :key="order.id"
                            class="order-card mb-4 glass-card rounded-4"
                            :style="{ background: isDarkMode ? 'rgba(30,41,59,0.45)' : 'rgba(255,255,255,0.7)', border: `1px solid ${token.colorBorderSecondary}` }"
                            data-aos="fade-up"
                        >
                            <!-- ──────── CARD HEADER ──────── -->
                            <div class="p-3 d-flex justify-content-between align-items-center border-bottom"
                                :style="{ borderBottomColor: token.colorBorderSecondary, background: isDarkMode ? 'rgba(0,0,0,0.1)' : 'rgba(0,0,0,0.02)' }">
                                <div class="d-flex align-items-center gap-2">
                                    <ShopOutlined :style="{ color: token.colorPrimary }" />
                                    <span class="fw-bold" :style="{ color: token.colorTextHeading }">
                                        {{ order.shop_name || t('official_store') }}
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <!-- Order ID -->
                                    <span class="ord-id" :style="{ color: token.colorTextSecondary }">#{{ order.id }}</span>
                                    <!-- Status Badge -->
                                    <span class="status-pill" :style="{ background: statusBg(order.status), color: statusColor(order.status) }">
                                        {{ order.status }}
                                    </span>
                                </div>
                            </div>

                            <!-- ──────── ITEMS ──────── -->
                            <div class="p-3 pb-0">
                                <div v-for="(item, idx) in order.items.slice(0, 3)" :key="idx" class="item-row d-flex gap-3 mb-3">
                                    <div class="img-box rounded-3 border flex-shrink-0"
                                        :style="{ width: '72px', height: '72px', overflow: 'hidden', borderColor: token.colorBorderSecondary }">
                                        <img :src="item.image" class="w-100 h-100 object-fit-cover" />
                                    </div>
                                    <div class="item-details flex-1 d-flex flex-column justify-content-between">
                                        <div class="product-name fw-medium text-truncate-2" :style="{ fontSize: '14px', color: token.colorText }">
                                            {{ item.product }}
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-1">
                                            <div>
                                                <span v-if="item.variant" class="variant-chip" :style="{ background: token.colorFillSecondary, color: token.colorTextSecondary }">
                                                    {{ item.variant }}
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="fw-bold" :style="{ color: token.colorText }">${{ item.price?.toFixed(2) }}</span>
                                                <span :style="{ color: token.colorTextSecondary, fontSize:'12px' }">×{{ item.qty }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- +N more items indicator -->
                                <div v-if="order.items.length > 3" class="more-items" :style="{ color: token.colorTextSecondary }">
                                    <PlusCircleOutlined style="margin-right:4px" />
                                    {{ t('more_items_count', { n: order.items.length - 3 }) }}
                                </div>
                            </div>

                            <!-- ──────── DELIVERY PROGRESS (for active orders) ──────── -->
                            <div v-if="['PROCESSING','SHIPPED'].includes(order.status?.toUpperCase())" class="px-3 pt-2 pb-1">
                                <a-steps
                                    :current="order.status?.toUpperCase() === 'SHIPPED' ? 2 : 1"
                                    size="small"
                                    :style="{ fontSize: '11px' }"
                                >
                                    <a-step :title="t('ordered_step')" />
                                    <a-step :title="t('packed_step')" />
                                    <a-step :title="t('shipped_step')" />
                                    <a-step :title="t('delivered_step')" />
                                </a-steps>
                            </div>

                            <!-- ──────── CARD FOOTER ──────── -->
                            <div class="p-3 border-top d-flex justify-content-between align-items-center"
                                :style="{ borderTopColor: token.colorBorderSecondary }">

                                <!-- Left: total + date -->
                                <div>
                                    <div :style="{ fontSize: '11px', color: token.colorTextSecondary }">
                                        <CalendarOutlined style="margin-right:3px" />{{ order.created_at }}
                                    </div>
                                    <div class="d-flex align-items-baseline gap-1 mt-1">
                                        <span :style="{ fontSize:'12px', color: token.colorTextSecondary }">{{ t('total') }}:</span>
                                        <span class="fw-bold" :style="{ fontSize: '18px', color: '#ff4d4f' }">${{ order.grand_total?.toFixed(2) }}</span>
                                    </div>
                                </div>

                                <!-- Right: action buttons -->
                                <div class="d-flex gap-2 align-items-center">

                                    <!-- ❤️ Like button -->
                                    <a-tooltip :title="likedOrders.has(order.id) ? t('msg_removed_from_favourites') : t('msg_added_to_favourites')">
                                        <button class="like-btn" :class="{ liked: likedOrders.has(order.id) }" @click.stop="toggleLike(order.id)">
                                            <HeartFilled v-if="likedOrders.has(order.id)" style="color:#ff4d4f" />
                                            <HeartOutlined v-else />
                                        </button>
                                    </a-tooltip>

                                    <!-- ⭐ Rate button (completed only) -->
                                    <a-tooltip v-if="order.status?.toUpperCase() === 'COMPLETED'" :title="t('rate_label')">
                                        <a-button size="small" shape="round" @click.stop="openRateModal(order)" :style="{ borderColor: '#faad14', color: '#faad14' }">
                                            <template #icon><StarOutlined /></template>
                                            {{ t('rate_label') }}
                                        </a-button>
                                    </a-tooltip>

                                    <!-- Pay Now -->
                                    <a-button v-if="order.status?.toUpperCase() === 'PENDING'" type="primary" danger size="middle" shape="round" @click.stop="router.visit(`/orders/${order.id}`)">
                                        <template #icon><CreditCardOutlined /></template>
                                        {{ t('pay_now') }}
                                    </a-button>

                                    <!-- View Details -->
                                    <a-button size="middle" shape="round" @click.stop="router.visit(`/orders/${order.id}`)" :style="{ borderColor: token.colorBorder }">
                                        <template #icon><EyeOutlined /></template>
                                        {{ t('details_label') }}
                                    </a-button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ RATE MODAL ══ -->
        <a-modal
            v-model:open="rateModalOpen"
            :title="t('rate_order_title')"
            :footer="null"
            centered
            width="420px"
        >
            <div v-if="ratingOrder" class="rate-modal-body">
                <div class="text-center mb-4">
                    <div :style="{ color: token.colorTextSecondary, fontSize:'13px' }">Order #{{ ratingOrder.id }}</div>
                    <div class="fw-bold mt-1" :style="{ color: token.colorTextHeading }">{{ t('how_was_experience') }}</div>
                </div>

                <!-- Product items -->
                <div v-for="(item, i) in ratingOrder.items.slice(0, 3)" :key="i" class="rate-item mb-3">
                    <div class="d-flex gap-3 align-items-center">
                        <img :src="item.image" class="rate-item-img rounded-3" />
                        <div class="flex-1">
                            <div class="fw-medium text-truncate-2" :style="{ fontSize:'13px', color: token.colorText }">{{ item.product }}</div>
                            <a-rate v-model:value="ratings[i]" allow-half style="font-size:20px;margin-top:4px" />
                        </div>
                    </div>
                </div>

                <!-- Comment -->
                <a-textarea
                    v-model:value="ratingComment"
                    :placeholder="t('share_thoughts_placeholder')"
                    :rows="3"
                    class="mt-3"
                    :style="{ borderRadius: '8px' }"
                />

                <a-button type="primary" danger block size="large" shape="round" class="mt-4" @click="submitRating">
                    <template #icon><StarFilled /></template>
                    {{ t('submit_review') }}
                </a-button>
            </div>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
import ShopHeader from '@/Pages/Ecommerce/layout/ShopHeader.vue'
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import axios from 'axios'
import { theme, message } from 'ant-design-vue'
import { router } from '@inertiajs/vue3'
import {
    LeftOutlined, ShopOutlined, UserOutlined, ShoppingOutlined,
    SearchOutlined, HeartOutlined, HeartFilled,
    StarOutlined, StarFilled, EyeOutlined,
    CreditCardOutlined, CalendarOutlined, PlusCircleOutlined
} from '@ant-design/icons-vue'
import { isDarkMode } from '@/theme/store/theme'
import AOS from 'aos'
import 'aos/dist/aos.css'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

// ── State ────────────────────────────────────────────────────────
const orders      = ref([])
const loading     = ref(true)
const activeTab   = ref('ALL')
const searchQuery = ref('')
const searchVisible = ref(false)
const likedOrders = ref(new Set())

// Rate Modal
const rateModalOpen = ref(false)
const ratingOrder   = ref(null)
const ratings       = ref([5, 5, 5])
const ratingComment = ref('')

// ── Load ─────────────────────────────────────────────────────────
onMounted(async () => {
    AOS.init({ duration: 700, once: true })
    try {
        const res = await axios.get('/api/user/orders')
        if (res.data.success) {
            orders.value = res.data.data.map(order => ({
                ...order,
                items: order.items.map(i => ({
                    ...i,
                    image: i.image?.startsWith('http') ? i.image : `/storage/${i.image}`,
                    price: Number(i.price ?? (i.total / i.qty))
                }))
            }))
        }
    } catch (e) {
        console.error('Failed to load orders', e)
        message.error(t('msg_failed_load_orders'))
    } finally {
        loading.value = false
    }
})

// ── Tab counts ───────────────────────────────────────────────────
const tabCounts = computed(() => {
    const result = { ALL: 0, PENDING: 0, PROCESSING: 0, SHIPPED: 0, COMPLETED: 0 }
    orders.value.forEach(o => {
        result.ALL++
        const k = o.status?.toUpperCase()
        if (result[k] !== undefined) result[k]++
    })
    return result
})

// ── Filtered orders ──────────────────────────────────────────────
const displayedOrders = computed(() => {
    let list = orders.value
    if (activeTab.value !== 'ALL') {
        list = list.filter(o => o.status?.toUpperCase() === activeTab.value)
    }
    if (searchQuery.value.trim()) {
        const q = searchQuery.value.toLowerCase()
        list = list.filter(o =>
            String(o.id).includes(q) ||
            o.items.some(i => i.product?.toLowerCase().includes(q))
        )
    }
    return list
})

const filterOrders = () => { /* reactivity handles it */ }

// ── Status styling ───────────────────────────────────────────────
const STATUS_COLORS = {
    PENDING:    { bg: '#fff1f0', text: '#ff4d4f' },
    PROCESSING: { bg: '#e6f4ff', text: '#1677ff' },
    SHIPPED:    { bg: '#fffbe6', text: '#d48806' },
    COMPLETED:  { bg: '#f6ffed', text: '#52c41a' },
    CANCELLED:  { bg: '#f5f5f5', text: '#999' },
}
const statusBg    = (s) => STATUS_COLORS[s?.toUpperCase()]?.bg    ?? '#f5f5f5'
const statusColor = (s) => STATUS_COLORS[s?.toUpperCase()]?.text  ?? '#999'

// ── Like ─────────────────────────────────────────────────────────
const toggleLike = (orderId) => {
    const newSet = new Set(likedOrders.value)
    if (newSet.has(orderId)) {
        newSet.delete(orderId)
        message.success(t('msg_removed_from_favourites'))
    } else {
        newSet.add(orderId)
        message.success(t('msg_added_to_favourites'))
    }
    likedOrders.value = newSet
}

// ── Rate Modal ───────────────────────────────────────────────────
const openRateModal = (order) => {
    ratingOrder.value  = order
    ratingComment.value = ''
    ratings.value      = Array(order.items.length).fill(5)
    rateModalOpen.value = true
}

const submitRating = async () => {
    try {
        await axios.post('/reviews', {
            order_id: ratingOrder.value.id,
            comment:  ratingComment.value,
            ratings:  ratings.value,
        })
        message.success(t('msg_thanks_review'))
        rateModalOpen.value = false
    } catch {
        message.error(t('msg_failed_submit_review'))
    }
}
</script>

<style scoped>
/* ══ Wrapper ══════════════════════════════════════════ */
.orders-page-wrapper {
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
.orb-1 { width: 500px; height: 500px; background: v-bind('token.colorPrimary'); top: -100px; right: -100px; }
.orb-2 { width: 600px; height: 600px; background: #ff4d4f; bottom: -150px; left: -150px; }

/* ══ Breadcrumb (desktop) ═════════════════════════════ */
.ord-breadcrumb {
    padding: 10px 0;
}
.ord-breadcrumb-inner {
    max-width: 900px;
    margin: 0 auto;
    padding: 0 24px;
    display: flex;
    align-items: center;
}
.ord-back-btn { font-weight: 600; }

/* ══ Container ════════════════════════════════════════ */
.ord-container {
    max-width: 900px;
    margin: 0 auto;
    min-height: 100vh;
    position: relative;
    z-index: 1;
}

/* ══ Mobile Header ════════════════════════════════════ */
.mobile-header {
    display: none;
}
.sticky-top {
    position: sticky;
    top: 0;
    z-index: 1001;
}

/* ══ Desktop Search ═══════════════════════════════════ */
.ord-search-bar {
    padding: 16px 16px 0;
}
.ord-search-input {
    border-radius: 24px !important;
}
:deep(.ord-search-input .ant-input) {
    border-radius: 24px !important;
}

/* ══ Body ═════════════════════════════════════════════ */
.orders-body {
    padding: 16px;
}

/* ══ Order Card ═══════════════════════════════════════ */
.glass-card {
    backdrop-filter: blur(20px);
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    transition: box-shadow 0.2s, transform 0.2s;
}
.order-card {
    overflow: hidden;
}
.order-card:hover {
    box-shadow: 0 8px 32px rgba(0,0,0,0.1);
}

/* Status Pill */
.status-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 10px;
    border-radius: 100px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Order ID */
.ord-id {
    font-size: 12px;
    font-family: monospace;
}

/* Variant chip */
.variant-chip {
    font-size: 11px;
    padding: 2px 8px;
    border-radius: 100px;
}

/* + more items */
.more-items {
    font-size: 12px;
    padding: 4px 0 8px;
    display: flex;
    align-items: center;
}

/* Image */
.img-box img {
    transition: transform 0.3s;
}
.img-box:hover img {
    transform: scale(1.05);
}

/* ══ Like Button ══════════════════════════════════════ */
.like-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: 1px solid v-bind('token.colorBorderSecondary');
    background: transparent;
    cursor: pointer;
    transition: transform 0.2s, border-color 0.2s, background 0.2s;
    color: v-bind('token.colorTextSecondary');
    font-size: 15px;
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
    0%  { transform: scale(1); }
    40% { transform: scale(1.45); }
    70% { transform: scale(0.9); }
    100%{ transform: scale(1); }
}

/* ══ Rate Modal ═══════════════════════════════════════ */
.rate-item-img {
    width: 56px;
    height: 56px;
    object-fit: cover;
    flex-shrink: 0;
}

/* ══ Slide-down transition ════════════════════════════ */
.slide-down-enter-active, .slide-down-leave-active {
    transition: max-height 0.3s ease, opacity 0.3s ease;
    overflow: hidden;
}
.slide-down-enter-from, .slide-down-leave-to {
    max-height: 0;
    opacity: 0;
}
.slide-down-enter-to, .slide-down-leave-from {
    max-height: 80px;
    opacity: 1;
}

/* ══ Tabs ═════════════════════════════════════════════ */
.premium-order-tabs :deep(.ant-tabs-tab) {
    padding: 14px 0;
    font-weight: 600;
    font-size: 14px;
}

/* ══ Helpers ══════════════════════════════════════════ */
.text-truncate-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* ══ RESPONSIVE ══════════════════════════════════════ */
@media (max-width: 768px) {
    .ord-breadcrumb { display: none; }
    .ord-search-bar { display: none; }
    .mobile-header  { display: block !important; }
    .ord-container  { max-width: 100%; }
}
</style>

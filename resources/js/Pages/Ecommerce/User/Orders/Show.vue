<template>
    <AuthenticatedLayout :showBottomNav="true">

        <!-- ── Shop Header ── -->
        <ShopHeader />

        <div class="order-detail-wrapper" :style="{ background: token.colorBgLayout }">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- ══ BREADCRUMB (desktop) ══ -->
            <div class="od-breadcrumb" :style="{ background: isDarkMode ? 'rgba(15,23,42,0.85)' : '#fff', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                <div class="od-breadcrumb-inner">
                    <a-space size="12" align="center">
                        <a-button size="small" @click="router.visit('/user/orders')" class="od-back-btn">
                            <template #icon><LeftOutlined /></template>
                            {{ t('my_orders') }}
                        </a-button>
                        <a-breadcrumb separator=">">
                            <a-breadcrumb-item><a href="/shop"><ShopOutlined style="margin-right:4px" />{{ t('shop') }}</a></a-breadcrumb-item>
                            <a-breadcrumb-item><a href="/user/orders"><ShoppingOutlined style="margin-right:4px" />{{ t('my_orders') }}</a></a-breadcrumb-item>
                            <a-breadcrumb-item>Order #{{ order.id }}</a-breadcrumb-item>
                        </a-breadcrumb>
                    </a-space>
                </div>
            </div>

            <div class="page-container pb-32">

                <!-- ══ MOBILE HEADER ══ -->
                <div class="mobile-header sticky-top"
                    :style="{ background: isDarkMode ? 'rgba(30,41,59,0.8)' : 'rgba(255,255,255,0.9)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                    <a-flex align="center" gap="small" class="px-3 py-2">
                        <a-button type="text" shape="circle" @click="router.visit('/user/orders')">
                            <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                        <div class="flex-1 text-center fw-bold" :style="{ fontSize: '18px', color: token.colorTextHeading }">
                            {{ t('order_details') }}
                        </div>
                        <a-dropdown placement="bottomRight">
                            <a-button type="text" shape="circle">
                                <template #icon><EllipsisOutlined :style="{ fontSize: '22px', color: token.colorText }" /></template>
                            </a-button>
                            <template #overlay>
                                <a-menu>
                                    <a-menu-item key="invoice" @click="downloadInvoice">
                                        <FilePdfOutlined style="margin-right:8px" />{{ t('download_invoice') }}
                                    </a-menu-item>
                                    <a-menu-item key="contact" @click="router.visit('/contact')">
                                        <MessageOutlined style="margin-right:8px" />{{ t('contact_support') }}
                                    </a-menu-item>
                                </a-menu>
                            </template>
                        </a-dropdown>
                    </a-flex>
                </div>

                <!-- ══ STATUS BANNER ══ -->
                <div class="status-banner px-5 py-6 text-white"
                    :style="{ background: getStatusBackground(order.order_status?.key) }"
                    data-aos="fade-down">
                    <a-flex align="center" justify="space-between">
                        <div>
                            <div class="fw-bold" style="font-size:26px">{{ order.order_status?.label }}</div>
                            <div class="opacity-75 mt-1" style="font-size:13px">Order #{{ order.id }}</div>
                            <div class="opacity-75" style="font-size:13px">{{ formatDateFull(order.created_at) }}</div>
                        </div>
                        <div class="status-icon-wrap">
                            <component :is="getStatusIcon(order.order_status?.key)" style="font-size:52px;opacity:0.85" />
                        </div>
                    </a-flex>

                    <!-- Progress Steps inside banner -->
                    <a-steps
                        :current="statusStep"
                        size="small"
                        class="mt-4 banner-steps"
                        :style="{ '--ant-steps-finish-color': 'rgba(255,255,255,0.9)' }"
                    >
                        <a-step :title="t('ordered_step')" />
                        <a-step :title="t('processing')" />
                        <a-step :title="t('shipped_step')" />
                        <a-step :title="t('delivered_step')" />
                    </a-steps>
                </div>

                <div class="order-detail-body px-3 mt-n4">

                    <!-- ══ QUICK ACTIONS (top of body) ══ -->
                    <div class="section glass-card p-3 mb-4 rounded-4 border" data-aos="fade-up"
                        :style="{ background: isDarkMode ? 'rgba(30,41,59,0.5)' : '#fff', borderColor: token.colorBorderSecondary }">
                        <a-flex gap="8" wrap="wrap" justify="center">
                            <!-- ❤️ Like -->
                            <a-tooltip :title="liked ? t('msg_removed_from_favourites') : t('msg_added_to_favourites')">
                                <a-button shape="round" :type="liked ? 'primary' : 'default'" :danger="liked" @click="toggleLike" class="action-quick-btn">
                                    <template #icon><HeartFilled v-if="liked" /><HeartOutlined v-else /></template>
                                    {{ liked ? t('wishlisted_label') : t('wishlist_label') }}
                                </a-button>
                            </a-tooltip>
                            <!-- ⭐ Rate (completed) -->
                            <a-button
                                v-if="order.order_status?.key?.toUpperCase() === 'COMPLETED'"
                                shape="round"
                                :style="{ borderColor: '#faad14', color: '#d48806' }"
                                @click="rateModalOpen = true"
                                class="action-quick-btn"
                            >
                                <template #icon><StarOutlined /></template>
                                {{ t('rate_label') }}
                            </a-button>
                            <!-- 📄 Invoice -->
                            <a-button shape="round" @click="downloadInvoice" class="action-quick-btn">
                                <template #icon><FilePdfOutlined /></template>
                                {{ t('invoice_label') }}
                            </a-button>
                            <!-- 💬 Contact -->
                            <a-button shape="round" @click="router.visit('/contact')" class="action-quick-btn">
                                <template #icon><MessageOutlined /></template>
                                {{ t('support_label') }}
                            </a-button>
                        </a-flex>
                    </div>

                    <!-- ══ SHIPMENT TIMELINE ══ -->
                    <div v-if="order.shipments?.length"
                        class="section glass-card p-4 mb-4 rounded-4 border" data-aos="fade-up"
                        :style="{ background: isDarkMode ? 'rgba(30,41,59,0.5)' : '#fff', borderColor: token.colorBorderSecondary }">
                        <div class="section-title" :style="{ color: token.colorTextHeading }">
                            <CarOutlined :style="{ color: token.colorPrimary }" />
                            {{ t('shipping_updates') }}
                        </div>
                        <a-steps direction="vertical" size="small" :current="order.shipments[0].logs.length - 1">
                            <a-step
                                v-for="log in order.shipments[0].logs.slice().reverse()" :key="log.id"
                                :title="log.shipping_status?.label"
                                :description="formatDateFull(log.created_at)"
                            />
                        </a-steps>
                    </div>

                    <!-- ══ DELIVERY ADDRESS ══ -->
                    <div class="section glass-card p-4 mb-4 rounded-4 border" data-aos="fade-up"
                        :style="{ background: isDarkMode ? 'rgba(30,41,59,0.5)' : '#fff', borderColor: token.colorBorderSecondary }">
                        <div class="section-title" :style="{ color: token.colorTextHeading }">
                            <EnvironmentOutlined style="color:#ff4d4f" />
                            {{ t('delivery_address') }}
                        </div>
                        <div v-if="order.shipping_address" style="font-size:14px">
                            <div class="fw-bold" :style="{ color: token.colorText }">{{ order.shipping_address.name }}</div>
                            <div :style="{ color: token.colorTextSecondary }">{{ order.shipping_address.phone }}</div>
                            <div class="mt-1" :style="{ color: token.colorTextSecondary, lineHeight: '1.6' }">
                                {{ order.shipping_address.address_line1 }}<span v-if="order.shipping_address.address_line2">, {{ order.shipping_address.address_line2 }}</span>,
                                {{ order.shipping_address.city }}, {{ order.shipping_address.country }}
                            </div>
                        </div>
                        <a-empty v-else :description="t('no_address_label')" />
                    </div>

                    <!-- ══ ORDER ITEMS ══ -->
                    <div class="section glass-card p-4 mb-4 rounded-4 border" data-aos="fade-up"
                        :style="{ background: isDarkMode ? 'rgba(30,41,59,0.5)' : '#fff', borderColor: token.colorBorderSecondary }">
                        <div class="section-title" :style="{ color: token.colorTextHeading }">
                            <ShoppingOutlined :style="{ color: token.colorPrimary }" />
                            {{ t('ordered_items') }}
                            <a-badge :count="order.items?.length" color="#1677ff" style="margin-left:6px" />
                        </div>
                        <div class="item-list">
                            <div
                                v-for="item in order.items" :key="item.id"
                                class="item-row d-flex gap-3 mb-4 last-child-no-margin"
                                @click="goToProduct(item)"
                            >
                                <div class="item-img rounded-3 border flex-shrink-0"
                                    :style="{ width:'72px', height:'72px', overflow:'hidden', borderColor: token.colorBorderSecondary }">
                                    <img :src="getItemImage(item)" class="w-100 h-100 object-fit-cover" />
                                </div>
                                <div class="item-info flex-1">
                                    <div class="fw-medium text-truncate-2" :style="{ fontSize:'14px', color: token.colorText }">
                                        {{ item.product_variant?.product?.name }}
                                    </div>
                                    <div class="d-flex justify-content-between align-items-end mt-1">
                                        <span v-if="item.product_variant?.variant_name" class="variant-chip"
                                            :style="{ background: token.colorFillSecondary, color: token.colorTextSecondary }">
                                            {{ item.product_variant.variant_name }}
                                        </span>
                                        <div class="text-end">
                                            <div class="fw-bold" :style="{ color: '#ff4d4f' }">${{ formatPrice(item.price) }}</div>
                                            <div style="font-size:12px" :style="{ color: token.colorTextSecondary }">×{{ item.quantity }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ══ PAYMENT ══ -->
                    <div class="section glass-card p-4 mb-4 rounded-4 border" data-aos="fade-up"
                        :style="{ background: isDarkMode ? 'rgba(30,41,59,0.5)' : '#fff', borderColor: token.colorBorderSecondary }">
                        <div class="section-title" :style="{ color: token.colorTextHeading }">
                            <CreditCardOutlined :style="{ color: token.colorPrimary }" />
                            {{ t('payment_method') }}
                        </div>
                        <div class="d-flex align-items-center gap-3" style="font-size:14px">
                            <div class="payment-icon-box" :style="{ background: token.colorFillSecondary }">
                                <DollarOutlined style="font-size:20px;color:#52c41a" />
                            </div>
                            <span class="fw-medium" :style="{ color: token.colorText }">
                                {{ order.payment?.payment_method?.label || 'Cash on Delivery' }}
                            </span>
                            <a-tag v-if="order.payment?.paid_at" color="success" size="small">{{ t('paid_status') }}</a-tag>
                            <a-tag v-else color="warning" size="small">{{ t('pending_status') }}</a-tag>
                        </div>
                    </div>

                    <!-- ══ BILL SUMMARY ══ -->
                    <div class="section glass-card p-4 mb-4 rounded-4 border" data-aos="fade-up"
                        :style="{ background: isDarkMode ? 'rgba(30,41,59,0.5)' : '#fff', borderColor: token.colorBorderSecondary }">
                        <div class="section-title" :style="{ color: token.colorTextHeading }">
                            <FileTextOutlined :style="{ color: token.colorPrimary }" />
                            {{ t('bill_summary') }}
                        </div>
                        <div class="d-flex flex-column gap-3">
                            <div class="d-flex justify-content-between" :style="{ color: token.colorTextSecondary }">
                                <span>{{ t('order_date') }}</span>
                                <span :style="{ color: token.colorText }">{{ formatDateFull(order.created_at) }}</span>
                            </div>
                            <div class="d-flex justify-content-between" :style="{ color: token.colorTextSecondary }">
                                <span>{{ t('payment_date') }}</span>
                                <span :style="{ color: token.colorText }">
                                    {{ order.payment?.paid_at ? formatDateFull(order.payment.paid_at) : '—' }}
                                </span>
                            </div>
                            <a-divider :style="{ margin: '4px 0', borderColor: token.colorBorderSecondary }" />
                            <div class="d-flex justify-content-between" :style="{ color: token.colorTextSecondary }">
                                <span>{{ t('subtotal') }}</span>
                                <span :style="{ color: token.colorText }">${{ formatPrice(order.subtotal) }}</span>
                            </div>
                            <div class="d-flex justify-content-between" :style="{ color: token.colorTextSecondary }">
                                <span>{{ t('shipping_fee') }}</span>
                                <span :style="{ color: token.colorText }">${{ formatPrice(order.shipping_fee) }}</span>
                            </div>
                            <a-divider :style="{ margin: '4px 0', borderColor: token.colorBorderSecondary }" />
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold" :style="{ color: token.colorTextHeading, fontSize:'15px' }">{{ t('total') }}</span>
                                <span class="fw-bold" :style="{ color: '#ff4d4f', fontSize:'22px' }">${{ formatPrice(order.grand_total) }}</span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- ══ FIXED BOTTOM ACTIONS ══ -->
                <div class="fixed-bottom-actions border-top"
                    :style="{ background: isDarkMode ? 'rgba(15,23,42,0.85)' : 'rgba(255,255,255,0.9)', backdropFilter: 'blur(20px)', borderTopColor: token.colorBorderSecondary }">
                    <a-flex gap="10" align="center" justify="flex-end" class="h-100 px-4">
                        <a-button shape="round" size="large" @click="router.visit('/contact')"
                            :style="{ background: 'transparent', borderColor: token.colorBorder }">
                            <template #icon><MessageOutlined /></template>
                            {{ t('support_label') }}
                        </a-button>
                        <a-button
                            v-if="order.order_status?.key?.toUpperCase() === 'PENDING'"
                            type="primary" danger shape="round" size="large" class="premium-action-btn"
                            @click="router.visit(`/checkout/pay/${order.id}`)">
                            <template #icon><CreditCardOutlined /></template>
                            {{ t('pay_now') }}
                        </a-button>
                        <a-button
                            v-else-if="order.order_status?.key?.toUpperCase() === 'COMPLETED'"
                            type="primary" shape="round" size="large" class="premium-action-btn"
                            @click="buyAgain">
                            <template #icon><ShoppingCartOutlined /></template>
                            {{ t('buy_again') }}
                        </a-button>
                    </a-flex>
                </div>
            </div>
        </div>

        <!-- ══ RATE MODAL ══ -->
        <a-modal v-model:open="rateModalOpen" :title="t('rate_order_title')" :footer="null" centered width="440px">
            <div class="rate-modal-body">
                <div class="text-center mb-4">
                    <div :style="{ color: token.colorTextSecondary, fontSize:'13px' }">Order #{{ order.id }}</div>
                    <div class="fw-bold mt-1" :style="{ color: token.colorTextHeading }">{{ t('how_was_experience') }}</div>
                </div>
                <div v-for="(item, i) in (order.items ?? []).slice(0, 3)" :key="i" class="rate-item mb-3">
                    <div class="d-flex gap-3 align-items-center">
                        <img :src="getItemImage(item)" class="rate-item-img rounded-3" />
                        <div class="flex-1">
                            <div class="fw-medium text-truncate-2" :style="{ fontSize:'13px', color: token.colorText }">
                                {{ item.product_variant?.product?.name }}
                            </div>
                            <a-rate v-model:value="ratings[i]" allow-half style="font-size:20px;margin-top:4px" />
                        </div>
                    </div>
                </div>
                <a-textarea v-model:value="ratingComment" :placeholder="t('share_thoughts_placeholder')" :rows="3" class="mt-3" style="border-radius:8px" />
                <a-button type="primary" danger block size="large" shape="round" class="mt-4" @click="submitRating" :loading="submittingRating">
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
import { theme, message } from 'ant-design-vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'
import {
    LeftOutlined, EllipsisOutlined, EnvironmentOutlined,
    ShoppingOutlined, ShoppingCartOutlined, CreditCardOutlined, CarOutlined,
    ClockCircleOutlined, CheckCircleOutlined, SyncOutlined, CloseCircleOutlined,
    DollarOutlined, ShopOutlined, HeartOutlined, HeartFilled,
    StarOutlined, StarFilled, FilePdfOutlined, MessageOutlined, FileTextOutlined
} from '@ant-design/icons-vue'
import { isDarkMode } from '@/theme/store/theme'
import AOS from 'aos'
import 'aos/dist/aos.css'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    order: { type: Object, required: true }
})

onMounted(() => AOS.init({ duration: 700, once: true }))

// ── Like ─────────────────────────────────────────────────────────
const liked = ref(false)
const toggleLike = () => {
    liked.value = !liked.value
    message.success(liked.value ? t('msg_added_to_favourites') : t('msg_removed_from_favourites'))
}

// ── Rate Modal ────────────────────────────────────────────────────
const rateModalOpen    = ref(false)
const ratings          = ref(Array(3).fill(5))
const ratingComment    = ref('')
const submittingRating = ref(false)

const submitRating = async () => {
    submittingRating.value = true
    try {
        await axios.post('/reviews', {
            order_id: props.order.id,
            comment:  ratingComment.value,
            ratings:  ratings.value,
        })
        message.success(t('msg_thanks_review'))
        rateModalOpen.value = false
    } catch {
        message.error(t('msg_failed_submit_review'))
    } finally {
        submittingRating.value = false
    }
}

// ── Invoice ───────────────────────────────────────────────────────
const downloadInvoice = () => {
    window.open(`/orders/${props.order.id}/invoice`, '_blank')
}

// ── Buy again ─────────────────────────────────────────────────────
const buyAgain = async () => {
    try {
        await axios.post('/cart/bulk-add', {
            items: props.order.items.map(i => ({
                variant_id: i.product_variant_id,
                qty: i.quantity
            }))
        })
        message.success(t('msg_added_to_cart'))
        router.visit('/cart')
    } catch {
        message.error(t('msg_add_to_cart_failed'))
    }
}

// ── Status progress step ──────────────────────────────────────────
const statusStep = computed(() => {
    const key = props.order.order_status?.key?.toUpperCase()
    return { PENDING: 0, PROCESSING: 1, SHIPPED: 2, COMPLETED: 3 }[key] ?? 0
})

// ── Helpers ───────────────────────────────────────────────────────
const formatDateFull = (date) => {
    if (!date) return '—'
    return new Date(date).toLocaleString('en-US', {
        month: 'short', day: 'numeric', year: 'numeric',
        hour: '2-digit', minute: '2-digit'
    })
}

const formatPrice = (value) => {
    if (value == null) return '0.00'
    return parseFloat(value).toFixed(2)
}

const getItemImage = (item) => {
    const path = item.product_variant?.images?.[0]?.image_path || item.product_variant?.product?.image
    if (!path) return '/images/placeholder.png'
    return path.startsWith('http') ? path : `/storage/${path}`
}

const goToProduct = (item) => {
    const slug = item.product_variant?.product?.slug
    if (slug) router.visit(`/product/${slug}`)
}

const getStatusBackground = (key) => {
    const map = {
        PENDING:    'linear-gradient(135deg,#ff7875,#ff4d4f)',
        PROCESSING: 'linear-gradient(135deg,#69c0ff,#1677ff)',
        SHIPPED:    'linear-gradient(135deg,#ffd666,#faad14)',
        COMPLETED:  'linear-gradient(135deg,#95de64,#52c41a)',
    }
    return map[key?.toUpperCase()] ?? 'linear-gradient(135deg,#d9d9d9,#8c8c8c)'
}

const getStatusIcon = (key) => {
    const map = {
        PENDING:    ClockCircleOutlined,
        PROCESSING: SyncOutlined,
        SHIPPED:    CarOutlined,
        COMPLETED:  CheckCircleOutlined,
    }
    return map[key?.toUpperCase()] ?? CloseCircleOutlined
}
</script>

<style scoped>
/* ══ Wrapper ═══════════════════════════════════════════ */
.order-detail-wrapper {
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

/* ══ Breadcrumb ════════════════════════════════════════ */
.od-breadcrumb { padding: 10px 0; }
.od-breadcrumb-inner {
    max-width: 900px;
    margin: 0 auto;
    padding: 0 24px;
    display: flex;
    align-items: center;
}
.od-back-btn { font-weight: 600; }

/* ══ Mobile header ════════════════════════════════════ */
.mobile-header { display: none; }
.sticky-top { position: sticky; top: 0; z-index: 1001; }

/* ══ Container ════════════════════════════════════════ */
.page-container {
    max-width: 800px;
    margin: 0 auto;
    min-height: 100vh;
    position: relative;
    z-index: 1;
}

/* ══ Status Banner ════════════════════════════════════ */
.status-banner {
    border-bottom-left-radius: 28px;
    border-bottom-right-radius: 28px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.12);
}
.status-icon-wrap { flex-shrink: 0; }

/* Banner steps override */
.banner-steps :deep(.ant-steps-item-title) { color: rgba(255,255,255,0.9) !important; font-size: 12px !important; }
.banner-steps :deep(.ant-steps-item-process .ant-steps-item-icon) { background: rgba(255,255,255,0.3) !important; border-color: #fff !important; }
.banner-steps :deep(.ant-steps-item-finish .ant-steps-item-icon) { background: rgba(255,255,255,0.2) !important; border-color: rgba(255,255,255,0.6) !important; }
.banner-steps :deep(.ant-steps-item-finish .anticon) { color: #fff !important; }
.banner-steps :deep(.ant-steps-item-tail::after) { background: rgba(255,255,255,0.4) !important; }

/* ══ Body ═════════════════════════════════════════════ */
.mt-n4 { margin-top: -1.5rem !important; }
.order-detail-body {}

/* ══ Quick action bar ═════════════════════════════════ */
.action-quick-btn { font-weight: 600; }

/* ══ Section cards ════════════════════════════════════ */
.glass-card {
    backdrop-filter: blur(20px);
    box-shadow: 0 4px 20px rgba(0,0,0,0.05);
}
.section-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    font-size: 15px;
    margin-bottom: 16px;
}

/* ══ Items ════════════════════════════════════════════ */
.item-row {
    cursor: pointer;
    transition: transform 0.2s;
}
.item-row:hover { transform: translateX(4px); }

.variant-chip {
    font-size: 11px;
    padding: 2px 8px;
    border-radius: 100px;
}
.last-child-no-margin:last-child { margin-bottom: 0 !important; }
.text-truncate-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* ══ Payment icon ═════════════════════════════════════ */
.payment-icon-box {
    width: 42px; height: 42px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}

/* ══ Fixed bottom bar ═════════════════════════════════ */
.fixed-bottom-actions {
    position: fixed;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 100%;
    max-width: 800px;
    height: 80px;
    z-index: 1000;
    box-shadow: 0 -8px 24px rgba(0,0,0,0.08);
}
.premium-action-btn {
    min-width: 140px;
    font-weight: 700;
    box-shadow: 0 8px 20px rgba(22,119,255,0.2);
}

/* ══ Rate Modal ═══════════════════════════════════════ */
.rate-item-img {
    width: 56px; height: 56px;
    object-fit: cover;
    flex-shrink: 0;
}

/* ══ Steps deep ═══════════════════════════════════════ */
:deep(.ant-steps-item-title) {
    font-size: 13px !important;
    font-weight: 600 !important;
    color: v-bind('token.colorText') !important;
}
:deep(.ant-steps-item-description) {
    font-size: 11px !important;
    color: v-bind('token.colorTextSecondary') !important;
}

/* ══ RESPONSIVE ══════════════════════════════════════ */
@media (max-width: 768px) {
    .od-breadcrumb { display: none; }
    .mobile-header { display: block !important; }
    .page-container, .fixed-bottom-actions { max-width: 100%; }
}
</style>

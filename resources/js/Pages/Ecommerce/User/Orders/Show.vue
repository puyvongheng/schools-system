<template>
    <AuthenticatedLayout :showBottomNav="true">
        <div class="order-detail-wrapper" :style="{ background: token.colorBgLayout }">
            <!-- Background Orbs -->
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <div class="page-container pb-32">
                <!-- Mobile-Style Top Header -->
                <div class="mobile-header sticky-top" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.7)' : 'rgba(255, 255, 255, 0.7)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                    <a-flex align="center" gap="small" class="px-3 py-2">
                        <a-button type="text" shape="circle" @click="$inertia.visit('/user/Myorders')">
                            <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                        <div class="header-title flex-1 text-center fw-bold" :style="{ fontSize: '18px', color: token.colorTextHeading }">
                            Order Details
                        </div>
                        <a-button type="text" shape="circle">
                            <template #icon><EllipsisOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                    </a-flex>
                </div>

                <!-- 🚛 STATUS BANNER -->
                <div 
                    class="status-banner px-5 py-6 text-white"
                    :style="{ background: getStatusBackground(order.order_status?.key) }"
                    data-aos="fade-down"
                >
                    <a-flex align="center" justify="space-between">
                        <div>
                            <div class="fw-bold fs-3">{{ order.order_status?.label }}</div>
                            <div class="opacity-75 fs-12 mt-1">Order #{{ order.id }}</div>
                            <div class="opacity-75 fs-12">{{ formatDate(order.created_at) }}</div>
                        </div>
                        <div class="status-icon">
                            <component :is="getStatusIcon(order.order_status?.key)" style="font-size: 56px; opacity: 0.8;" />
                        </div>
                    </a-flex>
                </div>

                <div class="order-detail-body px-3 mt-n4">
                    <!-- 📦 TIMELINE / SHIPMENT -->
                    <div v-if="order.shipments?.length" class="section glass-card p-4 mb-4 rounded-4 border" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.8)', borderColor: token.colorBorderSecondary }" data-aos="fade-up">
                        <div class="d-flex align-items-center gap-2 mb-4 fw-bold" :style="{ color: token.colorTextHeading }">
                            <CarOutlined :style="{ color: token.colorPrimary }" /> Shipping Status
                        </div>
                        <a-steps direction="vertical" size="small" :current="order.shipments[0].logs.length - 1">
                            <a-step 
                                v-for="log in order.shipments[0].logs.slice().reverse()" 
                                :key="log.id"
                                :title="log.shipping_status?.label"
                                :description="formatDateFull(log.created_at)"
                                :style="{ color: token.colorText }"
                            />
                        </a-steps>
                    </div>

                    <!-- 📍 DELIVERY ADDRESS -->
                    <div class="section glass-card p-4 mb-4 rounded-4 border" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.8)', borderColor: token.colorBorderSecondary }" data-aos="fade-up">
                        <div class="d-flex align-items-center gap-2 mb-3 fw-bold" :style="{ color: token.colorTextHeading }">
                            <EnvironmentOutlined class="text-danger" /> Delivery Address
                        </div>
                        <div v-if="order.shipping_address" class="address-details" style="font-size: 14px;">
                            <div class="fw-bold" :style="{ color: token.colorText }">{{ order.shipping_address.name }}</div>
                            <div :style="{ color: token.colorTextSecondary }">{{ order.shipping_address.phone }}</div>
                            <div :style="{ color: token.colorTextDescription, marginTop: '4px' }">
                                {{ order.shipping_address.address_line1 }}, 
                                {{ order.shipping_address.address_line2 ? order.shipping_address.address_line2 + ', ' : '' }}
                                {{ order.shipping_address.city }}, {{ order.shipping_address.country }}
                            </div>
                        </div>
                    </div>

                    <!-- 🛒 ORDER ITEMS -->
                    <div class="section glass-card p-4 mb-4 rounded-4 border" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.8)', borderColor: token.colorBorderSecondary }" data-aos="fade-up">
                        <div class="d-flex align-items-center gap-2 mb-4 fw-bold" :style="{ color: token.colorTextHeading }">
                            <ShoppingOutlined :style="{ color: token.colorPrimary }" /> Ordered Items
                        </div>
                        <div class="item-list">
                            <div 
                                v-for="item in order.items" 
                                :key="item.id" 
                                class="d-flex gap-3 mb-4 last-child-no-margin clickable premium-item-row"
                                @click="$inertia.visit('/product/' + item.product_variant?.product?.slug)"
                            >
                                <div class="item-img rounded-3 border" :style="{ width: '70px', height: '70px', overflow: 'hidden', flexShrink: 0, borderColor: token.colorBorderSecondary }">
                                    <img :src="getItemImage(item)" class="w-100 h-100 object-fit-cover" />
                                </div>
                                <div class="item-info flex-1">
                                    <div class="name fw-medium text-truncate-2" :style="{ fontSize: '15px', color: token.colorText }">{{ item.product_variant?.product?.name }}</div>
                                    <div class="d-flex justify-content-between align-items-end mt-1">
                                        <div style="font-size: 13px;">
                                            <span v-if="item.product_variant?.variant_name" class="px-2 rounded-pill" :style="{ background: token.colorFillSecondary, color: token.colorTextSecondary }">{{ item.product_variant?.variant_name }}</span>
                                        </div>
                                        <div class="item-price">
                                            <span class="fw-bold d-block text-end" :style="{ color: token.colorText }">${{ formatPrice(item.price) }}</span>
                                            <span :style="{ fontSize: '12px', color: token.colorTextDescription }" class="d-block text-end">x{{ item.quantity }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 💳 PAYMENT INFO -->
                    <div class="section glass-card p-4 mb-4 rounded-4 border" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.8)', borderColor: token.colorBorderSecondary }" data-aos="fade-up">
                        <div class="d-flex align-items-center gap-2 mb-3 fw-bold" :style="{ color: token.colorTextHeading }">
                            <CreditCardOutlined :style="{ color: token.colorPrimary }" /> Payment Method
                        </div>
                        <div class="payment-details d-flex align-items-center gap-3" style="font-size: 14px;">
                            <div :style="{ background: token.colorFillSecondary, padding: '10px', borderRadius: '8px' }">
                                <DollarOutlined v-if="order.payment?.payment_method_id === 1" class="text-success" style="font-size: 20px;" />
                                <CheckOutlined v-else class="text-primary" style="font-size: 20px;" />
                            </div>
                            <span :style="{ color: token.colorText, fontWeight: '500' }">{{ order.payment?.payment_method?.label || 'Cash' }}</span>
                        </div>
                    </div>

                    <!-- 🧾 ORDER BILL -->
                    <div class="section glass-card p-4 mb-4 rounded-4 border" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.8)', borderColor: token.colorBorderSecondary }" data-aos="fade-up">
                        <div class="d-flex flex-column gap-3">
                            <div class="d-flex justify-content-between" :style="{ color: token.colorTextSecondary }">
                                <span>Order Time</span>
                                <span :style="{ color: token.colorText }">{{ formatDateFull(order.created_at) }}</span>
                            </div>
                            <div class="d-flex justify-content-between" :style="{ color: token.colorTextSecondary }">
                                <span>Payment Time</span>
                                <span :style="{ color: token.colorText }">{{ order.payment?.paid_at ? formatDateFull(order.payment.paid_at) : '-' }}</span>
                            </div>
                            <a-divider :style="{ margin: '8px 0', borderColor: token.colorBorderSecondary }" />
                            <div class="d-flex justify-content-between" :style="{ color: token.colorTextSecondary }">
                                <span>Subtotal</span>
                                <span :style="{ color: token.colorText }">${{ formatPrice(order.subtotal) }}</span>
                            </div>
                            <div class="d-flex justify-content-between" :style="{ color: token.colorTextSecondary }">
                                <span>Shipping Fee</span>
                                <span :style="{ color: token.colorText }">${{ formatPrice(order.shipping_fee) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="fw-bold" :style="{ color: token.colorTextHeading, fontSize: '15px' }">Total Payment</span>
                                <span class="fw-bold" :style="{ color: '#ff4d4f', fontSize: '22px' }">${{ formatPrice(order.grand_total) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 🔘 ACTION BUTTONS -->
                <div 
                    class="fixed-bottom-actions border-top d-flex gap-3 justify-content-end px-4"
                    :style="{ background: isDarkMode ? 'rgba(15, 23, 42, 0.8)' : 'rgba(255, 255, 255, 0.8)', backdropFilter: 'blur(20px)', borderTopColor: token.colorBorderSecondary }"
                >
                    <a-button shape="round" size="large" @click="$inertia.visit('/customer-care/contact-us')" :style="{ background: 'transparent', borderColor: token.colorBorder }">Contact Us</a-button>
                    <a-button v-if="order.order_status?.key === 'PENDING'" type="primary" danger shape="round" size="large" class="premium-action-btn">Pay Now</a-button>
                    <a-button v-else-if="order.order_status?.key === 'COMPLETED'" type="primary" shape="round" size="large" class="premium-action-btn">Buy Again</a-button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
    import { 
        LeftOutlined, EllipsisOutlined, EnvironmentOutlined,
        ShoppingOutlined, CreditCardOutlined, CarOutlined,
        ClockCircleOutlined, CheckCircleOutlined, SyncOutlined,
        CloseCircleOutlined, DollarOutlined, CheckOutlined
    } from '@ant-design/icons-vue';
    import { ref, onMounted } from 'vue';
    import { theme } from 'ant-design-vue';
    import { isDarkMode } from '@/theme/store/theme'
    import AOS from 'aos'
    import 'aos/dist/aos.css'

    const { useToken } = theme;
    const { token } = useToken();

    const props = defineProps({
        order: { type: Object, required: true }
    });

    onMounted(() => {
        AOS.init({ duration: 800, once: true });
    });

    const formatDate = (date) => {
        if (!date) return '';
        return new Date(date).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    };

    const formatDateFull = (date) => {
        if (!date) return '';
        return new Date(date).toLocaleString('en-US', { 
            month: 'short', day: 'numeric', year: 'numeric',
            hour: '2-digit', minute: '2-digit'
        });
    };

    const formatPrice = (value) => {
        if (value === null || value === undefined) return '0.00';
        const num = typeof value === 'string' ? parseFloat(value) : value;
        return isNaN(num) ? '0.00' : num.toFixed(2);
    };

    const getItemImage = (item) => {
        const path = item.product_variant?.images?.[0]?.image_path || item.product_variant?.product?.image;
        if (!path) return '/images/placeholder.png';
        return path.startsWith('http') ? path : `/storage/${path}`;
    };

    const getStatusBackground = (key) => {
        switch (key?.toUpperCase()) {
            case 'PENDING': return 'linear-gradient(135deg, #ff7875 0%, #ff4d4f 100%)';
            case 'PROCESSING': return 'linear-gradient(135deg, #69c0ff 0%, #1890ff 100%)';
            case 'SHIPPED': return 'linear-gradient(135deg, #ffd666 0%, #faad14 100%)';
            case 'COMPLETED': return 'linear-gradient(135deg, #95de64 0%, #52c41a 100%)';
            default: return 'linear-gradient(135deg, #bfbfbf 0%, #8c8c8c 100%)';
        }
    };

    const getStatusIcon = (key) => {
        switch (key?.toUpperCase()) {
            case 'PENDING': return ClockCircleOutlined;
            case 'PROCESSING': return SyncOutlined;
            case 'SHIPPED': return CarOutlined;
            case 'COMPLETED': return CheckCircleOutlined;
            default: return CloseCircleOutlined;
        }
    };
</script>

<style scoped>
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
        opacity: 0.15;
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
        z-index: 1001;
    }

    .status-banner {
        border-bottom-left-radius: 30px;
        border-bottom-right-radius: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }

    .mt-n4 { margin-top: -1.5rem !important; }

    .glass-card {
        backdrop-filter: blur(20px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    }

    .fs-12 { font-size: 12px; }
    .last-child-no-margin:last-child { margin-bottom: 0 !important; }
    
    .text-truncate-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .clickable { cursor: pointer; }
    
    .premium-item-row {
        transition: all 0.3s;
    }
    .premium-item-row:hover {
        transform: translateX(5px);
    }

    .fixed-bottom-actions {
        position: fixed;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100%;
        max-width: 800px;
        height: 85px;
        align-items: center;
        z-index: 1000;
        box-shadow: 0 -10px 30px rgba(0,0,0,0.05);
    }

    .premium-action-btn {
        box-shadow: 0 8px 16px rgba(22, 119, 255, 0.2);
        min-width: 140px;
        font-weight: 700;
    }

    @media (max-width: 768px) {
        .page-container, .fixed-bottom-actions {
            max-width: 100%;
        }
    }

    :deep(.ant-steps-item-title) {
        font-size: 14px !important;
        font-weight: 600 !important;
        color: v-bind('token.colorText') !important;
    }
    :deep(.ant-steps-item-description) {
        font-size: 12px !important;
        color: v-bind('token.colorTextSecondary') !important;
    }
</style>

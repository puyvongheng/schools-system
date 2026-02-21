<template>
    <AuthenticatedLayout :showBottomNav="true">
        <div class="orders-page-wrapper" :style="{ background: token.colorBgLayout }">
            <!-- Background Orbs -->
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <div class="page-container">
                <!-- Mobile-Style Top Header -->
                <div class="mobile-header sticky-top" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.7)' : 'rgba(255, 255, 255, 0.7)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                    <a-flex align="center" gap="small" class="px-3 py-2">
                        <a-button type="text" shape="circle" @click="$inertia.visit('/product')">
                            <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                        <div class="header-title flex-1 text-center fw-bold" :style="{ fontSize: '18px', color: token.colorTextHeading }">
                            My Orders
                        </div>
                        <a-button type="text" shape="circle">
                            <template #icon><SearchOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                    </a-flex>
                    
                    <!-- 📑 STATUS TABS (Sticky below header) -->
                    <div class="tabs-wrapper border-top" :style="{ borderTopColor: token.colorBorderSecondary }">
                        <a-tabs v-model:activeKey="activeTab" class="premium-order-tabs" @change="filterOrders" :tabBarStyle="{ marginBottom: 0, padding: '0 12px' }">
                            <a-tab-pane key="ALL" tab="All" />
                            <a-tab-pane key="PENDING" tab="To Pay" />
                            <a-tab-pane key="PROCESSING" tab="To Ship" />
                            <a-tab-pane key="SHIPPED" tab="To Receive" />
                            <a-tab-pane key="COMPLETED" tab="Completed" />
                        </a-tabs>
                    </div>
                </div>

                <div class="orders-body px-3 py-4">
                    <!-- 🔄 LOADING SKELETON -->
                    <div v-if="loading">
                        <a-card v-for="n in 3" :key="n" class="mb-3 rounded-4 glass-card" :bordered="false" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.5)', borderColor: token.colorBorderSecondary }">
                            <a-skeleton active avatar :paragraph="{ rows: 2 }" />
                        </a-card>
                    </div>

                    <!-- 📭 EMPTY STATE -->
                    <div v-else-if="filteredOrders.length === 0" class="empty-state py-12 text-center glass-card" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.5)', borderColor: token.colorBorderSecondary }">
                        <a-empty description="No orders found">
                            <Link href="/product">
                                <a-button type="primary" danger shape="round" size="large">Shop Now</a-button>
                            </Link>
                        </a-empty>
                    </div>

                    <!-- 📦 ORDER LIST -->
                    <div v-else class="order-list">
                        <div 
                            v-for="order in filteredOrders" 
                            :key="order.id" 
                            class="order-card mb-4 glass-card rounded-4 border shadow-sm"
                            :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.4)' : 'rgba(255, 255, 255, 0.6)', borderColor: token.colorBorderSecondary }"
                            @click="goToDetail(order.id)"
                            data-aos="fade-up"
                        >
                            <!-- CARD HEADER -->
                            <div class="p-3 d-flex justify-content-between align-items-center border-bottom" :style="{ borderBottomColor: token.colorBorderSecondary }">
                                <div class="shop-info d-flex align-items-center gap-2 cursor-pointer">
                                    <ShopOutlined :style="{ color: token.colorPrimary }" />
                                    <span class="fw-bold" :style="{ color: token.colorTextHeading }">{{ order.shop_name || 'Official Store' }}</span>
                                    <RightOutlined style="font-size: 10px;" :style="{ color: token.colorTextDescription }" />
                                </div>
                                <div class="order-status fw-bold" :style="{ color: getStatusColor(order.status) }">
                                    {{ order.status }}
                                </div>
                            </div>

                            <!-- CARD BODY (Items) -->
                            <div class="p-3">
                                <div v-for="item in order.items" :key="item.id" class="item-row d-flex gap-3 mb-4 last-child-no-margin">
                                    <div class="img-wrapper rounded-3 border" :style="{ width: '80px', height: '80px', overflow: 'hidden', flexShrink: 0, borderColor: token.colorBorderSecondary }">
                                        <img :src="item.image" class="w-100 h-100 object-fit-cover" />
                                    </div>
                                    <div class="item-details flex-1 d-flex flex-column justify-content-between">
                                        <div class="product-name fw-medium text-truncate-2" :style="{ fontSize: '15px', color: token.colorText }">{{ item.product }}</div>
                                        <div class="d-flex justify-content-between align-items-end mt-1">
                                            <div class="text-secondary" style="font-size: 13px;">
                                                <span v-if="item.variant" class="px-2 rounded-pill" :style="{ background: token.colorFillSecondary, color: token.colorTextSecondary }">{{ item.variant }}</span>
                                            </div>
                                            <div class="price-info">
                                                <span class="price fw-bold me-2" :style="{ color: token.colorText }">${{ item.price?.toFixed(2) }}</span>
                                                <span class="qty" :style="{ color: token.colorTextDescription }">x{{ item.qty }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- CARD FOOTER -->
                            <div class="p-3 border-top rounded-bottom-4" :style="{ background: isDarkMode ? 'rgba(0,0,0,0.1)' : 'rgba(0,0,0,0.02)', borderTopColor: token.colorBorderSecondary }">
                                <a-flex align="center" justify="space-between">
                                    <div class="total-summary" :style="{ fontSize: '13px', color: token.colorTextSecondary }">
                                        {{ order.items.length }} items, Total: <span class="fw-bold" :style="{ fontSize: '18px', color: '#ff4d4f' }">${{ order.grand_total?.toFixed(2) }}</span>
                                    </div>
                                    <div class="action-buttons d-flex gap-2">
                                        <a-button v-if="order.status === 'PENDING'" type="primary" danger size="middle" shape="round" class="px-4">
                                            Pay Now
                                        </a-button>
                                        <a-button v-else size="middle" shape="round" class="px-4" :style="{ background: 'transparent', borderColor: token.colorBorder }">
                                            Details
                                        </a-button>
                                    </div>
                                </a-flex>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
    import { ref, computed, onMounted } from "vue";
    import axios from "axios";
    import { theme } from "ant-design-vue"
    import { Link, router } from "@inertiajs/vue3";
    import { 
        ShopOutlined, RightOutlined, LeftOutlined, 
        SearchOutlined, MoreOutlined 
    } from '@ant-design/icons-vue';
    import { isDarkMode } from '@/theme/store/theme'
    import AOS from 'aos'
    import 'aos/dist/aos.css'

    const { useToken } = theme
    const { token } = useToken()

    const orders = ref([]);
    const loading = ref(true);
    const activeTab = ref('ALL');

    onMounted(async () => {
        AOS.init({ duration: 800, once: true });
        try {
            const res = await axios.get("/api/user/orders");
            if (res.data.success) {
                orders.value = res.data.data.map(order => ({
                    ...order,
                    items: order.items.map(i => ({
                        ...i,
                        image: i.image?.startsWith('http') ? i.image : `/storage/${i.image}`,
                        price: Number(i.price || i.total / i.qty)
                    }))
                }));
            }
        } catch (error) {
            console.error("Failed to load orders", error);
        } finally {
            loading.value = false;
        }
    });

    const filteredOrders = computed(() => {
        if (activeTab.value === 'ALL') return orders.value;
        return orders.value.filter(o => o.status.toUpperCase() === activeTab.value);
    });

    const filterOrders = (key) => {
        activeTab.value = key;
    };

    const goToDetail = (id) => {
        router.visit(`/orders/${id}`);
    };

    const getStatusColor = (status) => {
        const map = {
            'PENDING': '#ff4d4f',
            'PROCESSING': '#1890ff',
            'SHIPPED': '#faad14',
            'COMPLETED': '#52c41a',
            'CANCELLED': '#999'
        };
        return map[status.toUpperCase()] || token.value.colorText;
    };
</script>

<style scoped>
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

    .glass-card {
        backdrop-filter: blur(20px);
        box-shadow: 0 4px 20px rgba(0,0,0,0.05);
    }

    .premium-order-tabs :deep(.ant-tabs-tab) {
        padding: 16px 0;
        font-weight: 600;
        font-size: 15px;
    }

    .text-truncate-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .last-child-no-margin:last-child {
        margin-bottom: 0 !important;
    }

    @media (max-width: 768px) {
        .page-container {
            max-width: 100%;
        }
    }
</style>

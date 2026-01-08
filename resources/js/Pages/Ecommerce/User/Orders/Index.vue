<template>
    <AuthenticatedLayout>
ddddddddd
        <div class="orders-container">
            <!-- 🏷️ PAGE HEADER -->
            <div class="page-header">
                <h2 class="title">My Orders</h2>
            </div>

            <!-- 📑 STATUS TABS -->
            <a-tabs v-model:activeKey="activeTab" class="custom-tabs" @change="filterOrders">
                <a-tab-pane key="ALL" tab="All" />
                <a-tab-pane key="PENDING" tab="To Pay" />
                <a-tab-pane key="PROCESSING" tab="To Ship" />
                <a-tab-pane key="SHIPPED" tab="To Receive" />
                <a-tab-pane key="COMPLETED" tab="Completed" />
                <a-tab-pane key="CANCELLED" tab="Cancelled" />
            </a-tabs>

            <!-- 🔄 LOADING SKELETON -->
            <div v-if="loading" class="mt-4">
                <a-card v-for="n in 3" :key="n" class="mb-4" :bordered="false">
                    <a-skeleton active avatar :paragraph="{ rows: 2 }" />
                </a-card>
            </div>

            <!-- 📭 EMPTY STATE -->
            <div v-else-if="filteredOrders.length === 0" class="empty-state">
                <a-empty 
                    image="https://gw.alipayobjects.com/zos/antfincdn/ZHrcdLPrvN/empty.svg"
                    :image-style="{ height: '120px' }"
                >
                    <template #description>
                        <span class="text-gray-500">No orders found in this tab</span>
                    </template>
                    <Link href="/products">
                        <a-button type="primary">Go Shopping</a-button>
                    </Link>
                </a-empty>
            </div>

            <!-- 📦 ORDER LIST -->
            <div v-else class="order-list">
                <div 
                    v-for="order in filteredOrders" 
                    :key="order.id" 
                    class="order-card"
                    @click="goToDetail(order.id)"
                >
                    <!-- CARD HEADER -->
                    <div class="card-header">
                        <div class="shop-info">
                            <ShopOutlined class="shop-icon" />
                            <span class="shop-name">{{ order.shop_name || 'Official Store' }}</span>
                            <RightOutlined class="arrow-icon" />
                        </div>
                        <div class="order-status" :style="{ color: getStatusColor(order.status) }">
                            {{ order.status }}
                        </div>
                    </div>

                    <!-- CARD BODY (Items) -->
                    <div class="card-body">
                        <div v-for="item in order.items" :key="item.id" class="item-row">
                            <div class="img-wrapper">
                                <img :src="item.image" alt="Product" />
                            </div>
                            <div class="item-details">
                                <div class="name-row">
                                    <h4 class="product-name">{{ item.product }}</h4>
                                </div>
                                <div class="variant-row">
                                    <span class="variant-badge" v-if="item.variant">{{ item.variant }}</span>
                                </div>
                                <div class="price-row">
                                    <span class="price">${{ item.price?.toFixed(2) }}</span>
                                    <span class="qty">x{{ item.qty }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- CARD FOOTER -->
                    <div class="card-footer">
                        <div class="total-section">
                            <span class="label">{{ order.items.length }} items, Total:</span>
                            <span class="grand-total">${{ order.grand_total?.toFixed(2) }}</span>
                        </div>

                        <div class="action-buttons">
                            <!-- Dynamic Buttons based on Status -->
                            <a-button v-if="order.status === 'PENDING'" type="primary" class="btn-action">
                                Pay Now
                            </a-button>

                            <a-button v-if="order.status === 'SHIPPED'" class="btn-action">
                                Track Order
                            </a-button>

                            <a-button v-if="order.status === 'COMPLETED'" type="primary" ghost class="btn-action">
                                Buy Again
                            </a-button>

                            <a-button class="btn-action" @click.stop="goToDetail(order.id)">
                                View Details
                            </a-button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref, computed, onMounted } from "vue";
    import axios from "axios";
    import { Link, router } from "@inertiajs/vue3";
    import { ShopOutlined, RightOutlined } from '@ant-design/icons-vue';

    // State
    const orders = ref([]);
    const loading = ref(true);
    const activeTab = ref('ALL');

    // Fetch Data
    onMounted(async () => {
        try {
            const res = await axios.get("/user/orders");
            if (res.data.success) {
                // Normalize data structure if needed
                orders.value = res.data.data.map(order => ({
                    ...order,
                    // Ensure image paths are correct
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

    // Filtering Logic
    const filteredOrders = computed(() => {
        if (activeTab.value === 'ALL') return orders.value;
        return orders.value.filter(o => o.status.toUpperCase() === activeTab.value);
    });

    const filterOrders = (key) => {
        activeTab.value = key;
    };

    // Helper: Navigation
    const goToDetail = (id) => {
        router.visit(`/orders/${id}`);
    };

    // Helper: Status Colors
    const getStatusColor = (status) => {
        const map = {
            'PENDING': '#faad14',   // Orange
            'PROCESSING': '#1890ff', // Blue
            'SHIPPED': '#13c2c2',    // Cyan
            'COMPLETED': '#52c41a',  // Green
            'CANCELLED': '#ff4d4f'   // Red
        };
        return map[status.toUpperCase()] || '#333';
    };
</script>

<style scoped>
    /* 🎨 CONTAINER & LAYOUT */
    .orders-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px 16px;
        min-height: 80vh;
    }

    .page-title {
        font-size: 24px;
        font-weight: 800;
        color: #333;
        margin-bottom: 20px;
    }

    /* 📑 TABS Styling */
    :deep(.ant-tabs-nav) {
        margin-bottom: 20px !important;
    }
    :deep(.ant-tabs-tab) {
        font-weight: 500;
        font-size: 15px;
        padding: 12px 0;
    }

    /* 📭 EMPTY STATE */
    .empty-state {
        padding: 60px 0;
        text-align: center;
        background: #fff;
        border-radius: 12px;
    }

    /* 📦 ORDER CARD */
    .order-card {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
        transition: transform 0.2s, box-shadow 0.2s;
        border: 1px solid #f0f0f0;
        overflow: hidden;
        cursor: pointer;
    }

    .order-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
    }

    /* CARD HEADER */
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        border-bottom: 1px solid #f9f9f9;
        font-size: 14px;
    }

    .shop-info {
        display: flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
        color: #333;
    }
    .shop-icon { font-size: 16px; }
    .arrow-icon { font-size: 12px; color: #bbb; }
    
    .order-status {
        font-weight: 600;
        text-transform: uppercase;
        font-size: 13px;
    }

    /* CARD BODY */
    .card-body {
        padding: 0;
    }

    .item-row {
        display: flex;
        gap: 12px;
        padding: 16px;
        border-bottom: 1px solid #fafafa;
        transition: background 0.2s;
    }
    .item-row:last-child { border-bottom: none; }
    .item-row:hover { background: #fafafa; }

    .img-wrapper {
        width: 70px;
        height: 70px;
        flex-shrink: 0;
        border: 1px solid #eee;
        border-radius: 6px;
        overflow: hidden;
    }
    .img-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .item-details {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .product-name {
        font-size: 14px;
        font-weight: 500;
        color: #333;
        line-height: 1.3;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        margin: 0;
    }

    .variant-badge {
        font-size: 12px;
        color: #888;
        background: #f5f5f5;
        padding: 2px 6px;
        border-radius: 4px;
    }

    .price-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 4px;
    }
    .price { font-weight: 600; color: #333; }
    .qty { color: #999; font-size: 13px; }

    /* CARD FOOTER */
    .card-footer {
        padding: 12px 16px;
        border-top: 1px solid #f0f0f0;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .total-section {
        display: flex;
        justify-content: flex-end;
        align-items: baseline;
        gap: 8px;
    }
    .label { font-size: 13px; color: #666; }
    .grand-total { font-size: 18px; font-weight: 700; color: #ff4d4f; }

    .action-buttons {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .btn-action {
        border-radius: 4px;
        font-size: 13px;
    }

    /* 📱 RESPONSIVE */
    @media (max-width: 600px) {
        .card-footer {
            align-items: stretch;
        }
        .action-buttons {
            justify-content: space-between;
        }
        .btn-action {
            flex: 1;
        }
    }
</style>
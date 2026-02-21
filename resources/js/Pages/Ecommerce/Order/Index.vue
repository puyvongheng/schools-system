<script setup>
import { ref, computed, watch } from "vue";
import { router, Link } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { 
    SearchOutlined, 
    ReloadOutlined, 
    EyeOutlined, 
    CopyOutlined 
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import debounce from 'lodash/debounce';

/* --- Props --- */
const props = defineProps({
    orders: { type: Object, default: () => ({ data: [], meta: {} }) }, // Default to avoid undefined errors
    filters: Object,
    order_statuses: Array,
    error: String,
    myShops: { type: Array, default: () => [] }
});

const switchShop = (shopId) => {
    loading.value = true;
    router.post('/shops/switch', { shop_id: shopId }, {
        onSuccess: () => {
            message.success('Shop switched successfully');
            router.reload({ only: ['orders', 'error'] });
        },
        onError: () => {
            loading.value = false;
            message.error('Failed to switch shop');
        }
    });
};

/* --- State --- */
const loading = ref(false);
const search = ref(props.filters?.search || "");
// Active Tab maps to the 'status' filter. Default to 'all' or empty string.
const activeTab = ref(props.filters?.status || 'all'); 

/* --- Columns --- */
const columns = [
    { title: 'Order ID', dataIndex: 'id', key: 'id', width: 100 },
    { title: 'Customer', dataIndex: 'customer_name', key: 'customer' },
    { title: 'Status', dataIndex: 'status', key: 'status', width: 140 },
    { title: 'Total', dataIndex: 'grand_total', key: 'total', align: 'right' },
    { title: 'Date', dataIndex: 'created_at', key: 'date', align: 'right', width: 180 },
    { title: 'Action', key: 'action', width: 80, align: 'center' },
];

/* --- 🔧 FIX: Safe Pagination Computed Property --- */
const paginationProps = computed(() => {
    // Check if we are using API Resource (meta) or Standard Pagination (root)
    const meta = props.orders?.meta || props.orders;
    
    return {
        current: meta?.current_page || 1,
        pageSize: meta?.per_page || 10,
        total: meta?.total || 0,
        showSizeChanger: true,
        showTotal: (total, range) => `${range[0]}-${range[1]} of ${total} orders`,
    };
});

/* --- Actions --- */

// 1. Handle Tab Change (Status Filter)
const handleTabChange = (key) => {
    activeTab.value = key;
    fetchData(); // Trigger reload
};

// 2. Handle Search (Debounced)
const onSearch = debounce(() => {
    fetchData();
}, 400);

// 3. Handle Table Change (Pagination)
const handleTableChange = (pag) => {
    fetchData(pag.current);
};

// Core Fetch Function
const fetchData = (page = 1) => {
    loading.value = true;
    
    // If tab is 'all', send null/empty to backend to remove filter
    const statusFilter = activeTab.value === 'all' ? null : activeTab.value;

    router.get(
        route("admin.orders.index"),
        { 
            search: search.value, 
            status: statusFilter, 
            page: page 
        },
        {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => loading.value = false
        }
    );
};

const resetFilters = () => {
    search.value = "";
    activeTab.value = "all";
    fetchData();
};

/* --- Helpers --- */
const copyId = (id) => {
    navigator.clipboard.writeText(id);
    message.success('Copied!');
};

const formatPrice = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val);
const formatDate = (date) => new Date(date).toLocaleString();

const getStatusColor = (status) => {
    const colors = {
        'pending': 'orange',
        'processing': 'blue',
        'shipped': 'cyan',
        'completed': 'green',
        'cancelled': 'red',
        'refunded': 'purple'
    };
    return colors[status.toLowerCase()] || 'default';
};
</script>

<template>
    <AuthenticatedLayout header-title="Order Management">
        
        <div class="page-content py-6">

            <!-- 🏪 SHOP SELECTION VIEW (When no shop is active) -->
            <div v-if="error === 'No active shop selected.' && myShops?.length" class="shop-selection-view">
                <div class="text-center mb-8">
                    <h2 class="fs-4 fw-bold">Select a Shop to Manage</h2>
                    <p class="text-secondary">Choose the store whose orders you want to view.</p>
                </div>

                <div class="row g-4 justify-content-center">
                    <div v-for="shop in myShops" :key="shop.id" class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <a-card 
                            hoverable 
                            class="shop-choice-card text-center border-0 shadow-sm rounded-4"
                            @click="switchShop(shop.id)"
                        >
                            <div class="shop-avatar mx-auto mb-3 border-4 border-white shadow-sm overflow-hidden" style="width: 80px; height: 80px; border-radius: 20px;">
                                <img :src="shop.logo ? `/storage/${shop.logo}` : '/images/default-shop.png'" class="w-100 h-100 object-fit-cover" />
                            </div>
                            <h3 class="fw-bold fs-6 mb-1">{{ shop.name }}</h3>
                            <a-tag color="blue" size="small">{{ shop.role || 'Owner' }}</a-tag>
                        </a-card>
                    </div>
                </div>

                <!-- Empty State If No Shops -->
                <div v-if="!myShops.length" class="text-center py-10">
                    <a-empty description="You haven't created any shops yet.">
                        <a-button type="primary" shape="round" @click="$inertia.visit('/sell')">Create Shop</a-button>
                    </a-empty>
                </div>
            </div>

            <!-- 📋 ORDERS LIST VIEW (When shop is active) -->
            <div v-else>
                
                <!-- Error Alert (For other errors) -->
                <a-alert v-if="error && error !== 'No active shop selected.'" :message="error" type="error" show-icon closable class="mb-4" />
            
            <!-- 🌟 TABS & TOOLBAR -->
            <a-card :bordered="false" class="shadow-sm rounded-lg mb-4" :bodyStyle="{ padding: '12px 24px' }">
                
                <!-- 1. Status Tabs -->
                <a-tabs v-model:activeKey="activeTab" @change="handleTabChange" class="custom-tabs">
                    <a-tab-pane key="all" tab="All Orders" />
                    <!-- Dynamic Status Tabs -->
                    <a-tab-pane 
                        v-for="status in order_statuses" 
                        :key="status.id" 
                        :tab="status.label" 
                    />
                </a-tabs>

                <!-- 2. Search & Reset Bar -->
                <div class="flex justify-between items-center mt-2 pt-4 border-t border-gray-100">
                    <div class="w-full max-w-md">
                        <a-input 
                            v-model:value="search" 
                            placeholder="Search by Order ID, Customer Name, Phone..." 
                            allow-clear
                            size="large"
                            @change="onSearch"
                        >
                            <template #prefix><SearchOutlined class="text-gray-400" /></template>
                        </a-input>
                    </div>

                    <a-button @click="resetFilters">
                        <template #icon><ReloadOutlined /></template>
                        Refresh
                    </a-button>
                </div>
            </a-card>

            <!-- 📋 TABLE -->
            <a-card :bordered="false" class="shadow-sm rounded-lg">
                <a-table 
                    :columns="columns" 
                    :data-source="orders.data" 
                    :pagination="paginationProps"
                    :loading="loading"
                    row-key="id"
                    @change="handleTableChange"
                >
                    <!-- Body Customization -->
                    <template #bodyCell="{ column, record }">
                        
                        <!-- ID -->
                        <template v-if="column.key === 'id'">
                            <span class="font-bold cursor-pointer hover:text-blue-500" @click="copyId(record.id)" title="Click to copy">
                                #{{ record.id }}
                            </span>
                        </template>

                        <!-- Customer -->
                        <template v-if="column.key === 'customer'">
                            <div class="flex flex-col">
                                <span class="font-medium text-gray-800">{{ record.customer_name }}</span>
                                <span class="text-xs text-gray-400">{{ record.customer_phone }}</span>
                            </div>
                        </template>

                        <!-- Status -->
                        <template v-if="column.key === 'status'">
                            <a-tag :color="getStatusColor(record.status)" class="capitalize">
                                {{ record.status }}
                            </a-tag>
                        </template>

                        <!-- Total -->
                        <template v-if="column.key === 'total'">
                            <span class="font-semibold">{{ formatPrice(record.grand_total) }}</span>
                        </template>

                        <!-- Date -->
                        <template v-if="column.key === 'date'">
                            <span class="text-gray-500 text-sm">{{ formatDate(record.created_at) }}</span>
                        </template>

                        <!-- Actions -->
                        <template v-if="column.key === 'action'">
                            <Link :href="`/admin/orders/${record.id}`">
                                <a-button type="text" shape="circle">
                                    <template #icon><EyeOutlined /></template>
                                </a-button>
                            </Link>
                        </template>

                    </template>
                </a-table>
            </a-card>
        </div> <!-- End of Order List View / Shop Selection else -->
    </div> <!-- End of page-content -->
    </AuthenticatedLayout>
</template>

<style scoped>
/* Shop Selection Styles */
.shop-choice-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
}
.shop-choice-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.1) !important;
}
.shop-avatar {
    background: #f0f2f5;
}

/* Layout Utilities */
.page-content {
    max-width: 1400px;
    margin: 0 auto;
}
.flex { display: flex; }
.justify-between { justify-content: space-between; }
.items-center { align-items: center; }
.flex-col { flex-direction: column; }
.gap-2 { gap: 8px; }
.mb-4 { margin-bottom: 16px; }
.mt-2 { margin-top: 8px; }
.pt-4 { padding-top: 16px; }
.border-t { border-top-width: 1px; }
.border-gray-100 { border-color: #f3f4f6; }
.w-full { width: 100%; }
.max-w-md { max-width: 28rem; }

/* Text Utilities */
.font-bold { font-weight: 700; }
.font-medium { font-weight: 500; }
.font-semibold { font-weight: 600; }
.text-xs { font-size: 0.75rem; }
.text-sm { font-size: 0.875rem; }
.text-gray-400 { color: #9ca3af; }
.text-gray-500 { color: #6b7280; }
.text-gray-800 { color: #1f2937; }
.capitalize { text-transform: capitalize; }
.cursor-pointer { cursor: pointer; }
.hover\:text-blue-500:hover { color: #3b82f6; }

/* Component Styles */
.shadow-sm { box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
.rounded-lg { border-radius: 0.5rem; }

/* Customizing Ant Tabs to look cleaner */
:deep(.ant-tabs-nav) {
    margin-bottom: 0 !important;
}
:deep(.ant-tabs-tab) {
    padding: 12px 0;
    font-size: 15px;
}
</style>

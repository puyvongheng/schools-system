<script setup>
import { ref, watch } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { 
    Table, Card, Tag, Input, Button, Avatar, 
    Pagination, message, Space, Typography 
} from 'ant-design-vue';
import { 
    SearchOutlined, HistoryOutlined, 
    ArrowUpOutlined, ArrowDownOutlined,
    ClockCircleOutlined, UserOutlined
} from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import debounce from 'lodash/debounce';

const { Title, Text } = Typography;

const props = defineProps({
    logs: Object,
    shop_id: [Number, String],
    error: String,
    myShops: Array,
    filters: Object
});

const search = ref(props.filters.search || '');

const handleSearch = debounce(() => {
    router.get(route('admin.stock-logs.index'), { search: search.value }, {
        preserveState: true,
        replace: true
    });
}, 500);

const switchShop = (shopId) => {
    router.post('/shops/switch', { shop_id: shopId }, {
        onSuccess: () => {
            message.success('Shop switched successfully');
            router.reload();
        }
    });
};

const columns = [
    {
        title: 'Product / Variant',
        dataIndex: 'product',
        key: 'product',
    },
    {
        title: 'Type',
        dataIndex: 'type',
        key: 'type',
        align: 'center',
    },
    {
        title: 'Quantity',
        dataIndex: 'quantity',
        key: 'quantity',
        align: 'right',
    },
    {
        title: 'Stock Change',
        key: 'stock_change',
        align: 'center',
    },
    {
        title: 'Reason',
        dataIndex: 'reason',
        key: 'reason',
    },
    {
        title: 'By',
        dataIndex: 'user',
        key: 'user',
    },
    {
        title: 'Date',
        dataIndex: 'created_at',
        key: 'created_at',
    },
];

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleString();
};

const handlePageChange = (page) => {
    router.get(route('admin.stock-logs.index'), { 
        ...props.filters,
        page 
    }, { preserveState: true });
};
</script>

<template>
    <AuthenticatedLayout header-title="Stock History">
        <div class="page-container p-6">
            
            <!-- 🏪 SHOP SELECTION VIEW -->
            <div v-if="error === 'No active shop selected.' && myShops?.length" class="shop-selection-view">
                <div class="text-center mb-8">
                    <h2 class="fs-4 fw-bold">Select a Shop to View History</h2>
                    <p class="text-secondary">Choose the store whose stock logs you want to audit.</p>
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
            </div>

            <div v-else>
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="fs-4 fw-bold mb-0">Stock Inventory Logs</h1>
                        <p class="text-secondary small">Real-time history of all stock movements.</p>
                    </div>
                    
                    <a-input-search
                        v-model:value="search"
                        placeholder="Search product or reason..."
                        style="width: 300px"
                        @input="handleSearch"
                    />
                </div>

                <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
                    <a-table 
                        :dataSource="logs.data" 
                        :columns="columns" 
                        :pagination="false"
                        rowKey="id"
                    >
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'product'">
                                <div>
                                    <Text strong>{{ record.variant?.product?.name }}</Text>
                                    <div v-if="record.variant?.variant_name">
                                        <Text type="secondary" small>{{ record.variant.variant_name }}</Text>
                                    </div>
                                    <div class="text-xs text-secondary">SKU: {{ record.variant?.sku }}</div>
                                </div>
                            </template>

                            <template v-else-if="column.key === 'type'">
                                <a-tag :color="record.type === 'add' ? 'success' : 'error'">
                                    <template #icon>
                                        <ArrowUpOutlined v-if="record.type === 'add'" />
                                        <ArrowDownOutlined v-else />
                                    </template>
                                    {{ record.type.toUpperCase() }}
                                </a-tag>
                            </template>

                            <template v-else-if="column.key === 'quantity'">
                                <Text :type="record.type === 'add' ? 'success' : 'danger'" strong>
                                    {{ record.type === 'add' ? '+' : '-' }}{{ record.quantity }}
                                </Text>
                            </template>

                            <template v-else-if="column.key === 'stock_change'">
                                <div class="flex items-center justify-center gap-2">
                                    <Text type="secondary">{{ record.old_stock }}</Text>
                                    <Text>→</Text>
                                    <Text strong>{{ record.new_stock }}</Text>
                                </div>
                            </template>

                            <template v-else-if="column.key === 'user'">
                                <Space>
                                    <Avatar size="small">
                                        <template #icon><UserOutlined /></template>
                                    </Avatar>
                                    <Text>{{ record.user?.name || 'System' }}</Text>
                                </Space>
                            </template>

                            <template v-else-if="column.key === 'created_at'">
                                <div class="flex items-center gap-1 text-secondary">
                                    <ClockCircleOutlined />
                                    <span>{{ formatDate(record.created_at) }}</span>
                                </div>
                            </template>
                        </template>
                    </a-table>

                    <div class="p-4 flex justify-end">
                        <a-pagination
                            v-if="logs.total > logs.per_page"
                            v-model:current="logs.current_page"
                            :total="logs.total"
                            :page-size="logs.per_page"
                            @change="handlePageChange"
                            show-less-items
                        />
                    </div>
                </a-card>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.page-container {
    max-width: 1400px;
    margin: 0 auto;
}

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
    border: 4px solid white;
}

:deep(.ant-table-thead > tr > th) {
    background: #fafafa;
    font-weight: 600;
}

.text-xs {
    font-size: 0.75rem;
}
</style>

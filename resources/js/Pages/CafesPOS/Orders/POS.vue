<script setup>
import { ref, computed, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { message, theme } from 'ant-design-vue';
import dayjs from 'dayjs';

// Theme Store
import { isDarkMode } from '@/theme/store/theme';

// Components
import POSHeader from './components/POSHeader.vue';
import POSSidebar from './components/POSSidebar.vue';
import POSProductGrid from './components/POSProductGrid.vue';
import POSCart from './components/POSCart.vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();
const props = defineProps(['products', 'categories', 'tables', 'pendingOrders']);

// State
const searchQuery = ref('');
const selectedCategory = ref(null);
const cart = ref([]);
const order_type = ref('dine_in');
const table_id = ref(null);
const activeOrderId = ref(null);
const discount = ref(0);
const payment_method = ref(null);
const processing = ref(false);
const currentTime = ref(dayjs().format('DD MMM YYYY HH:mm:ss'));
const showPendingModal = ref(false);

/**
 * FIXED: Removed the direct use of token.colorPrimary in the config provider initialization
 * to avoid "undefined" color errors during the initial render/theme generation.
 * We use a safe fallback or let the algorithm handle it.
 */
const antTheme = computed(() => ({
    algorithm: isDarkMode.value ? theme.darkAlgorithm : theme.defaultAlgorithm,
    token: {
        // Only override if we have a valid hex color, otherwise let Antdv use its default
        ...(token?.colorPrimary ? { colorPrimary: token.colorPrimary } : {}),
        borderRadius: 16,
        fontFamily: "'Outfit', sans-serif",
    }
}));

// Computed
const occupiedTables = computed(() => props.tables.filter(t => t.status === 'occupied'));
const filteredProducts = computed(() => {
    return props.products.filter(p => {
        const matchesSearch = p.name.toLowerCase().includes(searchQuery.value.toLowerCase());
        const matchesCat    = !selectedCategory.value || p.category_id === selectedCategory.value;
        return matchesSearch && matchesCat;
    });
});

const subtotal = computed(() => cart.value.reduce((acc, item) => acc + (item.price * item.qty), 0));
const total    = computed(() => subtotal.value * (1 - (discount.value / 100)));

// Logic
const selectTable = (table) => {
    if (!table) { resetPOS(); return; }
    table_id.value = table.id;
    order_type.value = 'dine_in';
    
    if (table.active_order) {
        activeOrderId.value = table.active_order.id;
        discount.value = table.active_order.discount || 0;
        cart.value = table.active_order.items.map(item => ({
            db_id: item.id,
            id: item.product.id,
            name: item.product.name,
            price: item.price,
            image: item.product.image,
            qty: item.qty,
            status: item.status || 'pending',
            is_existing: true 
        }));
    } else {
        activeOrderId.value = null;
        cart.value = [];
    }
};

const selectTableById = (id) => {
    selectTable(props.tables.find(t => t.id === id));
    showPendingModal.value = false;
};

const addToCart = (product) => {
    const existing = cart.value.find(i => i.id === product.id && !i.is_existing);
    if (existing) {
        existing.qty++;
    } else {
        cart.value.push({
            id: product.id,
            name: product.name,
            price: product.price,
            image: product.image,
            qty: 1,
            status: 'pending',
            is_existing: false
        });
    }
    message.success(`${product.name} added`);
};

const changeItemStatus = ({ item, status }) => {
    if (!item.db_id) return;
    router.post(route('cafes-pos.order-items.update-status', item.db_id), {
        status: status
    }, {
        onSuccess: () => {
            item.status = status;
            message.success(`Item marked as ${status}`);
        }
    });
};

const updateQty = ({ item, delta }) => {
    item.qty += delta;
    if (item.qty <= 0) {
        const idx = cart.value.indexOf(item);
        cart.value.splice(idx, 1);
    }
};

const resetPOS = () => {
    cart.value = []; table_id.value = null; activeOrderId.value = null;
    discount.value = 0; payment_method.value = null;
}

const checkout = (instant) => {
    if (!cart.value.length) return;
    processing.value = true;
    router.post(route('cafes-pos.orders.store'), {
        order_id: activeOrderId.value,
        order_type: order_type.value,
        table_id: table_id.value,
        items: cart.value.map(i => ({ 
            product_id: i.id, 
            qty: i.qty,
            status: i.status 
        })),
        discount: discount.value,
        payment_method: instant ? payment_method.value : null,
        amount_paid: instant ? total.value : 0
    }, {
        onSuccess: () => { message.success('Order processed successfully'); resetPOS(); },
        onFinish: () => processing.value = false
    });
};

const getStatusColor = (s) => ({
    pending: 'default',
    preparing: 'warning',
    ready: 'success',
    served: 'processing'
}[s] || 'default');

onMounted(() => {
    setInterval(() => { currentTime.value = dayjs().format('DD MMM YYYY HH:mm:ss'); }, 1000);
});
</script>

<template>
    <a-config-provider :theme="antTheme">
        <a-layout class="h-screen overflow-hidden font-['Outfit'] transition-colors duration-300" 
            :class="{ 'dark': isDarkMode }"
            :style="{ background: isDarkMode ? '#020617' : '#f8fafc' }"
        >
            <!-- HEADER SECTION -->
            <a-layout-header class="h-auto leading-none p-0 z-50 shadow-sm transition-all duration-300" :style="{ background: token.colorBgContainer }">
                <POSHeader 
                    v-model:searchQuery="searchQuery"
                    :active-order-id="activeOrderId"
                    :current-time="currentTime"
                    :occupied-tables="occupiedTables"
                    :table-id="table_id"
                    @selectTable="selectTable"
                    @showPending="showPendingModal = true"
                />
            </a-layout-header>

            <a-layout class="overflow-hidden bg-transparent">
                <!-- CATEGORY SIDEBAR -->
                <a-layout-sider width="100" class="shadow-xl z-40 transition-all duration-300" :style="{ background: token.colorBgContainer }">
                    <POSSidebar 
                        :categories="categories" 
                        :selected-category="selectedCategory"
                        @selectCategory="val => selectedCategory = val"
                    />
                </a-layout-sider>

                <!-- MAIN CONTENT AREA -->
                <a-layout-content class="flex overflow-hidden relative bg-transparent">
                    <!-- PRODUCT GRID AREA -->
                    <div class="flex-1 overflow-hidden relative">
                        <POSProductGrid 
                            :products="filteredProducts"
                            @addToCart="addToCart"
                        />
                    </div>

                    <!-- CART & CHECKOUT SIDEBAR -->
                    <div class="w-[420px] h-full shadow-[-10px_0_30px_rgba(0,0,0,0.02)] z-30 transition-all duration-500">
                        <POSCart 
                            v-model:orderType="order_type"
                            v-model:tableId="table_id"
                            v-model:paymentMethod="payment_method"
                            :cart="cart"
                            :tables="tables"
                            :subtotal="subtotal"
                            :total="total"
                            :processing="processing"
                            :active-order-id="activeOrderId"
                            @reset="resetPOS"
                            @updateQty="updateQty"
                            @changeStatus="changeItemStatus"
                            @checkout="checkout"
                        />
                    </div>
                </a-layout-content>
            </a-layout>

            <!-- PENDING ORDERS MODAL -->
            <a-modal 
                v-model:open="showPendingModal" 
                :title="t('cafe.orders')" 
                width="1000px" 
                centered 
                :footer="null"
                class="premium-modal"
                :bodyStyle="{ padding: '0' }"
            >
                <div class="p-6 bg-slate-50/50 dark:bg-antdark/50 backdrop-blur-xl">
                    <a-table 
                        :data-source="pendingOrders" 
                        :pagination="{ pageSize: 6, showSizeChanger: false }" 
                        size="middle"
                        class="premium-table"
                    >
                        <a-table-column title="Order Ref" key="order" :width="120">
                            <template #default="{ record }">
                                <div class="flex flex-col">
                                    <span class="text-xs font-black text-slate-400 uppercase tracking-widest">ID</span>
                                    <a-typography-text strong class="text-lg" :style="{ color: token.colorPrimary }">#{{ record.id }}</a-typography-text>
                                </div>
                            </template>
                        </a-table-column>
                        
                        <a-table-column title="Location" key="location" :width="180">
                            <template #default="{ record }">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full flex items-center justify-center bg-white dark:bg-slate-800 shadow-sm">
                                        <i :class="['fa-solid text-xs', record.table ? 'fa-chair' : 'fa-bag-shopping']" :style="{ color: record.table ? token.colorError : token.colorPrimary }"></i>
                                    </div>
                                    <span class="font-black text-sm uppercase tracking-tight">
                                        {{ record.table?.table_number ? 'Table ' + record.table.table_number : 'Take Away' }}
                                    </span>
                                </div>
                            </template>
                        </a-table-column>

                        <a-table-column title="Items Progress" key="progress">
                            <template #default="{ record }">
                                <div class="flex flex-wrap gap-2">
                                    <a-tag 
                                        v-for="item in record.items" 
                                        :key="item.id" 
                                        :color="getStatusColor(item.status)" 
                                        class="!rounded-full !border-none !px-3 !py-1 !flex !items-center !gap-2 !m-0"
                                    >
                                        <span class="font-black text-[10px] uppercase tracking-wider">{{ item.product.name }}</span>
                                        <span class="opacity-60 font-medium text-[9px] uppercase italic">{{ item.status }}</span>
                                    </a-tag>
                                </div>
                            </template>
                        </a-table-column>

                        <a-table-column title="Total" key="total" align="right" :width="120">
                            <template #default="{ record }">
                                <span class="font-black text-slate-900 dark:text-white">${{ record.total_amount?.toFixed(2) }}</span>
                            </template>
                        </a-table-column>

                        <a-table-column title="Action" align="right" key="action" :width="120">
                            <template #default="{ record }">
                                <a-button 
                                    type="primary" 
                                    shape="round" 
                                    class="!h-10 !px-6 !font-black !uppercase !text-[11px] !tracking-widest !shadow-lg hover:!scale-105 transition-all" 
                                    @click="selectTableById(record.table_id)"
                                >
                                    Open POS
                                </a-button>
                            </template>
                        </a-table-column>
                    </a-table>
                </div>
            </a-modal>
        </a-layout>
    </a-config-provider>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap');

:deep(.premium-modal .ant-modal-content) {
    @apply !rounded-[32px] !overflow-hidden !border !border-white/20 !shadow-2xl;
}

:deep(.premium-modal .ant-modal-header) {
    @apply !border-none !p-6 !pb-2 !bg-transparent;
}

:deep(.premium-modal .ant-modal-title) {
    @apply !text-2xl !font-black !uppercase !tracking-tighter !text-slate-900 dark:!text-white;
}

:deep(.premium-table .ant-table) {
    @apply !bg-transparent;
}

:deep(.premium-table .ant-table-thead > tr > th) {
    @apply !bg-transparent !border-b !border-slate-100 dark:!border-slate-800 !text-slate-400 !font-black !uppercase !text-[10px] !tracking-[0.2em] !py-4;
}

:deep(.premium-table .ant-table-tbody > tr > td) {
    @apply !border-b !border-slate-50 dark:!border-slate-800/50 !py-5;
}

:deep(.premium-table .ant-table-tbody > tr:hover > td) {
    @apply !bg-white/50 dark:!bg-slate-800/50;
}
</style>







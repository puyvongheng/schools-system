<script setup>
import { ref, computed, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { message, theme } from 'ant-design-vue';
import dayjs from 'dayjs';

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
    <a-layout style="height: 100vh; overflow: hidden; font-family: 'Outfit', sans-serif;">
        <!-- HEADER -->
        <a-layout-header style="height: auto; line-height: normal; padding: 0;" :style="{ background: token.colorBgContainer }">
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

        <a-layout style="overflow: hidden;">
            <!-- SIDEBAR -->
            <a-layout-sider width="100" :style="{ background: token.colorBgContainer }">
                <POSSidebar 
                    :categories="categories" 
                    :selected-category="selectedCategory"
                    @selectCategory="val => selectedCategory = val"
                />
            </a-layout-sider>

            <!-- CONTENT -->
            <a-layout-content :style="{ display: 'flex', overflow: 'hidden', background: token.colorBgLayout }">
                <POSProductGrid 
                    :products="filteredProducts"
                    @addToCart="addToCart"
                />

                <!-- CART SIDEBAR -->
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
            </a-layout-content>
        </a-layout>

        <!-- MODALS -->
        <a-modal v-model:open="showPendingModal" :title="t('cafe.orders')" width="900px" centered :footer="null">
            <a-table :data-source="pendingOrders" :pagination="{ pageSize: 5 }" size="middle">
                <a-table-column title="Order" key="order">
                    <template #default="{ record }">
                        <a-typography-text strong :style="{ color: token.colorPrimary }">#{{ record.id }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Location" key="location">
                    <template #default="{ record }">
                        <a-typography-text strong>{{ record.table?.table_number ? 'Table ' + record.table.table_number : 'Take Away' }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Progress" key="progress">
                    <template #default="{ record }">
                        <a-space wrap :size="[4, 4]">
                            <a-tag v-for="item in record.items" :key="item.id" :color="getStatusColor(item.status)" style="border-radius: 20px; border: none; font-weight: 900; font-size: 8px; text-transform: uppercase;">
                                {{ item.product.name }} : {{ item.status }}
                            </a-tag>
                        </a-space>
                    </template>
                </a-table-column>
                <a-table-column title="Action" align="right" key="action">
                    <template #default="{ record }">
                        <a-button type="primary" shape="round" size="small" @click="selectTableById(record.table_id)">Open</a-button>
                    </template>
                </a-table-column>
            </a-table>
        </a-modal>
    </a-layout>
</template>

<style>
@import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;700;900&display=swap');
</style>

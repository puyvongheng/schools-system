<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { 
    SearchOutlined, ShoppingCartOutlined, DeleteOutlined, 
    PlusOutlined, MinusOutlined, UserOutlined, 
    CreditCardOutlined, CheckCircleOutlined, PrinterOutlined,
    CloseOutlined, CalculatorOutlined, DollarOutlined,
    AppstoreOutlined, FireOutlined, TagOutlined, HistoryOutlined,
    ShopOutlined, CoffeeOutlined, GlobalOutlined, CarOutlined
} from '@ant-design/icons-vue';
import { router } from '@inertiajs/vue3';
import { message, Modal } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import axios from 'axios';

const props = defineProps({
    products: Array,
    categories: Array,
    shop_id: [Number, String]
});

const { t } = useI18n();

// --- State ---
const searchQuery = ref('');
const selectedCategory = ref(null);
const cart = ref([]);
const isSubmitting = ref(false);

// Payment & Logic State
const showPaymentModal = ref(false);
const showInvoiceModal = ref(false);
const lastOrder = ref(null);
const receivedAmount = ref(0);
const discount = ref(0);
const taxRate = ref(0);
const paymentMethod = ref('Cash');
const statusType = ref('now'); 
const showOrdersModal = ref(false);
const ordersList = ref({ data: [] });
const isFetchingOrders = ref(false);
const stats = ref({ total_sales: 0, pending_count: 0, total_orders: 0 });
const orderFilters = reactive({
    search: '',
    status: null,
    page: 1
});

// Business Modes
const businessMode = ref('retail'); // 'retail', 'restaurant', 'online'
const serviceType = ref('retail');
const tableNumber = ref('');
const trackingNumber = ref('');

// Variant Selection
const showVariantModal = ref(false);
const selectedProductForVariants = ref(null);

// --- Responsive State ---
const isMobile = ref(false);
const showCartDrawer = ref(false);

const updateBreakpoint = () => {
    isMobile.value = window.innerWidth < 1024;
};

onMounted(() => {
    updateBreakpoint();
    window.addEventListener('resize', updateBreakpoint);
});


// --- Computed ---
const filteredProducts = computed(() => {
    return props.products.filter(p => {
        const matchesSearch = p.name.toLowerCase().includes(searchQuery.value.toLowerCase());
        const matchesCategory = !selectedCategory.value || p.category_id === selectedCategory.value;
        return matchesSearch && matchesCategory;
    });
});

const subtotal = computed(() => cart.value.reduce((sum, item) => sum + (item.price * item.qty), 0));
const taxAmount = computed(() => (subtotal.value - discount.value) * (taxRate.value / 100));
const cartTotal = computed(() => (subtotal.value - discount.value) + taxAmount.value);
const changeAmount = computed(() => Math.max(0, receivedAmount.value - cartTotal.value));

// --- Methods ---
const addToCart = (product) => {
    if (!product.variants || product.variants.length === 0) {
        message.warning(t('msg_product_no_variants'));
        return;
    }

    if (product.variants.length > 1) {
        selectedProductForVariants.value = product;
        showVariantModal.value = true;
        return;
    }

    // Single variant product
    addVariantToCart(product, product.variants[0]);
};

const addVariantToCart = (product, variant) => {
    if (!variant || variant.stock <= 0) {
        message.warning(t('msg_out_of_stock'));
        return;
    }

    const existing = cart.value.find(item => item.variant_id === variant.id);
    if (existing) {
        existing.qty++;
    } else {
        cart.value.push({
            product_id: product.id,
            variant_id: variant.id,
            name: product.name,
            variant_name: getVariantName(variant),
            price: variant.price || product.price,
            qty: 1,
            image: variant.image || product.image
        });
    }
    showVariantModal.value = false;
};

const getVariantName = (v) => {
    if (!v.attribute_values || v.attribute_values.length === 0) return t('standard');
    return v.attribute_values.map(av => av.value).join(' / ');
};

const updateQty = (index, delta) => {
    cart.value[index].qty += delta;
    if (cart.value[index].qty <= 0) cart.value.splice(index, 1);
};

const removeFromCart = (index) => cart.value.splice(index, 1);

const clearCart = () => {
    Modal.confirm({
        title: t('clear_confirm_title'),
        content: t('clear_confirm_content'),
        okText: t('confirm_clear'),
        okButtonProps: { danger: true, type: 'primary', shape: 'round' },
        cancelButtonProps: { shape: 'round' },
        onOk() { cart.value = []; }
    });
};

const openPayment = () => {
    if (cart.value.length === 0) return;
    receivedAmount.value = 0;
    statusType.value = 'now';
    showCartDrawer.value = false; // Close drawer on mobile
    showPaymentModal.value = true;
};

const submitOrder = async () => {
    if (statusType.value === 'now' && paymentMethod.value === 'Cash' && receivedAmount.value < cartTotal.value) {
        message.error(t('msg_received_amt_low'));
        return;
    }
    
    isSubmitting.value = true;
    try {
        const payload = {
            items: cart.value,
            subtotal: subtotal.value,
            discount: discount.value,
            tax: taxAmount.value,
            total: cartTotal.value,
            payment_method: paymentMethod.value,
            received_amount: statusType.value === 'now' ? receivedAmount.value : 0,
            status_type: statusType.value,
            service_type: serviceType.value,
            table_number: tableNumber.value,
            tracking_number: trackingNumber.value
        };
        
        const response = await axios.post(route('admin.pos.store'), payload);
        if (response.data.success) {
            lastOrder.value = response.data.order;
            showPaymentModal.value = false;
            showInvoiceModal.value = true;
            cart.value = [];
            message.success(response.data.message);
        }
    } catch (err) {
        const errorMsg = err.response?.data?.message || 'Order failed. Please check your connection or system logs.';
        message.error(errorMsg);
    } finally {
        isSubmitting.value = false;
    }
};

const printInvoice = () => {
    const printContent = document.getElementById('receipt-print');
    const WinPrint = window.open('', '', 'width=900,height=650');
    WinPrint.document.write('<html><head><title>POS Receipt</title>');
    WinPrint.document.write('<style>body{font-family: Arial, sans-serif; padding: 20px;} table{width:100%; border-collapse: collapse;} th,td{border-bottom: 1px solid #ddd; padding: 8px; text-align: left;}</style>');
    WinPrint.document.write('</head><body>' + printContent.innerHTML + '</body></html>');
    WinPrint.document.close();
    WinPrint.focus();
    WinPrint.print();
};

const fetchOrders = async (page = 1) => {
    isFetchingOrders.value = true;
    orderFilters.page = page;
    try {
        const response = await axios.get(route('admin.pos.orders'), {
            params: {
                search: orderFilters.search,
                status: orderFilters.status,
                page: page
            }
        });
        ordersList.value = response.data;
        showOrdersModal.value = true;
    } catch (err) {
        message.error(t('msg_failed_to_load_orders'));
    } finally {
        isFetchingOrders.value = false;
    }
};

const fetchStats = async () => {
    try {
        const response = await axios.get(route('admin.pos.stats'));
        stats.value = response.data;
    } catch (err) {
        console.error('Failed to fetch stats');
    }
};

onMounted(() => {
    fetchStats();
    // Refresh stats every 5 minutes
    setInterval(fetchStats, 300000);
});

const getStatusColor = (statusId) => {
    const colors = {
        1: 'orange', // Unpaid
        2: 'processing',  // Paid/Processing
        3: 'cyan',   // Ready/Packing
        4: 'purple', // Shipped
        5: 'success',   // Completed
        default: 'default'
    };
    return colors[statusId] || colors.default;
};

const getDynamicStatusLabel = (record) => {
    const type = record.service_type || 'retail';
    const status = record.order_status_id;
    
    if (type === 'restaurant') {
        if (status === 1) return t('unpaid');
        if (status === 2) return t('kitchen_label');
        if (status === 3) return t('ready_label');
        if (status === 5) return t('serve_label');
    } else if (type === 'online') {
        if (status === 1) return t('unpaid');
        if (status === 2) return t('packing_label');
        if (status === 4) return t('shipping_label');
        if (status === 5) return t('received_label');
    } else { // retail
        if (status === 1) return t('unpaid');
        if (status === 2) return t('paid_label');
        if (status === 5) return t('finish_label');
    }
    return record.order_status?.label || t('unknown');
};

const getDynamicButton = (record) => {
    const type = record.service_type || 'retail';
    const status = record.order_status_id;

    if (status === 1) return { label: `${t('pay_label')} (Pay)`, next: 2, type: 'primary', danger: false };
    
    if (type === 'restaurant') {
        if (status === 2) return { label: `${t('done_label')} (Done)`, next: 3, type: 'primary' };
        if (status === 3) return { label: `${t('serve_label')} (Serve)`, next: 5, type: 'primary' };
    } else if (type === 'online') {
        if (status === 2) return { label: `${t('ship_label')} (Ship)`, next: 4, type: 'primary' };
        if (status === 4) return { label: `${t('received_label')} (Received)`, next: 5, type: 'primary' };
    } else { // retail
        if (status === 2) return { label: `${t('finish_label')} (Finish)`, next: 5, type: 'primary' };
    }
    return null;
};

const getFilterLabel = (statusId) => {
    if (statusId === 1) return businessMode.value === 'restaurant' ? `${t('unpaid')} (QUEUE)` : `${t('unpaid')} (UNPAID)`;
    if (statusId === 2) {
        if (businessMode.value === 'restaurant') return `${t('kitchen_label')} (KITCHEN)`;
        if (businessMode.value === 'online') return `${t('packing_label')} (PACKING)`;
        return `${t('processing_label')} (PROCESSING)`;
    }
    if (statusId === 3) return businessMode.value === 'restaurant' ? `${t('ready_label')} (READY)` : `${t('ready_label')} (READY)`;
    if (statusId === 4) return `${t('shipping_label')} (SHIPPING)`;
    if (statusId === 5) return businessMode.value === 'restaurant' ? `${t('serve_label')} (SERVED)` : `${t('done_label')} (DONE)`;
    return `${t('all')} (ALL)`;
};

const selectOrderForPayment = (order) => {
    lastOrder.value = order;
    showOrdersModal.value = false;
    showInvoiceModal.value = true;
};

const updateStatus = async (orderId, nextStatus) => {
    try {
        const response = await axios.post(route('admin.pos.orders.status', orderId), {
            status_id: nextStatus
        });
        if (response.data.success) {
            message.success(t('msg_update_success'));
            fetchOrders(orderFilters.page);
            fetchStats();
        }
    } catch (err) {
        message.error(t('msg_update_failed'));
    }
};
</script>

<template>
    <AuthenticatedLayout :header-title="t('pos_experience')" :nav_top_phone="false" :nav_top_desktop="false" :show_sider_desktop="false" :show_sider_phone="false" >
        <a-layout 
            style="height: calc(100vh - 64px); padding: 16px; gap: 16px; background: transparent;" 

            :style="isMobile ? 'flex-direction: column; height: auto; overflow-y: auto;' : 'flex-direction: row;'"
        >
            <a-layout-content style="background: transparent; padding: 0; flex: 1;">
                <a-space direction="vertical" size="middle" style="display: flex; height: 100%;">
                    <!-- Top Toolbar -->
                    <a-card style="border-radius: 12px; overflow: hidden;" :bodyStyle="{ padding: '16px' }">
                        <a-space direction="vertical" size="middle" style="display: flex">
                            <a-row :gutter="[12, 12]" align="middle">
                                <a-col :xs="24" :md="12">
                                    <a-input 
                                        v-model:value="searchQuery" 
                                        :placeholder="t('search_products')" 
                                        size="large"
                                        style="border-radius: 8px;"
                                        allow-clear
                                    >
                                        <template #prefix><SearchOutlined /></template>
                                    </a-input>
                                </a-col>
                                <a-col :xs="24" :md="12" style="text-align: right;">
                                    <a-space wrap>
                                        <a-dropdown>
                                            <a-button size="large" style="border-radius: 8px;">
                                                <a-space>
                                                    <ShopOutlined v-if="businessMode === 'retail'" />
                                                    <CoffeeOutlined v-else-if="businessMode === 'restaurant'" />
                                                    <GlobalOutlined v-else />
                                                    {{ businessMode.toUpperCase() }}
                                                </a-space>
                                            </a-button>
                                            <template #overlay>
                                                <a-menu @click="({key}) => { businessMode = key; serviceType = key; }">
                                                    <a-menu-item key="retail"><ShopOutlined /> {{ t('retail_store') }}</a-menu-item>
                                                    <a-menu-item key="restaurant"><CoffeeOutlined /> {{ t('food_cafe') }}</a-menu-item>
                                                    <a-menu-item key="online"><GlobalOutlined /> {{ t('online_shop_label') }}</a-menu-item>
                                                </a-menu>
                                            </template>
                                        </a-dropdown>
                                        <a-button type="primary" size="large" @click="fetchOrders" :loading="isFetchingOrders" style="border-radius: 8px;">
                                            <template #icon><HistoryOutlined /></template>
                                            {{ t('orders') }}
                                        </a-button>
                                    </a-space>
                                </a-col>
                            </a-row>
                            <div style="display: flex; overflow-x: auto; gap: 8px; padding-bottom: 4px;">
                                <a-radio-group v-model:value="selectedCategory" button-style="solid">
                                    <a-radio-button :value="null">{{ t('all_items') }}</a-radio-button>
                                    <a-radio-button v-for="cat in categories" :key="cat.id" :value="cat.id">
                                        {{ cat.name }}
                                    </a-radio-button>
                                </a-radio-group>
                            </div>
                        </a-space>
                    </a-card>

                    <a-row :gutter="[16, 16]">
                        <a-col :xs="24" :sm="8">
                            <a-card style="border-radius: 12px;" shadow="none">
                                <a-statistic 
                                    :title="businessMode === 'restaurant' ? t('total_sales') : t('total_sales')" 
                                    :value="stats.total_sales" 
                                    prefix="$" 
                                    :value-style="{ color: 'var(--ant-primary-color)', fontWeight: 'bold' }" 
                                >
                                    <template #prefix><DollarOutlined /></template>
                                </a-statistic>
                            </a-card>
                        </a-col>
                        <a-col :xs="24" :sm="8">
                            <a-card style="border-radius: 12px;">
                                <a-statistic 
                                    :title="businessMode === 'restaurant' ? t('unpaid_tables_label') : t('unpaid')" 
                                    :value="stats.pending_count" 
                                    :value-style="{ color: '#faad14', fontWeight: 'bold' }" 
                                >
                                    <template #prefix><HistoryOutlined /></template>
                                </a-statistic>
                            </a-card>
                        </a-col>
                        <a-col :xs="24" :sm="8">
                            <a-card style="border-radius: 12px;">
                                <a-statistic 
                                    :title="businessMode === 'restaurant' ? t('total_orders_label') : t('total_orders_label')" 
                                    :value="stats.total_orders" 
                                    :value-style="{ color: '#1890ff', fontWeight: 'bold' }" 
                                >
                                    <template #prefix><AppstoreOutlined /></template>
                                </a-statistic>
                            </a-card>
                        </a-col>
                    </a-row>

                    <div style="flex: 1; overflow-y: auto; padding-right: 8px;">
                        <a-row :gutter="[16, 16]">
                            <a-col 
                                v-for="p in filteredProducts" 
                                :key="p.id"
                                :xs="12" :sm="8" :md="6" :lg="4" :xl="3" :xxl="2"
                            >
                                <a-card 
                                    hoverable
                                    @click="addToCart(p)"
                                    style="border-radius: 12px; overflow: hidden;"
                                    :bodyStyle="{ padding: '12px' }"
                                >
                                    <template #cover>
                                        <div style="aspect-ratio: 1/1; position: relative; overflow: hidden;">
                                            <a-image 
                                                :src="p.image ? `/storage/${p.image}` : '/no-img.png'" 
                                                style="width: 100%; height: 100%; object-fit: cover;" 
                                                :preview="false" 
                                            />
                                            <div style="position: absolute; top: 8px; right: 8px;">
                                                <a-tag color="blue" style="margin: 0; font-weight: bold; border-radius: 4px;">
                                                    ${{ p.price }}
                                                </a-tag>
                                            </div>
                                        </div>
                                    </template>

                                    <a-space direction="vertical" size="small" style="width: 100%;">
                                        <a-typography-text type="secondary" style="font-size: 10px; text-transform: uppercase;">
                                            {{ p.category?.name || 'GENERIC' }}
                                        </a-typography-text>
                                        <a-typography-text strong :ellipsis="{ tooltip: p.name }" style="margin: 0; display: block;">
                                            {{ p.name }}
                                        </a-typography-text>
                                        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid rgba(0,0,0,0.05); padding-top: 8px; margin-top: 4px;">
                                            <a-typography-text style="font-size: 11px;" :type="p.variants[0]?.stock <= 10 ? 'warning' : 'secondary'">
                                                {{ t('in_stock_count', { n: p.variants[0]?.stock }) }}
                                            </a-typography-text>
                                            <PlusOutlined style="font-size: 12px; color: var(--ant-primary-color);" />
                                        </div>
                                    </a-space>
                                </a-card>
                            </a-col>
                        </a-row>
                    </div>
                </a-space>
            </a-layout-content>

            <!-- Cart Panel -->
            <!-- Desktop Sider -->
            <a-layout-sider v-if="!isMobile" width="400" style="background: transparent;">
                <div class="cart-container-inner">
                    <a-card style="height: 100%; border-radius: 12px; overflow: hidden;" :bodyStyle="{ height: '100%', display: 'flex', flexDirection: 'column', padding: '0' }">
                        <div style="padding: 16px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(0,0,0,0.05);">
                            <a-typography-title :level="4" style="margin: 0;"><ShoppingCartOutlined /> {{ t('cart_label') }}</a-typography-title>
                            <a-button type="text" shape="circle" danger @click="clearCart" :disabled="cart.length === 0">
                                <template #icon><DeleteOutlined /></template>
                            </a-button>
                        </div>
                        <div style="flex: 1; overflow-y: auto; padding: 12px;">
                            <a-list v-if="cart.length > 0" :data-source="cart" :split="false">
                                <template #renderItem="{ item, index }">
                                    <a-list-item style="padding: 4px 0;">
                                        <a-card size="small" style="width: 100%; border-radius: 8px;">
                                            <div style="display: flex; gap: 8px;">
                                                <a-image :src="item.image ? `/storage/${item.image}` : '/no-img.png'" :width="48" :height="48" style="border-radius: 4px;" :preview="false" />
                                                <div style="flex: 1;">
                                                    <div style="display: flex; justify-content: space-between;">
                                                        <a-typography-text strong style="font-size: 13px;">{{ item.name }}</a-typography-text>
                                                        <a-typography-text strong>${{ (item.price * item.qty).toFixed(2) }}</a-typography-text>
                                                    </div>
                                                    <a-typography-text type="secondary" style="font-size: 11px; display: block;">{{ item.variant_name }}</a-typography-text>
                                                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 4px;">
                                                        <a-space size="small">
                                                            <a-button size="small" shape="circle" @click="updateQty(index, -1)"><MinusOutlined /></a-button>
                                                            <a-typography-text strong>{{ item.qty }}</a-typography-text>
                                                            <a-button size="small" shape="circle" @click="updateQty(index, 1)"><PlusOutlined /></a-button>
                                                        </a-space>
                                                        <a-button type="text" danger size="small" @click="removeFromCart(index)"><DeleteOutlined /></a-button>
                                                    </div>
                                                </div>
                                            </div>
                                        </a-card>
                                    </a-list-item>
                                </template>
                            </a-list>
                            <a-empty v-else style="margin-top: 40px;" />
                        </div>
                        <div style="padding: 16px; border-top: 1px solid rgba(0,0,0,0.05);">
                            <a-space direction="vertical" size="small" style="display: flex">
                                <div style="display: flex; justify-content: space-between;">
                                    <a-typography-text type="secondary">{{ t('subtotal_label') }}</a-typography-text>
                                    <a-typography-text>${{ subtotal.toFixed(2) }}</a-typography-text>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <a-typography-text type="secondary">{{ t('discount_label') }}</a-typography-text>
                                    <a-input-number v-model:value="discount" :min="0" size="small" prefix="$" style="width: 100px;" />
                                </div>
                                <a-divider style="margin: 8px 0;" />
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <a-typography-title :level="3" style="margin: 0;">{{ t('total') }}</a-typography-title>
                                    <a-typography-title :level="3" style="margin: 0; color: var(--ant-primary-color);">${{ cartTotal.toFixed(2) }}</a-typography-title>
                                </div>
                                <a-button type="primary" block size="large" style="height: 50px; border-radius: 8px; margin-top: 8px;" @click="openPayment" :disabled="cart.length === 0">
                                    <template #icon><CreditCardOutlined /></template> {{ t('checkout_label') }}
                                </a-button>
                            </a-space>
                        </div>
                    </a-card>
                </div>
            </a-layout-sider>

            <!-- Mobile Drawer -->
            <a-drawer v-else v-model:visible="showCartDrawer" placement="right" :width="280" :closable="true" :title="t('order_details_label')">
                <div style="height: 100%; display: flex; flex-direction: column;">
                    <div style="flex: 1; overflow-y: auto; padding-bottom: 20px;">
                        <a-list v-if="cart.length > 0" :data-source="cart" :split="false">
                            <template #renderItem="{ item, index }">
                                <a-card size="small" style="margin-bottom: 8px; border-radius: 8px;">
                                    <div style="display: flex; gap: 8px;">
                                        <div style="flex: 1;">
                                            <a-typography-text strong style="font-size: 13px;">{{ item.name }}</a-typography-text>
                                            <div style="display: flex; justify-content: space-between; margin-top: 4px;">
                                                <a-space size="small">
                                                    <a-button size="small" shape="circle" @click="updateQty(index, -1)"><MinusOutlined /></a-button>
                                                    <a-typography-text strong>{{ item.qty }}</a-typography-text>
                                                    <a-button size="small" shape="circle" @click="updateQty(index, 1)"><PlusOutlined /></a-button>
                                                </a-space>
                                                <a-typography-text strong>${{ (item.price * item.qty).toFixed(2) }}</a-typography-text>
                                            </div>
                                        </div>
                                    </div>
                                </a-card>
                            </template>
                        </a-list>
                        <a-empty v-else />
                    </div>
                    <div style="padding-top: 16px; border-top: 1px solid rgba(0,0,0,0.05);">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <a-typography-text type="secondary">{{ t('total') }}</a-typography-text>
                            <a-typography-text strong style="font-size: 18px; color: var(--ant-primary-color);">${{ cartTotal.toFixed(2) }}</a-typography-text>
                        </div>
                        <a-button type="primary" block size="large" @click="openPayment" :disabled="cart.length === 0">
                            {{ t('checkout_label') }}
                        </a-button>
                    </div>
                </div>
            </a-drawer>

            <!-- Mobile Cart FAB -->
            <div v-if="isMobile" style="position: fixed; bottom: 80px; right: 20px; z-index: 1000;">
                <a-badge :count="cart.reduce((s, i) => s + i.qty, 0)">
                    <a-button type="primary" shape="circle" size="large" style="width: 56px; height: 56px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);" @click="showCartDrawer = true">
                        <template #icon><ShoppingCartOutlined style="font-size: 24px;" /></template>
                    </a-button>
                </a-badge>
            </div>
        </a-layout>

        <!-- Modern Payment Modal -->
        <a-modal 
            v-model:visible="showPaymentModal" 
            :footer="null"
            width="600px"
            centered
            :closable="false"
        >
            <div style="padding: 24px;">
                <a-row justify="space-between" align="middle" style="margin-bottom: 24px;">
                    <a-typography-title :level="3" style="margin: 0;">{{ t('checkout_label') }}</a-typography-title>
                    <a-button type="text" shape="circle" @click="showPaymentModal = false">
                        <template #icon><CloseOutlined /></template>
                    </a-button>
                </a-row>

                <!-- Service Type Toggle -->
                <div style="display: flex; gap: 8px; margin-bottom: 24px;">
                    <a-button 
                        v-for="s in [
                            {id:'retail', label: t('retail_store'), icon: ShopOutlined},
                            {id:'restaurant', label: t('food_cafe'), icon: CoffeeOutlined},
                            {id:'online', label: t('online_shop_label'), icon: CarOutlined}
                        ]"
                        :key="s.id"
                        block
                        :type="serviceType === s.id ? 'primary' : 'default'"
                        @click="serviceType = s.id"
                        style="height: 60px; border-radius: 8px;"
                    >
                        <a-space direction="vertical" size="0" style="display: flex; align-items: center;">
                            <component :is="s.icon" />
                            <div style="font-size: 11px; font-weight: bold;">{{ s.label }}</div>
                        </a-space>
                    </a-button>
                </div>

                <!-- Contextual Inputs -->
                <div v-if="serviceType === 'restaurant'" style="margin-bottom: 24px;">
                    <a-input v-model:value="tableNumber" :placeholder="t('enter_table_num')" size="large" style="border-radius: 12px;">
                        <template #prefix><CoffeeOutlined /></template>
                    </a-input>
                </div>
                <div v-if="serviceType === 'online'" style="margin-bottom: 24px;">
                    <a-input v-model:value="trackingNumber" :placeholder="t('enter_tracking_num')" size="large" style="border-radius: 12px;">
                        <template #prefix><CarOutlined /></template>
                    </a-input>
                </div>

                <!-- Pay Now / Later Toggle -->
                <div style="display: flex; gap: 8px; margin-bottom: 24px;">
                    <a-button 
                        v-for="mode in [{id:'now', label: t('pay_now_btn'), icon: DollarOutlined}, {id:'later', label: t('pay_later_btn'), icon: CalculatorOutlined}]" 
                        :key="mode.id"
                        block
                        style="height: auto; padding: 16px; border-radius: 12px;"
                        :type="statusType === mode.id ? 'primary' : 'default'"
                        @click="statusType = mode.id"
                    >
                        <a-space direction="vertical" align="center" size="small">
                            <component :is="mode.icon" style="font-size: 20px;" />
                            <a-typography-text strong style="font-size: 11px;">{{ mode.label }}</a-typography-text>
                        </a-space>
                    </a-button>
                </div>

                <a-card :bodyStyle="{ textAlign: 'center', padding: '24px' }" style="margin-bottom: 24px; border-radius: 12px;">
                    <a-typography-text type="secondary" strong style="font-size: 10px; letter-spacing: 1px;">{{ t('amount_due_label') }}</a-typography-text>
                    <a-typography-title :level="1" style="margin: 0; font-size: 42px; color: var(--ant-primary-color);">${{ cartTotal.toFixed(2) }}</a-typography-title>
                </a-card>

                <div v-if="statusType === 'now'">
                    <div style="margin-bottom: 16px;">
                        <a-typography-text strong style="font-size: 10px; color: #8c8c8c; letter-spacing: 1px;">{{ t('cash_received_label') }}</a-typography-text>
                        <a-input-number 
                            v-model:value="receivedAmount" 
                            style="width: 100%; border-radius: 12px; margin-top: 8px;" 
                            prefix="$"
                            size="large"
                            autofocus
                        />
                    </div>

                    <a-row :gutter="[12, 12]" style="margin-bottom: 24px;">
                        <a-col v-for="amt in [10, 20, 50, 100]" :key="amt" :span="6">
                            <a-button @click="receivedAmount = amt" block shape="round" style="font-weight: bold;">${{ amt }}</a-button>
                        </a-col>
                    </a-row>

                    <a-alert 
                        type="info" 
                        show-icon 
                        style="margin-bottom: 24px; border-radius: 8px;"
                    >
                        <template #message>
                            <div style="display: flex; justify-content: space-between; width: 100%; align-items: center;">
                                <a-typography-text strong>{{ t('change_due_label') }}</a-typography-text>
                                <a-typography-title :level="3" style="margin: 0;">${{ changeAmount.toFixed(2) }}</a-typography-title>
                            </div>
                        </template>
                    </a-alert>

                    <a-space style="display: flex; width: 100%; margin-bottom: 24px;" size="middle">
                        <a-button 
                            v-for="m in ['Cash', 'Transfer']" :key="m"
                            style="flex: 1; height: 48px; font-weight: bold; border-radius: 8px;"
                            :type="paymentMethod === m ? 'primary' : 'default'"
                            @click="paymentMethod = m"
                        >
                            {{ m.toUpperCase() }}
                        </a-button>
                    </a-space>
                </div>

                <a-alert 
                    v-else 
                    type="warning" 
                    show-icon 
                    :message="t('deferred_payment')"
                    :description="t('deferred_payment_desc')"
                    style="margin-bottom: 24px; padding: 20px; border-radius: 8px;"
                />

                <a-button 
                    type="primary" 
                    block 
                    size="large"
                    shape="round"
                    style="height: 64px; font-size: 18px; font-weight: bold; box-shadow: 0 4px 12px rgba(24, 144, 255, 0.3);"
                    :danger="statusType === 'later'"
                    :loading="isSubmitting"
                    @click="submitOrder"
                >
                    {{ statusType === 'now' ? t('completed_and_print') : t('save_for_later') }}
                </a-button>
            </div>
        </a-modal>

        <!-- Invoice Preview Modal -->
        <a-modal v-model:visible="showInvoiceModal" width="500px" :footer="null" centered class="invoice-modal-antd">
             <a-result
                status="success"
                :title="t('grand_success_label')"
                :sub-title="t('msg_order_processed')"
             >
                <template #extra>
                    <div id="receipt-print" class="hidden-print">
                        <div class="receipt-style">
                            <a-typography-title :level="2" class="receipt-header">{{ t('receipt_label') }}</a-typography-title>
                            <a-typography-text type="secondary" class="receipt-id">{{ t('id') }}: {{ lastOrder?.orderNumber }}</a-typography-text>
                            <a-divider dashed class="receipt-divider" />
                            <table class="receipt-table">
                                <tr v-for="item in lastOrder?.items" :key="item.id">
                                    <td class="receipt-item-name">
                                        <a-typography-text>{{ item.product_variant?.product?.name }} x {{ item.quantity }}</a-typography-text>
                                    </td>
                                    <td class="receipt-item-price">
                                        <a-typography-text strong>${{ (item.price * item.quantity).toFixed(2) }}</a-typography-text>
                                    </td>
                                </tr>
                            </table>
                            <a-divider dashed class="receipt-divider" />
                            <div class="receipt-footer-total">
                                <a-typography-title :level="4">{{ t('total') }}: ${{ lastOrder?.total }}</a-typography-title>
                            </div>
                        </div>
                    </div>
                    <a-space direction="vertical" block size="middle">
                        <a-button type="primary" size="large" block shape="round" @click="printInvoice">
                            <template #icon><PrinterOutlined /></template>
                            {{ t('print_receipt') }}
                        </a-button>
                        <a-button size="large" block shape="round" @click="showInvoiceModal = false">{{ t('continue_selling') }}</a-button>
                    </a-space>
                </template>
             </a-result>
        </a-modal>

        <!-- Orders List Modal -->
        <a-modal 
            v-model:visible="showOrdersModal" 
            :title="t('order_history_label')" 
            width="1000px" 
            :footer="null"
            centered
        >
            <div style="margin-bottom: 20px;">
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-input 
                            v-model:value="orderFilters.search" 
                            :placeholder="t('search_by_order_num')" 
                            allow-clear
                            @change="fetchOrders(1)"
                        >
                            <template #prefix><SearchOutlined /></template>
                        </a-input>
                    </a-col>
                    <a-col :span="24">
                        <a-radio-group v-model:value="orderFilters.status" button-style="solid" @change="fetchOrders(1)" style="width: 100%; display: flex;">
                            <a-radio-button :value="null" style="flex: 1; text-align: center;">{{ getFilterLabel(null) }}</a-radio-button>
                            <a-radio-button :value="1" style="flex: 1; text-align: center;">{{ getFilterLabel(1) }}</a-radio-button>
                            <a-radio-button :value="2" style="flex: 1; text-align: center;">{{ getFilterLabel(2) }}</a-radio-button>
                            <a-radio-button :value="3" v-if="businessMode === 'restaurant'" style="flex: 1; text-align: center;">{{ getFilterLabel(3) }}</a-radio-button>
                            <a-radio-button :value="4" v-if="businessMode === 'online'" style="flex: 1; text-align: center;">{{ getFilterLabel(4) }}</a-radio-button>
                            <a-radio-button :value="5" style="flex: 1; text-align: center;">{{ getFilterLabel(5) }}</a-radio-button>
                        </a-radio-group>
                    </a-col>
                </a-row>
            </div>

            <a-table 
                :data-source="ordersList.data" 
                :columns="[
                    { title: t('order_id_label'), key: 'orderNumber', width: 200 },
                    { title: `${t('total')} (Total)`, key: 'total', customRender: ({record}) => `$${record.total}` },
                    { title: `${t('status')} (Status)`, key: 'status', width: 140 },
                    { title: `${t('date')} (Date)`, key: 'date', customRender: ({record}) => new Date(record.created_at).toLocaleTimeString() },
                    { title: `${t('actions')} (Actions)`, key: 'action', width: 220 }
                ]"
                :pagination="{ 
                    current: ordersList.current_page, 
                    pageSize: ordersList.per_page, 
                    total: ordersList.total,
                    onChange: (page) => fetchOrders(page)
                }"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'orderNumber'">
                        <div style="display: flex; flex-direction: column;">
                            <a-typography-text strong>{{ record.orderNumber }}</a-typography-text>
                            <a-typography-text v-if="record.table_number" type="secondary" style="font-size: 11px;">
                                Table: {{ record.table_number }}
                            </a-typography-text>
                            <a-typography-text v-if="record.tracking_number" type="secondary" style="font-size: 11px;">
                                Track: {{ record.tracking_number }}
                            </a-typography-text>
                            <a-typography-text type="secondary" style="font-size: 9px; opacity: 0.6;">
                                Mode: {{ record.service_type || 'Retail' }}
                            </a-typography-text>
                        </div>
                    </template>
                    <template v-else-if="column.key === 'action'">
                        <a-space>
                            <a-button 
                                v-if="getDynamicButton(record)" 
                                :type="getDynamicButton(record).type" 
                                size="small" 
                                @click="updateStatus(record.id, getDynamicButton(record).next)" 
                                :danger="getDynamicButton(record).danger"
                                style="border-radius: 4px;"
                            >
                                {{ getDynamicButton(record).label }}
                            </a-button>

                            <a-button type="link" size="small" @click="selectOrderForPayment(record)">
                                មើល (View)
                            </a-button>
                        </a-space>
                    </template>
                    <template v-else-if="column.key === 'status'">
                        <a-tag :color="getStatusColor(record.order_status_id)" style="border-radius: 4px;">
                            {{ getDynamicStatusLabel(record) }}
                        </a-tag>
                    </template>
                </template>
            </a-table>
        </a-modal>
        <a-modal 
            v-model:visible="showVariantModal" 
            :title="selectedProductForVariants?.name" 
            :footer="null"
            centered
            width="500px"
        >
            <div style="padding: 10px 0;">
                <a-typography-text type="secondary">ជ្រើសរើសជម្រើសគ្រឿនផ្សំ (Select Variant):</a-typography-text>
                <div style="margin-top: 16px; display: grid; gap: 12px;">
                    <a-button 
                        v-for="variant in selectedProductForVariants?.variants" 
                        :key="variant.id"
                        @click="addVariantToCart(selectedProductForVariants, variant)"
                        style="height: auto; text-align: left; padding: 16px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center;"
                        :disabled="variant.stock <= 0"
                    >
                        <div style="display: flex; flex-direction: column;">
                            <a-typography-text strong>{{ getVariantName(variant) }}</a-typography-text>
                            <a-typography-text type="secondary" style="font-size: 12px;">Stock: {{ variant.stock }}</a-typography-text>
                        </div>
                        <a-typography-text strong style="font-size: 16px; color: var(--ant-primary-color);">${{ variant.price }}</a-typography-text>
                    </a-button>
                </div>
            </div>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Scroll Utilities */
.scroll-hide::-webkit-scrollbar { display: none; }
.scroll-hide { -ms-overflow-style: none; scrollbar-width: none; }

.scroll-custom::-webkit-scrollbar { width: 6px; }
.scroll-custom::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }

/* Printing Utilities */
.hidden-print { display: none; }

@media print {
    .hidden-print { display: block; }
}

/* Receipt Styling */
.receipt-style { text-align: center; font-family: 'Courier New', Courier, monospace; width: 300px; margin: 0 auto; }
.receipt-header { margin-bottom: 8px; border-bottom: 1px dashed #000; padding-bottom: 8px; }
.receipt-divider { border-top: 1px dashed #000; margin: 8px 0; }
.receipt-table { width: 100%; font-size: 12px; margin: 8px 0; }
.receipt-item-name { text-align: left; padding: 2px 0; }
.receipt-item-price { text-align: right; padding: 2px 0; }
.receipt-footer-total { text-align: right; font-weight: bold; border-top: 1px double #000; padding-top: 4px; }
</style>

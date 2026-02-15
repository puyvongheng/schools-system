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
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import axios from 'axios';

const props = defineProps({
    products: Array,
    categories: Array,
    shop_id: [Number, String]
});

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
        message.warning('This product has no variants available.');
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
        message.warning('Chosen option is out of stock!');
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
    if (!v.attribute_values || v.attribute_values.length === 0) return 'Standard';
    return v.attribute_values.map(av => av.value).join(' / ');
};

const updateQty = (index, delta) => {
    cart.value[index].qty += delta;
    if (cart.value[index].qty <= 0) cart.value.splice(index, 1);
};

const removeFromCart = (index) => cart.value.splice(index, 1);

const clearCart = () => {
    Modal.confirm({
        title: 'Empty Cart?',
        content: 'Clear all items from your current order?',
        okText: 'Confirm Clear',
        okButtonProps: { danger: true, type: 'primary', shape: 'round' },
        cancelButtonProps: { shape: 'round' },
        onOk() { cart.value = []; }
    });
};

const openPayment = () => {
    if (cart.value.length === 0) return;
    receivedAmount.value = 0;
    statusType.value = 'now';
    showPaymentModal.value = true;
};

const submitOrder = async () => {
    if (statusType.value === 'now' && paymentMethod.value === 'Cash' && receivedAmount.value < cartTotal.value) {
        message.error('Received amount must be at least the total price.');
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
        message.error('Failed to fetch orders');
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
        2: 'green',  // Paid/Processing
        3: 'blue',   // Ready/Packing
        4: 'purple', // Shipped
        5: 'cyan',   // Completed
        default: 'default'
    };
    return colors[statusId] || colors.default;
};

const getDynamicStatusLabel = (record) => {
    const type = record.service_type || 'retail';
    const status = record.order_status_id;
    
    // 1: Pending, 2: Paid, 3: Preparing, 4: Shipped, 5: Delivered
    if (type === 'restaurant') {
        if (status === 1) return 'មិនទាន់បង់លុយ';
        if (status === 2) return 'កំពុងចម្អិន';
        if (status === 3) return 'អាហាររួចរាល់';
        if (status === 5) return 'បានជូនភ្ញៀវ';
    } else if (type === 'online') {
        if (status === 1) return 'មិនទាន់បង់លុយ';
        if (status === 2) return 'កំពុងរៀបចំ/វេចខ្ចប់';
        if (status === 4) return 'កំពុងដឹកជញ្ជូន';
        if (status === 5) return 'បានដល់ដៃភ្ញៀវ';
    } else { // retail
        if (status === 1) return 'មិនទាន់បង់លុយ';
        if (status === 2) return 'បានបង់ប្រាក់';
        if (status === 5) return 'ចប់សព្វគ្រប់';
    }
    return record.order_status?.label || 'Unknown';
};

const getDynamicButton = (record) => {
    const type = record.service_type || 'retail';
    const status = record.order_status_id;

    if (status === 1) return { label: 'បង់លុយ (Pay)', next: 2, color: '#10b981' };
    
    if (type === 'restaurant') {
        if (status === 2) return { label: 'ធ្វើរួច (Done)', next: 3, color: '#f59e0b' };
        if (status === 3) return { label: 'ជូនភ្ញៀវ (Serve)', next: 5, color: '#3b82f6' };
    } else if (type === 'online') {
        if (status === 2) return { label: 'ផ្ញើចេញ (Ship)', next: 4, color: '#8b5cf6' };
        if (status === 4) return { label: 'ដល់ដៃ (Received)', next: 5, color: '#06b6d4' };
    } else { // retail
        if (status === 2) return { label: 'បញ្ចប់ (Finish)', next: 5, color: '#3b82f6' };
    }
    return null;
};

const getFilterLabel = (statusId) => {
    if (statusId === 1) return businessMode.value === 'restaurant' ? 'មិនទាន់បង់ (QUEUE)' : 'មិនទាន់បង់ (UNPAID)';
    if (statusId === 2) {
        if (businessMode.value === 'restaurant') return 'ក្នុងផ្ទះបាយ (KITCHEN)';
        if (businessMode.value === 'online') return 'កំពុងវេចខ្ចប់ (PACKING)';
        return 'កំពុងរៀបចំ (PROCESSING)';
    }
    if (statusId === 3) return businessMode.value === 'restaurant' ? 'រួចរាល់ (READY)' : 'រួចរាល់ (READY)';
    if (statusId === 4) return 'កំពុងដឹក (SHIPPING)';
    if (statusId === 5) return businessMode.value === 'restaurant' ? 'បានជូនភ្ញៀវ (SERVED)' : 'បានបញ្ចប់ (DONE)';
    return 'ទាំងអស់ (ALL)';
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
            message.success(response.data.message);
            fetchOrders(orderFilters.page);
            fetchStats();
        }
    } catch (err) {
        message.error('Failed to update status');
    }
};
</script>

<template>
    <AuthenticatedLayout header-title="POS Experience">
        <a-layout style="height: calc(100vh - 64px); padding: 16px; background: #f0f0f0; display: flex; gap: 16px;">
            <a-layout-content style="background: transparent; padding: 0; overflow: hidden; flex: 1;">
                <a-space direction="vertical" size="middle" style="display: flex; height: 100%;">
                    <!-- Top Toolbar -->
                    <a-card style="border: none; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border-radius: 24px; overflow: hidden;" :bodyStyle="{ padding: '24px' }">
                        <a-space direction="vertical" size="middle" style="display: flex">
                            <a-row :gutter="[16, 16]" align="middle">
                                <a-col :flex="1">
                                    <a-input 
                                        v-model:value="searchQuery" 
                                        placeholder="Search products, SKUs..." 
                                        style="height: 48px; border-radius: 12px; border: none; background: rgba(0,0,0,0.05);"
                                    >
                                        <template #prefix><SearchOutlined class="search-icon" /></template>
                                    </a-input>
                                </a-col>
                                <a-col>
                                    <a-space>
                                        <a-button type="text" style="height: 48px; width: 48px; border-radius: 12px; background: white; display: flex; align-items: center; justify-content: center;">
                                            <FireOutlined style="color: #f97316; font-size: 18px;" />
                                        </a-button>
                                        <a-dropdown>
                                            <a-button type="text" style="height: 48px; border-radius: 12px; background: white; padding: 0 16px; font-weight: bold;">
                                                <a-space>
                                                    <ShopOutlined v-if="businessMode === 'retail'" />
                                                    <CoffeeOutlined v-else-if="businessMode === 'restaurant'" />
                                                    <GlobalOutlined v-else />
                                                    {{ businessMode.toUpperCase() }}
                                                </a-space>
                                            </a-button>
                                            <template #overlay>
                                                <a-menu @click="({key}) => { businessMode = key; serviceType = key; }">
                                                    <a-menu-item key="retail"><ShopOutlined /> Retail Store (លក់ទូទៅ)</a-menu-item>
                                                    <a-menu-item key="restaurant"><CoffeeOutlined /> Food/Cafe (អាហារដ្ឋាន)</a-menu-item>
                                                    <a-menu-item key="online"><GlobalOutlined /> Online Shop (លក់អនឡាញ)</a-menu-item>
                                                </a-menu>
                                            </template>
                                        </a-dropdown>
                                        <a-button type="primary" @click="fetchOrders" :loading="isFetchingOrders" style="height: 48px; border-radius: 12px; display: flex; align-items: center; gap: 8px; font-weight: bold; background: #6b21a8; border: none;">
                                            <template #icon><HistoryOutlined /></template>
                                            ការបញ្ជាទិញ (ORDERS)
                                        </a-button>
                                    </a-space>
                                </a-col>
                            </a-row>
                            <!-- Horizontal Categories -->
                            <div style="display: flex; overflow-x: auto; gap: 8px; padding-bottom: 8px;">
                                <a-space size="small">
                                    <a-button 
                                        @click="selectedCategory = null"
                                        class="category-btn"
                                        :class="{ 'active': !selectedCategory }"
                                        shape="round"
                                        size="large"
                                    >
                                        <template #icon><TagOutlined /></template>
                                        All Items
                                    </a-button>
                                    <a-button 
                                        v-for="cat in categories" 
                                        :key="cat.id"
                                        @click="selectedCategory = cat.id"
                                        class="category-btn"
                                        :class="{ 'active': selectedCategory === cat.id }"
                                        shape="round"
                                        size="large"
                                    >
                                        {{ cat.name }}
                                    </a-button>
                                </a-space>
                            </div>
                        </a-space>
                    </a-card>

                    <!-- Quick Stats Dashboard -->
                    <a-row :gutter="[16, 16]">
                        <a-col :span="8">
                            <a-card style="border-radius: 16px; border: none; background: #6b21a8;" :bodyStyle="{ padding: '16px', color: 'white' }">
                                <a-statistic 
                                    :title="businessMode === 'restaurant' ? 'លក់បានសរុប (Total Sales)' : 'ការលក់សរុប (Total Sales)'" 
                                    :value="stats.total_sales" 
                                    prefix="$" 
                                    :value-style="{ color: 'white', fontWeight: 'bold' }" 
                                />
                            </a-card>
                        </a-col>
                        <a-col :span="8">
                            <a-card style="border-radius: 16px; border: none; background: #f97316;" :bodyStyle="{ padding: '16px', color: 'white' }">
                                <a-statistic 
                                    :title="businessMode === 'restaurant' ? 'តុមិនទាន់បង់ (Unpaid Tables)' : 'វិក្កយបត្រមិនទាន់បង់ (Unpaid)'" 
                                    :value="stats.pending_count" 
                                    :value-style="{ color: 'white', fontWeight: 'bold' }" 
                                />
                            </a-card>
                        </a-col>
                        <a-col :span="8">
                            <a-card style="border-radius: 16px; border: none; background: #3b82f6;" :bodyStyle="{ padding: '16px', color: 'white' }">
                                <a-statistic 
                                    :title="businessMode === 'restaurant' ? 'ការកុម្ម៉ង់សរុប (Total Orders)' : 'វិក្កយបត្រសរុប (Total Orders)'" 
                                    :value="stats.total_orders" 
                                    :value-style="{ color: 'white', fontWeight: 'bold' }" 
                                />
                            </a-card>
                        </a-col>
                    </a-row>

                    <!-- Product Catalog Grid -->
                    <div style="flex: 1; overflow-y: auto; padding-right: 8px;">
                        <a-row :gutter="[24, 24]">
                            <a-col 
                                v-for="p in filteredProducts" 
                                :key="p.id"
                                :xs="12" :sm="8" :md="8" :lg="6" :xl="4" :xxl="3"
                            >
                                <a-card 
                                    hoverable
                                    @click="addToCart(p)"
                                    style="border-radius: 16px; border: none; box-shadow: 0 1px 3px 0 rgba(0,0,0,0.1); overflow: hidden;"
                                    :bodyStyle="{ padding: '12px' }"
                                >
                                    <template #cover>
                                        <div style="aspect-ratio: 1/1; position: relative; overflow: hidden; background: #fafafa;">
                                            <a-image 
                                                :src="p.image ? `/storage/${p.image}` : '/no-img.png'" 
                                                style="width: 100%; height: 100%; object-fit: cover;" 
                                                :preview="false" 
                                            />
                                            <div style="position: absolute; top: 8px; right: 8px; background: rgba(255,255,255,0.95); padding: 4px 10px; border-radius: 99px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                                                <a-typography-text strong style="color: #1890ff; font-size: 14px;">${{ p.price }}</a-typography-text>
                                            </div>
                                        </div>
                                    </template>

                                    <a-space direction="vertical" size="small" style="width: 100%;">
                                        <a-typography-text type="secondary" style="font-size: 10px; text-transform: uppercase; font-weight: bold; letter-spacing: 0.5px;">
                                            {{ p.category?.name || 'GENERIC' }}
                                        </a-typography-text>
                                        <a-typography-title :level="5" :ellipsis="{ rows: 2 }" style="margin: 0; height: 40px; font-size: 14px; line-height: 1.4;">
                                            {{ p.name }}
                                        </a-typography-title>
                                        <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f0f0f0; padding-top: 8px; margin-top: 4px;">
                                            <a-typography-text style="font-size: 12px;" :type="p.variants[0]?.stock <= 10 ? 'warning' : 'success'">
                                                {{ p.variants[0]?.stock }} in stock
                                            </a-typography-text>
                                            <PlusOutlined style="color: #1890ff; font-size: 14px;" />
                                        </div>
                                    </a-space>
                                </a-card>
                            </a-col>
                        </a-row>
                    </div>
                </a-space>
            </a-layout-content>

            <!-- Right Panel: Cart System -->
            <a-layout-sider width="450" style="background: transparent; margin-left: 16px;">
                <a-card style="height: 100%; border-radius: 24px; border: none; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); overflow: hidden;" :bodyStyle="{ height: '100%', display: 'flex', flexDirection: 'column', padding: '0' }">
                    <div style="padding: 24px; display: flex; justify-content: space-between; align-items: center;">
                        <a-space direction="vertical" size="0">
                            <a-typography-title :level="2" style="margin: 0;">ORDER</a-typography-title>
                            <a-typography-text type="secondary" style="font-size: 10px; text-transform: uppercase;">POS TERMINAL ALPHA</a-typography-text>
                        </a-space>
                        <a-button type="text" shape="circle" danger class="clear-cart-btn" @click="clearCart" :disabled="cart.length === 0">
                            <template #icon><DeleteOutlined /></template>
                        </a-button>
                    </div>

                    <!-- Cart Content -->
                    <div style="flex: 1; overflow-y: auto; padding: 0 24px;">
                        <a-list
                            v-if="cart.length > 0"
                            :data-source="cart"
                            :split="false"
                        >
                            <template #renderItem="{ item, index }">
                                <a-list-item style="padding: 8px 0; border: none;">
                                    <a-card style="width: 100%; border-radius: 16px; border: 1px solid #f0f0f0;" :bodyStyle="{ padding: '12px' }">
                                        <div style="display: flex; gap: 12px;">
                                            <a-image :src="item.image ? `/storage/${item.image}` : '/no-img.png'" :width="64" :height="64" style="border-radius: 8px; object-fit: cover;" :preview="false" />
                                            <div style="flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
                                                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                                    <div>
                                                        <a-typography-title :level="5" style="margin: 0; font-size: 14px;">{{ item.name }}</a-typography-title>
                                                        <a-typography-text type="secondary" style="font-size: 10px;">{{ item.variant_name }}</a-typography-text>
                                                    </div>
                                                    <a-typography-text strong color="primary">${{ (item.price * item.qty).toFixed(2) }}</a-typography-text>
                                                </div>
                                                <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 4px;">
                                                    <a-space style="background: #f5f5f5; border-radius: 8px; padding: 2px 8px;">
                                                        <a-button type="link" size="small" @click="updateQty(index, -1)" style="padding: 0; height: auto;"><MinusOutlined style="font-size: 10px;" /></a-button>
                                                        <a-typography-text strong style="min-width: 20px; text-align: center;">{{ item.qty }}</a-typography-text>
                                                        <a-button type="link" size="small" @click="updateQty(index, 1)" style="padding: 0; height: auto;"><PlusOutlined style="font-size: 10px;" /></a-button>
                                                    </a-space>
                                                    <a-button type="text" danger size="small" @click="removeFromCart(index)">
                                                        <template #icon><DeleteOutlined /></template>
                                                    </a-button>
                                                </div>
                                            </div>
                                        </div>
                                    </a-card>
                                </a-list-item>
                            </template>
                        </a-list>

                        <a-empty v-else style="height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                            <template #description>
                                <a-typography-text type="secondary" strong>Cart is Empty</a-typography-text>
                            </template>
                            <template #image>
                                <ShoppingCartOutlined style="font-size: 64px; color: #f0f0f0;" />
                            </template>
                        </a-empty>
                    </div>

                    <!-- Billing Footer -->
                    <div style="padding: 24px; background: #fafafa; border-top: 1px solid #f0f0f0;">
                        <a-space direction="vertical" size="small" style="display: flex">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <a-typography-text type="secondary" style="font-size: 11px;">SUBTOTAL</a-typography-text>
                                <a-typography-text strong>${{ subtotal.toFixed(2) }}</a-typography-text>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <a-typography-text type="secondary" style="font-size: 11px;">DISCOUNT</a-typography-text>
                                <a-input-number 
                                    v-model:value="discount" 
                                    :min="0" 
                                    size="small"
                                    prefix="-$" 
                                    :bordered="false" 
                                    style="width: 80px; text-align: right;"
                                />
                            </div>
                            <a-divider style="margin: 12px 0;" />
                            <a-row justify="space-between" align="middle">
                                <a-col>
                                    <a-typography-text type="secondary" style="font-size: 10px; text-transform: uppercase;">Total Payable</a-typography-text>
                                    <a-typography-title :level="2" style="margin: 0;">${{ cartTotal.toFixed(2) }}</a-typography-title>
                                </a-col>
                                <a-col>
                                    <a-button 
                                        type="primary" 
                                        shape="round"
                                        style="height: 56px; width: 80px; display: flex; align-items: center; justify-content: center;"
                                        @click="openPayment"
                                        :disabled="cart.length === 0"
                                    >
                                        <template #icon><CreditCardOutlined style="font-size: 24px;" /></template>
                                    </a-button>
                                </a-col>
                            </a-row>
                        </a-space>
                    </div>
                </a-card>
            </a-layout-sider>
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
                    <a-typography-title :level="3" style="margin: 0;">CHECKOUT</a-typography-title>
                    <a-button type="text" shape="circle" @click="showPaymentModal = false">
                        <template #icon><CloseOutlined /></template>
                    </a-button>
                </a-row>

                <!-- Service Type Toggle -->
                <div style="display: flex; gap: 8px; margin-bottom: 24px;">
                    <a-button 
                        v-for="s in [
                            {id:'retail', label:'RETAIL', icon: ShopOutlined, kh:'លក់ទូទៅ'},
                            {id:'restaurant', label:'DINE-IN', icon: CoffeeOutlined, kh:'ញ៉ាំក្នុងហាង'},
                            {id:'online', label:'SHIPPING', icon: CarOutlined, kh:'ដឹកជញ្ជូន'}
                        ]"
                        :key="s.id"
                        block
                        :type="serviceType === s.id ? 'primary' : 'default'"
                        @click="serviceType = s.id"
                        style="height: auto; padding: 12px; border-radius: 10px;"
                    >
                        <a-space direction="vertical" size="small">
                            <component :is="s.icon" />
                            <div style="font-size: 10px; font-weight: bold;">{{ s.label }}</div>
                        </a-space>
                    </a-button>
                </div>

                <!-- Contextual Inputs -->
                <div v-if="serviceType === 'restaurant'" style="margin-bottom: 24px;">
                    <a-input v-model:value="tableNumber" placeholder="បញ្ចូលលេខតុ (Table Number)..." size="large" style="border-radius: 12px;">
                        <template #prefix><CoffeeOutlined /></template>
                    </a-input>
                </div>
                <div v-if="serviceType === 'online'" style="margin-bottom: 24px;">
                    <a-input v-model:value="trackingNumber" placeholder="លេខកូដដឹកជញ្ជូន (Tracking # or Phone)..." size="large" style="border-radius: 12px;">
                        <template #prefix><CarOutlined /></template>
                    </a-input>
                </div>

                <!-- Pay Now / Later Toggle -->
                <div style="display: flex; gap: 8px; margin-bottom: 24px;">
                    <a-button 
                        v-for="mode in [{id:'now', label:'PAY NOW', kh:'គិតលុយភ្លាម', icon: DollarOutlined}, {id:'later', label:'PAY LATER', kh:'គិតលុយតាមក្រោយ', icon: CalculatorOutlined}]" 
                        :key="mode.id"
                        block
                        style="height: auto; padding: 16px; border-radius: 12px;"
                        :type="statusType === mode.id ? 'primary' : 'default'"
                        @click="statusType = mode.id"
                    >
                        <a-space direction="vertical" align="center" size="small">
                            <component :is="mode.icon" style="font-size: 20px;" />
                            <a-typography-text strong style="font-size: 11px;">{{ mode.label }}</a-typography-text>
                            <a-typography-text type="secondary" style="font-size: 10px;">{{ mode.kh }}</a-typography-text>
                        </a-space>
                    </a-button>
                </div>

                <a-card :bodyStyle="{ textAlign: 'center', padding: '32px' }" style="margin-bottom: 24px; background: #001529; border-radius: 16px; border: none;">
                    <a-typography-text type="secondary" strong style="color: rgba(255,255,255,0.6); font-size: 10px; letter-spacing: 2px;">AMOUNT DUE</a-typography-text>
                    <a-typography-title :level="1" style="color: white; margin: 0; font-size: 48px;">${{ cartTotal.toFixed(2) }}</a-typography-title>
                </a-card>

                <div v-if="statusType === 'now'">
                    <div style="margin-bottom: 16px;">
                        <a-typography-text strong style="font-size: 10px; color: #8c8c8c; letter-spacing: 1px;">CASH RECEIVED</a-typography-text>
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

                    <a-card style="margin-bottom: 24px; background: #e6f7ff; border: 1px solid #91d5ff;" :bodyStyle="{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '16px 24px' }">
                        <a-typography-text strong style="color: #0050b3;">CHANGE DUE</a-typography-text>
                        <a-typography-title :level="3" style="margin: 0; color: #0050b3;">${{ changeAmount.toFixed(2) }}</a-typography-title>
                    </a-card>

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

                <a-card v-else style="margin-bottom: 24px; background: #fffbe6; border: 1px solid #ffe58f; text-align: center;" :bodyStyle="{ padding: '32px' }">
                    <CalculatorOutlined style="font-size: 48px; color: #faad14; margin-bottom: 16px;" />
                    <a-typography-title :level="4" style="margin-bottom: 8px;">Deferred Payment</a-typography-title>
                    <a-typography-text type="secondary">Order will be created as "Unpaid" for later settlement.</a-typography-text>
                </a-card>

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
                    {{ statusType === 'now' ? 'COMPLETED & PRINT' : 'SAVE FOR LATER' }}
                </a-button>
            </div>
        </a-modal>

        <!-- Invoice Preview Modal -->
        <a-modal v-model:visible="showInvoiceModal" width="500px" :footer="null" centered class="invoice-modal-antd">
             <a-result
                status="success"
                title="Grand Success!"
                sub-title="Order has been processed successfully."
             >
                <template #extra>
                    <div id="receipt-print" class="hidden-print">
                        <div class="receipt-style">
                            <a-typography-title :level="2" class="receipt-header">RECEIPT</a-typography-title>
                            <a-typography-text type="secondary" class="receipt-id">ID: {{ lastOrder?.orderNumber }}</a-typography-text>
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
                                <a-typography-title :level="4">Total: ${{ lastOrder?.total }}</a-typography-title>
                            </div>
                        </div>
                    </div>
                    <a-space direction="vertical" block size="middle">
                        <a-button type="primary" size="large" block shape="round" @click="printInvoice">
                            <template #icon><PrinterOutlined /></template>
                            Print Receipt
                        </a-button>
                        <a-button size="large" block shape="round" @click="showInvoiceModal = false">Continue Selling</a-button>
                    </a-space>
                </template>
             </a-result>
        </a-modal>

        <!-- Orders List Modal -->
        <a-modal 
            v-model:visible="showOrdersModal" 
            title="ប្រវត្តិការលក់ និងការបញ្ជាទិញ (Order History)" 
            width="1000px" 
            :footer="null"
            centered
        >
            <div style="margin-bottom: 20px;">
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-input 
                            v-model:value="orderFilters.search" 
                            placeholder="ស្វែងរកតាមលេខវិក្កយបត្រ (Search by Order #)..." 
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
                    { title: 'លេខកូដ (Order #)', key: 'orderNumber', width: 200 },
                    { title: 'សរុប (Total)', key: 'total', customRender: ({record}) => `$${record.total}` },
                    { title: 'ស្ថានភាព (Status)', key: 'status', width: 140 },
                    { title: 'កាលបរិច្ឆេទ (Date)', key: 'date', customRender: ({record}) => new Date(record.created_at).toLocaleTimeString() },
                    { title: 'សកម្មភាព (Actions)', key: 'action', width: 220 }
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
                                type="primary" 
                                size="small" 
                                @click="updateStatus(record.id, getDynamicButton(record).next)" 
                                :style="{ background: getDynamicButton(record).color, border: 'none' }"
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
                        <a-typography-text strong color="primary" style="font-size: 16px; color: #1890ff;">${{ variant.price }}</a-typography-text>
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

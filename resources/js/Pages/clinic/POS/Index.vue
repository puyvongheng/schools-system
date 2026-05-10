<template>
    <AuthenticatedLayout header-title="Point of Sale">
        <PageHeader title="💊 Clinic POS">
            <template #subTitle>Point of Sale for medicine and clinic services</template>
        </PageHeader>

        <a-layout class="pos-main-layout overflow-hidden rounded-4 shadow-lg border" style="height: calc(100vh - 200px); background-color: var(--ant-color-bg-container);">
            <!-- LEFT: Medicine Browser -->
            <a-layout-content style="display: flex; flex-direction: column; border-right: 1px solid var(--ant-color-border-secondary);">
                <!-- POS Internal Header -->
                <div class="p-4 border-bottom" style="background-color: var(--ant-color-bg-layout);">
                    <a-row :gutter="[16, 16]" align="middle">
                        <a-col :xs="24" :md="10">
                            <a-input-search v-model:value="search" placeholder="Search medicines..." size="large" class="rounded-pill" />
                        </a-col>
                        <a-col :xs="24" :md="14" class="text-end">
                            <div class="category-scroll-container">
                                <a-space wrap class="category-scroll">
                                    <a-button :type="categoryFilter === null ? 'primary' : 'default'" class="rounded-pill" @click="categoryFilter = null">All</a-button>
                                    <a-button v-for="cat in uniqueCategories" :key="cat.id" :type="categoryFilter === cat.id ? 'primary' : 'default'" class="rounded-pill" @click="categoryFilter = cat.id">
                                        {{ cat.name }}
                                    </a-button>
                                </a-space>
                            </div>
                        </a-col>
                    </a-row>
                </div>

                <!-- Medicine Grid -->
                <div class="flex-grow-1 overflow-auto p-4 custom-scrollbar">
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="item in filteredInventory" :key="item.id" :xs="12" :sm="8" :md="6" :xl="4">
                            <a-card hoverable class="medicine-pos-card border-0 shadow-sm text-center rounded-4 h-100" 
                                    :body-style="{ padding: '16px' }"
                                    @click="addToCart(item)">
                                <div class="item-img-container rounded-3 overflow-hidden position-relative mb-3" style="height: 120px; background-color: var(--ant-color-bg-layout);">
                                    <img v-if="item.image" :src="item.image" class="w-100 h-100 object-fit-cover transition-all" />
                                    <div v-else style="height: 100%; display: flex; align-items: center; justify-content: center; opacity: 0.2;">
                                        <medicine-box-outlined style="font-size: 32px" />
                                    </div>
                                    <div class="position-absolute top-0 end-0 p-2">
                                        <a-tag :color="item.total_stock.total_subunits > 0 ? 'success' : 'error'" class="m-0 rounded-pill border-0 shadow-sm" style="font-size: 10px;">
                                            {{ item.total_stock.formatted }}
                                        </a-tag>
                                    </div>
                                </div>
                                <a-typography-text strong class="d-block text-truncate mb-1">{{ item.medicine_name }}</a-typography-text>
                                <a-typography-text type="secondary" class="d-block small mb-2" v-if="item.category">{{ item.category.name }}</a-typography-text>
                                <a-typography-text strong class="text-primary h5 m-0">${{ item.batches[0]?.selling_price || 0 }}</a-typography-text>
                            </a-card>
                        </a-col>
                    </a-row>
                    <div v-if="filteredInventory.length === 0" style="height: 300px; display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0.5;">
                        <medicine-box-outlined style="font-size: 48px; margin-bottom: 16px;" />
                        <a-typography-title :level="5">No medicines found</a-typography-title>
                    </div>
                </div>
            </a-layout-content>

            <!-- RIGHT: Cart & Checkout -->
            <a-layout-sider width="400" theme="light" style="display: flex; flex-direction: column; background: var(--ant-color-bg-container);">
                <!-- Patient Selector -->
                <div class="p-4 border-bottom" style="background-color: var(--ant-color-primary-bg);">
                    <a-typography-text strong class="uppercase small d-block mb-2" style="letter-spacing: 1px;">Customer Details</a-typography-text>
                    <a-select v-model:value="form.patient_id" show-search placeholder="Walk-in Customer" 
                             optionFilterProp="label" size="large" class="w-100 rounded-3" allowClear
                             :options="patients.map(p => ({ value: p.id, label: p.full_name }))" />
                </div>

                <!-- Cart Items -->
                <div class="flex-grow-1 overflow-auto p-4 custom-scrollbar">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                        <a-typography-title :level="5" class="m-0 fw-black uppercase">Order Summary</a-typography-title>
                        <a-button type="link" danger size="small" @click="cart = []" class="fw-bold">Clear All</a-button>
                    </div>

                    <div v-if="cart.length === 0" style="height: 200px; display: flex; flex-direction: column; align-items: center; justify-content: center; opacity: 0.2;">
                        <shopping-cart-outlined style="font-size: 48px; margin-bottom: 16px;" />
                        <a-typography-text>Cart is empty</a-typography-text>
                    </div>

                    <div v-for="(item, index) in cart" :key="index" class="cart-row mb-3 p-3 rounded-4 border shadow-sm transition-all" style="background-color: var(--ant-color-bg-layout);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <a-typography-text strong class="pe-3" style="font-size: 13px;">{{ item.medicine_name }}</a-typography-text>
                            <a-button type="text" shape="circle" danger size="small" @click="cart.splice(index, 1)"><delete-outlined /></a-button>
                        </div>
                        
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <a-radio-group v-model:value="item.is_subunit" size="small" button-style="solid">
                                <a-radio-button :value="false">{{ item.unit_name }}</a-radio-button>
                                <a-radio-button :value="true" v-if="item.conversion_factor > 1">{{ item.subunit_name }}</a-radio-button>
                            </a-radio-group>
                            <a-space class="qty-control">
                                <a-button shape="circle" size="small" @click="updateQty(index, -1)">-</a-button>
                                <a-typography-text strong>{{ item.qty }}</a-typography-text>
                                <a-button shape="circle" size="small" @click="updateQty(index, 1)">+</a-button>
                            </a-space>
                        </div>
                        
                        <div class="mt-3 pt-3 border-top" style="display: flex; justify-content: space-between; align-items: center; border-color: var(--ant-color-border-secondary) !important;">
                            <a-typography-text type="secondary" class="small" style="font-family: monospace;">
                                ${{ getItemPrice(item).toFixed(2) }} × {{ item.qty }}
                            </a-typography-text>
                            <a-typography-text strong class="text-primary h5 m-0">
                                ${{ (getItemPrice(item) * item.qty).toFixed(2) }}
                            </a-typography-text>
                        </div>
                    </div>
                </div>

                <!-- Footer Checkout -->
                <div class="p-4 border-top" style="background-color: var(--ant-color-bg-layout);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                        <a-typography-text type="secondary" strong class="uppercase small">Total Bill</a-typography-text>
                        <a-typography-text strong class="h3 text-primary m-0" style="letter-spacing: -1px;">${{ grandTotal.toFixed(2) }}</a-typography-text>
                    </div>
                    
                    <a-radio-group v-model:value="form.payment_method" button-style="solid" class="w-100 d-flex mb-4 payment-group">
                        <a-radio-button value="cash" class="flex-fill text-center">💸 Cash</a-radio-button>
                        <a-radio-button value="aba" class="flex-fill text-center">🏦 ABA</a-radio-button>
                        <a-radio-button value="card" class="flex-fill text-center">💳 Card</a-radio-button>
                    </a-radio-group>

                    <a-button type="primary" block size="large" 
                               class="checkout-btn rounded-pill border-0 shadow-sm" 
                               style="height: 56px; font-weight: 900; background-color: var(--ant-color-primary);"
                               :disabled="cart.length === 0"
                               :loading="processing" @click="submit">
                        CONFIRM PAYMENT
                    </a-button>
                </div>
            </a-layout-sider>
        </a-layout>

        <!-- Float Shortcut (History) -->
        <Link :href="route('clinic.pos.history')" class="pos-float-btn shadow-lg rounded-circle d-flex align-items-center justify-content-center animate-bounce">
            <history-outlined style="font-size: 24px" />
        </Link>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { 
    MedicineBoxOutlined, DeleteOutlined, ShoppingCartOutlined, 
    ReloadOutlined, HistoryOutlined 
} from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { useI18n } from 'vue-i18n';
import { message } from 'ant-design-vue';

const props = defineProps(['patients', 'inventory']);
const { t } = useI18n();

// Filter & UI State
const search = ref('');
const categoryFilter = ref(null);
const cart = ref([]);
const processing = ref(false);

const form = reactive({
    patient_id: null,
    payment_method: 'cash',
});

// Computed Data
const uniqueCategories = computed(() => {
    const cats = props.inventory
        .filter(i => i.category)
        .map(i => i.category);
    return Array.from(new Map(cats.map(item => [item['id'], item])).values());
});

const filteredInventory = computed(() => {
    return props.inventory.filter(i => {
        const matchesSearch = i.medicine_name.toLowerCase().includes(search.value.toLowerCase());
        const matchesCategory = categoryFilter.value ? i.category_id === categoryFilter.value : true;
        return matchesSearch && matchesCategory;
    });
});

const getItemPrice = (item) => {
    if (!item) return 0;
    const basePrice = Number(item.batches?.[0]?.selling_price ?? 0);
    const factor = Number(item.conversion_factor ?? 1) || 1;
    const price = item.is_subunit ? (basePrice / factor) : basePrice;
    return isNaN(price) ? 0 : price;
};

const grandTotal = computed(() => {
    return cart.value.reduce((acc, item) => acc + (getItemPrice(item) * item.qty), 0);
});

const addToCart = (medicine) => {
    const stock = medicine.total_stock?.total_subunits ?? 0;
    if (stock <= 0) {
        message.warning(`Insufficient stock for ${medicine.medicine_name}`);
        return;
    }

    const existing = cart.value.find(c => c.id === medicine.id);
    if (existing) {
        existing.qty++;
        message.success(`Added another ${medicine.medicine_name}`);
    } else {
        cart.value.push({
            id: medicine.id,
            medicine_name: medicine.medicine_name,
            unit_name: medicine.unit_name,
            subunit_name: medicine.subunit_name,
            conversion_factor: medicine.conversion_factor,
            batches: medicine.batches || [],
            qty: 1,
            is_subunit: false
        });
        message.success(`${medicine.medicine_name} added to cart`);
    }
};

const updateQty = (index, delta) => {
    const item = cart.value[index];
    if (item.qty + delta > 0) item.qty += delta;
};

const submit = () => {
    if (cart.value.length === 0) return;
    processing.value = true;
    router.post(route('clinic.pos.store'), {
        ...form,
        items: cart.value.map(i => ({ id: i.id, qty: i.qty, is_subunit: i.is_subunit }))
    }, {
        onSuccess: () => {
            message.success('Transaction Completed Successfully');
            cart.value = [];
            processing.value = false;
        },
        onError: () => processing.value = false
    });
};
</script>

<style scoped>
.fw-black { font-weight: 900; }
.uppercase { text-transform: uppercase; }

/* Medicine Card Styles */
.medicine-pos-card {
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}
.medicine-pos-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.05) !important;
}
.medicine-pos-card:hover img {
    transform: scale(1.05);
}

/* Scroll Styles */
.category-scroll-container {
    overflow-x: auto;
    padding-bottom: 4px;
}
.category-scroll-container::-webkit-scrollbar { height: 4px; }
.category-scroll-container::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.1); border-radius: 10px; }

.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.1); border-radius: 10px; }

/* Cart Animation */
.cart-row { transition: all 0.3s ease; }
.cart-row:hover { transform: translateX(4px); border-color: var(--ant-color-primary) !important; }

/* Float Button */
.pos-float-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
    background: var(--ant-color-primary);
    color: white;
    z-index: 100;
    cursor: pointer;
}
.animate-bounce { animation: bounce 2s infinite; }
@keyframes bounce { 
    0%, 20%, 50%, 80%, 100% {transform: translateY(0);} 
    40% {transform: translateY(-10px);} 
    60% {transform: translateY(-5px);} 
}
</style>







<template>
    <div class="p-4 p-md-5 min-vh-100 bg-body-tertiary font-outfit text-body">
        <div class="container-fluid max-w-6xl">
            <!-- Header -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-5 mt-3 animate__animated animate__fadeIn">
                <div class="d-flex align-items-center gap-4">
                    <Link :href="route('cafes-pos.orders.index')" 
                          class="rounded-circle bg-white shadow-sm d-flex align-items-center justify-content-center text-secondary hover-scale" 
                          style="width:48px; height:48px;">
                        <arrow-left-outlined class="fs-5" />
                    </Link>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h1 class="display-6 fw-black mb-0 letter-tight text-uppercase">ORDER #{{ order.id }}</h1>
                            <a-tag :color="statusColor(order.status)" class="rounded-pill border-0 px-3 fw-bold uppercase shadow-sm">
                                {{ order.status }}
                            </a-tag>
                        </div>
                        <p class="text-secondary opacity-75 mb-0 fw-bold">{{ fmtDate(order.created_at) }} • {{ order.order_type.toUpperCase() }}</p>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a-button @click="printInvoice" class="rounded-pill px-4 shadow-sm fw-bold">
                        <printer-outlined /> Print Invoice
                    </a-button>
                    <a-button type="primary" class="rounded-pill px-4 shadow-primary border-0 fw-black" @click="showUpdateStatus = true">
                        Update Status
                    </a-button>
                </div>
            </div>

            <div class="row g-4 overflow-visible">
                <!-- Left: Items Breakdown -->
                <div class="col-12 col-lg-8 animate__animated animate__fadeInLeft">
                    <a-card class="border-0 shadow-sm rounded-5 overflow-hidden bg-white mb-4">
                        <template #title>
                            <div class="d-flex align-items-center gap-2 py-2">
                                <shopping-outlined class="text-primary fs-4" />
                                <span class="fw-black text-uppercase letter-spacing-1">Order Summary</span>
                            </div>
                        </template>
                        
                        <div class="table-responsive">
                            <table class="table table-borderless align-middle mb-0">
                                <thead class="bg-light bg-opacity-50">
                                    <tr class="text-secondary small fw-black uppercase opacity-50">
                                        <th class="ps-4">Product</th>
                                        <th class="text-center">Rate</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-end pe-4">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="item in order.items" :key="item.id" class="border-bottom border-light">
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="rounded-4 bg-light overflow-hidden shadow-inner" style="width:50px;height:50px">
                                                    <img v-if="item.product?.image" :src="item.product.image.startsWith('/') ? '/storage' + item.product.image : item.product.image" class="w-100 h-100 object-fit-cover" />
                                                    <div v-else class="h-100 d-flex align-items-center justify-content-center opacity-25"><coffee-outlined /></div>
                                                </div>
                                                <div>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="fw-black text-body">{{ item.product?.name }}</div>
                                                        <a-popover placement="right" v-if="item.product?.ingredients?.length">
                                                            <template #content>
                                                                <div class="p-2" style="min-width:180px">
                                                                    <div class="fw-black uppercase small mb-2 opacity-50 letter-spacing-1">{{ t('cafe.recipe') }}</div>
                                                                    <div v-for="ing in item.product.ingredients" :key="ing.id" class="d-flex justify-content-between mb-1 pb-1 border-bottom border-light border-opacity-50">
                                                                        <span class="small fw-bold">{{ ing.ingredient?.name }}</span>
                                                                        <span class="small fw-black text-primary">{{ ing.amount }}{{ ing.unit }}</span>
                                                                    </div>
                                                                </div>
                                                            </template>
                                                            <info-circle-outlined class="text-info pointer opacity-75" />
                                                        </a-popover>
                                                    </div>
                                                    <div class="small opacity-50 fw-bold">{{ item.product?.category?.name }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center fw-bold">${{ item.price }}</td>
                                        <td class="text-center fw-black">x{{ item.qty }}</td>
                                        <td class="text-center">
                                            <a-tag :color="itemStatusColor(item.status)" class="rounded-pill border-0 px-2 fw-black uppercase" style="font-size: 9px">
                                                {{ item.status || 'pending' }}
                                            </a-tag>
                                        </td>
                                        <td class="text-end pe-4 fw-black text-primary fs-5">${{ item.subtotal }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="p-4 bg-light bg-opacity-30 border-top mt-2">
                            <div class="d-flex flex-column align-items-end gap-2">
                                <div class="d-flex justify-content-between w-100" style="max-width: 300px">
                                    <span class="text-secondary fw-bold uppercase opacity-50">Subtotal</span>
                                    <span class="fw-bold">${{ order.subtotal }}</span>
                                </div>
                                <div class="d-flex justify-content-between w-100 border-bottom pb-2" style="max-width: 300px">
                                    <span class="text-secondary fw-bold uppercase opacity-50">Discount</span>
                                    <span class="fw-bold text-danger">-${{ order.discount }}</span>
                                </div>
                                <div class="d-flex justify-content-between w-100 mt-2" style="max-width: 300px">
                                    <span class="fw-black uppercase h6 mb-0 letter-tight">Grand Total</span>
                                    <span class="h3 fw-black text-primary mb-0">${{ order.total }}</span>
                                </div>
                            </div>
                        </div>
                    </a-card>
                </div>

                <!-- Right: Meta Data & Payments -->
                <div class="col-12 col-lg-4 animate__animated animate__fadeInRight">
                    <!-- Meta Info Card -->
                    <a-card class="border-0 shadow-sm rounded-5 bg-white mb-4">
                        <template #title>
                            <div class="d-flex align-items-center gap-2 py-2">
                                <info-circle-outlined class="text-info fs-4" />
                                <span class="fw-black text-uppercase letter-spacing-1">Order Meta</span>
                            </div>
                        </template>
                        <div class="d-flex flex-column gap-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-secondary fw-bold opacity-50 text-uppercase small">Table / Location</span>
                                <span class="fw-black h6 mb-0">{{ order.table?.table_number ?? 'Take Away' }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-secondary fw-bold opacity-50 text-uppercase small">Order Type</span>
                                <a-tag :color="typeColor(order.order_type)" class="m-0 border-0 fw-black rounded-pill uppercase px-3">
                                    {{ order.order_type.replace('_',' ') }}
                                </a-tag>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-secondary fw-bold opacity-50 text-uppercase small">Server</span>
                                <div class="d-flex align-items-center gap-2">
                                    <a-avatar size="small">{{ order.user?.name[0] }}</a-avatar>
                                    <span class="fw-bold">{{ order.user?.name }}</span>
                                </div>
                            </div>
                        </div>
                    </a-card>

                    <!-- Payment History Card -->
                    <a-card class="border-0 shadow-sm rounded-5 overflow-hidden" :class="order.status === 'paid' ? 'bg-success bg-opacity-5' : 'bg-white'">
                        <template #title>
                            <div class="d-flex align-items-center gap-2 py-2">
                                <credit-card-outlined class="text-success fs-4" />
                                <span class="fw-black text-uppercase letter-spacing-1">Payment Status</span>
                            </div>
                        </template>
                        
                        <div v-if="order.payments && order.payments.length">
                            <div v-for="pay in order.payments" :key="pay.id" class="p-3 border rounded-4 bg-white mb-2 shadow-sm d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-black uppercase small letter-spacing-1 text-success">{{ pay.method }}</div>
                                    <div class="small opacity-50 fw-bold">{{ fmtDate(pay.paid_at) }}</div>
                                </div>
                                <div class="h5 fw-black mb-0 text-success">${{ pay.amount }}</div>
                            </div>
                        </div>
                        <div v-else class="text-center py-4 bg-light rounded-4 border-dashed border-2">
                            <wallet-outlined class="fs-1 opacity-25 mb-2" />
                            <div class="fw-black opacity-25 uppercase small">Unpaid Balance</div>
                            <div class="h3 fw-black text-danger mb-3">${{ order.total }}</div>
                            <a-button type="primary" shape="round" block @click="showPayModal = true" class="shadow-primary border-0 fw-black uppercase">
                                Record Payment
                            </a-button>
                        </div>
                    </a-card>
                </div>
            </div>
        </div>

        <!-- Modals -->
        <a-modal v-model:open="showPayModal" title="Manual Payment Record" centered :confirm-loading="processing" @ok="submitPayment">
             <a-form layout="vertical" class="mt-3">
                 <a-form-item label="Payment Method">
                     <a-radio-group v-model:value="payForm.method" button-style="solid" class="w-100 d-flex">
                         <a-radio-button value="cash" class="flex-fill text-center">Cash</a-radio-button>
                         <a-radio-button value="aba" class="flex-fill text-center">ABA</a-radio-button>
                         <a-radio-button value="wing" class="flex-fill text-center">Wing</a-radio-button>
                         <a-radio-button value="card" class="flex-fill text-center">Card</a-radio-button>
                     </a-radio-group>
                 </a-form-item>
                 <a-form-item label="Amount to Pay ($)">
                     <a-input-number v-model:value="payForm.amount" class="w-100 rounded-pill" size="large" :precision="2" />
                 </a-form-item>
             </a-form>
        </a-modal>

        <a-modal v-model:open="showUpdateStatus" title="Update Overall Order Status" centered @ok="submitStatusUpdate">
             <div class="p-4 bg-primary bg-opacity-10 rounded-5 mb-4 text-center">
                 <span class="text-secondary small fw-bold opacity-50 uppercase">Current Status</span>
                 <div class="h3 fw-black text-primary mb-0 uppercase shadow-text">{{ order.status }}</div>
             </div>
             <a-form layout="vertical">
                 <a-form-item label="Select New Status">
                     <a-radio-group v-model:value="statusForm.status" button-style="solid" class="w-100 d-flex flex-wrap gap-2 status-radio-group">
                         <a-radio-button v-for="s in ['pending', 'preparing', 'served', 'paid', 'cancelled']" :key="s" :value="s" class="flex-fill text-center rounded-pill fw-black uppercase">
                             {{ s }}
                         </a-radio-button>
                     </a-radio-group>
                 </a-form-item>
             </a-form>
        </a-modal>
    </div>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { 
    ArrowLeftOutlined, PrinterOutlined, CoffeeOutlined, 
    ShoppingOutlined, InfoCircleOutlined, CreditCardOutlined,
    WalletOutlined
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import { message } from 'ant-design-vue';

const props = defineProps(['order']);

const processing = ref(false);
const showPayModal = ref(false);
const showUpdateStatus = ref(false);

const payForm = reactive({
    order_id: props.order.id,
    method: 'cash',
    amount: props.order.total
});

const statusForm = reactive({
    status: props.order.status
});

const submitPayment = () => {
    processing.value = true;
    router.post(route('cafes-pos.payments.store'), payForm, {
        onSuccess: () => {
            message.success('Payment Recorded');
            showPayModal.value = false;
        },
        onFinish: () => processing.value = false
    });
};

const submitStatusUpdate = () => {
    processing.value = true;
    router.post(route('cafes-pos.orders.update-status', props.order.id), statusForm, {
        onSuccess: () => {
            message.success('Order Status Updated');
            showUpdateStatus.value = false;
        },
        onFinish: () => processing.value = false
    });
};

const printInvoice = () => { window.print(); };
const fmtDate = (d) => dayjs(d).format('DD MMM YYYY, HH:mm');
const statusColor = (s) => ({ pending:'orange', preparing:'blue', served:'cyan', paid:'green', cancelled:'red' }[s] ?? 'default');
const itemStatusColor = (s) => ({ pending:'default', preparing:'warning', ready:'success', served:'processing' }[s] ?? 'default');
const typeColor = (t) => ({ dine_in:'purple', take_away:'geekblue', delivery:'volcano' }[t] ?? 'default');
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;700;900&display=swap');
.font-outfit { font-family: 'Outfit', sans-serif; }
.fw-black { font-weight: 900; }
.letter-tight { letter-spacing: -2px; }
.letter-spacing-1 { letter-spacing: 1px; }
.uppercase { text-transform: uppercase; }
.shadow-primary { box-shadow: 0 10px 30px -10px rgba(var(--bs-primary-rgb), 0.5) !important; }
.shadow-inner { box-shadow: inset 0 2px 5px rgba(0,0,0,0.05); }
.hover-scale:hover { transform: scale(1.1); }
.rounded-5 { border-radius: 1.5rem !important; }
.status-radio-group :deep(.ant-radio-button-wrapper) { border: 1px solid #eee; margin-bottom: 2px !important; border-radius: 50px !important; }
.status-radio-group :deep(.ant-radio-button-wrapper-checked) { background: var(--bs-primary) !important; color: white !important; border-color: var(--bs-primary) !important; }

@media print {
    .bg-body-tertiary { background: white !important; }
    .display-6 { font-size: 24px !important; }
    .shadow-sm, .shadow-primary { box-shadow: none !important; }
    .btn, .ant-btn, .col-lg-4:not(.print-include) { display: none !important; }
    .col-lg-8 { width: 100% !important; }
}
</style>







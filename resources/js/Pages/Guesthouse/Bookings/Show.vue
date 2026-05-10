<template>
    <div class="p-4 p-md-5 bg-body-tertiary min-vh-screen font-outfit">
        <div class="container-fluid max-w-4xl">
            <!-- Header -->
            <div class="mb-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <a-button @click="goBack" class="rounded-pill shadow-sm">
                        <template #icon><arrow-left-outlined /></template>
                        {{ t('action.back') || 'Back' }}
                    </a-button>
                    <div>
                        <h1 class="h4 fw-black text-body m-0">{{ t('guesthouse.booking.details') || 'Booking Details' }}</h1>
                        <span class="text-secondary small">#{{ booking.id }}</span>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a-button v-if="booking.status === 'active'" type="primary" @click="showCheckOut" class="rounded-pill shadow-primary px-4 fw-black">
                        {{ t('guesthouse.booking.checkout') }}
                    </a-button>
                    <a-button v-if="!isPaid" type="primary" ghost @click="showPayment" class="rounded-pill px-4 fw-bold">
                        {{ t('guesthouse.booking.pay') || 'Pay' }}
                    </a-button>
                    <a-button @click="printReceipt" class="rounded-pill shadow-sm px-4 fw-bold border-0 bg-white">
                        <template #icon><printer-outlined /></template>
                        {{ t('guesthouse.actions.print') || 'Print' }}
                    </a-button>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-lg-7">
                    <!-- Guest & Stay Info Card -->
                    <a-card class="shadow-sm border-0 rounded-4 mb-4">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="rounded-4 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center h2 fw-black mb-0 shadow-inner" 
                                 style="width: 64px; height: 64px;">
                                {{ booking.room.room_number }}
                            </div>
                            <div>
                                <div class="fw-black text-body h5 mb-0">{{ booking.guest.full_name }}</div>
                                <div class="text-secondary small">{{ booking.guest.phone }}</div>
                            </div>
                        </div>

                        <a-descriptions :column="1" bordered size="middle">
                            <a-descriptions-item :label="t('guesthouse.checkin.nationality')">{{ booking.guest.nationality || '-' }}</a-descriptions-item>
                            <a-descriptions-item :label="t('guesthouse.checkin.id_card')">{{ booking.guest.id_card || '-' }}</a-descriptions-item>
                            <a-descriptions-item :label="t('guesthouse.fields.checkin')">{{ formatDate(booking.check_in) }}</a-descriptions-item>
                            <a-descriptions-item :label="t('guesthouse.fields.checkout')">
                                <span v-if="booking.check_out">{{ formatDate(booking.check_out) }}</span>
                                <a-tag v-else color="success" class="rounded-pill fw-black">ACTIVE</a-tag>
                            </a-descriptions-item>
                            <a-descriptions-item :label="t('guesthouse.fields.type')">
                                <a-tag color="blue" class="rounded-pill px-3">{{ booking.booking_type.toUpperCase() }}</a-tag>
                            </a-descriptions-item>
                        </a-descriptions>
                    </a-card>

                    <!-- Utilities & Services -->
                    <a-card :title="t('guesthouse.fields.utilities')" class="shadow-sm border-0 rounded-4 mb-4">
                        <div v-if="!booking.utilities?.length" class="text-center text-secondary py-4 small fst-italic">
                            No utilities recorded for this stay.
                        </div>
                        <div v-else class="d-flex flex-column gap-3">
                            <div v-for="u in booking.utilities" :key="u.id" class="d-flex justify-content-between align-items-center p-3 rounded-4 bg-body-secondary">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="p-2 rounded-3 bg-white text-primary fw-bold shadow-sm">{{ u.type === 'electricity' ? '⚡' : '💧' }}</div>
                                    <div>
                                        <div class="fw-bold text-body small">{{ u.type.toUpperCase() }}</div>
                                        <div class="text-secondary small" style="font-size: 10px;">{{ formatDate(u.created_at) }}</div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-black text-body">${{ u.total_amount }}</div>
                                    <a-tag :color="u.status === 'paid' ? 'success' : 'error'" size="small" class="m-0 border-0 rounded-pill px-2" style="font-size: 9px;">
                                        {{ u.status.toUpperCase() }}
                                    </a-tag>
                                </div>
                            </div>
                        </div>
                    </a-card>
                </div>

                <div class="col-12 col-lg-5">
                    <!-- Financial Summary Card -->
                    <a-card class="shadow-sm border-0 rounded-4 bg-dark text-white mb-4 position-relative overflow-hidden">
                        <div class="position-absolute top-0 end-0 p-4 opacity-10 display-1"><dollar-outlined /></div>
                        <h2 class="h6 fw-bold text-white text-opacity-50 mb-4">{{ t('guesthouse.fields.amount') || 'Billing Summary' }}</h2>
                        
                        <div class="d-flex flex-column gap-3 mb-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-white text-opacity-75 small">Room Rate</span>
                                <span class="fw-bold">${{ calculateRoomPrice() }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-white text-opacity-75 small">Utilities</span>
                                <span class="fw-bold">${{ calculateUtilityTotal() }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-white text-opacity-75 small">Deposit</span>
                                <span class="text-warning fw-bold">-${{ booking.deposit_amount }}</span>
                            </div>
                            <hr class="border-white opacity-10 my-1">
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="h6 mb-0 fw-black">TOTAL</span>
                                <span class="h4 mb-0 fw-black text-success">${{ calculateGrandTotal() }}</span>
                            </div>
                        </div>

                        <div class="p-3 rounded-4 bg-white bg-opacity-5 border border-white border-opacity-10 d-flex justify-content-between align-items-center">
                            <span class="small fw-bold">Payment Status</span>
                            <a-tag :color="isPaid ? 'success' : 'error'" class="rounded-pill border-0 px-3 fw-bold">
                                {{ isPaid ? 'PAID / បានបង់' : 'UNPAID / មិនទាន់បង់' }}
                            </a-tag>
                        </div>
                    </a-card>

                    <!-- Payments History -->
                    <a-card :title="t('guesthouse.booking.payments') || 'Payments'" class="shadow-sm border-0 rounded-4">
                        <div v-if="!booking.payments?.length" class="text-center text-secondary py-4 small fst-italic text-uppercase" style="font-size: 10px;">
                            No payments processed.
                        </div>
                        <div v-else class="d-flex flex-column gap-2">
                            <div v-for="p in booking.payments" :key="p.id" class="d-flex justify-content-between align-items-center p-2 rounded-3 border">
                                <div>
                                    <div class="fw-bold text-body small text-uppercase">{{ p.payment_method }}</div>
                                    <div class="text-secondary small" style="font-size: 10px;">{{ formatDate(p.paid_at) }}</div>
                                </div>
                                <div class="fw-black text-success h6 mb-0">${{ p.amount }}</div>
                            </div>
                        </div>
                    </a-card>
                </div>
            </div>
        </div>

        <!-- Check-out Modal -->
        <a-modal v-model:visible="checkOutModalVisible" :title="t('guesthouse.booking.checkout')" @ok="handleCheckOut">
            <div class="p-4 bg-light rounded-4 border mb-4">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-secondary">Actual Time:</span>
                    <span class="font-bold text-body">{{ calculateDuration(booking.check_in) }}</span>
                </div>
                <div class="p-3 bg-success bg-opacity-10 rounded-4 border border-success border-opacity-20 d-flex justify-content-between align-items-center">
                    <span class="fw-black text-success h5 mb-0">Total Bill / សរុប:</span>
                    <span class="h4 fw-black text-success mb-0">${{ calculateGrandTotal() }}</span>
                </div>
            </div>
            <a-form layout="vertical">
                <a-form-item label="Check-out Time">
                    <a-input v-model:value="checkOutForm.check_out" type="datetime-local" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- Payment Modal -->
        <a-modal v-model:visible="paymentModalVisible" :title="t('guesthouse.booking.pay') || 'Pay'" @ok="handlePayment">
            <div class="mb-4">
                <div class="p-4 rounded-4 bg-primary bg-opacity-10 text-primary text-center">
                    <div class="small fw-bold opacity-75">Outstanding Balance</div>
                    <div class="display-6 fw-black">${{ calculateGrandTotal() }}</div>
                </div>
            </div>
            <a-form layout="vertical">
                <a-form-item label="Payment Method">
                    <a-select v-model:value="paymentForm.payment_method" class="w-100">
                        <a-select-option value="cash">Cash</a-select-option>
                        <a-select-option value="aba">ABA</a-select-option>
                        <a-select-option value="wing">Wing</a-select-option>
                        <a-select-option value="card">Card</a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item label="Amount">
                    <a-input-number v-model:value="paymentForm.amount" :min="0" class="w-100" />
                </a-form-item>
            </a-form>
        </a-modal>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import dayjs from 'dayjs';
import {
    ArrowLeftOutlined,
    PrinterOutlined,
    DollarOutlined,
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import relativeTime from 'dayjs/plugin/relativeTime';

dayjs.extend(relativeTime);

const { t } = useI18n();
const props = defineProps(['booking']);

const formatDate = d => dayjs(d).format('DD MMM YYYY, HH:mm');
const goBack = () => router.get(route('guesthouse.bookings.index'));

const calculateRoomPrice = () => {
    if (props.booking.invoice) return props.booking.invoice.total_amount + (props.booking.deposit_amount || 0) - calculateUtilityTotal();
    
    // If active, estimate
    const start = dayjs(props.booking.check_in);
    const end = props.booking.check_out ? dayjs(props.booking.check_out) : dayjs();
    
    if (props.booking.booking_type === 'hourly') {
        const units = Math.max(1, Math.ceil(end.diff(start, 'minute') / 60));
        return units * props.booking.room.hourly_price;
    } else {
        const units = Math.max(1, Math.ceil(end.diff(start, 'hour') / 24));
        return units * props.booking.room.daily_price;
    }
};

const calculateUtilityTotal = () => {
    if (!props.booking.utilities) return 0;
    return props.booking.utilities.reduce((sum, u) => sum + parseFloat(u.total_amount), 0);
};

const calculateGrandTotal = () => {
    return calculateRoomPrice() + calculateUtilityTotal() - parseFloat(props.booking.deposit_amount || 0);
};

const isPaid = computed(() => {
    if (!props.booking.payments) return false;
    const paid = props.booking.payments.reduce((sum, p) => sum + parseFloat(p.amount), 0);
    return paid >= calculateGrandTotal();
});

const printReceipt = () => {
    window.print();
};

// ─── Actions ──────────────────────────────────────────────────────────────
const checkOutModalVisible = ref(false);
const paymentModalVisible = ref(false);

const checkOutForm = useForm({
    check_out: dayjs().format('YYYY-MM-DDTHH:mm'),
});

const paymentForm = useForm({
    payment_method: 'cash',
    amount: 0,
});

const showCheckOut = () => {
    checkOutForm.check_out = dayjs().format('YYYY-MM-DDTHH:mm');
    checkOutModalVisible.value = true;
};

const showPayment = () => {
    paymentForm.amount = calculateGrandTotal();
    paymentModalVisible.value = true;
};

const handleCheckOut = () => {
    checkOutForm.post(route('guesthouse.bookings.check-out', props.booking.id), {
        onSuccess: () => {
            checkOutModalVisible.value = false;
            message.success('Check-out complete / បានទូទាត់រួចរាល់');
        }
    });
};

const handlePayment = () => {
    paymentForm.post(route('guesthouse.bookings.pay', props.booking.id), {
        onSuccess: () => {
            paymentModalVisible.value = false;
            message.success('Payment recorded / បានរក្សាទុកការបង់ប្រាក់');
        }
    });
};

const calculateDuration = (date) => dayjs(date).fromNow(true);
</script>

<style scoped>
@media print {
    .p-4, .p-md-5, .container-fluid { padding: 0 !important; }
    .shadow-sm, .shadow-md, .shadow-primary { box-shadow: none !important; }
    .ant-btn { display: none !important; }
    .bg-body-tertiary { background: white !important; }
}
</style>







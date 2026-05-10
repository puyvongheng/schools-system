<template>
    <AuthenticatedLayout :header-title="t('guesthouse.booking.title')">
        <PageHeader :title="t('guesthouse.booking.title')">
            <template #title>
                {{ t('guesthouse.booking.title') }}
            </template>
            <template #subTitle>
                {{ t('guesthouse.booking.subtitle') }}
            </template>
            <template #extra>
                <a-space size="small">
                    <a-button @click="router.get(route('guesthouse.whiteboard'))">
                        <template #icon><LayoutOutlined /></template>
                        {{ t('guesthouse.actions.whiteboard') }}
                    </a-button>
                    <BtnCreate @click="showCheckInModal()">
                        <template #default>{{ t('guesthouse.booking.new_checkin') }}</template>
                    </BtnCreate>
                </a-space>
            </template>
        </PageHeader>

        <!-- ── Active Bookings Grid ─────────────────────────────────────────── -->
        <a-typography-title :level="4" class="mb-4 fw-black d-flex align-items-center gap-2">
            <span style="width: 4px; height: 24px; background: var(--ant-color-primary); border-radius: 99px;"></span>
            Active Stays / ការស្នាក់នៅបច្ចុប្បន្ន
        </a-typography-title>

        <a-row :gutter="[24, 24]" class="mb-5">
            <a-col v-for="booking in activeBookings" :key="booking.id" :xs="24" :md="12" :lg="8" :xl="6">
                <a-card hoverable class="booking-card border-0 shadow-sm rounded-4 overflow-hidden" @click="showBookingDetail(booking)">
                    <div class="position-absolute top-0 end-0 p-3">
                        <a-tag :color="booking.booking_type === 'hourly' ? 'orange' : 'blue'" class="rounded-pill px-3 border-0 fw-bold text-uppercase" style="font-size: 10px;">
                            {{ booking.booking_type }}
                        </a-tag>
                    </div>
                    
                    <a-space align="center" size="middle" class="mb-4">
                        <div class="room-number-badge">
                            {{ booking.room.room_number }}
                        </div>
                        <a-space direction="vertical" :size="0" class="min-w-0">
                            <a-typography-text strong class="fs-5 d-block truncate">{{ booking.guest.full_name }}</a-typography-text>
                            <a-typography-text type="secondary" class="small">{{ booking.guest.phone }}</a-typography-text>
                        </a-space>
                    </a-space>

                    <a-space direction="vertical" class="w-100 mb-4" :size="4">
                        <div class="d-flex justify-content-between align-items-center">
                            <a-typography-text type="secondary" strong class="text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">{{ t('guesthouse.fields.checkin') }}:</a-typography-text>
                            <a-typography-text strong>{{ formatDate(booking.check_in) }}</a-typography-text>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <a-typography-text type="secondary" strong class="text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">{{ t('guesthouse.checkin.duration') }}:</a-typography-text>
                            <a-typography-text strong>
                                {{ calculateDuration(booking.check_in) }}
                                <a-typography-text type="primary" class="ms-1">({{ booking.expected_duration }}{{ booking.booking_type === 'hourly' ? 'h' : 'd' }})</a-typography-text>
                            </a-typography-text>
                        </div>
                        
                        <div class="mt-2">
                            <a-progress 
                                :percent="calculateProgress(booking)" 
                                :status="calculateProgress(booking) > 100 ? 'exception' : 'active'"
                                :stroke-color="calculateProgress(booking) > 90 ? '#ff4d4f' : '#1677ff'"
                                size="small"
                                :show-info="false"
                            />
                            <div class="text-end text-danger fw-black text-uppercase italic mt-1" style="font-size: 9px;" v-if="calculateProgress(booking) > 100">
                                {{ t('guesthouse.booking.overstaying') }}
                            </div>
                        </div>

                        <div v-if="booking.deposit_amount > 0" class="deposit-banner mt-2">
                            <a-typography-text strong style="font-size: 10px;">{{ t('guesthouse.booking.deposit') }}:</a-typography-text>
                            <a-typography-text strong class="text-primary">${{ booking.deposit_amount }}</a-typography-text>
                        </div>
                    </a-space>

                    <a-button block type="primary" size="large" @click.stop="showCheckOutModal(booking)" class="checkout-btn rounded-3">
                        {{ t('guesthouse.booking.checkout') }}
                    </a-button>
                </a-card>
            </a-col>
        </a-row>

        <!-- ── Cleaning Required Section ────────────────────────────────────── -->
        <div v-if="cleaningRooms.length > 0" class="mb-5">
            <a-typography-title :level="5" class="mb-4 fw-black d-flex align-items-center gap-2">
                <span style="width: 12px; height: 12px; background: var(--ant-color-warning); border-radius: 99px;" class="animate-pulse"></span>
                {{ t('guesthouse.booking.cleaning_required') }}
            </a-typography-title>
            
            <a-row :gutter="[16, 16]">
                <a-col v-for="room in cleaningRooms" :key="room.id" :xs="12" :sm="8" :md="4" :xl="3">
                    <a-card size="small" class="text-center border-warning-subtle shadow-sm rounded-3">
                        <a-typography-text strong class="fs-5 d-block mb-2">Room {{ room.room_number }}</a-typography-text>
                        <a-button type="primary" size="small" ghost @click="markRoomCleaned(room.id)" class="rounded-pill w-100 fw-bold">
                            DONE
                        </a-button>
                    </a-card>
                </a-col>
            </a-row>
        </div>

        <!-- ── Booking History Table ───────────────────────────────────────── -->
        <a-card class="shadow-sm border-0 rounded-4 overflow-hidden">
            <template #title>
                <a-space align="center">
                    <HistoryOutlined class="text-primary" />
                    <a-typography-text strong class="text-uppercase" style="letter-spacing: 0.5px;">{{ t('guesthouse.booking.recent_history') }}</a-typography-text>
                </a-space>
            </template>
            <a-table 
                :dataSource="bookings" 
                :columns="columns" 
                rowKey="id" 
                :pagination="{ pageSize: 12 }" 
                size="middle"
                class="premium-table"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'room'">
                        <a-space gap="small" align="center">
                            <a-typography-text strong class="text-primary fs-6">{{ record.room.room_number }}</a-typography-text>
                            <a-tag size="small" class="rounded-pill border-0 bg-light-subtle fw-bold text-secondary" style="font-size: 10px;">{{ record.room.type }}</a-tag>
                        </a-space>
                    </template>

                    <template v-else-if="column.key === 'guest'">
                        <a-typography-text strong class="text-body">{{ record.guest.full_name }}</a-typography-text>
                    </template>

                    <template v-else-if="column.key === 'check_in'">
                        <a-typography-text type="secondary" class="small">{{ formatDate(record.check_in) }}</a-typography-text>
                    </template>

                    <template v-else-if="column.key === 'status'">
                        <a-tag :color="getStatusColor(record.status)" class="rounded-pill px-3 border-0 fw-bold text-uppercase" style="font-size: 10px;">
                            {{ t('guesthouse.status.' + record.status) }}
                        </a-tag>
                    </template>

                    <template v-else-if="column.key === 'payment'">
                        <div v-if="record.invoice" class="fw-black text-success">
                            ${{ record.invoice.total_amount }}
                        </div>
                        <a-typography-text v-else type="secondary" strong class="small">-</a-typography-text>
                    </template>

                    <template v-else-if="column.key === 'action'">
                        <a-button size="small" type="link" @click="showBookingDetail(record)" class="fw-bold">
                            {{ t('guesthouse.booking.details') }}
                        </a-button>
                    </template>
                </template>
            </a-table>
        </a-card>

        <!-- ─── Check-in Modal ──────────────────────────────────────────────────────── -->
        <a-modal v-model:open="checkInModalVisible" :title="t('guesthouse.booking.new_checkin')" @ok="handleCheckIn" width="680px" centered class="premium-modal">
            <a-form layout="vertical" class="pt-3">
                <a-row :gutter="[24, 16]">
                    <a-col :xs="24" :md="12">
                        <a-form-item :label="t('guesthouse.fields.room_number')">
                            <a-select v-model:value="checkInForm.room_id" size="large" class="w-100 rounded-3">
                                <a-select-option v-for="room in availableRooms" :key="room.id" :value="room.id">
                                    Room {{ room.room_number }} ({{ room.type }})
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :md="12">
                        <a-form-item :label="t('guesthouse.checkin.booking_type')">
                            <a-radio-group v-model:value="checkInForm.booking_type" button-style="solid" class="w-100 d-flex">
                                <a-radio-button value="hourly" class="flex-grow-1 text-center">{{ t('guesthouse.fields.hourly_price') }}</a-radio-button>
                                <a-radio-button value="daily" class="flex-grow-1 text-center">{{ t('guesthouse.fields.daily_price') }}</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>

                    <a-col :span="24">
                        <a-divider orientation="left" class="mb-0">Guest Information</a-divider>
                    </a-col>

                    <a-col :span="24">
                        <a-form-item :label="t('guesthouse.checkin.full_name')">
                            <a-input v-model:value="checkInForm.full_name" size="large" class="rounded-3" />
                        </a-form-item>
                    </a-col>
                    
                    <a-col :span="12">
                        <a-form-item :label="t('guesthouse.checkin.phone')">
                            <a-input v-model:value="checkInForm.phone" size="large" class="rounded-3" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('guesthouse.checkin.id_card')">
                            <a-input v-model:value="checkInForm.id_card" size="large" class="rounded-3" />
                        </a-form-item>
                    </a-col>

                    <a-col :span="24">
                        <a-form-item :label="t('guesthouse.checkin.nationality')">
                            <a-input v-model:value="checkInForm.nationality" size="large" class="rounded-3" />
                        </a-form-item>
                    </a-col>
                    
                    <a-col :span="24">
                        <a-form-item :label="t('guesthouse.fields.checkin')">
                            <a-input v-model:value="checkInForm.check_in" type="datetime-local" size="large" class="rounded-3" />
                        </a-form-item>
                    </a-col>

                    <a-col :span="12">
                        <a-form-item :label="t('guesthouse.booking.deposit') + ' ($)'">
                            <a-input-number v-model:value="checkInForm.deposit_amount" :min="0" size="large" class="w-100 rounded-3" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('guesthouse.checkin.duration')">
                            <a-input-number v-model:value="checkInForm.expected_duration" :min="1" size="large" class="w-100 rounded-3" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

        <!-- ─── Check-out Modal ─────────────────────────────────────────────────────── -->
        <a-modal v-model:open="checkOutModalVisible" :title="t('guesthouse.booking.checkout')" @ok="handleCheckOut" centered class="premium-modal">
            <div v-if="selectedBooking" class="pt-2">
                <div class="checkout-summary mb-4 border rounded-4 p-3 bg-light-subtle">
                    <a-space direction="vertical" class="w-100" :size="12">
                        <div class="d-flex justify-content-between align-items-center">
                            <a-typography-text type="secondary" strong class="text-uppercase" style="font-size: 10px;">Guest:</a-typography-text>
                            <a-typography-text strong class="fs-5">{{ selectedBooking.guest.full_name }}</a-typography-text>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <a-typography-text type="secondary" strong class="text-uppercase" style="font-size: 10px;">Room:</a-typography-text>
                            <a-typography-text strong class="text-primary fs-5">#{{ selectedBooking.room.room_number }}</a-typography-text>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <a-typography-text type="secondary" strong class="text-uppercase" style="font-size: 10px;">Stay:</a-typography-text>
                            <a-typography-text strong>{{ formatDate(selectedBooking.check_in) }}</a-typography-text>
                        </div>
                    </a-space>
                    
                    <a-divider class="my-3" />
                    
                    <a-space direction="vertical" class="w-100" :size="8">
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-primary-subtle">
                            <a-typography-text type="primary" strong>Planned Duration:</a-typography-text>
                            <a-typography-text strong class="text-primary">{{ selectedBooking.expected_duration }}{{ selectedBooking.booking_type === 'hourly' ? 'h' : 'd' }}</a-typography-text>
                        </div>
                        <div class="d-flex justify-content-between align-items-center px-2">
                            <a-typography-text type="secondary" strong>Actual Time:</a-typography-text>
                            <a-typography-text strong>{{ calculateDuration(selectedBooking.check_in) }}</a-typography-text>
                        </div>
                        <div v-if="calculateOvertime(selectedBooking) > 0" class="d-flex justify-content-between align-items-center px-2 text-danger">
                            <a-typography-text type="danger" strong class="text-uppercase" style="font-size: 10px;">Overtime / លើសម៉ោង:</a-typography-text>
                            <a-typography-text strong>{{ calculateOvertime(selectedBooking) }} {{ selectedBooking.booking_type === 'hourly' ? 'h' : 'd' }}</a-typography-text>
                        </div>
                    </a-space>
                </div>
                
                <div class="total-bill-banner mb-4 p-4 rounded-4 text-center" style="background: var(--ant-color-success-bg); border: 2px solid var(--ant-color-success-border);">
                    <a-typography-text strong class="text-success h6 d-block mb-1">TOTAL BILL:</a-typography-text>
                    <a-typography-text strong class="text-success display-6">${{ calculateLivePrice(selectedBooking) }}</a-typography-text>
                </div>
                
                <a-form layout="vertical">
                    <a-form-item label="Check-out Time">
                        <a-input v-model:value="checkOutForm.check_out" type="datetime-local" size="large" class="rounded-3" />
                    </a-form-item>
                    <a-form-item label="Payment Method">
                        <a-select v-model:value="paymentForm.payment_method" size="large" class="w-100 rounded-3">
                            <a-select-option value="cash">💵 Cash</a-select-option>
                            <a-select-option value="aba">🏦 ABA Bank</a-select-option>
                            <a-select-option value="wing">💸 Wing</a-select-option>
                            <a-select-option value="card">💳 Card</a-select-option>
                        </a-select>
                    </a-form-item>
                </a-form>
                
                <a-alert type="info" show-icon class="rounded-3">
                    <template #message>Final bill is calculated automatically based on exit time.</template>
                </a-alert>
            </div>
        </a-modal>

        <!-- ─── Stay Detail Modal ───────────────────────────────────────────────────── -->
        <a-modal v-model:open="detailModalVisible" title="Stay Details / ព័ត៌មានការស្នាក់នៅ" :footer="null" width="620px" centered class="premium-modal">
            <div v-if="showingBookingDetail" class="pt-2">
                <div class="detail-header-card mb-4 p-4 border rounded-4 bg-light-subtle">
                    <a-space align="center" size="large">
                        <div class="room-number-badge large shadow-sm">
                            {{ showingBookingDetail.room.room_number }}
                        </div>
                        <a-space direction="vertical" :size="4">
                            <a-typography-title :level="3" class="mb-0 fw-black text-body">{{ showingBookingDetail.guest.full_name }}</a-typography-title>
                            <a-space :size="8">
                                <a-tag :color="showingBookingDetail.booking_type === 'hourly' ? 'orange' : 'blue'" class="rounded-pill border-0 fw-bold text-uppercase" style="font-size: 10px;">{{ showingBookingDetail.booking_type }}</a-tag>
                                <a-tag :color="getStatusColor(showingBookingDetail.status)" class="rounded-pill border-0 fw-bold text-uppercase" style="font-size: 10px;">{{ showingBookingDetail.status }}</a-tag>
                            </a-space>
                        </a-space>
                    </a-space>
                </div>

                <a-row :gutter="[24, 24]" class="mb-4">
                    <a-col :span="12">
                        <a-typography-text type="secondary" strong class="text-uppercase d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Check-in Time</a-typography-text>
                        <a-typography-text strong class="fs-6">{{ formatDate(showingBookingDetail.check_in) }}</a-typography-text>
                    </a-col>
                    <a-col :span="12">
                        <a-typography-text type="secondary" strong class="text-uppercase d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Check-out Time</a-typography-text>
                        <a-typography-text strong class="fs-6">{{ showingBookingDetail.check_out ? formatDate(showingBookingDetail.check_out) : 'STILL ACTIVE' }}</a-typography-text>
                    </a-col>
                    <a-col :span="12">
                        <a-typography-text type="secondary" strong class="text-uppercase d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Nationality</a-typography-text>
                        <a-typography-text strong class="fs-6 text-uppercase">{{ showingBookingDetail.guest.nationality || 'N/A' }}</a-typography-text>
                    </a-col>
                    <a-col :span="12">
                        <a-typography-text type="secondary" strong class="text-uppercase d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Phone Number</a-typography-text>
                        <a-typography-text strong class="fs-6">{{ showingBookingDetail.guest.phone || 'N/A' }}</a-typography-text>
                    </a-col>
                    <a-col :span="12">
                        <a-typography-text type="secondary" strong class="text-uppercase d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Expected Stay</a-typography-text>
                        <a-typography-text strong class="fs-6">{{ showingBookingDetail.expected_duration }} {{ showingBookingDetail.booking_type === 'hourly' ? 'Hours' : 'Days' }}</a-typography-text>
                    </a-col>
                    <a-col :span="12">
                        <a-typography-text type="secondary" strong class="text-uppercase d-block mb-1" style="font-size: 10px; letter-spacing: 0.5px;">Deposit</a-typography-text>
                        <a-typography-text strong class="fs-6 text-success">${{ showingBookingDetail.deposit_amount || 0 }}</a-typography-text>
                    </a-col>
                </a-row>

                <a-divider v-if="showingBookingDetail.invoice" class="my-4" />

                <div v-if="showingBookingDetail.invoice" class="final-invoice-box p-4 rounded-4" style="background: var(--ant-color-success-bg); border: 1px solid var(--ant-color-success-border);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <a-typography-text strong class="text-success fs-5">GRAND TOTAL / សរុប:</a-typography-text>
                        <a-typography-text strong class="text-success h2 mb-0">${{ showingBookingDetail.invoice.total_amount }}</a-typography-text>
                    </div>
                    <div v-if="showingBookingDetail.payment" class="text-end">
                        <a-typography-text type="secondary" italic style="font-size: 11px;">
                            Paid via {{ showingBookingDetail.payment.payment_method.toUpperCase() }} at {{ formatDate(showingBookingDetail.payment.paid_at) }}
                        </a-typography-text>
                    </div>
                </div>
                
                <div v-else-if="showingBookingDetail.status === 'active'" class="pt-3">
                    <a-button type="primary" size="large" block class="rounded-pill fw-black" style="height: 52px;" @click="showCheckOutModal(showingBookingDetail)">
                        PROCEED TO CHECK-OUT
                    </a-button>
                </div>
            </div>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import { 
    LayoutOutlined, 
    HistoryOutlined 
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import dayjs from 'dayjs';
import relativeTime from 'dayjs/plugin/relativeTime';

dayjs.extend(relativeTime);

const { t } = useI18n();

const props = defineProps(['bookings', 'rooms']);

const calculateProgress = (booking) => {
    const start = dayjs(booking.check_in);
    const now = dayjs();
    const elapsedMinutes = now.diff(start, 'minute');
    const totalMinutes = booking.booking_type === 'hourly' 
        ? (booking.expected_duration || 1) * 60 
        : (booking.expected_duration || 1) * 24 * 60;
    
    return Math.round((elapsedMinutes / totalMinutes) * 100);
};

const columns = computed(() => [
    { title: t('guesthouse.fields.room_number'), key: 'room' },
    { title: t('guesthouse.fields.guest'), key: 'guest' },
    { title: t('guesthouse.fields.checkin'), key: 'check_in' },
    { title: t('guesthouse.fields.type'), dataIndex: 'booking_type', key: 'booking_type' },
    { title: t('guesthouse.fields.status'), key: 'status' },
    { title: t('guesthouse.fields.amount'), key: 'payment', align: 'right' },
    { title: t('action.action') || 'Action', key: 'action', align: 'center' },
]);

const activeBookings = computed(() => props.bookings.filter(b => b.status === 'active'));
const cleaningRooms = computed(() => props.rooms.filter(r => r.status === 'cleaning'));
const availableRooms = computed(() => props.rooms.filter(r => r.status === 'available'));

const checkInModalVisible = ref(false);
const checkOutModalVisible = ref(false);
const detailModalVisible = ref(false);
const selectedBooking = ref(null);
const showingBookingDetail = ref(null);

const checkInForm = useForm({
    room_id: null,
    full_name: '',
    phone: '',
    id_card: '',
    nationality: 'Khmer',
    booking_type: 'hourly',
    check_in: dayjs().format('YYYY-MM-DDTHH:mm'),
    deposit_amount: 0,
    expected_duration: 1,
});

const checkOutForm = useForm({
    check_out: dayjs().format('YYYY-MM-DDTHH:mm'),
});

const paymentForm = useForm({
    payment_method: 'cash',
    amount: 0,
});

const formatDate = (date) => dayjs(date).format('DD MMM, YYYY HH:mm');
const calculateDuration = (date) => dayjs(date).fromNow(true);

const getStatusColor = (status) => {
    const statusMap = { active: 'processing', completed: 'success', cancelled: 'error' };
    return statusMap[status] || 'default';
};

const calculateOvertime = (booking) => {
    if (!booking) return 0;
    const start = dayjs(booking.check_in);
    const now = dayjs();
    
    if (booking.booking_type === 'hourly') {
        const actualHours = Math.ceil(now.diff(start, 'minute') / 60);
        return Math.max(0, actualHours - booking.expected_duration);
    } else {
        const actualDays = Math.ceil(now.diff(start, 'hour') / 24);
        return Math.max(0, actualDays - booking.expected_duration);
    }
};

const calculateLivePrice = (booking) => {
    if (!booking) return 0;
    const start = dayjs(booking.check_in);
    const now = dayjs();
    let amount = 0;
    
    if (booking.booking_type === 'hourly') {
        const hours = Math.max(1, Math.ceil(now.diff(start, 'minute') / 60));
        amount = hours * (booking.room?.hourly_price || 0);
    } else {
        const days = Math.max(1, Math.ceil(now.diff(start, 'hour') / 24));
        amount = days * (booking.room?.daily_price || 0);
    }
    
    return (amount - (booking.deposit_amount || 0)).toFixed(2);
};

const showCheckInModal = () => {
    checkInForm.reset();
    checkInForm.check_in = dayjs().format('YYYY-MM-DDTHH:mm');
    checkInModalVisible.value = true;
};

const handleCheckIn = () => {
    checkInForm.post(route('guesthouse.bookings.check-in'), {
        onSuccess: () => {
            checkInModalVisible.value = false;
            message.success('Check-in complete');
        }
    });
};

const showCheckOutModal = (booking) => {
    detailModalVisible.value = false;
    selectedBooking.value = booking;
    checkOutForm.check_out = dayjs().format('YYYY-MM-DDTHH:mm');
    checkOutModalVisible.value = true;
};

const showBookingDetail = (booking) => {
    showingBookingDetail.value = booking;
    detailModalVisible.value = true;
};

const handleCheckOut = () => {
    checkOutForm.post(route('guesthouse.bookings.check-out', selectedBooking.value.id), {
        onSuccess: () => {
            checkOutModalVisible.value = false;
            message.success('Check-out complete');
        }
    });
};

const markRoomCleaned = (id) => {
    router.post(route('guesthouse.rooms.mark-available', id), {}, {
        onSuccess: () => message.success('Room is now available')
    });
};
</script>

<style scoped>
.booking-card {
    transition: all 0.3s ease;
    position: relative;
}

.booking-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0,0,0,0.08) !important;
}

.room-number-badge {
    width: 48px;
    height: 48px;
    background: var(--ant-color-primary-bg);
    color: var(--ant-color-primary);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    font-size: 18px;
}

.room-number-badge.large {
    width: 64px;
    height: 64px;
    font-size: 24px;
    background: var(--ant-color-primary);
    color: white;
    border-radius: 18px;
}

.deposit-banner {
    border: 1px solid var(--ant-color-success-border);
    border-radius: 12px;
    padding: 6px 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--ant-color-success-bg);
}

.checkout-btn {
    font-weight: 900;
    letter-spacing: 0.5px;
}

.premium-modal :deep(.ant-modal-content) {
    border-radius: 24px;
    overflow: hidden;
}

.premium-modal :deep(.ant-modal-header) {
    padding: 24px 24px 0;
    border: none;
}

.premium-modal :deep(.ant-modal-title) {
    font-weight: 900;
    font-size: 20px;
}

.premium-modal :deep(.ant-modal-body) {
    padding: 24px;
}
</style>







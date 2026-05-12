<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    CreditCardOutlined, 
    UserOutlined, 
    CheckCircleOutlined,
    ClockCircleOutlined,
    DollarCircleOutlined,
    FilterOutlined,
    PlusOutlined,
    CalendarOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    assignments: Array,
    paymentMethods: Array,
    filter: String,
    academicYears: Array,
    selectedAyId: Number
})

const currentFilter = ref(props.filter)
const filterAyId = ref(props.selectedAyId)
const payModal = reactive({ visible: false, assignment: null })
const payForm = reactive({
    assignment_id: null,
    payment_method_id: null,
    amount_paid: 0,
    remarks: ''
})

const handleAyChange = () => {
    router.get(route('educational.dms.payments'), { 
        academic_year_id: filterAyId.value,
        filter: currentFilter.value 
    }, { preserveState: true })
}

const handleFilterChange = (val) => {
    router.get(route('educational.dms.payments'), { 
        filter: val,
        academic_year_id: filterAyId.value
    }, { preserveState: true })
}

const openPayModal = (assignment) => {
    payModal.assignment = assignment
    payForm.assignment_id = assignment.id
    payForm.amount_paid = assignment.balance
    payModal.visible = true
}

const handlePaySubmit = () => {
    router.post(route('educational.dms.payments.store'), payForm, {
        onSuccess: () => {
            payModal.visible = false
            payForm.remarks = ''
        }
    })
}

const formatDate = (date) => date ? dayjs(date).format('DD MMM YYYY, HH:mm') : '-'

const columns = [
    { title: t('student'), key: 'student' },
    { title: t('stay_info'), key: 'info' },
    { title: t('fee_status'), key: 'fee', align: 'right' },
    { title: t('status'), key: 'status', align: 'center' },
    { title: t('action'), key: 'action', align: 'center', width: 120 },
]

const getStatusColor = (status) => {
    switch (status) {
        case 'paid': return 'success'
        case 'partial': return 'warning'
        default: return 'error'
    }
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('dormitory_payments') || 'Dormitory Payments'">
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader :title="t('dms_payment_management_kh') || 'គ្រប់គ្រងការបង់ប្រាក់ (Payment Management)'">
                <template #extra>
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                            <CalendarOutlined class="text-slate-400" />
                            <a-select 
                                 v-model:value="filterAyId" 
                                @change="handleAyChange"
                                :bordered="false"
                                class="min-w-[150px] !text-xs"
                                size="small"
                            >
                                <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                                    {{ ay.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <a-radio-group v-model:value="currentFilter" @change="(e) => handleFilterChange(e.target.value)" button-style="solid" class="premium-radio">
                            <a-radio-button value="all" class="px-4">{{ t('all') || 'All' }}</a-radio-button>
                            <a-radio-button value="pending" class="px-4">{{ t('pending') || 'Pending' }}</a-radio-button>
                        </a-radio-group>
                    </div>
                </template>
            </PageHeader>

            <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                <a-table 
                    :dataSource="assignments" 
                    :columns="columns" 
                    :pagination="{ pageSize: 15, class: 'premium-pagination' }"
                    class="premium-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="flex items-center gap-4">
                                <a-avatar :src="record.student?.user_information?.avatar ? `/storage/${record.student.user_information.avatar}` : null" :size="44" class="shadow-lg !rounded-xl ring-4 ring-slate-50 dark:ring-white/5">
                                    <UserOutlined />
                                </a-avatar>
                                 <div class="flex flex-col gap-0.5 min-w-0">
                                    <a-typography-text class="!text-sm truncate">{{ record.student?.user_information?.full_name_kh }}</a-typography-text>
                                    <a-typography-text type="secondary" class="!text-[10px]">{{ record.student?.code }}</a-typography-text>
                                </div>
                            </div>
                        </template>

                         <template v-else-if="column.key === 'info'">
                            <div class="flex flex-col gap-1 py-1">
                                <a-typography-text type="primary" class="!inline-flex !px-2 !py-0.5 !rounded-lg !bg-blue-500/10 !text-[9px] !w-fit">
                                    {{ record.bed?.room?.dormitory?.name }}
                                </a-typography-text>
                                <div class="flex items-center gap-2">
                                    <a-typography-text class="!text-xs">Room {{ record.bed?.room?.room_number }}</a-typography-text>
                                    <a-typography-text type="secondary" class="!px-1.5 !py-0.5 !rounded-md !bg-slate-100 dark:!bg-white/10 !text-[9px]">#{{ record.bed?.bed_number.split(' ').pop() }}</a-typography-text>
                                </div>
                                <a-typography-text type="secondary" class="!text-[10px]">{{ record.academic_year?.name }}</a-typography-text>
                            </div>
                        </template>

                         <template v-else-if="column.key === 'fee'">
                            <div class="flex flex-col items-end gap-1">
                                <div class="flex items-center gap-2">
                                    <a-typography-text v-if="record.total_paid > 0" delete type="secondary" class="!text-[10px]">${{ record.admin_fee }}</a-typography-text>
                                    <a-typography-text v-else class="!text-sm">${{ record.admin_fee }}</a-typography-text>
                                    <a-typography-text v-if="record.total_paid > 0" class="!text-base" :style="{ color: token.colorPrimary }">${{ record.total_paid }}</a-typography-text>
                                </div>
                                <a-typography-text v-if="record.balance > 0" type="danger" class="!px-2 !py-0.5 !rounded-lg !bg-red-500/10 !text-[10px]">
                                    {{ t('balance_due') || 'Balance' }}: ${{ record.balance }}
                                </a-typography-text>
                            </div>
                        </template>

                         <template v-else-if="column.key === 'status'">
                            <a-typography-text v-if="record.status_calc === 'paid'" class="!px-3 !py-1 !rounded-full !bg-emerald-500/10 !text-emerald-500 !text-[10px]">
                                {{ record.status_calc }}
                            </a-typography-text>
                            <a-typography-text v-else-if="record.status_calc === 'partial'" class="!px-3 !py-1 !rounded-full !bg-amber-500/10 !text-amber-500 !text-[10px]">
                                {{ record.status_calc }}
                            </a-typography-text>
                            <a-typography-text v-else class="!px-3 !py-1 !rounded-full !bg-red-500/10 !text-red-500 !text-[10px]">
                                {{ record.status_calc }}
                            </a-typography-text>
                        </template>

                        <template v-else-if="column.key === 'action'">
                             <div class="flex justify-center">
                                <button v-if="record.status_calc !== 'paid'" @click="openPayModal(record)"
                                    class="flex items-center gap-2 px-4 py-2 rounded-xl bg-primary text-white text-[10px] transition-all hover:scale-105 active:scale-95 shadow-lg shadow-primary/30"
                                    :style="{ background: token.colorPrimary }">
                                    <PlusOutlined /> {{ t('pay_now') || 'Pay Now' }}
                                </button>
                                <a-typography-text v-else class="!text-emerald-500 !text-[10px] flex items-center gap-1.5">
                                    <CheckCircleOutlined class="text-xs" /> {{ t('completed') || 'Completed' }}
                                </a-typography-text>
                            </div>
                        </template>
                    </template>
                </a-table>
            </div>
        </div>

        <!-- Payment Modal -->
        <a-modal v-model:open="payModal.visible" :title="t('record_dormitory_payment') || 'Record Dormitory Payment'" @ok="handlePaySubmit" centered class="premium-modal">
            <div v-if="payModal.assignment" class="py-6 space-y-8">
                 <div class="p-6 rounded-[2rem] bg-slate-50 dark:bg-white/5 border-2 border-dashed dark:border-slate-800 space-y-4">
                    <div class="flex justify-between items-center">
                        <a-typography-text type="secondary" class="!text-[10px]">{{ t('student') }}</a-typography-text>
                        <a-typography-text class="!text-sm">{{ payModal.assignment.student?.user_information?.full_name_kh }}</a-typography-text>
                    </div>
                    <div class="flex justify-between items-center">
                        <a-typography-text type="secondary" class="!text-[10px]">{{ t('total_fee') }}</a-typography-text>
                        <a-typography-text class="!text-sm">${{ payModal.assignment.admin_fee }}</a-typography-text>
                    </div>
                    <div class="h-px bg-slate-200 dark:bg-slate-800"></div>
                    <div class="flex justify-between items-center">
                        <a-typography-text type="danger" class="!text-[10px]">{{ t('balance_due') }}</a-typography-text>
                        <a-typography-text type="danger" class="!text-2xl">${{ payModal.assignment.balance }}</a-typography-text>
                    </div>
                </div>

                <a-form layout="vertical" class="space-y-6">
                    <a-form-item :label="t('payment_method')" required>
                        <a-select v-model:value="payForm.payment_method_id" :placeholder="t('select_method')" class="w-full">
                            <a-select-option v-for="pm in paymentMethods" :key="pm.id" :value="pm.id">
                                {{ pm.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                    <a-form-item :label="t('amount_to_pay')" required>
                        <a-input-number v-model:value="payForm.amount_paid" :min="0" :max="payModal.assignment?.balance" class="w-full !rounded-xl" size="large" prefix="$" />
                    </a-form-item>
                    <a-form-item :label="t('remarks')">
                        <a-textarea v-model:value="payForm.remarks" :rows="3" class="!rounded-[1.5rem] !p-4" placeholder="..." />
                    </a-form-item>
                </a-form>
            </div>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
 :deep(.ant-table-thead > tr > th) {
    @apply !bg-slate-50 dark:!bg-slate-800/50 !text-slate-400 !text-[10px] !border-b dark:!border-slate-800;
}
:deep(.ant-table-row) {
    @apply hover:!bg-slate-50/50 dark:hover:!bg-white/5;
}
:deep(.ant-table-cell) {
    @apply dark:!text-slate-300 dark:!border-slate-800 !py-6;
}

:deep(.premium-pagination) {
    @apply !m-8;
}

 :deep(.premium-radio .ant-radio-button-wrapper) {
    @apply !h-auto !py-1.5 !px-4 !rounded-xl !border-none !bg-white dark:!bg-white/5 shadow-sm !text-[10px] !text-slate-400 transition-all !mx-0.5;
}
:deep(.premium-radio .ant-radio-button-wrapper-checked) {
    background-color: v-bind('token.colorPrimary + "1a"') !important;
    color: v-bind('token.colorPrimary') !important;
}
:deep(.dark .premium-radio .ant-radio-button-wrapper-checked) {
    background-color: v-bind('token.colorPrimary + "33"') !important;
}

:deep(.ant-select-selector) {
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}

:deep(.ant-modal-content) {
    @apply !rounded-[3rem] !p-8 dark:!bg-antdark;
}
:deep(.ant-modal-header) {
    @apply !p-0 !mb-4 dark:!bg-antdark dark:!border-slate-800;
}
 :deep(.ant-modal-title) {
    @apply !text-xl dark:!text-white;
}

 :deep(.ant-form-item-label label) {
    @apply !text-[10px] !text-slate-400;
}
</style>







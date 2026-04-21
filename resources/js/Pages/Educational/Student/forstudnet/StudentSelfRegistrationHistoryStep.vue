<template>
    <div class="student-history-modern">
        <div class="flex items-center justify-between mb-6">
            <a-typography-title :level="4" class="!m-0 !font-black !text-slate-800">
                ប្រវត្តិការចុះឈ្មោះ (My Enrollments)
            </a-typography-title>
            <a-tag color="blue" class="!rounded-full px-3">Student View</a-tag>
        </div>

        <!-- Progress Overview -->
        <div class="registration-list space-y-4">
            <div v-for="record in props.history" :key="record.id" 
                 class="history-card-premium p-6 rounded-[32px] border border-slate-100 bg-white shadow-sm hover:shadow-md transition-all">
                
                <a-row :gutter="[16, 16]" align="middle">
                    <!-- Title & Identity -->
                    <a-col :xs="24" :md="8">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                                <BankOutlined />
                            </div>
                            <div>
                                <div class="font-black text-slate-800 text-md truncate max-w-[200px]">
                                    {{ record.major_degree_level?.major?.name }}
                                </div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                                    {{ record.academic_year?.name }} | ឆ្នាំទី {{ record.year_level }}
                                </div>
                            </div>
                        </div>
                    </a-col>

                    <!-- Status & Enrolled Classes -->
                    <a-col :xs="12" :md="6">
                        <div class="flex flex-col gap-2">
                             <a-tag :color="getStatusColor(record.status)" class="!rounded-full !px-3 font-bold w-fit">
                                {{ record.status.toUpperCase() }}
                            </a-tag>
                            <div class="flex flex-wrap gap-1">
                                <template v-if="record.enrollments?.length">
                                    <a-tag v-for="en in record.enrollments" :key="en.id" color="processing" class="!m-0 !text-[10px]">
                                        {{ en.curriculum?.name }}
                                    </a-tag>
                                </template>
                                <span v-else class="text-[11px] text-slate-300 italic">មិនទាន់មានថ្នាក់</span>
                            </div>
                        </div>
                    </a-col>

                    <!-- Financial Summary -->
                    <a-col :xs="12" :md="6">
                        <div class="text-right md:text-left">
                            <div class="text-[11px] font-bold text-slate-400 uppercase mb-1">សមតុល្យត្រូវបង់ (Balance)</div>
                            <div class="text-lg font-black" :class="record.balance > 0 ? 'text-red-500' : 'text-emerald-500'">
                                {{ formatCurrency(record.balance) }}
                            </div>
                        </div>
                    </a-col>

                    <!-- Actions -->
                    <a-col :xs="24" :md="4">
                        <div class="flex justify-end gap-2">
                            <a-tooltip title="ព័ត៌មានលម្អិត">
                                <a-button shape="circle" class="!flex items-center justify-center !border-slate-100 shadow-sm" @click="showDetail(record)">
                                    <InfoCircleOutlined class="text-slate-500" />
                                </a-button>
                            </a-tooltip>
                            <a-tooltip title="ប្រវត្តិបង់ប្រាក់">
                                <a-button shape="circle" class="!flex items-center justify-center !border-slate-100 shadow-sm" @click="showPaymentHistory(record)">
                                    <HistoryOutlined class="text-slate-500" />
                                </a-button>
                            </a-tooltip>
                            <a-button v-if="record.balance > 0" type="primary" size="small" shape="round" 
                                       class="!bg-emerald-500 !border-none !font-bold shadow-lg shadow-emerald-100" 
                                       @click="$emit('open-payment', record)">
                                បង់ប្រាក់
                            </a-button>
                        </div>
                    </a-col>
                </a-row>
            </div>

            <!-- Empty State -->
            <div v-if="!props.history?.length" class="text-center py-20 bg-slate-50 rounded-[40px] border border-dashed border-slate-200">
                <a-empty description="មិនមានទិន្នន័យចុះឈ្មោះទេ" />
            </div>
        </div>

        <!-- Detail Modal -->
        <a-modal v-model:open="detailVisible" width="500px" :footer="null" centered class="premium-modal">
            <template #title>
                <div class="flex items-center gap-2">
                    <InfoCircleOutlined class="text-blue-500" />
                    <span>ព័ត៌មានលម្អិតនៃកិច្ចសន្យា</span>
                </div>
            </template>
            <div v-if="selectedReg" class="space-y-4 pt-4">
                <div class="p-6 bg-slate-50 rounded-[28px]">
                    <div class="flex justify-between mb-4">
                        <span class="text-slate-400">ឆ្នាំសិក្សា</span>
                        <span class="font-bold">{{ selectedReg.academic_year?.name }}</span>
                    </div>
                    <div class="flex justify-between mb-4">
                        <span class="text-slate-400">ជំនាញ</span>
                        <span class="font-bold text-blue-600">{{ selectedReg.major_degree_level?.major?.name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">ឆ្នាំទី</span>
                        <a-tag color="blue">ឆ្នាំទី {{ selectedReg.year_level }}</a-tag>
                    </div>
                </div>

                <div class="p-6 border border-slate-100 rounded-[28px] space-y-3">
                    <div class="flex justify-between text-sm">
                        <span>តម្លៃសិក្សាសរុប</span>
                        <span class="font-bold">{{ formatCurrency(selectedReg.total_fee) }}</span>
                    </div>
                    <div v-if="selectedReg.scholarship_percentage > 0" class="flex justify-between text-sm text-emerald-600">
                        <span>អាហារូបករណ៍ ({{ selectedReg.scholarship_percentage }}%)</span>
                        <span class="font-bold">-{{ formatCurrency(selectedReg.total_fee * selectedReg.scholarship_percentage / 100) }}</span>
                    </div>
                    <div v-if="selectedReg.discount_amount > 0" class="flex justify-between text-sm text-orange-500">
                        <span>បញ្ចុះតម្លៃបន្ថែម</span>
                        <span class="font-bold">-{{ formatCurrency(selectedReg.discount_amount) }}</span>
                    </div>
                    <a-divider class="!my-2" />
                    <div class="flex justify-between items-center">
                        <span class="font-bold">តម្លៃត្រូវបង់ផ្ដាច់</span>
                        <span class="text-xl font-black text-slate-800">{{ formatCurrency(selectedReg.final_fee) }}</span>
                    </div>
                </div>

                <div class="p-6 bg-emerald-50 rounded-[28px] flex justify-between items-center">
                    <span class="text-emerald-700 font-bold uppercase text-[11px] tracking-widest">បានបង់រួច</span>
                    <span class="text-xl font-black text-emerald-600">{{ formatCurrency(selectedReg.final_fee - selectedReg.balance) }}</span>
                </div>
            </div>
        </a-modal>

        <!-- Payment History Modal -->
        <a-modal v-model:open="historyVisible" title="ប្រវត្តិការបង់ប្រាក់" :footer="null" width="800px" centered>
            <a-table 
                :data-source="selectedReg?.payments || []" 
                :columns="paymentColumns" 
                size="small" 
                :pagination="false"
                bordered
                class="premium-table"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'amount'">
                        <span class="font-black text-emerald-600">{{ formatCurrency(record.amount_paid) }}</span>
                    </template>
                    <template v-else-if="column.key === 'receipt'">
                        <a-image v-if="record.receipt_image" :width="50" class="rounded-xl"
                                 :src="record.receipt_image.startsWith('http') ? record.receipt_image : '/storage/' + record.receipt_image" />
                        <span v-else class="text-[10px] text-slate-300">No Receipt</span>
                    </template>
                    <template v-else-if="column.key === 'verify'">
                        <a-tag :color="record.verify_status === 'verified' ? 'success' : record.verify_status === 'rejected' ? 'error' : 'warning'" class="!rounded-full font-bold">
                            {{ record.verify_status?.toUpperCase() }}
                        </a-tag>
                    </template>
                    <template v-else-if="column.key === 'action'">
                        <a-button type="link" size="small" @click="printInvoice(record.id)" class="!flex items-center gap-1 !p-0">
                            <PrinterOutlined class="text-blue-500" />
                            <span>បោះពុម្ព</span>
                        </a-button>
                    </template>
                </template>
            </a-table>

            <!-- 📄 Multi-Invoice Button -->
            <div class="mt-6 flex justify-end" v-if="selectedReg?.enrollments?.length">
                <a-button type="dashed" block @click="printEnrollmentInvoice(selectedReg.enrollments[0].id)" 
                          class="!h-12 !rounded-2xl !font-bold hover:!text-blue-600 hover:!border-blue-600">
                    <template #icon><PrinterOutlined /></template>
                    បោះពុម្ពវិក្កយបត្រសរុប (Print All Invoices)
                </a-button>
            </div>
        </a-modal>
    </div>
</template>

<script setup>
import { ref } from 'vue'
import { 
    BankOutlined, 
    InfoCircleOutlined, 
    HistoryOutlined, 
    DollarCircleOutlined,
    PrinterOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    history: { type: Array, default: () => [] }
})

const emit = defineEmits(['open-payment'])

const detailVisible = ref(false)
const historyVisible = ref(false)
const selectedReg = ref(null)

const paymentColumns = [
    { title: 'កាលបរិច្ឆេទ', dataIndex: 'payment_date', key: 'date' },
    { title: 'ចំនួនទឹកប្រាក់', key: 'amount' },
    { title: 'វិធីសាស្ត្រ', dataIndex: 'payment_method' },
    { title: 'លេខយោង', dataIndex: 'transaction_ref' },
    { title: 'វិក្កយបត្រ', key: 'receipt' },
    { title: 'ស្ថានភាព', key: 'verify' },
    { title: 'សកម្មភាព', key: 'action' }
]

const showDetail = (record) => {
    selectedReg.value = record
    detailVisible.value = true
}

const showPaymentHistory = (record) => {
    selectedReg.value = record
    historyVisible.value = true
}

const getStatusColor = (status) => {
    switch (status) {
        case 'paid': return 'success'
        case 'partially_paid': return 'processing'
        default: return 'warning'
    }
}

const printInvoice = (paymentId) => {
    window.open(`/invoice/pdf?student_payment_id=${paymentId}`, '_blank');
}

const printEnrollmentInvoice = (enrollmentId) => {
    window.open(`/invoice/pdf?student_enrollment_id=${enrollmentId}`, '_blank');
}

const formatCurrency = (val) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(val || 0)
}
</script>

<style scoped>
.history-card-premium {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.history-card-premium:hover {
    transform: translateY(-2px);
    border-color: #3b82f633;
}

.premium-modal :deep(.ant-modal-content) {
    border-radius: 40px;
    padding: 24px;
}

.premium-table :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    font-weight: 800;
    text-transform: uppercase;
    font-size: 10px;
    letter-spacing: 1px;
    color: #64748b;
    border-bottom: 2px solid #e2e8f0;
}

.premium-table :deep(.ant-table-row) {
    font-size: 13px;
}
</style>

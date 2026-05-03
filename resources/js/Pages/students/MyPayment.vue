<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    DollarCircleOutlined,
    CalendarOutlined,
    HistoryOutlined,
    PrinterOutlined,
    CheckCircleOutlined,
    ClockCircleOutlined,
    BankOutlined,
    ArrowLeftOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    payments: { type: Object, default: () => ({}) },
    student: { type: Object, default: () => ({}) }
})

const columns = [
    { title: 'កាលបរិច្ឆេទ', dataIndex: 'payment_date', key: 'date' },
    { title: 'ជំនាញ/វគ្គសិក្សា', key: 'major' },
    { title: 'វិធីសាស្ត្រ', dataIndex: 'payment_method', key: 'method' },
    { title: 'លេខយោង', dataIndex: 'transaction_ref', key: 'ref' },
    { title: 'ទឹកប្រាក់បង់ ($)', dataIndex: 'amount_paid', key: 'amount', align: 'right' },
    { title: 'ស្ថានភាព', key: 'status', align: 'center' },
    { title: 'សកម្មភាព', key: 'action', align: 'center' }
]

const formatCurrency = (val) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(val || 0)
}

const handleTableChange = (pag) => {
    router.get(route('student.myPayment'), { page: pag.current }, { preserveState: true })
}

const printReceipt = (record) => {
    window.open(`/invoice/pdf?student_payment_id=${record.id}`, '_blank')
}

const goBack = () => {
    router.get(route('student.home'))
}
</script>

<template>
    <AuthenticatedLayout title="ប្រវត្តិបង់ប្រាក់">
        <div class="max-w-7xl mx-auto p-4 md:p-8">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
                <div>
                    <a-button type="link" class="!px-0 mb-2 flex items-center gap-2 text-slate-500 hover:text-blue-600" @click="goBack">
                        <ArrowLeftOutlined /> ត្រឡប់ទៅផ្ទាំងគ្រប់គ្រង
                    </a-button>
                    <a-typography-title :level="2" class="!m-0 !font-black !text-slate-800 flex items-center gap-3">
                        <HistoryOutlined class="text-blue-600" /> ប្រវត្តិបង់ប្រាក់សិក្សា
                    </a-typography-title>
                    <a-typography-text type="secondary" class="text-sm font-medium">
                        ពិនិត្យមើលរាល់ប្រតិបត្តិការបង់ប្រាក់ទាំងអស់របស់អ្នក
                    </a-typography-text>
                </div>
                
                <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-green-50 text-green-600 flex items-center justify-center text-xl">
                        <DollarCircleOutlined />
                    </div>
                    <div>
                        <a-typography-text type="secondary" class="text-[10px] font-black uppercase tracking-widest block">សរុបបានបង់</a-typography-text>
                        <a-typography-title :level="4" class="!m-0 !font-black text-slate-800">
                            {{ formatCurrency(student.total_paid_all || 0) }}
                        </a-typography-title>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <a-card :bordered="false" class="premium-table-card !rounded-[32px] shadow-xl shadow-slate-200/50 overflow-hidden">
                <a-table 
                    :columns="columns" 
                    :data-source="payments.data" 
                    :pagination="{
                        current: payments.current_page,
                        total: payments.total,
                        pageSize: payments.per_page,
                        showSizeChanger: false
                    }"
                    @change="handleTableChange"
                    row-key="id"
                    :scroll="{ x: 800 }"
                >
                    <!-- Date Column -->
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'date'">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                    <CalendarOutlined />
                                </div>
                                <div class="flex flex-col">
                                    <span class="font-bold text-slate-700">{{ record.payment_date }}</span>
                                    <span class="text-[10px] text-slate-400 uppercase font-bold tracking-tighter">Transaction Date</span>
                                </div>
                            </div>
                        </template>

                        <!-- Major/Course Column -->
                        <template v-if="column.key === 'major'">
                            <div class="max-w-[200px]">
                                <a-typography-text strong class="block truncate text-slate-700">
                                    {{ record.registration?.major_degree_level?.major?.name || record.enrollment?.curriculum?.major_degree_level?.major?.name || 'N/A' }}
                                </a-typography-text>
                                <a-typography-text type="secondary" class="text-[11px]">
                                    {{ record.registration?.academic_year?.name || 'Academic Year' }}
                                </a-typography-text>
                            </div>
                        </template>

                        <!-- Amount Column -->
                        <template v-if="column.key === 'amount'">
                            <span class="font-black text-slate-800 text-lg">
                                ${{ parseFloat(record.amount_paid).toLocaleString() }}
                            </span>
                        </template>

                        <!-- Status Column -->
                        <template v-if="column.key === 'status'">
                            <a-tag v-if="record.verify_status === 'verified'" color="success" class="!rounded-full px-4 py-1 !border-none font-bold">
                                <template #icon><CheckCircleOutlined /></template> ជោគជ័យ
                            </a-tag>
                            <a-tag v-else color="warning" class="!rounded-full px-4 py-1 !border-none font-bold">
                                <template #icon><ClockCircleOutlined /></template> រង់ចាំពិនិត្យ
                            </a-tag>
                        </template>

                        <!-- Action Column -->
                        <template v-if="column.key === 'action'">
                            <a-button type="default" shape="round" class="hover:!text-blue-600 hover:!border-blue-600" @click="printReceipt(record)">
                                <template #icon><PrinterOutlined /></template> បោះពុម្ព
                            </a-button>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.premium-table-card :deep(.ant-table-thead > tr > th) {
    background: #f8fafc;
    color: #64748b;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    border-bottom: 2px solid #f1f5f9;
}

.premium-table-card :deep(.ant-table-tbody > tr > td) {
    padding: 16px 16px;
    border-bottom: 1px solid #f8fafc;
}

.premium-table-card :deep(.ant-table-tbody > tr:hover > td) {
    background: #f1f5f9 !important;
}

.premium-table-card :deep(.ant-pagination-item-active) {
    border-color: #2563eb;
    background: #2563eb;
}

.premium-table-card :deep(.ant-pagination-item-active a) {
    color: #fff;
}
</style>

<script setup>
import { ref } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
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
import { useI18n } from 'vue-i18n'
import Btn from '@/Pages/components/buttons/Btn.vue'
import BtnBack from '@/Pages/components/buttons/BtnBack.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    payments: { type: Object, default: () => ({}) },
    student: { type: Object, default: () => ({}) }
})

const columns = [
    { title: 'កាលបរិច្ឆេទ', dataIndex: 'payment_date', key: 'date' },
    { title: 'ជំនាញ/វគ្គសិក្សា', key: 'major' },
    { title: 'វិធីសាស្ត្រ', dataIndex: 'payment_method', key: 'method' },
    { title: 'លេខយោង', dataIndex: 'transaction_ref', key: 'ref' },
    { title: 'ទឹកប្រាក់បង់ ($)', dataIndex: 'amount_paid', key: 'amount', align: 'center' },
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
</script>

<template>
    <AuthenticatedLayout :header-title="t('payment_history') || 'ប្រវត្តិបង់ប្រាក់'">
        <div class="space-y-8 pb-12">
            <PageHeader :title="t('study_payment_history_kh') || 'ប្រវត្តិបង់ប្រាក់សិក្សា (Payment History)'">
                <template #title>
                    <div class="flex flex-col gap-2">
                        <BtnBack 
                            routeName="student.home" 
                            class="!p-0 !h-auto !bg-transparent !border-none !shadow-none !text-[10px] !text-slate-400 hover:!text-primary transition-colors"
                        />
                        <div class="flex items-center gap-4">
                             <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center text-xl shadow-lg shadow-primary/5"
                                :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                <HistoryOutlined />
                            </div>
                            <a-typography-text class="!text-xl !text-slate-900 dark:!text-white">{{ t('study_payment_history_kh') || 'ប្រវត្តិបង់ប្រាក់សិក្សា' }}</a-typography-text>
                        </div>
                    </div>
                </template>
                <template #extra>
                    <div class="bg-white dark:bg-white/5 p-4 rounded-[2rem] border dark:border-slate-800 shadow-xl flex items-center gap-4 group hover:border-emerald-500/30 transition-all">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl group-hover:scale-110 transition-transform">
                            <DollarCircleOutlined />
                        </div>
                         <div>
                            <a-typography-text type="secondary" class="!text-[9px] !block !mb-0.5">សរុបបានបង់ (Total Paid)</a-typography-text>
                            <a-typography-text class="!text-lg !text-slate-900 dark:!text-white !leading-tight !block">
                                {{ formatCurrency(student.total_paid_all || 0) }}
                            </a-typography-text>
                        </div>
                    </div>
                </template>
            </PageHeader>

            <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                <a-table 
                    :columns="columns" 
                    :data-source="payments.data" 
                    :pagination="{
                        current: payments.current_page,
                        total: payments.total,
                        pageSize: payments.per_page,
                        showSizeChanger: false,
                        class: 'premium-pagination'
                    }"
                    @change="handleTableChange"
                    row-key="id"
                    class="premium-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'date'">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-500 flex items-center justify-center shadow-sm">
                                    <CalendarOutlined />
                                </div>
                                 <div class="flex flex-col gap-0.5 leading-tight">
                                    <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !block">{{ record.payment_date }}</a-typography-text>
                                    <a-typography-text type="secondary" class="!text-[10px] !block !leading-none">Transaction Date</a-typography-text>
                                </div>
                            </div>
                        </template>

                         <template v-if="column.key === 'major'">
                            <div class="flex flex-col gap-1 min-w-[200px]">
                                <a-typography-text class="!text-xs !text-slate-900 dark:!text-white !truncate !block">
                                    {{ record.registration?.major_degree_level?.major?.name || record.enrollment?.curriculum?.major_degree_level?.major?.name || 'N/A' }}
                                </a-typography-text>
                                <a-typography-text type="secondary" class="!text-[9px] !block !leading-none">
                                    {{ record.registration?.academic_year?.name || record.enrollment?.curriculum?.academic_year?.name || 'Academic Year' }}
                                </a-typography-text>
                            </div>
                        </template>

                         <template v-if="column.key === 'method'">
                            <div class="flex items-center gap-2">
                                <BankOutlined class="text-slate-400 text-xs" />
                                <a-typography-text type="secondary" class="!text-[10px] !block">{{ record.payment_method }}</a-typography-text>
                            </div>
                        </template>

                         <template v-if="column.key === 'amount'">
                            <div class="flex items-center justify-center gap-1.5 px-4 py-1.5 rounded-2xl bg-emerald-500/10 text-emerald-500 w-fit mx-auto">
                                <a-typography-text class="!text-base !text-emerald-500 !leading-none !block">${{ parseFloat(record.amount_paid).toLocaleString() }}</a-typography-text>
                            </div>
                        </template>

                         <template v-if="column.key === 'status'">
                            <a-tag v-if="record.verify_status === 'verified'" class="!px-4 !py-1 !rounded-full !bg-emerald-500/10 !text-emerald-500 !text-[10px] !flex !items-center !gap-2 !w-fit !mx-auto !border-none">
                                <CheckCircleOutlined class="text-xs" /> {{ t('verified_kh') || 'ជោគជ័យ' }}
                            </a-tag>
                            <a-tag v-else class="!px-4 !py-1 !rounded-full !bg-amber-500/10 !text-amber-500 !text-[10px] !flex !items-center !gap-2 !w-fit !mx-auto !border-none">
                                <ClockCircleOutlined class="text-xs" /> {{ t('pending_kh') || 'រង់ចាំពិនិត្យ' }}
                            </a-tag>
                        </template>

                         <template v-if="column.key === 'action'">
                            <div class="flex justify-center">
                                <Btn @click="printReceipt(record)"
                                    class="!bg-slate-100 dark:!bg-white/5 !text-slate-600 dark:!text-slate-300 !text-[10px] shadow-sm"
                                    :icon-name="PrinterOutlined"
                                    :text="t('print_kh') || 'បោះពុម្ព'"
                                />
                            </div>
                        </template>
                    </template>
                </a-table>
            </div>
        </div>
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
</style>







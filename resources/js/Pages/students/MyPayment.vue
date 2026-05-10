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
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader :title="t('study_payment_history_kh') || 'ប្រវត្តិបង់ប្រាក់សិក្សា (Payment History)'">
                <template #title>
                    <div class="flex flex-col gap-2">
                        <BtnBack 
                            routeName="student.home" 
                            class="!p-0 !h-auto !bg-transparent !border-none !shadow-none !text-[10px] !font-black !text-slate-400 !uppercase !tracking-widest hover:!text-primary transition-colors"
                        />
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center text-xl shadow-lg shadow-primary/5"
                                :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                <HistoryOutlined />
                            </div>
                            <span class="text-xl font-black text-slate-900 dark:text-white">{{ t('study_payment_history_kh') || 'ប្រវត្តិបង់ប្រាក់សិក្សា' }}</span>
                        </div>
                    </div>
                </template>
                <template #extra>
                    <div class="bg-white dark:bg-white/5 p-4 rounded-[2rem] border dark:border-slate-800 shadow-xl flex items-center gap-4 group hover:border-emerald-500/30 transition-all">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-xl group-hover:scale-110 transition-transform">
                            <DollarCircleOutlined />
                        </div>
                        <div>
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] block mb-0.5">សរុបបានបង់ (Total Paid)</span>
                            <span class="text-lg font-black text-slate-900 dark:text-white leading-tight">
                                {{ formatCurrency(student.total_paid_all || 0) }}
                            </span>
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
                                    <span class="text-sm font-black text-slate-900 dark:text-white">{{ record.payment_date }}</span>
                                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Transaction Date</span>
                                </div>
                            </div>
                        </template>

                        <template v-if="column.key === 'major'">
                            <div class="flex flex-col gap-1 min-w-[200px]">
                                <span class="text-xs font-black text-slate-900 dark:text-white truncate">
                                    {{ record.registration?.major_degree_level?.major?.name || record.enrollment?.curriculum?.major_degree_level?.major?.name || 'N/A' }}
                                </span>
                                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest leading-none">
                                    {{ record.registration?.academic_year?.name || record.enrollment?.curriculum?.academic_year?.name || 'Academic Year' }}
                                </span>
                            </div>
                        </template>

                        <template v-if="column.key === 'method'">
                            <div class="flex items-center gap-2">
                                <BankOutlined class="text-slate-400 text-xs" />
                                <span class="text-[10px] font-black text-slate-600 dark:text-slate-400 uppercase tracking-widest">{{ record.payment_method }}</span>
                            </div>
                        </template>

                        <template v-if="column.key === 'amount'">
                            <div class="flex items-center justify-center gap-1.5 px-4 py-1.5 rounded-2xl bg-emerald-500/10 text-emerald-500 w-fit mx-auto">
                                <span class="text-base font-black leading-none">${{ parseFloat(record.amount_paid).toLocaleString() }}</span>
                            </div>
                        </template>

                        <template v-if="column.key === 'status'">
                            <span v-if="record.verify_status === 'verified'" class="px-4 py-1 rounded-full bg-emerald-500/10 text-emerald-500 text-[10px] font-black uppercase tracking-widest flex items-center gap-2 w-fit mx-auto">
                                <CheckCircleOutlined class="text-xs" /> {{ t('verified_kh') || 'ជោគជ័យ' }}
                            </span>
                            <span v-else class="px-4 py-1 rounded-full bg-amber-500/10 text-amber-500 text-[10px] font-black uppercase tracking-widest flex items-center gap-2 w-fit mx-auto">
                                <ClockCircleOutlined class="text-xs" /> {{ t('pending_kh') || 'រង់ចាំពិនិត្យ' }}
                            </span>
                        </template>

                        <template v-if="column.key === 'action'">
                            <div class="flex justify-center">
                                <Btn @click="printReceipt(record)"
                                    class="!bg-slate-100 dark:!bg-white/5 !text-slate-600 dark:!text-slate-300 !font-black !text-[10px] !uppercase !tracking-widest shadow-sm"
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
    @apply !bg-slate-50 dark:!bg-slate-800/50 !text-slate-400 !font-black !text-[10px] !uppercase !tracking-widest !border-b dark:!border-slate-800;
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







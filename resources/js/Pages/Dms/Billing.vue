<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    DollarCircleOutlined,
    FileTextOutlined,
    CalendarOutlined,
    ArrowRightOutlined,
    DownloadOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'
import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    billingRecords: Array,
    dormitories: Array
})

const formatDate = (date) => date ? dayjs(date).format('DD MMM YYYY, HH:mm') : '-'

const columns = [
    { title: t('room'), key: 'room', fixed: 'left' },
    { title: t('total_amount'), key: 'total_amount', align: 'center' },
    { title: t('generated_date'), key: 'generated_at', align: 'center' },
    { title: t('action'), key: 'action', align: 'center', width: 150 },
]

const exportInvoiceToPDF = (record) => {
    const doc = new jsPDF()
    const roomNum = record.room?.room_number || 'N/A'
    const dormName = record.room?.dormitory?.name || 'N/A'
    
    // Design Elements
    doc.setFillColor(22, 119, 255)
    doc.rect(0, 0, 210, 40, 'F')
    
    doc.setFontSize(28)
    doc.setTextColor(255, 255, 255)
    doc.text('INVOICE', 105, 25, { align: 'center' })
    
    // Company/School Info Placeholder
    doc.setFontSize(10)
    doc.text('Dormitory Management System', 20, 15)
    doc.text(dayjs().format('DD MMM YYYY'), 190, 15, { align: 'right' })
    
    // Invoice Details
    doc.setTextColor(0, 0, 0)
    doc.setFontSize(12)
    doc.text('BILL TO:', 20, 55)
    doc.setFontSize(14)
    doc.text(`${dormName} - Room ${roomNum}`, 20, 63)
    
    doc.setFontSize(10)
    doc.setTextColor(100, 100, 100)
    doc.text(`Invoice ID: INV-${record.id}-${dayjs(record.generated_at).format('YYMM')}`, 190, 63, { align: 'right' })
    
    autoTable(doc, {
        startY: 75,
        head: [['Description', 'Qty', 'Unit Price', 'Total']],
        body: [[`Monthly Room Rent - ${dormName} (Room ${roomNum})`, '1', `$${record.total_amount}`, `$${record.total_amount}`]],
        theme: 'grid',
        headStyles: { fillColor: [22, 119, 255], textColor: 255 },
        styles: { fontSize: 10, cellPadding: 5 }
    })
    
    // Summary
    const finalY = doc.lastAutoTable.finalY + 10
    doc.setFontSize(12)
    doc.setTextColor(0, 0, 0)
    doc.text(`TOTAL AMOUNT:`, 140, finalY + 10)
    doc.setFontSize(16)
    doc.setTextColor(22, 119, 255)
    doc.text(`$${record.total_amount}`, 190, finalY + 10, { align: 'right' })
    
    // Footer
    doc.setTextColor(150, 150, 150)
    doc.setFontSize(9)
    doc.text('Thank you for your stay! Please pay by the 5th of each month.', 105, 280, { align: 'center' })
    
    doc.save(`Invoice_Room_${roomNum}_${dayjs(record.generated_at).format('MMM_YYYY')}.pdf`)
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('dormitory_billing') || 'Dormitory Billing'">
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader :title="t('billing_management_kh') || 'ការគ្រប់គ្រងវិក្កយបត្រ (Billing Management)'">
                <template #extra>
                    <div class="flex items-center gap-4">
                        <button @click="router.get(route('educational.dms.dashboard'))"
                            class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300 font-black text-xs transition-all hover:bg-slate-200 dark:hover:bg-white/10">
                            {{ t('back_to_dashboard') || 'Back to Dashboard' }}
                        </button>
                    </div>
                </template>
            </PageHeader>

            <div class="space-y-6">
                <div class="flex items-center gap-3 px-4">
                    <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] m-0">{{ t('recent_billing_history') || 'Recent Billing History' }}</h3>
                </div>

                <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                    <a-table 
                        :dataSource="billingRecords" 
                        :columns="columns" 
                        :pagination="{ pageSize: 12, showSizeChanger: false, class: 'premium-pagination' }"
                        class="premium-table"
                    >
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'room'">
                                <div class="flex flex-col gap-1 py-1">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-lg bg-primary/10 text-primary text-[9px] font-black uppercase tracking-widest w-fit"
                                        :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                        {{ record.room?.dormitory?.name }}
                                    </span>
                                    <span class="text-sm font-black text-slate-900 dark:text-white leading-tight">Room {{ record.room?.room_number }}</span>
                                </div>
                            </template>
                            
                            <template v-else-if="column.key === 'total_amount'">
                                <div class="flex items-center justify-center gap-1.5 px-4 py-1 rounded-2xl bg-emerald-500/10 text-emerald-500 w-fit mx-auto">
                                    <DollarCircleOutlined class="text-xs" />
                                    <span class="text-base font-black leading-none">{{ record.total_amount }}</span>
                                </div>
                            </template>
                            
                            <template v-else-if="column.key === 'generated_at'">
                                <div class="flex items-center justify-center gap-2 text-[10px] font-black text-slate-400 uppercase tracking-widest">
                                    <CalendarOutlined class="text-slate-300" />
                                    {{ formatDate(record.generated_at) }}
                                </div>
                            </template>
                            
                            <template v-else-if="column.key === 'action'">
                                <div class="flex justify-center">
                                    <button @click="exportInvoiceToPDF(record)"
                                        class="group flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary text-white font-black text-[10px] uppercase tracking-widest transition-all hover:scale-105 active:scale-95 shadow-lg shadow-primary/30"
                                        :style="{ background: token.colorPrimary }">
                                        <DownloadOutlined class="transition-transform group-hover:-translate-y-0.5" />
                                        {{ t('invoice') || 'Invoice' }}
                                    </button>
                                </div>
                            </template>
                        </template>
                    </a-table>
                </div>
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







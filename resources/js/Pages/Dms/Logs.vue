<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    HistoryOutlined,
    UserOutlined,
    LoginOutlined,
    LogoutOutlined,
    HomeOutlined,
    FileTextOutlined,
    CalendarOutlined,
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
    logs: Array,
    academicYears: Array,
    selectedAyId: Number
})

const filterAyId = ref(props.selectedAyId)

const handleFilterChange = () => {
    router.get(route('educational.dms.logs'), { academic_year_id: filterAyId.value }, {
        preserveState: true,
        replace: true
    })
}

const formatDate = (date) => date ? dayjs(date).format('DD MMM YYYY, HH:mm') : '-'

const columns = [
    { title: t('student'), key: 'student', fixed: 'left' },
    { title: t('location'), key: 'room' },
    { title: t('check_in'), key: 'check_in', align: 'center' },
    { title: t('check_out'), key: 'check_out', align: 'center' },
    { title: t('duration'), key: 'duration', align: 'right' },
    { title: t('action'), key: 'action', align: 'center', width: 120 },
]

const exportToPDF = (record) => {
    const doc = new jsPDF()
    const student = record.student?.user_information?.full_name || 'Student'
    const studentKh = record.student?.user_information?.full_name_kh || ''
    
    // Header
    doc.setFontSize(22)
    doc.setTextColor(22, 119, 255)
    doc.text('DORMITORY STAY REPORT', 105, 20, { align: 'center' })
    
    doc.setFontSize(10)
    doc.setTextColor(100, 100, 100)
    doc.text(`Generated on: ${dayjs().format('DD MMM YYYY, HH:mm')}`, 105, 28, { align: 'center' })
    
    // Horizontal Line
    doc.setDrawColor(230, 230, 230)
    doc.line(20, 35, 190, 35)
    
    // Student Info
    doc.setFontSize(12)
    doc.setTextColor(0, 0, 0)
    doc.text('STUDENT INFORMATION', 20, 45)
    
    doc.setFontSize(10)
    doc.text(`Name: ${student} (${studentKh})`, 25, 52)
    doc.text(`ID: ${record.student?.code}`, 25, 58)
    
    // Stay Info
    doc.setFontSize(12)
    doc.text('STAY DETAILS', 20, 75)
    
    doc.setFontSize(10)
    doc.text(`Dormitory: ${record.bed?.room?.dormitory?.name || 'N/A'}`, 25, 82)
    doc.text(`Room: ${record.bed?.room?.room_number || 'N/A'}`, 25, 88)
    doc.text(`Bed: ${record.bed?.bed_number || 'N/A'}`, 25, 94)
    
    // Table
    const tableData = [
        ['Check-in Date', formatDate(record.check_in)],
        ['Check-out Date', record.check_out ? formatDate(record.check_out) : 'Currently Staying'],
        ['Total Duration', getDuration(record.check_in, record.check_out)]
    ]
    
    autoTable(doc, {
        startY: 105,
        head: [['Field', 'Value']],
        body: tableData,
        theme: 'striped',
        headStyles: { fillColor: [22, 119, 255] }
    })
    
    // Footer
    const finalY = doc.lastAutoTable.finalY + 30
    doc.setFontSize(10)
    doc.text('__________________________', 150, finalY, { align: 'center' })
    doc.text('Authorized Signature', 150, finalY + 5, { align: 'center' })
    
    doc.save(`Stay_Report_${student}_${dayjs().format('YYYYMMDD')}.pdf`)
}

const getDuration = (checkIn, checkOut) => {
    if (!checkOut) return '-'
    const diff = dayjs(checkOut).diff(dayjs(checkIn), 'day')
    return diff === 0 ? t('same_day') : `${diff} ${t('days')}`
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('dormitory_history') || 'Dormitory History'">
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader :title="t('check_in_out_logs_kh') || 'កំណត់ហេតុការស្នាក់នៅ (Check-in/Out Logs)'">
                <template #extra>
                    <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                        :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                        <CalendarOutlined class="text-slate-400" />
                        <a-select 
                            v-model:value="filterAyId" 
                            @change="handleFilterChange"
                            :bordered="false"
                            class="min-w-[150px] !font-bold text-xs"
                            size="small"
                        >
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                                {{ ay.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </template>
            </PageHeader>

            <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                <a-table 
                    :dataSource="logs" 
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
                                    <span class="text-sm font-black text-slate-900 dark:text-white truncate">{{ record.student?.user_information?.full_name_kh }}</span>
                                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ record.student?.code }}</span>
                                </div>
                            </div>
                        </template>
                        
                        <template v-else-if="column.key === 'room'">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-blue-500/10 text-blue-500 shadow-sm transition-transform group-hover:scale-110">
                                    <HomeOutlined class="text-xs" />
                                </div>
                                <div class="flex flex-col gap-0.5 leading-tight">
                                    <span class="text-[9px] font-black text-blue-500 uppercase tracking-widest leading-none">{{ record.bed?.room?.dormitory?.name }}</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-black text-slate-900 dark:text-white">Room {{ record.bed?.room?.room_number }}</span>
                                        <span class="px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-white/10 text-[9px] font-black text-slate-500 leading-none">#{{ record.bed?.bed_number.split(' ').pop() }}</span>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'check_in'">
                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-500/10 text-emerald-500 text-[10px] font-black uppercase tracking-widest border border-emerald-500/10">
                                <LoginOutlined class="text-[10px]" />
                                {{ formatDate(record.check_in) }}
                            </div>
                        </template>

                        <template v-else-if="column.key === 'check_out'">
                            <div v-if="record.check_out" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-red-500/10 text-red-500 text-[10px] font-black uppercase tracking-widest border border-red-500/10">
                                <LogoutOutlined class="text-[10px]" />
                                {{ formatDate(record.check_out) }}
                            </div>
                            <span v-else class="px-3 py-1.5 rounded-full bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest">
                                {{ t('currently_staying') || 'Currently Staying' }}
                            </span>
                        </template>

                        <template v-else-if="column.key === 'duration'">
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ getDuration(record.check_in, record.check_out) }}</span>
                        </template>

                        <template v-else-if="column.key === 'action'">
                            <div class="flex justify-center">
                                <button @click="exportToPDF(record)"
                                    class="group flex items-center gap-2 px-6 py-2.5 rounded-xl bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300 font-black text-[10px] uppercase tracking-widest transition-all hover:bg-primary hover:text-white active:scale-95 shadow-sm"
                                    :style="{ '--tw-hover-bg': token.colorPrimary }">
                                    <DownloadOutlined class="transition-transform group-hover:-translate-y-0.5" />
                                    PDF
                                </button>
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

:deep(.ant-select-selector) {
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}
</style>







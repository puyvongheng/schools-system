<script setup>
import { reactive, watch, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { 
    FileSearchOutlined,
    CalendarOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    ClockCircleOutlined,
    SolutionOutlined,
    EnvironmentOutlined,
    BookOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    attendances: Array,
    classes: Array,
    activeClass: Object,
    academicYears: Array,
    semesters: Array,
    filters: Object
})

const filters = reactive({
    curriculum_subject_id: props.filters.curriculum_subject_id ? Number(props.filters.curriculum_subject_id) : (props.classes[0]?.id || null),
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    month: props.filters.month || dayjs().format('YYYY-MM')
})

const handleFilter = () => {
    router.get(route('teachers.students.attendance'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.curriculum_subject_id, handleFilter)
watch(() => filters.month, handleFilter)
watch(() => [filters.academic_year_id, filters.semester_id], () => {
    filters.curriculum_subject_id = null
    handleFilter()
})

const columns = [
    { title: t('student'), key: 'student', width: 250, fixed: 'left' },
    { title: t('date'), dataIndex: 'attendance_date', key: 'date', width: 160 },
    { title: t('session'), dataIndex: 'session', key: 'session', align: 'center', width: 100 },
    { title: t('status'), key: 'status', align: 'center', width: 120 },
    { title: t('remarks'), dataIndex: 'remarks', key: 'remarks' }
]
</script>

<template>
    <Head :title="t('student_attendance') || 'Student Attendance'" />
    <AuthenticatedLayout :header-title="t('student_attendance') || 'Student Attendance'">
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader 
                :title="t('attendance_tracking_kh') || 'តាមដានវត្តមាន (Attendance Tracking)'" 
                :sub-title="activeClass ? `${activeClass.curriculum?.major_degree_level?.major?.name} - ${activeClass.subject?.name}` : ''"
            >
                <template #title>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-2xl shadow-lg shadow-amber-500/30">
                            <FileSearchOutlined />
                        </div>
                        <span class="text-xl font-black text-slate-900 dark:text-white">{{ t('student_attendance') }}</span>
                    </div>
                </template>
                <template #extra>
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                            <CalendarOutlined class="text-slate-400" />
                            <a-select v-model:value="filters.academic_year_id" class="min-w-[150px] !font-bold text-xs" :placeholder="t('academic_year')" allowClear :bordered="false">
                                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </div>
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                            <SolutionOutlined class="text-slate-400" />
                            <a-select v-model:value="filters.semester_id" class="min-w-[120px] !font-bold text-xs" :placeholder="t('semester')" allowClear :bordered="false">
                                <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </div>
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                            <CalendarOutlined class="text-slate-400" />
                            <a-date-picker v-model:value="filters.month" picker="month" value-format="YYYY-MM" class="!bg-transparent !border-none !p-0 !font-bold !text-xs w-[100px]" :allowClear="false" />
                        </div>
                    </div>
                </template>
            </PageHeader>

            <!-- Class Selection Grid -->
            <div class="space-y-4">
                <div class="flex items-center gap-3 px-4">
                    <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] m-0">{{ t('select_class_kh') || 'ជ្រើសរើសថ្នាក់បង្រៀន' }}</h3>
                </div>
                
                <div v-if="classes.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div v-for="c in classes" :key="c.id" 
                        @click="filters.curriculum_subject_id = c.id"
                        class="group relative bg-white dark:bg-antdark rounded-[2rem] border-2 transition-all cursor-pointer overflow-hidden hover:shadow-2xl hover:-translate-y-1"
                        :class="filters.curriculum_subject_id === c.id ? 'border-primary shadow-xl ring-4 ring-primary/5' : 'border-slate-100 dark:border-slate-800'"
                        :style="filters.curriculum_subject_id === c.id ? { borderColor: token.colorPrimary } : {}">
                        
                        <div class="h-1 w-full bg-slate-100 dark:bg-slate-800 group-hover:bg-primary transition-colors"
                            :class="{ 'bg-primary': filters.curriculum_subject_id === c.id }"
                            :style="filters.curriculum_subject_id === c.id ? { background: token.colorPrimary } : {}"></div>
                        
                        <div class="p-6 space-y-4">
                            <div class="flex justify-between items-start">
                                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ c.curriculum?.major_degree_level?.major?.name }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-white/10 text-[9px] font-black text-primary" :style="{ color: token.colorPrimary }">Y{{ c.curriculum?.year_level }}</span>
                            </div>
                            
                            <h4 class="text-sm font-black text-slate-900 dark:text-white line-clamp-2 m-0 group-hover:text-primary transition-colors"
                                :style="filters.curriculum_subject_id === c.id ? { color: token.colorPrimary } : {}">
                                {{ c.subject?.name }}
                            </h4>
                            
                            <div class="pt-4 border-t dark:border-slate-800 flex justify-between items-center">
                                <div class="flex flex-col">
                                    <span class="text-[8px] font-black text-slate-400 uppercase tracking-tighter">Semester</span>
                                    <span class="text-[10px] font-black text-slate-600 dark:text-slate-400">{{ c.curriculum?.semester?.name }}</span>
                                </div>
                                <div class="flex flex-col items-end">
                                    <span class="text-[8px] font-black text-slate-400 uppercase tracking-tighter">Shift</span>
                                    <span class="text-[10px] font-black text-slate-600 dark:text-slate-400">{{ c.curriculum?.study_shift?.name }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else class="p-20 bg-white dark:bg-antdark rounded-[2.5rem] border dark:border-slate-800 flex flex-col items-center justify-center space-y-4">
                    <BookOutlined class="text-4xl text-slate-200" />
                    <p class="text-xs font-bold text-slate-400 m-0">{{ t('no_classes_found') }}</p>
                </div>
            </div>

            <!-- Active Class Info -->
            <div v-if="activeClass" class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 relative overflow-hidden">
                <div class="absolute left-0 top-0 bottom-0 w-1.5" :style="{ background: token.colorPrimary }"></div>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-8">
                    <div v-for="info in [
                        { label: t('academic_year'), value: activeClass.curriculum?.academic_year?.name, color: 'primary' },
                        { label: t('semester'), value: activeClass.curriculum?.semester?.name },
                        { label: t('generation'), value: activeClass.curriculum?.generation?.name },
                        { label: t('major'), value: activeClass.curriculum?.major_degree_level?.major?.name },
                        { label: t('study_shift'), value: activeClass.curriculum?.study_shift?.name, tag: true },
                        { label: 'Year Level', value: `Year ${activeClass.curriculum?.year_level}` }
                    ]" :key="info.label" class="space-y-1">
                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-[0.1em] block">{{ info.label }}</span>
                        <div v-if="info.tag" class="px-3 py-1 rounded-lg bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest w-fit">
                            {{ info.value }}
                        </div>
                        <span v-else class="text-xs font-black text-slate-900 dark:text-white" :class="{ 'text-primary': info.color === 'primary' }" :style="info.color === 'primary' ? { color: token.colorPrimary } : {}">
                            {{ info.value }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Attendance Table -->
            <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                <div v-if="!activeClass" class="p-20 flex flex-col items-center justify-center space-y-4">
                    <div class="w-20 h-20 rounded-[1.5rem] bg-slate-50 dark:bg-white/5 flex items-center justify-center text-3xl text-slate-200">
                        <SolutionOutlined />
                    </div>
                    <p class="text-xs font-bold text-slate-400 m-0">{{ t('no_class_selected') }}</p>
                </div>
                <a-table 
                    v-else
                    :columns="columns" 
                    :data-source="attendances" 
                    :pagination="{ pageSize: 15, class: 'premium-pagination' }"
                    class="premium-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="flex items-center gap-4 py-2">
                                <AvatarTable 
                                    :avatar="record.student?.user_information?.avatar" 
                                    :firstName="record.student?.user_information?.full_name"
                                    :size="44"
                                    class="shadow-lg !rounded-xl ring-4 ring-slate-50 dark:ring-white/5"
                                />
                                <div class="flex flex-col gap-0.5">
                                    <span class="text-sm font-black text-slate-900 dark:text-white">{{ record.student?.user_information?.full_name }}</span>
                                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ record.student?.code }}</span>
                                </div>
                            </div>
                        </template>

                        <template v-if="column.key === 'date'">
                            <div class="flex items-center gap-2">
                                <CalendarOutlined class="text-slate-400 text-xs" />
                                <span class="text-xs font-black text-slate-700 dark:text-slate-300">{{ dayjs(record.attendance_date).format('DD MMM YYYY') }}</span>
                            </div>
                        </template>

                        <template v-if="column.key === 'status'">
                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest mx-auto w-fit block"
                                :class="{
                                    'bg-emerald-500/10 text-emerald-500': record.status?.toLowerCase() === 'present',
                                    'bg-red-500/10 text-red-500': record.status?.toLowerCase() === 'absent',
                                    'bg-amber-500/10 text-amber-500': record.status?.toLowerCase() === 'permission',
                                    'bg-blue-500/10 text-blue-500': record.status?.toLowerCase() === 'late',
                                    'bg-slate-100 text-slate-400': !record.status
                                }">
                                {{ record.status || 'N/A' }}
                            </span>
                        </template>

                        <template v-if="column.key === 'remarks'">
                            <span class="text-xs font-bold text-slate-500 italic">{{ record.remarks || '-' }}</span>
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







<template>
    <AuthenticatedLayout :header-title="t('my_attendance') || 'My Attendance'">
        <div class="space-y-8 pb-12">
            <PageHeader
                :title="student.name"
                :sub-title="t('attendance_summary_for') + ' ' + monthValue.format('MMMM YYYY')"
            >
                <template #title>
                     <div class="flex items-center gap-4">
                        <a-typography-text class="!text-xl !text-slate-900 dark:!text-white">{{ student.name }}</a-typography-text>
                        <a-tag class="!px-3 !py-1 !rounded-lg !bg-primary/10 !text-primary !text-[10px] !border-none"
                            :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                            {{ student.code }}
                        </a-tag>
                    </div>
                </template>
                <template #extra>
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                             <a-typography-text type="secondary" class="!text-[10px]">{{ t('academic_year') }}:</a-typography-text>
                            <a-select
                                 v-model:value="form.curriculum_id"
                                class="min-w-[150px] text-xs"
                                :placeholder="t('academic_year')"
                                @change="handleFilterChange"
                                :bordered="false"
                            >
                                <a-select-option v-for="year in academicYears" :key="year.id" :value="props.enrollments.find(e => e.curriculum.academic_year_id === year.id)?.curriculum_id">
                                    {{ year.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                             <a-typography-text type="secondary" class="!text-[10px]">{{ t('semester') }}:</a-typography-text>
                            <a-select
                                 v-model:value="form.curriculum_id"
                                class="min-w-[120px] text-xs"
                                :placeholder="t('semester')"
                                @change="handleFilterChange"
                                :bordered="false"
                            >
                                <a-select-option v-for="sem in availableSemesters" :key="sem.id" :value="sem.id">
                                    {{ sem.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                             <a-typography-text type="secondary" class="!text-[10px]">{{ t('month') }}:</a-typography-text>
                             <a-date-picker v-model:value="monthValue" picker="month" format="YYYY-MM" @change="handleFilterChange" :allowClear="false" 
                                class="!bg-transparent !border-none !p-0 !text-xs w-[100px]" />
                        </div>

                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                            <a-typography-text type="secondary" class="!text-[10px]">{{ t('subject') }}:</a-typography-text>
                            <a-select v-model:value="form.subject_id" class="min-w-[180px] text-xs" :placeholder="t('all_subjects')" @change="handleFilterChange" allowClear :bordered="false">
                                <a-select-option v-for="sub in subjects" :key="sub.id" :value="sub.id">
                                    {{ sub.name }}
                                </a-select-option>
                            </a-select>
                        </div>
                    </div>
                </template>
            </PageHeader>

            <DashboardStats :stats="attendanceStats" class="mb-8" />

            <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                <div class="p-8 border-b dark:border-slate-800 flex items-center justify-between bg-slate-50/50 dark:bg-white/5">
                     <a-typography-text class="!text-base !text-slate-900 dark:!text-white !m-0 !flex !items-center !gap-2">
                        <CalendarOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                        {{ t('attendance_history') || 'Attendance History' }}
                    </a-typography-text>
                </div>

                <a-table 
                    :dataSource="attendances" 
                    :columns="columns" 
                    :pagination="false" 
                    rowKey="id" 
                    size="middle"
                    class="premium-table"
                >
                    <template #bodyCell="{ column, record }">
                         <template v-if="column.key === 'attendance_date'">
                            <div class="flex flex-col gap-0.5">
                                <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !leading-tight !block">
                                    {{ dayjs(record.attendance_date).format('DD MMM YYYY') }}
                                </a-typography-text>
                                <a-typography-text type="secondary" class="!text-[10px] !block">
                                    {{ dayjs(record.attendance_date).format('dddd') }}
                                </a-typography-text>
                            </div>
                        </template>
                         <template v-if="column.key === 'subject'">
                            <a-typography-text class="!text-xs !text-slate-600 dark:!text-slate-400">{{ record.subject?.name }}</a-typography-text>
                        </template>
                         <template v-if="column.key === 'status'">
                            <a-tag class="!px-3 !py-1 !rounded-full !text-[10px] !border-none"
                                :color="record.status?.toLowerCase() === 'present' ? 'success' : record.status?.toLowerCase() === 'absent' ? 'error' : record.status?.toLowerCase() === 'late' ? 'warning' : 'processing'">
                                {{ record.status?.toLowerCase() === 'present' ? t('present') : record.status?.toLowerCase() === 'absent' ? t('absent') : record.status?.toLowerCase() === 'late' ? t('late') : t(record.status?.toLowerCase() || 'default') }}
                            </a-tag>
                        </template>
                         <template v-if="column.key === 'description'">
                            <a-typography-text type="secondary" class="!text-xs !italic">{{ record.description || '-' }}</a-typography-text>
                        </template>
                    </template>
                </a-table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue';
import { isDarkMode } from '@/theme/store/theme'
import { ref, reactive, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { router } from '@inertiajs/vue3';
import { theme } from 'ant-design-vue';
import dayjs from 'dayjs';
import { 
    CheckCircleOutlined, 
    CloseCircleOutlined, 
    ClockCircleOutlined, 
    FileProtectOutlined,
    CalendarOutlined
} from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
    attendances: Array,
    subjects: Array,
    enrollments: Array,
    filters: Object,
    stats: Object,
    student: Object
});

const attendanceStats = computed(() => [
    {
        title: t('present'),
        value: props.stats.present,
        icon: CheckCircleOutlined,
        color: '#52c41a',
        trend: 'Present',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #162312 0%, #111827 100%)' : 'linear-gradient(135deg, #f6ffed 0%, #ffffff 100%)'
    },
    {
        title: t('absent'),
        value: props.stats.absent,
        icon: CloseCircleOutlined,
        color: '#ff4d4f',
        trend: 'Absent',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #2a1215 0%, #111827 100%)' : 'linear-gradient(135deg, #fff1f0 0%, #ffffff 100%)'
    },
    {
        title: t('late'),
        value: props.stats.late,
        icon: ClockCircleOutlined,
        color: '#faad14',
        trend: 'Late',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #2b2111 0%, #111827 100%)' : 'linear-gradient(135deg, #fffbe6 0%, #ffffff 100%)'
    },
    {
        title: t('permission'),
        value: props.stats.permission,
        icon: FileProtectOutlined,
        color: '#1890ff',
        trend: 'Permission',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #111a2c 0%, #111827 100%)' : 'linear-gradient(135deg, #e6f7ff 0%, #ffffff 100%)'
    }
]);

const form = reactive({
    curriculum_id: props.filters.curriculum_id ? parseInt(props.filters.curriculum_id) : (props.enrollments?.[props.enrollments.length - 1]?.curriculum_id || null),
    month: props.filters.month,
    subject_id: props.filters.subject_id ? parseInt(props.filters.subject_id) : undefined
});

const academicYears = computed(() => {
    if (!props.enrollments) return []
    const years = props.enrollments.map(e => e.curriculum.academic_year)
    return Array.from(new Map(years.map(y => [y.id, y])).values())
})

const availableSemesters = computed(() => {
    if (!props.enrollments) return []
    const currentYearId = props.enrollments.find(e => e.curriculum_id === form.curriculum_id)?.curriculum?.academic_year_id
    return props.enrollments
        .filter(e => e.curriculum.academic_year_id === currentYearId)
        .map(e => ({
            id: e.curriculum.id,
            name: e.curriculum.semester.name
        }))
})

const monthValue = ref(dayjs(props.filters.month, 'YYYY-MM'));

const columns = computed(() => [
    { title: t('date'), dataIndex: 'attendance_date', key: 'attendance_date', width: 140 },
    { title: t('subject'), dataIndex: ['subject', 'name'], key: 'subject' },
    { title: t('status'), dataIndex: 'status', key: 'status', align: 'center', width: 120 },
    { title: t('remark'), dataIndex: 'description', key: 'description' },
]);

const handleFilterChange = () => {
    form.month = monthValue.value.format('YYYY-MM');
    router.get(route('student.myAttendance'), form, {
        preserveState: true,
        preserveScroll: true
    });
};
</script>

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

:deep(.ant-select-selector) {
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}
</style>







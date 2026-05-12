<template>
    <AuthenticatedLayout :header-title="t('my_attendance_teaching') || 'My Teaching Attendance'">
        <div class="space-y-8 pb-12">
            <PageHeader
                :title="teacher.user_information?.full_name"
                :sub-title="t('teaching_attendance_summary')"
            >
                <template #title>
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center text-2xl shadow-lg shadow-primary/30"
                            :style="{ background: `linear-gradient(135deg, ${token.colorPrimary}, ${token.colorPrimaryActive})` }">
                            <ScheduleOutlined />
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <a-typography-text class="!text-xl !text-slate-900 dark:!text-white">{{ teacher.user_information?.full_name }}</a-typography-text>
                            <a-typography-text type="secondary" class="!text-[10px] !block">{{ teacher.code }}</a-typography-text>
                        </div>
                    </div>
                </template>
                <template #extra>
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                             <a-typography-text type="secondary" class="!text-[10px]">{{ t('academic_year') }}:</a-typography-text>
                            <a-select
                                 v-model:value="form.academic_year_id"
                                class="min-w-[150px] text-xs"
                                :placeholder="t('academic_year')"
                                @change="handleFilterChange"
                                allow-clear
                                :bordered="false"
                            >
                                <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                                    {{ year.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                             <a-typography-text type="secondary" class="!text-[10px]">{{ t('semester') }}:</a-typography-text>
                            <a-select
                                 v-model:value="form.semester_id"
                                class="min-w-[120px] text-xs"
                                :placeholder="t('semester')"
                                @change="handleFilterChange"
                                allow-clear
                                :bordered="false"
                            >
                                <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">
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
                            <a-select v-model:value="form.subject_id" class="min-w-[180px] text-xs" :placeholder="t('all_subjects')" @change="handleFilterChange" allow-clear :bordered="false">
                                <a-select-option v-for="sub in subjects" :key="sub.id" :value="sub.id">
                                    {{ sub.name }}
                                </a-select-option>
                            </a-select>
                        </div>
                    </div>
                </template>
            </PageHeader>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div v-for="stat in [
                    { title: t('total_sessions'), value: stats.total_sessions, icon: BookOutlined, color: 'primary' },
                    { title: t('total_teaching_time'), value: formatDuration(stats.total_minutes), icon: ClockCircleOutlined, color: 'blue' },
                    { title: t('present'), value: stats.present, icon: CheckCircleOutlined, color: 'emerald' },
                    { title: t('absent'), value: stats.absent, icon: CloseCircleOutlined, color: 'red' }
                ]" :key="stat.title" class="p-6 rounded-[2rem] bg-white dark:bg-antdark shadow-xl border dark:border-slate-800 flex items-center gap-6 group hover:translate-y-1 transition-all">
                    <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl transition-transform group-hover:scale-110"
                        :class="{
                            'bg-primary/10 text-primary': stat.color === 'primary',
                            'bg-blue-500/10 text-blue-500': stat.color === 'blue',
                            'bg-emerald-500/10 text-emerald-500': stat.color === 'emerald',
                            'bg-red-500/10 text-red-500': stat.color === 'red'
                        }"
                        :style="stat.color === 'primary' ? { backgroundColor: token.colorPrimary + '15', color: token.colorPrimary } : {}">
                        <component :is="stat.icon" />
                    </div>
                     <div>
                        <a-typography-text type="secondary" class="!text-[10px] !mb-1 !block">{{ stat.title }}</a-typography-text>
                        <a-typography-text class="!text-2xl !text-slate-900 dark:!text-white !leading-tight !block">{{ stat.value }}</a-typography-text>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                <a-table 
                    :dataSource="attendances" 
                    :columns="columns" 
                    :pagination="{ pageSize: 15, class: 'premium-pagination' }" 
                    rowKey="id" 
                    size="middle"
                    class="premium-table"
                >
                    <template #bodyCell="{ column, record }">
                         <template v-if="column.key === 'attendance_date'">
                            <div class="flex flex-col gap-0.5">
                                <a-typography-text class="!text-sm !text-slate-900 dark:!text-white !leading-tight !block">{{ dayjs(record.attendance_date).format('DD MMM YYYY') }}</a-typography-text>
                                <a-typography-text type="secondary" class="!text-[10px] !block">{{ dayjs(record.attendance_date).format('dddd') }}</a-typography-text>
                            </div>
                        </template>
                        
                         <template v-if="column.key === 'subject'">
                            <div class="flex flex-col gap-1 min-w-[200px]">
                                <a-typography-text class="!text-xs !text-slate-900 dark:!text-white !truncate !block">{{ record.subject?.name }}</a-typography-text>
                                <a-typography-text type="secondary" class="!text-[9px] !leading-none !block">{{ record.major_degree_level?.major?.name }}</a-typography-text>
                            </div>
                        </template>

                         <template v-if="column.key === 'time'">
                            <a-tag class="!px-3 !py-1 !rounded-full !bg-blue-500/10 !text-blue-500 !text-[10px] !flex !items-center !gap-2 !w-fit !border-none">
                                <ClockCircleOutlined class="text-xs" /> {{ record.start_time }} - {{ record.end_time }}
                            </a-tag>
                        </template>

                         <template v-if="column.key === 'status'">
                            <a-tag class="!px-3 !py-1 !rounded-full !text-[10px] !mx-auto !w-fit !block !border-none"
                                :color="record.status?.toLowerCase() === 'present' ? 'success' : record.status?.toLowerCase() === 'absent' ? 'error' : 'processing'">
                                {{ record.status?.toLowerCase() === 'present' ? t('present') : record.status?.toLowerCase() === 'absent' ? t('absent') : t(record.status?.toLowerCase() || 'default') }}
                            </a-tag>
                        </template>

                         <template v-if="column.key === 'duration'">
                            <a-typography-text class="!text-xs !text-primary" :style="{ color: token.colorPrimary }">{{ formatDuration(record.duration_minutes) }}</a-typography-text>
                        </template>

                         <template v-if="column.key === 'content'">
                            <a-typography-text type="secondary" class="!text-xs !line-clamp-2 !m-0 !block">{{ record.lesson_content || '-' }}</a-typography-text>
                        </template>
                    </template>
                </a-table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Head, router } from '@inertiajs/vue3';
import { theme } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import dayjs from 'dayjs';
import { 
    CheckCircleOutlined, 
    CloseCircleOutlined, 
    ClockCircleOutlined, 
    BookOutlined,
    ScheduleOutlined
} from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
    attendances: Array,
    academicYears: Array,
    semesters: Array,
    subjects: Array,
    filters: Object,
    stats: Object,
    teacher: Object
});

const form = reactive({
    academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : undefined,
    semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : undefined,
    month: props.filters.month,
    subject_id: props.filters.subject_id ? parseInt(props.filters.subject_id) : undefined
});

const monthValue = ref(dayjs(props.filters.month, 'YYYY-MM'));

const columns = [
    { title: t('date'), dataIndex: 'attendance_date', key: 'attendance_date', width: 140 },
    { title: t('subject'), key: 'subject', width: 250 },
    { title: t('session'), dataIndex: 'session', key: 'session', align: 'center', width: 100 },
    { title: t('time'), key: 'time', width: 160 },
    { title: t('duration'), key: 'duration', align: 'center', width: 100 },
    { title: t('teaching_type'), dataIndex: 'teaching_type', key: 'teaching_type', width: 120 },
    { title: t('status'), dataIndex: 'status', key: 'status', align: 'center', width: 120 },
    { title: t('lesson_content'), dataIndex: 'lesson_content', key: 'content' },
];

const handleFilterChange = () => {
    form.month = monthValue.value.format('YYYY-MM');
    router.get(route('teacher.myAttendance'), form, {
        preserveState: true,
        preserveScroll: true
    });
};

const formatDuration = (minutes) => {
    if (!minutes) return '0h:0mn';
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return `${h}h:${m}mn`;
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

:deep(.premium-pagination) {
    @apply !m-8;
}

:deep(.ant-select-selector) {
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}
</style>







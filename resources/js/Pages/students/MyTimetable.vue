<template>
    <AuthenticatedLayout :header-title="t('my_timetables') || 'My Timetables'">
        <div class="space-y-8 pb-12">
            <PageHeader
                :title="t('weekly_timetable_kh') || 'កាលវិភាគសិក្សាប្រចាំសប្តាហ៍ (Weekly Timetable)'"
            >
                <template #subTitle>
                     <div class="flex flex-wrap items-center gap-3 mt-1">
                        <a-typography-text class="!text-sm !text-slate-900 dark:!text-white">{{ student.name }}</a-typography-text>
                        <a-tag class="!px-2 !py-0.5 !rounded-lg !bg-primary/10 !text-primary !text-[10px] !border-none"
                            :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                            {{ student.code }}
                        </a-tag>
                        <div class="h-4 w-px bg-slate-200 dark:bg-slate-800 hidden md:block"></div>
                        <a-typography-text type="secondary" class="!text-xs">{{ enrollment?.curriculum?.major_degree_level?.major?.name }}</a-typography-text>
                        <a-tag class="!px-2 !py-0.5 !rounded-md !bg-slate-100 dark:!bg-white/10 !text-[9px] !text-slate-400 !border-none">
                            {{ enrollment?.curriculum?.year_level }} / {{ enrollment?.curriculum?.semester?.name }}
                        </a-tag>
                    </div>
                </template>
                <template #extra>
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                             <CalendarOutlined class="text-slate-400" />
                            <a-select v-model:value="filterData.academic_year_id" class="min-w-[180px] text-xs" placeholder="ឆ្នាំសិក្សា (Academic Year)" allowClear @change="handleYearChange" :bordered="false">
                                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </div>
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                             <SearchOutlined class="text-slate-400" />
                            <a-select v-model:value="filterData.semester_id" class="min-w-[150px] text-xs" placeholder="ឆមាស (Semester)" allowClear @change="handleFilter" :disabled="!filterData.academic_year_id" :bordered="false">
                                <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </div>
                    </div>
                </template>
            </PageHeader>

            <div v-if="Object.keys(grouped).length > 0" class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse min-w-[1000px]">
                         <thead>
                            <tr>
                                <th class="p-6 bg-slate-50/50 dark:bg-white/5 border-b dark:border-slate-800 text-center w-32 sticky left-0 z-20 shadow-[2px_0_10px_rgba(0,0,0,0.02)]">
                                    <a-typography-text class="!text-[10px] !text-slate-400 !m-0 !block">{{ t('time') }}</a-typography-text>
                                </th>
                                <th v-for="day in daysOfWeek" :key="day" class="p-6 bg-slate-50/50 dark:bg-white/5 border-b dark:border-slate-800 text-center">
                                    <a-typography-text class="!text-[10px] !text-slate-400 !m-0 !block">{{ t(day.toLowerCase()) }}</a-typography-text>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y dark:divide-slate-800">
                            <tr v-for="(row, timeKey) in grouped" :key="timeKey" class="group">
                                 <td class="p-6 bg-slate-50/30 dark:bg-white/[0.02] border-r dark:border-slate-800 text-center sticky left-0 z-10 shadow-[2px_0_10px_rgba(0,0,0,0.02)] group-hover:bg-slate-50 dark:group-hover:bg-white/5 transition-colors">
                                    <a-typography-text type="secondary" class="!text-xs !block">{{ timeKey }}</a-typography-text>
                                </td>
                                <td v-for="day in daysOfWeek" :key="day" class="p-3 h-32 align-top relative group-hover:bg-slate-50/30 dark:group-hover:bg-white/[0.02] transition-colors">
                                    <div v-if="row.days[day]" class="h-full p-4 rounded-2xl bg-white dark:bg-slate-800 border dark:border-slate-700 shadow-sm transition-all hover:shadow-xl hover:-translate-y-1 flex flex-col justify-between"
                                        :style="{ borderLeft: `4px solid ${getRandomColor(row.days[day].subject)}` }">
                                         <div class="space-y-2">
                                            <a-typography-text class="!text-xs !text-slate-900 dark:!text-white !leading-tight !line-clamp-2 !block">
                                                {{ row.days[day].subject }}
                                            </a-typography-text>
                                             <div class="flex flex-col gap-1.5">
                                                <div class="flex items-center gap-1.5 truncate">
                                                    <UserOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                                                    <a-typography-text type="secondary" class="!text-[9px] !block">{{ row.days[day].teacher }}</a-typography-text>
                                                </div>
                                                <div class="flex items-center gap-1.5 truncate">
                                                    <EnvironmentOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                                                    <a-typography-text type="secondary" class="!text-[9px] !block">{{ row.days[day].room }}</a-typography-text>
                                                </div>
                                            </div>
                                        </div>
                                         <div class="mt-3 pt-3 border-t dark:border-slate-700 flex justify-between items-center">
                                            <a-typography-text type="secondary" class="!text-[8px] !block">
                                                {{ row.days[day].semester }}
                                            </a-typography-text>
                                            <div class="w-1.5 h-1.5 rounded-full" :style="{ background: getRandomColor(row.days[day].subject) }"></div>
                                        </div>
                                    </div>
                                    <div v-else class="flex items-center justify-center h-full opacity-0 group-hover:opacity-10 transition-opacity">
                                        <div class="w-1.5 h-1.5 rounded-full bg-slate-300"></div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div v-else class="bg-white dark:bg-antdark rounded-[2.5rem] p-20 shadow-xl border dark:border-slate-800 flex flex-col items-center justify-center space-y-6">
                <div class="w-24 h-24 rounded-[2rem] bg-slate-50 dark:bg-white/5 flex items-center justify-center text-4xl text-slate-200">
                    <CalendarOutlined />
                </div>
                 <div class="text-center">
                    <a-typography-title :level="4" class="!text-lg !text-slate-900 dark:!text-white !m-0">{{ t('no_timetable_found') || 'No Timetable Found' }}</a-typography-title>
                    <a-typography-text type="secondary" class="!text-xs !mt-2 !block">{{ message || t('no_timetable_found_desc') }}</a-typography-text>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';
import { 
    CalendarOutlined, 
    UserOutlined, 
    EnvironmentOutlined,
    SearchOutlined
} from '@ant-design/icons-vue';
import { reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
    grouped: Object,
    timeSlots: Array,
    enrollment: Object,
    student: Object,
    academicYears: Array,
    semesters: Array,
    filters: Object,
    currentAY: Object,
    message: String
});

const filterData = reactive({
    academic_year_id: props.filters.academic_year_id,
    semester_id: props.filters.semester_id
});

const filteredSemesters = computed(() => {
    if (!filterData.academic_year_id) return [];
    const selectedYear = props.academicYears.find(y => y.id === filterData.academic_year_id);
    return selectedYear ? selectedYear.semesters : [];
});

const handleYearChange = () => {
    filterData.semester_id = null;
    handleFilter();
};

const handleFilter = () => {
    router.get(route('student.myTimetables'), filterData, {
        preserveState: true,
        preserveScroll: true
    });
};

const daysOfWeek = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const getRandomColor = (str) => {
    const colors = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#06b6d4'];
    let hash = 0;
    for (let i = 0; i < str.length; i++) {
        hash = str.charCodeAt(i) + ((hash << 5) - hash);
    }
    return colors[Math.abs(hash) % colors.length];
};
</script>

<style scoped>
:deep(.ant-select-selector) {
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}

::-webkit-scrollbar {
    height: 8px;
}
::-webkit-scrollbar-track {
    @apply bg-slate-50 dark:bg-antdark;
}
::-webkit-scrollbar-thumb {
    @apply bg-slate-200 dark:bg-slate-800 rounded-full hover:bg-slate-300 dark:hover:bg-slate-700;
}
</style>







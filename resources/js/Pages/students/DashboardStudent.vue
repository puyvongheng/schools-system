<script setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { router, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import StudentWelcomeCard from './components/StudentWelcomeCard.vue'
import { theme } from 'ant-design-vue'
import {
    BookOutlined,
    FileTextOutlined,
    RightOutlined,
    ExclamationCircleOutlined,
    UserOutlined,
    ClockCircleOutlined,
    EnvironmentOutlined,
    CheckCircleOutlined,
    CalendarOutlined,
    FilterOutlined,
    ArrowRightOutlined
} from '@ant-design/icons-vue'
import VueApexCharts from 'vue3-apexcharts'
import dayjs from 'dayjs'
import Btn from '@/Pages/components/buttons/Btn.vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Object,
    options: Object,
    filters: Object
});

const selectedYearId = ref(props.filters.academic_year_id);
const selectedSemesterId = ref(props.filters.semester_id);

const availableYears = computed(() => {
    const years = props.options.history.map(h => ({
        id: h.academic_year_id,
        name: h.academic_year_name
    }));
    return Array.from(new Set(years.map(y => y.id)))
        .map(id => years.find(y => y.id === id));
});

const availableSemesters = computed(() => {
    if (!selectedYearId.value) return [];
    return props.options.history
        .filter(h => h.academic_year_id === selectedYearId.value)
        .map(h => ({
            id: h.semester_id,
            name: h.semester_name,
            year_level: h.year_level
        }));
});

const handleYearChange = (val) => {
    selectedYearId.value = val;
    selectedSemesterId.value = null;
};

const handleSemesterChange = (val) => {
    selectedSemesterId.value = val;
    const historyItem = props.options.history.find(h => 
        h.academic_year_id === selectedYearId.value && 
        h.semester_id === val
    );
    if (historyItem) {
        router.get(route('dashboard.students'), {
            academic_year_id: selectedYearId.value,
            semester_id: val,
            year_level: historyItem.year_level
        }, {
            preserveState: true,
            preserveScroll: true
        });
    }
};

const student = computed(() => props.data?.student)
const announcements = computed(() => props.data?.announcements || [])
const latestEnrollment = computed(() => props.data?.latestEnrollment)
const ranking = computed(() => props.data?.ranking)
const subjects = computed(() => props.data?.all_subjects || [])

const detailVisible = ref(false)
const selectedAnnouncement = ref(null)
const viewType = ref('list')
const showAllTimetable = ref(false)

const calendarValue = ref(dayjs())
const classDetailVisible = ref(false)
const selectedClass = ref(null)
const dayDetailVisible = ref(false)
const selectedDayClasses = ref([])
const selectedDayName = ref('')

const showClassDetail = (item) => {
    selectedClass.value = item;
    classDetailVisible.value = true;
};

const showDayDetail = (current) => {
    const list = getListData(current);
    if (list.length === 0) return;
    
    selectedDayName.value = current.format('dddd, DD MMM YYYY');
    selectedDayClasses.value = list.map(i => i.originalItem);
    dayDetailVisible.value = true;
};

const getListData = (current) => {
    const dayName = current.format('ddd');
    const list = props.data?.timetables || [];
    return list
        .filter(item => item.time_slot?.session_day === dayName)
        .map(item => ({
            type: 'processing',
            content: `${item.subject?.name} (${item.time_slot?.session_time_start})`,
            originalItem: item
        }));
};

const showDetail = (item) => {
    selectedAnnouncement.value = item
    detailVisible.value = true
}

const formatDate = (date) => {
    if (!date) return { text: 'N/A', color: 'default' };
    const now = dayjs();
    const pubDate = dayjs(date);
    if (pubDate.isSame(now, 'day')) return { text: t('today'), color: 'error' };
    return { text: pubDate.format('DD MMM YYYY'), color: 'default' };
}

const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const todayStr = days[new Date().getDay()];
const tomorrowStr = days[(new Date().getDay() + 1) % 7];

const sortedTimetables = computed(() => {
    const list = props.data?.timetables ? [...props.data.timetables] : [];
    const sorted = list.sort((a, b) => {
        const getPriority = (day) => {
            if (day === todayStr) return 0;
            if (day === tomorrowStr) return 1;
            return 2;
        };
        const pA = getPriority(a.time_slot?.session_day);
        const pB = getPriority(b.time_slot?.session_day);
        if (pA !== pB) return pA - pB;
        return (a.time_slot?.session_time_start || '').localeCompare(b.time_slot?.session_time_start || '');
    });

    if (!showAllTimetable.value) {
        return sorted.filter(item => {
            const d = item.time_slot?.session_day;
            return d === todayStr || d === tomorrowStr;
        });
    }
    return sorted;
});

const translateDay = (dayEn) => {
    if (!dayEn) return '';
    const lowerDay = dayEn.toLowerCase();
    return t(lowerDay);
};
</script>

<template>
    <AuthenticatedLayout :header-title="$t('student_portal')">
            <PageHeader :title="$t('dashboard')" :sub-title="$t('student_dashboard_desc')">
                <template #extra>
                  <a-select 
                                v-model:value="selectedYearId" 
                                placeholder="Academic Year"
                                @change="handleYearChange"
                                :bordered="false"
                            >
                                <a-select-option v-for="y in availableYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                       

                            <a-select 
                                v-model:value="selectedSemesterId" 
                                placeholder="Semester"
                                :disabled="!selectedYearId"
                                @change="handleSemesterChange"
                                :bordered="false"
                            >
                                <a-select-option v-for="s in availableSemesters" :key="s.id" :value="s.id">
                                    {{ s.name }} (Year {{ s.year_level }})
                                </a-select-option>
                            </a-select>
                  
                </template>
            </PageHeader>
            
            <!-- Payment Alert -->
            <transition name="fade-slide">
                <a-alert v-if="latestEnrollment && (!latestEnrollment.payments || latestEnrollment.payments.length === 0)" 
                    class="!p-8 !rounded-[2.5rem] !bg-amber-500/5 !border-2 !border-dashed !border-amber-500/20 shadow-2xl shadow-amber-500/5 mb-8"
                >
                    <template #message>
                        <div class="flex flex-col md:flex-row items-center justify-between gap-8">
                            <div class="flex items-center gap-6">
                                <div class="w-16 h-16 rounded-[1.8rem] bg-amber-500/20 flex items-center justify-center text-3xl text-amber-600 shadow-inner">
                                    <ExclamationCircleOutlined class="animate-bounce" />
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-center gap-3">
                                        <h4 class="m-0 font-black text-amber-800 dark:text-amber-400 text-lg uppercase tracking-tight">{{ $t('payment_incomplete') || 'Action Required: Payment' }}</h4>
                                        <a-tag color="warning" class="!m-0 !px-3 !py-0.5 !rounded-lg !text-[9px] font-black !border-none !bg-amber-500 !text-white">PENDING</a-tag>
                                    </div>
                                    <p class="m-0 text-amber-700/70 dark:text-amber-500/70 text-sm font-medium">{{ $t('payment_alert_desc') || 'Your enrollment is pending final payment verification.' }}</p>
                                </div>
                            </div>
                            <Btn 
                                routeName="student.myRegister"
                                :text="$t('pay_now') || 'Complete Payment'"
                                gradient="warning"
                                class="!px-10 !py-6 !rounded-2xl !text-sm shadow-xl shadow-amber-500/30"
                            />
                        </div>
                    </template>
                </a-alert>
            </transition>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Left Column -->
                <div class="lg:col-span-8 space-y-8">
                    <StudentWelcomeCard 
                        :student="student" 
                        :latestEnrollment="latestEnrollment"
                        :ranking="ranking"
                        :options="options"
                    />

                    <!-- Timetable Section -->
                    <div class="bg-white dark:bg-antdark rounded-[2.8rem] shadow-2xl border-0 dark:border dark:border-slate-800 overflow-hidden transition-all duration-500 hover:shadow-primary/5">
                        <div class="p-8 md:p-10 border-b dark:border-slate-800 flex flex-wrap items-center justify-between gap-6 bg-slate-50/30 dark:bg-white/2">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-primary/10 text-primary shadow-inner"
                                    :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                    <ClockCircleOutlined v-if="viewType === 'list'" class="text-xl" />
                                    <CalendarOutlined v-else class="text-xl" />
                                </div>
                                <div>
                                    <h3 class="!text-xl font-black !text-slate-900 dark:!text-white !m-0 tracking-tight">
                                        {{ viewType === 'list' ? $t('timetable') : 'Academic Calendar' }}
                                    </h3>
                                    <p class="m-0 text-slate-400 text-xs font-medium">{{ viewType === 'list' ? 'Your upcoming classes and schedule' : 'Full academic monthly overview' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <a-radio-group v-model:value="viewType" button-style="solid" size="middle" class="premium-segmented-control">
                                    <a-radio-button value="list">{{ $t('list') || 'List' }}</a-radio-button>
                                    <a-radio-button value="calendar">Calendar</a-radio-button>
                                </a-radio-group>
                                
                                <Btn 
                                    routeName="student.myTimetable"
                                    gradient="primary"
                                    class="!px-6 !py-2.5 !rounded-2xl !text-[11px] shadow-xl shadow-primary/20 hover:scale-105 transition-transform"
                                    :text="$t('my_timetable')"
                                />
                            </div>
                        </div>

                        <div class="p-8 md:p-10">
                            <div v-if="viewType === 'calendar'" class="calendar-premium-wrapper">
                                <a-calendar v-model:value="calendarValue" class="custom-premium-calendar">
                                    <template #dateCellRender="{ current }">
                                        <div class="h-full w-full cursor-pointer group" @click="showDayDetail(current)">
                                             <div v-for="item in getListData(current)" :key="item.content" 
                                                class="text-[9px] font-bold truncate bg-primary/10 text-primary px-2 py-1 rounded-lg mb-1 border border-primary/20 transition-all hover:bg-primary hover:text-white"
                                                :style="{ backgroundColor: token.colorPrimary + '10', color: token.colorPrimary, borderColor: token.colorPrimary + '20' }"
                                                @click.stop="showClassDetail(item.originalItem)">
                                                {{ item.content }}
                                            </div>
                                        </div>
                                    </template>
                                </a-calendar>
                            </div>

                            <div v-else class="space-y-6">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs font-black text-slate-400 uppercase tracking-widest">{{ showAllTimetable ? 'Full Schedule' : 'Today & Tomorrow' }}</span>
                                    <a-button type="link" size="small" @click="showAllTimetable = !showAllTimetable" class="!text-[10px] !font-bold !uppercase !tracking-wider">
                                        {{ showAllTimetable ? $t('show_less') : $t('show_all') }}
                                    </a-button>
                                </div>
                                
                                <div v-if="sortedTimetables.length === 0" class="py-24 text-center">
                                    <a-empty :description="$t('no_schedule_found')" />
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div v-for="(item, idx) in sortedTimetables" :key="idx" 
                                        @click="showClassDetail(item)"
                                        class="group flex flex-col p-6 rounded-[2rem] cursor-pointer transition-all duration-500 border-2 hover:translate-y-[-4px]"
                                        :class="[item.time_slot.session_day === todayStr 
                                            ? 'bg-primary/5 border-primary/20 shadow-2xl shadow-primary/10' 
                                            : 'bg-slate-50 dark:bg-white/2 border-slate-100 dark:border-white/5 hover:border-slate-200'
                                        ]">
                                        <div class="flex items-start justify-between mb-4">
                                            <div class="flex flex-col">
                                                <a-tag :color="item.time_slot.session_day === todayStr ? 'processing' : 'default'" class="m-0 rounded-lg !px-3 !py-0.5 !border-none font-black text-[9px] w-fit mb-2">
                                                    {{ translateDay(item.time_slot.session_day) }}
                                                </a-tag>
                                                <span class="text-sm font-black text-slate-900 dark:text-white group-hover:text-primary transition-colors leading-snug">{{ item.subject?.name }}</span>
                                            </div>
                                            <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 flex items-center justify-center shadow-sm group-hover:shadow-md transition-all">
                                                <BookOutlined class="text-slate-400 group-hover:text-primary" />
                                            </div>
                                        </div>
                                        
                                        <div class="mt-auto space-y-3 pt-4 border-t border-slate-200/50 dark:border-white/5">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center gap-2">
                                                    <ClockCircleOutlined class="text-slate-400 text-xs" />
                                                    <span class="text-[11px] font-bold text-slate-500">{{ item.time_slot.session_time_start }} - {{ item.time_slot.session_time_end }}</span>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <EnvironmentOutlined class="text-slate-400 text-xs" />
                                                    <span class="text-[11px] font-bold text-slate-500">{{ item.room?.name }}</span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <a-avatar size="small" class="bg-primary/10 !text-primary !text-[10px] font-bold">
                                                    {{ (item.teacher?.full_name || 'T').charAt(0) }}
                                                </a-avatar>
                                                <span class="text-[10px] font-medium text-slate-400 truncate">{{ item.teacher?.full_name }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="lg:col-span-4 space-y-8">
                    <!-- Academic Results -->
                    <div class="bg-white dark:bg-antdark rounded-[2.8rem] p-8 shadow-2xl border-0 dark:border dark:border-slate-800">
                        <div class="flex items-center justify-between mb-8">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center">
                                    <CheckCircleOutlined />
                                </div>
                                <h4 class="m-0 text-sm font-black uppercase tracking-widest text-slate-900 dark:text-white">{{ $t('academic_results') }}</h4>
                            </div>
                            <a-tooltip :title="ranking?.grade_description">
                                <a-tag v-if="ranking?.grade" color="processing" class="m-0 rounded-lg font-black !border-none">{{ ranking.grade }}</a-tag>
                            </a-tooltip>
                        </div>
                        
                        <div v-if="subjects.length === 0" class="py-16 text-center opacity-30">
                            <a-empty />
                        </div>
                        
                        <div class="space-y-3">
                            <div v-for="sub in subjects" :key="sub.id" 
                                class="flex items-center gap-4 p-4 rounded-3xl bg-slate-50 dark:bg-white/2 border-0 hover:bg-slate-100 transition-all cursor-default">
                                <div class="w-14 h-14 shrink-0 relative flex items-center justify-center">
                                    <VueApexCharts 
                                        type="radialBar" 
                                        height="90" 
                                        :options="{
                                            chart: { sparkline: { enabled: true } },
                                            colors: [sub.color === 'success' ? '#10b981' : (sub.color === 'error' ? '#ef4444' : '#3b82f6')],
                                            plotOptions: {
                                                radialBar: {
                                                    hollow: { size: '45%' },
                                                    dataLabels: {
                                                        name: { show: false },
                                                        value: { 
                                                            offsetY: 4, 
                                                            fontSize: '10px', 
                                                            fontWeight: '900', 
                                                            color: isDarkMode ? '#fff' : '#1e293b',
                                                            formatter: (val) => val === 0 && !sub.score ? '-' : val 
                                                        }
                                                    }
                                                }
                                            }
                                        }" 
                                        :series="[sub.score || 0]" 
                                    />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <span class="text-[11px] font-bold text-slate-800 dark:text-slate-200 line-clamp-1 leading-tight">{{ sub.name }}</span>
                                    <div class="flex items-center gap-2 mt-1.5">
                                        <a-tag v-if="sub.grade" class="m-0 !px-2 !py-0 !rounded-md !text-[9px] !border-none font-black"
                                            :color="sub.color === 'success' ? 'success' : (sub.color === 'error' ? 'error' : 'default')">
                                            {{ sub.grade }}
                                        </a-tag>
                                        <span class="text-[9px] text-slate-400 font-medium">{{ sub.score ? sub.score + '%' : 'Pending' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Announcements -->
                    <div class="bg-white dark:bg-antdark rounded-[2.8rem] p-8 shadow-2xl border-0 dark:border dark:border-slate-800">
                        <div class="flex items-center gap-3 mb-8">
                            <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 flex items-center justify-center">
                                <FileTextOutlined />
                            </div>
                            <h4 class="m-0 text-sm font-black uppercase tracking-widest text-slate-900 dark:text-white">{{ $t('latest_announcements') }}</h4>
                        </div>
                        
                        <div v-if="announcements.length === 0" class="py-16 text-center opacity-30">
                            <a-empty />
                        </div>

                        <div class="space-y-4">
                            <div v-for="ann in announcements" :key="ann.id" 
                                class="p-6 rounded-[1.8rem] bg-slate-50 dark:bg-white/2 border-2 border-transparent group cursor-pointer hover:border-primary/20 hover:bg-white transition-all shadow-sm hover:shadow-xl"
                                @click="showDetail(ann)">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-2 h-2 rounded-full" :class="ann.type === 'global' ? 'bg-primary shadow-lg shadow-primary/50' : 'bg-amber-500'"></div>
                                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ formatDate(ann.publish_date).text }}</span>
                                    </div>
                                    <div class="w-7 h-7 rounded-lg bg-white dark:bg-slate-800 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all">
                                        <ArrowRightOutlined class="text-xs text-primary" />
                                    </div>
                                </div>
                                <h5 class="text-xs font-bold text-slate-800 dark:text-slate-200 m-0 leading-relaxed line-clamp-2">{{ ann.title }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Announcement Modal -->
            <a-modal v-model:open="detailVisible" :footer="null" centered width="600px" class="premium-modal">
                <div v-if="selectedAnnouncement" class="py-6 space-y-8">
                    <img v-if="selectedAnnouncement.image" :src="`/storage/${selectedAnnouncement.image}`" class="w-full h-64 object-cover rounded-[2rem] shadow-xl" />
                    <div class="space-y-6">
                        <div class="flex items-center justify-between">
                            <a-tag class="!px-3 !py-1 !rounded-full !bg-primary/10 !text-primary !text-[10px] !border-none"
                                :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                {{ formatDate(selectedAnnouncement.publish_date).text }}
                            </a-tag>
                        </div>
                        <a-typography-title :level="2" class="!text-2xl !text-slate-900 dark:!text-white !leading-tight !m-0">{{ selectedAnnouncement.title }}</a-typography-title>
                        <div class="h-px bg-slate-100 dark:bg-slate-800"></div>
                        <p class="text-sm text-slate-600 dark:text-slate-400 leading-loose whitespace-pre-wrap">{{ selectedAnnouncement.content }}</p>
                    </div>
                </div>
            </a-modal>
 
            <!-- Class Detail Modal -->
            <a-modal v-model:open="classDetailVisible" :title="$t('class_detail') || 'ព័ត៌មានលម្អិតនៃកម្មវិធីសិក្សា'" :footer="null" centered width="500px" class="premium-modal">
                <div v-if="selectedClass" class="py-6 space-y-8">
                    <div class="flex flex-col items-center gap-4 text-center">
                        <div class="w-20 h-20 rounded-[2rem] bg-primary text-white flex items-center justify-center text-3xl shadow-xl shadow-primary/30"
                            :style="{ background: token.colorPrimary }">
                            <BookOutlined />
                        </div>
                        <a-typography-title :level="3" class="!text-xl !text-slate-900 dark:!text-white !m-0">{{ selectedClass.subject?.name }}</a-typography-title>
                    </div>
                    <div class="space-y-3">
                        <div v-for="item in [
                            { icon: UserOutlined, label: $t('teacher'), value: selectedClass.teacher?.user_information?.full_name || selectedClass.teacher?.full_name, highlight: true },
                            { icon: EnvironmentOutlined, label: $t('room'), value: selectedClass.room?.name, tag: 'blue' },
                            { icon: CalendarOutlined, label: $t('day'), value: translateDay(selectedClass.time_slot?.session_day) },
                            { icon: ClockCircleOutlined, label: $t('time'), value: `${selectedClass.time_slot?.session_time_start} - ${selectedClass.time_slot?.session_time_end}` }
                        ]" :key="item.label" 
                            class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                            <div class="flex items-center gap-3">
                                <component :is="item.icon" class="text-slate-400" />
                                <a-typography-text type="secondary" class="!text-xs !block">{{ item.label }}</a-typography-text>
                            </div>
                            <div class="text-xs">
                                <a-tag v-if="item.tag" class="!px-2.5 !py-1 !rounded-full !bg-blue-500/10 !text-blue-500 !text-[10px] !border-none">{{ item.value }}</a-tag>
                                <a-typography-text v-else class="!text-xs !block" :class="item.highlight ? '!text-primary' : '!text-slate-900 dark:!text-white'" :style="item.highlight ? { color: token.colorPrimary } : {}">{{ item.value }}</a-typography-text>
                            </div>
                        </div>
                    </div>

                    <Btn @click="classDetailVisible = false"
                        gradient="primary"
                        class="!w-full !py-6 !rounded-2xl !text-sm shadow-xl shadow-primary/30"
                        :text="$t('close') || 'បិទ'"
                    />
                </div>
            </a-modal>
    </AuthenticatedLayout>
</template>

<script>
export default {
    name: 'DashboardStudent'
}
</script>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    @apply bg-slate-200 dark:bg-slate-800 rounded-full;
}

:deep(.ant-select-selector) {
    @apply !rounded-2xl !bg-slate-100/50 dark:!bg-white/5 !border-none !px-6 !py-2 dark:!text-white transition-all hover:!bg-slate-100;
}

:deep(.ant-modal-content) {
    @apply !rounded-[3.5rem] !p-0 !overflow-hidden dark:!bg-antdark shadow-2xl;
}

:deep(.premium-segmented-control .ant-radio-button-wrapper) {
    @apply !h-auto !py-2 !px-6 !rounded-2xl !border-none !bg-white dark:!bg-white/5 !text-xs !font-black !uppercase !tracking-widest !text-slate-400 transition-all !mx-1 shadow-sm;
}
:deep(.premium-segmented-control .ant-radio-button-wrapper-checked) {
    background-color: v-bind('token.colorPrimary') !important;
    color: #fff !important;
    box-shadow: 0 10px 20px v-bind('token.colorPrimary + "40"') !important;
}

.custom-premium-calendar {
    @apply !border-none;
}
:deep(.ant-picker-calendar-header) {
    @apply !pb-8;
}
:deep(.ant-picker-calendar-date) {
    @apply !border-0 !rounded-2xl transition-all hover:!bg-slate-50;
}
:deep(.ant-picker-calendar-date-today) {
    background-color: v-bind('token.colorPrimary + "0d"') !important;
    @apply !border-0;
}

.fade-slide-enter-active, .fade-slide-leave-active {
    transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}
.fade-slide-enter-from, .fade-slide-leave-to {
    opacity: 0;
    transform: translateY(-20px);
}
</style>






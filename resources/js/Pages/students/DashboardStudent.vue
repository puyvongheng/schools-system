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
            <transition name="fade">
                <a-alert v-if="latestEnrollment && (!latestEnrollment.payments || latestEnrollment.payments.length === 0)" 
                    class="!p-6 !rounded-[2rem] !bg-amber-500/10 !border-2 !border-dashed !border-amber-500/30 animate-pulse !border-amber-500/30"
                >
                    <template #message>
                        <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-amber-500/20 flex items-center justify-center text-2xl text-amber-600">
                                    <ExclamationCircleOutlined />
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <a-tag color="warning" class="!m-0 !px-3 !py-0.5 !rounded-lg !text-[10px] !font-black !uppercase !tracking-widest !border-none !bg-amber-500 !text-white shadow-lg shadow-amber-500/20">
                                            {{ $t('payment_incomplete') }}
                                        </a-tag>
                                    </div>
                                    <div class="text-xs font-bold text-amber-600 dark:text-amber-500 opacity-80">{{ $t('payment_alert_desc') }}</div>
                                </div>
                            </div>
                            <Btn 
                                routeName="student.myRegister"
                                :text="$t('pay_now')"
                                gradient="warning"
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

                    <!-- Timetable Section

                    <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden">
                        <div class="p-8 border-b dark:border-slate-800 flex flex-wrap items-center justify-between gap-4 bg-slate-50/50 dark:bg-white/5">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-primary/10 text-primary"
                                    :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                    <ClockCircleOutlined v-if="viewType === 'list'" />
                                    <CalendarOutlined v-else />
                                </div>
                                <h3 class="text-base font-black text-slate-900 dark:text-white m-0">
                                    {{ viewType === 'list' ? $t('timetable') : 'កាលវិភាគសិក្សាទម្រង់ Calendar' }}
                                </h3>
                            </div>
                            <div class="flex items-center gap-3">
                                <a-radio-group v-model:value="viewType" button-style="solid" size="small" class="premium-radio">
                                    <a-radio-button value="list">កាលវិភាគ</a-radio-button>
                                    <a-radio-button value="calendar">Calendar</a-radio-button>
                                </a-radio-group>
                                
                                <Btn 
                                    v-if="viewType === 'list'" 
                                    @click="showAllTimetable = !showAllTimetable"
                                    class="!p-0 !h-auto !bg-transparent !border-none !shadow-none !text-[10px] !font-black !text-slate-400 !uppercase !tracking-widest hover:!text-primary transition-colors"
                                    :text="showAllTimetable ? $t('show_less') : $t('show_all')"
                                />

                                <Btn 
                                    routeName="student.myTimetable"
                                    gradient="primary"
                                    class="!px-4 !py-1.5 !rounded-full !text-[10px] !font-black !uppercase !tracking-widest shadow-lg shadow-primary/30"
                                    :text="$t('my_timetable')"
                                />
                            </div>
                        </div>

                        <div class="p-8">
                            <div v-if="viewType === 'calendar'" class="calendar-wrapper-inner dark:invert dark:hue-rotate-180">
                                <a-calendar v-model:value="calendarValue">
                                    <template #dateCellRender="{ current }">
                                        <div class="h-full w-full cursor-pointer p-1" @click="showDayDetail(current)">
                                            <div v-for="item in getListData(current)" :key="item.content" 
                                                class="text-[9px] truncate bg-primary/10 text-primary px-1.5 py-0.5 rounded-md mb-1 font-bold"
                                                :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }"
                                                @click.stop="showClassDetail(item.originalItem)">
                                                {{ item.content }}
                                            </div>
                                        </div>
                                    </template>
                                </a-calendar>
                            </div>

                            <div v-else class="space-y-4">
                                <div v-if="sortedTimetables.length === 0" class="py-20 text-center opacity-30">
                                    <a-empty :description="$t('no_schedule_found')" />
                                </div>
                                <div v-for="(item, idx) in sortedTimetables" :key="idx" 
                                    class="flex items-center gap-6 p-6 rounded-3xl transition-all duration-300 border border-transparent"
                                    :class="[item.time_slot.session_day === todayStr 
                                        ? 'bg-primary/5 border-primary/20 shadow-lg shadow-primary/5' 
                                        : 'bg-slate-50 dark:bg-white/5 border-slate-100 dark:border-slate-800'
                                    ]">
                                    <div class="w-24 shrink-0">
                                        <div class="text-sm font-black text-primary" :style="{ color: token.colorPrimary }">{{ translateDay(item.time_slot.session_day) }}</div>
                                        <div class="text-[10px] font-bold text-slate-400 mt-1 uppercase">{{ item.time_slot.session_time_start }} - {{ item.time_slot.session_time_end }}</div>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-black text-slate-900 dark:text-white truncate">{{ item.subject?.name }}</div>
                                        <div class="text-[10px] font-bold text-slate-500 dark:text-slate-400 mt-1">{{ $t('teacher_with_colon') }} {{ item.teacher?.full_name }}</div>
                                    </div>
                                    <div class="shrink-0">
                                        <div class="px-3 py-1 rounded-full bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest flex items-center gap-1.5">
                                            <EnvironmentOutlined /> {{ item.room?.name }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                     -->
                </div>

                <!-- Right Column -->
                <div class="lg:col-span-4 space-y-8">
                    <!-- Academic Results -->
                    <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 space-y-8">
                        <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest m-0 flex items-center gap-2">
                            <CheckCircleOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                            {{ $t('academic_results') }}
                        </h3>
                        
                        <div v-if="subjects.length === 0" class="py-10 text-center opacity-30">
                            <a-empty />
                        </div>
                        
                        <div class="space-y-4">
                            <div v-for="sub in subjects" :key="sub.id" 
                                class="flex items-center gap-4 p-4 rounded-3xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 group hover:translate-x-1 transition-all">
                                <div class="w-16 h-16 shrink-0 relative">
                                    <VueApexCharts 
                                        type="radialBar" 
                                        height="100" 
                                        :options="{
                                            chart: { sparkline: { enabled: true } },
                                            colors: [sub.color === 'success' ? '#10b981' : (sub.color === 'error' ? '#ef4444' : '#3b82f6')],
                                            plotOptions: {
                                                radialBar: {
                                                    hollow: { size: '55%' },
                                                    dataLabels: {
                                                        name: { show: false },
                                                        value: { 
                                                            offsetY: 4, 
                                                            fontSize: '12px', 
                                                            fontWeight: '800', 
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
                                    <div class="text-xs font-black text-slate-900 dark:text-white leading-snug truncate">{{ sub.name }}</div>
                                    <div v-if="sub.grade" class="mt-2 inline-flex px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-widest"
                                        :class="[
                                            sub.color === 'success' ? 'bg-emerald-500/10 text-emerald-500' : 
                                            sub.color === 'error' ? 'bg-red-500/10 text-red-500' : 
                                            'bg-slate-200 dark:bg-white/10 text-slate-500'
                                        ]">
                                        {{ sub.grade }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Announcements -->
                    <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 space-y-8">
                        <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest m-0 flex items-center gap-2">
                            <FileTextOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                            {{ $t('latest_announcements') }}
                        </h3>
                        
                        <div v-if="announcements.length === 0" class="py-10 text-center opacity-30">
                            <a-empty />
                        </div>

                        <div class="space-y-4">
                            <div v-for="ann in announcements" :key="ann.id" 
                                class="p-5 rounded-3xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 group cursor-pointer hover:border-primary/30 transition-all"
                                @click="showDetail(ann)">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="flex items-center gap-2">
                                        <div class="w-2 h-2 rounded-full" :class="ann.type === 'global' ? 'bg-blue-500 shadow-lg shadow-blue-500/50' : 'bg-amber-500'"></div>
                                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ formatDate(ann.publish_date).text }}</span>
                                    </div>
                                    <ArrowRightOutlined class="text-slate-300 group-hover:text-primary transition-colors group-hover:translate-x-1" />
                                </div>
                                <div class="text-xs font-black text-slate-900 dark:text-white leading-relaxed line-clamp-2">{{ ann.title }}</div>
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
                            <div class="px-3 py-1 rounded-full bg-primary/10 text-primary text-[10px] font-black uppercase tracking-widest"
                                :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                {{ formatDate(selectedAnnouncement.publish_date).text }}
                            </div>
                        </div>
                        <h2 class="text-2xl font-black text-slate-900 dark:text-white leading-tight m-0">{{ selectedAnnouncement.title }}</h2>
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
                        <h3 class="text-xl font-black text-slate-900 dark:text-white m-0">{{ selectedClass.subject?.name }}</h3>
                    </div>

                    <div class="space-y-4">
                        <div v-for="item in [
                            { icon: UserOutlined, label: $t('teacher'), value: selectedClass.teacher?.user_information?.full_name || selectedClass.teacher?.full_name, highlight: true },
                            { icon: EnvironmentOutlined, label: $t('room'), value: selectedClass.room?.name, tag: 'blue' },
                            { icon: CalendarOutlined, label: $t('day'), value: translateDay(selectedClass.time_slot?.session_day) },
                            { icon: ClockCircleOutlined, label: $t('time'), value: `${selectedClass.time_slot?.session_time_start} - ${selectedClass.time_slot?.session_time_end}` }
                        ]" :key="item.label" 
                            class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                            <div class="flex items-center gap-3">
                                <component :is="item.icon" class="text-slate-400" />
                                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">{{ item.label }}</span>
                            </div>
                            <div class="text-xs font-black text-slate-900 dark:text-white">
                                <span v-if="item.tag" class="px-2.5 py-1 rounded-full bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest">{{ item.value }}</span>
                                <span v-else :class="item.highlight ? 'text-primary' : ''" :style="item.highlight ? { color: token.colorPrimary } : {}">{{ item.value }}</span>
                            </div>
                        </div>
                    </div>

                    <Btn @click="classDetailVisible = false"
                        gradient="primary"
                        class="!w-full !py-6 !rounded-2xl !font-black !text-sm shadow-xl shadow-primary/30"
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
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}

:deep(.ant-modal-content) {
    @apply !rounded-[3rem] !p-8 dark:!bg-antdark;
}
:deep(.ant-modal-header) {
    @apply !p-0 !mb-4 dark:!bg-antdark dark:!border-slate-800;
}
:deep(.ant-modal-title) {
    @apply !text-xl !font-black dark:!text-white;
}

:deep(.premium-radio .ant-radio-button-wrapper) {
    @apply !h-auto !py-1.5 !px-4 !rounded-xl !border-none !bg-slate-100 dark:!bg-white/5 !text-[10px] !font-black !uppercase !tracking-widest !text-slate-400 transition-all !mx-0.5;
}
:deep(.premium-radio .ant-radio-button-wrapper-checked) {
    background-color: v-bind('token.colorPrimary + "1a"') !important;
    color: v-bind('token.colorPrimary') !important;
}
:deep(.dark .premium-radio .ant-radio-button-wrapper-checked) {
    background-color: v-bind('token.colorPrimary + "33"') !important;
}

:deep(.ant-calendar-picker-container) {
    @apply !rounded-3xl !overflow-hidden;
}
</style>






<script setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { router, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { theme } from 'ant-design-vue'
import {
    BookOutlined,
    FileTextOutlined,
    RightOutlined,
    ExclamationCircleOutlined,
    UserOutlined,
    ClockCircleOutlined,
    EnvironmentOutlined,
    DownOutlined,
    UpOutlined,
    CheckCircleOutlined,
    TrophyOutlined,
    BankOutlined,
    SolutionOutlined,
    CalendarOutlined,
    FilterOutlined
} from '@ant-design/icons-vue'
import VueApexCharts from 'vue3-apexcharts'
import dayjs from 'dayjs'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Object,
    options: Object,
    filters: Object
});

const selectedPeriodKey = ref(`${props.filters.academic_year_id}-${props.filters.semester_id}-${props.filters.year_level}`);

const handlePeriodChange = (val) => {
    const [ayId, semId, yl] = val.split('-');
    router.get(route('dashboard.students'), {
        academic_year_id: ayId,
        semester_id: semId,
        year_level: yl
    }, {
        preserveState: true,
        preserveScroll: true
    });
};

// Computed State
const student = computed(() => props.data?.student)
const announcements = computed(() => props.data?.announcements || [])
const latestEnrollment = computed(() => props.data?.latestEnrollment)
const ranking = computed(() => props.data?.ranking)
const subjects = computed(() => props.data?.all_subjects || [])

const detailVisible = ref(false)
const selectedAnnouncement = ref(null)
const viewType = ref('calendar') // Switchable: 'list' | 'calendar'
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
    const dayName = current.format('ddd'); // 'Mon', 'Tue', etc.
    const list = props.data?.timetables || [];
    return list
        .filter(item => item.time_slot?.session_day === dayName)
        .map(item => ({
            type: 'processing',
            content: `${item.subject?.name} (${item.time_slot?.session_time_start})`,
            originalItem: item
        }));
};

const getMonthData = (current) => {
    return null;
};
// Formatting Helpers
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

// Timetable List Logic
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
    <AuthenticatedLayout>
        <div class="dashboard-wrapper">
            
            <!-- Payment Alert (Only shows if no payments found) -->
            <transition name="fade">
                <a-alert 
                    v-if="latestEnrollment && (!latestEnrollment.payments || latestEnrollment.payments.length === 0)" 
                    type="warning" 
                    show-icon 
                    class="alert-premium"
                >
                    <template #message><span class="font-bold">{{ $t('payment_incomplete') }}</span></template>
                    <template #description>{{ $t('payment_alert_desc') }}</template>
                    <template #action>
                        <Link href="/my_register">
                            <a-button type="primary" size="small" shape="round">{{ $t('pay_now') }}</a-button>
                        </Link>
                    </template>
                </a-alert>
            </transition>

            <!-- Profile Hero Section (Cloned from Teacher Dashboard) -->
            <a-card :bordered="true" class="welcome-glass-card mb-6">
                <div class="welcome-gradient-overlay"></div>
                <div class="welcome-content">
                    <div class="welcome-inner-layout">
                        <div class="avatar-wrapper">
                            <a-avatar :size="100" :src="student?.user_information?.avatar ? `/storage/${student.user_information.avatar}` : null" class="premium-avatar">
                                <template #icon><UserOutlined /></template>
                            </a-avatar>
                            <div class="avatar-status-dot"></div>
                        </div>
                        <div class="welcome-text-group">
                            <h1 class="greeting text-white">
                                {{ $t('hello') }} {{ student?.user_information?.full_name }}
                            </h1>
                            <p class="subtitle">{{ $t('welcome_to_nmu_lms') }}</p>
                            <div class="badge-row mt-3">
                                <div class="glass-badge">
                                    <SolutionOutlined /> {{ $t('id') }}: {{ student?.code }}
                                </div>
                                <div class="glass-badge">
                                    <BankOutlined /> {{ latestEnrollment?.curriculum?.major_degree_level?.major?.name }}
                                </div>
                                <div class="glass-badge badge-year p-0">
                                    <a-select 
                                        v-model:value="selectedPeriodKey" 
                                        class="badge-select" 
                                        :bordered="false"
                                        @change="handlePeriodChange"
                                    >
                                        <template #prefix><FilterOutlined class="mr-1" /></template>
                                        <a-select-option v-for="h in options.history" :key="`${h.academic_year_id}-${h.semester_id}-${h.year_level}`" :value="`${h.academic_year_id}-${h.semester_id}-${h.year_level}`">
                                            {{ h.academic_year_name }} | {{ h.semester_name }} | ឆ្នាំទី {{ h.year_level }}
                                        </a-select-option>
                                    </a-select>
                                </div>
                                <div v-if="ranking" class="glass-badge badge-semester">
                                    <TrophyOutlined class="gold mr-2" /> {{ $t('ranking') }}: {{ ranking.rank }}/{{ ranking.total }}
                                </div>
                                <div v-if="ranking" class="glass-badge badge-grade">
                                    {{ $t('average_grade') }}: {{ ranking.average_score }} ({{ ranking.grade }})
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </a-card>

            <a-row :gutter="[20, 20]" class="mt-6">
                <!-- Left Column: Subjects and Schedule -->
                <a-col :xs="24" :lg="16">
                    <a-flex vertical gap="large">
                        
                        <!-- Subjects Results -->
                        <a-card :bordered="false" class="glass-card section-card">
                            <template #title>
                                <div class="card-header-title"><CheckCircleOutlined /> {{ $t('academic_results') }}</div>
                            </template>
                            <a-empty v-if="subjects.length === 0" />
                            <a-row :gutter="[16, 16]">
                                <a-col v-for="sub in subjects" :key="sub.id" :xs="24" :sm="12" :md="8" :lg="6">
                                    <div class="subject-mini-card">
                                        <div class="card-chart-area">
                                            <VueApexCharts 
                                                type="radialBar" 
                                                height="110" 
                                                :options="{
                                                    chart: { sparkline: { enabled: true } },
                                                    colors: [sub.color === 'success' ? '#52c41a' : (sub.color === 'error' ? '#f5222d' : '#1890ff')],
                                                    plotOptions: {
                                                        radialBar: {
                                                            hollow: { size: '55%' },
                                                            dataLabels: {
                                                                name: { show: false },
                                                                value: { 
                                                                    offsetY: 5, 
                                                                    fontSize: '14px', 
                                                                    fontWeight: '800', 
                                                                    color: token.colorTextHeading,
                                                                    formatter: (val) => val === 0 && !sub.score ? '-' : val 
                                                                }
                                                            }
                                                        }
                                                    }
                                                }" 
                                                :series="[sub.score || 0]" 
                                            />
                                        </div>
                                        <div class="card-info-area">
                                            <div class="sub-title">{{ sub.name }}</div>
                                            <div class="sub-grade-tag" :class="sub.color" v-if="sub.grade">{{ sub.grade }}</div>
                                        </div>
                                    </div>
                                </a-col>
                            </a-row>
                        </a-card>

                        <!-- Timetable Section -->
                        <a-card :bordered="false" class="glass-card section-card" :class="{ 'calendar-card': viewType === 'calendar' }">
                            <template #title>
                                <div class="card-header-title">
                                    <ClockCircleOutlined v-if="viewType === 'list'" />
                                    <CalendarOutlined v-else />
                                    {{ viewType === 'list' ? $t('timetable') : 'កាលវិភាគសិក្សាទម្រង់ Calendar' }}
                                </div>
                            </template>
                            <template #extra>
                                <a-space>
                                    <a-radio-group v-model:value="viewType" button-style="solid" size="small">
                                        <a-radio-button value="list">កាលវិភាគសិក្សា</a-radio-button>
                                        <a-radio-button value="calendar">Calendar</a-radio-button>
                                    </a-radio-group>
                                    
                                    <template v-if="viewType === 'list'">
                                        <a-button type="link" size="small" @click="showAllTimetable = !showAllTimetable">
                                            {{ showAllTimetable ? $t('show_less') : $t('show_all') }}
                                        </a-button>
                                    </template>

                                    <Link href="/myTimetables">
                                        <a-button type="primary" size="small" shape="round">
                                             {{ $t('my_timetable') }}
                                        </a-button>
                                    </Link>
                                </a-space>
                            </template>

                            <div v-if="viewType === 'calendar'" class="calendar-wrapper-inner">
                                <a-calendar v-model:value="calendarValue">
                                    <template #dateCellRender="{ current }">
                                        <div class="date-cell-clickable" @click="showDayDetail(current)">
                                            <ul class="events">
                                                <li v-for="item in getListData(current)" :key="item.content" @click.stop="showClassDetail(item.originalItem)">
                                                    <div class="calendar-event-link">
                                                        <a-badge :status="item.type" :text="item.content" />
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </template>
                                    <template #monthCellRender="{ current }">
                                        <div v-if="getMonthData(current)" class="notes-month">
                                            <section>{{ getMonthData(current) }}</section>
                                            <span>Backlog number</span>
                                        </div>
                                    </template>
                                </a-calendar>
                            </div>

                            <div v-else class="schedule-timeline">
                                <a-empty v-if="sortedTimetables.length === 0" :description="$t('no_schedule_found')" />
                                <div 
                                    v-for="(item, idx) in sortedTimetables" 
                                    :key="idx" 
                                    class="schedule-item"
                                    :class="{ 'today-item': item.time_slot.session_day === todayStr }"
                                >
                                    <div class="time-col">
                                        <div class="day-kh">{{ translateDay(item.time_slot.session_day) }}</div>
                                        <div class="time-range">{{ item.time_slot.session_time_start }} - {{ item.time_slot.session_time_end }}</div>
                                    </div>
                                    <div class="info-col">
                                        <div class="subject-name">{{ item.subject?.name }}</div>
                                        <div class="teacher-name">{{ $t('teacher_with_colon') }} {{ item.teacher?.full_name }}</div>
                                    </div>
                                    <div class="room-col">
                                        <a-tag color="blue"><EnvironmentOutlined /> {{ item.room?.name }}</a-tag>
                                    </div>
                                </div>
                            </div>
                        </a-card>
                    </a-flex>
                </a-col>

                <!-- Right Column: Announcements -->
                <a-col :xs="24" :lg="8">
                    <a-card :bordered="false" class="glass-card section-card full-height">
                        <template #title>
                            <div class="card-header-title"><FileTextOutlined /> {{ $t('latest_announcements') }}</div>
                        </template>
                        <div class="announcement-list">
                            <a-empty v-if="announcements.length === 0" />
                            <div 
                                v-for="ann in announcements" 
                                :key="ann.id" 
                                class="ann-item-premium"
                                @click="showDetail(ann)"
                            >
                                <div class="ann-dot" :class="ann.type"></div>
                                <div class="ann-info">
                                    <div class="ann-title">{{ ann.title }}</div>
                                    <div class="ann-date">{{ formatDate(ann.publish_date).text }}</div>
                                </div>
                                <RightOutlined class="ann-arrow" />
                            </div>
                        </div>
                    </a-card>
                </a-col>
            </a-row>

            <!-- Announcement Modal -->
            <a-modal v-model:visible="detailVisible" :footer="null" :closable="true" centered width="600px">
                <div v-if="selectedAnnouncement" class="modal-content-styled">
                    <img v-if="selectedAnnouncement.image" :src="`/storage/${selectedAnnouncement.image}`" class="modal-img" />
                    <div class="modal-body">
                        <a-tag :color="formatDate(selectedAnnouncement.publish_date).color">
                            {{ formatDate(selectedAnnouncement.publish_date).text }}
                        </a-tag>
                        <h2 class="mt-4">{{ selectedAnnouncement.title }}</h2>
                        <a-divider />
                        <p class="modal-text">{{ selectedAnnouncement.content }}</p>
                    </div>
                </div>
            </a-modal>
 
            <!-- Class Detail Modal -->
            <a-modal v-model:visible="classDetailVisible" :title="$t('class_detail') || 'ព័ត៌មានលម្អិតនៃកម្មវិធីសិក្សា'" :footer="null" centered width="500px">
                <div v-if="selectedClass" class="class-detail-modal">
                    <div class="detail-hero">
                        <div class="hero-icon-wrapper">
                            <BookOutlined class="hero-icon" />
                        </div>
                        <h3>{{ selectedClass.subject?.name }}</h3>
                    </div>
                    <a-descriptions :column="1" bordered class="mt-4">
                        <a-descriptions-item :label="$t('teacher')">
                            <span class="font-bold">{{ selectedClass.teacher?.user_information?.full_name || selectedClass.teacher?.full_name }}</span>
                        </a-descriptions-item>
                        <a-descriptions-item :label="$t('room')">
                            <a-tag color="blue">{{ selectedClass.room?.name }}</a-tag>
                        </a-descriptions-item>
                        <a-descriptions-item :label="$t('day')">
                            {{ translateDay(selectedClass.time_slot?.session_day) }}
                        </a-descriptions-item>
                        <a-descriptions-item :label="$t('time')">
                            <ClockCircleOutlined class="mr-1" /> {{ selectedClass.time_slot?.session_time_start }} - {{ selectedClass.time_slot?.session_time_end }}
                        </a-descriptions-item>
                    </a-descriptions>
                    <div class="mt-6">
                         <a-button type="primary" size="large" shape="round" block @click="classDetailVisible = false">
                            {{ $t('close') || 'បិទ' }}
                        </a-button>
                    </div>
                </div>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.dashboard-wrapper {
    padding: 20px;
    max-width: 1440px;
    margin: 0 auto;
}

.welcome-glass-card {
    position: relative;
    overflow: hidden;
    border-radius: 24px;
    background: linear-gradient(135deg, v-bind('token.colorPrimary') 0%, #001529 100%);
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
}

.welcome-gradient-overlay {
    position: absolute;
    inset: 0;
    background: url('https://www.transparenttextures.com/patterns/cubes.png');
    opacity: 0.5;
}

.welcome-content {
    position: relative;
    z-index: 1;
    padding: 30px 20px;
}

.welcome-inner-layout {
    display: flex;
    align-items: center;
    gap: 32px;
}

.avatar-wrapper {
    position: relative;
    flex-shrink: 0;
}

.premium-avatar {
    border: 4px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.2);
}

.avatar-status-dot {
    position: absolute;
    bottom: 5px;
    right: 5px;
    width: 20px;
    height: 20px;
    background: #52c41a;
    border: 4px solid #001529;
    border-radius: 50%;
}

.greeting {
    font-size: clamp(1.5rem, 4vw, 2.2rem);
    font-weight: 800;
    margin: 0;
    letter-spacing: -0.5px;
}

.subtitle {
    font-size: 1.1rem;
    color: rgba(255, 255, 255, 0.8);
    margin-top: 4px;
}

.badge-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}

.glass-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 16px;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 30px;
    color: #fff;
    font-size: 13px;
}

.badge-year     { background: rgba(24, 144, 255, 0.35); border-color: rgba(24, 144, 255, 0.6); }
.badge-semester { background: rgba(82, 196, 26, 0.30);  border-color: rgba(82, 196, 26, 0.5);  }
.badge-grade    { background: rgba(250, 173, 20, 0.30); border-color: rgba(250, 173, 20, 0.5); }

.badge-select {
    color: #fff !important;
    min-width: 150px;
}

:deep(.badge-select .ant-select-selection-item) {
    color: #fff !important;
    font-weight: 700;
}
:deep(.badge-select .ant-select-arrow) {
    color: rgba(255, 255, 255, 0.7) !important;
}

.p-0 { padding: 0 !important; }
.text-white { color: #fff !important; }

.gold { color: #ffd700; }

/* Subject Cards */
.subject-mini-card {
    background: v-bind('token.colorBgContainer');
    border: 1px solid v-bind('token.colorBorderSecondary');
    padding: 12px;
    border-radius: 20px;
    height: 100%;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    gap: 10px;
}
.subject-mini-card:hover { 
    transform: translateY(-5px); 
    border-color: v-bind('token.colorPrimary'); 
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
}
.card-chart-area {
    width: 70px;
    flex-shrink: 0;
}
.card-info-area {
    flex: 1;
    min-width: 0;
}
.sub-title { 
    font-size: 0.85rem; 
    font-weight: 700; 
    color: v-bind('token.colorTextHeading'); 
    margin-bottom: 6px; 
    display: -webkit-box; 
    -webkit-line-clamp: 2; 
    -webkit-box-orient: vertical; 
    overflow: hidden; 
    line-height: 1.3;
}
.sub-grade-tag {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 800;
    text-transform: uppercase;
}
.sub-grade-tag.success { background: #f6ffed; color: #52c41a; border: 1px solid #b7eb8f; }
.sub-grade-tag.error { background: #fff1f0; color: #f5222d; border: 1px solid #ffa39e; }
.sub-grade-tag.default { background: #f0f2f5; color: #8c8c8c; border: 1px solid #d9d9d9; }
 
/* Timetable List Styles */
.schedule-item {
    display: flex;
    padding: 15px;
    border-radius: 16px;
    margin-bottom: 10px;
    background: v-bind('token.colorFillTertiary');
    border: 1px solid transparent;
    gap: 15px;
    align-items: center;
    transition: 0.3s;
}
.schedule-item.today-item { 
    background: v-bind('token.colorPrimaryBg'); 
    border-color: v-bind('token.colorPrimary'); 
}
.time-col { min-width: 100px; }
.day-kh { font-weight: 800; color: v-bind('token.colorPrimary'); font-size: 1rem; }
.time-range { font-size: 0.8rem; color: v-bind('token.colorTextDescription'); }
.info-col { flex: 1; }
.subject-name { font-weight: 700; font-size: 1rem; color: v-bind('token.colorTextHeading'); }
.teacher-name { font-size: 0.85rem; color: v-bind('token.colorTextSecondary'); }

/* Calendar Styles */
.calendar-card {
    min-height: 500px;
}
.calendar-wrapper-inner :deep(.ant-picker-calendar-header) {
    padding: 12px 0;
}
.events {
    list-style: none;
    margin: 0;
    padding: 0;
}
.events :deep(.ant-badge-status-text) {
    font-size: 11px;
    color: v-bind('token.colorTextSecondary');
}
.calendar-event-link {
    cursor: pointer;
    transition: all 0.2s;
    padding: 2px 4px;
    border-radius: 4px;
}
.calendar-event-link:hover {
    background: v-bind('token.colorFillTertiary');
}
.notes-month {
  text-align: center;
}
.notes-month section {
  font-size: 24px;
}

/* Class Detail Modal Styling */
.class-detail-modal .detail-hero {
    text-align: center;
    padding: 20px 0;
    background: v-bind('token.colorPrimaryBg');
    border-radius: 12px;
    margin-bottom: 20px;
}
.class-detail-modal .hero-icon-wrapper {
    width: 60px;
    height: 60px;
    background: v-bind('token.colorPrimary');
    color: #fff;
    font-size: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    margin: 0 auto 12px;
    box-shadow: 0 4px 15px v-bind('token.colorPrimaryHover');
}
.class-detail-modal h3 {
    margin: 0;
    font-size: 1.4rem;
    font-weight: 800;
    color: v-bind('token.colorTextHeading');
}

/* Announcements */
.ann-item-premium {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px;
    border-radius: 12px;
    cursor: pointer;
    margin-bottom: 8px;
    transition: 0.2s;
}
.ann-item-premium:hover { background: v-bind('token.colorFillTertiary'); }
.ann-dot { width: 8px; height: 8px; border-radius: 50%; background: #d9d9d9; flex-shrink: 0; }
.ann-dot.global { background: #1890ff; box-shadow: 0 0 8px #1890ff; }
.ann-dot.internal { background: #faad14; }
.ann-info { flex: 1; }
.ann-title { font-weight: 600; font-size: 0.95rem; display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
.ann-date { font-size: 0.75rem; color: v-bind('token.colorTextDescription'); }

/* Responsive adjustments */
@media (max-width: 768px) {
    .dashboard-wrapper { padding: 10px; }
    .hero-card { padding: 15px; border-radius: 16px; }
    .flex-center { display: flex; justify-content: center; }
    .student-info-container { text-align: center; }
    .info-badges { justify-content: center; }
    .schedule-item { flex-direction: column; text-align: center; gap: 5px; }
    .time-col { min-width: auto; }
    .room-col { margin-top: 5px; }
}

.glass-card { border-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
.card-header-title { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 1.1rem; }
.alert-premium { border-radius: 15px; border: none; margin-bottom: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
.modal-img { width: 100%; height: 250px; object-fit: cover; border-radius: 10px; }
.modal-body { padding: 20px 0; }
.modal-text { white-space: pre-wrap; line-height: 1.8; color: v-bind('token.colorTextSecondary'); }
</style>
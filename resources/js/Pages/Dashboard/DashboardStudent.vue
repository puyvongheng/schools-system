<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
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
    SolutionOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: {
        type: Object,
        default: () => ({})
    }
})

// Computed State
const student = computed(() => props.data?.student)
const announcements = computed(() => props.data?.announcements || [])
const latestEnrollment = computed(() => props.data?.latestEnrollment)
const ranking = computed(() => props.data?.ranking)
const subjects = computed(() => props.data?.all_subjects || [])

const detailVisible = ref(false)
const selectedAnnouncement = ref(null)
const showAllTimetable = ref(false)

// Formatting Helpers
const showDetail = (item) => {
    selectedAnnouncement.value = item
    detailVisible.value = true
}

const formatDate = (date) => {
    if (!date) return { text: 'N/A', color: 'default' };
    const now = dayjs();
    const pubDate = dayjs(date);
    if (pubDate.isSame(now, 'day')) return { text: 'ថ្ងៃនេះ', color: 'error' };
    return { text: pubDate.format('DD MMM YYYY'), color: 'default' };
}

// Timetable Logic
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
    const dayMap = {
        'Mon': 'ចន្ទ', 'Tue': 'អង្គារ', 'Wed': 'ពុធ', 'Thu': 'ព្រហស្បតិ៍', 'Fri': 'សុក្រ', 'Sat': 'សៅរ៍', 'Sun': 'អាទិត្យ'
    };
    return dayMap[dayEn] || dayEn;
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
                    <template #message><span class="font-bold">ការបង់ប្រាក់មិនទាន់រួចរាល់</span></template>
                    <template #description>សូមបន្តទៅកាន់ការបង់ប្រាក់ដើម្បីរក្សាសិទ្ធិសិក្សាសម្រាប់ឆមាសនេះ។</template>
                    <template #action>
                        <Link href="/my_register">
                            <a-button type="primary" size="small" shape="round">បង់ប្រាក់ឥឡូវនេះ</a-button>
                        </Link>
                    </template>
                </a-alert>
            </transition>

            <!-- Profile Hero Section -->
            <a-card :bordered="false" class="hero-card">
                <div class="hero-gradient"></div>
                <a-row :gutter="[24, 24]" align="middle">
                    <a-col :xs="24" :md="6" class="flex-center">
                        <a-avatar 
                            :size="{ xs: 100, sm: 120, md: 140, lg: 150 }" 
                            :src="student?.user_information?.avatar ? `/storage/${student.user_information.avatar}` : null" 
                            class="profile-avatar"
                        >
                            <template #icon><UserOutlined /></template>
                        </a-avatar>
                    </a-col>
                    <a-col :xs="24" :md="18">
                        <div class="student-info-container">
                            <h1 class="student-name">{{ student?.user_information?.full_name || 'Student Name' }}</h1>
                            <div class="info-badges">
                                <span class="info-tag"><SolutionOutlined /> ID: {{ student?.code }}</span>
                                <span class="info-tag"><BankOutlined /> {{ latestEnrollment?.curriculum?.major_degree_level?.major?.name }}</span>
                            </div>
                            
                            <!-- Academic Grid Info -->
                            <div class="academic-stats-grid">
                                <div class="stat-box">
                                    <span class="stat-label">ឆ្នាំសិក្សា</span>
                                    <span class="stat-value">{{ latestEnrollment?.curriculum?.academic_year?.name || 'N/A' }}</span>
                                </div>
                                <div class="stat-box">
                                    <span class="stat-label">ឆ្នាំទី / ឆមាស</span>
                                    <span class="stat-value">{{ latestEnrollment?.curriculum?.year_level }} / {{ latestEnrollment?.curriculum?.semester?.name }}</span>
                                </div>
                                <div class="stat-box ranking" v-if="ranking">
                                    <span class="stat-label">ចំណាត់ថ្នាក់</span>
                                    <span class="stat-value"><TrophyOutlined class="gold" /> {{ ranking.rank }}/{{ ranking.total }}</span>
                                </div>
                                <div class="stat-box grade" v-if="ranking">
                                    <span class="stat-label">មធ្យមភាគ / និទ្ទេស</span>
                                    <span class="stat-value">{{ ranking.average_score }} ({{ ranking.grade }})</span>
                                </div>
                            </div>
                        </div>
                    </a-col>
                </a-row>
            </a-card>

            <a-row :gutter="[20, 20]" class="mt-6">
                <!-- Left Column: Subjects and Schedule -->
                <a-col :xs="24" :lg="16">
                    <a-flex vertical gap="large">
                        
                        <!-- Subjects Results -->
                        <a-card :bordered="false" class="glass-card section-card">
                            <template #title>
                                <div class="card-header-title"><CheckCircleOutlined /> លទ្ធផលសិក្សាតាមមុខវិជ្ជា</div>
                            </template>
                            <a-empty v-if="subjects.length === 0" />
                            <a-row :gutter="[12, 12]">
                                <a-col v-for="sub in subjects" :key="sub.id" :xs="12" :sm="8" :md="6">
                                    <div class="subject-mini-card">
                                        <div class="sub-title">{{ sub.name }}</div>
                                        <div class="sub-score-wrap">
                                            <span class="sub-score" :class="sub.color">{{ sub.score ? parseFloat(sub.score) : '-' }}</span>
                                            <span v-if="sub.grade" class="sub-grade" :class="sub.color">{{ sub.grade }}</span>
                                        </div>
                                    </div>
                                </a-col>
                            </a-row>
                        </a-card>

                        <!-- Timetable -->
                        <a-card :bordered="false" class="glass-card section-card">
                            <template #title>
                                <div class="card-header-title"><ClockCircleOutlined /> កាលវិភាគបង្រៀន</div>
                            </template>
                            <template #extra>
                                <a-button type="link" size="small" @click="showAllTimetable = !showAllTimetable">
                                    {{ showAllTimetable ? 'បង្ហាញតិច' : 'បង្ហាញទាំងអស់' }}
                                </a-button>
                            </template>

                            <div class="schedule-timeline">
                                <a-empty v-if="sortedTimetables.length === 0" description="មិនទាន់មានកាលវិភាគ" />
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
                                        <div class="teacher-name">សាស្ត្រាចារ្យ៖ {{ item.teacher?.full_name }}</div>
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
                            <div class="card-header-title"><FileTextOutlined /> ដំណឹងថ្មីៗ</div>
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
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.dashboard-wrapper {
    padding: 20px;
    max-width: 1440px;
    margin: 0 auto;
}

/* Hero Card Styling */
.hero-card {
    background: #001529;
    border-radius: 24px;
    overflow: hidden;
    position: relative;
    padding: 20px;
}

.hero-gradient {
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background: linear-gradient(135deg, rgba(24, 144, 255, 0.2) 0%, rgba(0, 0, 0, 0) 100%);
    pointer-events: none;
}

.profile-avatar {
    border: 5px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
}

.student-name {
    color: #fff;
    font-size: clamp(1.5rem, 4vw, 2.2rem);
    font-weight: 800;
    margin: 0;
}

.info-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 10px;
}

.info-tag {
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.9rem;
    background: rgba(255, 255, 255, 0.08);
    padding: 4px 12px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Academic Stats Grid */
.academic-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 15px;
    margin-top: 25px;
}

.stat-box {
    background: rgba(255, 255, 255, 0.05);
    padding: 12px 16px;
    border-radius: 16px;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.stat-box.ranking { background: rgba(255, 215, 0, 0.1); border-color: rgba(255, 215, 0, 0.2); }
.stat-label { font-size: 0.75rem; color: rgba(255, 255, 255, 0.5); text-transform: uppercase; letter-spacing: 0.5px; }
.stat-value { display: block; color: #fff; font-size: 1.1rem; font-weight: 700; margin-top: 4px; }
.gold { color: #ffd700; }

/* Subject Cards */
.subject-mini-card {
    background: v-bind('token.colorBgContainer');
    border: 1px solid v-bind('token.colorBorderSecondary');
    padding: 12px;
    border-radius: 12px;
    height: 100%;
    transition: 0.3s;
}
.subject-mini-card:hover { transform: translateY(-3px); border-color: v-bind('token.colorPrimary'); }
.sub-title { font-size: 0.8rem; font-weight: 600; color: v-bind('token.colorTextSecondary'); margin-bottom: 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 38px; }
.sub-score-wrap { display: flex; justify-content: space-between; align-items: baseline; }
.sub-score { font-size: 1.2rem; font-weight: 800; }
.sub-grade { font-size: 0.9rem; font-weight: 700; opacity: 0.8; }
.sub-score.success { color: #52c41a; }
.sub-score.error { color: #f5222d; }

/* Timetable timeline */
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
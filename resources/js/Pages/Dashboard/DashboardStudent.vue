<script setup>
import { computed, ref, onMounted } from 'vue'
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
    CheckCircleOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import AOS from 'aos'
import 'aos/dist/aos.css'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Object
})

const student = computed(() => props.data.student)
const timetables = computed(() => props.data.timetables || [])
const announcements = computed(() => props.data.announcements || [])
const latestEnrollment = computed(() => props.data.latestEnrollment)
const semesters = computed(() => props.data.semesters)

const detailVisible = ref(false)
const selectedAnnouncement = ref(null)

const showDetail = (item) => {
    selectedAnnouncement.value = item
    detailVisible.value = true
}

const formatDate = (date) => {
    if (!date) return { text: 'មិនទាន់កំណត់', color: 'default' };
    const now = dayjs();
    const publishDate = dayjs(date);
    const diffDays = publishDate.diff(now, 'day');

    if (diffDays >= 0 && diffDays <= 7) {
        return { text: `ឆាប់ៗនេះ (${publishDate.format('DD/MM')})`, color: 'warning' };
    }
    return { text: publishDate.format('DD MMM YYYY'), color: 'default' };
}

const now = new Date();
const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const todayStr = days[now.getDay()];
const tomorrowStr = days[(now.getDay() + 1) % 7];

const getCardStyle = (sessionDay) => {
    if (sessionDay === todayStr) {
        return { borderLeft: `4px solid ${token.value.colorPrimary}`, background: token.value.colorFillTertiary };
    }
    if (sessionDay === tomorrowStr) {
        return { borderLeft: `4px solid ${token.value.colorWarning}`, background: token.value.colorWarningBg };
    }
    return { background: token.value.colorBgContainer };
};

const showAll = ref(false);

const sortedTimetables = computed(() => {
    const list = props.data.timetables ? [...props.data.timetables] : [];
    const sorted = list.sort((a, b) => {
        const getPriority = (day) => {
            if (day === todayStr) return 0;
            if (day === tomorrowStr) return 1;
            return 2;
        };
        const pA = getPriority(a.time_slot.session_day);
        const pB = getPriority(b.time_slot.session_day);
        if (pA !== pB) return pA - pB;
        return a.time_slot.session_time_start.localeCompare(b.time_slot.session_time_start);
    });

    if (!showAll.value) {
        return sorted.filter(item => {
            const d = item.time_slot.session_day;
            return d === todayStr || d === tomorrowStr;
        });
    }
    return sorted;
});

const hasMore = computed(() => {
    if (!props.data.timetables) return false;
    return props.data.timetables.some(item => {
        const d = item.time_slot.session_day;
        return d !== todayStr && d !== tomorrowStr;
    });
});

const translateDay = (dayEn) => {
    const dayMap = {
        'Mon': 'ចន្ទ', 'Tue': 'អង្គារ', 'Wed': 'ពុធ', 'Thu': 'ព្រហស្បតិ៍', 'Fri': 'សុក្រ', 'Sat': 'សៅរ៍', 'Sun': 'អាទិត្យ'
    };
    return dayMap[dayEn] || dayEn;
};

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})
</script>

<template>
    <AuthenticatedLayout>
        <div class="premium-student-dashboard" :style="{ background: token.colorBgLayout }">
            <!-- Decorative Orbs -->
            <div class="glow-orb orb-primary"></div>
            <div class="glow-orb orb-secondary"></div>

            <a-flex vertical gap="large" class="relative-content">
                <!-- Alert Section -->
                <transition name="fade">
                    <a-alert v-if="latestEnrollment?.payments?.length === 0" type="warning" show-icon class="glass-alert" data-aos="zoom-in">
                        <template #message><span class="font-bold">ការចុះឈ្មោះមិនទាន់រួចរាល់</span></template>
                        <template #description>សូមបង់ប្រាក់ថ្លៃសិក្សាដើម្បីបញ្ចប់ការចុះឈ្មោះសម្រាប់ឆមាសថ្មី។</template>
                        <template #icon><ExclamationCircleOutlined /></template>
                        <template #action>
                            <Link href="/my_register">
                                <a-button type="primary" shape="round">ទៅកាន់ការបង់ប្រាក់</a-button>
                            </Link>
                        </template>
                    </a-alert>
                </transition>

                <!-- Welcome/Profile Hero -->
                <a-card :bordered="false" class="profile-hero-card" data-aos="fade-down">
                    <div class="hero-overlay"></div>
                    <a-row :gutter="[24, 24]" align="middle" class="hero-content">
                        <a-col :xs="24" :md="6" class="text-center">
                            <a-avatar :size="120" :src="student?.user_information?.avatar ? `/storage/${student.user_information.avatar}` : null" class="hero-avatar">
                                <template #icon><UserOutlined /></template>
                            </a-avatar>
                        </a-col>
                        <a-col :xs="24" :md="18">
                            <div class="student-intro">
                                <h1 class="student-name">{{ student?.user_information?.full_name }}</h1>
                                <div class="student-meta">
                                    <span class="meta-item"><UserOutlined /> ID: {{ student?.code }}</span>
                                    <span class="meta-item"><BookOutlined /> {{ latestEnrollment?.major?.name }}</span>
                                </div>
                                <div class="academic-strip mt-4">
                                    <div class="strip-item">
                                        <span class="label">ឆ្នាំសិក្សា</span>
                                        <span class="value">{{ latestEnrollment?.academic_year?.name }}</span>
                                    </div>
                                    <div class="strip-item">
                                        <span class="label">ឆ្នាំទី / ឆមាស</span>
                                        <span class="value">{{ latestEnrollment?.year_level }} / {{ semesters?.name }}</span>
                                    </div>
                                    <div class="strip-item">
                                        <span class="label">វេនសិក្សា</span>
                                        <span class="value">{{ latestEnrollment?.shift?.name }}</span>
                                    </div>
                                </div>
                            </div>
                        </a-col>
                    </a-row>
                </a-card>

                <!-- Subject Results -->
                <a-card :bordered="false" class="glass-card" data-aos="fade-up">
                    <template #title>
                        <span class="card-title" :style="{ color: token.colorTextHeading }">
                            <CheckCircleOutlined class="mr-2" /> លទ្ធផលសិក្សាតាមមុខវិជ្ជា
                        </span>
                    </template>
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="subject in data.all_subjects" :key="subject.id" :xs="24" :sm="12" :md="8" :lg="6">
                            <div class="compact-subject-card" :style="{ background: token.colorBgContainer }">
                                <div class="subject-info">
                                    <span class="sub-label">មុខវិជ្ជា</span>
                                    <span class="sub-name" :style="{ color: token.colorTextSecondary }">{{ subject.name }}</span>
                                </div>
                                <div class="subject-score">
                                    <div class="score-badge" :class="parseFloat(subject.score) >= 50 ? 'pass' : 'fail'">
                                        {{ subject.score ? parseFloat(subject.score).toFixed(1) : '-' }}
                                    </div>
                                </div>
                            </div>
                        </a-col>
                    </a-row>
                </a-card>

                <a-row :gutter="[24, 24]">
                    <!-- Schedule -->
                    <a-col :xs="24" :lg="14" data-aos="fade-right">
                        <a-card :bordered="false" class="glass-card full-height">
                            <template #title>
                                <span class="card-title" :style="{ color: token.colorTextHeading }">
                                    <ClockCircleOutlined class="mr-2" /> កាលវិភាគបង្រៀន
                                </span>
                            </template>
                            <template #extra>
                                <a v-if="latestEnrollment && latestEnrollment.major_degree_level_id" target="_blank"
                                   :href="`/timetables/pdf?major_degree_level_id=${latestEnrollment.major_degree_level_id}&academic_years_id=${latestEnrollment.academic_year_id}&generation_id=${latestEnrollment.generation_id}&shift_id=${latestEnrollment.shift_id}&semester_id=${semesters?.id}&year_level=${latestEnrollment.year_level}`">
                                    <a-button type="primary" size="small" ghost>មើលកាលវិភាគពេញ</a-button>
                                </a>
                            </template>

                            <div class="modern-schedule">
                                <a-empty v-if="!sortedTimetables.length" description="មិនមានកាលវិភាគទេ" />
                                <div v-for="(item, idx) in sortedTimetables" :key="idx" class="schedule-card" 
                                     :style="getCardStyle(item.time_slot.session_day)" data-aos="fade-up" :data-aos-delay="idx*50">
                                    <div class="sched-time">
                                        <ClockCircleOutlined /> {{ item.time_slot.session_time_start }} - {{ item.time_slot.session_time_end }}
                                    </div>
                                    <div class="sched-main">
                                        <div class="sched-subject">{{ item.subject.name }}</div>
                                        <div class="sched-sub">ដោយលោកគ្រូ/អ្នកគ្រូ: {{ item.teacher.full_name }}</div>
                                    </div>
                                    <div class="sched-meta">
                                        <a-tag :color="item.time_slot.session_day === todayStr ? 'success' : 'processing'">
                                            {{ translateDay(item.time_slot.session_day) }}
                                        </a-tag>
                                        <div class="room-pill"><EnvironmentOutlined /> {{ item.room.name }}</div>
                                    </div>
                                </div>

                                <div v-if="hasMore" class="text-center mt-4">
                                    <a-button type="link" @click="showAll = !showAll" class="see-more-btn">
                                        <template v-if="!showAll">បង្ហាញទាំងអស់ <DownOutlined /></template>
                                        <template v-else>លាក់វិញ <UpOutlined /></template>
                                    </a-button>
                                </div>
                            </div>
                        </a-card>
                    </a-col>

                    <!-- Announcements -->
                    <a-col :xs="24" :lg="10" data-aos="fade-left">
                        <a-card :bordered="false" class="glass-card full-height">
                            <template #title>
                                <span class="card-title" :style="{ color: token.colorTextHeading }">
                                    <FileTextOutlined class="mr-2" /> ដំណឹងថ្មីៗ
                                </span>
                            </template>
                            <div class="modern-ann-list">
                                <div v-for="ann in announcements" :key="ann.id" class="ann-card hover-effect" @click="showDetail(ann)">
                                    <div class="ann-accent" :class="ann.type"></div>
                                    <div class="ann-content">
                                        <div class="ann-top">
                                            <span class="ann-title">{{ ann.title }}</span>
                                            <a-tag :color="formatDate(ann.publish_date).color" size="small">
                                                {{ formatDate(ann.publish_date).text }}
                                            </a-tag>
                                        </div>
                                    </div>
                                    <RightOutlined class="ann-arrow" />
                                </div>
                            </div>
                        </a-card>
                    </a-col>
                </a-row>
            </a-flex>

            <!-- Premium Modal -->
            <a-modal v-model:visible="detailVisible" :title="null" :footer="null" centered width="600px" class="premium-modal">
                <div v-if="selectedAnnouncement" class="modal-wrap">
                    <div v-if="selectedAnnouncement.image" class="modal-banner">
                        <img :src="`/storage/${selectedAnnouncement.image}`" alt="announcement">
                        <div class="banner-blur"></div>
                    </div>
                    <div class="modal-body">
                        <div class="modal-meta">
                            <a-tag :color="selectedAnnouncement.type === 'global' ? 'blue' : 'orange'">
                                {{ selectedAnnouncement.type === 'global' ? 'ដំណឹងទូទៅ' : 'ដំណឹងក្រុម' }}
                            </a-tag>
                            <span class="modal-time">{{ formatDate(selectedAnnouncement.publish_date).text }}</span>
                        </div>
                        <h2 class="modal-title" :style="{ color: token.colorTextHeading }">{{ selectedAnnouncement.title }}</h2>
                        <a-divider />
                        <div class="modal-desc" :style="{ color: token.colorTextSecondary }">
                            {{ selectedAnnouncement.content }}
                        </div>
                    </div>
                </div>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.premium-student-dashboard {
    min-height: calc(100vh - 64px);
    padding: 24px;
    position: relative;
    overflow: hidden;
}

/* Background Orbs */
.glow-orb {
    position: absolute;
    width: 500px;
    height: 500px;
    border-radius: 50%;
    filter: blur(120px);
    opacity: 0.12;
    z-index: 0;
    pointer-events: none;
}
.orb-primary { background: v-bind('token.colorPrimary'); top: -200px; right: -100px; }
.orb-secondary { background: #52c41a; bottom: -150px; left: -100px; }

.relative-content { position: relative; z-index: 1; }

/* Hero Card */
.profile-hero-card {
    background: linear-gradient(135deg, v-bind('token.colorPrimary') 0%, #001529 100%);
    border-radius: 24px;
    overflow: hidden;
    position: relative;
}
.hero-overlay {
    position: absolute;
    inset: 0;
    background: url('https://www.transparenttextures.com/patterns/carbon-fibre.png');
    opacity: 0.1;
}
.hero-content { position: relative; z-index: 1; padding: 10px 0; }
.hero-avatar { border: 4px solid rgba(255,255,255,0.2); box-shadow: 0 8px 32px rgba(0,0,0,0.2); }
.student-name { color: #fff; font-size: 2.2rem; font-weight: 800; margin-bottom: 8px; }
.student-meta { display: flex; gap: 20px; color: rgba(255,255,255,0.8); font-size: 1.1rem; }
.meta-item { display: flex; align-items: center; gap: 8px; }

.academic-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    padding: 15px 25px;
    border-radius: 20px;
    border: 1px solid rgba(255,255,255,0.1);
}
.strip-item { display: flex; flex-direction: column; }
.strip-item .label { color: rgba(255,255,255,0.6); font-size: 11px; text-transform: uppercase; letter-spacing: 1px; }
.strip-item .value { color: #fff; font-weight: 600; font-size: 15px; }

/* Glass Cards */
.glass-card {
    background: rgba(255, 255, 255, 0.75);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 24px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.04);
}
:deep(.dark-theme) .glass-card {
    background: rgba(30, 41, 59, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.card-title { font-size: 1.1rem; font-weight: 700; }

/* Subject Cards */
.compact-subject-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px;
    border-radius: 16px;
    border: 1px solid v-bind('token.colorBorderSecondary');
    transition: transform 0.3s;
}
.compact-subject-card:hover { transform: translateY(-5px); }
.sub-label { display: block; font-size: 10px; color: v-bind('token.colorTextDescription'); text-transform: uppercase; }
.sub-name { font-weight: 700; font-size: 14px; }
.score-badge {
    width: 45px;
    height: 45px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    font-weight: 800;
}
.score-badge.pass { background: #e6f7ff; color: #1890ff; }
.score-badge.fail { background: #fff1f0; color: #f5222d; }

/* Schedule Styling */
.schedule-card {
    display: grid;
    grid-template-columns: 140px 1fr auto;
    align-items: center;
    padding: 20px;
    margin-bottom: 12px;
    border-radius: 18px;
    transition: all 0.3s;
}
.schedule-card:hover { transform: scale(1.02); }
.sched-time { font-weight: 700; color: v-bind('token.colorTextSecondary'); }
.sched-subject { font-size: 1.1rem; font-weight: 800; }
.sched-sub { font-size: 13px; color: v-bind('token.colorTextDescription'); }
.sched-meta { text-align: right; }
.room-pill { font-size: 12px; margin-top: 4px; color: v-bind('token.colorPrimary'); font-weight: 600; }

/* Announcement Styling */
.ann-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: v-bind('token.colorFillTertiary');
    border-radius: 16px;
    margin-bottom: 12px;
    cursor: pointer;
    transition: 0.3s;
}
.ann-card:hover { background: v-bind('token.colorFillSecondary'); }
.ann-accent { width: 4px; height: 35px; border-radius: 2px; }
.ann-accent.global { background: #1890ff; }
.ann-accent.internal { background: #faad14; }
.ann-top { display: flex; justify-content: space-between; align-items: center; width: 100%; gap: 10px; }
.ann-title { font-weight: 700; flex: 1; }
.ann-content { flex: 1; }
.ann-arrow { color: #bfbfbf; }

/* Modal Premium */
.modal-banner { height: 200px; overflow: hidden; position: relative; border-radius: 20px 20px 0 0; }
.modal-banner img { width: 100%; height: 100%; object-fit: cover; }
.banner-blur { position: absolute; inset: 0; background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.4)); }
.modal-body { padding: 30px; }
.modal-meta { display: flex; justify-content: space-between; margin-bottom: 15px; }
.modal-title { font-size: 1.5rem; font-weight: 800; }
.modal-desc { line-height: 1.8; white-space: pre-wrap; }

@media (max-width: 768px) {
    .schedule-card { grid-template-columns: 1fr; gap: 10px; }
    .student-name { font-size: 1.6rem; }
    .academic-strip { padding: 10px; }
}
</style>

<script setup>
import { computed, ref, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { theme } from 'ant-design-vue'
import {
    CalendarOutlined,
    UserOutlined,
    RightOutlined,
    ClockCircleOutlined,
    EnvironmentOutlined,
    BookOutlined,
    FileTextOutlined,
    BellOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import AOS from 'aos'
import 'aos/dist/aos.css'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Object
})

const teacher = computed(() => props.data.teacher)
const schedules = computed(() => props.data.schedules || [])
const announcements = computed(() => props.data.announcements || [])

const detailVisible = ref(false)
const selectedAnnouncement = ref(null)

const showDetail = (item) => {
    selectedAnnouncement.value = item
    detailVisible.value = true
}

const formatDate = (date) => {
    if (!date) return 'មិនទាន់កំណត់'
    return dayjs(date).format('DD MMM YYYY')
}

const translateDay = (dayEn) => {
    const dayMap = {
        'Mon': 'ចន្ទ', 'Tue': 'អង្គារ', 'Wed': 'ពុធ', 'Thu': 'ព្រហស្បតិ៍', 'Fri': 'សុក្រ', 'Sat': 'សៅរ៍', 'Sun': 'អាទិត្យ'
    }
    return dayMap[dayEn] || dayEn
}

const todayStr = dayjs().format('ddd')

const getCardStyle = (sessionDay) => {
    if (sessionDay === todayStr) {
        return { 
            borderLeft: `4px solid ${token.value.colorPrimary}`, 
            background: token.value.colorFillTertiary,
            boxShadow: `0 4px 12px ${token.value.colorPrimary}20`
        }
    }
    return { background: token.value.colorBgContainer }
}

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})
</script>

<template>
    <AuthenticatedLayout>
        <div class="premium-dashboard" :style="{ background: token.colorBgLayout }">
            <!-- Background Orbs -->
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <a-row :gutter="[24, 24]" class="relative-content">
                <!-- Welcome Section -->
                <a-col :span="24" data-aos="fade-down">
                    <a-card :bordered="false" class="welcome-glass-card">
                        <div class="welcome-gradient-overlay"></div>
                        <a-flex align="center" gap="large" class="welcome-content">
                            <div class="avatar-wrapper">
                                <a-avatar :size="90" :src="teacher?.user_information?.avatar ? `/storage/${teacher.user_information.avatar}` : null" class="premium-avatar">
                                    <template #icon><UserOutlined /></template>
                                </a-avatar>
                                <div class="avatar-status-dot"></div>
                            </div>
                            <div class="welcome-text">
                                <h1 class="m-0 greeting" :style="{ color: '#fff' }">
                                    សួស្តី, លោក/លោកស្រី {{ teacher?.user_information?.full_name }}
                                </h1>
                                <p class="m-0 subtitle">សូមស្វាគមន៍មកកាន់ប្រព័ន្ធគ្រប់គ្រងការសិក្សា NMU</p>
                                <div class="badge-group mt-3">
                                    <div class="glass-badge">
                                        <BookOutlined /> {{ teacher?.position || 'គ្រូបង្រៀន' }}
                                    </div>
                                    <div class="glass-badge">
                                        <UserOutlined /> ID: {{ teacher?.code }}
                                    </div>
                                </div>
                            </div>
                        </a-flex>
                    </a-card>
                </a-col>

                <!-- Left Column: Schedule -->
                <a-col :xs="24" :lg="16" data-aos="fade-right">
                    <a-card :bordered="false" class="glass-card full-height">
                        <template #title>
                            <span class="card-title" :style="{ color: token.colorTextHeading }">
                                <CalendarOutlined class="mr-2" /> កាលវិភាគបង្រៀន
                            </span>
                        </template>
                        <template #extra>
                            <a-tag :color="token.colorPrimary" class="today-tag">
                                ថ្ងៃបច្ចុប្បន្ន: {{ translateDay(todayStr) }}
                            </a-tag>
                        </template>

                        <div class="schedule-container">
                            <a-empty v-if="schedules.length === 0" description="មិនមានកាលវិភាគបង្រៀនទេ" />
                            <div v-else class="schedule-list">
                                <div v-for="(item, index) in schedules" :key="index" class="schedule-item-card" 
                                     :style="getCardStyle(item.time_slot?.session_day)" data-aos="fade-up" :data-aos-delay="index * 100">
                                    <div class="item-header">
                                        <h3 class="subject-name" :style="{ color: token.colorTextHeading }">{{ item.subject?.name }}</h3>
                                        <a-tag :color="item.time_slot?.session_day === todayStr ? 'green' : 'blue'" class="day-tag">
                                            {{ translateDay(item.time_slot?.session_day) }}
                                        </a-tag>
                                    </div>
                                    <div class="item-details">
                                        <div class="detail-row">
                                            <span class="detail-item"><ClockCircleOutlined /> {{ item.time_slot?.session_time_start }} - {{ item.time_slot?.session_time_end }}</span>
                                            <span class="detail-item"><EnvironmentOutlined /> {{ item.room?.name || 'N/A' }}</span>
                                        </div>
                                        <div class="detail-row mt-2">
                                            <span class="major-info">
                                                <BookOutlined /> {{ item.major_degree_level?.major?.name }} 
                                                <span class="degree-lvl">({{ item.major_degree_level?.degree_level?.name }})</span>
                                            </span>
                                            <a-tag v-if="item.semester" class="semester-tag">{{ item.semester.name }}</a-tag>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a-card>
                </a-col>

                <!-- Right Column: Announcements & Quick Links -->
                <a-col :xs="24" :lg="8" data-aos="fade-left">
                    <a-flex vertical gap="middle">
                        <!-- Quick Links -->
                        <a-card :bordered="false" class="glass-card">
                            <template #title>
                                <span class="card-title" :style="{ color: token.colorTextHeading }">តំណភ្ជាប់រហ័ស</span>
                            </template>
                            <a-row :gutter="[12, 12]">
                                <a-col :span="12">
                                    <Link href="/educational/attendance">
                                        <div class="premium-link-box link-blue">
                                            <div class="link-icon"><CalendarOutlined /></div>
                                            <span>អវត្តមាន</span>
                                        </div>
                                    </Link>
                                </a-col>
                                <a-col :span="12">
                                    <Link href="/educational/scores">
                                        <div class="premium-link-box link-green">
                                            <div class="link-icon"><FileTextOutlined /></div>
                                            <span>បញ្ចូលពិន្ទុ</span>
                                        </div>
                                    </Link>
                                </a-col>
                            </a-row>
                        </a-card>

                        <!-- Announcements -->
                        <a-card :bordered="false" class="glass-card">
                            <template #title>
                                <span class="card-title" :style="{ color: token.colorTextHeading }">
                                    <BellOutlined class="mr-2" /> សេចក្តីជូនដំណឹង
                                </span>
                            </template>
                            <a-empty v-if="announcements.length === 0" />
                            <div v-else class="ann-list">
                                <div v-for="item in announcements" :key="item.id" class="ann-item" @click="showDetail(item)">
                                    <div class="ann-icon" :class="item.type"></div>
                                    <div class="ann-body">
                                        <div class="ann-title" :style="{ color: token.colorTextHeading }">{{ item.title }}</div>
                                        <div class="ann-date">{{ formatDate(item.publish_date) }}</div>
                                    </div>
                                    <RightOutlined class="ann-arrow" />
                                </div>
                            </div>
                        </a-card>
                    </a-flex>
                </a-col>
            </a-row>

            <!-- Premium Announcement Modal -->
            <a-modal v-model:visible="detailVisible" :title="null" :footer="null" centered width="650px" class="premium-modal">
                <div v-if="selectedAnnouncement" class="modal-inner">
                    <div v-if="selectedAnnouncement.image" class="modal-hero">
                        <img :src="`/storage/${selectedAnnouncement.image}`" alt="announcement" class="hero-img">
                        <div class="hero-overlay"></div>
                    </div>
                    <div class="modal-content-area">
                        <div class="modal-header">
                            <a-tag :color="selectedAnnouncement.type === 'global' ? 'blue' : 'orange'" class="mb-2">
                                {{ selectedAnnouncement.type === 'global' ? 'ដំណឹងទូទៅ' : 'ដំណឹងផ្ទៃក្នុង' }}
                            </a-tag>
                            <h2 class="modal-title" :style="{ color: token.colorTextHeading }">{{ selectedAnnouncement.title }}</h2>
                            <p class="modal-date"><ClockCircleOutlined /> ចេញផ្សាយ: {{ formatDate(selectedAnnouncement.publish_date) }}</p>
                        </div>
                        <a-divider />
                        <div class="modal-text" :style="{ color: token.colorTextSecondary }">
                            {{ selectedAnnouncement.content }}
                        </div>
                    </div>
                </div>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.premium-dashboard {
    min-height: calc(100vh - 64px);
    padding: 30px;
    position: relative;
    overflow: hidden;
}

/* Background Decorations */
.glow-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(80px);
    z-index: 0;
    opacity: 0.15;
    pointer-events: none;
}
.orb-1 {
    width: 400px;
    height: 400px;
    background: v-bind('token.colorPrimary');
    top: -100px;
    right: -100px;
}
.orb-2 {
    width: 300px;
    height: 300px;
    background: #52c41a;
    bottom: -50px;
    left: -50px;
}

.relative-content {
    position: relative;
    z-index: 1;
}

/* Glass Cards */
.glass-card {
    background: rgba(255, 255, 255, 0.7);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s ease;
}
:deep(.dark-theme) .glass-card {
    background: rgba(30, 41, 59, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.1);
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
    opacity: 0.1;
}

.welcome-content {
    position: relative;
    z-index: 1;
    padding: 20px 10px;
}

.premium-avatar {
    border: 4px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 0 20px rgba(0, 0, 0, 0.2);
}

.avatar-wrapper {
    position: relative;
}

.avatar-status-dot {
    position: absolute;
    bottom: 5px;
    right: 5px;
    width: 16px;
    height: 16px;
    background: #52c41a;
    border: 3px solid #002766;
    border-radius: 50%;
}

.greeting {
    font-size: 2.2rem;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.subtitle {
    font-size: 1.1rem;
    color: rgba(255, 255, 255, 0.8);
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
    margin-right: 10px;
}

/* Schedule Items */
.schedule-item-card {
    padding: 20px;
    margin-bottom: 16px;
    border-radius: 16px;
    border: 1px solid v-bind('token.colorBorderSecondary');
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.schedule-item-card:hover {
    transform: translateX(10px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}

.subject-name {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 700;
}

.detail-row {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 6px;
    color: v-bind('token.colorTextSecondary');
    font-size: 14px;
}

.major-info {
    font-size: 14px;
    color: v-bind('token.colorTextSecondary');
}

.degree-lvl {
    font-weight: 600;
    color: v-bind('token.colorPrimary');
}

/* Quick Links */
.premium-link-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    padding: 24px 10px;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.3s;
    font-weight: 600;
}

.link-blue { background: #e6f7ff; color: #1890ff; }
.link-green { background: #f6ffed; color: #52c41a; }

.premium-link-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
}

.link-icon {
    font-size: 28px;
}

/* Announcements */
.ann-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.3s;
}

.ann-item:hover {
    background: v-bind('token.colorFillTertiary');
}

.ann-icon {
    width: 8px;
    height: 40px;
    border-radius: 4px;
}
.ann-icon.global { background: v-bind('token.colorPrimary'); }
.ann-icon.internal { background: #faad14; }

.ann-body { flex: 1; }
.ann-title { font-weight: 600; font-size: 15px; margin-bottom: 2px; }
.ann-date { font-size: 12px; color: v-bind('token.colorTextDescription'); }
.ann-arrow { color: #d9d9d9; font-size: 12px; }

/* Modal Styles */
.modal-hero {
    position: relative;
    height: 250px;
    border-radius: 20px 20px 0 0;
    overflow: hidden;
}

.hero-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.6));
}

.modal-content-area {
    padding: 25px;
}

.modal-title {
    font-size: 1.5rem;
    font-weight: 800;
    margin: 10px 0;
}

.modal-text {
    line-height: 1.8;
    font-size: 16px;
    white-space: pre-wrap;
}

@media (max-width: 768px) {
    .premium-dashboard { padding: 15px; }
    .greeting { font-size: 1.5rem; }
    .detail-row { gap: 10px; }
}
</style>

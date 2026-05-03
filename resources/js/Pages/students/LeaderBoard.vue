<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import ActionCard from '@/Pages/components/ActionCard.vue'
import { theme } from 'ant-design-vue'
import { 
    TrophyOutlined, 
    UserOutlined, 
    TeamOutlined, 
    BookOutlined,
    SafetyCertificateOutlined,
    NotificationOutlined,
    ScheduleOutlined,
    CalendarOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    positions: Array,
    student: Object
})

const currentPosition = computed(() => props.positions[0] || {})
</script>

<template>
    <AuthenticatedLayout :header-title="t('student_leader_board') || 'តួនាទីប្រធានថ្នាក់'">
        <PageHeader 
            :title="t('leader_board') || 'ការងារប្រធានថ្នាក់'" 
            :sub-title="t('leader_board_subtitle') || 'Manage and lead your classmates effectively'"
        >
            <template #title>
                <div class="d-flex align-items-center gap-3">
                    <div class="leader-icon-wrapper">
                        <TrophyOutlined />
                    </div>
                    <div>
                        <h2 class="m-0 font-bold text-heading">{{ t('leader_board') || 'តួនាទីប្រធានថ្នាក់' }}</h2>
                        <div class="text-xs text-muted">
                            {{ student.user_information?.first_name }} {{ student.user_information?.last_name }} • {{ student.code }}
                        </div>
                    </div>
                </div>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <div class="row g-4">
                <!-- Status Card -->
                <div class="col-12 col-xl-8">
                    <a-card :bordered="false" class="premium-card welcome-leader-card">
                        <div class="welcome-content">
                            <div class="status-badge">
                                <SafetyCertificateOutlined /> {{ t('active_leader') || 'កំពុងកាន់តំណែង' }}
                            </div>
                            <h1 class="welcome-title">{{ t('congrats_leader') || 'សួស្តី! អ្នកគឺជាប្រធានថ្នាក់' }}</h1>
                            <p class="welcome-desc">
                                {{ t('leader_welcome_msg') || 'You have been assigned as a leader for this curriculum. Your role is vital for class coordination and success.' }}
                            </p>
                            
                            <div class="curriculum-info mt-4">
                                <div class="info-item">
                                    <BookOutlined />
                                    <span>{{ currentPosition.curriculum?.major_degree_level?.major?.name }}</span>
                                </div>
                                <div class="info-item">
                                    <ScheduleOutlined />
                                    <span>{{ currentPosition.curriculum?.academic_year?.name }} - {{ currentPosition.curriculum?.semester?.name }}</span>
                                </div>
                                <div class="info-item">
                                    <UserOutlined />
                                    <span>{{ currentPosition.role?.toUpperCase() }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="welcome-illustration">
                            <TrophyOutlined class="bg-icon" />
                        </div>
                    </a-card>

                    <!-- Quick Actions / Responsibilities -->
                    <div class="mt-4">
                        <h3 class="section-title mb-3">{{ t('leader_responsibilities') || 'ភារកិច្ច និងការងារ' }}</h3>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <ActionCard 
                                    :title="t('attendance_monitoring') || 'តាមដានវត្តមានសិស្ស'"
                                    :description="t('attendance_monitoring_desc') || 'មើល និងជួយតាមដានវត្តមានសិស្សក្នុងថ្នាក់។'"
                                    icon="TeamOutlined"
                                    bg-class="bg-success"
                                    href="/student/leader/student/attendance"
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <ActionCard 
                                    :title="t('teacher_attendance') || 'វត្តមានគ្រូបង្រៀន'"
                                    :description="t('teacher_attendance_desc') || 'តាមដានវត្តមានគ្រូបង្រៀនប្រចាំថ្ងៃ។'"
                                    icon="ScheduleOutlined"
                                    bg-class="bg-warning"
                                    href="/student/leader/teacher/attendance"
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <ActionCard 
                                    :title="t('view_scores') || 'មើលពិន្ទុ'"
                                    :description="t('view_scores_desc') || 'មើលលទ្ធផលសិក្សារបស់មិត្តរួមថ្នាក់។'"
                                    icon="BookOutlined"
                                    bg-class="bg-info"
                                    href="/student/leader/score"
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <ActionCard 
                                    :title="t('class_announcements') || 'សេចក្តីជូនដំណឹងថ្នាក់'"
                                    :description="t('class_announcements_desc') || 'Share important updates with your classmates.'"
                                    icon="NotificationOutlined"
                                    bg-class="bg-primary"
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <ActionCard 
                                    :title="t('view_timetable') || 'មើលកាលវិភាគ'"
                                    :description="t('view_timetable_desc') || 'ពិនិត្យមើលកាលវិភាគសិក្សារបស់ថ្នាក់។'"
                                    icon="CalendarOutlined"
                                    bg-class="bg-secondary"
                                    href="/student/leader/Timetables"
                                />
                            </div>

                            <div class="col-12 col-md-6">
                                <ActionCard 
                                    :title="t('class_list') || 'បញ្ជីឈ្មោះសិស្ស'"
                                    :description="t('class_list_desc') || 'មើលបញ្ជីឈ្មោះ និងព័ត៌មានមិត្តរួមថ្នាក់។'"
                                    icon="UserOutlined"
                                    bg-class="bg-dark"
                                    href="/student/leader/student"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Side Stats -->
                <div class="col-12 col-xl-4">
                    <a-card :bordered="false" class="premium-card stats-card">
                        <template #title>
                            <span class="font-bold">{{ t('class_summary') || 'សេចក្តីសង្ខេបក្នុងថ្នាក់' }}</span>
                        </template>
                        <a-list :split="false">
                            <a-list-item>
                                <a-statistic :title="t('total_classmates') || 'ចំនួនសិស្សក្នុងថ្នាក់'" :value="50" class="w-100">
                                    <template #prefix><TeamOutlined /></template>
                                </a-statistic>
                            </a-list-item>
                            <a-list-item>
                                <a-statistic :title="t('ongoing_subjects') || 'មុខវិជ្ជាកំពុងសិក្សា'" :value="8" class="w-100">
                                    <template #prefix><BookOutlined /></template>
                                </a-statistic>
                            </a-list-item>
                        </a-list>
                        
                        <a-divider />
                        
                        <div class="role-explanation">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <SafetyCertificateOutlined class="text-primary" />
                                <span class="font-bold text-sm">{{ t('your_role_definition') || 'តួនាទីរបស់អ្នក' }}</span>
                            </div>
                            <p class="text-xs text-muted leading-relaxed">
                                {{ t('role_desc') || 'As a student leader, you act as the primary bridge between the faculty and students. You help maintain discipline and facilitate communication.' }}
                            </p>
                        </div>
                    </a-card>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }

.leader-icon-wrapper {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, v-bind('token.colorPrimary'), v-bind('token.colorPrimaryActive'));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 4px 12px v-bind('token.colorPrimary + "40"');
}

.premium-card {
    border-radius: 24px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.04);
}

.welcome-leader-card {
    background: linear-gradient(135deg, v-bind('token.colorBgContainer'), v-bind('token.colorFillQuaternary'));
    padding: 32px;
    overflow: hidden;
    position: relative;
    border: 1px solid v-bind('token.colorBorderSecondary');
}

.welcome-content {
    position: relative;
    z-index: 2;
    max-width: 60%;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: v-bind('token.colorSuccessBg');
    color: v-bind('token.colorSuccess');
    padding: 6px 16px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 800;
    margin-bottom: 16px;
}

.welcome-title {
    font-size: 2rem;
    font-weight: 900;
    color: v-bind('token.colorTextHeading');
    margin-bottom: 12px;
    line-height: 1.2;
}

.welcome-desc {
    color: v-bind('token.colorTextSecondary');
    line-height: 1.6;
}

.curriculum-info {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    color: v-bind('token.colorText');
    background: v-bind('token.colorBgContainer');
    padding: 8px 14px;
    border-radius: 12px;
    border: 1px solid v-bind('token.colorBorderSecondary');
}

.welcome-illustration {
    position: absolute;
    right: -20px;
    bottom: -20px;
    font-size: 250px;
    color: v-bind('token.colorPrimary');
    opacity: 0.05;
    transform: rotate(-15deg);
}

.section-title {
    font-weight: 800;
    color: v-bind('token.colorTextHeading');
    font-size: 1.1rem;
}

.stats-card :deep(.ant-statistic-title) {
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}

.stats-card :deep(.ant-statistic-content) {
    font-weight: 800;
    color: v-bind('token.colorPrimary');
}

@media (max-width: 991px) {
    .welcome-content { max-width: 100%; }
    .welcome-illustration { display: none; }
}
</style>

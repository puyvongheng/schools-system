<script setup>
import { computed, reactive, watch } from 'vue'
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
    leadershipPositions: Array,
    student: Object,
    filters: Object
})

const filters = reactive({
    curriculum_id: props.filters?.curriculum_id ? Number(props.filters.curriculum_id) : (props.leadershipPositions?.[0]?.curriculum_id || null)
})

const currentPosition = computed(() => 
    props.leadershipPositions?.find(p => p.curriculum_id === filters.curriculum_id) || props.leadershipPositions?.[0] || {}
)

const academicYears = computed(() => {
    const years = props.leadershipPositions.map(p => p.curriculum.academic_year)
    return Array.from(new Map(years.map(y => [y.id, y])).values())
})

const availableSemesters = computed(() => {
    const currentYearId = currentPosition.value?.curriculum?.academic_year_id
    return props.leadershipPositions
        .filter(p => p.curriculum.academic_year_id === currentYearId)
        .map(p => ({
            id: p.curriculum.id,
            name: p.curriculum.semester.name
        }))
})

const handleFilter = () => {
    router.get(route('student.leader.dashboard'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.curriculum_id, handleFilter)
</script>

<template>
    <AuthenticatedLayout :header-title="t('student_leader_board') || 'តួនាទីប្រធានថ្នាក់'">
        <PageHeader 
            :title="t('leader_board') || 'ការងារប្រធានថ្នាក់'" 
            :sub-title="t('leader_board_subtitle') || 'Manage and lead your classmates effectively'"
        >
            <template #title>
                <a-space size="middle" align="center">
                    <div class="leader-icon-wrapper">
                        <TrophyOutlined />
                    </div>
                    <div>
                        <a-typography-title :level="2" class="m-0 font-bold text-heading" style="margin: 0;">
                            {{ t('leader_board') || 'តួនាទីប្រធានថ្នាក់' }}
                        </a-typography-title>
                        <div class="text-xs text-muted">
                            {{ student.user_information?.full_name }} • {{ student.code }}
                        </div>
                    </div>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px 40px;">
            <!-- Filters -->
            <a-row :gutter="[24, 24]" class="mb-5" style="margin-bottom: 32px;">
                <a-col :xs="24" :md="12">
                    <div class="filter-item">
                        <label class="filter-label"><CalendarOutlined /> {{ t('academic_year') || 'ឆ្នាំសិក្សា' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_academic_year') || 'ជ្រើសរើសឆ្នាំសិក្សា'"
                        >
                            <a-select-option v-for="year in academicYears" :key="year.id" :value="props.leadershipPositions.find(p => p.curriculum.academic_year_id === year.id)?.curriculum_id">
                                {{ year.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-col>
                <a-col :xs="24" :md="12">
                    <div class="filter-item">
                        <label class="filter-label"><CalendarOutlined /> {{ t('semester') || 'ឆមាស' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_id"
                            class="w-100"
                            size="large"
                            :placeholder="t('select_semester') || 'ជ្រើសរើសឆមាស'"
                        >
                            <a-select-option v-for="sem in availableSemesters" :key="sem.id" :value="sem.id">
                                {{ sem.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-col>
            </a-row>

            <a-row :gutter="[24, 24]">
                <!-- Status Card -->
                <a-col :xs="24" :xl="16">
                    <a-card :bordered="false" class="premium-card welcome-leader-card">
                        <div class="welcome-content">
                            <div class="status-badge">
                                <SafetyCertificateOutlined /> {{ t('active_leader') || 'កំពុងកាន់តំណែង' }}
                            </div>
                            <a-typography-title :level="1" class="welcome-title">{{ t('congrats_leader') || 'សួស្តី! អ្នកគឺជាប្រធានថ្នាក់' }}</a-typography-title>
                            <p class="welcome-desc">
                                {{ t('leader_welcome_msg') || 'You have been assigned as a leader for this curriculum. Your role is vital for class coordination and success.' }}
                            </p>
                            
                            <a-space class="curriculum-info mt-4" style="margin-top: 24px;" wrap>
                                <div class="info-item">
                                    <BookOutlined />
                                    <span>{{ currentPosition?.curriculum?.major_degree_level?.major?.name }}</span>
                                </div>
                                <div class="info-item">
                                    <ScheduleOutlined />
                                    <span>{{ currentPosition?.curriculum?.academic_year?.name }} - {{ currentPosition?.curriculum?.semester?.name }}</span>
                                </div>
                                <div class="info-item">
                                    <UserOutlined />
                                    <span>{{ currentPosition?.role?.toUpperCase() }}</span>
                                </div>
                            </a-space>
                        </div>
                        <div class="welcome-illustration">
                            <TrophyOutlined class="bg-icon" />
                        </div>
                    </a-card>

                    <!-- Quick Actions / Responsibilities -->
                    <div style="margin-top: 32px;">
                        <a-typography-title :level="3" class="section-title mb-4" style="margin-bottom: 24px;">{{ t('leader_responsibilities') || 'ភារកិច្ច និងការងារ' }}</a-typography-title>
                        <a-row :gutter="[16, 16]">
                            <a-col :xs="24" :md="12">
                                <ActionCard 
                                    :title="t('attendance_monitoring') || 'តាមដានវត្តមានសិស្ស'"
                                    :description="t('attendance_monitoring_desc') || 'មើល និងជួយតាមដានវត្តមានសិស្សក្នុងថ្នាក់។'"
                                    icon="TeamOutlined"
                                    bg-class="bg-success"
                                    href="/student/leader/student/attendance"
                                />
                            </a-col>

                            <a-col :xs="24" :md="12">
                                <ActionCard 
                                    :title="t('teacher_attendance') || 'វត្តមានគ្រូបង្រៀន'"
                                    :description="t('teacher_attendance_desc') || 'តាមដានវត្តមានគ្រូបង្រៀនប្រចាំថ្ងៃ។'"
                                    icon="ScheduleOutlined"
                                    bg-class="bg-warning"
                                    href="/student/leader/teacher/attendance"
                                />
                            </a-col>

                            <a-col :xs="24" :md="12">
                                <ActionCard 
                                    :title="t('view_scores') || 'មើលពិន្ទុ'"
                                    :description="t('view_scores_desc') || 'មើលលទ្ធផលសិក្សារបស់មិត្តរួមថ្នាក់។'"
                                    icon="BookOutlined"
                                    bg-class="bg-info"
                                    href="/student/leader/score"
                                />
                            </a-col>

                            <a-col :xs="24" :md="12">
                                <ActionCard 
                                    :title="t('class_announcements') || 'សេចក្តីជូនដំណឹងថ្នាក់'"
                                    :description="t('class_announcements_desc') || 'Share important updates with your classmates.'"
                                    icon="NotificationOutlined"
                                    bg-class="bg-primary"
                                />
                            </a-col>

                            <a-col :xs="24" :md="12">
                                <ActionCard 
                                    :title="t('view_timetable') || 'មើលកាលវិភាគ'"
                                    :description="t('view_timetable_desc') || 'ពិនិត្យមើលកាលវិភាគសិក្សារបស់ថ្នាក់។'"
                                    icon="CalendarOutlined"
                                    bg-class="bg-secondary"
                                    href="/student/leader/Timetables"
                                />
                            </a-col>

                            <a-col :xs="24" :md="12">
                                <ActionCard 
                                    :title="t('class_list') || 'បញ្ជីឈ្មោះសិស្ស'"
                                    :description="t('class_list_desc') || 'មើលបញ្ជីឈ្មោះ និងព័ត៌មានមិត្តរួមថ្នាក់។'"
                                    icon="UserOutlined"
                                    bg-class="bg-dark"
                                    href="/student/leader/student"
                                />
                            </a-col>
                        </a-row>
                    </div>
                </a-col>

                <!-- Side Stats -->
                <a-col :xs="24" :xl="8">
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
                            <a-space class="mb-2" style="margin-bottom: 8px;">
                                <SafetyCertificateOutlined class="text-primary" />
                                <span class="font-bold text-sm">{{ t('your_role_definition') || 'តួនាទីរបស់អ្នក' }}</span>
                            </a-space>
                            <p class="text-xs text-muted leading-relaxed" style="margin: 0;">
                                {{ t('role_desc') || 'As a student leader, you act as the primary bridge between the faculty and students. You help maintain discipline and facilitate communication.' }}
                            </p>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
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

.filter-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
    color: v-bind('token.colorTextDescription');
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







<script setup>
import { useI18n } from 'vue-i18n'
import { Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import ActionCard from '@/Pages/components/ActionCard.vue'
import { theme } from 'ant-design-vue'
import { 
    TeamOutlined, 
    BookOutlined,
    SolutionOutlined,
    FileSearchOutlined,
    ScheduleOutlined,
    AppstoreOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    teacher: Object,
    classes: Array
})
</script>

<template>
    <AuthenticatedLayout :header-title="t('teacher_portal') || 'Teacher Portal'">
        <PageHeader 
            :title="t('teacher_dashboard') || 'Teacher Dashboard'" 
            :sub-title="t('manage_your_classes_and_students') || 'Manage your classes and students effectively'"
        >
            <template #title>
                <div class="d-flex align-items-center gap-3">
                    <div class="teacher-icon-wrapper">
                        <SolutionOutlined />
                    </div>
                    <div>
                        <h2 class="m-0 font-bold text-heading">{{ t('welcome_teacher') || 'Welcome, Teacher' }}</h2>
                        <div class="text-xs text-muted">
                            {{ teacher.user_information?.full_name }} • {{ teacher.code }}
                        </div>
                    </div>
                </div>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <div class="row g-4">
                <!-- Welcome Section -->
                <div class="col-12 col-xl-8">
                    <a-card :bordered="false" class="premium-card welcome-card">
                        <div class="welcome-content">
                            <h1 class="welcome-title">{{ t('teacher_portal_welcome') || 'Teacher Management Portal' }}</h1>
                            <p class="welcome-desc">
                                {{ t('teacher_portal_desc') || 'Access your student lists, record scores, and track attendance for all your assigned subjects.' }}
                            </p>
                            
                            <div class="stats-row mt-4">
                                <div class="stat-item">
                                    <div class="stat-value">{{ classes.length }}</div>
                                    <div class="stat-label">{{ t('total_classes') || 'Total Classes' }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="welcome-illustration">
                            <AppstoreOutlined class="bg-icon" />
                        </div>
                    </a-card>

                    <!-- Quick Actions -->
                    <div class="mt-4">
                        <h3 class="section-title mb-3">{{ t('quick_management') || 'Quick Management' }}</h3>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <ActionCard 
                                    :title="t('my_students') || 'My Students'"
                                    :description="t('view_student_list_desc') || 'View roster for your classes.'"
                                    icon="TeamOutlined"
                                    bg-class="bg-primary"
                                    href="/teacher-portal/students"
                                />
                            </div>
                            <div class="col-12 col-md-4">
                                <ActionCard 
                                    :title="t('student_scores') || 'Student Scores'"
                                    :description="t('manage_scores_desc') || 'Enter and review student grades.'"
                                    icon="BookOutlined"
                                    bg-class="bg-success"
                                    href="/teacher-portal/students/score"
                                />
                            </div>
                            <div class="col-12 col-md-4">
                                <ActionCard 
                                    :title="t('student_attendance') || 'Student Attendance'"
                                    :description="t('track_attendance_desc') || 'Record daily student attendance.'"
                                    icon="FileSearchOutlined"
                                    bg-class="bg-warning"
                                    href="/teacher-portal/students/attendance"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assigned Classes Sidebar -->
                <div class="col-12 col-xl-4">
                    <a-card :bordered="false" class="premium-card classes-card">
                        <template #title>
                            <span class="font-bold"><ScheduleOutlined /> {{ t('my_classes') || 'My Assigned Classes' }}</span>
                        </template>
                        <a-list :data-source="classes" :split="false">
                            <template #renderItem="{ item }">
                                <a-list-item class="class-item px-0 mb-3">
                                    <div class="class-card-inner p-3 rounded-4 w-100 border" :style="{ background: token.colorFillAlter }">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <a-tag color="blue">{{ item.curriculum?.major_degree_level?.major?.name }}</a-tag>
                                            <span class="text-xs text-muted">{{ item.curriculum?.academic_year?.name }}</span>
                                        </div>
                                        <h4 class="m-0 font-bold text-sm">{{ item.subject?.name }}</h4>
                                        <div class="text-xs text-muted mt-1">
                                            {{ item.curriculum?.semester?.name }} • Year {{ item.curriculum?.year_level }}
                                        </div>
                                    </div>
                                </a-list-item>
                            </template>
                        </a-list>
                    </a-card>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.teacher-icon-wrapper {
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
    overflow: hidden;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
}

.welcome-card {
    background: linear-gradient(135deg, v-bind('token.colorBgContainer'), v-bind('token.colorFillAlter'));
    position: relative;
}

.welcome-title {
    font-size: 2.5rem;
    font-weight: 800;
    color: v-bind('token.colorTextHeading');
    margin-bottom: 1rem;
}

.welcome-desc {
    color: v-bind('token.colorTextDescription');
    font-size: 1.1rem;
    max-width: 80%;
}

.welcome-illustration {
    position: absolute;
    right: -20px;
    bottom: -20px;
    opacity: 0.1;
}

.bg-icon {
    font-size: 15rem;
    transform: rotate(-15deg);
}

.stat-item {
    background: white;
    padding: 1rem 2rem;
    border-radius: 16px;
    display: inline-block;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}

.stat-value {
    font-size: 1.5rem;
    font-weight: 800;
    color: v-bind('token.colorPrimary');
}

.stat-label {
    font-size: 0.75rem;
    color: v-bind('token.colorTextDescription');
    text-transform: uppercase;
    font-weight: 600;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }

.section-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: v-bind('token.colorTextHeading');
}

.class-card-inner {
    transition: all 0.3s ease;
}

.class-card-inner:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    border-color: v-bind('token.colorPrimary') !important;
}
</style>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, Link, router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import dayjs from 'dayjs'
import {
    LeftOutlined,
    PrinterOutlined,
    UserOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    ClockCircleOutlined,
    WarningOutlined,
    CalendarOutlined,
    BookOutlined,
    PieChartOutlined,
    SolutionOutlined,
    AuditOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    student: Object,
    subjects: Array,
    filters: Object,
    monthName: String,
    date: String
})

// ── Statistics ──────────────────────────────────────
const stats = computed(() => {
    let present = 0, absent = 0, late = 0, excused = 0, permission = 0
    
    props.student.attendances?.forEach(a => {
        switch(a.status) {
            case 'present': present++; break
            case 'absent': absent++; break
            case 'late': late++; break
            case 'excused': excused++; break
            case 'permission': permission++; break
        }
    })
    
    const total = props.student.attendances?.length || 0
    const rate = total > 0 ? Math.round((present / total) * 100) : 0
    return { present, absent, late, excused, permission, total, rate }
})

const getStatusConfig = (status) => {
    switch (status) {
        case 'present': return { color: '#52c41a', icon: CheckCircleOutlined, label: 'Present' }
        case 'absent': return { color: '#ff4d4f', icon: CloseCircleOutlined, label: 'Absent' }
        case 'late': return { color: '#faad14', icon: ClockCircleOutlined, label: 'Late' }
        case 'excused': return { color: '#1890ff', icon: SolutionOutlined, label: 'Excused' }
        case 'permission': return { color: '#722ed1', icon: AuditOutlined, label: 'Permission' }
        default: return { color: '#d9d9d9', icon: WarningOutlined, label: 'N/A' }
    }
}

const filterBySubject = (subjectId) => {
    router.get(route('educational.attendance.student-show'), { ...props.filters, subject_id: subjectId }, {
        preserveScroll: true,
        preserveState: true
    })
}

const print = () => window.print()

</script>

<template>
    <Head :title="t('student_attendance_details')" />
    <AuthenticatedLayout>
        <div class="main-container">
            <div class="content-wrapper print-area">
                <!-- ── Navigation ── -->
                <div class="nav-bar no-print">
                    <Link :href="route('educational.attendance.index', filters)">
                        <a-button class="back-btn">
                            <template #icon><LeftOutlined /></template>
                            {{ t('back_to_attendance') }}
                        </a-button>
                    </Link>
                    <a-button type="primary" @click="print" class="print-btn">
                        <template #icon><PrinterOutlined /></template>
                        {{ t('print_report') }}
                    </a-button>
                </div>

                <a-row :gutter="[24, 24]">
                    <!-- ── Sidebar ── -->
                    <a-col :xs="24" :lg="8" class="no-print">
                        <a-card class="profile-card" :bodyStyle="{ padding: 0 }">
                            <div class="profile-header">
                                <div class="avatar-wrapper">
                                    <a-avatar :size="100" :src="student.user_information?.avatar ? `/storage/${student.user_information.avatar}` : null" class="main-avatar">
                                        <UserOutlined />
                                    </a-avatar>
                                </div>
                            </div>
                            <div class="profile-info">
                                <h2 class="student-name">{{ student.user_information?.full_name_kh }}</h2>
                                <p class="student-code">{{ student.code }}</p>
                                
                                <div class="tags-row">
                                    <a-tag color="blue">{{ student.user_information?.gender }}</a-tag>
                                    <a-tag color="cyan">DOB: {{ student.user_information?.dob }}</a-tag>
                                </div>

                                <div class="rate-box">
                                    <div class="rate-text">
                                        <span class="rate-label">Attendance Rate</span>
                                        <span class="rate-value">{{ stats.rate }}%</span>
                                    </div>
                                    <a-progress type="circle" :percent="stats.rate" :size="60" stroke-color="#1890ff" />
                                </div>
                            </div>
                        </a-card>

                        <a-card class="subject-card" :title="t('filter_by_subject')">
                            <div class="subject-list">
                                <div 
                                    @click="filterBySubject(null)"
                                    class="subject-item"
                                    :class="{ 'active': !filters.subject_id }"
                                >
                                    <PieChartOutlined />
                                    <span>All Subjects</span>
                                </div>
                                <div 
                                    v-for="sub in subjects" :key="sub.id"
                                    @click="filterBySubject(sub.id)"
                                    class="subject-item"
                                    :class="{ 'active': filters.subject_id == sub.id }"
                                >
                                    <BookOutlined />
                                    <span class="truncate">{{ sub.name }}</span>
                                </div>
                            </div>
                        </a-card>
                    </a-col>

                    <!-- ── Main Content ── -->
                    <a-col :xs="24" :lg="16">
                        <!-- Stats Grid -->
                        <div class="stats-grid">
                            <div v-for="(val, key) in { present: stats.present, absent: stats.absent, late: stats.late, excused: stats.excused, permission: stats.permission }" :key="key"
                                class="stat-item"
                            >
                                <div class="stat-icon" :style="{ color: getStatusConfig(key).color, backgroundColor: getStatusConfig(key).color + '15' }">
                                    <component :is="getStatusConfig(key).icon" />
                                </div>
                                <div class="stat-label">{{ t(key) }}</div>
                                <div class="stat-value">{{ val }}</div>
                            </div>
                        </div>

                        <!-- Timeline Card -->
                        <a-card class="timeline-card">
                            <div class="card-header">
                                <div class="header-title">
                                    <span class="subtitle">Activity Stream</span>
                                    <h3 class="title">Attendance History</h3>
                                </div>
                                <div class="header-extra">
                                    <span class="month">{{ monthName }}</span>
                                    <div class="line"></div>
                                </div>
                            </div>

                            <div v-if="student.attendances?.length > 0" class="custom-timeline">
                                <div v-for="att in student.attendances" :key="att.id" class="timeline-entry">
                                    <div class="entry-dot" :style="{ backgroundColor: getStatusConfig(att.status).color }">
                                        <component :is="getStatusConfig(att.status).icon" />
                                    </div>
                                    <div class="entry-card">
                                        <div class="entry-header">
                                            <div class="entry-info">
                                                <div class="entry-date-row">
                                                    <span class="entry-date">{{ dayjs(att.attendance_date).format('dddd, DD MMMM') }}</span>
                                                    <a-tag class="session-tag">SESSION {{ att.session }}</a-tag>
                                                </div>
                                                <div class="entry-subject">
                                                    <BookOutlined /> {{ att.subject?.name }}
                                                </div>
                                                <div v-if="att.teacher_detail" class="entry-teacher">
                                                    <UserOutlined /> {{ att.teacher_detail.name }}
                                                    <span v-if="att.teacher_detail.start_time" class="entry-time">
                                                        <ClockCircleOutlined /> {{ att.teacher_detail.start_time }} - {{ att.teacher_detail.end_time }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="entry-status" :style="{ color: getStatusConfig(att.status).color }">
                                                {{ att.status?.toUpperCase() }}
                                            </div>
                                        </div>
                                        <div v-if="att.teacher_detail?.content" class="entry-content">
                                            <div class="content-label">ខ្លឹមសារមេរៀន:</div>
                                            {{ att.teacher_detail.content }}
                                        </div>
                                        <div v-else class="no-teacher-placeholder">
                                            <WarningOutlined /> No teacher or class content recorded for this session.
                                        </div>
                                        <div v-if="att.remarks" class="entry-remarks">
                                            <AuditOutlined /> {{ att.remarks }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="empty-state">
                                <div class="empty-icon">
                                    <WarningOutlined />
                                </div>
                                <h4>No Records Found</h4>
                                <p>We couldn't find any attendance logs for this student.</p>
                            </div>
                        </a-card>
                    </a-col>
                </a-row>

                <!-- ── Footer ── -->
                <div class="report-footer">
                    <div class="footer-left">
                        Official Attendance Transcript • Student ID: {{ student.code }} • Generated {{ date }}
                    </div>
                    <div class="footer-right">
                        <div class="signature-line"></div>
                        <div class="signature-label">Office of the Registrar</div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.main-container {
    min-height: 100vh;
    background-color: #f8f9fa;
    padding-bottom: 50px;
}

.content-wrapper {
    max-width: 1200px;
    margin: 0 auto;
    padding: 24px;
}

.nav-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 32px;
}

.back-btn {
    border-radius: 20px;
    border: none;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.print-btn {
    border-radius: 20px;
    background-color: #1890ff;
    box-shadow: 0 4px 12px rgba(24, 144, 255, 0.2);
}

/* Profile Card */
.profile-card {
    border-radius: 24px;
    border: none;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    overflow: hidden;
    text-align: center;
}

.profile-header {
    height: 100px;
    background-color: #001529;
    position: relative;
}

.avatar-wrapper {
    position: absolute;
    bottom: -40px;
    left: 50%;
    transform: translateX(-50%);
    background: white;
    padding: 4px;
    border-radius: 50%;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.profile-info {
    margin-top: 50px;
    padding: 0 24px 24px;
}

.student-name {
    font-size: 20px;
    font-weight: 800;
    color: #1f1f1f;
    margin-bottom: 4px;
    text-transform: uppercase;
}

.student-code {
    color: #1890ff;
    font-weight: bold;
    font-size: 12px;
    letter-spacing: 2px;
    margin-bottom: 16px;
}

.tags-row {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-bottom: 24px;
}

.rate-box {
    background: #f0f5ff;
    padding: 16px;
    border-radius: 20px;
    border: 1px solid #adc6ff;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.rate-text {
    text-align: left;
}

.rate-label {
    display: block;
    font-size: 10px;
    color: #597ef7;
    font-weight: bold;
    text-transform: uppercase;
}

.rate-value {
    font-size: 24px;
    font-weight: 900;
    color: #1d39c4;
}

/* Subject Card */
.subject-card {
    margin-top: 24px;
    border-radius: 24px;
    border: none;
    box-shadow: 0 4px 20px rgba(0,0,0,0.03);
}

.subject-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.subject-item {
    padding: 12px;
    border-radius: 12px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: all 0.2s;
    font-weight: 600;
    color: #595959;
}

.subject-item:hover {
    background-color: #f5f5f5;
}

.subject-item.active {
    background-color: #1890ff;
    color: white;
    box-shadow: 0 4px 12px rgba(24, 144, 255, 0.3);
}

.truncate {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.stat-item {
    background: white;
    padding: 16px;
    border-radius: 24px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.02);
    display: flex;
    flex-direction: column;
    align-items: center;
    border: 1px solid #f0f0f0;
    transition: transform 0.2s;
}

.stat-item:hover {
    transform: translateY(-4px);
}

.stat-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-bottom: 8px;
}

.stat-label {
    font-size: 10px;
    font-weight: 800;
    color: #8c8c8c;
    text-transform: uppercase;
    margin-bottom: 4px;
}

.stat-value {
    font-size: 20px;
    font-weight: 800;
    color: #262626;
}

/* Timeline */
.timeline-card {
    border-radius: 32px;
    border: none;
    box-shadow: 0 4px 24px rgba(0,0,0,0.04);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 32px;
}

.subtitle {
    display: block;
    font-size: 10px;
    color: #1890ff;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 4px;
}

.title {
    font-size: 20px;
    font-weight: 800;
    color: #262626;
    margin: 0;
    text-transform: uppercase;
}

.month {
    font-size: 12px;
    font-weight: bold;
    color: #8c8c8c;
    text-transform: uppercase;
}

.line {
    height: 4px;
    width: 40px;
    background-color: #1890ff;
    border-radius: 2px;
    margin-left: auto;
    margin-top: 4px;
}

.custom-timeline {
    position: relative;
    padding-left: 16px;
}

.custom-timeline::before {
    content: '';
    position: absolute;
    left: 36px;
    top: 10px;
    bottom: 10px;
    width: 2px;
    background-color: #f0f0f0;
}

.timeline-entry {
    position: relative;
    padding-left: 50px;
    margin-bottom: 24px;
}

.entry-dot {
    position: absolute;
    left: 0;
    top: 4px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    border: 4px solid white;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    z-index: 1;
}

.entry-card {
    background: white;
    padding: 16px;
    border-radius: 20px;
    border: 1px solid #f0f0f0;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    transition: all 0.2s;
}

.entry-card:hover {
    box-shadow: 0 8px 20px rgba(0,0,0,0.05);
    border-color: #e6f7ff;
}

.entry-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.entry-date-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
}

.entry-date {
    font-weight: 800;
    color: #262626;
    font-size: 14px;
}

.session-tag {
    font-size: 9px;
    font-weight: bold;
    border-radius: 10px;
}

.entry-subject {
    font-size: 11px;
    font-weight: bold;
    color: #1890ff;
    text-transform: uppercase;
    margin-bottom: 2px;
}

.entry-teacher {
    font-size: 11px;
    color: #595959;
    font-weight: 600;
}

.entry-time {
    margin-left: 12px;
    color: #8c8c8c;
    font-weight: normal;
}

.entry-status {
    font-weight: 900;
    font-size: 12px;
    letter-spacing: 1px;
}

.no-teacher-placeholder {
    margin-top: 12px;
    padding: 8px 12px;
    background-color: #f5f5f5;
    border-radius: 8px;
    font-size: 11px;
    color: #8c8c8c;
    font-style: italic;
    border: 1px dashed #d9d9d9;
}

.entry-content {
    margin-top: 12px;
    padding: 12px;
    background-color: #f6ffed;
    border-radius: 12px;
    font-size: 13px;
    color: #389e0d;
    border: 1px solid #b7eb8f;
}

.content-label {
    font-size: 10px;
    font-weight: 900;
    text-transform: uppercase;
    margin-bottom: 4px;
    color: #52c41a;
}

.entry-remarks {
    margin-top: 12px;
    padding: 8px 12px;
    background-color: #fafafa;
    border-radius: 12px;
    font-size: 11px;
    color: #8c8c8c;
    border-left: 3px solid #d9d9d9;
}

.empty-state {
    padding: 60px 0;
    text-align: center;
}

.empty-icon {
    font-size: 40px;
    color: #d9d9d9;
    margin-bottom: 16px;
}

/* Footer */
.report-footer {
    display: none;
    justify-content: space-between;
    align-items: flex-end;
    margin-top: 60px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
}

.footer-left {
    font-size: 10px;
    color: #8c8c8c;
    font-weight: bold;
    text-transform: uppercase;
}

.signature-line {
    width: 150px;
    height: 1px;
    background: #d9d9d9;
    margin-bottom: 4px;
}

.signature-label {
    font-size: 10px;
    font-weight: 800;
    color: #bfbfbf;
    text-align: center;
}

@media print {
    .main-container {
        background: white;
        padding: 0;
    }
    .content-wrapper {
        padding: 0;
    }
    .no-print {
        display: none !important;
    }
    .report-footer {
        display: flex;
    }
    .ant-card {
        box-shadow: none !important;
    }
    .entry-card {
        box-shadow: none !important;
    }
}
</style>







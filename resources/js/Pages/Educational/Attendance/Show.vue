<script setup>
import { computed, h } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, Link } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import dayjs from 'dayjs'
import {
    LeftOutlined,
    PrinterOutlined,
    TeamOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    ClockCircleOutlined,
    WarningOutlined,
    FileTextOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    students: Array,
    teacherAttendances: Array,
    taughtSessions: Array,
    filters: Object,
    max_sessions: Number,
    major: Object,
    degreeLevel: Object,
    faculty: Object,
    academicYear: Object,
    semester: Object,
    subject: Object,
    shift: Object,
    yearLevel: [String, Number],
    monthName: String,
    exportedBy: String,
    date: String
})

// ── Statistics ──────────────────────────────────────
const stats = computed(() => {
    let present = 0, absent = 0, late = 0, excused = 0, permission = 0
    
    props.students.forEach(s => {
        s.attendances?.forEach(a => {
            switch(a.status) {
                case 'present': present++; break
                case 'absent': absent++; break
                case 'late': late++; break
                case 'excused': excused++; break
                case 'permission': permission++; break
            }
        })
    })
    
    const total = present + absent + late + excused + permission
    return { present, absent, late, excused, permission, total }
})

// ── Columns ──────────────────────────────────────
const columns = [
    { title: '#', key: 'no', width: 60, align: 'center' },
    { title: t('student_code'), dataIndex: 'code', key: 'code', width: 120 },
    { title: t('name'), key: 'name' },
    { title: t('gender'), key: 'gender', width: 80, align: 'center' },
    { title: t('status'), key: 'status', width: 120, align: 'center' },
    { title: t('remarks'), dataIndex: 'remarks', key: 'remarks' },
]

const getStatusColor = (status) => {
    switch (status) {
        case 'present': return 'success'
        case 'absent': return 'error'
        case 'late': return 'warning'
        case 'excused': return 'processing'
        case 'permission': return 'purple'
        default: return 'default'
    }
}

const print = () => window.print()

</script>

<template>
    <Head :title="t('attendance_details')" />
    <AuthenticatedLayout>
        <div class="main-container">
            <div class="content-wrapper print-area">
                <!-- ── Header ── -->
                <div class="nav-bar no-print">
                    <Link :href="route('educational.attendance.index', filters)">
                        <a-button type="text">
                            <template #icon><LeftOutlined /></template>
                            {{ t('back_to_list') }}
                        </a-button>
                    </Link>
                    <a-button type="primary" @click="print">
                        <template #icon><PrinterOutlined /></template>
                        {{ t('print') }}
                    </a-button>
                </div>

                <a-card class="main-card" :bodyStyle="{ padding: 0 }">
                    <div class="report-header">
                        <div class="header-info">
                            <h1 class="subject-title">{{ subject?.name }}</h1>
                            <div class="context-info">
                                <span><TeamOutlined /> {{ major?.name }} ({{ degreeLevel?.name }})</span>
                                <span class="dot"></span>
                                <span>{{ academicYear?.name }} - Semester {{ semester?.name }}</span>
                                <span class="dot"></span>
                                <span>Year {{ yearLevel }} - {{ shift?.name }}</span>
                            </div>
                        </div>
                        <div class="header-aside">
                            <div class="month-label no-print">{{ monthName }}</div>
                            <div class="report-type">Monthly Report</div>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- ── Stats Grid ── -->
                        <a-row :gutter="16" class="stats-grid">
                            <a-col :span="4" v-for="(val, key) in { present: stats.present, absent: stats.absent, late: stats.late, excused: stats.excused, permission: stats.permission, total: stats.total }" :key="key">
                                <div class="stat-box" :style="{ background: key === 'total' ? '#f0f4ff' : '#f8f9fa' }">
                                    <div class="stat-label">{{ t(key) }}</div>
                                    <div class="stat-value" :style="{ color: 
                                        key === 'present' ? '#52c41a' : 
                                        key === 'absent' ? '#ff4d4f' : 
                                        key === 'late' ? '#faad14' : 
                                        key === 'excused' ? '#1890ff' : 
                                        key === 'permission' ? '#722ed1' : '#1d39c4'
                                    }">{{ val }}</div>
                                </div>
                            </a-col>
                        </a-row>

                        <!-- ── Detailed List ── -->
                        <div class="section-title">
                            <div class="accent-line"></div>
                            <h3>{{ t('student_attendance_list') }}</h3>
                        </div>

                        <a-table 
                            :columns="columns" 
                            :data-source="students" 
                            :pagination="false" 
                            row-key="id" 
                            bordered
                            size="middle"
                            class="custom-table"
                        >
                            <template #bodyCell="{ column, record, index }">
                                <template v-if="column.key === 'no'">
                                    {{ index + 1 }}
                                </template>
                                <template v-if="column.key === 'name'">
                                    <div class="student-name-cell">
                                        <span class="kh-name">{{ record.user_information?.full_name_kh }}</span>
                                        <span class="en-name">{{ record.user_information?.full_latin_name }}</span>
                                    </div>
                                </template>
                                <template v-if="column.key === 'gender'">
                                    <span class="gender-text">{{ record.user_information?.gender }}</span>
                                </template>
                                <template v-if="column.key === 'status'">
                                    <div v-if="filters.session">
                                        <a-tag :color="getStatusColor(record.attendances?.[0]?.status)">
                                            {{ record.attendances?.[0]?.status?.toUpperCase() || 'N/A' }}
                                        </a-tag>
                                    </div>
                                    <div v-else class="summary-tags">
                                        <a-tooltip :title="t('present')"><a-tag color="success">{{ record.attendances?.filter(a => a.status === 'present').length }}</a-tag></a-tooltip>
                                        <a-tooltip :title="t('absent')"><a-tag color="error">{{ record.attendances?.filter(a => a.status === 'absent').length }}</a-tag></a-tooltip>
                                    </div>
                                </template>
                            </template>
                        </a-table>

                        <!-- ── Teacher Sessions ── -->
                        <div v-if="taughtSessions.length > 0" class="lesson-log-section">
                            <div class="section-title">
                                <div class="accent-line orange"></div>
                                <h3>{{ t('lesson_log') }}</h3>
                            </div>
                            <a-timeline class="custom-timeline">
                                <a-timeline-item v-for="s in taughtSessions" :key="s.date + s.session" :color="s.lesson_content ? 'green' : 'gray'">
                                    <template #dot><ClockCircleOutlined style="font-size: 14px" /></template>
                                    <div class="lesson-card">
                                        <div class="lesson-header">
                                            <span class="lesson-date">{{ s.formatted_date }} (Session {{ s.session }})</span>
                                            <span class="lesson-teacher"><TeamOutlined /> {{ s.teacher_name }}</span>
                                        </div>
                                        <div class="lesson-content">
                                            {{ s.lesson_content || 'No lesson content recorded.' }}
                                        </div>
                                    </div>
                                </a-timeline-item>
                            </a-timeline>
                        </div>
                        
                        <div v-else class="empty-log">
                            <WarningOutlined />
                            <div>No teacher lesson logs found for this period.</div>
                        </div>
                    </div>
                </a-card>

                <!-- ── Footer ── -->
                <div class="report-footer">
                    <div class="footer-left">
                        Generated on {{ date }} by {{ exportedBy }}
                    </div>
                    <div class="footer-right">
                        <div class="signature-line"></div>
                        <div class="signature-label">Authorized Signature</div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.main-container {
    padding: 24px;
    background-color: #f0f2f5;
    min-height: 100vh;
}

.content-wrapper {
    max-width: 1200px;
    margin: 0 auto;
}

.nav-bar {
    display: flex;
    justify-content: space-between;
    margin-bottom: 24px;
}

.main-card {
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
}

.report-header {
    background-color: #001529;
    padding: 32px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: white;
}

.subject-title {
    font-size: 24px;
    font-weight: 700;
    margin: 0 0 8px 0;
    color: white;
    text-transform: uppercase;
}

.context-info {
    display: flex;
    align-items: center;
    gap: 16px;
    font-size: 13px;
    opacity: 0.8;
}

.dot {
    width: 4px;
    height: 4px;
    background-color: rgba(255,255,255,0.3);
    border-radius: 50%;
}

.header-aside {
    text-align: right;
}

.month-label {
    font-size: 28px;
    font-weight: 900;
    opacity: 0.2;
    text-transform: uppercase;
}

.report-type {
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 2px;
    color: #40a9ff;
}

.card-body {
    padding: 32px;
}

.stats-grid {
    margin-bottom: 32px;
}

.stat-box {
    padding: 16px;
    border-radius: 8px;
    text-align: center;
}

.stat-label {
    font-size: 10px;
    font-weight: 700;
    color: #8c8c8c;
    text-transform: uppercase;
    margin-bottom: 4px;
}

.stat-value {
    font-size: 24px;
    font-weight: 900;
}

.section-title {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}

.accent-line {
    width: 4px;
    height: 24px;
    background-color: #1890ff;
    border-radius: 2px;
}

.accent-line.orange {
    background-color: #faad14;
}

.section-title h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    color: #262626;
    text-transform: uppercase;
}

.custom-table :deep(.ant-table-thead > tr > th) {
    background-color: #fafafa;
    font-weight: 700;
}

.student-name-cell {
    display: flex;
    flex-direction: column;
}

.kh-name {
    font-weight: 700;
    color: #262626;
}

.en-name {
    font-size: 11px;
    color: #8c8c8c;
    font-family: monospace;
}

.gender-text {
    font-size: 11px;
    text-transform: uppercase;
}

.summary-tags {
    display: flex;
    gap: 4px;
    justify-content: center;
}

.lesson-log-section {
    margin-top: 40px;
}

.lesson-card {
    background-color: #fafafa;
    padding: 16px;
    border-radius: 8px;
    border: 1px solid #f0f0f0;
}

.lesson-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.lesson-date {
    font-weight: 700;
    color: #1890ff;
}

.lesson-teacher {
    font-size: 11px;
    color: #8c8c8c;
    font-weight: 700;
    text-transform: uppercase;
}

.lesson-content {
    font-size: 13px;
    color: #595959;
    font-style: italic;
}

.empty-log {
    margin-top: 40px;
    padding: 40px;
    text-align: center;
    background-color: #fafafa;
    border: 1px dashed #d9d9d9;
    border-radius: 8px;
    color: #bfbfbf;
}

.empty-log :deep(.anticon) {
    font-size: 32px;
    margin-bottom: 8px;
}

.report-footer {
    display: none;
    justify-content: space-between;
    align-items: flex-end;
    margin-top: 40px;
    padding-top: 20px;
}

.footer-left {
    font-size: 10px;
    color: #8c8c8c;
    text-transform: uppercase;
}

.signature-line {
    width: 150px;
    height: 1px;
    background-color: #d9d9d9;
    margin-bottom: 8px;
}

.signature-label {
    font-size: 10px;
    font-weight: 700;
    color: #bfbfbf;
    text-align: center;
}

@media print {
    .main-container {
        padding: 0;
        background-color: white;
    }
    .content-wrapper {
        max-width: 100%;
    }
    .no-print {
        display: none !important;
    }
    .report-header {
        background-color: white !important;
        color: black !important;
        padding: 0 0 20px 0;
        border-bottom: 2px solid #000;
    }
    .subject-title {
        color: black !important;
    }
    .context-info {
        color: #595959 !important;
        opacity: 1;
    }
    .report-footer {
        display: flex;
    }
    .main-card {
        box-shadow: none !important;
    }
    .stat-box {
        border: 1px solid #f0f0f0;
    }
}
</style>







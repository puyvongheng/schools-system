<script setup>
import { reactive, watch, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { 
    TeamOutlined,
    CalendarOutlined,
    BookOutlined,
    UserOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    ClockCircleOutlined,
    InfoCircleOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    curriculum: Object,
    leadershipPositions: Array,
    students: Array,
    subjects: Array,
    sessionProgress: Object,
    filters: Object
})

const filters = reactive({
    curriculum_id: props.filters.curriculum_id ? Number(props.filters.curriculum_id) : props.curriculum.id,
    month: props.filters.month || dayjs().format('YYYY-MM'),
    subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : null
})

const academicYears = computed(() => {
    const years = props.leadershipPositions.map(p => p.curriculum.academic_year)
    return Array.from(new Map(years.map(y => [y.id, y])).values())
})

const availableSemesters = computed(() => {
    const currentYearId = props.leadershipPositions.find(p => p.curriculum_id === filters.curriculum_id)?.curriculum?.academic_year_id
    return props.leadershipPositions
        .filter(p => p.curriculum.academic_year_id === currentYearId)
        .map(p => ({
            id: p.curriculum.id,
            name: p.curriculum.semester.name
        }))
})

const handleFilter = () => {
    router.get(route('student.leader.student_attendance'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch([() => filters.month, () => filters.subject_id, () => filters.curriculum_id], handleFilter)

const studentStats = computed(() => {
    return props.students.map(student => {
        const atts = student.attendances || []
        return {
            ...student,
            present: atts.filter(a => a.status === 'present').length,
            absent: atts.filter(a => a.status === 'absent').length,
            permission: atts.filter(a => a.status === 'permission').length,
            late: atts.filter(a => a.status === 'late').length,
            total: atts.length
        }
    })
})

const columns = [
    { title: t('student'), key: 'student', width: 250 },
    { title: t('code'), dataIndex: 'code', key: 'code', width: 120 },
    { title: t('present'), dataIndex: 'present', key: 'present', align: 'center' },
    { title: t('absent'), dataIndex: 'absent', key: 'absent', align: 'center' },
    { title: t('permission'), dataIndex: 'permission', key: 'permission', align: 'center' },
    { title: t('late'), dataIndex: 'late', key: 'late', align: 'center' },
    { title: t('attendance_rate'), key: 'rate', align: 'center', width: 150 }
]
</script>

<template>
    <Head :title="t('student_attendance_report') || 'របាយការណ៍វត្តមានសិស្ស'" />
    <AuthenticatedLayout :header-title="t('attendance_monitoring') || 'តាមដានវត្តមានសិស្ស'">
        <PageHeader 
            :title="t('attendance_monitoring') || 'វត្តមានសិស្សក្នុងថ្នាក់'" 
            :sub-title="curriculum.name"
        >
            <template #title>
                <a-space size="middle" align="center">
                    <div class="header-icon">
                        <TeamOutlined />
                    </div>
                    <div>
                        <a-typography-title :level="2" class="m-0 font-bold text-heading" style="margin: 0;">
                            {{ t('attendance_monitoring') || 'វត្តមានសិស្សក្នុងថ្នាក់' }}
                        </a-typography-title>
                        <div class="text-xs text-muted">{{ curriculum.major_degree_level?.major?.name }}</div>
                    </div>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px 40px;">
            <!-- Progress Stats -->
            <a-row v-if="sessionProgress" :gutter="[24, 24]" class="mb-4" style="margin-bottom: 24px;">
                <a-col :xs="24" :md="12" :lg="8">
                    <a-card :bordered="false" class="premium-card shadow-sm rounded-4">
                        <a-statistic :title="t('total_curriculum_sessions') || 'មេរៀន/វេនសរុប'" :value="sessionProgress.total">
                            <template #prefix><BookOutlined class="text-primary" style="margin-right: 8px;" /></template>
                        </a-statistic>
                    </a-card>
                </a-col>
                <a-col :xs="24" :md="12" :lg="8">
                    <a-card :bordered="false" class="premium-card shadow-sm rounded-4">
                        <a-statistic :title="t('recorded_student_sessions') || 'មេរៀនដែលបានកត់ត្រា'" :value="sessionProgress.recorded" :value-style="{ color: token.colorSuccess }">
                            <template #prefix><CheckCircleOutlined style="margin-right: 8px;" /></template>
                        </a-statistic>
                    </a-card>
                </a-col>
                <a-col :xs="24" :md="12" :lg="8">
                    <a-card :bordered="false" class="premium-card shadow-sm rounded-4">
                        <a-statistic :title="t('attendance_rate') || 'អត្រាវត្តមាន'" :value="85" suffix="%">
                            <template #prefix><TeamOutlined class="text-info" style="margin-right: 8px;" /></template>
                        </a-statistic>
                    </a-card>
                </a-col>
            </a-row>

            <!-- Missing Sessions Warning -->
            <a-alert
                v-if="sessionProgress && sessionProgress.missing_sessions.length > 0"
                class="mb-4 rounded-4"
                type="warning"
                show-icon
                style="margin-bottom: 24px;"
            >
                <template #message>
                    <span class="fw-bold">{{ t('missing_student_attendance_detected') || 'រកឃើញការខ្វះចន្លោះការកត់ត្រាវត្តមានសិស្ស' }}</span>
                </template>
                <template #description>
                    <div>{{ t('missing_sessions_list') || 'មេរៀន/វេនដែលមិនទាន់មានការចុះវត្តមានសិស្ស៖' }}</div>
                    <a-space wrap class="mt-2" style="margin-top: 8px;">
                        <a-tag v-for="num in sessionProgress.missing_sessions" :key="num" color="warning" class="m-0 rounded-pill">
                            Session {{ num }}
                        </a-tag>
                    </a-space>
                </template>
            </a-alert>

            <!-- Filters -->
            <a-row :gutter="[24, 24]" class="mb-4" style="margin-bottom: 24px;">
                <a-col :xs="24" :md="6">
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
                <a-col :xs="24" :md="6">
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
                <a-col :xs="24" :md="6">
                    <div class="filter-item">
                        <label class="filter-label"><CalendarOutlined /> {{ t('month') }}</label>
                        <a-date-picker 
                            v-model:value="filters.month" 
                            picker="month" 
                            value-format="YYYY-MM"
                            class="w-100"
                            size="large"
                        />
                    </div>
                </a-col>
                <a-col :xs="24" :md="6">
                    <div class="filter-item">
                        <label class="filter-label"><BookOutlined /> {{ t('subject') }}</label>
                        <a-select
                            v-model:value="filters.subject_id"
                            class="w-100"
                            size="large"
                            allow-clear
                            :placeholder="t('all_subjects')"
                        >
                            <a-select-option v-for="s in subjects" :key="s.id" :value="s.id">
                                {{ s.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-col>
            </a-row>

            <!-- Table -->
            <a-table 
                :columns="columns" 
                :data-source="studentStats" 
                :pagination="{ pageSize: 15 }"
                :scroll="{ x: 800 }"
                class="portal-table shadow-sm rounded-4 overflow-hidden"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'student'">
                        <div style="display: flex; align-items: center; gap: 12px; padding: 8px 16px;">
                            <AvatarTable 
                                :avatar="record.user_information?.avatar" 
                                :firstName="record.user_information?.full_name"
                                :size="32"
                            />
                            <div>
                                <div class="font-bold text-heading" style="font-size: 14px;">{{ record.user_information?.full_name }}</div>
                                <div class="text-muted" style="font-size: 11px;">{{ record.user_information?.latin_full_name }}</div>
                            </div>
                        </div>
                    </template>

                    <template v-if="column.key === 'present'">
                        <a-tag color="success" class="rounded-pill px-3">{{ record.present }}</a-tag>
                    </template>

                    <template v-if="column.key === 'absent'">
                        <a-tag color="error" class="rounded-pill px-3">{{ record.absent }}</a-tag>
                    </template>

                    <template v-if="column.key === 'permission'">
                        <a-tag color="warning" class="rounded-pill px-3">{{ record.permission }}</a-tag>
                    </template>

                    <template v-if="column.key === 'late'">
                        <a-tag color="processing" class="rounded-pill px-3">{{ record.late }}</a-tag>
                    </template>

                    <template v-if="column.key === 'rate'">
                        <a-progress 
                            :percent="record.total > 0 ? Math.round((record.present / record.total) * 100) : 0" 
                            size="small" 
                            :status="record.total > 0 && record.present / record.total < 0.5 ? 'exception' : 'normal'"
                        />
                    </template>
                </template>
            </a-table>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.header-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, v-bind('token.colorSuccess'), v-bind('token.colorSuccessActive'));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 4px 12px v-bind('token.colorSuccess + "40"');
}

.premium-card {
    border-radius: 16px;
    background: v-bind('token.colorBgContainer');
}

.filter-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
    color: v-bind('token.colorTextDescription');
}

.portal-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
    font-weight: 700;
}

.portal-table :deep(.ant-table-tbody > tr > td) {
    padding: 12px 16px;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }
</style>







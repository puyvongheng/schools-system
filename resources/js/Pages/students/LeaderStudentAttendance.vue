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
    students: Array,
    subjects: Array,
    sessionProgress: Object,
    filters: Object
})

const filters = reactive({
    month: props.filters.month || dayjs().format('YYYY-MM'),
    subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : null
})

const handleFilter = () => {
    router.get(route('student.leader.student_attendance'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.month, handleFilter)
watch(() => filters.subject_id, handleFilter)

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
                <div class="d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <TeamOutlined />
                    </div>
                    <div>
                        <h2 class="m-0 font-bold text-heading">{{ t('attendance_monitoring') || 'វត្តមានសិស្សក្នុងថ្នាក់' }}</h2>
                        <div class="text-xs text-muted">{{ curriculum.major_degree_level?.major?.name }}</div>
                    </div>
                </div>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <!-- Progress Stats -->
            <div v-if="sessionProgress" class="row g-4 mb-4">
                <div class="col-12 col-md-4">
                    <a-card :bordered="false" class="stat-card">
                        <a-statistic :title="t('total_curriculum_sessions') || 'មេរៀន/វេនសរុប'" :value="sessionProgress.total">
                            <template #prefix><BookOutlined /></template>
                        </a-statistic>
                    </a-card>
                </div>
                <div class="col-12 col-md-4">
                    <a-card :bordered="false" class="stat-card">
                        <a-statistic :title="t('recorded_student_sessions') || 'មេរៀនដែលបានកត់ត្រា'" :value="sessionProgress.recorded" :value-style="{ color: token.colorSuccess }">
                            <template #prefix><CheckCircleOutlined /></template>
                        </a-statistic>
                    </a-card>
                </div>
            </div>

            <!-- Missing Sessions Warning -->
            <a-alert
                v-if="sessionProgress && sessionProgress.missing_sessions.length > 0"
                class="mb-4 rounded-4"
                type="warning"
                show-icon
            >
                <template #message>
                    <span class="fw-bold">{{ t('missing_student_attendance_detected') || 'រកឃើញការខ្វះចន្លោះការកត់ត្រាវត្តមានសិស្ស' }}</span>
                </template>
                <template #description>
                    <div>{{ t('missing_sessions_list') || 'មេរៀន/វេនដែលមិនទាន់មានការចុះវត្តមានសិស្ស៖' }}</div>
                    <div class="mt-2 d-flex flex-wrap gap-2">
                        <a-tag v-for="num in sessionProgress.missing_sessions" :key="num" color="warning" class="m-0">
                            Session {{ num }}
                        </a-tag>
                    </div>
                </template>
            </a-alert>

            <!-- Summary Stats -->
            <div class="row g-4 mb-4">
                <div class="col-12 col-md-3">
                    <a-card :bordered="false" class="stat-card">
                        <a-statistic :title="t('total_classmates')" :value="students.length">
                            <template #prefix><TeamOutlined /></template>
                        </a-statistic>
                    </a-card>
                </div>
                <div class="col-12 col-md-3">
                    <a-card :bordered="false" class="stat-card">
                        <a-statistic :title="t('avg_attendance')" :value="85" suffix="%">
                            <template #prefix><CheckCircleOutlined class="text-success" /></template>
                        </a-statistic>
                    </a-card>
                </div>
            </div>

            <!-- Filters -->
            <a-card :bordered="false" class="filter-card mb-4">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="filter-label"><CalendarOutlined /> {{ t('month') }}</label>
                        <a-date-picker 
                            v-model:value="filters.month" 
                            picker="month" 
                            value-format="YYYY-MM"
                            class="w-100"
                            size="large"
                        />
                    </div>
                    <div class="col-12 col-md-4">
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
                </div>
            </a-card>

            <!-- Table -->
            <a-card :bordered="false" class="table-card">
                <a-table 
                    :columns="columns" 
                    :data-source="studentStats" 
                    :pagination="{ pageSize: 15 }"
                    :scroll="{ x: 800 }"
                    class="attendance-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="d-flex align-items-center gap-3">
                                <AvatarTable 
                                    :avatar="record.user_information?.avatar" 
                                    :firstName="record.user_information?.full_name"
                                    :size="32"
                                />
                                <div>
                                    <div class="font-bold text-sm">{{ record.user_information?.first_name }} {{ record.user_information?.last_name }}</div>
                                    <div class="text-xs text-muted">{{ record.user_information?.latin_first_name }} {{ record.user_information?.latin_last_name }}</div>
                                </div>
                            </div>
                        </template>

                        <template v-if="column.key === 'present'">
                            <a-tag color="success">{{ record.present }}</a-tag>
                        </template>

                        <template v-if="column.key === 'absent'">
                            <a-tag color="error">{{ record.absent }}</a-tag>
                        </template>

                        <template v-if="column.key === 'permission'">
                            <a-tag color="warning">{{ record.permission }}</a-tag>
                        </template>

                        <template v-if="column.key === 'late'">
                            <a-tag color="processing">{{ record.late }}</a-tag>
                        </template>

                        <template v-if="column.key === 'rate'">
                            <a-progress 
                                :percent="record.total > 0 ? Math.round((record.present / record.total) * 100) : 0" 
                                size="small" 
                                :status="record.present / record.total < 0.5 ? 'exception' : 'normal'"
                            />
                        </template>
                    </template>
                </a-table>
            </a-card>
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

.filter-card, .table-card, .stat-card {
    border-radius: 20px;
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.04);
}

.filter-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
    color: v-bind('token.colorTextDescription');
}

.attendance-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
    font-weight: 700;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }
</style>

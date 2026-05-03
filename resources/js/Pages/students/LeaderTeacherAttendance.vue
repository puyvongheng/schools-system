<script setup>
import { reactive, watch, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { 
    ScheduleOutlined,
    CalendarOutlined,
    BookOutlined,
    UserOutlined,
    CheckCircleOutlined,
    ClockCircleOutlined,
    PlusOutlined,
    EditOutlined,
    CloudOutlined,
    HomeOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    curriculum: Object,
    attendances: Array,
    subjects: Array,
    teachers: Array,
    sessionProgress: Object,
    filters: Object
})

const filters = reactive({
    month: props.filters.month || dayjs().format('YYYY-MM'),
    subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : null
})

const modalVisible = ref(false)
const submitting = ref(false)
const form = reactive({
    teacher_id: null,
    subject_id: null,
    session: null,
    attendance_date: dayjs().format('YYYY-MM-DD'),
    start_time: '08:00',
    end_time: '11:00',
    lesson_content: '',
    teaching_type: 'in-class'
})

const openCreateModal = (sessionNum = null) => {
    form.subject_id = filters.subject_id
    form.session = sessionNum
    modalVisible.value = true
}

const handleRecord = () => {
    submitting.value = true
    router.post(route('student.leader.teacher_attendance.store'), form, {
        onSuccess: () => {
            message.success(t('msg_record_success') || 'បានកត់ត្រាវត្តមានដោយជោគជ័យ')
            modalVisible.value = false
            submitting.value = false
        },
        onError: () => {
            submitting.value = false
        }
    })
}

const handleFilter = () => {
    router.get(route('student.leader.teacher_attendance'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.month, handleFilter)
watch(() => filters.subject_id, handleFilter)

const columns = [
    { title: t('date'), dataIndex: 'attendance_date', key: 'date', width: 120 },
    { title: t('teacher'), key: 'teacher', width: 200 },
    { title: t('subject'), key: 'subject', width: 180 },
    { title: t('session'), dataIndex: 'session', key: 'session', align: 'center', width: 100 },
    { title: t('lesson_content'), dataIndex: 'lesson_content', key: 'content' },
    { title: t('time'), key: 'time', width: 150 }
]
</script>

<template>
    <Head :title="t('teacher_attendance_report') || 'របាយការណ៍វត្តមានគ្រូ'" />
    <AuthenticatedLayout :header-title="t('teacher_attendance') || 'តាមដានវត្តមានគ្រូបង្រៀន'">
        <PageHeader 
            :title="t('teacher_attendance') || 'វត្តមានគ្រូបង្រៀន'" 
            :sub-title="curriculum.name"
        >
            <template #title>
                <div class="d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <ScheduleOutlined />
                    </div>
                    <div>
                        <h2 class="m-0 font-bold text-heading">{{ t('teacher_attendance') || 'វត្តមានគ្រូបង្រៀន' }}</h2>
                        <div class="text-xs text-muted">{{ curriculum.major_degree_level?.major?.name }}</div>
                    </div>
                </div>
            </template>
            <template #extra>
                <a-button type="primary" size="large" @click="openCreateModal()" class="rounded-pill px-4 shadow-sm">
                    <template #icon><PlusOutlined /></template>
                    {{ t('record_attendance') || 'កត់ត្រាវត្តមានគ្រូ' }}
                </a-button>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <!-- Progress Stats -->
            <div v-if="sessionProgress" class="row g-4 mb-4">
                <div class="col-12 col-md-3">
                    <a-card :bordered="false" class="stat-card">
                        <a-statistic :title="t('total_sessions') || 'ម៉ោងសិក្សាសរុប'" :value="sessionProgress.total">
                            <template #prefix><BookOutlined /></template>
                        </a-statistic>
                    </a-card>
                </div>
                <div class="col-12 col-md-3">
                    <a-card :bordered="false" class="stat-card">
                        <a-statistic :title="t('recorded_sessions') || 'ម៉ោងដែលបានបង្រៀន'" :value="sessionProgress.recorded" :value-style="{ color: token.colorSuccess }">
                            <template #prefix><CheckCircleOutlined /></template>
                        </a-statistic>
                    </a-card>
                </div>
                <div class="col-12 col-md-3">
                    <a-card :bordered="false" class="stat-card">
                        <a-statistic :title="t('remaining_sessions') || 'ម៉ោងនៅសល់'" :value="sessionProgress.remaining" :value-style="{ color: token.colorWarning }">
                            <template #prefix><ClockCircleOutlined /></template>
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
                    <span class="fw-bold">{{ t('missing_sessions_detected') || 'រកឃើញការខ្វះចន្លោះម៉ោងបង្រៀន' }}</span>
                </template>
                <template #description>
                    <div>{{ t('missing_sessions_list') || 'មេរៀន/វេនដែលមិនទាន់មានការចុះវត្តមាន៖' }}</div>
                    <div class="mt-2 d-flex flex-wrap gap-2">
                        <a-tag v-for="num in sessionProgress.missing_sessions" :key="num" color="warning" class="m-0 py-1 px-3 d-flex align-items-center gap-2 rounded-pill pointer border-dashed" @click="openCreateModal(num)" style="cursor: pointer">
                            <PlusOutlined /> Session {{ num }}
                        </a-tag>
                    </div>
                </template>
            </a-alert>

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
                    :data-source="attendances" 
                    :pagination="{ pageSize: 15 }"
                    :scroll="{ x: 800 }"
                    class="attendance-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'date'">
                            <span v-if="!record.is_missing" class="font-bold">{{ dayjs(record.attendance_date).format('DD MMM YYYY') }}</span>
                            <span v-else class="text-muted italic">{{ t('no_record') || 'មិនទាន់មានទិន្នន័យ' }}</span>
                        </template>

                        <template v-if="column.key === 'teacher'">
                            <div v-if="!record.is_missing" class="d-flex align-items-center gap-2">
                                <AvatarTable 
                                    :avatar="record.teacher?.user_information?.avatar" 
                                    :firstName="record.teacher?.user_information?.full_name"
                                    :size="32"
                                />
                                <span class="text-xs font-semibold">{{ record.teacher?.user_information?.full_name }}</span>
                            </div>
                            <span v-else class="text-muted">—</span>
                        </template>

                        <template v-if="column.key === 'subject'">
                            <a-tag color="blue">{{ record.subject?.name }}</a-tag>
                        </template>

                        <template v-if="column.key === 'session'">
                            <a-badge :count="record.session" :number-style="{ backgroundColor: record.is_missing ? token.colorTextDescription : token.colorPrimary }" />
                        </template>

                        <template v-if="column.key === 'content'">
                            <div v-if="record.is_missing" class="d-flex align-items-center justify-content-between w-100">
                                <span class="text-muted italic opacity-75">
                                    <InfoCircleOutlined /> {{ t('session_not_recorded') || 'មេរៀន/វេននេះមិនទាន់ត្រូវបានកត់ត្រាវត្តមាននៅឡើយទេ។' }}
                                </span>
                                <a-button type="link" size="small" @click="openCreateModal(record.session)">
                                    <template #icon><PlusOutlined /></template>
                                    {{ t('record_now') || 'កត់ត្រាឥឡូវនេះ' }}
                                </a-button>
                            </div>
                            <span v-else>{{ record.lesson_content }}</span>
                        </template>

                        <template v-if="column.key === 'time'">
                            <div v-if="!record.is_missing" class="text-xs text-muted">
                                <ClockCircleOutlined /> {{ record.start_time }} - {{ record.end_time }}
                            </div>
                            <span v-else class="text-muted">—</span>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>

        <!-- Record Modal -->
        <a-modal
            v-model:open="modalVisible"
            :title="t('record_teacher_attendance') || 'កត់ត្រាវត្តមានគ្រូបង្រៀន'"
            @ok="handleRecord"
            :confirm-loading="submitting"
            width="600px"
            class="premium-modal"
        >
            <a-form layout="vertical" class="mt-3">
                <div class="row g-3">
                    <div class="col-12">
                        <a-form-item :label="t('teacher') || 'គ្រូបង្រៀន'" required>
                            <a-select v-model:value="form.teacher_id" size="large" show-search option-filter-prop="label">
                                <a-select-option v-for="t in teachers" :key="t.id" :value="t.id" :label="t.user_information?.full_name">
                                    <div class="d-flex align-items-center gap-2">
                                        <AvatarTable :avatar="t.user_information?.avatar" :firstName="t.user_information?.full_name" :size="32" />
                                        {{ t.user_information?.full_name }}
                                    </div>
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>

                    <div class="col-6">
                        <a-form-item :label="t('subject') || 'មុខវិជ្ជា'" required>
                            <a-select v-model:value="form.subject_id" size="large" disabled>
                                <a-select-option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>

                    <div class="col-6">
                        <a-form-item :label="t('session') || 'មេរៀនទី/វេនទី'" required>
                            <a-input-number v-model:value="form.session" size="large" class="w-100" />
                        </a-form-item>
                    </div>

                    <div class="col-12">
                        <a-form-item :label="t('date') || 'ថ្ងៃខែឆ្នាំ'" required>
                            <a-date-picker v-model:value="form.attendance_date" value-format="YYYY-MM-DD" size="large" class="w-100" />
                        </a-form-item>
                    </div>

                    <div class="col-6">
                        <a-form-item :label="t('start_time') || 'ម៉ោងចាប់ផ្តើម'" required>
                            <a-time-picker v-model:value="form.start_time" value-format="HH:mm" format="HH:mm" size="large" class="w-100" />
                        </a-form-item>
                    </div>

                    <div class="col-6">
                        <a-form-item :label="t('end_time') || 'ម៉ោងបញ្ចប់'" required>
                            <a-time-picker v-model:value="form.end_time" value-format="HH:mm" format="HH:mm" size="large" class="w-100" />
                        </a-form-item>
                    </div>

                    <div class="col-12">
                        <a-form-item :label="t('teaching_type') || 'ប្រភេទនៃការបង្រៀន'" required>
                            <a-radio-group v-model:value="form.teaching_type" button-style="solid" class="w-100 d-flex">
                                <a-radio-button value="in-class" class="flex-fill text-center"><HomeOutlined /> {{ t('in_class') || 'ក្នុងថ្នាក់' }}</a-radio-button>
                                <a-radio-button value="online" class="flex-fill text-center"><CloudOutlined /> {{ t('online') || 'អនឡាញ' }}</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </div>

                    <div class="col-12">
                        <a-form-item :label="t('lesson_content') || 'ខ្លឹមសារមេរៀន'" required>
                            <a-textarea v-model:value="form.lesson_content" :rows="4" :placeholder="t('lesson_content_placeholder') || 'បញ្ជាក់ពីខ្លឹមសារមេរៀនដែលបានបង្រៀន...'" />
                        </a-form-item>
                    </div>
                </div>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.header-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, v-bind('token.colorWarning'), v-bind('token.colorWarningActive'));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 4px 12px v-bind('token.colorWarning + "40"');
}

.filter-card, .table-card {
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

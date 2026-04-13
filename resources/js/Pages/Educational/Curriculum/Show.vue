<template>
    <AuthenticatedLayout :header-title="`${t('curriculum')}: ${curriculum.name}`">
        <div style="display: flex; align-items: center; margin-bottom: 24px;">
            <Link href="/educational/curriculums">
                <a-button type="text" shape="circle" style="margin-right: 12px; background: rgba(0,0,0,0.04);">
                    <template #icon><ArrowLeftOutlined /></template>
                </a-button>
            </Link>
            <a-breadcrumb>
                <a-breadcrumb-item><Link href="/educational/curriculums">{{ t('curriculum_management') }}</Link></a-breadcrumb-item>
                <a-breadcrumb-item>{{ t('details') }}</a-breadcrumb-item>
                <a-breadcrumb-item style="font-weight: 500; color: #1890ff;">{{ curriculum.name }}</a-breadcrumb-item>
            </a-breadcrumb>
        </div>

        <a-row :gutter="[24, 24]">
            <!-- ─── Curriculum Overview ────────────────────────────── -->
            <a-col :xs="24" :lg="8">
                <a-card class="detail-card" :bordered="false">
                    <div class="card-header">
                        <div class="icon-box">
                            <BookOutlined />
                        </div>
                        <div class="header-text">
                            <TypographyTitle :level="4" style="margin: 0;">{{ curriculum.name }}</TypographyTitle>
                            <a-tag :color="curriculum.is_active ? 'green' : 'red'">
                                {{ curriculum.is_active ? t('active') : t('inactive') }}
                            </a-tag>
                        </div>
                    </div>

                    <a-divider style="margin: 16px 0;" />

                    <div class="info-grid">
                        <div class="info-item">
                            <span class="label"><BankOutlined class="info-icon" /> {{ t('major') }}</span>
                            <span class="value">{{ curriculum.major_degree_level?.major?.name || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label"><TrophyOutlined class="info-icon" /> {{ t('degree_level') }}</span>
                            <span class="value">
                                <a-tag color="blue" style="margin:0">{{ curriculum.major_degree_level?.degree_level?.name || 'N/A' }}</a-tag>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="label"><CalendarOutlined class="info-icon" /> {{ t('academic_year') }}</span>
                            <span class="value">{{ curriculum.academic_year?.name || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label"><ClockCircleOutlined class="info-icon" /> {{ t('semester') }}</span>
                            <span class="value">{{ curriculum.semester?.name || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label"><AppstoreOutlined class="info-icon" /> {{ t('year_level') }}</span>
                            <span class="value">
                                <a-tag color="cyan" style="margin:0">{{ t('year') }} {{ curriculum.year_level }}</a-tag>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="label"><AimOutlined class="info-icon" /> {{ t('study_shift') }}</span>
                            <span class="value">{{ curriculum.study_shift?.name || 'N/A' }}</span>
                        </div>
                        <div class="info-item">
                            <span class="label"><IdcardOutlined class="info-icon" /> {{ t('group') }}</span>
                            <span class="value">{{ curriculum.group || 'N/A' }}</span>
                        </div>

                        <div class="info-item style-capacity">
                            <span class="label"><UsergroupAddOutlined class="info-icon" /> {{ t('capacity') }}</span>
                            <span class="value">
                                <a-progress :percent="students.length > 0 ? Math.min(100, Math.round((students.length / (curriculum.max_students || 1)) * 100)) : 0" 
                                    size="small" :show-info="false" style="width: 60px; margin-right: 8px;" />
                                {{ students.length }} / {{ curriculum.max_students || '∞' }}
                            </span>
                        </div>
                    </div>

                  
                </a-card>
            </a-col>


            <!-- ─── Subjects & Students Tabs ──────────────────────── -->
            <a-col :xs="24" :lg="16">
                <a-card class="content-card" :bordered="false">
                    <a-tabs v-model:activeKey="activeTab">
                        <!-- Subjects Tab -->
                        <a-tab-pane key="subjects" :tab="t('subject')">
                            <template #tab>
                                <span><ReadOutlined /> {{ t('subject') }} ({{ curriculum.subjects?.length || 0 }})</span>
                            </template>
                            <a-table 
                                :data-source="curriculum.subjects" 
                                :columns="subjectColumns" 
                                :pagination="false"
                                size="middle"
                                :scroll="{ x: 'max-content' }"
                            >
                                <template #bodyCell="{ column, record }">
                                    <template v-if="column.key === 'type'">
                                        <a-tag :color="record.pivot?.is_required ? 'blue' : 'orange'">
                                            {{ record.pivot?.is_required ? t('required') : t('optional') }}
                                        </a-tag>
                                    </template>
                                </template>
                            </a-table>
                        </a-tab-pane>
          


                        <!-- Students Tab -->
                        <a-tab-pane key="students">
                            <template #tab>
                                <span><TeamOutlined /> {{ t('student') }} ({{ students.length }})</span>
                            </template>
                            
                            <!-- Action Bar Above Table -->
                            <div style="display: flex; justify-content: flex-end; margin-bottom: 16px;">
                                <a-button type="primary" size="middle" @click="openBatchModal" style="border-radius: 8px; box-shadow: 0 4px 10px rgba(24, 144, 255, 0.2);">
                                    <template #icon><UsergroupAddOutlined /></template>
                                    {{ t('batch_enrollment') }}
                                </a-button>
                            </div>

                            <a-table 
                                :data-source="students" 
                                :columns="studentColumns" 
                                :pagination="{ pageSize: 10 }"
                                size="middle"
                                :scroll="{ x: 'max-content' }"
                            >
                                <template #bodyCell="{ column, record }">
                                    <template v-if="column.key === 'avatar'">
                                        <a-avatar :size="40" shape="square" class="bg-blue-100 text-blue-500">
                                            <template #icon><UserOutlined /></template>
                                            {{ record.user_information?.first_name?.charAt(0) }}
                                        </a-avatar>
                                    </template>
                                    <template v-if="column.key === 'first_name'">
                                        <div style="font-weight: 600; font-size: 13px;">{{ record.user_information?.first_name }}</div>
                                    </template>
                                    <template v-if="column.key === 'last_name'">
                                        <div style="font-weight: 600; font-size: 13px;">{{ record.user_information?.last_name }}</div>
                                    </template>
                                    <template v-if="column.key === 'dob'">
                                        {{ formatDob(record.user_information?.dob) }}
                                    </template>
                                    <template v-if="column.key === 'action'">
                                        <Link :href="`/educational/students/${record.id}`">
                                            <a-button type="text" size="small">{{ t('view') }}</a-button>
                                        </Link>
                                    </template>
                                </template>
                            </a-table>
                        </a-tab-pane>

                        <!-- Leaders Tab -->
                        <a-tab-pane key="leaders" :tab="t('class_leader')">
                            <template #tab>
                                <span><StarOutlined /> {{ t('class_leader') }} ({{ curriculum.leaders?.length || 0 }})</span>
                            </template>

                            <!-- Add Leader Form -->
                            <a-card size="small" style="margin-bottom: 16px; background: #fafafa;">
                                <div v-if="students.length === 0" style="margin-bottom: 12px;">
                                    <a-alert :message="t('no_students_to_assign_leader')" type="warning" show-icon />
                                </div>
                                <a-form layout="inline" @finish="assignLeader">
                                    <a-form-item :label="t('select_student')">
                                        <a-select v-model:value="newLeader.student_id" show-search option-filter-prop="label" style="width: 320px" :placeholder="t('select_student_ph')" :disabled="students.length === 0">
                                            <a-select-option v-for="stu in students" :key="stu.id" :value="stu.id" :label="`${stu.user_information?.first_name} ${stu.user_information?.last_name}`">
                                                <a-space>
                                                    <a-avatar :size="24" :src="stu.user_information?.avatar ? `/storage/${stu.user_information.avatar}` : null" shape="square">
                                                        <template #icon><UserOutlined /></template>
                                                        {{ stu.user_information?.first_name?.charAt(0) }}
                                                    </a-avatar>
                                                    {{ stu.user_information?.first_name }} {{ stu.user_information?.last_name }} ({{ stu.code }})
                                                </a-space>
                                            </a-select-option>
                                        </a-select>
                                    </a-form-item>
                                    <a-form-item :label="t('role')">
                                        <a-select v-model:value="newLeader.role" style="width: 160px" :placeholder="t('select_role')" :disabled="students.length === 0">
                                            <a-select-option value="monitor">{{ t('monitor') }}</a-select-option>
                                            <a-select-option value="vice_monitor">{{ t('vice_monitor') }}</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                    <a-form-item>
                                        <a-button type="primary" html-type="submit" :loading="assigningLeader" :disabled="!newLeader.student_id || !newLeader.role || students.length === 0">
                                            {{ t('assign') }}
                                        </a-button>
                                    </a-form-item>
                                </a-form>
                            </a-card>

                            <a-table 
                                :data-source="curriculum.leaders" 
                                :columns="leaderColumns" 
                                :pagination="false"
                                size="middle"
                            >
                                <template #bodyCell="{ column, record }">
                                    <template v-if="column.key === 'student'">
                                        <a-space>
                                            <a-avatar :size="32" shape="square" class="bg-blue-100 text-blue-500">
                                                <template #icon><UserOutlined /></template>
                                                {{ record.student?.user_information?.first_name?.charAt(0) }}
                                            </a-avatar>
                                            <div style="font-weight: 500;">
                                                {{ record.student?.user_information?.first_name }} {{ record.student?.user_information?.last_name }}
                                            </div>
                                        </a-space>
                                    </template>
                                    <template v-if="column.key === 'role'">
                                        <a-tag :color="record.role === 'monitor' ? 'gold' : 'blue'">
                                            {{ record.role === 'monitor' ? t('monitor') : t('vice_monitor') }}
                                        </a-tag>
                                    </template>
                                    <template v-if="column.key === 'is_active'">
                                        <a-switch :checked="record.is_active" @change="toggleLeaderStatus(record)" size="small" />
                                    </template>
                                    <template v-if="column.key === 'action'">
                                        <a-popconfirm :title="t('confirm_delete')" @confirm="removeLeader(record)">
                                            <a-button type="text" danger size="small"><DeleteOutlined /></a-button>
                                        </a-popconfirm>
                                    </template>
                                </template>
                            </a-table>
                        </a-tab-pane>
                    </a-tabs>
                </a-card>
            </a-col>
        </a-row>
        
        <!-- ─── Batch Enrollment Modal ───────────────────────── -->
        <a-modal
            v-model:visible="batchModalVisible"
            :title="`${t('batch_enrollment')} - ${curriculum.name}`"
            width="800px"
            @ok="submitBatchEnrollment"
            :confirm-loading="batchSubmitting"
            :ok-text="t('enroll_to_class')"
            :cancel-text="t('cancel')"
            destroy-on-close
        >
            <div class="mb-4 text-gray-500 italic text-sm">
                {{ t('batch_enrollment_hint') }}
            </div>

            <a-table 
                :row-selection="{ selectedRowKeys: selectedStudentIds, onChange: onBatchSelectChange }"
                :data-source="eligibleStudents" 
                :columns="eligibleColumns" 
                :loading="batchLoading"
                :pagination="{ pageSize: 10 }"
                size="small"
                row-key="student_id"
                :scroll="{ y: 400 }"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'student'">
                        <a-space>
                            <a-avatar :src="record.avatar" :size="32" style="background-color: #f0f5ff; color: #1890ff;">
                                {{ record.name?.charAt(0) || 'S' }}
                            </a-avatar>
                            <div>
                                <div style="font-weight: 600; font-size: 13px;">{{ record.name }}</div>
                                <div style="font-size: 11px; color: #8c8c8c;">{{ record.code }}</div>
                            </div>
                        </a-space>
                    </template>
                    <template v-if="column.key === 'status'">
                        <a-tag :color="record.status === 'paid' || record.status === 'completed' ? 'success' : 'processing'">
                            {{ record.status.toUpperCase() }}
                        </a-tag>
                    </template>
                </template>
            </a-table>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, onMounted, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link, router, usePage } from '@inertiajs/vue3'
import { message, Modal } from 'ant-design-vue'
import axios from 'axios'

const page = usePage()

// Watch for flash messages from backend
watch(() => page.props.flash, (flash) => {
    if (flash?.success) {
        message.success(flash.success)
    }
    if (flash?.error) {
        message.error(flash.error)
    }
    if (flash?.warning) {
        message.warning(flash.warning)
    }
}, { deep: true })

const { t } = useI18n()
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    UserOutlined,
    BookOutlined, 
    EditOutlined, 
    DeleteOutlined, 
    ReadOutlined, 
    TeamOutlined, 
    BankOutlined,
    TrophyOutlined, 
    CalendarOutlined, 
    ClockCircleOutlined,
    UsergroupAddOutlined, 
    AppstoreOutlined,
    IdcardOutlined, 
    AimOutlined, 
    ArrowLeftOutlined, 
    StarOutlined
} from '@ant-design/icons-vue'
import { TypographyTitle } from 'ant-design-vue'

const props = defineProps({
    curriculum: Object,
    students: Array,
})

const activeTab = ref('subjects')

const subjectColumns = [
    { title: t('code'), dataIndex: 'code', key: 'code', width: 100 },
    { title: t('name'), dataIndex: 'name', key: 'name' },
    { title: t('credits'), dataIndex: 'credit', key: 'credit', width: 80 },
    { title: t('type'), key: 'type', width: 100 },
]

const studentColumns = [
    { title: t('avatar'), key: 'avatar', width: 70, align: 'center' },
    { title: t('first_name'), dataIndex: ['user_information', 'first_name'], key: 'first_name' },
    { title: t('last_name'), dataIndex: ['user_information', 'last_name'], key: 'last_name' },
    { title: t('gender'), dataIndex: ['user_information', 'gender'], key: 'gender', align: 'center', width: 80 },
    { title: t('dob'), key: 'dob', align: 'center', width: 120 },
    { title: t('phone'), dataIndex: ['user_information', 'phone'], key: 'phone' },
    { title: t('action'), key: 'action', width: 80, align: 'center' },
]

const formatDob = (dob) => {
    if (!dob) return 'N/A';
    try {
        const date = new Date(dob);
        return date.toLocaleDateString('km-KH', { day: '2-digit', month: '2-digit', year: 'numeric' });
    } catch (e) { return dob; }
}

const leaderColumns = [
    { title: t('student'), key: 'student' },
    { title: t('role'), key: 'role' },
    { title: t('status'), key: 'is_active', width: 80, align: 'center' },
    { title: t('action'), key: 'action', width: 60, align: 'center' },
]

const newLeader = reactive({
    student_id: null,
    role: null,
})
const assigningLeader = ref(false)

// --- Batch Enrollment State ---
const batchModalVisible = ref(false)
const batchLoading = ref(false)
const batchSubmitting = ref(false)
const eligibleStudents = ref([])
const selectedStudentIds = ref([])

const eligibleColumns = [
    { title: t('student'), key: 'student' },
    { title: t('gender'), dataIndex: 'gender', key: 'gender', align: 'center', width: 80 },
    { title: t('dob'), dataIndex: 'dob', key: 'dob', align: 'center', width: 120 },
    { title: t('payment_status'), key: 'status', align: 'center' },
    { title: t('balance'), dataIndex: 'balance', key: 'balance', align: 'right' },
]

const openBatchModal = async () => {
    batchModalVisible.value = true
    batchLoading.value = true
    selectedStudentIds.value = []
    
    try {
        const response = await axios.get(`/educational/batch-enrollment/eligible/${props.curriculum.id}`)
        if (response.data.success) {
            eligibleStudents.value = response.data.data
        }
    } catch (error) {
        message.error(t('error_fetching_data'))
    } finally {
        batchLoading.value = false
    }
}

const onBatchSelectChange = (keys) => {
    selectedStudentIds.value = keys
}

const submitBatchEnrollment = async () => {
    if (selectedStudentIds.value.length === 0) {
        message.warning(t('please_select_students'))
        return
    }

    batchSubmitting.value = true
    try {
        const response = await axios.post('/educational/batch-enrollment/store', {
            curriculum_id: props.curriculum.id,
            student_ids: selectedStudentIds.value
        })

        if (response.data.success) {
            message.success(response.data.message)
            batchModalVisible.value = false
            // Refresh page data
            router.reload({ only: ['students'] })
        }
    } catch (error) {
        const msg = error.response?.data?.message || t('error')
        message.error(msg)
    } finally {
        batchSubmitting.value = false
    }
}

const assignLeader = () => {
    assigningLeader.value = true
    router.post(route('educational.curriculums.leaders.store', props.curriculum.id), newLeader, {
        onSuccess: () => {
            newLeader.student_id = null
            newLeader.role = null
            assigningLeader.value = false
        },
        onError: () => {
            assigningLeader.value = false
        }
    })
}

const removeLeader = (leader) => {
    router.delete(route('educational.curriculums.leaders.destroy', leader.id), {
        preserveScroll: true
    })
}

const toggleLeaderStatus = (leader) => {
    router.put(route('educational.curriculums.leaders.toggle', leader.id), {}, {
        preserveScroll: true
    })
}
</script>

<style scoped>
.detail-card {
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.04);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.6);
    transition: transform 0.3s ease;
}

.detail-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 35px rgba(0,0,0,0.06);
}

.card-header {
    display: flex;
    align-items: center;
    gap: 16px;
    padding-bottom: 8px;
}

.icon-box {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, #1890ff, #096dd9);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 6px 16px rgba(24, 144, 255, 0.25);
}

.info-grid {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 12px;
    border-radius: 10px;
    transition: background 0.2s ease;
}

.info-item:hover {
    background: rgba(0,0,0,0.02);
}

.label {
    color: #595959;
    font-size: 13px;
    display: flex;
    align-items: center;
}

.info-icon {
    margin-right: 8px;
    color: #1890ff;
    font-size: 14px;
    opacity: 0.8;
}

.value {
    font-weight: 500;
    color: #262626;
    display: flex;
    align-items: center;
}

.value.highlight {
    color: #d48806;
    font-weight: 700;
    font-size: 16px;
}

.style-capacity .value {
    display: flex;
    align-items: center;
}



@media (max-width: 576px) {
    :deep(.ant-table-wrapper) {
        max-width: 100%;
        overflow-x: auto;
    }
}



</style>

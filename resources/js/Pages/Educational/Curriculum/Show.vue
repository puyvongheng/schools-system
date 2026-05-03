<template>
    <AuthenticatedLayout>
        <PageHeader :title="curriculum.name" :sub-title="curriculum.code">
            <template #breadcrumb>
                <a-breadcrumb>
                    <a-breadcrumb-item><Link href="/educational/curriculums">{{ t('curriculum_management') }}</Link></a-breadcrumb-item>
                    <a-breadcrumb-item>{{ t('details') }}</a-breadcrumb-item>
                    <a-breadcrumb-item>{{ curriculum.name }}</a-breadcrumb-item>
                </a-breadcrumb>
            </template>

            <template #extra>
                <a-space>
                    <a-tag v-if="curriculum.is_active" color="success">{{ t('active') }}</a-tag>
                    <a-button key="1" type="primary" @click="handleOpenAddSubject(null, curriculum)">
                        <template #icon><BookOutlined /></template>
                        {{ t('add_subject') }}
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

  
        <a-row :gutter="[24, 24]">
            <!-- ─── Curriculum Overview ────────────────────────────── -->
            <a-col :xs="24" :lg="8">
                <OverviewCard :curriculum="curriculum" :students-count="students.length" />
            </a-col>

            <!-- ─── Subjects & Students Tabs ──────────────────────── -->
            <a-col :xs="24" :lg="16">
                <a-card class="content-card" :bordered="false">
                    <a-tabs v-model:activeKey="activeTab">
                        <!-- Subjects Tab -->
                        <a-tab-pane key="subjects" :tab="t('subject')">
                            <SubjectsTab 
                                :subjects="curriculum.subjects" 
                                :common-filters="commonFilters"
                                @add-subject="handleOpenAddSubject(null, curriculum)"
                                @edit-subject="editSubjectPivot"
                                @remove-subject="sub => handleRemoveSubject(curriculum, sub)"
                            />
                        </a-tab-pane>

                        <!-- Students Tab -->
                        <a-tab-pane key="students">
                            <template #tab>
                                <span><TeamOutlined /> {{ t('student') }} ({{ students.length }})</span>
                            </template>
                            <StudentsTab :curriculum="curriculum" :students="students" />
                        </a-tab-pane>

                        <!-- Leaders Tab -->
                        <a-tab-pane key="leaders" :tab="t('class_leader')">
                            <template #tab>
                                <span><StarOutlined /> {{ t('class_leader') }} ({{ curriculum.leaders?.length || 0 }})</span>
                            </template>
                            <LeadersTab 
                                :curriculum-id="curriculum.id"
                                :leaders="curriculum.leaders" 
                                :students="students" 
                                @remove="removeLeader"
                                @toggle-status="toggleLeaderStatus"
                            />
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

        <!-- Edit Subject Pivot Modal -->
        <a-modal
            v-model:visible="editPivotModal.visible"
            :title="t('edit_subject_details')"
            @ok="handleUpdatePivot"
            :confirm-loading="updatingPivot"
        >
            <a-form layout="vertical">
                <a-form-item :label="t('subject')">
                    <a-input :value="editPivotModal.subject?.name" disabled />
                </a-form-item>
                <a-row :gutter="16">
                    <a-col :span="8">
                        <a-form-item :label="t('credits')">
                            <a-input-number v-model:value="editPivotModal.form.credit" style="width:100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('hours')">
                            <a-input-number v-model:value="editPivotModal.form.hours" style="width:100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('sessions')">
                            <a-input-number v-model:value="editPivotModal.form.sessions" style="width:100%" />
                        </a-form-item>
                    </a-col>
                </a-row>
                <a-form-item :label="t('teacher')">
                    <a-select
                        v-model:value="editPivotModal.form.teacher_id"
                        show-search
                        option-filter-prop="label"
                        allow-clear
                        :placeholder="t('select_teacher')"
                    >
                        <a-select-option 
                            v-for="t in filteredTeachers(editPivotModal.subject?.id)" 
                            :key="t.id" 
                            :value="t.id" 
                            :label="t.user_information?.first_name + ' ' + t.user_information?.last_name"
                        >
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span>{{ t.user_information?.first_name }} {{ t.user_information?.last_name }} ({{ t.code }})</span>
                                <a-tag v-if="isTeacherInTimetableForSub(editPivotModal.subject?.id, t.id)" color="blue" size="small" style="font-size: 10px;">Scheduled</a-tag>
                            </div>
                        </a-select-option>

                    </a-select>
                </a-form-item>
                <a-form-item>
                    <a-checkbox v-model:checked="editPivotModal.form.is_required">
                        {{ t('required_subject') }}
                    </a-checkbox>
                </a-form-item>
            </a-form>
        </a-modal>

        <AddSubjectsModal :subjects="allSubjects" :teachers="teachers" :timetable-entries="timetableEntries" />

    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, onMounted, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link, router, usePage } from '@inertiajs/vue3'
import { message, Modal, theme } from 'ant-design-vue'
import axios from 'axios'

const { useToken } = theme
const { token } = useToken()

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
    StarOutlined
} from '@ant-design/icons-vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import CurriculumFormModal from './partials/CurriculumFormModal.vue'
import AddSubjectsModal    from './partials/AddSubjectsModal.vue'
import { handleOpenAddSubject, handleRemoveSubject } from './composables/useCurriculum.js'

// Partial Components
import OverviewCard from './partials/OverviewCard.vue'
import SubjectsTab  from './partials/SubjectsTab.vue'
import StudentsTab  from './partials/StudentsTab.vue'
import LeadersTab   from './partials/LeadersTab.vue'

const props = defineProps({
    curriculum: Object,
    students: Array,
    teachers: { type: Array, default: () => [] },
    allSubjects: { type: Array,  default: () => [] },
    timetableEntries: { type: Array, default: () => [] },
    commonFilters: { type: String, default: '' },
})


const activeTab = ref('subjects')


// Leaders management moved to LeadersTab component.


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

// --- Edit Subject Pivot ---
const editPivotModal = reactive({
    visible: false,
    subject: null,
    form: {
        credit: 0,
        hours: 0,
        sessions: 0,
        teacher_id: null,
        is_required: true,
    }
})
const updatingPivot = ref(false)

const editSubjectPivot = (record) => {
    editPivotModal.subject = record
    editPivotModal.form = {
        credit: record.pivot.credit,
        hours: record.pivot.hours,
        sessions: record.pivot.sessions,
        teacher_id: record.pivot.teacher_id,
        is_required: record.pivot.is_required,
    }
    editPivotModal.visible = true
}

const handleUpdatePivot = () => {
    updatingPivot.value = true
    router.put(route('educational.curriculums.update-subject', [props.curriculum.id, editPivotModal.subject.id]), editPivotModal.form, {
        onSuccess: () => {
            editPivotModal.visible = false
            updatingPivot.value = false
            message.success(t('updated_successfully'))
        },
        onError: () => {
            updatingPivot.value = false
            message.error(t('failed_to_update'))
        }
    })
}

const filteredTeachers = (subjectId) => {
    if (!subjectId) return props.teachers
    return props.teachers.filter(t => 
        t.subjects?.some(s => s.id === subjectId)
    )
}

const isTeacherInTimetableForSub = (subjectId, teacherId) => {
    if (!teacherId) return false;
    return props.timetableEntries.some(t => 
        t.subject_id === subjectId &&
        t.teacher_id === teacherId
    );
};


</script>

<style scoped>
.header-descriptions-card {
    background: v-bind('token.colorBgContainer');
    padding: 16px 24px;
    border-radius: 16px;
    margin-bottom: 24px;
    border: 1px solid v-bind('token.colorBorderSecondary');
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
}

.detail-card {
    border-radius: 16px;
    box-shadow: 0 8px 30px v-bind('token.colorFillAlter');
    backdrop-filter: blur(20px);
    border: 1px solid v-bind('token.colorBorderSecondary');
    transition: all 0.3s ease;
}

.detail-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 40px v-bind('token.colorFillTertiary');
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

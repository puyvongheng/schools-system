<script setup>
import { ref, reactive, onMounted, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link, router, usePage, Deferred } from '@inertiajs/vue3'
import { message, Modal, theme } from 'ant-design-vue'
import axios from 'axios'
import { usePermission } from '@/Pages/Permissions/usePermission'

const { hasPermission } = usePermission()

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
    BookOutlined, 
    TeamOutlined, 
    StarOutlined,
    PlusOutlined,
} from '@ant-design/icons-vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AddSubjectsModal    from './partials/AddSubjectsModal.vue'
import { handleOpenAddSubject, handleRemoveSubject } from './composables/useCurriculum.js'

// Partial Components
import OverviewCard from './partials/OverviewCard.vue'
import SubjectsTab  from './partials/SubjectsTab.vue'
import StudentsTab  from './partials/StudentsTab.vue'
import LeadersTab   from './partials/LeadersTab.vue'
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
import BtnBack from '@/Pages/components/buttons/BtnBack.vue'

const props = defineProps({
    curriculum: Object,
    students: Array,
    teachers: { type: Array, default: () => [] },
    allSubjects: { type: Array,  default: () => [] },
    timetableEntries: { type: Array, default: () => [] },
    faculties: { type: Array, default: () => [] },
    commonFilters: { type: String, default: '' },
})

const activeTab = ref('subjects')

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

<template>
    <AuthenticatedLayout>
        <Deferred :data="['curriculum', 'students', 'teachers', 'allSubjects', 'timetableEntries']">
            <template #fallback>
                <div class="p-8 space-y-8">
                    <a-skeleton active :paragraph="{ rows: 4 }" />
                    <a-row :gutter="24">
                        <a-col :span="8">
                            <a-skeleton active :paragraph="{ rows: 8 }" />
                        </a-col>
                        <a-col :span="16">
                            <a-skeleton active :paragraph="{ rows: 12 }" />
                        </a-col>
                    </a-row>
                </div>
            </template>
            <div>
        <!-- PAGE HEADER -->
        <PageHeader 
            :title="curriculum.name" 
            :sub-title="curriculum.code"
        >
            <template #breadcrumb>
                <a-breadcrumb >
                    <a-breadcrumb-item><Link href="/educational/curriculums" class="hover:text-primary transition-colors">{{ t('curriculum_management') }}</Link></a-breadcrumb-item>
                    <a-breadcrumb-item>{{ t('details') }}</a-breadcrumb-item>
                    <a-breadcrumb-item class="text-primary">{{ curriculum.name }}</a-breadcrumb-item>
                </a-breadcrumb>
            </template>

            <template #extra>
                     <a-tag v-if="curriculum.is_active" color="success" class="!rounded-full !border-none !px-4 !py-1 !text-[10px] animate-pulse">
                        {{ t('active') }}
                    </a-tag>

                    

              
                
            </template>
        </PageHeader>

        <!-- MAIN CONTENT AREA -->
        <div class="flex flex-col lg:flex-row gap-8 p-1">
            <!-- SIDE OVERVIEW -->
            <div class="w-full lg:w-[400px] shrink-0">
                <OverviewCard :curriculum="curriculum" :students-count="students.length" />
            </div>

            <!-- TABS CONTENT -->
            <div class="flex-1 min-w-0">
                <a-card 
                    class="!rounded-[32px] overflow-hidden border border-slate-100 dark:border-slate-800 shadow-xl shadow-slate-200/30 dark:shadow-none transition-all duration-500" 
                    :bordered="false"
                    :body-style="{ padding: '32px' }"
                >
                    <a-tabs v-model:activeKey="activeTab" class="premium-tabs">
                        <!-- Subjects Tab -->
                        <a-tab-pane key="subjects">
                            <template #tab>
                                 <div class="flex items-center gap-2">
                                    <BookOutlined />
                                    <a-typography-text class="!text-[11px]">{{ t('subject') }}</a-typography-text>
                                </div>
                            </template>
                            <div class="pt-6">
                                <SubjectsTab 
                                    :subjects="curriculum.subjects" 
                                    :common-filters="commonFilters"
                                    :can-edit="hasPermission('academic.curriculums.edit')"
                                    @add-subject="handleOpenAddSubject(null, curriculum)"
                                    @edit-subject="editSubjectPivot"
                                    @remove-subject="sub => handleRemoveSubject(curriculum, sub)"
                                />
                            </div>
                        </a-tab-pane>

                        <!-- Students Tab -->
                        <a-tab-pane key="students">
                            <template #tab>
                                <a-space :size="6">
                                    <TeamOutlined />
                                    {{ t('student') }} ({{ students.length }})
                                </a-space>
                            </template>
                            <div class="pt-6">
                                <StudentsTab :curriculum="curriculum" :students="students" />
                            </div>
                        </a-tab-pane>

                        <!-- Leaders Tab -->
                        <a-tab-pane key="leaders">
                            <template #tab>
                                 <div class="flex items-center gap-2">
                                    <StarOutlined />
                                    <a-typography-text class="!text-[11px]">{{ t('class_leader') }} ({{ curriculum.leaders?.length || 0 }})</a-typography-text>
                                </div>
                            </template>
                            <div class="pt-6">
                                <LeadersTab 
                                    :curriculum-id="curriculum.id"
                                    :leaders="curriculum.leaders" 
                                    :students="students" 
                                    @remove="removeLeader"
                                    @toggle-status="toggleLeaderStatus"
                                />
                            </div>
                        </a-tab-pane>
                    </a-tabs>
                </a-card>
            </div>
        </div>

        <!-- MODALS -->
        <!-- Edit Subject Pivot Modal -->
        <a-modal
            v-model:open="editPivotModal.visible"
            :title="t('edit_subject_details')"
            @ok="handleUpdatePivot"
            :confirm-loading="updatingPivot"
            class="premium-modal"
            centered
            width="600px"
        >
            <div class="p-6">
                <a-form layout="vertical" class="premium-form">
                     <a-form-item :label="t('subject')">
                        <a-input :value="editPivotModal.subject?.name" disabled class="!rounded-xl !bg-slate-50 dark:!bg-antdark !border-none" />
                    </a-form-item>
                    <div class="grid grid-cols-3 gap-4">
                        <a-form-item :label="t('credits')">
                            <a-input-number v-model:value="editPivotModal.form.credit" class="!w-full !rounded-xl !border-slate-100 dark:!border-slate-800" />
                        </a-form-item>
                        <a-form-item :label="t('hours')">
                            <a-input-number v-model:value="editPivotModal.form.hours" class="!w-full !rounded-xl !border-slate-100 dark:!border-slate-800" />
                        </a-form-item>
                        <a-form-item :label="t('sessions')">
                            <a-input-number v-model:value="editPivotModal.form.sessions" class="!w-full !rounded-xl !border-slate-100 dark:!border-slate-800" />
                        </a-form-item>
                    </div>
                    <a-form-item :label="t('teacher')">
                        <a-select
                            v-model:value="editPivotModal.form.teacher_id"
                            show-search
                            option-filter-prop="label"
                            allow-clear
                            :placeholder="t('select_teacher')"
                            class="premium-select"
                        >
                            <a-select-option 
                                v-for="t in filteredTeachers(editPivotModal.subject?.id)" 
                                :key="t.id" 
                                :value="t.id" 
                                :label="t.user_information?.first_name + ' ' + t.user_information?.last_name"
                            >
                                 <div class="flex items-center justify-between gap-4">
                                    <a-typography-text>{{ t.user_information?.first_name }} {{ t.user_information?.last_name }} ({{ t.code }})</a-typography-text>
                                    <a-tag v-if="isTeacherInTimetableForSub(editPivotModal.subject?.id, t.id)" color="blue" class="!m-0 !rounded-full !text-[9px]">Scheduled</a-tag>
                                </div>
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                     <a-form-item class="!mb-0">
                        <a-checkbox v-model:checked="editPivotModal.form.is_required">
                            {{ t('required_subject') }}
                        </a-checkbox>
                    </a-form-item>
                </a-form>
            </div>
        </a-modal>

        <!-- ADD SUBJECTS MODAL -->
        <AddSubjectsModal :subjects="allSubjects" :teachers="teachers" :timetable-entries="timetableEntries" :faculties="faculties" />
            </div>
        </Deferred>
    </AuthenticatedLayout>
</template>







<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message, Modal } from 'ant-design-vue'
import { 
    PlusOutlined, 
    SearchOutlined, 
    CalendarOutlined, 
    UserOutlined,
    ClockCircleOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    EyeOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    leaveRequests: Array,
    students: Array,
    academicYears: Array,
    semesters: Array,
    subjects: Array,
    teachers: Array,
    filters: Object
})

const filters = reactive({
    status: props.filters.status || null,
    student_id: props.filters.student_id ? Number(props.filters.student_id) : null,
})

const isRequestModalVisible = ref(false)
const isApproveModalVisible = ref(false)
const isDetailModalVisible = ref(false)
const isSubmitting = ref(false)
const actionType = ref('approved')
const selectedRequest = ref(null)

const requestForm = reactive({
    leave_type: 'personal',
    start_date: null,
    end_date: null,
    reason: '',
    academic_year_id: null,
    semester_id: null,
    teacher_id: null,
    subject_id: null,
})

const approvalForm = reactive({
    comment: '',
})

const columns = [
    { title: t('student'), key: 'student', fixed: 'left' },
    { title: t('type'), dataIndex: 'leave_type', align: 'center' },
    { title: t('subject'), key: 'subject' },
    { title: t('dates'), key: 'dates', align: 'center' },
    { title: t('days'), dataIndex: 'total_days', align: 'center' },
    { title: t('status'), key: 'status', align: 'center' },
    { title: t('approvals'), key: 'approvals', align: 'center' },
    { title: t('action'), key: 'action', align: 'center', fixed: 'right' },
]

const showRequestModal = () => {
    isRequestModalVisible.value = true
}

const submitRequest = () => {
    isSubmitting.value = true
    router.post(route('educational.student.leave.store'), {
        ...requestForm,
        start_date: requestForm.start_date ? dayjs(requestForm.start_date).format('YYYY-MM-DD') : null,
        end_date: requestForm.end_date ? dayjs(requestForm.end_date).format('YYYY-MM-DD') : null,
    }, {
        onSuccess: () => {
            isRequestModalVisible.value = false
            isSubmitting.value = false
            message.success(t('added_success'))
            Object.assign(requestForm, { reason: '', start_date: null, end_date: null })
        },
        onError: () => (isSubmitting.value = false)
    })
}

const openApproveModal = (record, type) => {
    selectedRequest.value = record
    actionType.value = type
    approvalForm.comment = ''
    isApproveModalVisible.value = true
}

const confirmApproval = () => {
    isSubmitting.value = true
    router.post(route('educational.student.leave.approve', selectedRequest.value.id), {
        status: actionType.value,
        comment: approvalForm.comment
    }, {
        onSuccess: () => {
            isApproveModalVisible.value = false
            isSubmitting.value = false
            message.success(t('msg_action_success'))
        },
        onError: () => (isSubmitting.value = false)
    })
}

const cancelRequest = (id) => {
    router.delete(route('educational.student.leave.destroy', id), {
        onSuccess: () => message.success(t('msg_delete_success'))
    })
}

const viewDetail = (record) => {
    selectedRequest.value = record
    isDetailModalVisible.value = true
}

const reload = () => {
    router.get(route('educational.student.leave.index'), filters, { preserveState: true })
}

const handleAcademicYearChange = (val) => {
    requestForm.semester_id = null
    router.reload({
        data: { academic_year_id: val },
        only: ['semesters'],
        preserveState: true,
        preserveScroll: true
    })
}

const getStatusColor = (status) => {
    switch (status) {
        case 'pending': return 'orange'
        case 'approved': return 'green'
        case 'rejected': return 'red'
        case 'cancelled': return 'gray'
        default: return 'blue'
    }
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('student_leave_management') || 'Student Leave Management'">
        <PageHeader :title="t('student_leave') || 'Student Leave'">
            <template #extra>
                <a-button v-if="$page.props.auth?.user?.student" type="primary" @click="showRequestModal" class="flex items-center gap-1">
                    <PlusOutlined /> {{ t('request_leave') }}
                </a-button>
            </template>
        </PageHeader>

        <!-- FILTERS -->
        <a-card class="mb-4 border-0 shadow-sm" :body-style="{ padding: '16px' }">
            <div class="flex flex-wrap gap-3">
                <div class="flex flex-col gap-1">
                    <span class="text-[10px] text-gray-400 uppercase font-bold px-1">{{ t('status') }}</span>
                    <a-select v-model:value="filters.status" :placeholder="t('all_status')" style="width: 160px" @change="reload" allow-clear>
                        <a-select-option value="pending">{{ t('pending') }}</a-select-option>
                        <a-select-option value="approved">{{ t('approved') }}</a-select-option>
                        <a-select-option value="rejected">{{ t('rejected') }}</a-select-option>
                    </a-select>
                </div>
                <div v-if="!$page.props.auth?.user?.student" class="flex flex-col gap-1">
                    <span class="text-[10px] text-gray-400 uppercase font-bold px-1">{{ t('student') }}</span>
                    <a-select v-model:value="filters.student_id" :placeholder="t('select_student')" style="width: 220px" @change="reload" allow-clear show-search option-filter-prop="label">
                        <template #prefix><SearchOutlined class="text-gray-300" /></template>
                        <a-select-option v-for="s in students" :key="s.id" :value="s.id" :label="s.user_information?.full_name">
                            {{ s.user_information?.full_name }}
                        </a-select-option>
                    </a-select>
                </div>
            </div>
        </a-card>

        <a-card size="small" :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm border-0 rounded-4">
            <a-table 
                :dataSource="leaveRequests" 
                :columns="columns" 
                :pagination="{ pageSize: 12 }" 
                size="middle"
                bordered
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'student'">
                        <div class="flex items-center gap-2">
                            <a-avatar :src="record.student?.user_information?.avatar ? `/storage/${record.student.user_information.avatar}` : null" size="small" class="shadow-sm border">
                                <UserOutlined />
                            </a-avatar>
                            <span class="font-medium text-gray-700">{{ record.student?.user_information?.full_name }}</span>
                        </div>
                    </template>
                    <template v-else-if="column.key === 'dates'">
                        <div class="text-[11px] font-medium text-gray-600">
                            <div class="flex items-center gap-1 justify-center">
                                <span class="bg-blue-50 text-blue-600 px-1.5 py-0.5 rounded">{{ dayjs(record.start_date).format('DD MMM YYYY') }}</span>
                            </div>
                            <div class="flex items-center gap-1 justify-center mt-1">
                                <span class="bg-blue-50 text-blue-600 px-1.5 py-0.5 rounded">{{ dayjs(record.end_date).format('DD MMM YYYY') }}</span>
                            </div>
                        </div>
                    </template>
                    <template v-else-if="column.key === 'subject'">
                        <div v-if="record.subject" class="leading-tight">
                            <div class="font-bold text-xs">{{ record.subject?.name }}</div>
                            <div class="text-[10px] text-gray-400 mt-0.5 flex items-center gap-1">
                                <UserOutlined class="text-[9px]" /> {{ record.teacher?.user_information?.full_name_kh }}
                            </div>
                        </div>
                        <a-tag v-else class="m-0 border-none bg-gray-100 text-gray-500 font-bold text-[10px] uppercase">All Session</a-tag>
                    </template>
                    <template v-else-if="column.key === 'status'">
                        <a-tag :color="getStatusColor(record.status)" class="m-0 border-none font-bold px-3">
                            {{ t(record.status) }}
                        </a-tag>
                    </template>
                    <template v-else-if="column.key === 'approvals'">
                        <a-popover v-if="record.approvals.length > 0" placement="left">
                            <template #title>
                                <span class="text-xs font-bold">{{ t('approval_history') || 'Approval History' }}</span>
                            </template>
                            <template #content>
                                <div class="max-w-[250px] space-y-3">
                                    <div v-for="app in record.approvals" :key="app.id" class="border-b pb-2 last:border-0 border-gray-100">
                                        <div class="flex justify-between items-start mb-1">
                                            <span class="text-[11px] font-bold text-gray-700">{{ app.approver?.name }}</span>
                                            <a-tag :color="getStatusColor(app.status)" size="small" class="text-[9px] border-none font-bold m-0">{{ t(app.status) }}</a-tag>
                                        </div>
                                        <div v-if="app.comment" class="text-[10px] text-gray-500 italic mt-1 leading-tight">"{{ app.comment }}"</div>
                                        <div class="text-[9px] text-gray-300 mt-1">{{ dayjs(app.created_at).format('DD MMM YYYY, HH:mm') }}</div>
                                    </div>
                                </div>
                            </template>
                            <a-button type="link" size="small" class="p-0 h-auto flex items-center gap-1 text-[11px]">
                                <CheckCircleOutlined /> {{ record.approvals.length }} {{ t('actions') }}
                            </a-button>
                        </a-popover>
                        <span v-else class="text-gray-300">-</span>
                    </template>
                    <template v-else-if="column.key === 'action'">
                        <div class="flex gap-2 justify-center">
                            <BtnDelete v-if="$page.props.auth?.user?.student && record.status === 'pending'" @confirm="cancelRequest(record.id)" />
                            
                            <template v-if="!$page.props.auth?.user?.student && record.status === 'pending'">
                                <a-button type="primary" size="small" @click="openApproveModal(record, 'approved')" class="rounded-4">
                                    {{ t('approve') }}
                                </a-button>
                                <a-button danger size="small" @click="openApproveModal(record, 'rejected')" class="rounded-4">
                                    {{ t('reject') }}
                                </a-button>
                            </template>
                            
                            <BtnView @click="viewDetail(record)" />
                        </div>
                    </template>
                </template>
            </a-table>
        </a-card>

        <!-- REQUEST MODAL -->
        <a-modal v-model:open="isRequestModalVisible" :title="t('request_leave')" @ok="submitRequest" :confirmLoading="isSubmitting" width="550px" centered>
            <a-form layout="vertical" class="pt-4">
                <a-form-item :label="t('leave_type')" required>
                    <a-select v-model:value="requestForm.leave_type" class="rounded-4">
                        <a-select-option value="sick">{{ t('sick') }}</a-select-option>
                        <a-select-option value="personal">{{ t('personal') }}</a-select-option>
                        <a-select-option value="emergency">{{ t('emergency') }}</a-select-option>
                    </a-select>
                </a-form-item>
                
                <div class="grid grid-cols-2 gap-4">
                    <a-form-item :label="t('academic_year')">
                        <a-select v-model:value="requestForm.academic_year_id" class="w-full rounded-4" @change="handleAcademicYearChange" allow-clear show-search option-filter-prop="label">
                            <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id" :label="y.name">{{ y.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                    <a-form-item :label="t('semester')">
                        <a-select v-model:value="requestForm.semester_id" class="w-full rounded-4" allow-clear show-search option-filter-prop="label" :disabled="!requestForm.academic_year_id">
                            <a-select-option v-for="s in semesters" :key="s.id" :value="s.id" :label="s.name">{{ s.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                    <a-form-item :label="t('teacher')">
                        <a-select v-model:value="requestForm.teacher_id" class="w-full rounded-4" show-search option-filter-prop="label" allow-clear>
                            <a-select-option v-for="t in teachers" :key="t.id" :value="t.id" :label="t.user_information?.full_name_kh">
                                {{ t.user_information?.full_name_kh }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                    <a-form-item :label="t('subject')">
                        <a-select v-model:value="requestForm.subject_id" class="w-full rounded-4" show-search option-filter-prop="label" allow-clear>
                            <a-select-option v-for="s in subjects" :key="s.id" :value="s.id" :label="s.name">{{ s.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                    <a-form-item :label="t('start_date')" required>
                        <a-date-picker v-model:value="requestForm.start_date" class="w-full rounded-4" />
                    </a-form-item>
                    <a-form-item :label="t('end_date')" required>
                        <a-date-picker v-model:value="requestForm.end_date" class="w-full rounded-4" />
                    </a-form-item>
                </div>
                
                <a-form-item :label="t('reason')" required class="mb-0">
                    <a-textarea v-model:value="requestForm.reason" :rows="4" class="rounded-4" :placeholder="t('reason_placeholder') || 'Provide a detailed reason for leave...'" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- APPROVE MODAL -->
        <a-modal v-model:open="isApproveModalVisible" :title="actionType === 'approved' ? t('approve_request') : t('reject_request')" @ok="confirmApproval" :confirmLoading="isSubmitting" centered>
            <div class="p-4 bg-gray-50 rounded-4 border border-gray-100 mb-4 italic text-gray-500">
                "{{ selectedRequest?.reason }}"
            </div>
            <a-form-item :label="t('comment')" class="mb-0">
                <a-textarea v-model:value="approvalForm.comment" :rows="4" :placeholder="t('optional_comment') || 'Add an optional comment...'" class="rounded-4" />
            </a-form-item>
        </a-modal>

        <!-- DETAIL MODAL -->
        <a-modal v-model:open="isDetailModalVisible" :title="t('leave_detail')" :footer="null" centered>
            <div v-if="selectedRequest">
                <div class="flex items-center gap-4 mb-6 p-4 bg-gray-50 rounded-4 border border-gray-100">
                    <a-avatar :src="selectedRequest.student?.user_information?.avatar ? `/storage/${selectedRequest.student.user_information.avatar}` : null" :size="64" class="shadow-sm border">
                        <UserOutlined />
                    </a-avatar>
                    <div>
                        <div class="text-xl font-bold text-gray-800">{{ selectedRequest.student?.user_information?.full_name }}</div>
                        <div class="text-gray-400 font-medium">{{ selectedRequest.student?.code }}</div>
                        <a-tag :color="getStatusColor(selectedRequest.status)" class="mt-2 border-none font-bold px-3">
                            {{ t(selectedRequest.status) }}
                        </a-tag>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="p-3 bg-white border border-gray-100 rounded-4 shadow-sm">
                            <div class="text-xs text-gray-400 mb-1">{{ t('leave_type') }}</div>
                            <div class="font-bold capitalize">{{ selectedRequest.leave_type }}</div>
                        </div>
                        <div class="p-3 bg-white border border-gray-100 rounded-4 shadow-sm">
                            <div class="text-xs text-gray-400 mb-1">{{ t('duration') }}</div>
                            <div class="font-bold">{{ selectedRequest.total_days }} {{ t('days') }}</div>
                        </div>
                    </div>

                    <div class="p-4 bg-white border border-gray-100 rounded-4 shadow-sm">
                        <div class="text-xs text-gray-400 mb-1">{{ t('reason') }}</div>
                        <p class="text-gray-700 font-medium mb-0 leading-relaxed">{{ selectedRequest.reason }}</p>
                    </div>

                    <div v-if="selectedRequest.subject" class="p-3 bg-white border border-gray-100 rounded-4 shadow-sm">
                        <div class="text-xs text-gray-400 mb-1">{{ t('subject') }}</div>
                        <div class="font-bold">{{ selectedRequest.subject?.name }}</div>
                        <div class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                            <UserOutlined class="text-[10px]" /> {{ selectedRequest.teacher?.user_information?.full_name_kh }}
                        </div>
                    </div>
                </div>
            </div>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 {
    border-radius: 12px;
}
</style>







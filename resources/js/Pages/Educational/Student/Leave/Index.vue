<template>
    <AuthenticatedLayout :header-title="t('student_leave_management')">
        <div class="leave-container p-4">
            <a-page-header :title="t('student_leave')" :sub-title="t('manage_leave_requests')">
                <template #extra>
                    <div class="flex gap-2">
                        <a-button v-if="$page.props.auth.user.student" type="primary" @click="showRequestModal">
                            {{ t('request_leave') }}
                        </a-button>
                    </div>
                </template>
            </a-page-header>

            <!-- FILTERS -->
            <div class="mb-4 flex flex-wrap gap-2">
                <a-select v-model:value="filters.status" :placeholder="t('status')" style="width: 150px" @change="reload" allow-clear>
                    <a-select-option value="pending">{{ t('pending') }}</a-select-option>
                    <a-select-option value="approved">{{ t('approved') }}</a-select-option>
                    <a-select-option value="rejected">{{ t('rejected') }}</a-select-option>
                </a-select>
                 <a-select v-if="!$page.props.auth.user.student" v-model:value="filters.student_id" :placeholder="t('student')" style="width: 200px" @change="reload" allow-clear show-search option-filter-prop="label">
                    <a-select-option v-for="s in students" :key="s.id" :value="s.id" :label="s.user_information?.full_name_kh">
                        {{ s.user_information?.full_name_kh }}
                    </a-select-option>
                </a-select>
            </div>

            <div class="list-card" :style="{ background: token.colorBgContainer, padding: '20px', borderRadius: '12px', border: '1px solid ' + token.colorBorderSecondary }">
                <a-table :dataSource="leaveRequests" :columns="columns" :pagination="{ pageSize: 10 }" size="small">
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="flex items-center gap-2">
                                <a-avatar :src="record.student?.user_information?.avatar" size="small" />
                                <span>{{ record.student?.user_information?.full_name_kh }}</span>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'dates'">
                            <div class="text-xs">
                                <div>{{ dayjs(record.start_date).format('DD/MM/YYYY') }}</div>
                                <div class="text-gray-400">to</div>
                                <div>{{ dayjs(record.end_date).format('DD/MM/YYYY') }}</div>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'subject'">
                            <div v-if="record.subject" class="text-xs">
                                <div class="font-bold">{{ record.subject?.name }}</div>
                                <div class="text-gray-400">{{ record.teacher?.user_information?.full_name_kh }}</div>
                            </div>
                            <span v-else class="text-gray-400 italic">All Session</span>
                        </template>
                        <template v-else-if="column.key === 'status'">
                            <a-tag :color="getStatusColor(record.status)">{{ t(record.status) }}</a-tag>
                        </template>
                        <template v-else-if="column.key === 'approvals'">
                            <a-popover v-if="record.approvals.length > 0" title="History">
                                <template #content>
                                    <div v-for="app in record.approvals" :key="app.id" class="border-b pb-1 mb-1 last:border-0">
                                        <div class="text-xs font-bold">{{ app.approver?.name }}</div>
                                        <div class="text-xs text-gray-500">{{ app.comment }}</div>
                                        <a-tag :color="getStatusColor(app.status)" size="small" style="font-size: 10px">{{ app.status }}</a-tag>
                                    </div>
                                </template>
                                <a-badge count="!" v-if="record.approvals.length > 0">
                                     <a-button type="link" size="small">{{ record.approvals.length }} {{ t('actions') }}</a-button>
                                </a-badge>
                            </a-popover>
                            <span v-else class="text-gray-400">-</span>
                        </template>
                        <template v-else-if="column.key === 'action'">
                            <div class="flex gap-1">
                                <!-- Student Action: Cancel -->
                                <BtnDelete v-if="$page.props.auth.user.student && record.status === 'pending'" @confirm="cancelRequest(record.id)" />
                                
                                <!-- Teacher/Admin Action: Approve/Reject -->
                                <template v-if="!$page.props.auth.user.student && record.status === 'pending'">
                                    <a-button type="primary" size="small" @click="openApproveModal(record, 'approved')">
                                        {{ t('approve') }}
                                    </a-button>
                                    <a-button type="default" danger size="small" @click="openApproveModal(record, 'rejected')">
                                        {{ t('reject') }}
                                    </a-button>
                                </template>
                                
                                <BtnView @click="viewDetail(record)" />
                            </div>
                        </template>
                    </template>
                </a-table>
            </div>

            <!-- REQUEST MODAL -->
            <a-modal v-model:open="isRequestModalVisible" :title="t('request_leave')" @ok="submitRequest" :confirmLoading="isSubmitting" width="500px">
                <a-form layout="vertical">
                    <a-form-item :label="t('leave_type')" required>
                        <a-select v-model:value="requestForm.leave_type">
                            <a-select-option value="sick">{{ t('sick') }}</a-select-option>
                            <a-select-option value="personal">{{ t('personal') }}</a-select-option>
                            <a-select-option value="emergency">{{ t('emergency') }}</a-select-option>
                        </a-select>
                    </a-form-item>
                    <div class="grid grid-cols-2 gap-4">
                        <a-form-item :label="t('academic_year')">
                            <a-select v-model:value="requestForm.academic_year_id" style="width: 100%">
                                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                        <a-form-item :label="t('semester')">
                            <a-select v-model:value="requestForm.semester_id" style="width: 100%">
                                <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                        <a-form-item :label="t('teacher')">
                            <a-select v-model:value="requestForm.teacher_id" style="width: 100%" show-search option-filter-prop="label" allow-clear>
                                <a-select-option v-for="t in teachers" :key="t.id" :value="t.id" :label="t.user_information?.full_name_kh">
                                    {{ t.user_information?.full_name_kh }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                        <a-form-item :label="t('subject')">
                            <a-select v-model:value="requestForm.subject_id" style="width: 100%" show-search option-filter-prop="label" allow-clear>
                                <a-select-option v-for="s in subjects" :key="s.id" :value="s.id" :label="s.name">{{ s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                        <a-form-item :label="t('start_date')" required>
                            <a-date-picker v-model:value="requestForm.start_date" style="width: 100%" />
                        </a-form-item>
                        <a-form-item :label="t('end_date')" required>
                            <a-date-picker v-model:value="requestForm.end_date" style="width: 100%" />
                        </a-form-item>
                    </div>
                    <a-form-item :label="t('reason')" required>
                        <a-textarea v-model:value="requestForm.reason" :rows="4" />
                    </a-form-item>
                </a-form>
            </a-modal>

            <!-- APPROVE MODAL -->
            <a-modal v-model:open="isApproveModalVisible" :title="actionType === 'approved' ? t('approve_request') : t('reject_request')" @ok="confirmApproval" :confirmLoading="isSubmitting">
                <div class="mb-4 italic text-gray-500">
                    "{{ selectedRequest?.reason }}"
                </div>
                <a-form-item :label="t('comment')">
                    <a-textarea v-model:value="approvalForm.comment" :rows="3" :placeholder="t('optional')" />
                </a-form-item>
            </a-modal>

             <!-- DETAIL MODAL -->
            <a-modal v-model:open="isDetailModalVisible" :title="t('leave_detail')" :footer="null">
                <div v-if="selectedRequest" class="kh-content">
                    <div class="mb-4 p-4 rounded bg-gray-50">
                        <div class="font-bold mb-1">{{ t('reason') }}:</div>
                        <p>{{ selectedRequest.reason }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                         <div>
                            <div class="text-gray-400">{{ t('leave_type') }}</div>
                            <div class="font-bold capitalize">{{ selectedRequest.leave_type }}</div>
                        </div>
                        <div>
                            <div class="text-gray-400">{{ t('duration') }}</div>
                            <div class="font-bold">{{ selectedRequest.total_days }} {{ t('days') }}</div>
                        </div>
                    </div>
                </div>
            </a-modal>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message, Modal } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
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
    { title: t('student'), key: 'student' },
    { title: t('type'), dataIndex: 'leave_type', align: 'center' },
    { title: t('subject'), key: 'subject' },
    { title: t('dates'), key: 'dates', align: 'center' },
    { title: t('days'), dataIndex: 'total_days', align: 'center' },
    { title: t('status'), key: 'status', align: 'center' },
    { title: t('approvals'), key: 'approvals', align: 'center' },
    { title: t('action'), key: 'action', align: 'center' },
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
        onError: () => isSubmitting.value = false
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
        onError: () => isSubmitting.value = false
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

<style scoped>
.leave-container {
    max-width: 1200px;
    margin: 0 auto;
}
</style>

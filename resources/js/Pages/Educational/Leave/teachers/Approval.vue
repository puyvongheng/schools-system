<script setup>
import { ref, reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'
import {
    CheckCircleOutlined,
    CloseCircleOutlined,
    EyeOutlined,
    ClockCircleOutlined,
    UserOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    leaveRequests: Array,
    filters: Object
})

const filters = reactive({
    status: props.filters.status || 'all'
})

const pendingCount = computed(() => props.leaveRequests.filter(r => r.status === 'pending').length)

const isModalVisible = ref(false)
const isDetailModalVisible = ref(false)
const isSubmitting = ref(false)
const actionType = ref('approved')
const selectedRequest = ref(null)
const comment = ref('')

const columns = [
    { title: t('teacher'), key: 'teacher', fixed: 'left' },
    { title: t('type'), dataIndex: 'leave_type', align: 'center' },
    { title: t('dates'), key: 'dates', align: 'center' },
    { title: t('days'), dataIndex: 'total_days', align: 'center' },
    { title: t('status'), key: 'status', align: 'center' },
    { title: t('approver_and_comment'), key: 'approver' },
    { title: t('action'), key: 'action', align: 'center', fixed: 'right' },
]

const handleAction = (record, type) => {
    selectedRequest.value = record
    actionType.value = type
    comment.value = ''
    isModalVisible.value = true
}

const submitAction = () => {
    if (!comment.value && actionType.value === 'rejected') {
        return message.warning(t('msg_please_provide_comment_for_rejection') || 'Please provide a comment for rejection')
    }
    
    isSubmitting.value = true
    router.post(route('educational.teacher.leave.approve', selectedRequest.value.id), {
        status: actionType.value,
        comment: comment.value
    }, {
        onSuccess: () => {
            isModalVisible.value = false
            isSubmitting.value = false
            message.success(t('msg_action_success'))
        },
        onError: () => (isSubmitting.value = false)
    })
}

const viewDetail = (record) => {
    selectedRequest.value = record
    isDetailModalVisible.value = true
}

const reload = () => {
    router.get(route('educational.teacher.leave.approval'), { status: filters.status }, { preserveState: true })
}

const getStatusColor = (status) => {
    switch (status) {
        case 'pending': return 'orange'
        case 'approved': return 'green'
        case 'rejected': return 'red'
        default: return 'blue'
    }
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('teacher_leave_approval') || 'Teacher Leave Approval'">
        <PageHeader :title="t('teacher_leave_approval') || 'Teacher Leave Approval'">
            <template #extra>
                <a-badge :count="pendingCount" :offset="[5, 5]">
                    <a-tag color="orange" class="px-3 py-1 border-none font-bold">
                        <ClockCircleOutlined /> {{ t('pending') }}
                    </a-tag>
                </a-badge>
            </template>
        </PageHeader>

        <a-card class="mb-4 border-0 shadow-sm" :body-style="{ padding: '16px' }">
            <div class="flex items-center justify-between">
                <a-radio-group v-model:value="filters.status" @change="reload" button-style="solid">
                    <a-radio-button value="all">{{ t('all') }}</a-radio-button>
                    <a-radio-button value="pending">{{ t('pending') }}</a-radio-button>
                    <a-radio-button value="approved">{{ t('approved') }}</a-radio-button>
                    <a-radio-button value="rejected">{{ t('rejected') }}</a-radio-button>
                </a-radio-group>
            </div>
        </a-card>

        <a-table 
            :dataSource="leaveRequests" 
            :columns="columns" 
            :pagination="{ pageSize: 12 }"
            class="shadow-sm rounded-4 overflow-hidden"
            bordered
            size="small"
        >
            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'teacher'">
                    <div class="flex items-center gap-3">
                        <a-avatar :src="record.teacher?.user_information?.avatar ? `/storage/${record.teacher.user_information.avatar}` : null" size="large" class="shadow-sm border">
                            <UserOutlined />
                        </a-avatar>
                        <div class="flex flex-col leading-tight">
                            <span class="font-bold text-blue-600">{{ record.teacher?.user_information?.full_name_kh }}</span>
                            <small class="text-gray-400 text-[10px] uppercase">{{ record.teacher?.teacher_code }}</small>
                        </div>
                    </div>
                </template>

                <template v-else-if="column.key === 'dates'">
                    <div class="text-xs flex items-center gap-1 justify-center">
                        <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-medium">{{ dayjs(record.start_date).format('DD MMM YYYY') }}</span>
                        <span class="text-gray-300">→</span>
                        <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-medium">{{ dayjs(record.end_date).format('DD MMM YYYY') }}</span>
                    </div>
                </template>

                <template v-else-if="column.key === 'status'">
                    <a-tag :color="getStatusColor(record.status)" class="capitalize font-bold border-none px-3">
                        {{ t(record.status) }}
                    </a-tag>
                </template>

                <template v-else-if="column.key === 'approver'">
                    <div v-if="record.approvals && record.approvals.length > 0" class="flex flex-col gap-2">
                        <div v-for="app in record.approvals" :key="app.id" class="text-[11px] p-2 bg-gray-50 rounded-4 border border-gray-100">
                            <div class="flex items-center gap-1 font-bold text-gray-700">
                                <CheckCircleOutlined v-if="app.status === 'approved'" class="text-green-500" />
                                <CloseCircleOutlined v-else class="text-red-500" />
                                {{ app.approver?.name }}
                            </div>
                            <div v-if="app.comment" class="text-gray-500 italic mt-1 border-t border-gray-200 pt-1">
                                "{{ app.comment }}"
                            </div>
                        </div>
                    </div>
                    <span v-else class="text-gray-400 italic text-xs">{{ t('waiting_for_approval') || 'Waiting for approval' }}</span>
                </template>

                <template v-else-if="column.key === 'action'">
                    <div v-if="record.status === 'pending'" class="flex gap-2 justify-center">
                        <a-button type="primary" size="small" @click="handleAction(record, 'approved')" class="rounded-4">
                            {{ t('approve') }}
                        </a-button>
                        <a-button danger size="small" @click="handleAction(record, 'rejected')" class="rounded-4">
                            {{ t('reject') }}
                        </a-button>
                    </div>
                    <div v-else class="flex justify-center">
                        <a-button type="link" size="small" @click="viewDetail(record)" class="flex items-center gap-1">
                            <EyeOutlined /> {{ t('detail') }}
                        </a-button>
                    </div>
                </template>
            </template>
        </a-table>

        <!-- ACTION MODAL -->
        <a-modal 
            v-model:open="isModalVisible" 
            :title="actionType === 'approved' ? t('approve_request') : t('reject_request')" 
            @ok="submitAction" 
            :confirmLoading="isSubmitting"
            centered
        >
            <div v-if="selectedRequest" class="mb-4">
                <div class="flex items-center gap-3 mb-4 p-3 bg-blue-50 rounded-4 border border-blue-100">
                    <a-avatar :src="selectedRequest.teacher?.user_information?.avatar ? `/storage/${selectedRequest.teacher.user_information.avatar}` : null" size="large" class="shadow-sm border">
                        <UserOutlined />
                    </a-avatar>
                    <div>
                        <div class="font-bold text-blue-800">{{ selectedRequest.teacher?.user_information?.full_name_kh }}</div>
                        <div class="text-xs text-blue-600">{{ selectedRequest.teacher?.teacher_code }}</div>
                    </div>
                </div>

                <div class="p-4 bg-gray-50 rounded-4 border border-gray-100 mb-4">
                    <div class="text-[10px] text-gray-400 uppercase font-black mb-2 tracking-wider">{{ t('leave_details') || 'Leave Details' }}</div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <div class="text-xs text-gray-400">{{ t('type') }}</div>
                            <div class="font-bold">{{ selectedRequest.leave_type }}</div>
                        </div>
                        <div>
                            <div class="text-xs text-gray-400">{{ t('duration') }}</div>
                            <div class="font-bold">{{ selectedRequest.total_days }} {{ t('days') }}</div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-xs text-gray-400">{{ t('reason') }}</div>
                        <div class="text-sm font-medium">{{ selectedRequest.reason }}</div>
                    </div>
                </div>

                <a-form-item :label="t('comment')" class="mb-0">
                    <a-textarea v-model:value="comment" :rows="4" :placeholder="t('comment_placeholder') || 'Enter approval/rejection comment...'" class="rounded-4" />
                </a-form-item>
                
                <div v-if="actionType === 'approved'" class="mt-3 flex items-center gap-2 text-orange-500 text-xs italic bg-orange-50 p-2 rounded">
                    <ClockCircleOutlined /> {{ t('msg_leave_approved_notification') || 'Approving this will notify the teacher and students.' }}
                </div>
            </div>
        </a-modal>

        <!-- DETAIL MODAL -->
        <a-modal v-model:open="isDetailModalVisible" :title="t('leave_detail')" :footer="null" centered>
            <div v-if="selectedRequest">
                <div class="flex items-center gap-4 mb-6 p-4 bg-gray-50 rounded-4 border border-gray-100">
                    <a-avatar :src="selectedRequest.teacher?.user_information?.avatar ? `/storage/${selectedRequest.teacher.user_information.avatar}` : null" :size="64" class="shadow-sm border" />
                    <div>
                        <div class="text-xl font-bold text-gray-800">{{ selectedRequest.teacher?.user_information?.full_name_kh }}</div>
                        <div class="text-gray-400 font-medium">{{ selectedRequest.teacher?.teacher_code }}</div>
                        <a-tag :color="getStatusColor(selectedRequest.status)" class="mt-2 border-none font-bold px-3">
                            {{ t(selectedRequest.status) }}
                        </a-tag>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="p-3 bg-white border border-gray-100 rounded-4 shadow-sm">
                            <div class="text-xs text-gray-400 mb-1">{{ t('start_date') }}</div>
                            <div class="font-bold">{{ dayjs(selectedRequest.start_date).format('DD MMM YYYY') }}</div>
                        </div>
                        <div class="p-3 bg-white border border-gray-100 rounded-4 shadow-sm">
                            <div class="text-xs text-gray-400 mb-1">{{ t('end_date') }}</div>
                            <div class="font-bold">{{ dayjs(selectedRequest.end_date).format('DD MMM YYYY') }}</div>
                        </div>
                    </div>

                    <div class="p-4 bg-white border border-gray-100 rounded-4 shadow-sm">
                        <div class="text-xs text-gray-400 mb-1">{{ t('reason') }}</div>
                        <p class="text-gray-700 font-medium mb-0">{{ selectedRequest.reason }}</p>
                    </div>

                    <div v-if="selectedRequest.attachment" class="p-4 bg-white border border-gray-100 rounded-4 shadow-sm">
                        <div class="text-xs text-gray-400 mb-2">{{ t('attachment') }}</div>
                        <a :href="`/storage/${selectedRequest.attachment}`" target="_blank" class="flex items-center gap-2 text-blue-600 hover:text-blue-700 font-medium">
                            <EyeOutlined /> {{ t('view_attachment') || 'View Attachment' }}
                        </a>
                    </div>
                    
                    <div v-if="selectedRequest.approvals?.length" class="space-y-3">
                        <div class="text-xs text-gray-400 uppercase font-black tracking-wider">{{ t('approval_history') || 'Approval History' }}</div>
                        <div v-for="app in selectedRequest.approvals" :key="app.id" class="p-3 bg-gray-50 border border-gray-100 rounded-4">
                            <div class="flex justify-between items-start mb-2">
                                <div class="font-bold text-gray-700">{{ app.approver?.name }}</div>
                                <a-tag :color="getStatusColor(app.status)" size="small" class="border-none font-bold px-2">
                                    {{ t(app.status) }}
                                </a-tag>
                            </div>
                            <div v-if="app.comment" class="text-sm text-gray-500 italic">"{{ app.comment }}"</div>
                            <div class="text-[10px] text-gray-400 mt-2">{{ dayjs(app.created_at).format('DD MMM YYYY, HH:mm') }}</div>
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







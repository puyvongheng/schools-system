<template>
    <AuthenticatedLayout :header-title="t('teacher_leave_approval')">
            <a-page-header :title="t('teacher_leave_approval')" :sub-title="t('approve_or_reject_teacher_requests')">
                  <template #extra>
                    <div class="flex gap-2">
                        <a-badge :count="pendingCount" :offset="[5, 5]">
                           <a-tag color="orange" class="px-3 py-1">{{ t('pending') }}</a-tag>
                        </a-badge>
                    </div>
                </template>
            </a-page-header>

            <div class="mb-4">
                 <a-radio-group v-model:value="filters.status" @change="reload">
                    <a-radio-button value="all">{{ t('all') }}</a-radio-button>
                    <a-radio-button value="pending">{{ t('pending') }}</a-radio-button>
                    <a-radio-button value="approved">{{ t('approved') }}</a-radio-button>
                    <a-radio-button value="rejected">{{ t('rejected') }}</a-radio-button>
                </a-radio-group>
            </div>

                <a-table :dataSource="leaveRequests" :columns="columns" :pagination="{ pageSize: 12 }">
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'teacher'">
                            <div class="flex items-center gap-2 font-bold text-blue-600">
                                <a-avatar :src="record.teacher?.user_information?.avatar" size="default" />
                                <span>{{ record.teacher?.user_information?.full_name_kh }}</span>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'dates'">
                            <div class="text-xs">
                                <span class="bg-blue-50 px-2 py-1 rounded">{{ dayjs(record.start_date).format('DD MMM YYYY') }}</span>
                                <span class="mx-1">→</span>
                                <span class="bg-blue-50 px-2 py-1 rounded">{{ dayjs(record.end_date).format('DD MMM YYYY') }}</span>
                            </div>
                        </template>
                         <template v-else-if="column.key === 'status'">
                            <a-tag :color="getStatusColor(record.status)" class="capitalize">{{ t(record.status) }}</a-tag>
                        </template>
                         <template v-else-if="column.key === 'approver'">
                            <div v-if="record.approvals && record.approvals.length > 0">
                                <div v-for="app in record.approvals" :key="app.id" class="text-xs border-b pb-1 last:border-0 border-gray-100 mt-1">
                                     <div class="font-bold">{{ app.approver?.name }}</div>
                                     <div class="text-gray-400 italic">"{{ app.comment }}"</div>
                                </div>
                            </div>
                            <span v-else class="text-gray-400 italic text-xs">{{ t('waiting_for_approval') }}</span>
                        </template>
                        <template v-else-if="column.key === 'action'">
                            <div v-if="record.status === 'pending'" class="flex gap-1 justify-center">
                                <a-button type="primary" size="small" @click="handleAction(record, 'approved')">
                                    {{ t('approve') }}
                                </a-button>
                                <a-button type="default" danger size="small" @click="handleAction(record, 'rejected')">
                                    {{ t('reject') }}
                                </a-button>
                            </div>
                            <div v-else class="flex justify-center">
                                <a-button type="link" size="small" @click="viewDetail(record)">{{ t('detail') }}</a-button>
                            </div>
                        </template>
                    </template>
                </a-table>

            <!-- ACTION MODAL -->
            <a-modal v-model:open="isModalVisible" :title="actionType === 'approved' ? t('approve_request') : t('reject_request')" @ok="submitAction" :confirmLoading="isSubmitting">
                 <div class="p-4 bg-gray-50 rounded mb-4 kh-content">
                     <div class="text-xs text-gray-400 uppercase font-black mb-2">{{ t('reason_from_teacher') }}</div>
                      <div class="text-sm font-medium">{{ selectedRequest?.reason }}</div>
                      <div class="mt-2 text-xs text-gray-400">
                          {{ t('duration') }}: {{ selectedRequest?.total_days }} {{ t('days') }}
                      </div>
                 </div>
                 <a-form-item :label="t('comment')" :rules="[{ required: actionType === 'rejected' }]">
                    <a-textarea v-model:value="comment" :rows="4" :placeholder="t('comment_placeholder')" />
                 </a-form-item>
                 <div v-if="actionType === 'approved'" class="text-orange-500 text-xs italic">
                     ⚠️ {{ t('msg_teacher_leave_approved') }}
                 </div>
            </a-modal>

             <!-- DETAIL MODAL -->
            <a-modal v-model:open="isDetailModalVisible" :title="t('leave_detail')" :footer="null">
                <div v-if="selectedRequest" class="kh-content">
                     <div class="flex items-center gap-3 mb-4 p-4 border rounded border-gray-100">
                          <a-avatar :src="selectedRequest.teacher?.user_information?.avatar" :size="64" />
                          <div>
                              <div class="text-lg font-bold">{{ selectedRequest.teacher?.user_information?.full_name_kh }}</div>
                              <div class="text-gray-400">{{ selectedRequest.teacher?.teacher_code }}</div>
                          </div>
                     </div>
                    <div class="mb-4 p-4 rounded bg-gray-50">
                        <div class="font-bold mb-1">{{ t('reason') }}:</div>
                        <p>{{ selectedRequest.reason }}</p>
                    </div>
                </div>
            </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'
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
    { title: t('teacher'), key: 'teacher' },
    { title: t('type'), dataIndex: 'leave_type', align: 'center', width: 100 },
    { title: t('dates'), key: 'dates', align: 'center', width: 250 },
    { title: t('days'), dataIndex: 'total_days', align: 'center', width: 80 },
    { title: t('status'), key: 'status', align: 'center', width: 100 },
    { title: t('approver_and_comment'), key: 'approver' },
    { title: t('action'), key: 'action', align: 'center', width: 150 },
]

const handleAction = (record, type) => {
    selectedRequest.value = record
    actionType.value = type
    comment.value = ''
    isModalVisible.value = true
}

const submitAction = () => {
    if (!comment.value && actionType.value === 'rejected') {
        return message.warning(t('msg_please_provide_comment_for_rejection'))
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
        onError: () => isSubmitting.value = false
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

<style scoped>
.approval-container {
    max-width: 1300px;
    margin: 0 auto;
}
.kh-content {
    font-family: 'Kantumruy Pro', sans-serif;
}
</style>

<template>
    <AuthenticatedLayout :header-title="t('teacher_leave_management')">
            <a-page-header :title="t('teacher_leave')" :sub-title="t('manage_leave_requests')">
                <template #extra>
                    <div class="flex gap-2">
                        <a-button type="primary" @click="showRequestModal">
                            {{ t('request_leave') }}
                        </a-button>
                    </div>
                </template>
            </a-page-header>

            <!-- FILTERS -->
            <div class="mb-4">
                 <a-radio-group v-model:value="filters.status" @change="reload">
                    <a-radio-button value="all">{{ t('all') }}</a-radio-button>
                    <a-radio-button value="pending">{{ t('pending') }}</a-radio-button>
                    <a-radio-button value="approved">{{ t('approved') }}</a-radio-button>
                    <a-radio-button value="rejected">{{ t('rejected') }}</a-radio-button>
                </a-radio-group>
            </div>

                <a-table :dataSource="leaveRequests" :columns="columns" :pagination="{ pageSize: 10 }">
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'dates'">
                            <div class="text-xs">
                                <span class="bg-blue-50 px-2 py-1 rounded">{{ dayjs(record.start_date).format('DD/MM/YYYY') }}</span>
                                <span class="mx-1">→</span>
                                <span class="bg-blue-50 px-2 py-1 rounded">{{ dayjs(record.end_date).format('DD/MM/YYYY') }}</span>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'status'">
                            <a-tag :color="getStatusColor(record.status)">{{ t(record.status) }}</a-tag>
                        </template>
                        <template v-else-if="column.key === 'approver'">
                            <div v-if="record.approvals && record.approvals.length > 0">
                                <div v-for="app in record.approvals" :key="app.id" class="text-xs">
                                     <div class="font-bold">{{ app.approver?.name }}</div>
                                     <div class="text-gray-400 italic">"{{ app.comment }}"</div>
                                </div>
                            </div>
                            <span v-else class="text-gray-400 italic">-</span>
                        </template>
                        <template v-else-if="column.key === 'action'">
                            <div class="flex gap-1 justify-center">
                                <a-button v-if="record.status === 'pending'" type="text" danger size="small" @click="cancelRequest(record.id)">
                                    {{ t('cancel') }}
                                </a-button>
                                <a-button type="text" size="small" @click="viewDetail(record)">
                                    {{ t('detail') }}
                                </a-button>
                            </div>
                        </template>
                    </template>
                </a-table>

            <!-- REQUEST MODAL -->
            <a-modal v-model:open="isRequestModalVisible" :title="t('request_leave')" @ok="submitRequest" :confirmLoading="isSubmitting">
                <a-form layout="vertical">
                    <a-form-item :label="t('leave_type')" required>
                        <a-select v-model:value="requestForm.leave_type">
                            <a-select-option value="sick">{{ t('sick') }}</a-select-option>
                            <a-select-option value="personal">{{ t('personal') }}</a-select-option>
                            <a-select-option value="emergency">{{ t('emergency') }}</a-select-option>
                        </a-select>
                    </a-form-item>
                    <div class="grid grid-cols-2 gap-4">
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
                    <a-form-item :label="t('attachment')">
                         <a-upload v-model:file-list="fileList" :before-upload="() => false">
                            <a-button>
                                <upload-outlined />
                                {{ t('select_file') }}
                            </a-button>
                        </a-upload>
                    </a-form-item>
                </a-form>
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
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message, Modal } from 'ant-design-vue'
import { UploadOutlined } from '@ant-design/icons-vue'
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

const isRequestModalVisible = ref(false)
const isDetailModalVisible = ref(false)
const isSubmitting = ref(false)
const selectedRequest = ref(null)
const fileList = ref([])

const requestForm = reactive({
    leave_type: 'personal',
    start_date: null,
    end_date: null,
    reason: '',
})

const columns = [
    { title: t('type'), dataIndex: 'leave_type', align: 'center', width: 120 },
    { title: t('dates'), key: 'dates', align: 'center', width: 220 },
    { title: t('days'), dataIndex: 'total_days', align: 'center', width: 80 },
    { title: t('status'), key: 'status', align: 'center', width: 120 },
    { title: t('approver_and_comment'), key: 'approver' },
    { title: t('action'), key: 'action', align: 'center', width: 150 },
]

const showRequestModal = () => {
    isRequestModalVisible.value = true
}

const submitRequest = () => {
    if (!requestForm.start_date || !requestForm.end_date || !requestForm.reason) {
        return message.warning(t('please_fill_all_required_fields'))
    }

    isSubmitting.value = true
    const formData = new FormData()
    formData.append('leave_type', requestForm.leave_type)
    formData.append('start_date', dayjs(requestForm.start_date).format('YYYY-MM-DD'))
    formData.append('end_date', dayjs(requestForm.end_date).format('YYYY-MM-DD'))
    formData.append('reason', requestForm.reason)
    
    if (fileList.value.length > 0) {
        formData.append('attachment', fileList.value[0].originFileObj)
    }

    router.post(route('educational.teacher.leave.store'), formData, {
        onSuccess: () => {
            isRequestModalVisible.value = false
            isSubmitting.value = false
            message.success(t('msg_create_success'))
            Object.assign(requestForm, { reason: '', start_date: null, end_date: null })
            fileList.value = []
        },
        onError: () => isSubmitting.value = false
    })
}

const cancelRequest = (id) => {
    Modal.confirm({
        title: t('confirm_delete'),
        onOk: () => {
            router.delete(route('educational.teacher.leave.destroy', id), {
                onSuccess: () => message.success(t('msg_delete_success'))
            })
        }
    })
}

const viewDetail = (record) => {
    selectedRequest.value = record
    isDetailModalVisible.value = true
}

const reload = () => {
    router.get(route('educational.teacher.leave.index'), { status: filters.status }, { preserveState: true })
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
.leave-container {
    max-width: 1200px;
    margin: 0 auto;
}
.kh-content {
    font-family: 'Kantumruy Pro', sans-serif;
}
</style>

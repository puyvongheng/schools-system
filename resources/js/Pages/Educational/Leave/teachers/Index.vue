<script setup>
import { ref, reactive, h } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message, Modal } from 'ant-design-vue'
import { 
    PlusOutlined, 
    UploadOutlined, 
    CalendarOutlined, 
    ClockCircleOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    EyeOutlined,
    DeleteOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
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
    { title: t('type'), dataIndex: 'leave_type', align: 'center' },
    { title: t('dates'), key: 'dates', align: 'center' },
    { title: t('days'), dataIndex: 'total_days', align: 'center' },
    { title: t('status'), key: 'status', align: 'center' },
    { title: t('approver_and_comment'), key: 'approver' },
    { title: t('action'), key: 'action', align: 'center', fixed: 'right' },
]

const showRequestModal = () => {
    isRequestModalVisible.value = true
}

const submitRequest = () => {
    if (!requestForm.start_date || !requestForm.end_date || !requestForm.reason) {
        return message.warning(t('please_fill_all_required_fields') || 'Please fill all required fields')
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
        onError: () => (isSubmitting.value = false)
    })
}

const cancelRequest = (id) => {
    Modal.confirm({
        title: t('confirm_delete'),
        icon: h(DeleteOutlined, { class: 'text-red-500' }),
        centered: true,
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

<template>
    <AuthenticatedLayout :header-title="t('teacher_leave_management') || 'Teacher Leave Management'">
        <PageHeader :title="t('teacher_leave') || 'Teacher Leave'">
            <template #extra>
                <a-button type="primary" @click="showRequestModal" class="flex items-center gap-1">
                    <PlusOutlined /> {{ t('request_leave') }}
                </a-button>
            </template>
        </PageHeader>

        <!-- FILTERS -->
        <a-card class="mb-4 border-0 shadow-sm" :body-style="{ padding: '16px' }">
            <a-radio-group v-model:value="filters.status" @change="reload" button-style="solid">
                <a-radio-button value="all">{{ t('all') }}</a-radio-button>
                <a-radio-button value="pending">{{ t('pending') }}</a-radio-button>
                <a-radio-button value="approved">{{ t('approved') }}</a-radio-button>
                <a-radio-button value="rejected">{{ t('rejected') }}</a-radio-button>
            </a-radio-group>
        </a-card>

        
            <a-table 
                :dataSource="leaveRequests" 
                :columns="columns" 
                :pagination="{ pageSize: 12 }"
                size="middle"
                bordered
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'dates'">
                        <div class="text-[11px] font-medium text-gray-600">
                            <div class="flex items-center gap-1 justify-center">
                                <span class="bg-blue-50 text-blue-600 px-1.5 py-0.5 rounded">{{ dayjs(record.start_date).format('DD MMM YYYY') }}</span>
                                <span class="text-gray-300">→</span>
                                <span class="bg-blue-50 text-blue-600 px-1.5 py-0.5 rounded">{{ dayjs(record.end_date).format('DD MMM YYYY') }}</span>
                            </div>
                        </div>
                    </template>
                    <template v-else-if="column.key === 'status'">
                        <a-tag :color="getStatusColor(record.status)" class="m-0 border-none font-bold px-3">
                            {{ t(record.status) }}
                        </a-tag>
                    </template>
                    <template v-else-if="column.key === 'approver'">
                        <div v-if="record.approvals && record.approvals.length > 0" class="flex flex-col gap-1">
                            <div v-for="app in record.approvals" :key="app.id" class="text-[11px] p-2 bg-gray-50 rounded-4 border border-gray-100">
                                <div class="font-bold text-gray-700 flex items-center gap-1">
                                    <CheckCircleOutlined v-if="app.status === 'approved'" class="text-green-500" />
                                    <CloseCircleOutlined v-else class="text-red-500" />
                                    {{ app.approver?.name }}
                                </div>
                                <div v-if="app.comment" class="text-gray-500 italic mt-1 border-t border-gray-100 pt-1">"{{ app.comment }}"</div>
                            </div>
                        </div>
                        <span v-else class="text-gray-300 italic text-xs">-</span>
                    </template>
                    <template v-else-if="column.key === 'action'">
                        <div class="flex gap-2 justify-center">
                            <a-button v-if="record.status === 'pending'" danger size="small" @click="cancelRequest(record.id)" class="rounded-4">
                                {{ t('cancel') }}
                            </a-button>
                            <a-button type="link" size="small" @click="viewDetail(record)" class="flex items-center gap-1">
                                <EyeOutlined /> {{ t('detail') }}
                            </a-button>
                        </div>
                    </template>
                </template>
            </a-table>

        <!-- REQUEST MODAL -->
        <a-modal v-model:open="isRequestModalVisible" :title="t('request_leave')" @ok="submitRequest" :confirmLoading="isSubmitting" width="500px" centered>
            <a-form layout="vertical" class="pt-4">
                <a-form-item :label="t('leave_type')" required>
                    <a-select v-model:value="requestForm.leave_type" class="rounded-4">
                        <a-select-option value="sick">{{ t('sick') }}</a-select-option>
                        <a-select-option value="personal">{{ t('personal') }}</a-select-option>
                        <a-select-option value="emergency">{{ t('emergency') }}</a-select-option>
                    </a-select>
                </a-form-item>
                <div class="grid grid-cols-2 gap-4">
                    <a-form-item :label="t('start_date')" required>
                        <a-date-picker v-model:value="requestForm.start_date" class="w-full rounded-4" />
                    </a-form-item>
                    <a-form-item :label="t('end_date')" required>
                        <a-date-picker v-model:value="requestForm.end_date" class="w-full rounded-4" />
                    </a-form-item>
                </div>
                <a-form-item :label="t('reason')" required>
                    <a-textarea v-model:value="requestForm.reason" :rows="4" class="rounded-4" :placeholder="t('reason_placeholder') || 'Provide a detailed reason...'" />
                </a-form-item>
                <a-form-item :label="t('attachment')" class="mb-0">
                     <a-upload v-model:file-list="fileList" :before-upload="() => false" :max-count="1">
                        <a-button class="rounded-4 flex items-center gap-1">
                            <UploadOutlined /> {{ t('select_file') }}
                        </a-button>
                    </a-upload>
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- DETAIL MODAL -->
        <a-modal v-model:open="isDetailModalVisible" :title="t('leave_detail')" :footer="null" centered>
            <div v-if="selectedRequest">
                <div class="p-4 bg-gray-50 rounded-4 border border-gray-100 mb-4">
                    <div class="text-xs text-gray-400 mb-1 font-bold uppercase tracking-wider">{{ t('reason') }}:</div>
                    <p class="text-gray-700 font-medium leading-relaxed">{{ selectedRequest.reason }}</p>
                </div>
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div class="p-3 bg-white border border-gray-100 rounded-4 shadow-sm">
                        <div class="text-xs text-gray-400 mb-1">{{ t('leave_type') }}</div>
                        <div class="font-bold capitalize">{{ selectedRequest.leave_type }}</div>
                    </div>
                    <div class="p-3 bg-white border border-gray-100 rounded-4 shadow-sm">
                        <div class="text-xs text-gray-400 mb-1">{{ t('duration') }}</div>
                        <div class="font-bold">{{ selectedRequest.total_days }} {{ t('days') }}</div>
                    </div>
                </div>
                
                <div v-if="selectedRequest.attachment" class="p-3 bg-white border border-gray-100 rounded-4 shadow-sm mb-4">
                    <div class="text-xs text-gray-400 mb-1">{{ t('attachment') }}</div>
                    <a :href="`/storage/${selectedRequest.attachment}`" target="_blank" class="flex items-center gap-1 text-blue-600 hover:text-blue-700 font-medium">
                        <EyeOutlined /> {{ t('view_attachment') || 'View Attachment' }}
                    </a>
                </div>

                <div v-if="selectedRequest.approvals?.length" class="space-y-3">
                    <div class="text-[10px] text-gray-400 font-black uppercase tracking-wider">{{ t('approval_history') || 'Approval History' }}</div>
                    <div v-for="app in selectedRequest.approvals" :key="app.id" class="p-3 bg-gray-50 border border-gray-100 rounded-4">
                        <div class="flex justify-between items-start">
                            <div class="font-bold text-gray-700">{{ app.approver?.name }}</div>
                            <a-tag :color="getStatusColor(app.status)" size="small" class="border-none font-bold m-0 px-2">{{ t(app.status) }}</a-tag>
                        </div>
                        <div v-if="app.comment" class="text-sm text-gray-500 italic mt-1 leading-tight">"{{ app.comment }}"</div>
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







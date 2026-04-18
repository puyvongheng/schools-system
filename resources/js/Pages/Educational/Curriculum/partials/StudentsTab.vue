<template>
    <div>
        <div style="display: flex; justify-content: flex-end; margin-bottom: 16px;">
            <a-button type="primary" size="middle" @click="openBatchModal" style="border-radius: 8px; box-shadow: 0 4px 10px rgba(24, 144, 255, 0.25);">
                <template #icon><UsergroupAddOutlined /></template>
                {{ t('batch_enrollment') }}
            </a-button>
        </div>

        <a-table 
            :data-source="students" 
            :columns="columns" 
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
    </div>
</template>

<script setup>
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { Link, router } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { UsergroupAddOutlined, UserOutlined } from '@ant-design/icons-vue'

const { t } = useI18n()
const props = defineProps({
    curriculum: { type: Object, required: true },
    students: { type: Array, default: () => [] }
})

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

const columns = [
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

</script>

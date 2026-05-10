<template>
    <a-card :bordered="false" class="batch-enrollment-card">
        <template #title>
            <div class="flex items-center gap-2">
                <TeamOutlined style="color: #1890ff; font-size: 20px" />
                <span class="font-bold text-lg">Batch Enrollment (បញ្ចូលសិស្សជាក្រុម)</span>
            </div>
        </template>

        <div class="mb-6 bg-gray-50 p-4 rounded-xl border border-gray-100">
            <h4 class="mb-3 text-gray-600 font-medium">1. Select Destination Class</h4>
            <a-select 
                v-model:value="selectedCurriculumId"
                style="width: 100%; max-width: 500px;"
                placeholder="ជ្រើសរើសថ្នាក់ (Select Curriculum)"
                show-search
                option-filter-prop="label"
                size="large"
                @change="fetchEligibleStudents"
            >
                <a-select-option v-for="curr in curriculums" :key="curr.id" :value="curr.id" :label="curr.name">
                    <div class="flex flex-col">
                        <span class="font-bold">{{ curr.name }}</span>
                        <span class="text-xs text-gray-400">
                            Year {{ curr.year_level }} | Enrolled: {{ curr.enrollments_count || 0 }}/{{ curr.max_students || 'No Limit' }}
                        </span>
                    </div>
                </a-select-option>
            </a-select>
        </div>

        <div v-if="loading" class="flex justify-center py-10">
            <a-spin />
        </div>

        <div v-else-if="selectedCurriculumId && eligibleStudents.length === 0" class="py-10 text-center">
            <a-empty description="មិនមានសិស្សដែលទាន់បង់លុយ និងទំនេរក្នុងថ្នាក់នេះទេ" />
        </div>

        <div v-else-if="selectedCurriculumId && eligibleStudents.length > 0">
            <div class="flex justify-between items-center mb-4">
                <h4 class="text-gray-600 font-medium">2. Select Students to Enroll</h4>
                <div class="text-sm">
                    Selected: <span class="font-bold text-blue-600">{{ selectedStudentIds.length }}</span> / {{ eligibleStudents.length }}
                </div>
            </div>

            <a-table 
                :row-selection="{ selectedRowKeys: selectedStudentIds, onChange: onSelectChange }"
                :columns="columns" 
                :data-source="eligibleStudents" 
                :pagination="false"
                row-key="student_id"
                size="small"
                class="mb-6 shadow-sm border border-gray-100 rounded-lg overflow-hidden"
            >
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'student'">
                        <div class="flex items-center gap-3">
                            <a-avatar :src="record.avatar" :style="{ backgroundColor: '#e6f7ff', color: '#1890ff' }">
                                {{ record.name.charAt(0) }}
                            </a-avatar>
                            <div>
                                <div class="font-semibold text-gray-800">{{ record.name }}</div>
                                <div class="text-xs text-gray-500">{{ record.code }}</div>
                            </div>
                        </div>
                    </template>
                    <template v-if="column.key === 'status'">
                        <a-tag :color="record.status === 'completed' || record.status === 'paid' ? 'success' : 'processing'">
                            {{ record.status.toUpperCase() }}
                        </a-tag>
                    </template>
                    <template v-if="column.key === 'balance'">
                        <span :class="record.balance > 0 ? 'text-red-500 font-medium' : 'text-green-600'">
                            ${{ record.balance }}
                        </span>
                    </template>
                </template>
            </a-table>

            <div class="flex justify-end border-t pt-4 border-gray-100">
                <a-button 
                    type="primary" 
                    size="large" 
                    @click="submitEnrollment" 
                    :loading="submitting"
                    :disabled="selectedStudentIds.length === 0"
                    class="min-w-[150px] shadow-md shadow-blue-200"
                >
                    <CheckCircleOutlined /> អនុម័តចូលថ្នាក់ (Enroll Selected)
                </a-button>
            </div>
        </div>
    </a-card>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { TeamOutlined, CheckCircleOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    curriculums: {
        type: Array,
        default: () => []
    }
})

const selectedCurriculumId = ref(null)
const eligibleStudents = ref([])
const selectedStudentIds = ref([])
const loading = ref(false)
const submitting = ref(false)

const columns = [
    { title: 'Student', key: 'student' },
    { title: 'Payment Status', key: 'status', align: 'center' },
    { title: 'Remaining Balance', key: 'balance', align: 'right' },
]

const fetchEligibleStudents = async (currId) => {
    if (!currId) {
        eligibleStudents.value = []
        return
    }
    
    loading.value = true
    selectedStudentIds.value = [] // Reset selection
    
    try {
        const response = await axios.get(`/educational/batch-enrollment/eligible/${currId}`)
        if (response.data.success) {
            eligibleStudents.value = response.data.data
        }
    } catch (error) {
        message.error('បរាជ័យក្នុងការទាញទិន្នន័យសិស្ស')
        console.error(error)
    } finally {
        loading.value = false
    }
}

const onSelectChange = (selectedKeys) => {
    selectedStudentIds.value = selectedKeys
}

const submitEnrollment = async () => {
    if (selectedStudentIds.value.length === 0) return

    submitting.value = true
    try {
        const response = await axios.post('/educational/batch-enrollment/store', {
            curriculum_id: selectedCurriculumId.value,
            student_ids: selectedStudentIds.value
        })

        if (response.data.success) {
            message.success(response.data.message)
            // Refresh the list after successful enrollment
            fetchEligibleStudents(selectedCurriculumId.value)
        }
    } catch (error) {
        const errorMsg = error.response?.data?.message || 'មានបញ្ហាក្នុងការបញ្ចូលថ្នាក់'
        message.error(errorMsg)
    } finally {
        submitting.value = false
    }
}
</script>

<style scoped>
.batch-enrollment-card {
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.03);
}
</style>







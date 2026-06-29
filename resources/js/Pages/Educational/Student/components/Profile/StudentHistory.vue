<template>
        <!-- Error State -->
        <a-result v-if="error" status="500" title="មានបញ្ហា" :sub-title="error">
            <template #extra>
                <a-button type="primary" @click="fetchHistory">Retry</a-button>
            </template>
        </a-result>

        <div v-else-if="student" class="space-y-6 animation-slide-up">
            <!-- Header Section with Add Button -->
            <div class="flex justify-between items-center mb-2 px-1">
                <h3 class="text-lg font-black text-slate-800 m-0"></h3>
                <a-button type="primary" class="bg-indigo-600 border-none hover:bg-indigo-500 rounded-lg flex items-center gap-1.5 px-4" @click="enrollModalVisible = true">
                    <PlusOutlined /> ចុះឈ្មោះចូលរៀនជាក្រុម (Bulk Class Assignment)
                </a-button>
            </div>

            <!-- Body Sections -->
            <RegisterTable 
                :enrollments="student.enrollments" 
                @delete="deleteEnrollment"
                @refresh="fetchHistory" 
            />
         
            <!-- Bulk Enrollment Modal for 1 Student -->
            <BulkEnrollmentModal
                v-model:open="enrollModalVisible"
                :student-ids="[student.id]"
                :dropdowns="dropdowns"
                @success="fetchHistory"
            />
        </div>

        <div v-else class="flex justify-center items-center h-[50vh]">
            <a-spin size="large" />
        </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import { PlusOutlined } from '@ant-design/icons-vue'
import RegisterTable from '../Registration/RegisterTable.vue'
import BulkEnrollmentModal from '../Bulk/BulkEnrollmentModal.vue'

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    id: { type: [String, Number], required: true }
})

// --- State ---
const student = ref(null)
const error = ref(null)
const enrollModalVisible = ref(false)
const dropdowns = ref({
    academic_years: [],
    major_degree_levels: [],
    semesters: [],
    generations: [],
    shifts: []
})

// --- Actions ---
const fetchHistory = async () => {
    try {
        const res = await axios.get(`/students/${props.id}/history-log`)
        student.value = res.data.student
    } catch (err) {
        error.value = err.response?.data?.message || 'មានបញ្ហាក្នុងការទាញប្រវត្តិសិស្ស'
    }
}

const fetchDropdowns = async () => {
    try {
        const res = await axios.get('/educational/api/registration-dependencies')
        dropdowns.value = res.data
    } catch (err) {
        console.error('Failed to load dropdown options:', err)
    }
}

const deleteEnrollment = async (id) => {
    try {
        await axios.delete(`/student_enrollments/${id}`)
        message.success('បានលុបការចុះឈ្មោះចូលរៀនជោគជ័យ ✅')
        fetchHistory()
    } catch (err) {
        message.error(err.response?.data?.message || 'មិនអាចលុបបានទេ')
    }
}

onMounted(() => {
    fetchHistory()
    fetchDropdowns()
})
</script>

<style scoped>
.animation-slide-up {
    animation: slideUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) forwards;
}
@keyframes slideUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
:deep(.ant-card) {
    border-radius: 32px !important;
}
</style>

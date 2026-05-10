<template>
        <!-- Error State -->
        <a-result v-if="error" status="500" title="មានបញ្ហា" :sub-title="error">
            <template #extra>
                <a-button type="primary" @click="fetchHistory">Retry</a-button>
            </template>
        </a-result>

        <div v-else-if="student" class="space-y-10 animation-slide-up">
            <!-- Body Sections -->
              <RegisterTable 
                        :enrollments="student.enrollments" 
                        @refresh="fetchHistory" 
                        @pay="id => openPayModal(id, 'enrollment')"
                    />
         
        </div>

        <div v-else class="flex justify-center items-center h-[50vh]">
            <a-spin size="large" />
        </div>

        <!-- Modals -->
        <PaymentModal 
            v-model:open="payModalVisible" 
            :id="selectedEnrollmentId" 
            :type="paymentType"
            @success="fetchHistory" 
        />
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import RegisterTable from '../Registration/RegisterTable.vue'
import PaymentModal from '../Payment/PaymentModal.vue'

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    id: { type: [String, Number], required: true }
})

// --- State ---
const student = ref(null)
const error = ref(null)
const payModalVisible = ref(false)
const enrollModalVisible = ref(false)
const selectedEnrollmentId = ref(null)
const selectedEnrollment = ref(null)
const paymentType = ref('enrollment')

// --- Actions ---
const fetchHistory = async () => {
    try {
        const res = await axios.get(`/students/${props.id}/history-log`)
        student.value = res.data.student
    } catch (err) {
        error.value = err.response?.data?.message || 'មានបញ្ហាក្នុងការទាញប្រវត្តិសិស្ស'
    }
}

const openEnrollModal = (enrollment) => {
    selectedEnrollment.value = enrollment
    enrollModalVisible.value = true
}

const openPayModal = (enrollmentId, type = 'enrollment') => {
    selectedEnrollmentId.value = enrollmentId
    paymentType.value = type
    payModalVisible.value = true
}

onMounted(fetchHistory)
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







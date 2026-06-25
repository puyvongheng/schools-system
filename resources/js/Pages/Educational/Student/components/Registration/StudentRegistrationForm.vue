<template>
    <a-card :bordered="false" class="registration-financial-card">
        <template #title>
            <div class="flex items-center gap-2">
                <BankOutlined style="color: #1890ff; font-size: 20px" />
                <span class="font-bold text-lg">ការចុះឈ្មោះសិក្សា (Student Registration)</span>
            </div>
        </template>

        <!-- STEP 1: Registration Form -->
        <RegistrationFormStep 
            v-model="regForm"
            :academic-years="academicYears"
            :major-degree-levels="majorDegreeLevels"
            :loading="loadingReg"
            @submit="submitRegistration"
        />

        <br>

        <!-- STEP 2: Registration History -->
        <RegistrationHistoryStep 
            :history="registrationHistory"
            :orphan-enrollments="orphanEnrollmentsList"
            :student-id="props.studentId"
            @refresh="fetchHistory"
        />
   
    </a-card>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { BankOutlined } from '@ant-design/icons-vue'

// Import Sub-components
import RegistrationFormStep from './RegistrationFormStep.vue'
import RegistrationHistoryStep from './RegistrationHistoryStep.vue'

const props = defineProps({
    studentId: { type: Number, required: true }
})

const loadingReg = ref(false)

const academicYears = ref([])
const majorDegreeLevels = ref([])
const registrationHistory = ref([])
const orphanEnrollmentsList = ref([])

const regForm = reactive({
    academic_year_id: null,
    major_degree_level_id: null,
    year_level: 1
})

const fetchHistory = async () => {
    try {
        const res = await axios.get('/educational/api/registrations', { params: { student_id: props.studentId } })
        registrationHistory.value = res.data.data
    } catch (e) {
        console.error('Failed to load registration history', e)
    }
}

onMounted(async () => {
    fetchHistory()
    try {
        const res = await axios.get('/educational/api/registration-dependencies')
        academicYears.value = res.data.academic_years
        majorDegreeLevels.value = res.data.major_degree_levels
    } catch (e) {
        console.error('Failed to load form dependencies', e)
    }
})

const submitRegistration = async () => {
    loadingReg.value = true
    try {
        await axios.post('/educational/student-registration', { ...regForm, student_id: props.studentId })
        message.success('ការចុះឈ្មោះត្រូវបានរក្សាទុកជោគជ័យ ✅')
        // Reset form
        regForm.academic_year_id = null
        regForm.major_degree_level_id = null
        regForm.year_level = 1
        
        fetchHistory()
    } catch (error) {
        message.error(error.response?.data?.message || 'មានបញ្ហាក្នុងការរក្សាទុកការចុះឈ្មោះ')
        console.error(error)
    } finally {
        loadingReg.value = false
    }
}
</script>

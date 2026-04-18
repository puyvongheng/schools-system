<template>
    <a-card :bordered="false" class="registration-financial-card">
        <template #title>
            <div class="flex items-center gap-2">
                <BankOutlined style="color: #52c41a; font-size: 20px" />
                <span class="font-bold text-lg">Financial Flow: Registration & Payment</span>
            </div>
        </template>
        
        <!-- STEP 1: Registration Form -->
        <RegistrationFormStep 
            v-model="regForm"
            :academic-years="academicYears"
            :major-degree-levels="majorDegreeLevels"
            :payment-methods="allPaymentMethods"
            :loading="loadingReg"
            :active-scholarship="activeScholarship"
            @submit="submitRegistration"
            @change-fee="fetchTuitionFee"
            @calculate-fee="calculateFinalFee"
            @update:file="regForm.receipt_image = $event"
        />

        <!-- STEP 2: Payment Modal -->
        <RegistrationPaymentModal 
            v-model:open="paymentModalVisible"
            :registration="currentRegistration"
            :form="paymentForm"
            :payment-methods="allPaymentMethods"
            :loading="loadingPay"
            @submit="submitPayment"
            @update:file="paymentForm.receipt_image = $event"
        />

        <!-- STEP 3: Registration History -->
        <RegistrationHistoryStep 
            :history="registrationHistory"
            :payment-methods="allPaymentMethods"
            :student-id="props.studentId"
            @refresh="fetchHistory"
            @open-payment="openPaymentModal"
        />
    </a-card>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { BankOutlined } from '@ant-design/icons-vue'

// Import Sub-components
import RegistrationFormStep from './components/RegistrationFormStep.vue'
import RegistrationPaymentModal from './components/RegistrationPaymentModal.vue'
import RegistrationHistoryStep from './components/RegistrationHistoryStep.vue'

const props = defineProps({
    studentId: { type: Number, required: true },
    scholarships: { type: Array, default: () => [] }
})

const loadingReg = ref(false)
const loadingPay = ref(false)
const currentRegistration = ref(null)

const academicYears = ref([])
const majorDegreeLevels = ref([])
const allPaymentMethods = ref([])
const registrationHistory = ref([])

const regForm = reactive({
    academic_year_id: null,
    major_degree_level_id: null,
    year_level: 1,
    base_fee: 0,
    scholarship_percentage: 0,
    discount_amount: 0,
    final_fee: 0,
    // Instant Payment Option
    pay_now: false,
    amount_paid: null,
    payment_method: 'Cash',
    transaction_ref: '',
    remarks: '',
    receipt_image: null
})

const paymentForm = reactive({
    amount_paid: null,
    payment_method: 'Cash',
    transaction_ref: '',
    remarks: '',
    receipt_image: null
})

const paymentModalVisible = ref(false)

const openPaymentModal = (record) => {
    currentRegistration.value = record
    paymentForm.amount_paid = record.balance
    paymentModalVisible.value = true
}

const activeScholarship = computed(() => {
    if (!regForm.major_degree_level_id) return null;
    return props.scholarships.find(s => 
        s.status === 'active' && 
        (!s.major_degree_level_id || s.major_degree_level_id === regForm.major_degree_level_id)
    )
})

const fetchHistory = async () => {
    try {
        const res = await axios.get('/educational/api/registrations', { params: { student_id: props.studentId } })
        registrationHistory.value = res.data.data
        
        // If we have a current registration, update it from history to reflect recent payments/changes
        if(currentRegistration.value) {
            const updated = registrationHistory.value.find(r => r.id === currentRegistration.value.id)
            if(updated) currentRegistration.value = updated
        }
    } catch (e) {
        console.error('Failed to fetch history', e)
    }
}

onMounted(async () => {
    fetchHistory()
    try {
        const res = await axios.get('/educational/curriculums/json')
        const curriculums = res.data?.curriculums || []
        
        const uniqueYears = new Map()
        const uniqueMDLs = new Map()

        curriculums.forEach(c => {
            if (c.academic_year?.id && !uniqueYears.has(c.academic_year.id)) {
                uniqueYears.set(c.academic_year.id, { id: c.academic_year.id, name: c.academic_year.name })
            }
            if (c.major_degree_level?.id && !uniqueMDLs.has(c.major_degree_level.id)) {
                uniqueMDLs.set(c.major_degree_level.id, c.major_degree_level)
            }
        })

        academicYears.value = Array.from(uniqueYears.values())
        majorDegreeLevels.value = Array.from(uniqueMDLs.values())

        const pmRes = await axios.get('/api/payment-methods')
        allPaymentMethods.value = pmRes.data
    } catch (e) {
        console.error('Failed to load form dependencies', e)
    }
})

const fetchTuitionFee = async () => {
    if(!regForm.academic_year_id || !regForm.major_degree_level_id) return;
    
    try {
        const res = await axios.get('/educational/tuition-fees/lookup', { params: regForm })
        if(res.data && res.data.success) {
            regForm.base_fee = Number(res.data.fee)
            
            // Auto-apply scholarship if exists
            if (activeScholarship.value) {
                regForm.scholarship_percentage = Number(activeScholarship.value.scholarship?.discount_percent || 0)
                message.info(`បានអនុវត្តអាហារូបករណ៍ ${activeScholarship.value.scholarship?.name} (${regForm.scholarship_percentage}%)`)
            } else {
                regForm.scholarship_percentage = 0
            }

            if(regForm.base_fee === 0) {
                message.warning('រកមិនឃើញតម្លៃសិក្សាសម្រាប់ជំនាញ និងឆ្នាំសិក្សានេះទេ!')
            }
        }
    } catch(e) {
        console.error('Lookup Fee Error', e)
    }
    calculateFinalFee()
}

const calculateFinalFee = () => {
    let discount = regForm.discount_amount || 0;
    if(regForm.scholarship_percentage) {
        discount = regForm.base_fee * (regForm.scholarship_percentage / 100);
    }
    regForm.final_fee = Math.max(0, regForm.base_fee - discount);
}

const submitRegistration = async () => {
    loadingReg.value = true
    try {
        const response = await axios.post('/educational/student-registration', { ...regForm, student_id: props.studentId })
        const registration = response.data.data
        currentRegistration.value = registration
        message.success('កិច្ចសន្យាត្រូវបានរក្សាទុក')

        // Handle Instant Payment if selected
        if(regForm.pay_now && regForm.amount_paid > 0) {
            const formData = new FormData()
            formData.append('registration_id', registration.id)
            formData.append('amount_paid', regForm.amount_paid)
            formData.append('payment_method', regForm.payment_method)
            formData.append('transaction_ref', regForm.transaction_ref || '')
            formData.append('remarks', regForm.remarks || '')
            if(regForm.receipt_image) {
                formData.append('receipt_image', regForm.receipt_image)
            }

            await axios.post('/educational/student-payment', formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            })
            message.success('ការបង់ប្រាក់ភ្លាមៗបានជោគជ័យ ✅')
            
            // Reset regForm payment fields
            regForm.pay_now = false
            regForm.amount_paid = null
            regForm.transaction_ref = ''
            regForm.remarks = ''
            regForm.receipt_image = null
        } else {
            // Open modal for later payment if not opting for instant
            openPaymentModal(registration)
        }
        
        fetchHistory()
    } catch (error) {
        message.error('មានបញ្ហាក្នុងការរក្សាទុការចុះឈ្មោះ')
        console.error(error)
    } finally {
        loadingReg.value = false
    }
}

const submitPayment = async () => {
    if (!currentRegistration.value) return;
    loadingPay.value = true
    try {
        const formData = new FormData()
        formData.append('registration_id', currentRegistration.value.id)
        formData.append('amount_paid', paymentForm.amount_paid)
        formData.append('payment_method', paymentForm.payment_method)
        formData.append('transaction_ref', paymentForm.transaction_ref || '')
        formData.append('remarks', paymentForm.remarks || '')
        if(paymentForm.receipt_image) {
            formData.append('receipt_image', paymentForm.receipt_image)
        }

        await axios.post('/educational/student-payment', formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        
        message.success('ការបង់ប្រាក់បានជោគជ័យ')
        paymentModalVisible.value = false
        
        // Reset form
        paymentForm.amount_paid = null;
        paymentForm.transaction_ref = '';
        paymentForm.remarks = '';
        paymentForm.receipt_image = null;
        
        fetchHistory() 
    } catch (error) {
        message.error('មានបញ្ហាក្នុងការបង់ប្រាក់')
    } finally {
        loadingPay.value = false
    }
}
</script>

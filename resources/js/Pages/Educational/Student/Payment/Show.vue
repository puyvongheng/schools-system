<script setup>
import { ref } from 'vue'
import { Link, router, usePage, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import { message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
  LeftOutlined,
  PrinterOutlined,
  CheckCircleOutlined,
  ClockCircleOutlined,
  CloseCircleOutlined,
  UserOutlined,
  CalendarOutlined,
  WalletOutlined,
  FileTextOutlined,
  CreditCardOutlined,
  PlusOutlined,
  UploadOutlined,
  BankOutlined,
  EyeOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'

const props = defineProps({
  payment: Object,
  history: Array,
  paymentMethods: Array
})

const page = usePage()
const can = (permission) => page.props.auth?.can?.[permission] || true

// Additional Payment Modal
const payModalOpen = ref(false)
const payForm = useForm({
    student_id: props.payment.student_id,
    major_id: props.payment.major_id,
    academic_year_id: props.payment.academic_year_id,
    major_pricing_id: props.payment.major_pricing_id,
    student_enrollment_id: props.payment.student_enrollment_id,
    student_register_id: props.payment.student_register_id,
    amount_due: props.payment.balance,
    amount_paid: 0,
    payment_status: 'partial',
    payment_method_id: null,
    transaction_ref: '',
    payment_date: dayjs().format('YYYY-MM-DD'),
    receipt_image: null,
})

const openPayModal = () => {
    payForm.amount_due = props.payment.balance
    payForm.amount_paid = props.payment.balance
    payModalOpen.value = true
}

const submitPayment = () => {
    payForm.payment_status = payForm.amount_due <= payForm.amount_paid ? 'paid' : 'partial'
    payForm.post('/studentpayments', {
        onSuccess: () => {
            payModalOpen.value = false
            message.success('បន្ថែមការបង់ប្រាក់បានជោគជ័យ')
            router.reload({ preserveScroll: true })
        },
        forceFormData: true,
    })
}

const updateVerifyStatus = async (status) => {
    const loadingMsg = message.loading('Updating status...', 0)
    try {
        await axios.put(`/student-payments/${props.payment.id}/verify`, { verify_status: status })
        setTimeout(loadingMsg, 0)
        message.success('Payment status updated successfully')
        router.reload({ preserveScroll: true })
    } catch (error) {
        setTimeout(loadingMsg, 0)
        message.error('Failed to update status')
    }
}

const formatNumber = (num) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(num || 0)

const getStatusColor = (status) => {
  const map = { paid: 'success', partial: 'warning', pending: 'processing', rejected: 'error', verified: 'success' }
  return map[status?.toLowerCase()] || 'default'
}

const printInvoice = (id) => {
  window.open(`/invoice/pdf?student_payment_id=${id}`, '_blank');
}
</script>

<template>
  <AuthenticatedLayout header-title="Payment Details">
    <div class="p-6 max-w-5xl mx-auto">
      <!-- Header Actions -->
      <div class="mb-6 flex justify-between items-center">
        <Link href="/studentpayments">
          <a-button>
            <template #icon><LeftOutlined /></template>
            Back to List
          </a-button>
        </Link>
        <a-space>
          <a-button type="primary" @click="printInvoice(props.payment.id)">
            <template #icon><PrinterOutlined /></template>
            Print Receipt
          </a-button>

          <a-button type="primary" style="background-color: #52c41a; border-color: #52c41a;" @click="openPayModal" v-if="payment.balance > 0">
            <template #icon><PlusOutlined /></template>
            បង់បន្ថែម
          </a-button>
        </a-space>
      </div>

      <a-row :gutter="24">
        <!-- Main Details -->
        <a-col :span="16">
          <a-card title="Payment Information" class="shadow-sm">
            <template #extra>
              <a-tag :color="getStatusColor(payment.payment_status)">
                {{ payment.payment_status?.toUpperCase() }}
              </a-tag>
            </template>

            <a-descriptions bordered :column="2">
              <template #title>
                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ព័ត៌មាននៃការបង់ប្រាក់</span>
              </template>
              
              <a-descriptions-item label="Reference No." :span="2">
                <span class="font-mono font-bold text-blue-600">{{ payment.transaction_ref || 'N/A' }}</span>
              </a-descriptions-item>
              
              <a-descriptions-item label="Payment Date">
                <span style="font-family: 'Moul', sans-serif; font-size: 12px; color: #1890ff; display: block;">ថ្ងៃបង់ប្រាក់:</span>
                {{ dayjs(payment.payment_date).format('MMMM DD, YYYY') }}
              </a-descriptions-item>
              
              <a-descriptions-item label="Payment Method">
                <span style="font-family: 'Moul', sans-serif; font-size: 12px; color: #1890ff; display: block;">មធ្យោបាយបង់ប្រាក់:</span>
                <a-space>
                  <a-avatar v-if="payment.payment_method?.icon" :src="payment.payment_method.icon" size="small" />
                  {{ payment.payment_method?.name || payment.payment_method || 'N/A' }}
                </a-space>
              </a-descriptions-item>

              <a-descriptions-item label="Amount Due">
                <span style="font-family: 'Moul', sans-serif; font-size: 12px; color: #1890ff; display: block;">ចំនួនសរុប:</span>
                <span class="text-gray-600">{{ formatNumber(payment.amount_due) }}</span>
              </a-descriptions-item>

              <a-descriptions-item label="Amount Paid">
                <span style="font-family: 'Moul', sans-serif; font-size: 12px; color: #1890ff; display: block;">បានបង់:</span>
                <span class="text-green-600 font-bold">{{ formatNumber(payment.amount_paid) }}</span>
              </a-descriptions-item>

              <a-descriptions-item label="Remaining Balance" :span="2">
                <div class="flex justify-between items-center w-full">
                    <span style="font-family: 'Moul', sans-serif; font-size: 12px; color: #1890ff;">ប្រាក់នៅសល់:</span>
                    <span :class="(payment.registration?.balance || payment.balance) > 0 ? 'text-red-500 font-bold text-lg' : 'text-green-500 font-bold text-lg'">
                      {{ formatNumber(payment.registration?.balance || payment.balance) }}
                    </span>
                </div>
              </a-descriptions-item>

              <a-descriptions-item label="Created By">
                <a-space>
                  <UserOutlined />
                  {{ payment.created_by?.name || 'System' }}
                </a-space>
              </a-descriptions-item>

              <a-descriptions-item label="Verification">
                <div v-if="can('edit_studentpayments')">
                   <a-select v-model:value="payment.verify_status" style="width: 100%"
                        @change="updateVerifyStatus">
                        <a-select-option value="pending">⏳ Pending</a-select-option>
                        <a-select-option value="verified">✅ Verified</a-select-option>
                        <a-select-option value="rejected">❌ Rejected</a-select-option>
                    </a-select>
                </div>
                <a-tag v-else :color="getStatusColor(payment.verify_status)">
                  {{ payment.verify_status?.toUpperCase() || 'PENDING' }}
                </a-tag>
              </a-descriptions-item>
            </a-descriptions>

            <div v-if="payment.receipt_image" class="mt-6">
              <h3 class="mb-3 text-sm font-medium text-gray-500 uppercase tracking-wider">Receipt Attachment</h3>
              <a-image :src="`/storage/${payment.receipt_image}`" class="rounded-lg shadow-sm border" width="200px" />
            </div>
          </a-card>

          <!-- Enrollment Context -->
          <a-card class="shadow-sm">
            <template #title>
              <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ព័ត៌មានការចុះឈ្មោះ</span>
            </template>
            <a-descriptions :column="1">
              <a-descriptions-item label="Major">
                {{ payment.enrollment?.curriculum?.major_degree_level?.major?.name || payment.registration?.major_degree_level?.major?.name || 'N/A' }}
              </a-descriptions-item>
              <a-descriptions-item label="Academic Year">
                {{ payment.enrollment?.curriculum?.academic_year?.name || payment.registration?.academic_year?.name || 'N/A' }}
              </a-descriptions-item>
              <a-descriptions-item label="Generation / Shift" v-if="payment.enrollment">
                {{ payment.enrollment.generation?.name }} - {{ payment.enrollment.shift?.name_kh }}
              </a-descriptions-item>
            </a-descriptions>
          </a-card>
        </a-col>

        <!-- Sidebar -->
        <a-col :span="8">
          <!-- Student Summary -->
          <a-card class="shadow-sm border-0 overflow-hidden">
             <template #title>
              <div class="flex items-center gap-2">
                <UserOutlined class="text-indigo-500" />
                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ព័ត៌មានសិស្ស</span>
              </div>
            </template>
            <div class="text-center py-6 bg-gradient-to-b from-indigo-50 to-white -mt-4 mx-[-24px] mb-4">
              <a-avatar :size="100" class="shadow-lg border-4 border-white mb-4" :src="payment.student?.user_information?.avatar ? '/storage/' + payment.student?.user_information?.avatar : null">
                <template #icon><UserOutlined /></template>
              </a-avatar>
              <div class="text-xl font-bold text-gray-800">{{ payment.student?.user_information?.full_name }}</div>
              <div class="text-indigo-600 font-mono tracking-wider font-bold">{{ payment.student?.code }}</div>
            </div>
            
            <div class="space-y-4 px-1">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-blue-50 flex items-center justify-center text-blue-500">
                        <CalendarOutlined />
                    </div>
                    <div>
                        <div class="text-[10px] text-gray-400 leading-tight">ថ្ងៃខែឆ្នាំកំណើត (DOB)</div>
                        <div class="text-sm font-medium">{{ payment.student?.user_information?.dob ? dayjs(payment.student?.user_information?.dob).format('DD MMM YYYY') : '-' }}</div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-pink-50 flex items-center justify-center text-pink-500">
                        <UserOutlined />
                    </div>
                    <div>
                        <div class="text-[10px] text-gray-400 leading-tight">ភេទ (Gender)</div>
                        <div class="text-sm font-medium">{{ payment.student?.user_information?.gender || '-' }}</div>
                    </div>
                </div>

                <a-divider style="margin: 12px 0" />

                <div v-if="payment.student?.latest_enrollment" class="bg-indigo-50/50 p-3 rounded-xl border border-indigo-100">
                    <div class="text-[10px] text-indigo-400 font-bold uppercase mb-2">ការចូលរៀនចុងក្រោយ (Latest Enrollment)</div>
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-indigo-500 shadow-sm">
                            <BankOutlined />
                        </div>
                        <div class="flex-1">
                            <div class="text-sm font-bold text-indigo-900 leading-tight">
                                {{ payment.student.latest_enrollment?.curriculum?.major_degree_level?.major?.name }}
                            </div>
                            <div class="text-[11px] text-indigo-600 mt-1 flex flex-wrap gap-x-2 gap-y-1">
                                <span>{{ payment.student.latest_enrollment?.curriculum?.academic_year?.name }}</span>
                                <span class="text-indigo-300">|</span>
                                <span>ឆ្នាំទី {{ payment.student.latest_enrollment?.curriculum?.year_level }}</span>
                                <span class="text-indigo-300">|</span>
                                <span>សាមាសទី {{ payment.student.latest_enrollment?.curriculum?.semester?.name }}</span>
                            </div>
                            <div class="mt-2 flex gap-2">
                                <a-tag color="blue" size="small" v-if="payment.student.latest_enrollment?.curriculum?.study_shift">
                                    វេន: {{ payment.student.latest_enrollment?.curriculum?.study_shift?.name }}
                                </a-tag>
                                <a-tag color="orange" size="small" v-if="payment.student.latest_enrollment?.curriculum?.group">
                                    ក្រុម: {{ payment.student.latest_enrollment?.curriculum?.group }}
                                </a-tag>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <a-divider style="margin: 20px 0" />
            <Link :href="`/students/${payment.student_id}`">
              <a-button block type="primary" ghost class="rounded-lg h-10">
                <EyeOutlined /> មើល Profile ពេញលេញ
              </a-button>
            </Link>
          </a-card>

          <!-- Recent History Timeline -->
          <a-card class="mt-6 shadow-sm border-0 bg-gray-50/50">
            <template #title>
              <div class="flex items-center gap-2">
                <ClockCircleOutlined class="text-blue-500" />
                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ប្រវត្តិនៃការបង់ប្រាក់</span>
              </div>
            </template>
            <a-timeline>
              <!-- Current Payment (Highest Highlight) -->
              <a-timeline-item color="blue">
                <template #dot><CheckCircleOutlined style="font-size: 16px" /></template>
                <div class="p-3  rounded-lg shadow-sm border-l-4 border-blue-500">
                  <div class="flex justify-between items-start mb-1">
                    <span class="font-bold text-blue-700">{{ formatNumber(payment.amount_paid) }}</span>
                    <a-tag color="blue" size="small">បច្ចុប្បន្ន</a-tag>
                  </div>
                  <p class="text-xs text-gray-500 mb-0">{{ dayjs(payment.payment_date).format('DD MMM YYYY') }} • {{ payment.payment_method?.name }}</p>
                </div>
              </a-timeline-item>

              <!-- Previous Payments -->
              <a-timeline-item v-for="h in history" :key="h.id" color="gray">
                <Link :href="`/studentpayments/${h.id}`" class="block group">
                  <div class="p-3 rounded-lg border border-gray-100 group-hover:border-blue-300 transition-all cursor-pointer">
                    <div class="flex justify-between items-start mb-1">
                      <span class="font-bold text-gray-700 group-hover:text-blue-600">{{ formatNumber(h.amount_paid) }}</span>
                      <span class="text-[10px] text-gray-400 font-mono">{{ h.transaction_ref || 'No Ref' }}</span>
                    </div>
                    <p class="text-xs text-gray-400 mb-0">{{ dayjs(h.payment_date).format('DD MMM YYYY') }} • {{ h.payment_method?.name }}</p>
                  </div>
                </Link>
              </a-timeline-item>

              <!-- Starting Point -->
              <a-timeline-item color="green">
                <template #dot><PlusOutlined style="font-size: 12px" /></template>
                <p class="text-xs text-gray-400">ចាប់ផ្ដើមការចុះឈ្មោះ</p>
              </a-timeline-item>
            </a-timeline>

            <div class="mt-4 p-3 bg-blue-100/50 rounded-lg text-center">
                <div class="text-xs text-blue-600 mb-1">បង់សរុបទាំងអស់</div>
                <div class="text-lg font-bold text-blue-800">
                    {{ formatNumber(payment.registration?.final_fee - payment.registration?.balance) }}
                </div>
            </div>
          </a-card>
        </a-col>
      </a-row>
    </div>

    <!-- Additional Payment Modal -->
    <a-modal v-model:open="payModalOpen" title="បន្ថែមការបង់ប្រាក់" @ok="submitPayment" :confirmLoading="payForm.processing" okText="យល់ព្រម" cancelText="បោះបង់">
        <a-form layout="vertical">
            <a-row :gutter="16">
                <a-col :span="12">
                    <a-form-item label="ចំនួនត្រូវបង់ (Remaining Amount)">
                        <a-input-number v-model:value="payForm.amount_due" disabled style="width: 100%" :formatter="value => `$ ${value}`.replace(/\B(?=(\d{3})+(?!\d))/g, ',')" />
                    </a-form-item>
                </a-col>
                <a-col :span="12">
                    <a-form-item label="ចំនួនបង់បន្ថែម (Pay Amount)" required>
                        <a-input-number v-model:value="payForm.amount_paid" style="width: 100%" :formatter="value => `$ ${value}`.replace(/\B(?=(\d{3})+(?!\d))/g, ',')" :parser="value => value.replace(/\$\s?|(,*)/g, '')" />
                    </a-form-item>
                </a-col>
            </a-row>

            <a-form-item label="មធ្យោបាយបង់ប្រាក់">
                <a-select v-model:value="payForm.payment_method_id" placeholder="ជ្រើសរើសមធ្យោបាយ">
                    <a-select-option v-for="pm in paymentMethods" :key="pm.id" :value="pm.id">
                         <a-space>
                             <a-avatar v-if="pm.icon" :src="pm.icon" size="small" />
                             {{ pm.name }}
                         </a-space>
                    </a-select-option>
                </a-select>
            </a-form-item>

            <a-form-item label="លេខប្រតិបត្តិការ (Ref No.)">
                <a-input v-model:value="payForm.transaction_ref" placeholder="បញ្ចូលលេខប្រតិបត្តិការ" />
            </a-form-item>

            <a-form-item label="រូបភាពបង្កាន់ដៃ (Receipt Image)">
                <input type="file" @input="payForm.receipt_image = $event.target.files[0]" accept="image/*" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" />
            </a-form-item>
        </a-form>
    </a-modal>
  </AuthenticatedLayout>
</template>


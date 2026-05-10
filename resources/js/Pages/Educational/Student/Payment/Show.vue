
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
  UserOutlined,
  CalendarOutlined,
  PlusOutlined,
  BankOutlined,
  EyeOutlined,
  DollarOutlined,
  TrophyOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { usePermission } from '@/Pages/Permissions/usePermission'

const { hasPermission } = usePermission()


const props = defineProps({
  payment: Object,
  history: Array,
  paymentMethods: Array
})

// const page = usePage()
// const can = (permission) => page.props.auth?.can?.[permission] || true

// Additional Payment Modal
const payModalOpen = ref(false)
const payForm = useForm({
    student_id: props.payment.student_id,
    major_id: props.payment.major_id,
    academic_year_id: props.payment.academic_year_id,
    major_pricing_id: props.payment.major_pricing_id,
    student_enrollment_id: props.payment.student_enrollment_id,
    student_registration_id: props.payment.student_registration_id,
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
    <PageHeader title="ព័ត៌មានលម្អិតនៃការបង់ប្រាក់" sub-title="Payment Details">
      <template #extra>
        <a-space>
          <Link href="/studentpayments">
            <a-button>
              <template #icon><LeftOutlined /></template>
              Back to List
            </a-button>
          </Link>
          <a-button type="primary" @click="printInvoice(props.payment.id)">
            <template #icon><PrinterOutlined /></template>
            Print Receipt
          </a-button>
          <a-button type="primary" style="background-color: #52c41a; border-color: #52c41a;" @click="openPayModal" v-if="payment.balance > 0 && hasPermission('edit_studentpayments')">
            <template #icon><PlusOutlined /></template>
            បង់បន្ថែម
          </a-button>
        </a-space>
      </template>
    </PageHeader>

    <a-row :gutter="[24, 24]">
      <!-- Main Details -->
      <a-col :xs="24" :lg="16">
        <a-flex vertical gap="middle">
          <a-card :bordered="false" class="premium-card">
            <template #title>
              <a-flex align="center" gap="small">
                <div class="header-icon-box bg-blue-50/10 text-blue-600">
                  <DollarOutlined />
                </div>
                <a-typography-title :level="5" style="margin: 0; color: #1890ff;">ព័ត៌មាននៃការបង់ប្រាក់</a-typography-title>
              </a-flex>
            </template>
            <template #extra>
              <a-tag :color="getStatusColor(payment.payment_status)" style="border-radius: 12px; padding: 0 12px;">
                {{ payment.payment_status?.toUpperCase() }}
              </a-tag>
            </template>

            <a-descriptions bordered size="middle" :column="{ xxl: 2, xl: 2, lg: 2, md: 2, sm: 1, xs: 1 }">
              <a-descriptions-item label="Reference No." :span="2">
                <a-typography-text strong class="font-mono text-blue-600 text-lg">{{ payment.transaction_ref || 'N/A' }}</a-typography-text>
              </a-descriptions-item>
              
              <a-descriptions-item label="ថ្ងៃបង់ប្រាក់">
                <a-flex vertical>
                  <a-typography-text type="secondary" style="font-size: 11px;">Payment Date</a-typography-text>
                  <a-typography-text strong>{{ dayjs(payment.payment_date).format('MMMM DD, YYYY') }}</a-typography-text>
                </a-flex>
              </a-descriptions-item>
              
              <a-descriptions-item label="មធ្យោបាយបង់ប្រាក់">
                 <a-flex vertical>
                  <a-typography-text type="secondary" style="font-size: 11px;">Payment Method</a-typography-text>
                  <a-space>
                    <a-avatar v-if="payment.payment_method?.icon" :src="payment.payment_method.icon" size="small" />
                    <a-typography-text strong>{{ payment.payment_method?.name || payment.payment_method || 'N/A' }}</a-typography-text>
                  </a-space>
                </a-flex>
              </a-descriptions-item>

              <a-descriptions-item label="ចំនួនសរុប">
                <a-flex vertical>
                  <a-typography-text type="secondary" style="font-size: 11px;">Amount Due</a-typography-text>
                  <a-typography-text strong>{{ formatNumber(payment.amount_due) }}</a-typography-text>
                </a-flex>
              </a-descriptions-item>

              <a-descriptions-item label="បានបង់">
                 <a-flex vertical>
                  <a-typography-text type="secondary" style="font-size: 11px;">Amount Paid</a-typography-text>
                  <a-typography-text type="success" strong>{{ formatNumber(payment.amount_paid) }}</a-typography-text>
                </a-flex>
              </a-descriptions-item>

              <a-descriptions-item label="ប្រាក់នៅសល់" :span="2">
                <a-flex justify="space-between" align="center" class="w-full">
                  <a-typography-text type="secondary" style="font-weight: 500;">Remaining Balance</a-typography-text>
                  <a-typography-text :type="(payment.registration?.balance || payment.balance) > 0 ? 'danger' : 'success'" strong style="font-size: 24px">
                    {{ formatNumber(payment.registration?.balance || payment.balance) }}
                  </a-typography-text>
                </a-flex>
              </a-descriptions-item>

              <a-descriptions-item label="រៀបចំដោយ">
                <a-space>
                  <UserOutlined />
                  <a-typography-text>{{ payment.created_by?.name || 'System' }}</a-typography-text>
                </a-space>
              </a-descriptions-item>

              <a-descriptions-item label="ការផ្ទៀងផ្ទាត់">
                <div v-if="hasPermission('edit_studentpayments')">
                  <a-select v-model:value="payment.verify_status" style="width: 100%"
                        @change="updateVerifyStatus">
                        <a-select-option value="pending">⏳ Pending</a-select-option>
                        <a-select-option value="verified">✅ Verified</a-select-option>
                        <a-select-option value="rejected">❌ Rejected</a-select-option>
                    </a-select>
                </div>
                <a-tag v-else :color="getStatusColor(payment.verify_status)" class="m-0">
                  {{ payment.verify_status?.toUpperCase() || 'PENDING' }}
                </a-tag>
              </a-descriptions-item>
            </a-descriptions>

            <div v-if="payment.receipt_image" class="mt-6">
              <a-divider orientation="left">
                 <a-typography-text type="secondary" style="font-size: 12px; font-weight: 600; text-transform: uppercase;">Receipt Attachment</a-typography-text>
              </a-divider>
              <a-image :src="`/storage/${payment.receipt_image}`" class="rounded-lg shadow-sm border" width="240px" />
            </div>
          </a-card>

          <!-- Enrollment Registration Context -->
          <a-card :bordered="false" class="premium-card academic-card">
            <template #title>
              <a-flex align="center" gap="small">
                <div class="header-icon-box bg-indigo-50/10 text-indigo-600">
                  <BankOutlined />
                </div>
                <div>
                  <a-typography-title :level="5" style="margin: 0; color: #3f51b5;">ព័ត៌មានការចុះឈ្មោះ</a-typography-title>
                  <a-typography-text type="secondary" style="font-size: 10px; font-weight: 500; text-transform: uppercase;">Academic & Financing Details</a-typography-text>
                </div>
              </a-flex>
            </template>
            
            <a-row :gutter="[24, 24]">
              <!-- Academic Info -->
              <a-col :xs="24" :md="12">
                <a-card size="small" :bordered="false" style="background: rgba(0,0,0,0.02); border-radius: 16px;">
                  <a-typography-title :level="5" style="font-size: 13px; color: #64748b; margin-bottom: 16px;">
                     <a-space :size="8">
                       <UserOutlined />
                       ACADEMIC CONTEXT
                     </a-space>
                  </a-typography-title>
                  
                  <a-descriptions :column="1" size="small" :labelStyle="{ color: '#94a3b8', fontWeight: '500' }">
                    <a-descriptions-item label="ជំនាញ">
                      <a-typography-text strong style="color: #1e293b;">
                        {{ payment.registration?.major_degree_level?.major?.name || payment.enrollment?.curriculum?.major_degree_level?.major?.name || 'N/A' }}
                      </a-typography-text>
                    </a-descriptions-item>
                    <a-descriptions-item label="កម្រិត">
                       <a-tag color="blue" class="m-0" style="border-radius: 4px;">
                         {{ payment.registration?.major_degree_level?.degree_level?.name || payment.enrollment?.curriculum?.major_degree_level?.degree_level?.name || 'N/A' }}
                       </a-tag>
                    </a-descriptions-item>
                    <a-descriptions-item label="ឆ្នាំសិក្សា">
                       <a-typography-text strong>{{ payment.registration?.academic_year?.name || 'N/A' }}</a-typography-text>
                    </a-descriptions-item>
                    <a-descriptions-item label="ឆ្នាំទី">
                       <a-tag color="purple" class="m-0" style="border-radius: 4px;">ឆ្នាំទី {{ payment.registration?.year_level || payment.enrollment?.curriculum?.year_level || 'N/A' }}</a-tag>
                    </a-descriptions-item>
                  </a-descriptions>
                </a-card>
              </a-col>

              <!-- Financial Info -->
              <a-col :xs="24" :md="12">
                 <a-card size="small" :bordered="false" style="background: rgba(67, 56, 202, 0.05); border-radius: 16px;">
                    <a-typography-title :level="5" style="font-size: 13px; color: #4338ca; margin-bottom: 16px;">
                       <a-space :size="8">
                         <DollarOutlined />
                         FEE BREAKDOWN
                       </a-space>
                    </a-typography-title>

                    <a-flex vertical gap="small">
                      <a-flex justify="space-between" align="center" style="padding: 10px 14px; border-radius: 12px; border: 1px solid rgba(0,0,0,0.05);">
                         <a-typography-text type="secondary" style="font-size: 11px;">តម្លៃសិក្សាសរុប</a-typography-text>
                         <a-typography-text strong>{{ formatNumber(payment.registration?.total_fee) }}</a-typography-text>
                      </a-flex>

                      <a-flex justify="space-between" align="center" style="padding: 10px 14px; border-radius: 12px; border: 1px solid rgba(34, 197, 94, 0.2);" v-if="payment.registration?.discount_amount > 0">
                         <a-flex vertical>
                           <a-typography-text type="secondary" style="font-size: 11px;">បញ្ចុះតម្លៃ</a-typography-text>
                           <a-typography-text type="success" strong style="font-size: 10px;">
                             <TrophyOutlined /> {{ payment.registration?.scholarship_percentage }}% Scholarship
                           </a-typography-text>
                         </a-flex>
                         <a-typography-text type="success" strong>- {{ formatNumber(payment.registration?.discount_amount) }}</a-typography-text>
                      </a-flex>

                      <a-divider style="margin: 8px 0; border-color: rgba(199, 210, 254, 0.5);" dashed />
                      
                      <a-flex justify="space-between" align="end">
                         <a-typography-text strong style="color: #312e81;">តម្លៃត្រូវបង់សរុប</a-typography-text>
                         <a-flex vertical align="end">
                            <a-typography-text strong style="font-size: 22px; color: #4338ca; line-height: 1;">{{ formatNumber(payment.registration?.final_fee) }}</a-typography-text>
                            <a-typography-text type="secondary" style="font-size: 9px; margin-top: 4px;">NET LIABILITY</a-typography-text>
                         </a-flex>
                      </a-flex>
                    </a-flex>
                 </a-card>
              </a-col>
            </a-row>
          </a-card>
        </a-flex>
      </a-col>

      <!-- Sidebar -->
      <a-col :xs="24" :lg="8">
        <a-flex vertical gap="large">
          <!-- Student Profile Summary -->
          <a-card :bordered="false" class="premium-card profile-summary-card" style="overflow: hidden;">
            <template #title>
              <a-flex align="center" gap="small">
                <UserOutlined class="text-indigo-500" />
                <a-typography-text strong style="color: #1890ff;">ព័ត៌មានសិស្ស</a-typography-text>
              </a-flex>
            </template>
            
            <a-flex vertical align="center" style="padding: 24px 0; background: linear-gradient(180deg, rgba(245, 243, 255, 0.5) 0%, rgba(255, 255, 255, 0) 100%); margin: -24px -24px 20px;">
              <a-avatar :size="110" style="border: 4px solid rgba(255,255,255,0.8); box-shadow: 0 8px 24px rgba(0,0,0,0.12);" :src="payment.student?.user_information?.avatar ? '/storage/' + payment.student?.user_information?.avatar : null">
                <template #icon><UserOutlined /></template>
              </a-avatar>
              <a-typography-title :level="4" style="margin: 16px 0 4px;">{{ payment.student?.user_information?.full_name }}</a-typography-title>
              <a-typography-text type="secondary" strong code style="background: rgba(238, 242, 255, 0.5); color: #4338ca; border: none; padding: 2px 10px;">{{ payment.student?.code }}</a-typography-text>
            </a-flex>
            
            <a-flex vertical gap="middle">
                <a-flex gap="middle" align="start">
                    <a-avatar style="background-color: rgba(24, 144, 255, 0.1); color: #1890ff;">
                        <template #icon><CalendarOutlined /></template>
                    </a-avatar>
                    <a-flex vertical>
                        <a-typography-text type="secondary" style="font-size: 11px; text-transform: uppercase;">ថ្ងៃខែឆ្នាំកំណើត</a-typography-text>
                        <a-typography-text strong>{{ payment.student?.user_information?.dob ? dayjs(payment.student?.user_information?.dob).format('DD MMM YYYY') : '-' }}</a-typography-text>
                    </a-flex>
                </a-flex>

                <a-flex gap="middle" align="start">
                    <a-avatar style="background-color: rgba(235, 47, 150, 0.1); color: #eb2f96;">
                        <template #icon><UserOutlined /></template>
                    </a-avatar>
                    <a-flex vertical>
                        <a-typography-text type="secondary" style="font-size: 11px; text-transform: uppercase;">ភេទ</a-typography-text>
                        <a-typography-text strong style="text-transform: capitalize;">{{ payment.student?.user_information?.gender || '-' }}</a-typography-text>
                    </a-flex>
                </a-flex>

                <a-divider style="margin: 8px 0" />

                <div v-if="payment.student?.latest_enrollment">
                    <a-card size="small" :bordered="false" style="background: rgba(24, 144, 255, 0.05); border: 1px solid rgba(186, 231, 255, 0.3); border-radius: 12px;">
                        <a-typography-text type="secondary" strong style="font-size: 10px; text-transform: uppercase; display: block; margin-bottom: 12px;">ការចូលរៀនចុងក្រោយ</a-typography-text>
                        <a-flex gap="middle">
                            <div class="header-icon-box bg-white/10 text-blue-500 shadow-sm" style="width: 40px; height: 40px; min-width: 40px; display: flex; align-items: center; justify-content: center; border-radius: 8px;">
                                <BankOutlined />
                            </div>
                            <a-flex vertical>
                                <a-typography-text strong style="color: #003a8c; font-size: 13px; line-height: 1.3;">
                                    {{ payment.student.latest_enrollment?.curriculum?.major_degree_level?.major?.name }}
                                </a-typography-text>
                                <a-space :size="4" split style="font-size: 10px; color: #4096ff; margin-top: 4px">
                                    <template #split><a-divider type="vertical" style="margin: 0;" /></template>
                                    <span>{{ payment.student.latest_enrollment?.curriculum?.academic_year?.name }}</span>
                                    <span>ឆ្នាំទី {{ payment.student.latest_enrollment?.curriculum?.year_level }}</span>
                                    <span>សាមាសទី {{ payment.student.latest_enrollment?.curriculum?.semester?.name }}</span>
                                </a-space>
                                <a-flex gap="small" style="margin-top: 8px;">
                                    <a-tag color="blue" size="small" v-if="payment.student.latest_enrollment?.curriculum?.study_shift" class="m-0 border-none px-2 rounded-sm" style="font-size: 10px;">
                                        វេន: {{ payment.student.latest_enrollment?.curriculum?.study_shift?.name }}
                                    </a-tag>
                                    <a-tag color="orange" size="small" v-if="payment.student.latest_enrollment?.curriculum?.group" class="m-0 border-none px-2 rounded-sm" style="font-size: 10px;">
                                        ក្រុម: {{ payment.student.latest_enrollment?.curriculum?.group }}
                                    </a-tag>
                                </a-flex>
                            </a-flex>
                        </a-flex>
                    </a-card>
                </div>
            </a-flex>

            <a-divider style="margin: 24px 0" />
            <Link :href="`/students/${payment.student_id}`">
              <a-button block type="primary" ghost size="large" style="border-radius: 12px; height: 44px; font-weight: 600;">
                <template #icon><EyeOutlined /></template>
                មើល Profile ពេញលេញ
              </a-button>
            </Link>
          </a-card>

          <!-- Payment Timeline -->
          <a-card :bordered="false" class="premium-card history-card">
            <template #title>
              <a-flex align="center" gap="small">
                <ClockCircleOutlined class="text-blue-500" />
                <a-typography-text strong style="color: #1890ff;">ប្រវត្តិនៃការបង់ប្រាក់</a-typography-text>
              </a-flex>
            </template>
            
            <a-timeline>
              <a-timeline-item color="blue">
                <template #dot><CheckCircleOutlined style="font-size: 18px; color: #1890ff;" /></template>
                <a-card size="small" :bordered="false" style="border-left: 4px solid #1890ff; box-shadow: 0 4px 6px rgba(0,0,0,0.04);">
                  <a-flex justify="space-between" align="start">
                    <a-typography-text strong style="color: #003a8c; font-size: 16px;">{{ formatNumber(payment.amount_paid) }}</a-typography-text>
                    <a-tag color="blue" class="m-0">បច្ចុប្បន្ន</a-tag>
                  </a-flex>
                  <a-typography-text type="secondary" style="font-size: 11px; display: block; margin-top: 4px;">
                    {{ dayjs(payment.payment_date).format('DD MMM YYYY') }} • {{ payment.payment_method?.name }}
                  </a-typography-text>
                </a-card>
              </a-timeline-item>

              <a-timeline-item v-for="h in history" :key="h.id" color="gray">
                <Link :href="`/studentpayments/${h.id}`" style="display: block; text-decoration: none;">
                  <a-card size="small" :bordered="false" class="hover-payment-item" style="background: rgba(0,0,0,0.01);">
                    <a-flex justify="space-between" align="start">
                      <a-typography-text strong style="color: #475569;">{{ formatNumber(h.amount_paid) }}</a-typography-text>
                      <a-typography-text type="secondary" class="font-mono text-[9px]">{{ h.transaction_ref || 'No Ref' }}</a-typography-text>
                    </a-flex>
                    <a-typography-text type="secondary" style="font-size: 11px; display: block; margin-top: 4px;">
                      {{ dayjs(h.payment_date).format('DD MMM YYYY') }} • {{ h.payment_method?.name }}
                    </a-typography-text>
                  </a-card>
                </Link>
              </a-timeline-item>

              <a-timeline-item color="green">
                <template #dot><PlusOutlined style="font-size: 14px; color: #52c41a;" /></template>
                <a-typography-text type="secondary" style="font-size: 11px;">ចាប់ផ្ដើមការចុះឈ្មោះ</a-typography-text>
              </a-timeline-item>
            </a-timeline>

            <a-card size="small" :bordered="false" style="background: rgba(24, 144, 255, 0.1); margin-top: 24px; border-radius: 12px;">
                <a-flex vertical align="center" gap="4">
                    <a-typography-text type="secondary" style="font-size: 11px; text-transform: uppercase; font-weight: 600; color: #0050b3;">បង់សរុបទាំងអស់</a-typography-text>
                    <a-typography-text strong style="font-size: 24px; color: #003a8c;">
                        {{ formatNumber(payment.registration?.final_fee - payment.registration?.balance) }}
                    </a-typography-text>
                </a-flex>
            </a-card>
          </a-card>
        </a-flex>
      </a-col>
    </a-row>

    <!-- Additional Payment Modal -->
    <a-modal v-model:open="payModalOpen" title="បន្ថែមការបង់ប្រាក់" @ok="submitPayment" :confirmLoading="payForm.processing" okText="យល់ព្រម" cancelText="បោះបង់" width="500px">
        <a-form layout="vertical">
            <a-row :gutter="16">
                <a-col :xs="24" :md="12">
                    <a-form-item label="ចំនួនត្រូវបង់">
                        <a-input-number v-model:value="payForm.amount_due" disabled style="width: 100%" :formatter="value => `$ ${value}`.replace(/\B(?=(\d{3})+(?!\d))/g, ',')" />
                    </a-form-item>
                </a-col>
                <a-col :xs="24" :md="12">
                    <a-form-item label="ចំនួនបង់បន្ថែម" required>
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

            <a-form-item label="រូបភាពបង្កាន់ដៃ">
                <a-upload
                    :max-count="1"
                    :before-upload="() => false"
                    @change="(info) => payForm.receipt_image = info.file"
                    accept="image/*"
                >
                    <a-button block>
                        <template #icon><PlusOutlined /></template>
                        ជ្រើសរើសរូបភាព
                    </a-button>
                </a-upload>
            </a-form-item>
        </a-form>
    </a-modal>
  </AuthenticatedLayout>
</template>

<style scoped>
.premium-card {
  border-radius: 20px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
}

.header-icon-box {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  font-size: 16px;
}

:deep(.ant-descriptions-item-label) {
  width: 140px;
  font-weight: 600;
}



.hover-payment-item {
  cursor: pointer;
  transition: all 0.2s;
  border: 1px solid transparent;
}

.hover-payment-item:hover {
  box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
</style>







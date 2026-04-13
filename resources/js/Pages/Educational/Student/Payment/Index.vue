<script setup>
import { reactive, computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()

import { router, Link , usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
  SearchOutlined,
  UserOutlined,
  CalendarOutlined,
  PrinterOutlined,
  FileTextOutlined,
  CheckCircleOutlined,
  WalletOutlined,
  FileExcelOutlined,
  FilePdfOutlined,
  FileOutlined,
  DownOutlined,
  DollarOutlined,
  UploadOutlined,
  SaveOutlined,
  EyeOutlined
} from '@ant-design/icons-vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import dayjs from 'dayjs'
import axios from 'axios'
import { message } from 'ant-design-vue'
import BtnView from '@/Pages/components/buttons/BtnView.vue'
import CanPermission from '@/Pages/Permissions/CanPermission.vue'
import PaymentModal from '@/Pages/Educational/Student/components/PaymentModal.vue'

const props = defineProps({
    payments: Object,
    summary: Object,
    filters: Object,
    options: Object
})

const state = reactive({
    filters: {
        search: props.filters.search || '',
        payment_status: props.filters.payment_status || null,
        verify_status: props.filters.verify_status || null,
        due_status: props.filters.due_status || null,
        major_id: props.filters.major_id ? Number(props.filters.major_id) : null,
        degree_level_id: props.filters.degree_level_id ? Number(props.filters.degree_level_id) : null,
        year_level: props.filters.year_level ? Number(props.filters.year_level) : null,
        payment_method_id: props.filters.payment_method_id ? Number(props.filters.payment_method_id) : null,
        dates: props.filters.from_date ? [dayjs(props.filters.from_date), dayjs(props.filters.to_date)] : [],
    }
})

const createPaymentVisible = ref(false)
const payVisible = ref(false)
const detailVisible = ref(false)
const selectedPaymentDetail = ref(null)
const selectedRegToPay = ref(null)
const searchStudentLoading = ref(false)

const handleShowDetail = (record) => {
    selectedPaymentDetail.value = record
    detailVisible.value = true
}

const handleOpenPay = (record) => {
    selectedRegToPay.value = record.student_registration_id
    payVisible.value = true
}

const handleStudentSearch = async (val) => {
    if (!val) return message.warning('សូមវាយបញ្ចូលកូដ ឬឈ្មោះសិស្សសិន')
    searchStudentLoading.value = true
    try {
        const res = await axios.get('/students/search-by-code', { params: { q: val } })
        if (res.data.success) {
            message.success('រកឃើញសិស្សគម្រូ! កំពុងបើកប្រវត្តិបង់ប្រាក់...')
            createPaymentVisible.value = false
            router.get(`/students/${res.data.data.id}`)
        } else {
            message.error(res.data.message || 'ស្វែងរកមិនឃើញទេ')
        }
    } catch (e) {
        console.error(e)
        message.error('មានបញ្ហាក្នុងការស្វែងរក')
    } finally {
        searchStudentLoading.value = false
    }
}

const getCleanQueryString = () => {
    const params = new URLSearchParams()
    if (state.filters.search) params.append('search', state.filters.search)
    if (state.filters.payment_status) params.append('payment_status', state.filters.payment_status)
    if (state.filters.verify_status) params.append('verify_status', state.filters.verify_status)
    if (state.filters.due_status) params.append('due_status', state.filters.due_status)
    if (state.filters.major_id) params.append('major_id', state.filters.major_id)
    if (state.filters.degree_level_id) params.append('degree_level_id', state.filters.degree_level_id)
    if (state.filters.year_level) params.append('year_level', state.filters.year_level)
    if (state.filters.payment_method_id) params.append('payment_method_id', state.filters.payment_method_id)
    if (state.filters.dates?.[0]) params.append('from_date', state.filters.dates[0].format('YYYY-MM-DD'))
    if (state.filters.dates?.[1]) params.append('to_date', state.filters.dates[1].format('YYYY-MM-DD'))
    return params.toString()
}

const exportPdfUrl = computed(() => `/studentpayments/export/pdf?${getCleanQueryString()}`)
const exportXlsUrl = computed(() => `/studentpayments/export/excle?${getCleanQueryString()}`)
const exportCsvUrl = computed(() => `/studentpayments/export/csv?${getCleanQueryString()}`)
const exportSummaryMajorUrl = computed(() => `/studentpayments/export/summary-major?${getCleanQueryString()}`)
const exportTaxReportUrl = computed(() => `/studentpayments/export/tax-report?${getCleanQueryString()}`)
const exportCollectionDailyUrl = computed(() => `/studentpayments/export/collection-report?mode=daily&${getCleanQueryString()}`)
const exportCollectionMonthlyUrl = computed(() => `/studentpayments/export/collection-report?mode=monthly&${getCleanQueryString()}`)
const exportStatusPaidUrl = computed(() => `/studentpayments/export/status-report?status=paid&${getCleanQueryString()}`)
const exportStatusUnpaidUrl = computed(() => `/studentpayments/export/status-report?status=unpaid&${getCleanQueryString()}`)
const exportSemesterUrl = computed(() => `/studentpayments/export/semester-report?${getCleanQueryString()}`)
const exportOverdueUrl = computed(() => `/studentpayments/export/overdue-report?${getCleanQueryString()}`)

const updateTable = (params = {}) => {
    router.get('/studentpayments', {
        search: state.filters.search,
        payment_status: state.filters.payment_status,
        verify_status: state.filters.verify_status,
        due_status: state.filters.due_status,
        major_id: state.filters.major_id,
        degree_level_id: state.filters.degree_level_id,
        year_level: state.filters.year_level,
        payment_method_id: state.filters.payment_method_id,
        from_date: state.filters.dates?.[0]?.format('YYYY-MM-DD'),
        to_date: state.filters.dates?.[1]?.format('YYYY-MM-DD'),
        per_page: props.payments.per_page,
        sort_field: props.filters.sort_field,
        sort_order: props.filters.sort_order,
        ...params
    }, {
        preserveState: true,
        replace: true,
        preserveScroll: true
    })
}

const handleSearch = () => updateTable({ page: 1 })

const handleTableChange = (pagination, filters, sorter) => {
    updateTable({
        page: pagination.current,
        per_page: pagination.pageSize,
        sort_field: sorter.field,
        sort_order: sorter.order
    })
}

const printInvoice = (id) => {
    window.open(`/invoice/pdf?student_payment_id=${id}`, '_blank');
}

const formatNumber = (num) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(num || 0)

const getStatusColor = (status) => {
    const map = { paid: 'success', partial: 'warning', pending: 'processing', rejected: 'error' }
    return map[status?.toLowerCase()] || 'default'
}

const getBalanceColor = (record) => {
    const bal = Number(record.registration?.balance || record.balance)
    const total = Number(record.registration?.final_fee || record.amount_due)
    if (bal <= 0) return '#52c41a' // Green
    if (bal < total) return '#faad14' // Yellow
    return '#ff4d4f' // Red
}

const page = usePage()
const can = (permission) => page.props.auth?.can?.[permission] || true

const updateVerifyStatus = async (id, status) => {
    const loadingMsg = message.loading('Updating status...', 0)
    try {
        await axios.put(`/student-payments/${id}/verify`, { verify_status: status })
        setTimeout(loadingMsg, 0)
        message.success('Payment status updated successfully')
    } catch (error) {
        setTimeout(loadingMsg, 0)
        message.error('Failed to update status')
        console.error(error)
    }
}

const saveGlobalPayment = async (record) => {
    try {
        await axios.post(`/studentpayments/${record.id}`, {
            _method: 'PUT',
            transaction_ref: record.transaction_ref,
            payment_status: record.payment_status,
            payment_method_id: record.payment_method_id,
            remarks: record.remarks
        })
        message.success('បានរក្សាទុក!')
    } catch (e) {
        message.error('បរាជ័យក្នុងការរក្សាទុក')
    }
}

const uploadGlobalReceipt = async (file, record) => {
    const formData = new FormData()
    formData.append('receipt_image', file)
    formData.append('_method', 'PUT')
    try {
        await axios.post(`/studentpayments/${record.id}`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        message.success('បានអាប់ឡូតរូបភាពរួចរាល់!')
        // Ideally we should refresh the specific record image URL, but for simplicity:
        router.reload({ preserveScroll: true })
    } catch (e) {
        message.error('បរាជ័យក្នុងការអាប់ឡូត')
    }
    return false
}
</script>

<template>
    <AuthenticatedLayout header-title="Student Payments Management">
        

     


        <a-form layout="inline" >
            <a-row :gutter="[12, 12]" class="w-full">
                <!-- Search -->
                <a-col :xs="24" :sm="12" :lg="6">    
                    <a-input v-model:value="state.filters.search" placeholder="Search student name, code..." allow-clear @pressEnter="handleSearch" class="w-full rounded-md">
                        <template #prefix><SearchOutlined class="text-blue-500" /></template>
                    </a-input>
                </a-col>

                <!-- Academic Filters -->
                <a-col :xs="12" :sm="6" :lg="3">
                    <a-select v-model:value="state.filters.major_id" placeholder="ជំនាញ (Major)" class="w-full" allow-clear @change="handleSearch">
                        <a-select-option v-for="m in options?.majors || []" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="12" :sm="6" :lg="3">
                    <a-select v-model:value="state.filters.degree_level_id" placeholder="កម្រិត (Degree)" class="w-full" allow-clear @change="handleSearch">
                        <a-select-option v-for="d in options?.degreeLevels || []" :key="d.id" :value="d.id">{{ d.name }}</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="12" :sm="6" :lg="3">
                    <a-select v-model:value="state.filters.year_level" placeholder="ឆ្នាំទី (Year)" class="w-full" allow-clear @change="handleSearch">
                        <a-select-option :value="1">ឆ្នាំទី 1</a-select-option>
                        <a-select-option :value="2">ឆ្នាំទី 2</a-select-option>
                        <a-select-option :value="3">ឆ្នាំទី 3</a-select-option>
                        <a-select-option :value="4">ឆ្នាំទី 4</a-select-option>
                    </a-select>
                </a-col>

                <!-- Payment Status Filters -->
                <a-col :xs="12" :sm="6" :lg="3">
                    <a-select v-model:value="state.filters.payment_status" placeholder="Payment Status" class="w-full" allow-clear @change="handleSearch">
                        <a-select-option value="paid">បានបង់</a-select-option>
                        <a-select-option value="partial">បង់ខ្លះ</a-select-option>
                        <a-select-option value="pending">មិនទាន់បង់</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="12" :sm="6" :lg="3">
                    <a-select v-model:value="state.filters.payment_method_id" placeholder="Payment Method" class="w-full" allow-clear @change="handleSearch">
                        <a-select-option v-for="pm in options?.paymentMethods || []" :key="pm.id" :value="pm.id">{{ pm.name }}</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="12" :sm="6" :lg="3">
                    <a-select v-model:value="state.filters.verify_status" placeholder="Verify Status" class="w-full" allow-clear @change="handleSearch">
                        <a-select-option value="pending">មិនទាន់ផ្ទៀង</a-select-option>
                        <a-select-option value="verified">ផ្ទៀងហើយ</a-select-option>
                        <a-select-option value="rejected">បដិសេធ</a-select-option>
                    </a-select>
                </a-col>

                <!-- Dates -->
                <a-col :xs="24" :sm="12" :lg="6">
                    <a-range-picker v-model:value="state.filters.dates" @change="handleSearch" class="w-full rounded-md" />
                </a-col>
                
                <!-- Exports -->
                <a-col :xs="24" :sm="24" :lg="24" class="text-right mt-2 flex justify-end">
                    <a-space wrap>

                        
 
            <a-button type="primary" @click="createPaymentVisible = true" >
                <DollarOutlined /> បង្កើតការបង់ប្រាក់ថ្មី (Create New Payment)
            </a-button>
                        <PdfExporter :pdfUrl="exportPdfUrl">
                            <template #button-label><span>PDF</span></template>
                        </PdfExporter>
                        <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                            <template #button-label><span>XLS</span></template>
                        </PdfExporter>
                        
 

                        <a-popover  trigger="hover">
    <!-- Trigger Button -->
    <a-button type="primary" ghost>
        របាយការណ៍ហិរញ្ញវត្ថុ (Fin. Reports) <DownOutlined />
    </a-button>

    <!-- Popover Content -->
    <template #content>
        <div style="display: flex; flex-direction: column; gap: 8px; min-width: 200px;">
            
            <PdfExporter :pdfUrl="exportSummaryMajorUrl">
                <template #button-label>Major</template>
            </PdfExporter>
            
            <PdfExporter :pdfUrl="exportTaxReportUrl">
                <template #button-label>ប្រកាសពន្ធ</template>
            </PdfExporter>

            <a-divider style="margin: 4px 0;" />
            
            <PdfExporter :pdfUrl="exportCollectionDailyUrl">
                <template #button-label>ការប្រមូលប្រាក់ប្រចាំថ្ងៃ</template>
            </PdfExporter>

            <PdfExporter :pdfUrl="exportCollectionMonthlyUrl">
                <template #button-label>ការប្រមូលប្រាក់ប្រចាំខែ</template>
            </PdfExporter>

            <a-divider style="margin: 4px 0;" />

            <PdfExporter :pdfUrl="exportStatusPaidUrl">
                <template #button-label>សិស្សបង់រួច</template>
            </PdfExporter>

            <PdfExporter :pdfUrl="exportStatusUnpaidUrl">
                <template #button-label>សិស្សជំពាក់</template>
            </PdfExporter>

            <PdfExporter :pdfUrl="exportOverdueUrl">
                <template #button-label>សិស្សហួសកាលកំណត់</template>
            </PdfExporter>

            <PdfExporter :pdfUrl="exportSemesterUrl">
                <template #button-label>តាមឆមាស</template>
            </PdfExporter>

        </div>
    </template>
</a-popover>


                    </a-space>
                </a-col>
            </a-row>
        </a-form>
        <br>

        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div>
                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">Payment Status: </span>
                <span class="fw-bold">{{ state.filters.payment_status || '............' }}</span>
                <a-divider type="vertical" />
                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">Verify Status: </span>
                <span class="fw-bold">{{ state.filters.verify_status || '............' }}</span>
                <a-divider type="vertical" v-if="state.filters.dates && state.filters.dates.length" />
                <span style="font-family: 'Moul', sans-serif; color: #1890ff;" v-if="state.filters.dates && state.filters.dates.length">Dates: </span>
                <span class="fw-bold" v-if="state.filters.dates && state.filters.dates.length">
                    {{ dayjs(state.filters.dates[0]).format('YYYY-MM-DD') }} - {{ dayjs(state.filters.dates[1]).format('YYYY-MM-DD') }}
                </span>
            </div>
        </div>

        <a-table
                    :scroll="{ x: 'max-content' }"

         :data-source="payments.data" bordered :pagination="{
            current: payments.current_page,
            total: payments.total,
            pageSize: payments.per_page,
            showSizeChanger: true,
            showTotal: (total) => `Total ${total} records`
        }" @change="handleTableChange" row-key="id" size="middle">
            <a-table-column title="id" data-index="id" key="id" :sorter="true" />




            
            <a-table-column :title="$t('avatar')" key="avatar">
               <template #default="{ record }">
                   <a-image v-if="record.student?.user_information?.avatar" :src="`/storage/${record.student?.user_information?.avatar}`"
                        :preview="{
                            src: `/storage/${record.student?.user_information?.avatar}`
                        }" :width="46" :height="46" style="border-radius: 30%; object-fit: cover; aspect-ratio: 1/1;">

                     <template #placeholder>
                           <a-avatar :size="46" shape="square">
                                <template #icon>
                                    {{ record.student?.user_information?.first_name?.charAt(0) }}
                                </template>
                            </a-avatar>
                        </template>
                    </a-image>


                  <a-avatar v-if="!record.student?.user_information?.avatar" :size="46" :src="record.student?.user_information?.avatar
                        ? `/storage/${record.student?.user_information.avatar}`
                        : null" shape="square">
                        <template #icon>
                            {{ record.student?.user_information?.first_name?.charAt(0) }}
                        </template>
                    </a-avatar>
                </template>
            </a-table-column>

            <a-table-column title="Student" key="student">
                <template #default="{ record }">
                    <Link :href="'/students/' + record.student?.id">
                
                     {{ record.student?.code }}
                    </Link>

                
                </template>
            </a-table-column>

              
            <a-table-column :title="t('gender')"
            :filters="[
                { text: t('male'), value: 'male' },
                { text: t('female'), value: 'female' },
                { text: t('other'), value: 'other' }
            ]" :filter-multiple="false" :filtered-value="filters.gender ? [filters.gender] : null"

            >
                <template #default="{ record }">{{ record.student?.user_information ? t(record.student?.user_information.gender) : '...' }}</template>
            </a-table-column>


   

             <a-table-column :title="$t('name')" dataIndex="name" key="name" :sorter="true" :sort-order="filters.sort_field === 'name' ? filters.sort_order : null" >
               <template #default="{ record }">
                   {{ record.student?.user_information?.first_name }} {{ record.student?.user_information?.last_name }}
                </template>
            </a-table-column>




      






                    <a-table-column title="ថ្ងៃខែឆ្នាំកំណើត" key="dob">
                    <template #header>
                        <span><calendar-outlined /> ថ្ងៃខែឆ្នាំកំណើត</span>
                    </template>
                    
                    <template #default="{ record }">
                        <span v-if="record.student?.user_information?.dob">
                        <!-- បង្ហាញជាទម្រង់ DD-MMM-YYYY -->
                        {{ dayjs(record.student?.user_information?.dob).format('DD-MMM-YYYY') }}
                        </span>
                        <span v-else class="text-gray-400">
                            ............
                        </span>
                    </template>
                    </a-table-column>


            <a-table-column title="Major" key="major">
                <template #default="{ record }">
                    {{ record.enrollment?.curriculum?.major_degree_level?.major?.name }}
               
                </template>
            </a-table-column>
            
            
            <a-table-column title="Degree" key="degree_level">
                <template #default="{ record }">
                    {{ record.enrollment?.curriculum?.major_degree_level?.degree_level?.name }}
                </template>
            </a-table-column>


            <a-table-column title="Year" key="year_level">
                <template #default="{ record }">
                    <a-tag color="blue">ឆ្នាំទី {{ record.enrollment?.curriculum?.year_level }}</a-tag>
                </template>
            </a-table-column>


            <a-table-column title="Ref" key="transaction_ref">
                <template #default="{ record }">
                    <a-input v-model:value="record.transaction_ref" size="small" @pressEnter="saveGlobalPayment(record)" @blur="saveGlobalPayment(record)" />
                </template>
            </a-table-column>



            <a-table-column title="Payment Method" key="payment_method_id">
                <template #default="{ record }">
                    <a-select v-model:value="record.payment_method_id" size="small" style="width: 100%" @change="saveGlobalPayment(record)">
                        <a-select-option v-for="pm in options?.paymentMethods || []" :key="pm.id" :value="pm.id">
                            <div class="flex items-center gap-1">
                                <a-avatar v-if="pm.icon" :src="pm.icon" :size="18" />
                                <span>{{ pm.name }}</span>
                            </div>
                        </a-select-option>
                    </a-select>
                </template>
            </a-table-column>

            <a-table-column title="Receipt" key="receipt_image" width="160">
                <template #default="{ record }">
                    <div class="flex items-center gap-2">
                        <a-image v-if="record.receipt_image" :src="`/storage/${record.receipt_image}`" :preview="{ src: `/storage/${record.receipt_image}` }" style=" width: 42px; height: 42px; object-ratio: cover; border-radius: 4px;" />
                        <a-upload :before-upload="(file) => uploadGlobalReceipt(file, record)" :show-upload-list="false">
                            <a-button size="small" shape="circle"><UploadOutlined /></a-button>
                        </a-upload>
                    </div>
                </template>
            </a-table-column>

            <a-table-column title="Fee" key="amount_due">
                <template #default="{ record }">
                    <span class="text-xs text-gray-400">សរុប: {{ formatNumber(record.registration?.final_fee || record.amount_due) }}</span>
                </template>
            </a-table-column>

            <a-table-column title="Paid" key="amount_paid" :sorter="true">
                <template #default="{ record }">
                    <span class="font-bold text-blue-600">
                        បានបង់សរុប: {{ formatNumber((record.registration?.final_fee || record.amount_due) - (record.registration?.balance || record.balance)) }}
                    </span>
                </template>
            </a-table-column>

            <a-table-column title="Balance" key="balance" :sorter="true">
                <template #default="{ record }">
                    <span :style="{ color: getBalanceColor(record) }" class="font-bold">
                        នៅសល់: {{ formatNumber(record.registration?.balance || record.balance) }}
                    </span>
                </template>
            </a-table-column>

            <a-table-column title="Status" key="status">
                <template #default="{ record }">
                    <a-select v-model:value="record.payment_status" size="small" style="width: 100%" @change="saveGlobalPayment(record)">
                        <a-select-option value="paid">✅ បានបង់</a-select-option>
                        <a-select-option value="partial">🟠 បង់ខ្លះ</a-select-option>
                        <a-select-option value="pending">⏳ ជំពាក់</a-select-option>
                    </a-select>
                </template>
            </a-table-column>

            <a-table-column title="Remarks" key="remarks">
                <template #default="{ record }">
                    <a-typography-paragraph v-model:content="record.remarks" editable @endEdit="saveGlobalPayment(record)" style="margin-bottom: 0" />
                </template>
            </a-table-column>
            <a-table-column title="Action" key="action" align="center">
                <template #default="{ record }">
                    <a-space>
                        <CanPermission :can="['edit_studentpayments']">
                            <a-select v-if="can('edit_studentpayments')" v-model:value="record.verify_status" size="small" style="width: 100%" :class="getStatusColor(record.verify_status)" @change="updateVerifyStatus(record.id, record.verify_status)">
                                <a-select-option value="pending">
                                    <a-tag color="blue"> មិនទាន់ផ្ទៀង</a-tag></a-select-option>
                                <a-select-option value="verified">
                                    <a-tag color="green">ផ្ទៀងហើយ</a-tag></a-select-option>
                                <a-select-option value="rejected">
                                    <a-tag color="red"> បដិសេធ</a-tag></a-select-option>
                            </a-select>
                        </CanPermission>

                        <a-tooltip title="បង់លុយបន្ថែម (Pay)">
                            <a-button v-if="record.balance > 0" size="small" type="primary" @click="handleOpenPay(record)">
                                <DollarOutlined /> បង់លុយ
                            </a-button>
                        </a-tooltip>

                        <a-tooltip title="មើលលម្អិត (Detail)">
                            <a-button size="small" type="text" style="color: #1890ff" @click="handleShowDetail(record)"><InfoCircleOutlined /></a-button>
                        </a-tooltip>

                        <a-tooltip title="មើលលម្អិត (Payment Detail)">
                            <a-button size="small" type="text" style="color: #722ed1" @click="router.get(`/studentpayments/${record.id}`)"><EyeOutlined /></a-button>
                        </a-tooltip>

                        <a-tooltip title="Print Invoice">
                            <a-button size="small" type="primary" ghost @click="printInvoice(record.id)"><PrinterOutlined /></a-button>
                        </a-tooltip>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- Create New Payment Modal -->
        <a-modal v-model:open="createPaymentVisible" title="បង្កើតការបង់ប្រាក់ថ្មី (Create New Payment)" :footer="null" destroyOnClose width="600px">
            <div class="py-8 text-center flex flex-col items-center justify-center">
                <div class="bg-gray-50 rounded-full h-24 w-24 flex items-center justify-center mb-4 border-2 border-dashed border-gray-200">
                     <SearchOutlined class="text-3xl text-gray-400" />
                </div>
                <h3 class="text-lg font-bold text-gray-700">ស្វែងរកសិស្សដើម្បីបង់ប្រាក់</h3>
                <p class="text-gray-500 mb-6">សូមវាយបញ្ចូលកូដសិស្ស ឬឈ្មោះមានក្នុងប្រព័ន្ធ ដើម្បីដំណើរការបង់ប្រាក់ចាប់ផ្តើម។</p>
                
                <a-input-search
                    placeholder="វាយបញ្ចូលកូដសិស្ស ឬឈ្មោះ..."
                    enter-button="ស្វែងរកចូលបង់ប្រាក់"
                    size="large"
                    class="max-w-md w-full"
                    :loading="searchStudentLoading"
                    @search="handleStudentSearch"
                />
            </div>
        </a-modal>

        <!-- Pay Modal -->
        <PaymentModal 
            v-model:open="payVisible" 
            :register-id="selectedRegToPay" 
            type="register"
            @success="updateTable"
        />

        <!-- Payment Detail Modal -->
        <a-modal v-model:open="detailVisible" width="600px" :footer="null" centered>
            <template #title>
                <div class="flex items-center gap-2 text-blue-600">
                    <InfoCircleOutlined /> <span>ព័ត៌មានលម្អិតនៃការបង់ប្រាក់</span>
                </div>
            </template>
            <div v-if="selectedPaymentDetail" class="p-2">
                <!-- Student Info Header -->
                <div class="flex items-center gap-4 p-4 bg-blue-50 rounded-lg mb-6">
                    <a-avatar :src="selectedPaymentDetail.student?.user_information?.avatar" :size="64" />
                    <div>
                        <h3 class="text-lg font-bold mb-1">{{ selectedPaymentDetail.student?.user_information?.full_name }}</h3>
                        <a-tag color="blue">{{ selectedPaymentDetail.student?.code }}</a-tag>
                    </div>
                </div>

                <!-- Academic Info -->
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div class="p-3 border rounded-lg">
                        <div class="text-gray-400 text-xs mb-1">ជំនាញ</div>
                        <div class="font-medium">{{ selectedPaymentDetail.enrollment?.curriculum?.major_degree_level?.major?.name }}</div>
                    </div>
                    <div class="p-3 border rounded-lg">
                        <div class="text-gray-400 text-xs mb-1">ឆ្នាំសិក្សា</div>
                        <div class="font-medium">{{ selectedPaymentDetail.enrollment?.curriculum?.academic_year?.name }}</div>
                    </div>
                </div>

                <!-- Financial Summary -->
                <div class="bg-gray-50 p-4 rounded-lg mb-6 border border-dashed">
                    <div class="flex justify-between mb-2">
                        <span class="text-gray-500">តម្លៃសរុប (Fee)</span>
                        <span class="font-bold">{{ formatNumber(selectedPaymentDetail.registration?.final_fee) }}</span>
                    </div>
                    <div class="flex justify-between mb-2">
                        <span class="text-gray-500">បានបង់សរុប (Total Paid)</span>
                        <span class="text-blue-600 font-bold">{{ formatNumber(selectedPaymentDetail.registration?.final_fee - selectedPaymentDetail.registration?.balance) }}</span>
                    </div>
                    <a-divider style="margin: 8px 0" />
                    <div class="flex justify-between items-center">
                        <span class="font-bold">នៅសល់ (Remaining)</span>
                        <span :style="{ color: getBalanceColor(selectedPaymentDetail) }" class="text-xl font-bold">
                            {{ formatNumber(selectedPaymentDetail.registration?.balance) }}
                        </span>
                    </div>
                </div>

                <!-- Latest Payment Content -->
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-400">កាលបរិច្ឆេទ</span>
                        <span>{{ new Date(selectedPaymentDetail.payment_date).toLocaleDateString() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">វិធីសាស្ត្រ</span>
                        <div class="flex items-center gap-1">
                            <a-avatar v-if="selectedPaymentDetail.payment_method?.icon" :src="selectedPaymentDetail.payment_method?.icon" :size="16" />
                            <span>{{ selectedPaymentDetail.payment_method?.name }}</span>
                        </div>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">លេខយោង (Ref)</span>
                        <span class="font-mono">{{ selectedPaymentDetail.transaction_ref || '-' }}</span>
                    </div>
                    <div class="p-3 bg-yellow-50 rounded-lg text-sm text-gray-600" v-if="selectedPaymentDetail.remarks">
                        <div class="text-xs font-bold text-yellow-700 mb-1">ចំណាំ (Remarks):</div>
                        {{ selectedPaymentDetail.remarks }}
                    </div>
                </div>

                <!-- Receipt Preview -->
                <div v-if="selectedPaymentDetail.receipt_image" class="mt-6 text-center">
                    <a-divider>វិក្កយបត្រ (Receipt)</a-divider>
                    <a-image :src="`/storage/${selectedPaymentDetail.receipt_image}`" class="rounded-lg shadow-sm" style="max-height: 200px" />
                </div>
            </div>
        </a-modal>

    </AuthenticatedLayout>
</template>

<style scoped>
.rich-card {
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
}
.rich-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
}
.overflow-y-auto::-webkit-scrollbar {
    width: 4px;
}
.overflow-y-auto::-webkit-scrollbar-thumb {
    background: #e2e8f0;
    border-radius: 10px;
}
</style>
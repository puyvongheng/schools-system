<script setup>
import { reactive, computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()

import { router, Link , usePage } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
  SearchOutlined,
  CalendarOutlined,
  PrinterOutlined,
  FileTextOutlined,
  DownOutlined,
  DollarOutlined,
  UploadOutlined,
  EyeOutlined,
  FilterOutlined,
  InfoCircleOutlined,
  ControlOutlined,
  FilePdfOutlined,
  FileExcelOutlined,
  UndoOutlined
} from '@ant-design/icons-vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import dayjs from 'dayjs'
import axios from 'axios'
import { message } from 'ant-design-vue'
import PaymentModal from '@/Pages/Educational/Student/components/Payment/PaymentModal.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { usePermission } from '@/Pages/Permissions/usePermission'
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue'
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'

const { hasPermission } = usePermission()


const props = defineProps({
    payments: Object,
    summary: Object,
    filters: Object,
    options: Object,
    activities: { type: Array, default: () => [] }
})

const isDisplayModal = ref(false)
const trashedFilter = ref(props.filters?.trashed === 'true')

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
        sort_field: props.filters.sort_field || 'id',
        sort_order: props.filters.sort_order || 'descend',
    }
})

const columns = computed(() => [
    { title: 'ID', dataIndex: 'id', key: 'id', sorter: true,  customFilterDropdown: true },
    { title: t('avatar'), key: 'avatar' },
    { title: 'Student', key: 'student_code',  customFilterDropdown: true },
    { title: t('name'), key: 'name', sorter: true, customFilterDropdown: true },
    { title: t('gender'), key: 'gender',  },
    { title: 'Major', key: 'major', customFilterDropdown: true },
    { title: 'Degree', key: 'degree_level', customFilterDropdown: true },
    { title: 'Year', key: 'year_level', customFilterDropdown: true, },
    { title: 'Ref', key: 'transaction_ref',  customFilterDropdown: true },
    { title: 'Method', key: 'payment_method_id',  customFilterDropdown: true },
    { title: 'Receipt', key: 'receipt_image'},
    { title: 'Fee', key: 'amount_due' },
    { title: 'Paid', key: 'amount_paid', },
    { title: 'Balance', key: 'balance', sorter: true },
    { 
        title: 'Status', 
        key: 'payment_status', 
        customFilterDropdown: true,
    },
    { 
        title: 'Verify', 
        key: 'verify_status', 
        customFilterDropdown: true,
    },
    { title: 'Action', key: 'action', fixed: 'right', align: 'center' }
])

const createPaymentVisible = ref(false)
const payVisible = ref(false)
const detailVisible = ref(false)
const selectedPaymentDetail = ref(null)
const selectedRegToPay = ref(null)
const searchStudentLoading = ref(false)
const activityVisible = ref(false)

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
    if (state.filters.dates?.[0]) params.append('from_date', dayjs(state.filters.dates[0]).format('YYYY-MM-DD'))
    if (state.filters.dates?.[1]) params.append('to_date', dayjs(state.filters.dates[1]).format('YYYY-MM-DD'))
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
        sort_field: state.filters.sort_field,
        sort_order: state.filters.sort_order,
        ...params
    }, {
        preserveState: true,
        replace: true,
        preserveScroll: true
    })
}

const handleSearch = () => updateTable({ page: 1 })

const handleTableChange = (pagination, tableFilters, sorter) => {
    state.filters.payment_status = tableFilters.payment_status ? tableFilters.payment_status[0] : null
    state.filters.verify_status = tableFilters.verify_status ? tableFilters.verify_status[0] : null
    
    updateTable({
        page: pagination.current,
        per_page: pagination.pageSize,
        sort_field: sorter.field,
        sort_order: sorter.order
    })
}

const handleFilterSearch = (confirm) => {
    confirm()
    updateTable({ page: 1 })
}

const resetAllFilters = () => {
    state.filters = {
        search: '',
        payment_status: null,
        verify_status: null,
        due_status: null,
        major_id: null,
        degree_level_id: null,
        year_level: null,
        payment_method_id: null,
        dates: [],
        sort_field: 'id',
        sort_order: 'descend',
    }
    updateTable({ page: 1 })
}

const handleTrashToggle = (checked) => {
    updateTable({ page: 1, trashed: checked ? 'true' : 'false' })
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
        router.reload({ preserveScroll: true })
    } catch (e) {
        message.error('បរាជ័យក្នុងការអាប់ឡូត')
    }
    return false
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('manage_student_payments')">
        <PageHeader 
            :title="t('manage_student_payments')" 
            :sub-title="trashedFilter ? t('trash') : t('student_payments_desc')"
        >
            <template #extra>
                <a-space wrap>
                    <a-input-search
                        v-model:value="state.filters.search"
                        placeholder="Search student or ref..."
                        style="width: 200px"
                        @search="handleSearch"
                        allow-clear
                    />

                    <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button>

                    <BtnCreate @click="createPaymentVisible = true" v-if="hasPermission('edit_studentpayments')" />

                    <BtnActivity @click="activityVisible = true" />
                </a-space>
            </template>
        </PageHeader>

        <a-table
            :scroll="{ x: 'max-content' }"
            :data-source="payments.data" 
            :columns="columns"
            bordered 
            :pagination="{
                current: payments.current_page,
                total: payments.total,
                pageSize: payments.per_page,
                showSizeChanger: true,
                showTotal: (total) => `Total ${total} records`
            }" 
            @change="handleTableChange" 
            row-key="id" 
            size="small"
        >
            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <template v-if="column.key === 'id'">
                        <div class="mb-2 text-xs font-bold text-gray-500 uppercase">Payment Date Range</div>
                        <a-range-picker
                            v-model:value="state.filters.dates"
                            style="width: 250px; margin-bottom: 8px; display: block"
                            @change="handleFilterSearch(confirm)"
                        />
                        <a-button type="link" size="small" @click="resetAllFilters">Reset All</a-button>
                    </template>

                    <template v-if="column.key === 'student_code' || column.key === 'name'">
                        <a-input
                            placeholder="ស្វែងរកឈ្មោះ ឬកូដ..."
                            v-model:value="state.filters.search"
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @pressEnter="handleFilterSearch(confirm)"
                        />
                        <a-row :gutter="8">
                            <a-col :span="12">
                                <a-button type="primary" size="small" block @click="handleFilterSearch(confirm)">
                                    <SearchOutlined /> Search
                                </a-button>
                            </a-col>
                            <a-col :span="12">
                                <a-button size="small" block @click="resetAllFilters">Reset</a-button>
                            </a-col>
                        </a-row>
                    </template>

                    <!-- Ref Search -->
                    <template v-if="column.key === 'transaction_ref'">
                        <a-input
                            placeholder="ស្វែងរកលេខយោង..."
                            v-model:value="state.filters.search"
                            style="width: 200px; margin-bottom: 8px; display: block"
                            @pressEnter="handleFilterSearch(confirm)"
                        />
                        <a-button type="primary" size="small" style="width: 90px; margin-right: 8px" @click="handleFilterSearch(confirm)">
                            Search
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="resetAllFilters">Reset</a-button>
                    </template>

                    <!-- Status Selection -->
                    <template v-if="column.key === 'payment_status'">
                        <a-select
                            v-model:value="state.filters.payment_status"
                            placeholder="ជ្រើសរើសស្ថានភាព"
                            class="w-[200px] mb-2 block"
                            allow-clear
                            @change="handleFilterSearch(confirm)"
                        >
                            <a-select-option value="paid">✅ បានបង់</a-select-option>
                            <a-select-option value="partial">🟠 បង់ខ្លះ</a-select-option>
                            <a-select-option value="pending">⏳ ជំពាក់</a-select-option>
                        </a-select>
                    </template>

                    <!-- Verify Selection -->
                    <template v-if="column.key === 'verify_status'">
                        <a-select
                            v-model:value="state.filters.verify_status"
                            placeholder="ជ្រើសរើសការផ្ទៀងផ្ទាត់"
                            class="w-[200px] mb-2 block"
                            allow-clear
                            @change="handleFilterSearch(confirm)"
                        >
                            <a-select-option value="pending">🔵 មិនទាន់ផ្ទៀង</a-select-option>
                            <a-select-option value="verified">🟢 ផ្ទៀងហើយ</a-select-option>
                            <a-select-option value="rejected">🔴 បដិសេធ</a-select-option>
                        </a-select>
                    </template>

                    <template v-if="['major', 'degree_level', 'year_level', 'payment_method_id'].includes(column.key)">
                        <a-select
                            v-if="column.key === 'major'"
                            v-model:value="state.filters.major_id"
                            placeholder="ជ្រើសរើសជំនាញ"
                            class="w-[200px] mb-2 block"
                            allow-clear
                            @change="handleFilterSearch(confirm)"
                        >
                            <a-select-option v-for="m in options?.majors || []" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                        </a-select>

                        <a-select
                            v-if="column.key === 'degree_level'"
                            v-model:value="state.filters.degree_level_id"
                            placeholder="ជ្រើសរើសកម្រិត"
                            class="w-[200px] mb-2 block"
                            allow-clear
                            @change="handleFilterSearch(confirm)"
                        >
                            <a-select-option v-for="d in options?.degreeLevels || []" :key="d.id" :value="d.id">{{ d.name }}</a-select-option>
                        </a-select>

                        <a-select
                            v-if="column.key === 'year_level'"
                            v-model:value="state.filters.year_level"
                            placeholder="ជ្រើសរើសឆ្នាំទី"
                            class="w-[200px] mb-2 block"
                            allow-clear
                            @change="handleFilterSearch(confirm)"
                        >
                            <a-select-option :value="1">ឆ្នាំទី 1</a-select-option>
                            <a-select-option :value="2">ឆ្នាំទី 2</a-select-option>
                            <a-select-option :value="3">ឆ្នាំទី 3</a-select-option>
                            <a-select-option :value="4">ឆ្នាំទី 4</a-select-option>
                        </a-select>

                        <a-select
                            v-if="column.key === 'payment_method_id'"
                            v-model:value="state.filters.payment_method_id"
                            placeholder="ជ្រើសរើសវិធីសាស្ត្រ"
                            class="w-[200px] mb-2 block"
                            allow-clear
                            @change="handleFilterSearch(confirm)"
                        >
                            <a-select-option v-for="pm in options?.paymentMethods || []" :key="pm.id" :value="pm.id">{{ pm.name }}</a-select-option>
                        </a-select>
                    </template>
                </div>
            </template>

            <template #customFilterIcon="{ filtered, column }">
                <search-outlined v-if="['student_code', 'name', 'transaction_ref'].includes(column.key)" :style="{ color: filtered || (column.key === 'transaction_ref' && state.filters.search) ? '#108ee9' : undefined }" />
                <calendar-outlined v-else-if="column.key === 'id'" :style="{ color: state.filters.dates?.length ? '#108ee9' : undefined }" />
                <filter-outlined v-else-if="['major', 'degree_level', 'year_level', 'payment_method_id', 'payment_status', 'verify_status'].includes(column.key)" :style="{ color: filtered || state.filters[column.key] ? '#108ee9' : undefined }" />
            </template>

            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'avatar'">
                    <AvatarTable 
                        :avatar="record.student?.user_information?.avatar" 
                        :first-name="record.student?.user_information?.first_name"
                        fallback-char="S"
                    />
                </template>

                <template v-if="column.key === 'student_code'">
                    <Link :href="'/students/' + record.student?.id" class="font-bold text-blue-600">
                        {{ record.student?.code }}
                    </Link>
                </template>

                <template v-if="column.key === 'name'">
                    <div class="flex flex-col">
                        <span class="font-medium">{{ record.student?.user_information?.first_name }} {{ record.student?.user_information?.last_name }}</span>
                        <small class="text-gray-400" v-if="record.student?.user_information?.dob">
                            <calendar-outlined /> {{ dayjs(record.student?.user_information?.dob).format('DD-MMM-YYYY') }}
                        </small>
                    </div>
                </template>

                <template v-if="column.key === 'gender'">
                    <a-tag :color="record.student?.user_information?.gender === 'female' ? 'pink' : 'blue'">
                        {{ record.student?.user_information ? t(record.student?.user_information.gender) : '...' }}
                    </a-tag>
                </template>

                <template v-if="column.key === 'major'">
                    <a-flex vertical gap="2" class="text-[11px] leading-tight">
                        <div class="flex gap-1">
                            <span class="text-gray-400 shrink-0">ជំនាញ:</span>
                            <span class="font-bold text-gray-700">{{ record.enrollment?.curriculum?.major_degree_level?.major?.name || '-' }}</span>
                        </div>
                        <div class="flex gap-1">
                            <span class="text-gray-400 shrink-0">ឆ្នាំ:</span>
                            <span class="text-blue-600 font-medium">{{ record.enrollment?.curriculum?.year_level || '-' }}</span>
                        </div>
                        <div class="flex gap-1">
                            <span class="text-gray-400 shrink-0">ជំនាន់:</span>
                            <span class="text-purple-600 font-medium">{{ record.enrollment?.curriculum?.generation?.name || '-' }}</span>
                        </div>
                        <div class="flex gap-1">
                            <span class="text-gray-400 shrink-0">វេនសិក្សា:</span>
                            <span class="text-orange-600 font-medium">{{ record.enrollment?.curriculum?.study_shift?.name || '-' }}</span>
                        </div>
                    </a-flex>
                </template>

                <template v-if="column.key === 'degree_level'">
                    <span class="text-xs">{{ record.enrollment?.curriculum?.major_degree_level?.degree_level?.name || '-' }}</span>
                </template>

                <template v-if="column.key === 'year_level'">
                    <a-tag color="blue">ឆ្នាំទី {{ record.enrollment?.curriculum?.year_level || '-' }}</a-tag>
                </template>

                <template v-if="column.key === 'transaction_ref'">
                    <a-input v-model:value="record.transaction_ref" 
                    :disabled="!hasPermission('edit_studentpayments')"
                    size="small" class="text-xs" @pressEnter="saveGlobalPayment(record)" @blur="saveGlobalPayment(record)" />
                </template>

                <template v-if="column.key === 'payment_method_id'">
                    <a-select v-model:value="record.payment_method_id" 
                    :disabled="!hasPermission('edit_studentpayments')"
                    size="small" style="width: 100%" @change="saveGlobalPayment(record)">
                        <a-select-option v-for="pm in options?.paymentMethods || []" :key="pm.id" :value="pm.id">
                            <div class="flex items-center gap-1">
                                <a-avatar v-if="pm.icon" :src="pm.icon" :size="14" />
                                <span class="text-[10px]">{{ pm.name }}</span>
                            </div>
                        </a-select-option>
                    </a-select>
                </template>

                <template v-if="column.key === 'receipt_image'">
                    <div class="flex items-center gap-2">
                        <a-image v-if="record.receipt_image" :src="`/storage/${record.receipt_image}`" :preview="{ src: `/storage/${record.receipt_image}` }" 
                            style="width: 32px; height: 32px; object-fit: cover; border-radius: 4px;" />
                        <a-upload v-if="hasPermission('edit_studentpayments')" :before-upload="(file) => uploadGlobalReceipt(file, record)" :show-upload-list="false">
                            <a-button size="small" type="text"><UploadOutlined /></a-button>
                        </a-upload>
                    </div>
                </template>

                <template v-if="column.key === 'amount_due'">
                    <span class="text-xs font-medium">{{ formatNumber(record.registration?.final_fee || record.amount_due) }}</span>
                </template>

                <template v-if="column.key === 'amount_paid'">
                    <span class="font-bold text-blue-600 text-xs">
                        {{ formatNumber((record.registration?.final_fee || record.amount_due) - (record.registration?.balance || record.balance)) }}
                    </span>
                </template>

                <template v-if="column.key === 'balance'">
                    <span :style="{ color: getBalanceColor(record) }" class="font-bold text-xs">
                        {{ formatNumber(record.registration?.balance || record.balance) }}
                    </span>
                </template>

                <template v-if="column.key === 'payment_status'">
                    <a-select v-model:value="record.payment_status" 
                    :disabled="!hasPermission('edit_studentpayments')"
                    size="small" style="width: 100%" @change="saveGlobalPayment(record)">
                        <a-select-option value="paid"><span class="text-[10px]">✅ បានបង់</span></a-select-option>
                        <a-select-option value="partial"><span class="text-[10px]">🟠 បង់ខ្លះ</span></a-select-option>
                        <a-select-option value="pending"><span class="text-[10px]">⏳ ជំពាក់</span></a-select-option>
                    </a-select>
                </template>

                <template v-if="column.key === 'verify_status'">
                    <a-select v-model:value="record.verify_status" 
                    :disabled="!hasPermission('edit_studentpayments')"
                    size="small" style="width: 100%" @change="updateVerifyStatus(record.id, record.verify_status)">
                        <a-select-option value="pending"><a-tag size="small" color="blue" class="text-[10px]">មិនទាន់ផ្ទៀង</a-tag></a-select-option>
                        <a-select-option value="verified"><a-tag size="small" color="green" class="text-[10px]">ផ្ទៀងហើយ</a-tag></a-select-option>
                        <a-select-option value="rejected"><a-tag size="small" color="red" class="text-[10px]">បដិសេធ</a-tag></a-select-option>
                    </a-select>
                </template>

                <template v-if="column.key === 'action'">
                    <a-space size="small">
                        <a-tooltip title="Pay" v-if="hasPermission('edit_studentpayments')">
                            <a-button v-if="record.balance > 0" size="small" type="primary" @click="handleOpenPay(record)">
                                <DollarOutlined />
                            </a-button>
                        </a-tooltip>
                        <a-button size="small" type="text" style="color: #1890ff" @click="handleShowDetail(record)"><FileTextOutlined /></a-button>
                        <a-button size="small" type="text" style="color: #722ed1" @click="router.get(`/studentpayments/${record.id}`)"><EyeOutlined /></a-button>
                        <a-button size="small" type="primary" ghost @click="printInvoice(record.id)"><PrinterOutlined /></a-button>
                    </a-space>
                </template>
            </template>
        </a-table>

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

        <PaymentModal 
            v-model:open="payVisible" 
            :register-id="selectedRegToPay" 
            type="registration"
            @success="updateTable"
        />

        <a-modal v-model:open="detailVisible" width="600px" :footer="null" centered>
            <template #title>
                <div class="flex items-center gap-2 text-blue-600">
                    <InfoCircleOutlined /> <span>ព័ត៌មានលម្អិតនៃការបង់ប្រាក់</span>
                </div>
            </template>
            <div v-if="selectedPaymentDetail" class="p-2">
                <div class="flex items-center gap-4 p-4 bg-blue-50 rounded-lg mb-6">
                    <a-avatar :src="selectedPaymentDetail.student?.user_information?.avatar" :size="64" />
                    <div>
                        <h3 class="text-lg font-bold mb-1">{{ selectedPaymentDetail.student?.user_information?.full_name }}</h3>
                        <a-tag color="blue">{{ selectedPaymentDetail.student?.code }}</a-tag>
                    </div>
                </div>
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
                <div v-if="selectedPaymentDetail.receipt_image" class="mt-6 text-center">
                    <a-divider>វិក្កយបត្រ (Receipt)</a-divider>
                    <a-image :src="`/storage/${selectedPaymentDetail.receipt_image}`" class="rounded-lg shadow-sm" style="max-height: 200px" />
                </div>
            </div>
        </a-modal>

        <!-- Activity Log Drawer -->
        <a-drawer
            v-model:open="activityVisible"
            :title="t('activity_log')"
            placement="right"
            :width="750"
        >
            <ActivityTimeline :activities="activities" />
        </a-drawer>

        <!-- ── MODAL: Display Settings ── -->
        <a-modal
            :title="t('settings')"
            v-model:open="isDisplayModal"
            :footer="null"
            width="600px"
        >
            <a-space direction="vertical" :size="16" style="width: 100%">
                <div class="settings-group">
                    <div class="settings-label mb-2 font-bold">{{ t('export_reports') }}</div>
                    <a-row :gutter="[8, 8]">
                        <a-col :span="8">
                            <PdfExporter :pdfUrl="exportPdfUrl">
                                <template #button-label> PDF</template>
                            </PdfExporter>
                        </a-col>
                        <a-col :span="8">
                            <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                                <template #button-label> XLS</template>
                            </PdfExporter>
                        </a-col>
                        <a-col :span="8">
                            <PdfExporter :pdfUrl="exportTaxReportUrl">
                                <template #button-label>ប្រកាសពន្ធ</template>
                            </PdfExporter>
                        </a-col>
                    </a-row>

                    <a-divider dashed style="margin: 12px 0">{{ t('collection_reports') }}</a-divider>
                    
                    <a-row :gutter="[8, 8]">
                        <a-col :span="12">
                            <PdfExporter :pdfUrl="exportCollectionDailyUrl">
                                <template #button-label>ប្រចាំថ្ងៃ (Daily)</template>
                            </PdfExporter>
                        </a-col>
                        <a-col :span="12">
                            <PdfExporter :pdfUrl="exportCollectionMonthlyUrl">
                                <template #button-label>ប្រចាំខែ (Monthly)</template>
                            </PdfExporter>
                        </a-col>
                    </a-row>

                    <a-divider dashed style="margin: 12px 0">{{ t('status_reports') }}</a-divider>

                    <a-row :gutter="[8, 8]">
                        <a-col :span="8">
                            <PdfExporter :pdfUrl="exportStatusPaidUrl">
                                <template #button-label>បង់រួច</template>
                            </PdfExporter>
                        </a-col>
                        <a-col :span="8">
                            <PdfExporter :pdfUrl="exportStatusUnpaidUrl">
                                <template #button-label>ជំពាក់</template>
                            </PdfExporter>
                        </a-col>
                        <a-col :span="8">
                            <PdfExporter :pdfUrl="exportOverdueUrl">
                                <template #button-label>ហួសកំណត់</template>
                            </PdfExporter>
                        </a-col>
                    </a-row>

                    <a-divider dashed style="margin: 12px 0">{{ t('other_reports') }}</a-divider>

                    <a-row :gutter="[8, 8]">
                        <a-col :span="12">
                            <PdfExporter :pdfUrl="exportSummaryMajorUrl">
                                <template #button-label>តាមជំនាញ (Major)</template>
                            </PdfExporter>
                        </a-col>
                        <a-col :span="12">
                            <PdfExporter :pdfUrl="exportSemesterUrl">
                                <template #button-label>តាមឆមាស (Semester)</template>
                            </PdfExporter>
                        </a-col>
                    </a-row>
                </div>

                <a-divider />

                <div class="settings-group flex justify-between items-center">
                    <span class="font-bold">{{ t('trash_view') }}</span>
                    <a-switch
                        v-model:checked="trashedFilter"
                        :checked-children="t('trash')"
                        :un-checked-children="t('no_trash')"
                        @change="handleTrashToggle"
                    />
                </div>
            </a-space>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
</style>






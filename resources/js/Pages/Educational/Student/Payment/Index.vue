<script setup>
import { reactive, computed } from 'vue'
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
  DownOutlined
} from '@ant-design/icons-vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import dayjs from 'dayjs'
import axios from 'axios'
import { message } from 'ant-design-vue'
import BtnView from '@/Pages/components/buttons/BtnView.vue'
import CanPermission from '@/Pages/Permissions/CanPermission.vue'

const props = defineProps({
    payments: Object,
    summary: Object,
    filters: Object
})

const state = reactive({
    filters: {
        search: props.filters.search || '',
        payment_status: props.filters.payment_status || null,
        verify_status: props.filters.verify_status || null,
        due_status: props.filters.due_status || null,
        dates: props.filters.from_date ? [dayjs(props.filters.from_date), dayjs(props.filters.to_date)] : [],
    }
})

const getCleanQueryString = () => {
    const params = new URLSearchParams()
    if (state.filters.search) params.append('search', state.filters.search)
    if (state.filters.payment_status) params.append('payment_status', state.filters.payment_status)
    if (state.filters.verify_status) params.append('verify_status', state.filters.verify_status)
    if (state.filters.due_status) params.append('due_status', state.filters.due_status)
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
</script>

<template>
    <AuthenticatedLayout header-title="Student Payments Management">
      
        <a-form layout="inline" class="mb-3 mt-3">
            <a-row :gutter="[16, 16]" class="w-full">
                <a-col :xs="24" :sm="8" :lg="6">    
                    <a-input v-model:value="state.filters.search" placeholder="Search Code/Name..." allow-clear @pressEnter="handleSearch">
                        <template #prefix><SearchOutlined class="text-gray-400" /></template>
                    </a-input>
                </a-col>
                <a-col :xs="24" :sm="8" :lg="3">
                    <a-select v-model:value="state.filters.payment_status" placeholder="Payment Status" class="w-full" allow-clear @change="handleSearch">
                        <a-select-option value="paid">បានបង់</a-select-option>
                        <a-select-option value="partial">បង់ខ្លះ</a-select-option>
                        <a-select-option value="pending">មិនទាន់បង់</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="24" :sm="8" :lg="3">
                    <a-select v-model:value="state.filters.verify_status" placeholder="Verify Status" class="w-full" allow-clear @change="handleSearch">
                        <a-select-option value="pending">មិនទាន់ផ្ទៀង</a-select-option>
                        <a-select-option value="verified">ផ្ទៀងហើយ</a-select-option>
                        <a-select-option value="rejected">បដិសេធ</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="24" :sm="12" :lg="5">
                    <a-range-picker v-model:value="state.filters.dates" @change="handleSearch" class="w-full" />
                </a-col>
                <a-col :xs="24" :sm="24" :lg="12">
                    <a-space wrap>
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

        <a-table :data-source="payments.data" bordered :pagination="{
            current: payments.current_page,
            total: payments.total,
            pageSize: payments.per_page,
            showSizeChanger: true,
            showTotal: (total) => `Total ${total} records`
        }" @change="handleTableChange" row-key="id" size="middle">
            <a-table-column title="id" data-index="id" key="id" :sorter="true" />
            <a-table-column title="Ref" data-index="transaction_ref" key="transaction_ref" />
            <a-table-column title="Student" key="student">
                <template #default="{ record }">
                    <Link :href="'/students/' + record.student?.id">
                        <div class="font-bold text-indigo-600">{{ record.student?.code }}</div>
                        <div class="text-xs text-gray-500">
                            {{ record.student?.user_information?.first_name }} {{ record.student?.user_information?.last_name }}
                        </div>
                    </Link>
                </template>
            </a-table-column>
            <a-table-column title="Major" key="major">
                <template #default="{ record }">{{ record.major?.name }}</template>
            </a-table-column>

            
              <a-table-column title="payment_method">
                <template #default="{ record }">
                    {{ record.payment_method?.name }}
                        <a-avatar v-if="record.payment_method?.icon" :src="record.payment_method?.icon" :size="34" />
                                     </template>
              </a-table-column>


            <a-table-column title="Receipt" key="receipt_image" width="160">
                <template #default="{ record }">
                      <a-image v-if="record.receipt_image" :src="`/storage/${record.receipt_image}`" :preview="{ src: `/storage/${record.receipt_image}` }" style=" width: 48px; height: 48px; object-fit: cover; border-radius: 8px;" />
                </template>
            </a-table-column>

            <a-table-column title="Paid" key="amount_paid" :sorter="true">
                <template #default="{ record }">
                    <span class="font-bold text-green-600">{{ formatNumber(record.amount_paid) }}</span>
                </template>
            </a-table-column>
            <a-table-column title="Status" key="status">
                <template #default="{ record }">
                    
                  <a-tag v-if="record.payment_status === 'paid'" color="green">
        បង់ហើយ
    </a-tag>

    <a-tag v-else-if="record.payment_status === 'unpaid'" color="red">
        មិនទាន់បង់
    </a-tag>

    <a-tag v-else-if="record.payment_status === 'partial'" color="orange">
        បង់ខ្លះហើយ
    </a-tag>
    
    <!-- Optional: Add a fallback for any unexpected status -->
    <a-tag v-else color="default">
        {{ record.payment_status }}
    </a-tag>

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
                        <a-tooltip title="Print Invoice">
                            <a-button size="small" type="primary" ghost @click="printInvoice(record.id)"><PrinterOutlined /></a-button>
                        </a-tooltip>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>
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
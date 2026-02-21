<script setup>
    import { reactive } from 'vue'
    import { router, Link , usePage } from '@inertiajs/vue3'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
  SearchOutlined,
  UserOutlined,
  CalendarOutlined,
  PrinterOutlined,
  FileTextOutlined,
  CheckCircleOutlined,
  WalletOutlined
} from '@ant-design/icons-vue'


        import PdfExporter from '@/Pages/components/PdfExporter.vue'


    import dayjs from 'dayjs'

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

    // Print Function
    const printInvoice = (id) => {
        // Open PDF in new tab
        window.open(`/invoice/pdf?student_payment_id=${id}`, '_blank');
    }

    const formatNumber = (num) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(num || 0)

    const getStatusColor = (status) => {
        const map = { paid: 'success', partial: 'warning', pending: 'processing', rejected: 'error' }
        return map[status?.toLowerCase()] || 'default'
    }
    import CanPermission from '@/Pages/Permissions/CanPermission.vue'
      // Permissions logic
    const page = usePage()
    const can = (permission) => page.props.auth?.can?.[permission] || true

    import axios from 'axios'
    import { message } from 'ant-design-vue'
import BtnView from '@/Pages/components/buttons/BtnView.vue'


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
        

                <a-row :gutter="[16, 16]" class="mb-6">
                    <!-- Total Due -->
                    <a-col :xs="24" :sm="8">
                    <a-card >
                        <a-statistic 
                        title="Total Due" 
                        :value="summary.total_due" 
                        :precision="2" 
                        :value-style="{ color: '#2563eb', fontWeight: '800' }"
                        >
                        <template #prefix>
                            <file-text-outlined class="p-2 bg-blue-50 rounded-lg text-blue-600 mr-2 text-xl" />
                        </template>
                        </a-statistic>
                    </a-card>
                    </a-col>

                    <!-- Total Paid -->
                    <a-col :xs="24" :sm="8">
                    <a-card>
                        <a-statistic 
                        title="Total Paid" 
                        :value="summary.total_paid" 
                        :precision="2"
                        :value-style="{ color: '#16a34a', fontWeight: '800' }"
                        >
                        <template #prefix>
                            <check-circle-outlined class="p-2 bg-green-50 rounded-lg text-green-600 mr-2 text-xl" />
                        </template>
                        </a-statistic>
                    </a-card>
                    </a-col>

                    <!-- Total Balance -->
                    <a-col :xs="24" :sm="8">
                    <a-card  >
                        <a-statistic 
                        title="Total Balance" 
                        :value="summary.total_balance" 
                        :precision="2"
                        :value-style="{ color: '#dc2626', fontWeight: '800' }"
                        >
                        <template #prefix>
                            <wallet-outlined class="p-2 bg-red-50 rounded-lg text-red-600 mr-2 text-xl" />
                        </template>
                        </a-statistic>
                    </a-card>
                    </a-col>
                </a-row>

                


        <a-form layout="inline" class="mb-3 mt-3">
            <a-row :gutter="[16, 16]">

                <a-col :xs="24" :sm="8"  :lg="6" >    
                   <a-input v-model:value="state.filters.search" placeholder="Search Code/Name..." class="w-64"
                        allow-clear @pressEnter="handleSearch">
                        <template #prefix>
                            <SearchOutlined class="text-gray-400" />
                        </template>
                    </a-input>
                    </a-col>

                    <a-col :xs="24" :sm="8"  :lg="6" >
                    <a-select v-model:value="state.filters.payment_status" placeholder="Payment Status" class="w-40"
                        allow-clear @change="handleSearch">
                        <a-select-option value="paid">Paid</a-select-option>
                        <a-select-option value="partial">Partial</a-select-option>
                       <a-select-option value="pending">Pending</a-select-option>
                    </a-select>
                    </a-col>

                    <a-col :xs="24" :sm="8" :lg="6" >
                    <a-select v-model:value="state.filters.verify_status" placeholder="Payment Status" class="w-40"
                        allow-clear @change="handleSearch">
                        <a-select-option value="pending">pending
                         </a-select-option>
                        <a-select-option value="verified">verified</a-select-option>
                        <a-select-option value="rejected">rejected</a-select-option>
                    </a-select>
                    </a-col>

                    <a-col :xs="24" :sm="8"  :lg="6" >
                  <a-range-picker v-model:value="state.filters.dates" @change="handleSearch" />


                  </a-col>

                      <!-- <a-col :xs="24" :sm="8" :md="6" :lg="3" >
                                    <a-button type="primary" @click="handleSearch">Filter</a-button>

                        </a-col> -->

                        
                            <PdfExporter :pdfUrl="exportPdfUrl" class="w-full">
                                <template #button-label ><span >{{ $t('pdf') }}</span></template>
                            </PdfExporter>

                            <PdfExporter :pdfUrl="exportXlsUrl" :show-drawer="false">
                                <template #button-label><span>{{ $t('xls') }}</span></template>
                            </PdfExporter>



                  </a-row>

                </a-form>
                <br>


                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <div>
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">Payment Status: </span>
                                <span class="fw-bold">
                                     {{
                                       state.filters.payment_status || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />
                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">Verify Status: </span>
                                <span class="fw-bold">
                                     {{
                                       state.filters.verify_status || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />

                                <span style="font-family: 'Moul', sans-serif; color: #1890ff;">Dates: </span>
                                <span class="fw-bold">
                                     {{
                                      dayjs(state.filters.dates[0]).format('YYYY-MM-DD') + ' - ' + dayjs(state.filters.dates[1]).format('YYYY-MM-DD') || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />


                    
                    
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
                            <Link :href="'students/' + record.student?.id">
                            <div class="font-bold text-indigo-600">{{ record.student?.code }}</div>
                           <div class="text-xs text-gray-500">
                                {{ record.student?.user_information?.first_name }} {{
                                    record.student?.user_information?.last_name }}
                            </div>
                            </Link>
                        </template>
                    </a-table-column>

                  <a-table-column title="Major" key="major">
                        <template #default="{ record }">
                            {{ record.major?.name }}

                        </template>
                    </a-table-column>

                  <a-table-column title="Receipt" key="receipt_image" width="160">
                        <template #default="{ record }">
                            <a-space align="center">
                                <!-- Receipt thumbnail -->
                          
                                <!-- Payment method -->
                                <a-space direction="horizontal" size="small">
                                    <a-tag v-if="record.payment_method?.name" color="blue">
                                        {{ record.payment_method.name }}
                                    </a-tag>

                                    <!-- icon could be image path or icon name -->
                                    <a-avatar v-if="record.payment_method?.icon" :src="record.payment_method.icon.startsWith('/')
                                        ? record.payment_method.icon
                                        : `${record.payment_method.icon}`" :size="34" />

                                        <a-image v-if="record.receipt_image" :src="`/storage/${record.receipt_image}`"
                                        :preview="{ src: `/storage/${record.receipt_image}` }" width="48" height="48"
                                        style="object-fit: cover; border-radius: 8px ;width: 48px; height: 48px;" />

                                </a-space>
                            </a-space>
                        </template>
                    </a-table-column>


           

                    
                    
                    

                  <a-table-column title="Paid" key="amount_paid" :sorter="true">
                        <template #default="{ record }">
                           <span class="font-bold text-green-600">{{ formatNumber(record.amount_paid) }}</span>
                        </template>
                    </a-table-column>

                    <a-table-column title="Status" key="status">
                       <template #default="{ record }">
                           <a-tag :color="getStatusColor(record.payment_status)">{{
   record.payment_status?.toUpperCase() }}</a-tag>
                        </template>
                    </a-table-column>

                    <a-table-column title="Action" key="action" align="center">
                        <template #default="{ record }">
                           <a-space>



                              <CanPermission :can="['edit_studentpayments']">

                                    <a-select v-if="can('edit_studentpayments')" v-model:value="record.verify_status"
                                        size="small" style="width: 100%" :class="getStatusColor(record.verify_status)"
                                        @change="updateVerifyStatus(record.id, record.verify_status)">
                                        <a-select-option value="pending">⏳ Pending</a-select-option>
                                        <a-select-option value="verified">✅ Verified</a-select-option>
                                        <a-select-option value="rejected">❌ Rejected</a-select-option>
                                    </a-select>

                            </CanPermission>

                        

                                <a-tooltip title="Print Invoice">
                                    <a-button size="small" type="primary" ghost @click="printInvoice(record.id)">
                                        <PrinterOutlined />
                                    </a-button>
                                </a-tooltip>
                            </a-space>
                        </template>
                   </a-table-column>
                </a-table>
   </AuthenticatedLayout>
</template>
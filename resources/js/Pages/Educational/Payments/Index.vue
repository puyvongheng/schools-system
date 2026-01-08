<script setup>
    import { reactive, watch } from 'vue'
    import { router, Link } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { SearchOutlined, UserOutlined, CalendarOutlined } from '@ant-design/icons-vue'

    const props = defineProps({
        payments: Object,
        summary: Object,
        filters: Object
    })

    const state = reactive({
        filters: {
            search: props.filters.search || '',
            payment_status: props.filters.payment_status || null,
            due_status: props.filters.due_status || null,
            dates: [], // Range picker values
        }
    })

    // --- មុខងារ Update Table (ប្រើរួមសម្រាប់ Filter, Sort, និង Pagination) ---
    const updateTable = (params = {}) => {
        router.get('/studentpayments', {
            search: state.filters.search,
            payment_status: state.filters.payment_status,
            due_status: state.filters.due_status,
            from_date: state.filters.dates?.[0]?.format('YYYY-MM-DD'),
            to_date: state.filters.dates?.[1]?.format('YYYY-MM-DD'),
            per_page: props.payments.per_page,
            sort_field: props.filters.sort_field,
            sort_order: props.filters.sort_order,
            ...params // បញ្ចូលតម្លៃថ្មី (ដូចជា Page ឬ Sorter)
        }, {
            preserveState: true,
            replace: true,
            preserveScroll: true
        })
    }

    // ចុច Filter ឬ Enter
    const handleSearch = () => updateTable({ page: 1 })

    // ពេលប្ដូរទំព័រ ឬ ចុច Sort លើ Table
    const handleTableChange = (pagination, filters, sorter) => {
        updateTable({
            page: pagination.current,
            per_page: pagination.pageSize,
            sort_field: sorter.field,
            sort_order: sorter.order
        })
    }

    // --- Formatting Helpers ---
    const formatNumber = (num) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(num || 0)

    const getStatusColor = (status) => {
        const s = status?.toLowerCase()
        const colorMap = {
            paid: 'success',
            partial: 'warning',
            pending: 'processing',
            verified: 'success',
            rejected: 'error',
        }
        return colorMap[s] || 'default'
    }
</script>

<template>
    <AuthenticatedLayout header-title="Student Payments Management">
        <div class="p-6 bg-gray-50 min-h-screen">

            <a-row :gutter="[16, 16]" class="mb-6">
                <a-col :xs="24" :sm="8">
                    <div class="p-6 rounded-2xl bg-blue-600 text-white shadow-lg transition-transform hover:scale-105">
                        <div class="text-xs uppercase opacity-80 font-bold tracking-wider">Total Due (ទឹកប្រាក់ត្រូវបង់)
                        </div>
                        <div class="text-2xl font-black mt-1">{{ formatNumber(summary.total_due) }}</div>
                    </div>
                </a-col>
                <a-col :xs="24" :sm="8">
                    <div class="p-6 rounded-2xl bg-green-500 text-white shadow-lg transition-transform hover:scale-105">
                        <div class="text-xs uppercase opacity-80 font-bold tracking-wider">Total Paid (បង់រួច)</div>
                        <div class="text-2xl font-black mt-1">{{ formatNumber(summary.total_paid) }}</div>
                    </div>
                </a-col>
                <a-col :xs="24" :sm="8">
                    <div class="p-6 rounded-2xl bg-red-500 text-white shadow-lg transition-transform hover:scale-105">
                        <div class="text-xs uppercase opacity-80 font-bold tracking-wider">Total Balance (ជំពាក់)</div>
                        <div class="text-2xl font-black mt-1">{{ formatNumber(summary.total_balance) }}</div>
                    </div>
                </a-col>
            </a-row>

            <a-card :bordered="false" class="mb-6 rounded-2xl shadow-sm">
                <a-space :size="[12, 16]" wrap>
                    <a-input v-model:value="state.filters.search" placeholder="ស្វែងរកតាមលេខកូដ..."
                        class="w-64 rounded-lg" @pressEnter="handleSearch">
                        <template #prefix>
                            <SearchOutlined class="text-gray-400" />
                        </template>
                    </a-input>

                    <a-select v-model:value="state.filters.payment_status" placeholder="Payment Status" class="w-40"
                        allow-clear @change="handleSearch">
                        <a-select-option value="paid">Paid</a-select-option>
                        <a-select-option value="partial">Partial</a-select-option>
                    </a-select>

                    <a-select v-model:value="state.filters.due_status" placeholder="Due Status" class="w-40" allow-clear
                        @change="handleSearch">
                        <a-select-option value="overdue">🔴 Overdue</a-select-option>
                        <a-select-option value="due_soon">🟡 Due Soon</a-select-option>
                    </a-select>

                    <a-range-picker v-model:value="state.filters.dates" class="rounded-lg" />

                    <a-button type="primary" class="rounded-lg px-6 bg-indigo-600 border-none" @click="handleSearch">
                        <SearchOutlined /> Filter
                    </a-button>
                </a-space>
            </a-card>

            <a-card :bordered="false" class="rounded-2xl shadow-sm overflow-hidden">
                <a-table :data-source="payments.data" bordered :pagination="{
                    current: payments.current_page,
                    total: payments.total,
                    pageSize: payments.per_page,
                    pageSizeOptions: ['10', '20', '30', '40'],
                    showSizeChanger: true,
                    showTotal: (total) => `សរុប ${total} ជួរ`
                }" @change="handleTableChange" row-key="id" size="middle">
                    <a-table-column title="ID" data-index="id" key="id" :width="80"
                        :sorter="true" />

                    <a-table-column title="Student Profile" key="student">
                        <template #default="{ record }">
                            <div class="font-bold text-indigo-600">{{ record.student?.code }}</div>
                            <div class="text-[11px] text-gray-400">{{ record.major?.name }}</div>
                        </template>
                    </a-table-column>
                    <a-table-column title="transaction_ref" key="transaction_ref">
                        <template #default="{ record }">
                            {{ record.transaction_ref }}
                        </template>
                    </a-table-column>

                    

                    <a-table-column title="Amount Paid" key="amount_paid" data-index="amount_paid" :sorter="true">
                        <template #default="{ text }">
                            <span class="font-bold text-green-600">{{ formatNumber(text) }}</span>
                        </template>
                    </a-table-column>

                    <a-table-column title="Balance / Due Date" key="date_due" data-index="date_due" :sorter="true">
                        <template #default="{ record }">
                            <div v-if="record.balance > 0" class="text-red-500 font-bold mb-1">
                                Due: {{ formatNumber(record.balance) }}
                            </div>
                            <div class="text-xs text-gray-400">
                                <CalendarOutlined class="mr-1" /> {{ record.date_due || 'No Date' }}
                            </div>
                        </template>
                    </a-table-column>

                    <a-table-column title="Status" key="status">
                        <template #default="{ record }">
                            <div class="flex flex-col gap-1">
                                <a-tag :color="getStatusColor(record.payment_status)">{{
                                    record.payment_status.toUpperCase() }}</a-tag>
                                <a-tag v-if="record.verify_status" :color="getStatusColor(record.verify_status)">{{
                                    record.verify_status.toUpperCase() }}</a-tag>
                            </div>
                        </template>
                    </a-table-column>

                    <a-table-column title="Payment Date" key="payment_date" data-index="payment_date" :sorter="true">
                        <template #default="{ text }">
                            <span class="text-gray-600">{{ text }}</span>
                        </template>
                    </a-table-column>

                    <a-table-column title="Action" key="action" align="center">
                        <template #default="{ record }">
                            <Link :href="`/studentspage/${record.student_id}`"
                                class="inline-flex items-center px-3 py-1 bg-gray-100 text-gray-700 rounded-lg hover:bg-indigo-600 hover:text-white transition-colors">
                                <UserOutlined class="mr-1" /> Profile
                            </Link>
                        </template>
                    </a-table-column>

                </a-table>
            </a-card>
        </div>
</AuthenticatedLayout>
</template>

<style scoped>

    /* បន្ថែមស្ទីលបន្តិចបន្តួចសម្រាប់ Table Header */
    /* :deep(.ant-table-thead > tr > th) {
        background-color: #fafafa;
        font-weight: 700;
        color: #4b5563;
    } */

    /* ស្ទីលសម្រាប់ Hover Card */
    .rounded-2xl {
        border-radius: 1rem;
    }
</style>
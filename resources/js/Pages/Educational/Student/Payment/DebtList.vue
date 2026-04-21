
<script setup>
import { ref, reactive, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
    SearchOutlined,
    DollarOutlined,
    WarningOutlined,
    PhoneOutlined,
    EyeOutlined,
    ClearOutlined,
    UserOutlined,
    BankOutlined,
    ArrowRightOutlined,
    FilterOutlined,
    CalendarOutlined,
    BookOutlined
} from '@ant-design/icons-vue'
import PageHeader from '@/Pages/components/PageHeader.vue'

const props = defineProps({
    debts: { type: Object, default: () => ({}) },
    debtSummary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({}) }
})

const state = reactive({
    filters: {
        search: props.filters.search || '',
        major_id: props.filters.major_id ? Number(props.filters.major_id) : null,
        year_level: props.filters.year_level ? Number(props.filters.year_level) : null,
        sort_field: props.filters.sort_field || 'registrations_sum_final_fee',
        sort_order: props.filters.sort_order || 'descend',
    }
})

const columns = [
    { title: 'និស្សិត / Student', key: 'student', customFilterDropdown: true },
    { title: 'ឆ្នាំសិក្សា / Academic Year', key: 'academic_year' },
    { title: 'ជំនាញ / Major', key: 'major', customFilterDropdown: true },
    { title: 'ឆ្នាំទី / Year', key: 'year_level', customFilterDropdown: true },
    { title: 'ថ្នាក់សិក្សា / Group', key: 'class_info' },
    { title: 'ស្ថានភាព / Status', key: 'status' },
    { title: 'ទឹកប្រាក់ / Fee Summary', key: 'balance', dataIndex: 'balance', align: 'right', sorter: true },
    { title: '...', key: 'action', align: 'center', width: '80px' }
]

const updateTable = (params = {}) => {
    router.get(route('studentpayments.debts'), {
        search: state.filters.search,
        major_id: state.filters.major_id,
        year_level: state.filters.year_level,
        sort_field: state.filters.sort_field,
        sort_order: state.filters.sort_order,
        ...params
    }, {
        preserveState: true,
        replace: true,
        preserveScroll: true
    })
}

const handleFilterSearch = (confirm) => {
    confirm()
    updateTable({ page: 1 })
}

const resetAllFilters = () => {
    state.filters = {
        search: '',
        major_id: null,
        year_level: null,
    }
    updateTable({ page: 1 })
}

const handleTableChange = (pagination, filters, sorter) => {
    updateTable({
        page: pagination.current,
        sort_field: sorter.field,
        sort_order: sorter.order
    })
}

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0)
</script>

<template>
    <AuthenticatedLayout title="បញ្ជីនិស្សិតជំពាក់ប្រាក់">
        <PageHeader title="បញ្ជីនិស្សិតជំពាក់ប្រាក់សរុប" sub-title="Outstanding Debts Management">
            <template #extra>
                <a-space>
                    <a-input-search 
                        v-model:value="state.filters.search" 
                        placeholder="ស្វែងរកតាម ឈ្មោះ , អត្តលេខ..." 
                        style="width: 250px" 
                        @search="updateTable({ page: 1 })"
                        allow-clear
                        class="premium-search"
                    />
                    <a-button @click="resetAllFilters" danger ghost>
                        <template #icon><ClearOutlined /></template>
                        Reset Filters
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <div class="px-6 pb-12">
            <!-- Stats Summary -->
            <a-row :gutter="24" class="mb-8">
                <a-col :xs="24" :sm="12" :lg="8">
                    <a-card :bordered="false" class="premium-stat-card bg-red-600">
                        <a-flex justify="space-between" align="center">
                            <div>
                                <a-typography-text class="text-white/70 block uppercase text-[10px] font-bold tracking-wider">និស្សិតជំពាក់សរុប / Total Debtors</a-typography-text>
                                <a-typography-title :level="2" class="text-white !m-0 !mt-2">{{ debts.total || 0 }} នាក់</a-typography-title>
                            </div>
                            <div class="stat-icon-wrapper bg-white/20">
                                <WarningOutlined class="text-white text-2xl" />
                            </div>
                        </a-flex>
                    </a-card>
                </a-col>
                
                <a-col :xs="24" :sm="12" :lg="8">
                    <a-card :bordered="false" class="premium-stat-card bg-indigo-600">
                        <a-flex justify="space-between" align="center">
                            <div>
                                <a-typography-text class="text-white/70 block uppercase text-[10px] font-bold tracking-wider">ស្ថានភាព / Debt Status</a-typography-text>
                                <a-typography-title :level="2" class="text-white !m-0 !mt-2">Outstanding</a-typography-title>
                            </div>
                            <div class="stat-icon-wrapper bg-white/20">
                                <DollarOutlined class="text-white text-2xl" />
                            </div>
                        </a-flex>
                    </a-card>
                </a-col>
            </a-row>

            <!-- Main Table Card -->
            <a-card :bordered="false" class="premium-table-card">
                <a-table 
                    :columns="columns" 
                    :data-source="debts.data" 
                    :pagination="{
                        total: debts.total,
                        current: debts.current_page,
                        pageSize: debts.per_page,
                        showSizeChanger: false,
                        showTotal: (total) => `សរុប ${total} នាក់`
                    }"
                    @change="handleTableChange"
                    row-key="id"
                    :scroll="{ x: 1000 }"
                    size="small"
                    bordered
                >
                    <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                        <div style="padding: 12px; min-width: 200px;">
                            <template v-if="column.key === 'student'">
                                <a-input
                                    placeholder="ស្វែងរកឈ្មោះ ឬកូដ..."
                                    v-model:value="state.filters.search"
                                    style="width: 200px; margin-bottom: 8px; display: block"
                                    @pressEnter="handleFilterSearch(confirm)"
                                />
                                <a-space>
                                    <a-button type="primary" size="small" @click="handleFilterSearch(confirm)">Search</a-button>
                                    <a-button size="small" @click="resetAllFilters">Reset</a-button>
                                </a-space>
                            </template>

                            <template v-if="column.key === 'major'">
                                <a-select
                                    v-model:value="state.filters.major_id"
                                    placeholder="ជ្រើសរើសជំនាញ"
                                    class="w-full mb-2 block"
                                    allow-clear
                                    @change="handleFilterSearch(confirm)"
                                >
                                    <a-select-option v-for="m in options?.majors || []" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                </a-select>
                            </template>

                            <template v-if="column.key === 'year_level'">
                                <a-select
                                    v-model:value="state.filters.year_level"
                                    placeholder="ជ្រើសរើសឆ្នាំទី"
                                    class="w-full mb-2 block"
                                    allow-clear
                                    @change="handleFilterSearch(confirm)"
                                >
                                    <a-select-option :value="1">ឆ្នាំទី 1</a-select-option>
                                    <a-select-option :value="2">ឆ្នាំទី 2</a-select-option>
                                    <a-select-option :value="3">ឆ្នាំទី 3</a-select-option>
                                    <a-select-option :value="4">ឆ្នាំទី 4</a-select-option>
                                </a-select>
                            </template>
                        </div>
                    </template>

                    <template #customFilterIcon="{ filtered, column }">
                        <search-outlined v-if="column.key === 'student'" :style="{ color: state.filters.search ? '#108ee9' : undefined }" />
                        <filter-outlined v-else :style="{ color: filtered || state.filters[column.key + '_id'] || state.filters[column.key] ? '#108ee9' : undefined }" />
                    </template>

                    <template #bodyCell="{ column, record }">
                        
                        <!-- Student Column -->
                        <template v-if="column.key === 'student'">
                            <a-flex gap="middle" align="center">
                                <Link :href="`/students/${record.id}`">
                                    <a-avatar 
                                        :src="record.user_information?.avatar ? '/storage/' + record.user_information.avatar : null" 
                                        :size="40"
                                        class="border shadow-sm shrink-0 hover:opacity-80 transition-opacity cursor-pointer"
                                    >
                                        <template #icon><UserOutlined /></template>
                                    </a-avatar>
                                </Link>
                                <Link :href="`/students/${record.id}`">
                                    <a-flex vertical gap="2">
                                        <a-typography-text strong class="text-xs hover:text-blue-600 cursor-pointer">
                                            {{ record.user_information?.full_name || record.user_information?.first_name + ' ' + record.user_information?.last_name }}
                                        </a-typography-text>
                                        <a-tag color="blue" class="w-fit m-0 text-[10px] px-1 font-mono">ID: {{ record.code }}</a-tag>
                                    </a-flex>
                                </Link>
                            </a-flex>
                        </template>

                        <!-- Academic Year -->
                        <template v-else-if="column.key === 'academic_year'">
                             <a-typography-text class="text-xs font-bold">{{ record.latest_enrollment?.curriculum?.academic_year?.name || '-' }}</a-typography-text>
                        </template>

                        <!-- Major Column -->
                        <template v-else-if="column.key === 'major'">
                            <a-flex vertical gap="2">
                                <a-typography-text strong class="text-[11px] leading-tight text-blue-700">
                                    {{ record.latest_enrollment?.curriculum?.major_degree_level?.major?.name || '-' }}
                                </a-typography-text>
                                <a-typography-text type="secondary" class="text-[10px]">
                                    ({{ record.latest_enrollment?.curriculum?.major_degree_level?.degree_level?.name || '-' }})
                                </a-typography-text>
                            </a-flex>
                        </template>

                        <!-- Year Level -->
                        <template v-else-if="column.key === 'year_level'">
                             <a-tag color="purple" class="m-0 text-[10px]">{{ record.latest_enrollment?.curriculum?.year_level || '-' }}</a-tag>
                        </template>

                        <!-- Class Info -->
                        <template v-else-if="column.key === 'class_info'">
                            <a-typography-text type="secondary" class="text-[11px]">
                                {{ record.latest_enrollment?.group || 'មិនទាន់មានថ្នាក់' }}
                            </a-typography-text>
                        </template>

                        <!-- Status Column -->
                        <template v-else-if="column.key === 'status'">
                            <a-tag color="error" class="premium-tag rounded-full px-4 text-[9px]">
                                <template #icon><WarningOutlined /></template>
                                ជំពាក់ / Outstanding
                            </a-tag>
                        </template>

                        <!-- Fee Summary Column -->
                        <template v-else-if="column.key === 'balance'">
                            <a-flex vertical align="end" gap="2" class="text-[11px]">
                                <div class="flex justify-between w-40">
                                    <span class="text-gray-400">សរុប:</span>
                                    <span class="font-bold text-gray-700">{{ formatCurrency(record.amount_due) }}</span>
                                </div>
                                <div class="flex justify-between w-40">
                                    <span class="text-gray-400">បង់រួច:</span>
                                    <span class="font-bold text-green-600">{{ formatCurrency(record.amount_due - record.balance) }}</span>
                                </div>
                                <div class="flex justify-between w-40 pt-1 border-t border-dashed border-red-200">
                                    <span class="text-red-500 font-bold">នៅសល់:</span>
                                    <span class="text-lg font-black text-red-600 leading-none">
                                        {{ formatCurrency(record.balance) }}
                                    </span>
                                </div>
                            </a-flex>
                        </template>

                        <!-- Action Column -->
                        <template v-else-if="column.key === 'action'">
                            <Link :href="`/students/${record.id}`">
                                <a-button type="text" shape="circle">
                                    <template #icon><ArrowRightOutlined class="text-blue-500" /></template>
                                </a-button>
                            </Link>
                        </template>
                    </template>
                    
                    <template #footer>
                        <div class="debt-footer-summary">
                            <a-row :gutter="[24, 16]">
                                <a-col :xs="24" :md="6">
                                    <div class="summary-section main">
                                        <div class="label">ជំពាក់សរុប (Total Debtors)</div>
                                        <div class="value text-red-600">{{ debtSummary.total || 0 }} នាក់</div>
                                        <div class="sub-value text-gray-500">ទឹកប្រាក់សរុប: {{ formatCurrency(debtSummary.total_balance) }}</div>
                                    </div>
                                </a-col>
                                <a-col :xs="24" :md="6">
                                    <div class="summary-section">
                                        <div class="label font-bold mb-2 text-blue-800">តាម ឆ្នាំសិក្សា (By Academic Year)</div>
                                        <div class="summary-tags">
                                            <a-tag v-for="(count, year) in debtSummary.by_year" :key="year" color="blue" class="mb-1">
                                                {{ year }}: <b>{{ count }}</b>
                                            </a-tag>
                                        </div>
                                    </div>
                                </a-col>
                                <a-col :xs="24" :md="6">
                                    <div class="summary-section">
                                        <div class="label font-bold mb-2 text-purple-800">តាម ជំនាញ (By Major)</div>
                                        <div class="summary-tags max-h-24 overflow-y-auto">
                                            <a-tag v-for="(count, major) in debtSummary.by_major" :key="major" color="purple" class="mb-1">
                                                {{ major }}: <b>{{ count }}</b>
                                            </a-tag>
                                        </div>
                                    </div>
                                </a-col>
                                <a-col :xs="24" :md="6">
                                    <div class="summary-section">
                                        <div class="label font-bold mb-2 text-orange-800">តាម ឆ្នាំទី (By Year Level)</div>
                                        <div class="summary-tags">
                                            <a-tag v-for="(count, level) in debtSummary.by_level" :key="level" color="orange" class="mb-1">
                                                ឆ្នាំទី {{ level }}: <b>{{ count }}</b>
                                            </a-tag>
                                        </div>
                                    </div>
                                </a-col>
                            </a-row>
                        </div>
                    </template>
                </a-table>
            </a-card>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.premium-stat-card {
    border-radius: 20px;
    padding: 20px;
    transition: transform 0.3s;
    overflow: hidden;
}

.premium-stat-card:hover {
    transform: translateY(-4px);
}

.stat-icon-wrapper {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.premium-table-card {
    border-radius: 24px;
    box-shadow: 0 10px 40px -15px rgba(0,0,0,0.08);
    overflow: hidden;
}

:deep(.ant-table-thead > tr > th) {
   background-color: rgba(0,0,0,0.01) !important;
   color: #8c8c8c;
   text-transform: uppercase;
   font-size: 10px;
   font-weight: 700;
   letter-spacing: 0.5px;
}

:deep(.ant-table-tbody > tr > td) {
    padding: 12px 16px;
}

.premium-tag {
    font-weight: 600;
    border: none;
}

.premium-search :deep(.ant-input) {
    border-radius: 12px;
}

.debt-footer-summary {
    padding: 16px;
    border-radius: 0 0 24px 24px;
}

.summary-section {
    padding: 8px;
}

.summary-section.main .label {
    font-size: 11px;
    text-transform: uppercase;
    font-weight: bold;
    color: #8c8c8c;
}

.summary-section.main .value {
    font-size: 24px;
    font-weight: 900;
}

.summary-section .label {
    font-size: 12px;
}

.summary-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}


</style>

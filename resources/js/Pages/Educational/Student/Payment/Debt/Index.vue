
<script setup>
import { ref, reactive, computed } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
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
    BookOutlined,
    ControlOutlined,
    FilePdfOutlined,
    UndoOutlined
} from '@ant-design/icons-vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { isDarkMode } from '@/theme/store/theme'

const props = defineProps({
    debts: { type: Object, default: () => ({}) },
    debtSummary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    options: { type: Object, default: () => ({}) }
})

const isDisplayModal = ref(false)
const trashedFilter = ref(props.filters?.trashed === 'true')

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
    { title: t('student'), key: 'student', customFilterDropdown: true },
    { title: t('academic_year'), key: 'academic_year' },
    { title: t('major'), key: 'major', customFilterDropdown: true },
    { title: t('year'), key: 'year_level', customFilterDropdown: true },
    { title: t('class_info'), key: 'class_info' },
    { title: t('status'), key: 'status' },
    { title: t('fee_summary'), key: 'balance', dataIndex: 'balance', align: 'right', sorter: true },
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

const handleTrashToggle = (checked) => {
    updateTable({ page: 1, trashed: checked ? 'true' : 'false' })
}

const handleTableChange = (pagination, filters, sorter) => {
    updateTable({
        page: pagination.current,
        sort_field: sorter.field,
        sort_order: sorter.order
    })
}

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0)

const stats = computed(() => [
    {
        title: 'និស្សិតជំពាក់សរុប',
        value: props.debts.total || 0,
        suffix: 'នាក់',
        icon: WarningOutlined,
        color: '#ef4444',
        trend: 'Debtors',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #4c1d95 0%, #111827 100%)' : 'linear-gradient(135deg, #ffe4e6 0%, #ffffff 100%)'
    },
    {
        title: 'ទឹកប្រាក់ជំពាក់សរុប',
        value: formatCurrency(props.debtSummary.total_balance || 0),
        icon: DollarOutlined,
        color: '#4f46e5',
        trend: 'USD',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #4c1d95 0%, #111827 100%)' : 'linear-gradient(135deg, #ffe4e6 0%, #ffffff 100%)'
    },
    {
        title: 'ឆ្នាំសិក្សាជំពាក់ច្រើន',
        value: Object.keys(props.debtSummary.by_year || {})[0] || '-',
        icon: CalendarOutlined,
        color: '#f59e0b',
        trend: 'Latest',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #4c1d95 0%, #111827 100%)' : 'linear-gradient(135deg, #ffe4e6 0%, #ffffff 100%)'
    },
    {
        title: 'ជំនាញជំពាក់ច្រើន',
        value: Object.keys(props.debtSummary.by_major || {}).length || 0,
        suffix: 'ជំនាញ',
        icon: BookOutlined,
        color: '#10b981',
        trend: 'Majors',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #4c1d95 0%, #111827 100%)' : 'linear-gradient(135deg, #ffe4e6 0%, #ffffff 100%)'
    }
])
</script>

<template>
    <AuthenticatedLayout :title="t('total_student_debts_list')">
        <PageHeader 
            :title="t('total_student_debts_list')" 
            :sub-title="trashedFilter ? t('trash') : t('outstanding_debts_management')"
        >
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
                    
                    <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button>

                    <a-button @click="resetAllFilters" danger ghost>
                        <template #icon><ClearOutlined /></template>
                        Reset Filters
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <div class="px-6 pb-12">
            <!-- Stats Summary -->
                <DashboardStats :stats="stats" />
           

            <!-- Main Table Card -->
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
                                    <AvatarTable 
                                        :avatar="record.user_information?.avatar" 
                                        :first-name="record.user_information?.first_name"
                                        fallback-char="S"
                                        :size="40"
                                    />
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
        </div>

        <!-- ── MODAL: Display Settings ── -->
        <a-modal
            :title="t('settings')"
            v-model:open="isDisplayModal"
            :footer="null"
        >
            <a-space direction="vertical" :size="16" style="width: 100%">
                <PdfExporter :pdfUrl="route('studentpayments.debts.pdf', state.filters)">
          {{ $t('pdf') }}
                </PdfExporter>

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







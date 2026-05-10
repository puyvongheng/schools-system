<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import VueApexCharts from 'vue3-apexcharts'
import {
    LeftOutlined,
    FilterOutlined,
    PieChartOutlined,
    BarChartOutlined,
    SyncOutlined,
    TableOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    stats: Array,
    filters: Object
})

const selectedYear = ref(props.filters.year)
const isRefreshing = ref(false)
const viewMode = ref('chart') // 'chart' or 'table'
const chartType = ref('bar') // 'bar' or 'pie'

const handleYearChange = (year) => {
    isRefreshing.value = true
    router.get(route('dashboard.tuition.distribution'), { year }, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isRefreshing.value = false)
    })
}

const columns = [
    { title: 'កញ្ចប់សិក្សាចំណាត់ថ្នាក់', dataIndex: 'name', key: 'name' },
        { title: 'ចំនួនសិស្ស (Students)', dataIndex: 'count', key: 'count', align: 'center', sorter: (a, b) => a.count - b.count },
    { title: 'ចំណូលរំពឹងទុក (Expected Revenue)', dataIndex: 'revenue', key: 'revenue', align: 'right', sorter: (a, b) => a.revenue - b.revenue }
]

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0)

const totalStudents = computed(() => props.stats.reduce((acc, curr) => acc + curr.count, 0))
const totalExpectedRevenue = computed(() => props.stats.reduce((acc, curr) => acc + curr.revenue, 0))

// Bar Chart Options
const barChartOptions = computed(() => ({
    chart: { type: 'bar', background: 'transparent', toolbar: { show: true } },
    plotOptions: { 
        bar: { 
            borderRadius: 4, 
            horizontal: false, // Vertical bar is better for a full page
            columnWidth: '45%',
            dataLabels: { position: 'top' }
        } 
    },
    dataLabels: { 
        enabled: true, 
        offsetY: -20,
        style: { colors: [token.value.colorText], fontSize: '12px' } 
    },
    colors: ['#3b82f6'],
    xaxis: { 
        categories: props.stats.map(t => t.name),
        labels: { 
            style: { colors: token.value.colorTextDescription },
             trim: true,
             maxHeight: 120
        }
    },
    yaxis: {
        title: { text: "ចំនួនសិស្ស (Students)" },
        labels: { style: { colors: token.value.colorText } }
    },
    tooltip: { theme: 'light' }
}))

// Pie/Donut Chart Options
const pieChartOptions = computed(() => ({
    chart: { type: 'donut', background: 'transparent' },
    labels: props.stats.map(t => t.name),
    plotOptions: {
        pie: {
            donut: { size: '65%' }
        }
    },
    dataLabels: { enabled: true },
    legend: { position: 'right' }
}))

const chartSeries = computed(() => {
    if (chartType.value === 'pie') {
        return props.stats.map(t => t.count)
    }
    return [{
        name: 'ចំនួនសិស្សចុះឈ្មោះ (Registered Students)',
        data: props.stats.map(t => t.count)
    }]
})

</script>

<template>
    <AuthenticatedLayout title="របាយការណ៍បែងចែកសិស្សតាមកញ្ចប់សិក្សា">
        <div class="max-w-7xl mx-auto p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <div class="flex items-center gap-3">
                    <Link :href="route('dashboard')">
                        <a-button shape="circle" class="shadow-sm">
                            <LeftOutlined />
                        </a-button>
                    </Link>
                    <div>
                        <h1 class="text-2xl font-bold mb-1 text-blue-900 font-moul">ចំនួនសិស្សចុះឈ្មោះតាមកញ្ចប់សិក្សា</h1>
                        <p class="text-gray-500 m-0">របាយការណ៍បែងចែកយោងតាមឆ្នាំសិក្សា និងជំនាញ</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 bg-gray-50 p-2 rounded-xl border border-gray-200">
                    <div class="flex items-center gap-2 px-2 border-r border-gray-200">
                        <FilterOutlined class="text-blue-500" />
                        <span class="text-gray-600 font-medium">Academic Year</span>
                    </div>
                    <a-select v-model:value="selectedYear" @change="handleYearChange" :loading="isRefreshing" style="width: 120px" :bordered="false" class="font-bold">
                        <a-select-option v-for="y in [2024, 2025, 2026, 2027]" :key="y" :value="y">{{ y }}</a-select-option>
                    </a-select>
                    <a-button type="text" shape="circle" @click="handleYearChange(selectedYear)">
                        <SyncOutlined :spin="isRefreshing" />
                    </a-button>
                </div>
            </div>

            <!-- Summaries -->
            <a-row :gutter="24">
                <a-col :span="12">
                    <div class="bg-gradient-to-br from-blue-50 to-white border border-blue-100 p-6 rounded-2xl flex items-center justify-between shadow-sm">
                        <div>
                            <div class="text-blue-500 font-bold mb-2 uppercase text-xs tracking-wider">សិស្សសរុបប្រចាំឆ្នាំ</div>
                            <div class="text-3xl font-black text-blue-900">{{ totalStudents }} នាក់</div>
                        </div>
                        <div class="w-14 h-14 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 text-2xl shadow-inner">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                </a-col>
                <a-col :span="12">
                    <div class="bg-gradient-to-br from-green-50 to-white border border-green-100 p-6 rounded-2xl flex items-center justify-between shadow-sm">
                        <div>
                            <div class="text-green-600 font-bold mb-2 uppercase text-xs tracking-wider">ចំណូលរំពឹងទុក (Expected Revenue)</div>
                            <div class="text-3xl font-black text-green-800">{{ formatCurrency(totalExpectedRevenue) }}</div>
                        </div>
                        <div class="w-14 h-14 rounded-full bg-green-100 flex items-center justify-center text-green-600 text-2xl shadow-inner">
                            <DollarOutlined />
                        </div>
                    </div>
                </a-col>
            </a-row>

            <!-- Main Content Container -->
            <a-card class="rounded-2xl shadow-sm border-gray-100 overflow-hidden" :body-style="{ padding: '0px' }">
                
                <!-- Toolbar -->
                <div class="border-b border-gray-100 p-4 bg-gray-50 flex justify-between items-center">
                    <a-radio-group v-model:value="viewMode" option-type="button" button-style="solid">
                        <a-radio-button value="chart"><BarChartOutlined /> ក្រាហ្វិក (Chart)</a-radio-button>
                        <a-radio-button value="table"><TableOutlined /> តារាង (Data Table)</a-radio-button>
                    </a-radio-group>
                    
                    <a-radio-group v-model:value="chartType" option-type="button" size="small" v-if="viewMode === 'chart'">
                        <a-radio-button value="bar"><BarChartOutlined /> Column</a-radio-button>
                        <a-radio-button value="pie"><PieChartOutlined /> Donut</a-radio-button>
                    </a-radio-group>
                </div>

                <div class="p-6">
                    <!-- Chart View -->
                    <div v-show="viewMode === 'chart'" class="min-h-[500px]">
                        <VueApexCharts 
                            v-if="stats.length > 0"
                            :type="chartType === 'pie' ? 'donut' : 'bar'" 
                            :height="chartType === 'pie' ? 500 : 500" 
                            :options="chartType === 'pie' ? pieChartOptions : barChartOptions" 
                            :series="chartSeries" 
                        />
                        <a-empty v-else description="មិនមានទិន្នន័យចុះឈ្មោះនៅក្នុងឆ្នាំនេះទេ" class="py-20" />
                    </div>

                    <!-- Table View -->
                    <div v-show="viewMode === 'table'">
                        <a-table 
                            :columns="columns" 
                            :data-source="stats" 
                            :pagination="false"
                            bordered
                            row-key="name"
                            size="middle"
                        >
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'name'">
                                    <span class="font-bold text-gray-700">{{ record.name }}</span>
                                </template>
                                <template v-else-if="column.key === 'count'">
                                    <a-tag color="blue" class="font-bold text-sm">{{ record.count }} នាក់</a-tag>
                                </template>
                                <template v-else-if="column.key === 'revenue'">
                                    <span class="text-green-600 font-bold">{{ formatCurrency(record.revenue) }}</span>
                                </template>
                            </template>
                            <template #summary>
                                <a-table-summary fixed>
                                    <a-table-summary-row class="bg-gray-50">
                                        <a-table-summary-cell :index="0"><span class="font-bold uppercase text-right block pr-4">សរុប (Total)</span></a-table-summary-cell>
                                        <a-table-summary-cell :index="1" class="text-center"><span class="font-black text-blue-600 text-lg">{{ totalStudents }} នាក់</span></a-table-summary-cell>
                                        <a-table-summary-cell :index="2" class="text-right"><span class="font-black text-green-600 text-lg">{{ formatCurrency(totalExpectedRevenue) }}</span></a-table-summary-cell>
                                    </a-table-summary-row>
                                </a-table-summary>
                            </template>
                        </a-table>
                    </div>
                </div>

            </a-card>

        </div>
    </AuthenticatedLayout>
</template>







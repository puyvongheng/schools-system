<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import VueApexCharts from 'vue3-apexcharts'
import {
    LeftOutlined,
    SyncOutlined,
    DollarOutlined,
    PieChartOutlined,
    BarChartOutlined,
    HistoryOutlined,
    ArrowUpOutlined,
    ArrowDownOutlined,
    FilterOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    chart: Object,
    totals: Object,
    filters: Object
})

const selectedYear = ref(props.filters.year)
const isRefreshing = ref(false)

const handleYearChange = (year) => {
    isRefreshing.value = true
    router.get(route('dashboard.financial.distribution'), { year }, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isRefreshing.value = false)
    })
}

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0)

const chartOptions = computed(() => ({
    chart: { type: 'bar', background: 'transparent', toolbar: { show: true } },
    plotOptions: { bar: { horizontal: false, columnWidth: '55%', borderRadius: 6, dataLabels: { position: 'top' } } },
    dataLabels: { 
        enabled: true, 
        offsetY: -20,
        formatter: (val) => val === 0 ? '' : '$' + (val/1000).toFixed(1) + 'k',
        style: { colors: [token.value.colorText], fontSize: '10px' } 
    },
    colors: ['#3b82f6', '#10b981'], // Expected vs Collected
    xaxis: { 
        categories: props.chart.labels,
        labels: { style: { colors: token.value.colorTextDescription } }
    },
    yaxis: {
        title: { text: "Amount (USD)" },
        labels: { 
            formatter: (val) => formatCurrency(val),
            style: { colors: token.value.colorText }
        }
    },
    legend: { position: 'top', horizontalAlign: 'right' },
    tooltip: { theme: 'light' }
}))

const chartSeries = computed(() => [
    { name: 'ចំណូលរំពឹងទុក (Expected Fees)', data: props.chart.expected },
    { name: 'ចំណូលទទួលបានជាក់ស្តែង (Collected)', data: props.chart.collected }
])

</script>

<template>
    <AuthenticatedLayout title="របាយការណ៍ហិរញ្ញវត្ថុ និងប្រាក់ចំណូល">
        <div class="max-w-7xl mx-auto p-4 md:p-6 space-y-6 font-kantumruy">

            <!-- Header -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <div class="flex items-center gap-3">
                    <Link :href="route('dashboard')">
                        <a-button shape="circle" class="shadow-sm">
                            <LeftOutlined />
                        </a-button>
                    </Link>
                    <div>
                        <h1 class="text-2xl font-bold mb-1 text-emerald-900 font-moul leading-tight">របាយការណ៍ហិរញ្ញវត្ថុ និងប្រាក់ចំណូល</h1>
                        <p class="text-gray-500 m-0">ត្រួតពិនិត្យតុល្យភាពរវាង ចំណូលរំពឹងទុក និង ចំណូលទទួលបានជាក់ស្តែង</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 bg-gray-50 p-2 rounded-xl border border-gray-200">
                    <div class="flex items-center gap-2 px-2 border-r border-gray-200">
                        <FilterOutlined class="text-emerald-500" />
                        <span class="text-gray-600 font-medium">ឆ្នាំថវិកា</span>
                    </div>
                    <a-select v-model:value="selectedYear" @change="handleYearChange" :loading="isRefreshing" style="width: 120px" :bordered="false" class="font-bold">
                        <a-select-option v-for="y in [2024, 2025, 2026, 2027]" :key="y" :value="y">{{ y }}</a-select-option>
                    </a-select>
                    <a-button type="text" shape="circle" @click="handleYearChange(selectedYear)">
                        <SyncOutlined :spin="isRefreshing" />
                    </a-button>
                </div>
            </div>

            <!-- KPI Cards -->
            <a-row :gutter="[24, 24]">
                <a-col :xs="24" :md="8">
                    <div class="bg-blue-50 border border-blue-100 p-6 rounded-2xl flex items-center justify-between shadow-sm overflow-hidden relative">
                         <div class="absolute -right-4 -bottom-4 text-blue-100 text-6xl opacity-40"><DollarOutlined /></div>
                        <div>
                            <div class="text-blue-500 font-bold mb-2 uppercase text-xs tracking-wider">ចំណូលរំពឹងទុកសរុប (Expected)</div>
                            <div class="text-3xl font-black text-blue-900">{{ formatCurrency(totals.expected) }}</div>
                            <div class="text-blue-400 text-xs mt-1">គិតតាមការចុះឈ្មោះរបស់សិស្ស</div>
                        </div>
                    </div>
                </a-col>
                <a-col :xs="24" :md="8">
                    <div class="bg-emerald-50 border border-emerald-100 p-6 rounded-2xl flex items-center justify-between shadow-sm overflow-hidden relative">
                        <div class="absolute -right-4 -bottom-4 text-emerald-100 text-6xl opacity-40"><ArrowUpOutlined /></div>
                        <div>
                            <div class="text-emerald-500 font-bold mb-2 uppercase text-xs tracking-wider">ចំណូលប្រមូលបាន (Collected)</div>
                            <div class="text-3xl font-black text-emerald-900">{{ formatCurrency(totals.collected) }}</div>
                            <div class="text-emerald-400 text-xs mt-1">ប្រាក់បានបង់ និងប្តូរវិក្កយបត្ររួច</div>
                        </div>
                    </div>
                </a-col>
                <a-col :xs="24" :md="8">
                    <div class="bg-rose-50 border border-rose-100 p-6 rounded-2xl flex items-center justify-between shadow-sm overflow-hidden relative">
                        <div class="absolute -right-4 -bottom-4 text-rose-100 text-6xl opacity-40"><ArrowDownOutlined /></div>
                        <div>
                            <div class="text-rose-500 font-bold mb-2 uppercase text-xs tracking-wider">ប្រាក់ជំពាក់សរុប (Net Debt)</div>
                            <div class="text-3xl font-black text-rose-900">{{ formatCurrency(totals.debt) }}</div>
                            <div class="text-rose-400 text-xs mt-1">ប្រាក់ដែលនៅមានក្នុងបញ្ជីវាត់</div>
                        </div>
                    </div>
                </a-col>
            </a-row>

            <!-- Chart Card -->
            <a-card class="rounded-2xl shadow-sm border-gray-100" title="ស្ថិតិហិរញ្ញវត្ថុប្រចាំខែ">
                <template #extra>
                    <a-tag color="processing">Monthly Trend</a-tag>
                </template>
                <div class="p-4 overflow-hidden">
                    <VueApexCharts 
                        type="bar" 
                        height="450" 
                        :options="chartOptions" 
                        :series="chartSeries" 
                    />
                </div>
            </a-card>

            <!-- Bottom Note -->
            <div class="bg-amber-50 rounded-xl p-4 border border-amber-100 flex items-start gap-3">
                 <HistoryOutlined class="text-amber-600 text-xl mt-1" />
                 <div>
                    <h4 class="text-amber-800 font-bold m-0 p-0">សម្គាល់ពីទិន្នន័យ</h4>
                    <p class="text-amber-700 text-xs m-0 mt-1">
                        ចំណូលរំពឹងទុក ត្រូវបានគណនាដោយផ្អែកលើ តម្លៃកញ្ចប់សិក្សាដកជាមួយភាគរយបញ្ចុះតម្លៃរបស់សិស្សម្នាក់ៗ។
                        ចំណូលទទួលបានជាក់ស្តែង គឺរាប់តែកញ្ចប់ថវិកាណាដែលត្រូវបានបង់រួច និងបានឆ្លងកាត់ការពិនិត្យ (Verified) ដោយលោកគណនេយ្យករតែប៉ុណ្ណោះ។
                    </p>
                 </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-kantumruy { font-family: 'Kantumruy Pro', sans-serif; }
.font-moul { font-family: 'Moul', cursive; }
</style>







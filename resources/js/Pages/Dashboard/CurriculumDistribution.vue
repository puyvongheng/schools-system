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
    filters: Object,
    options: Object
})

const selectedYear = ref(props.filters.year)
const selectedSemester = ref(props.filters.semester_id)
const selectedShift = ref(props.filters.shift_id)
const selectedMajor = ref(props.filters.major_id)

const isRefreshing = ref(false)
const viewMode = ref('chart') // 'chart' or 'table'
const chartType = ref('bar') // 'bar' or 'pie'

const handleFilterChange = () => {
    isRefreshing.value = true
    router.get(route('dashboard.curriculum.distribution'), { 
        year: selectedYear.value,
        semester_id: selectedSemester.value,
        shift_id: selectedShift.value,
        major_id: selectedMajor.value
    }, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isRefreshing.value = false)
    })
}

const columns = [
    { title: 'ជំនាញ និងកម្រិតសិក្សា (Major & Degree)', dataIndex: 'name', key: 'name' },
    { title: 'ព័ត៌មានលម្អិត (Details)', dataIndex: 'details', key: 'details' },
    { title: 'ចំនួនសិស្ស (Students)', dataIndex: 'count', key: 'count', align: 'center', sorter: (a, b) => a.count - b.count }
]

const totalStudents = computed(() => props.stats.reduce((acc, curr) => acc + curr.count, 0))
const emptyClassesCount = computed(() => props.stats.filter(item => item.count === 0).length)

// Bar Chart Options
const barChartOptions = computed(() => ({
    chart: { type: 'bar', background: 'transparent', toolbar: { show: true } },
    plotOptions: { 
        bar: { 
            borderRadius: 4, 
            horizontal: true, // Switched to horizontal for easier reading of long names
            dataLabels: { position: 'top' }
        } 
    },
    dataLabels: { 
        enabled: true, 
        offsetX: 20,
        formatter: (val) => val === 0 ? '0' : val,
        style: { colors: [token.value.colorText], fontSize: '11px' } 
    },
    colors: ['#8b5cf6'],
    xaxis: { 
        categories: props.stats.map(t => t.name),
        labels: { 
            style: { colors: token.value.colorTextDescription }
        }
    },
    yaxis: {
        labels: { style: { colors: token.value.colorText, fontSize: '11px' } }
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
        name: 'ចំនួនសិស្សកំពុងរៀន (Active Students)',
        data: props.stats.map(t => t.count)
    }]
})

</script>

<template>
    <AuthenticatedLayout title="របាយការណ៍បែងចែកសិស្សតាមថ្នាក់សិក្សា (Curriculums)">
        <div class="max-w-7xl mx-auto p-4 md:p-6 space-y-6">

            <!-- Header -->
            <div class="flex flex-col gap-6 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div class="flex items-center gap-3">
                        <Link :href="route('dashboard')">
                            <a-button shape="circle" class="shadow-sm">
                                <LeftOutlined />
                            </a-button>
                        </Link>
                        <div>
                            <h1 class="text-2xl font-bold mb-1 text-purple-900 font-moul leading-tight">សិស្សចុះឈ្មោះតាមកម្មវិធីសិក្សា</h1>
                            <p class="text-gray-500 m-0">របាយការណ៍លម្អិតបែងចែកតាមថ្នាក់រៀន ជំនាន់ និងវេនសិក្សា</p>
                        </div>
                    </div>
                </div>

                <!-- Comprehensive Filters Row -->
                <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-5 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-200">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-bold text-gray-500 uppercase ml-1">Academic Year</label>
                        <a-select v-model:value="selectedYear" @change="handleFilterChange" :loading="isRefreshing" class="w-full">
                            <a-select-option v-for="y in [2024, 2025, 2026, 2027]" :key="y" :value="y">{{ y }}</a-select-option>
                        </a-select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-bold text-gray-500 uppercase ml-1">Semester</label>
                        <a-select v-model:value="selectedSemester" @change="handleFilterChange" :loading="isRefreshing" placeholder="All Semesters" allow-clear class="w-full">
                            <a-select-option v-for="item in options.semesters" :key="item.id" :value="item.id">{{ item.name }}</a-select-option>
                        </a-select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-bold text-gray-500 uppercase ml-1">Study Shift</label>
                        <a-select v-model:value="selectedShift" @change="handleFilterChange" :loading="isRefreshing" placeholder="All Shifts" allow-clear class="w-full">
                            <a-select-option v-for="item in options.shifts" :key="item.id" :value="item.id">{{ item.name }}</a-select-option>
                        </a-select>
                    </div>

                    <div class="flex flex-col gap-1 md:col-span-1 lg:col-span-1">
                        <label class="text-xs font-bold text-gray-500 uppercase ml-1">Major</label>
                        <a-select v-model:value="selectedMajor" @change="handleFilterChange" :loading="isRefreshing" placeholder="All Majors" allow-clear class="w-full">
                            <a-select-option v-for="item in options.majors" :key="item.id" :value="item.id">{{ item.name }}</a-select-option>
                        </a-select>
                    </div>
                    
                    <div class="flex items-end">
                        <a-button type="primary" block @click="handleFilterChange" class="bg-purple-600">
                            <SyncOutlined :spin="isRefreshing" /> Refresh
                        </a-button>
                    </div>
                </div>
            </div>

            <!-- Summaries -->
            <a-row :gutter="[24, 24]">
                <a-col :xs="24" :sm="12" :lg="16">
                    <div class="bg-gradient-to-br from-purple-50 to-white border border-purple-100 p-6 rounded-2xl flex items-center justify-between shadow-sm h-full">
                        <div>
                            <div class="text-purple-500 font-bold mb-2 uppercase text-xs tracking-wider">សិស្សមានវត្តមានរៀនសរុប</div>
                            <div class="text-4xl font-black text-purple-900">{{ totalStudents }} <span class="text-lg font-normal opacity-60">នាក់</span></div>
                        </div>
                        <div class="w-16 h-16 rounded-full bg-purple-100 flex items-center justify-center text-purple-600 text-3xl shadow-inner">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                    </div>
                </a-col>
                <a-col :xs="24" :sm="12" :lg="8">
                    <div class="bg-gradient-to-br from-orange-50 to-white border border-orange-100 p-6 rounded-2xl flex items-center justify-between shadow-sm h-full">
                        <div>
                            <div class="text-orange-500 font-bold mb-2 uppercase text-xs tracking-wider">កម្មវិធីសិក្សាមិនទាន់ដំនើរការ</div>
                            <div class="text-3xl font-black text-orange-900">{{ emptyClassesCount }} <span class="text-sm font-normal opacity-60 text-orange-700">កម្មវិធីសិក្សា (០ នាក់)</span></div>
                        </div>
                        <div class="w-16 h-16 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 text-3xl shadow-inner">
                            <i class="fa-solid fa-folder-open"></i>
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
                        <a-empty v-else description="មិនមានទិន្នន័យសិក្សានៅក្នុងឆ្នាំនេះទេ" class="py-20" />
                    </div>

                    <!-- Table View -->
                    <div v-show="viewMode === 'table'">
                        <a-table 
                            :columns="columns" 
                            :data-source="stats" 
                            :pagination="false"
                            bordered
                            row-key="id"
                            size="middle"
                        >
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'name'">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-700" :class="{'opacity-50 text-gray-400': record.count === 0}">{{ record.name }}</span>
                                        <a-tag v-if="record.count === 0" color="orange" class="text-[10px] px-1 leading-4">មិនទាន់មានសិស្ស</a-tag>
                                    </div>
                                </template>
                                <template v-if="column.key === 'details'">
                                    <span class="text-gray-500 text-sm" :class="{'opacity-50': record.count === 0}">{{ record.details }}</span>
                                </template>
                                <template v-else-if="column.key === 'count'">
                                    <a-tag v-if="record.count > 0" color="purple" class="font-bold text-sm">{{ record.count }} នាក់</a-tag>
                                    <span v-else class="text-gray-400 font-bold">---</span>
                                </template>
                            </template>
                            <template #summary>
                                <a-table-summary fixed>
                                    <a-table-summary-row class="bg-gray-50">
                                        <a-table-summary-cell :index="0" :colSpan="2"><span class="font-bold uppercase text-right block pr-4">សរុប (Total)</span></a-table-summary-cell>
                                        <a-table-summary-cell :index="2" class="text-center"><span class="font-black text-purple-600 text-lg">{{ totalStudents }} នាក់</span></a-table-summary-cell>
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







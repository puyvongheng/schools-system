<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import {
    UserAddOutlined,
    TeamOutlined,
    BankOutlined,
    BarChartOutlined,
    DollarCircleOutlined,
    ClockCircleOutlined,
    LineChartOutlined,
    PieChartOutlined,
    FilterOutlined,
    RightOutlined,
    ArrowUpOutlined,
    SyncOutlined
} from '@ant-design/icons-vue'
import VueApexCharts from 'vue3-apexcharts'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import KpiStatsCard from '../Partials/KpiStatsCard.vue'
import RecentPayments from './components/RecentPayments.vue'
import RecentStudentsApplicant from './components/RecentStudentsApplicant.vue'
import AOS from 'aos'
import 'aos/dist/aos.css'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    recentPayments: { type: Array, default: () => [] },
    recentApplicants: { type: Array, default: () => [] },
    total: { type: Object, default: () => ({}) },
    charts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({ year: new Date().getFullYear() }) }
})

const selectedYear = ref(props.filters.year)
const isRefreshing = ref(false)

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})

const handleYearChange = (year) => {
    isRefreshing.value = true
    router.get(route('dashboard'), { year }, { 
        preserveState: true, 
        preserveScroll: true,
        onFinish: () => (isRefreshing.value = false)
    })
}

// KPI Stats
const stats = computed(() => [
    {
        title: 'អ្នកដាក់ពាក្យសរុប',
        value: props.total.totalApplicants,
        suffix: 'នាក់',
        icon: UserAddOutlined,
        color: '#6366f1',
        trend: '+12%',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
    {
        title: 'សិស្សចុះឈ្មោះសរុប',
        value: props.total.totalStudents,
        suffix: 'នាក់',
        icon: TeamOutlined,
        color: '#10b981',
        trend: '+5%',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: 'ចំណូលសរុប ($)',
        value: Number(props.total.totalRevenue).toLocaleString(),
        icon: DollarCircleOutlined,
        color: '#f59e0b',
        trend: '+8%',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
    },
    {
        title: 'ពាក្យកំពុងរង់ចាំ',
        value: props.total.pendingApplicants,
        suffix: 'ច្បាប់',
        icon: ClockCircleOutlined,
        color: '#ef4444',
        trend: 'High',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #450a0a 0%, #111827 100%)' : 'linear-gradient(135deg, #fee2e2 0%, #ffffff 100%)'
    }
])

// 1. Monthly Performance Chart
const monthlyChartOptions = computed(() => ({
    chart: { 
        id: 'monthly-performance', 
        toolbar: { show: false }, 
        zoom: { enabled: false },
        fontFamily: 'Inter, sans-serif',
        background: 'transparent',
    },
    theme: { mode: isDarkMode.value ? 'dark' : 'light' },
    colors: ['#6366f1', '#10b981'],
    plotOptions: { bar: { borderRadius: 8, columnWidth: '35%' } },
    dataLabels: { enabled: false },
    stroke: { width: [0, 4], curve: 'smooth', dashArray: [0, 0] },
    xaxis: { 
        categories: props.charts.monthly.labels,
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { colors: token.value.colorTextDescription } }
    },
    grid: { borderColor: isDarkMode.value ? '#374151' : '#f1f5f9', strokeDashArray: 4 },
    yaxis: [
        { 
            title: { text: 'អ្នកចុះឈ្មោះ (នាក់)', style: { color: '#6366f1' } },
            labels: { style: { colors: token.value.colorTextDescription } }
        },
        { 
            opposite: true, 
            title: { text: 'ចំណូល ($)', style: { color: '#10b981' } },
            labels: { style: { colors: token.value.colorTextDescription } }
        }
    ],
    markers: { size: 5, strokeWidth: 3, hover: { size: 7 } },
    legend: { 
        position: 'top', 
        horizontalAlign: 'right', 
        markers: { radius: 12 },
        labels: { colors: token.value.colorText }
    },
    tooltip: { theme: isDarkMode.value ? 'dark' : 'light', x: { show: true }, shared: true }
}))

const monthlyChartSeries = computed(() => [
    { name: 'អ្នកចុះឈ្មោះ', type: 'column', data: props.charts.monthly.registrations },
    { name: 'ចំណូលដែលទទួលបាន', type: 'line', data: props.charts.monthly.revenue }
])

// 2. Major Distribution
const majorChartOptions = computed(() => ({
    chart: { background: 'transparent' },
    theme: { mode: isDarkMode.value ? 'dark' : 'light' },
    labels: props.charts.majors.map(m => m.name),
    colors: ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#3b82f6'],
    legend: { 
        position: 'bottom', 
        fontSize: '12px',
        labels: { colors: token.value.colorText }
    },
    plotOptions: { 
        pie: { 
            donut: { 
                size: '75%', 
                labels: { 
                    show: true, 
                    value: { color: token.value.colorText },
                    total: { 
                        show: true, 
                        label: 'សរុប', 
                        color: token.value.colorTextDescription,
                        formatter: (w) => w.globals.seriesTotals.reduce((a, b) => a + b, 0) 
                    } 
                } 
            } 
        } 
    },
    stroke: { show: false },
    dataLabels: { enabled: true, dropShadow: { enabled: false } }
}))

const majorChartSeries = computed(() => props.charts.majors.map(m => m.count))

const statusChartOptions = computed(() => ({
    chart: { background: 'transparent' },
    theme: { mode: isDarkMode.value ? 'dark' : 'light' },
    labels: props.charts.applicantStatus.map(s => s.status.toUpperCase()),
    colors: ['#fbbf24', '#10b981', '#ef4444', '#6366f1'],
    legend: { 
        position: 'bottom',
        labels: { colors: token.value.colorText }
    },
    stroke: { width: 0 }
}))
const statusChartSeries = computed(() => props.charts.applicantStatus.map(s => s.count))
</script>

<template>
    <AuthenticatedLayout :header-title="$t('Dashboard')">
        <div class="dashboard-wrapper" >
            <!-- HEADER SECTION -->
            <div class="glass-header" data-aos="fade-down" :style="{ background: isDarkMode ? 'rgba(31, 41, 55, 0.8)' : 'rgba(255, 255, 255, 0.8)', borderColor: token.colorBorderSecondary }">
                <div class="header-content">
                    <div class="welcome-text">
                        <h1 class="font-moul" :style="{ color: token.colorPrimary }">ផ្ទាំងគ្រប់គ្រងទិន្នន័យ (Smart Dashboard)</h1>
                        <div class="breadcrumb-mini">
                            <span :style="{ color: token.colorTextDescription }">ទិដ្ឋភាពទូទៅនៃដំណើរការសាលារបស់អ្នកសម្រាប់ឆ្នាំ {{ selectedYear }}</span>
                        </div>
                    </div>
                    <div class="header-actions">
                        <div class="year-filter-pill" :style="{ background: token.colorBgContainer, borderColor: token.colorBorder }">
                            <FilterOutlined :style="{ color: token.colorPrimary }" />
                            <span class="label" :style="{ color: token.colorTextDescription }">ឆ្នាំសិក្សា:</span>
                            <a-select v-model:value="selectedYear" @change="handleYearChange" :loading="isRefreshing">
                                <a-select-option v-for="y in [2024, 2025, 2026]" :key="y" :value="y">{{ y }}</a-select-option>
                            </a-select>
                        </div>
                        <a-button type="primary" shape="circle" class="refresh-btn" @click="handleYearChange(selectedYear)">
                            <template #icon><SyncOutlined :spin="isRefreshing"/></template>
                        </a-button>
                    </div>
                </div>
            </div>

            <!-- STATS GRID -->
            <div class="stats-grid">
                <div v-for="(stat, i) in stats" :key="i" class="modern-stat-card" data-aos="zoom-in" :data-aos-delay="i * 100" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                    <div class="card-bg" :style="{ background: stat.bg }"></div>
                    <div class="card-content">
                        <div class="top-row">
                            <div class="stat-icon" :style="{ color: stat.color, background: `${stat.color}15` }">
                                <component :is="stat.icon" />
                            </div>
                            <div class="trend-tag" :style="{ color: stat.color, background: `${stat.color}15` }">
                                <ArrowUpOutlined v-if="stat.trend.includes('%')" /> {{ stat.trend }}
                            </div>
                        </div>
                        <div class="bottom-row">
                            <span class="stat-label" :style="{ color: token.colorTextDescription }">{{ stat.title }}</span>
                            <div class="stat-value-wrap">
                                <h2 class="stat-value" :style="{ color: token.colorTextHeading }">{{ stat.value }}</h2>
                                <span class="stat-suffix" v-if="stat.suffix" :style="{ color: token.colorTextDescription }">{{ stat.suffix }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-decor" :style="{ background: stat.color }"></div>
                </div>
            </div>

            <!-- CHARTS SECTION -->
            <div class="charts-row">
                <!-- Main Analytics -->
                <div class="analytics-main" data-aos="fade-right">
                    <div class="chart-container glass-card" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                        <div class="container-header" :style="{ borderBottomColor: token.colorBorderSecondary }">
                            <h3 class="container-title" :style="{ color: token.colorTextHeading }"><LineChartOutlined class="icon" /> និន្នាការចុះឈ្មោះ និងចំណូលប្រចាំខែ</h3>
                            <a-tag color="blue">Live Analytics</a-tag>
                        </div>
                        <div class="chart-wrapper">

                            
                            <VueApexCharts type="line" height="400" :options="monthlyChartOptions" :series="monthlyChartSeries" />
                        </div>
                    </div>
                </div>

                <!-- Sideway Analytics -->
                <div class="analytics-side" data-aos="fade-left">
                    <div class="chart-container glass-card mb-6" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                        <div class="container-header" :style="{ borderBottomColor: token.colorBorderSecondary }">
                            <h3 class="container-title" :style="{ color: token.colorTextHeading }"><PieChartOutlined class="icon" /> អត្រាសិស្សតាមជំនាញ</h3>
                        </div>
                        <div class="chart-wrapper flex justify-center py-4">
                            <VueApexCharts type="donut" width="100%" height="280" :options="majorChartOptions" :series="majorChartSeries" />
                        </div>
                    </div>
                    <br>
                    <div class="chart-container glass-card flex-1 m" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                        <div class="container-header" :style="{ borderBottomColor: token.colorBorderSecondary }">
                            <h3 class="container-title" :style="{ color: token.colorTextHeading }"><BarChartOutlined class="icon" /> ស្ថានភាពអ្នកដាក់ពាក្យ</h3>
                        </div>
                        <div class="chart-wrapper flex justify-center py-4">
                            <VueApexCharts type="pie" width="100%" height="280" :options="statusChartOptions" :series="statusChartSeries" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- DATA TABLES SECTION -->
            <div class="data-row" data-aos="fade-up">
                <div class="table-card glass-card" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                    <div class="card-head">
                        <div class="head-left">
                            <span class="indicator blue"></span>
                            <h3 class="table-title" :style="{ color: token.colorTextHeading }">អ្នកដាក់ពាក្យថ្មីៗ</h3>
                        </div>
                        <a-button type="link" @click="() => router.get('/educational/public-register/applicants')">
                            មើលទាំងអស់ <RightOutlined />
                        </a-button>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <RecentStudentsApplicant :applicants="recentApplicants" />
                    </div>
                </div>

                <div class="table-card glass-card" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                    <div class="card-head">
                        <div class="head-left">
                            <span class="indicator green"></span>
                            <h3 class="table-title" :style="{ color: token.colorTextHeading }">ចំណូលដែលបានផ្ទៀងផ្ទាត់</h3>
                        </div>
                        <a-button type="link" @click="() => router.get('/educational/students/payment')">
                            មើលទាំងអស់ <RightOutlined />
                        </a-button>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <RecentPayments :payments="recentPayments" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.dashboard-wrapper { padding: 30px; min-height: 100vh; position: relative; }

/* Header Styling */
.glass-header { 
    backdrop-filter: blur(10px); 
    padding: 24px 34px; 
    border-radius: 24px; 
    border: 1px solid; 
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.03);
}
.header-content { display: flex; justify-content: space-between; align-items: center; }
.font-moul { font-size: 26px; margin: 0; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.05)); }
.header-actions { display: flex; gap: 15px; align-items: center; }
.year-filter-pill { 
    border: 1px solid; 
    padding: 6px 16px; 
    border-radius: 50px; 
    display: flex; 
    align-items: center; 
    gap: 12px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
}
.year-filter-pill .label { font-weight: 600; font-size: 13px; }
.year-filter-pill :deep(.ant-select-selector) { border: none !important; background: transparent !important; box-shadow: none !important; }

/* Stats Grid */
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; margin-bottom: 30px; }
.modern-stat-card { 
    height: 180px; 
    position: relative; 
    border-radius: 28px; 
    overflow: hidden; 
    border: 1px solid;
    box-shadow: 0 10px 25px rgba(0,0,0,0.05);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    cursor: default;
}
.modern-stat-card:hover { transform: translateY(-8px); box-shadow: 0 15px 35px rgba(0,0,0,0.08); }
.card-bg { position: absolute; inset: 0; opacity: 0.8; z-index: 1; }
.card-content { position: relative; z-index: 2; padding: 24px; display: flex; flex-direction: column; justify-content: space-between; height: 100%; }
.top-row { display: flex; justify-content: space-between; align-items: center; }
.stat-icon { width: 48px; height: 48px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
.trend-tag { padding: 4px 12px; border-radius: 50px; font-size: 12px; font-weight: 700; display: flex; align-items: center; gap: 4px; }
.bottom-row { display: flex; flex-direction: column; }
.stat-label { font-size: 14px; font-weight: 600; margin-bottom: 4px; opacity: 0.8; }
.stat-value-wrap { display: flex; align-items: baseline; gap: 6px; }
.stat-value { font-size: 32px; font-weight: 850; margin: 0; }
.stat-suffix { font-size: 15px; font-weight: 600; }
.card-decor { position: absolute; bottom: -20px; right: -20px; width: 80px; height: 80px; border-radius: 50%; opacity: 0.05; transition: 0.3s; }
.modern-stat-card:hover .card-decor { transform: scale(3); opacity: 0.08; }

/* Charts Layout */
.charts-row { display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 30px; }
.glass-card { border-radius: 30px; border: 1px solid; box-shadow: 0 10px 30px rgba(0,0,0,0.04); }
.chart-container { display: flex; flex-direction: column; overflow: hidden; }
.container-header { padding: 24px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid; }
.container-title { font-size: 17px; font-weight: 800; display: flex; align-items: center; gap: 10px; margin: 0; }
.container-title .icon { color: #6366f1; }
.chart-wrapper { padding: 20px; }

/* Tables Layout */
.data-row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
.table-card { overflow: hidden; transition: 0.3s; }
.card-head { padding: 20px 24px; display: flex; justify-content: space-between; align-items: center; }
.head-left { display: flex; align-items: center; gap: 12px; }
.indicator { width: 10px; height: 10px; border-radius: 50%; }
.indicator.blue { background: #6366f1; }
.indicator.green { background: #10b981; }
.table-title { font-size: 16px; font-weight: 800; margin: 0; }

@media (max-width: 1200px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .charts-row { grid-template-columns: 1fr; }
    .data-row { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
    .stats-grid { grid-template-columns: 1fr; }
    .header-content { flex-direction: column; align-items: flex-start; gap: 15px; }
}
</style>

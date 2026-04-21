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
    SyncOutlined,
    WarningOutlined,
    SolutionOutlined
} from '@ant-design/icons-vue'
import VueApexCharts from 'vue3-apexcharts'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import RecentPayments from './components/RecentPayments.vue'
import RecentStudentsApplicant from './components/RecentStudentsApplicant.vue'

import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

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
})

const handleYearChange = (year) => {
    isRefreshing.value = true
    router.get(route('dashboard'), { year }, { 
        preserveState: true, 
        preserveScroll: true,
        only: ['recentPayments', 'recentApplicants', 'total', 'charts', 'filters'],
        onFinish: () => (isRefreshing.value = false)
    })
}

// KPI Stats
const stats = computed(() => [
    {
        title: t('dashboard.total_applicants'),
        value: props.total.totalApplicants,
        suffix: t('dashboard.people'),
        icon: UserAddOutlined,
        color: '#6366f1',
        trend: '+12%',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
    {
        title: t('dashboard.total_students'),
        value: props.total.totalStudents,
        suffix: t('dashboard.people'),
        icon: TeamOutlined,
        color: '#10b981',
        trend: '+5%',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: t('dashboard.total_revenue'),
        value: Number(props.total.totalRevenue).toLocaleString(),
        icon: DollarCircleOutlined,
        color: '#f59e0b',
        trend: '+8%',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
    },
    {
        title: t('dashboard.pending_applicants'),
        value: props.total.pendingApplicants,
        suffix: t('dashboard.apps_unit'),
        icon: ClockCircleOutlined,
        color: '#ef4444',
        trend: 'High',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #450a0a 0%, #111827 100%)' : 'linear-gradient(135deg, #fee2e2 0%, #ffffff 100%)'
    },
    {
        title: 'បំណុលសរុប (Total Debt)',
        value: '$' + Number(props.total.totalDebt).toLocaleString(),
        icon: WarningOutlined,
        color: '#f43f5e',
        trend: 'Unpaid',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #4c1d95 0%, #111827 100%)' : 'linear-gradient(135deg, #ffe4e6 0%, #ffffff 100%)'
    },
    {
        title: 'គ្រូបង្រៀនសរុប (Total Teachers)',
        value: props.total.totalTeacher,
        suffix: 'នាក់',
        icon: SolutionOutlined,
        color: '#8b5cf6',
        trend: 'Active',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #312e81 0%, #111827 100%)' : 'linear-gradient(135deg, #ede9fe 0%, #ffffff 100%)'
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
            title: { text: t('dashboard.chart_y1_applicants'), style: { color: '#6366f1' } },
            labels: { style: { colors: token.value.colorTextDescription } }
        },
        { 
            opposite: true, 
            title: { text: t('dashboard.chart_y2_revenue'), style: { color: '#10b981' } },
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
    tooltip: { theme: isDarkMode.value ? 'dark' : 'light', x: { show: true }, shared: true },
    responsive: [
        {
            breakpoint: 768,
            options: {
                plotOptions: { bar: { columnWidth: '60%' } },
                yaxis: [
                    { labels: { show: false }, title: { style: { fontSize: '10px' } } },
                    { opposite: true, labels: { show: false }, title: { style: { fontSize: '10px' } } }
                ],
                legend: { position: 'bottom', horizontalAlign: 'center' }
            }
        }
    ]
}))

const monthlyChartSeries = computed(() => [
    { name: t('dashboard.chart_leg_applicants'), type: 'column', data: props.charts.monthly.registrations },
    { name: t('dashboard.chart_leg_revenue'), type: 'line', data: props.charts.monthly.revenue }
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
                        label: t('dashboard.chart_total'), 
                        color: token.value.colorTextDescription,
                        formatter: (w) => w.globals.seriesTotals.reduce((a, b) => a + b, 0) 
                    } 
                } 
            } 
        } 
    },
    stroke: { show: false },
    dataLabels: { enabled: true, dropShadow: { enabled: false } },
    responsive: [
        {
            breakpoint: 768,
            options: {
                legend: { position: 'bottom', fontSize: '10px' }
            }
        }
    ]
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
    stroke: { width: 0 },
    responsive: [
        {
            breakpoint: 768,
            options: {
                legend: { position: 'bottom', fontSize: '10px' }
            }
        }
    ]
}))
const statusChartSeries = computed(() => props.charts.applicantStatus.map(s => s.count))

// 3. Tuition Fees Stats (Horizontal Bar)
const tuitionChartOptions = computed(() => ({
    chart: { type: 'bar', background: 'transparent', toolbar: { show: false } },
    theme: { mode: isDarkMode.value ? 'dark' : 'light' },
    colors: ['#0ea5e9'],
    plotOptions: { 
        bar: { 
            borderRadius: 4, 
            horizontal: true,
            dataLabels: { position: 'top' }
        } 
    },
    dataLabels: { 
        enabled: true, 
        offsetX: 20,
        style: { colors: [token.value.colorText] } 
    },
    stroke: { width: 0 },
    xaxis: { 
        categories: props.charts.tuitionFees.map(t => t.name),
        labels: { style: { colors: token.value.colorTextDescription } }
    },
    yaxis: {
        labels: { style: { colors: token.value.colorText, fontSize: '12px', fontWeight: 500 } }
    },
    grid: { show: false },
}))
const tuitionChartSeries = computed(() => [{
    name: 'ចំនួនសិស្ស (Students)',
    data: props.charts.tuitionFees.map(t => t.count)
}])

// 4. Financial Status (Stacked Bar)
const financialSummaryChartOptions = computed(() => ({
    chart: { type: 'bar', stacked: true, background: 'transparent', toolbar: { show: false } },
    theme: { mode: isDarkMode.value ? 'dark' : 'light' },
    colors: ['#10b981', '#f43f5e'], // Green for Collected, Red for Debt
    plotOptions: { bar: { horizontal: false, columnWidth: '55%', borderRadius: 6 } },
    dataLabels: { enabled: false },
    xaxis: { 
        categories: props.charts.monthly.labels,
        labels: { style: { colors: token.value.colorTextDescription } }
    },
    yaxis: { labels: { show: false } },
    grid: { show: false },
    legend: { position: 'top', horizontalAlign: 'right' },
    tooltip: { theme: 'dark' }
}))

const financialSummaryChartSeries = computed(() => {
    const collected = props.charts.monthly.revenue;
    const expected = props.charts.monthly.expected || Array(12).fill(0);
    const debt = expected.map((exp, i) => Math.max(0, exp - (collected[i] || 0)));
    
    return [
        { name: 'ប្រាក់បានបង់រួច (Collected)', data: collected },
        { name: 'ប្រាក់ជំពាក់ (Debt)', data: debt }
    ]
})

</script>

<template>
    <AuthenticatedLayout :header-title="$t('Dashboard')">
        <transition name="page-header" appear>
      <a-card :bordered="false" class="dashboard-header-card">
  <a-row justify="space-between" align="middle">
    
    <!-- LEFT: Title + Subtitle -->
    <a-col>
      <a-space direction="vertical" size="small">
        <a-typography-title
       
        >
          {{ t('dashboard.title') }}
        </a-typography-title>

        <a-typography-text type="secondary">
          {{ t('dashboard.subtitle') }} {{ selectedYear }}
        </a-typography-text>
      </a-space>
    </a-col>

    <!-- RIGHT: Actions -->
    <a-col>
      <a-space align="center" size="middle">
        
        <!-- Year Filter -->
        <a-space
          style="padding: 6px 12px; border-radius: 8px;"
          :style="{
            background: token.colorBgContainer,
            border: `1px solid ${token.colorBorder}`
          }"
        >
          <FilterOutlined :style="{ color: token.colorPrimary }" />

          <a-typography-text type="secondary">
            {{ t('dashboard.academic_year') }}
          </a-typography-text>

          <a-select
            v-model:value="selectedYear"
            style="min-width: 100px"
            :loading="isRefreshing"
            @change="handleYearChange"
          >
            <a-select-option
              v-for="y in [2024, 2025, 2026]"
              :key="y"
              :value="y"
            >
              {{ y }}
            </a-select-option>
          </a-select>
        </a-space>

        <!-- Refresh Button -->
        <a-button
          type="primary"
          shape="circle"
          @click="handleYearChange(selectedYear)"
        >
          <template #icon>
            <SyncOutlined :spin="isRefreshing" />
          </template>
        </a-button>

      </a-space>
    </a-col>

  </a-row>
</a-card>
        </transition>

<br>

            <!-- STATS GRID -->
            <a-row :gutter="[24, 24]" >
                <a-col v-for="(stat, i) in stats" :key="i" :xs="24" :sm="12" :lg="6">
                    <transition name="stat-card" appear>
                        <a-card 
                            v-memo="[stat.value, isDarkMode]" 
                            class="modern-antd-stat-card" 
                            :bordered="true"
                            :body-style="{ padding: '24px', position: 'relative', overflow: 'hidden' }"
                            :style="{ transitionDelay: `${i * 100}ms` }"
                        >
                            <div class="card-bg-overlay" :style="{ background: stat.bg }"></div>
                            <div class="card-main-content">
                                <a-flex justify="space-between" align="center" class="mb-4">
                                    <div class="stat-icon-wrapper" :style="{ color: stat.color, background: `${stat.color}15` }">
                                        <component :is="stat.icon" />
                                    </div>
                                    <a-tag :color="stat.color === '#ef4444' ? 'error' : 'success'" class="trend-pill">
                                        <ArrowUpOutlined v-if="stat.trend.includes('%')" /> {{ stat.trend }}
                                    </a-tag>
                                </a-flex>
                                <a-typography-text type="secondary" class="stat-label-text">{{ stat.title }}</a-typography-text>
                                <div class="stat-value-container">
                                    <a-typography-title :level="2" class="m-0 stat-number">{{ stat.value }}</a-typography-title>
                                    <a-typography-text v-if="stat.suffix" type="secondary" class="stat-suffix-text">{{ stat.suffix }}</a-typography-text>
                                </div>
                            </div>
                        </a-card>
                    </transition>
                </a-col>
            </a-row>

            

            <!-- CHARTS SECTION -->
            <transition name="fade-up" appear>
            <a-row :gutter="[24, 24]" class="mt-8">
                <!-- Main Analytics -->
                <a-col :xs="24" :lg="16">
                    <a-card 
                        :title="t('dashboard.monthly_trends_title')" 
                        class="dashboard-chart-card"
                        :bordered="false"
                    >
                        <template #extra>
                            <a-tag color="processing">{{ t('dashboard.live_analytics') }}</a-tag>
                        </template>
                        <div class="chart-wrapper-antd">
                            <VueApexCharts type="line" height="400" :options="monthlyChartOptions" :series="monthlyChartSeries" />
                        </div>
                    </a-card>

                    <!-- Tuition Fees Chart -->
                    <a-card 
                        title="ចំនួនសិស្សចុះឈ្មោះតាមកញ្ចប់សិក្សា (Tuition Fee Distribution)" 
                        class="dashboard-chart-card mt-8"
                        :bordered="false"
                    >
                        <template #extra>
                            <a-button type="link" @click="() => router.get('/dashboard/tuition-fee-distribution')">
                                {{ t('dashboard.view_all') || 'មើលទាំងអស់' }} <RightOutlined />
                            </a-button>
                        </template>
                        <div class="chart-wrapper-antd">
                            <VueApexCharts type="bar" height="350" :options="tuitionChartOptions" :series="tuitionChartSeries" />
                        </div>
                    </a-card>
                </a-col>

                <!-- Sidebar Analytics -->
                <a-col :xs="24" :lg="8">
                    <a-space direction="vertical" :size="24" style="width: 100%">
                        <a-card :title="t('dashboard.major_distribution_title')" :bordered="false" class="dashboard-chart-card">
                            <div class="chart-wrapper-antd flex-center">
                                <VueApexCharts type="donut" width="100%" height="280" :options="majorChartOptions" :series="majorChartSeries" />
                            </div>
                        </a-card>
                        <a-card :title="t('dashboard.applicant_status_title')" :bordered="false" class="dashboard-chart-card">
                            <div class="chart-wrapper-antd flex-center">
                                <VueApexCharts type="pie" width="100%" height="280" :options="statusChartOptions" :series="statusChartSeries" />
                            </div>
                        </a-card>

                        <!-- Financial Comparison Chart -->
                        <a-card title="ប្រៀបធៀបចំណូល និងបំណុល" :bordered="false" class="dashboard-chart-card">
                            <template #extra>
                                <a-button type="link" @click="() => router.get('/dashboard/financial-distribution')">
                                    Full <RightOutlined />
                                </a-button>
                            </template>
                            <div class="chart-wrapper-antd">
                                <VueApexCharts type="bar" height="280" :options="financialSummaryChartOptions" :series="financialSummaryChartSeries" />
                            </div>
                        </a-card>
                    </a-space>
                </a-col>
            </a-row>
            </transition>

            <!-- DATA TABLES SECTION -->
            <transition name="fade-up" appear>
            <a-row :gutter="[24, 24]" class="mt-8" style="transition-delay: 200ms;">
                <a-col :xs="24" :lg="12">
                    <a-card :bordered="false" class="dashboard-table-card">
                        <template #title>
                            <a-space>
                                <span class="indicator-dot blue"></span>
                                <span>{{ t('dashboard.recent_applicants_title') }}</span>
                            </a-space>
                        </template>
                        <template #extra>
                            <a-button type="link" @click="() => router.get('/educational/public-register/applicants')">
                                {{ t('dashboard.view_all') }} <RightOutlined />
                            </a-button>
                        </template>
                        <RecentStudentsApplicant :applicants="recentApplicants" />
                    </a-card>
                </a-col>

                <a-col :xs="24" :lg="12">
                    <a-card :bordered="false" class="dashboard-table-card">
                        <template #title>
                            <a-space>
                                <span class="indicator-dot green"></span>
                                <span>{{ t('dashboard.verified_revenue_title') }}</span>
                            </a-space>
                        </template>
                        <template #extra>
                            <a-button type="link" @click="() => router.get('/educational/students/payment')">
                                {{ t('dashboard.view_all') }} <RightOutlined />
                            </a-button>
                        </template>
                        <RecentPayments :payments="recentPayments" />
                    </a-card>
                </a-col>
            </a-row>
            </transition>
    </AuthenticatedLayout>
</template>

<style scoped>

/* ══════════════════════════════════════════
   DASHBOARD ANTD STYLES
══════════════════════════════════════════ */

/* Stat Cards */
.modern-antd-stat-card {
    border-radius: 24px !important;
    box-shadow: 0 10px 25px rgba(0,0,0,0.05) !important;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    background: v-bind('token.colorBgContainer') !important;
}
.modern-antd-stat-card:hover { 
    transform: translateY(-8px); 
    box-shadow: 0 15px 35px rgba(0,0,0,0.08) !important; 
}
.card-bg-overlay { 
    position: absolute; 
    inset: 0; 
    opacity: 0.1; 
    z-index: 1; 
    pointer-events: none;
}
.card-main-content { position: relative; z-index: 2; }
.stat-icon-wrapper { 
    width: 48px; 
    height: 48px; 
    border-radius: 16px; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    font-size: 22px; 
}
.stat-label-text { font-weight: 600; font-size: 14px; display: block; margin-bottom: 4px; }
.stat-number { font-weight: 850 !important; margin: 0 !important; }
.stat-suffix-text { font-size: 13px; font-weight: 500; margin-left: 6px; }

/* Chart Cards */
.dashboard-chart-card {
    border-radius: 28px !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.04) !important;
    overflow: hidden;
}
.chart-wrapper-antd { padding: 12px 0; min-height: 300px; }
.flex-center { display: flex; justify-content: center; align-items: center; }

/* Table Cards */
.dashboard-table-card {
    border-radius: 28px !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.04) !important;
    height: 100%;
}
.indicator-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
}
.indicator-dot.blue { background: #6366f1; }
.indicator-dot.green { background: #10b981; }

.mt-8 { margin-top: 32px; }

/* Header Styling */
.glass-header { 
    backdrop-filter: blur(10px); 
    padding: 24px 34px; 
    border-radius: 24px; 
    border: 1px solid; 
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.03);
}

@media (max-width: 768px) {
    .glass-header { padding: 16px 20px; margin-bottom: 20px; border-radius: 16px; }
}
.header-content { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
.font-moul { font-size: 26px; margin: 0; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.05)); }

@media (max-width: 768px) {
    .font-moul { font-size: 20px; }
}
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

/* ══════════════════════════════════════════
   VUE ANIMATIONS
   ══════════════════════════════════════════ */

/* Page Header animation */
.page-header-enter-active {
    transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.page-header-enter-from {
    opacity: 0;
    transform: translateY(-20px);
}

/* Stat Card animation */
.stat-card-enter-active {
    transition: all 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.stat-card-enter-from {
    opacity: 0;
    transform: translateY(30px) scale(0.9);
}

/* Fade Up animation */
.fade-up-enter-active {
    transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1);
}
.fade-up-enter-from {
    opacity: 0;
    transform: translateY(40px);
}

.dashboard-header-card {
    border-radius: 24px !important;
    box-shadow: 0 4px 20px rgba(0,0,0,0.03) !important;
}

</style>

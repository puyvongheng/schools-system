<script setup>
import { ref, computed } from 'vue'
import VueApexCharts from 'vue3-apexcharts'
import { isDarkMode } from '@/theme/store/theme'
import { theme } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import { RightOutlined } from '@ant-design/icons-vue'
import { router } from '@inertiajs/vue3'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    charts: { type: Object, required: true },
    monthlyChartRef: Object,
    majorChartRef: Object,
    statusChartRef: Object
})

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

const monthlyChart = ref(null)
const majorChart = ref(null)
const statusChart = ref(null)

defineExpose({
    monthlyChart,
    majorChart,
    statusChart
})
</script>

<template>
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
                    <VueApexCharts ref="monthlyChart" type="line" height="400" :options="monthlyChartOptions" :series="monthlyChartSeries" />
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
                        <VueApexCharts ref="majorChart" type="donut" width="100%" height="280" :options="majorChartOptions" :series="majorChartSeries" />
                    </div>
                </a-card>
                <a-card :title="t('dashboard.applicant_status_title')" :bordered="false" class="dashboard-chart-card">
                    <div class="chart-wrapper-antd flex-center">
                        <VueApexCharts ref="statusChart" type="pie" width="100%" height="280" :options="statusChartOptions" :series="statusChartSeries" />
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
</template>

<style scoped>
.dashboard-chart-card {
    border-radius: 28px !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.04) !important;
    overflow: hidden;
}
.chart-wrapper-antd { padding: 12px 0; min-height: 300px; }
.flex-center { display: flex; justify-content: center; align-items: center; }
.mt-8 { margin-top: 32px; }
</style>







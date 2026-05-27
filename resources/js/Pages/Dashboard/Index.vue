<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import {
    UserAddOutlined,
    TeamOutlined,
    DollarCircleOutlined,
    ClockCircleOutlined,
    FilterOutlined,
    RightOutlined,
    SyncOutlined,
    WarningOutlined,
    SolutionOutlined,
    FilePdfOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import DashboardCharts from '@/Pages/components/dashboard/DashboardCharts.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'

import { theme, message } from 'ant-design-vue'
import { Deferred } from '@inertiajs/vue3'
import { isDarkMode } from '@/theme/store/theme'
import { useI18n } from 'vue-i18n'
import axios from 'axios'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

// Component References
const dashboardChartsRef = ref(null)
const isExporting = ref(false)

const props = defineProps({
    total: { type: Object, default: () => ({}) },
    charts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({ year: new Date().getFullYear() }) }
})

const selectedYear = ref(props.filters.year)
const isRefreshing = ref(false)

const handleYearChange = (year) => {
    isRefreshing.value = true
    router.get(route('dashboard'), { year }, { 
        preserveState: true, 
        preserveScroll: true,
        only: ['total', 'charts', 'filters'],
        onFinish: () => (isRefreshing.value = false)
    })
}

// KPI Stats
const stats = computed(() => {
    if (!props.total || Object.keys(props.total).length === 0) return []
    
    return [
    {
        title: t('dashboard.total_students'),
        value: props.total.totalStudents,
        suffix: t('dashboard.people'),
        icon: TeamOutlined,
        color: '#10b981',
        trend: 'Active',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: 'គ្រូបង្រៀនសរុប (Total Teachers)',
        value: props.total.totalTeacher,
        suffix: 'នាក់',
        icon: SolutionOutlined,
        color: '#8b5cf6',
        trend: 'Active',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #312e81 0%, #111827 100%)' : 'linear-gradient(135deg, #ede9fe 0%, #ffffff 100%)'
    },
    {
        title: 'ជំនាញសិក្សាសរុប (Total Majors)',
        value: props.total.totalMajors,
        suffix: 'ជំនាញ',
        icon: UserAddOutlined,
        color: '#6366f1',
        trend: 'Active',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
    {
        title: 'បន្ទប់សិក្សាសរុប (Total Rooms)',
        value: props.total.totalRooms,
        suffix: 'បន្ទប់',
        icon: DollarCircleOutlined,
        color: '#f59e0b',
        trend: 'Active',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
    }
    ]
})

const exportToPdf = async () => {
    isExporting.value = true
    try {
        const chartImages = {}
        const charts = dashboardChartsRef.value
        
        if (charts?.monthlyChart) {
            const { imgURI } = await charts.monthlyChart.dataURI()
            chartImages.monthly = imgURI
        }
        if (charts?.majorChart) {
            const { imgURI } = await charts.majorChart.dataURI()
            chartImages.majors = imgURI
        }

        
        const response = await axios.post(route('dashboard.pdf'), {
            year: selectedYear.value,
            chartImages: chartImages
        }, { responseType: 'blob' })

        const url = window.URL.createObjectURL(new Blob([response.data]))
        const link = document.createElement('a')
        link.href = url
        link.setAttribute('download', `Dashboard_Report_${selectedYear.value}.pdf`)
        document.body.appendChild(link)
        link.click()
        window.URL.revokeObjectURL(url)
        message.success('Exported successfully!')
    } catch (error) {
        console.error(error)
        message.error('Failed to export PDF')
    } finally {
        isExporting.value = false
    }
}
</script>

<template>
    <AuthenticatedLayout :header-title="$t('Dashboard')">
        <PageHeader :title="t('dashboard.title')">
            <template #title>
                {{ t('dashboard.title') }}
            </template>
            <template #subTitle>
                {{ t('dashboard.subtitle') }} {{ selectedYear }}
            </template>

            <template #extra>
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

                    <a-button
                        type="primary"
                        @click="exportToPdf"
                        :loading="isExporting"
                        style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none;"
                    >
                        <template #icon>
                            <FilePdfOutlined />
                        </template>
                        Export PDF
                    </a-button>

                    <a-button
                        type="primary"
                        shape="circle"
                        @click="handleYearChange(selectedYear)"
                    >
                        <template #icon>
                            <SyncOutlined :spin="isRefreshing" />
                        </template>
                    </a-button>
            </template>
        </PageHeader>

            <!-- STATS GRID -->
            <Deferred data="total">
                <template #fallback>
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="i in 4" :key="i" :xs="24" :sm="12" :xl="6">
                            <a-skeleton active :paragraph="{ rows: 2 }" />
                        </a-col>
                    </a-row>
                </template>
                <DashboardStats v-if="stats.length > 0" :stats="stats" />
            </Deferred>

            <!-- CHARTS SECTION -->
            <Deferred data="charts">
                <template #fallback>
                    <div class="mt-8">
                        <a-row :gutter="[16, 16]">
                            <a-col :xs="24" :lg="16">
                                <a-skeleton active :paragraph="{ rows: 8 }" />
                            </a-col>
                            <a-col :xs="24" :lg="8">
                                <a-skeleton active :paragraph="{ rows: 8 }" />
                            </a-col>
                        </a-row>
                    </div>
                </template>
                <DashboardCharts 
                    v-if="charts && Object.keys(charts).length > 0"
                    ref="dashboardChartsRef" 
                    :charts="charts" 
                />
            </Deferred>


    </AuthenticatedLayout>
</template>

<style scoped>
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

.dashboard-chart-card {
    border-radius: 28px !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.04) !important;
    overflow: hidden;
}
.chart-wrapper-antd { padding: 12px 0; min-height: 300px; }
.flex-center { display: flex; justify-content: center; align-items: center; }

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

/* Fade Up animation */
.fade-up-enter-active {
    transition: all 0.8s cubic-bezier(0.16, 1, 0.3, 1);
}
.fade-up-enter-from {
    opacity: 0;
    transform: translateY(40px);
}
</style>







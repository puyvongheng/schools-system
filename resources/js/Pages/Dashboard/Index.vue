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
import RecentPayments from './components/RecentPayments.vue'
import RecentStudentsApplicant from './components/RecentStudentsApplicant.vue'
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import DashboardCharts from '@/Pages/components/dashboard/DashboardCharts.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'

import { theme, message } from 'ant-design-vue'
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
    recentPayments: { type: Array, default: () => [] },
    recentApplicants: { type: Array, default: () => [] },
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
        if (charts?.statusChart) {
            const { imgURI } = await charts.statusChart.dataURI()
            chartImages.status = imgURI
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
                <a-space align="center" size="middle">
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
                </a-space>
            </template>
        </PageHeader>

            <!-- STATS GRID -->
            <DashboardStats :stats="stats" />

            <!-- CHARTS SECTION -->
            <DashboardCharts 
                ref="dashboardChartsRef" 
                :charts="charts" 
            />

            <!-- DATA TABLES SECTION -->
            <transition name="fade-up" appear>
                <a-row :gutter="[24, 24]" class="mt-8">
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

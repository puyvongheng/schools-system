<script setup>
import { computed } from 'vue';
import { 
    DollarCircleOutlined, 
    FileDoneOutlined,
    PrinterOutlined
} from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import RoomPerformanceTable from './components/RoomPerformanceTable.vue'
import RevenueTrendList from './components/RevenueTrendList.vue'
import { isDarkMode } from '@/theme/store/theme'

const props = defineProps(['revenueTrend', 'roomPerformance', 'summary']);

const dashboardStats = computed(() => [
    {
        title: 'Total Revenue (Income)',
        value: '$' + props.summary.total_revenue,
        icon: DollarCircleOutlined,
        color: '#10b981',
        trend: 'Revenue',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: 'Total Bookings Completed',
        value: props.summary.total_bookings,
        icon: FileDoneOutlined,
        color: '#6366f1',
        trend: 'Bookings',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    }
])

const printPage = () => {
    window.print();
};
</script>

<template>
    <AuthenticatedLayout header-title="Guesthouse Reports">
        <PageHeader title="Financial & Room Reports">
            <template #subTitle>Analytics and revenue breakdown • របាយការណ៍</template>
            <template #extra>
                <a-button type="primary" size="large" @click="printPage" class="rounded-pill shadow-sm px-4">
                    <template #icon><PrinterOutlined /></template>
                    Print Report
                </a-button>
            </template>
        </PageHeader>

        <!-- SUMMARY STATS -->
        <DashboardStats :stats="dashboardStats" />

        <a-row :gutter="[24, 24]" class="mt-4">
            <!-- Room Performance -->
            <a-col :xs="24" :lg="14">
                <a-card title="Room Performance Analytics (វិភាគបន្ទប់)">
                    <RoomPerformanceTable :data="roomPerformance" />
                </a-card>
            </a-col>

            <!-- Revenue Trend -->
            <a-col :xs="24" :lg="10">
                <a-card title="Last 30 Days Revenue Trend">
                    <RevenueTrendList :data="revenueTrend" />
                </a-card>
            </a-col>
        </a-row>
    </AuthenticatedLayout>
</template>

<style scoped>
.dashboard-card {
    border-radius: 28px !important;
    box-shadow: 0 10px 30px rgba(0,0,0,0.04) !important;
    overflow: hidden;
    height: 100%;
}
:deep(.ant-card-head-title) {
    font-weight: 800;
}

@media print {
    :deep(.ant-btn), :deep(.sidebar), :deep(.header), :deep(.page-header-extra) {
        display: none !important;
    }
    .p-4, .p-md-5 {
        padding: 0 !important;
    }
}
</style>







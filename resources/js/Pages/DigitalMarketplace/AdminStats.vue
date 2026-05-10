<script setup>
import { computed } from 'vue'
import { 
    DollarOutlined, 
    RiseOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import MarketplaceTopProducts from './components/MarketplaceTopProducts.vue'
import { isDarkMode } from '@/theme/store/theme'

const props = defineProps({
    totalRevenue: Number,
    topProducts: Array
});

const dashboardStats = computed(() => [
    {
        title: 'Total Revenue',
        value: '$' + props.totalRevenue.toLocaleString(),
        icon: DollarOutlined,
        color: '#6366f1',
        trend: 'Revenue',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
    {
        title: 'Total Orders',
        value: props.topProducts.reduce((acc, curr) => acc + curr.total_sales, 0),
        icon: RiseOutlined,
        color: '#10b981',
        trend: 'Sales',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    }
])
</script>

<template>
    <AuthenticatedLayout header-title="Marketplace Admin">
        <PageHeader title="📊 Marketplace Overview" @back="$inertia.visit(route('digital-marketplace.index'))">
            <template #subTitle>Track your business performance and top-selling content.</template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <!-- STATS GRID -->
            <DashboardStats :stats="dashboardStats" />

            <!-- Top Products -->
            <div class="mt-8">
                <a-card title="Top Selling Products" class="dashboard-card">
                    <MarketplaceTopProducts :products="topProducts" />
                </a-card>
            </div>
        </div>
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
.mt-8 { margin-top: 32px; }
</style>







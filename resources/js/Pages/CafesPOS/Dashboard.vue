<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import {
    ShoppingCartOutlined, 
    DollarOutlined, 
    ClockCircleOutlined, 
    TableOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import CafesRecentOrders from './components/CafesRecentOrders.vue'
import CafesOperationalHealth from './components/CafesOperationalHealth.vue'
import { isDarkMode } from '@/theme/store/theme'

const { t } = useI18n();
const props = defineProps(['stats', 'recent_orders', 'low_stock']);

const dashboardStats = computed(() => [
    {
        title: t('cafe.revenue_today'),
        value: '$' + props.stats.revenue_today,
        icon: DollarOutlined,
        color: '#10b981',
        trend: 'Revenue',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: t('cafe.pending_service'),
        value: props.stats.pending_orders,
        icon: ClockCircleOutlined,
        color: '#f59e0b',
        trend: 'Orders',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
    },
    {
        title: t('cafe.table_status'),
        value: props.stats.tables.available + ' / ' + props.stats.tables.total,
        icon: TableOutlined,
        color: '#6366f1',
        trend: 'Tables',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    }
])
</script>

<template>
    <AuthenticatedLayout :header-title="t('cafe.dashboard')">
        <PageHeader :title="t('cafe.dashboard')">
            <template #subTitle>{{ t('cafe.operational_health') }}</template>
            <template #extra>
                <a-space>
                    <Link :href="route('cafes-pos.orders.index')">
                        <a-button type="default" size="large" class="rounded-pill shadow-sm">
                            <shopping-cart-outlined /> {{ t('cafe.orders') }}
                        </a-button>
                    </Link>
                    <Link :href="route('cafes-pos.products.index')">
                        <BtnCreate size="large">
                            {{ t('cafe.menu') }}
                        </BtnCreate>
                    </Link>
                </a-space>
            </template>
        </PageHeader>

        <!-- STATS GRID -->
        <DashboardStats :stats="dashboardStats" />

        <a-row :gutter="[24, 24]" class="mt-4">
            <!-- Recent Orders -->
            <a-col :xs="24" :lg="16">
                <a-card :title="t('cafe.live_orders')">
                    <template #extra>
                        <Link :href="route('cafes-pos.orders.index')" class="small text-primary fw-black">{{ t('cafe.view_history') }}</Link>
                    </template>
                    <CafesRecentOrders :orders="recent_orders" />
                </a-card>
            </a-col>

            <!-- Health & Stock -->
            <a-col :xs="24" :lg="8">
                <CafesOperationalHealth :stats="stats" :low-stock="low_stock" />
            </a-col>
        </a-row>
    </AuthenticatedLayout>
</template>







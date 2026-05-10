<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { 
    LoginOutlined, 
    TeamOutlined, 
    DollarOutlined, 
    HomeOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import GuesthouseRecentActivities from './components/GuesthouseRecentActivities.vue'
import GuesthouseOccupancy from './components/GuesthouseOccupancy.vue'
import { isDarkMode } from '@/theme/store/theme'

const props = defineProps(['stats', 'recent_activities']);

const goTo = (name) => {
    router.get(route('guesthouse.' + name));
};

const dashboardStats = computed(() => [
    {
        title: 'Check-ins Today',
        value: props.stats.bookings_today,
        icon: LoginOutlined,
        color: '#6366f1',
        trend: 'Daily',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
    {
        title: 'Active Guests',
        value: props.stats.active_checkins,
        icon: TeamOutlined,
        color: '#10b981',
        trend: 'Now',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: 'Revenue Today',
        value: '$' + props.stats.revenue_today,
        icon: DollarOutlined,
        color: '#f59e0b',
        trend: 'Today',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
    },
    {
        title: 'Available Rooms',
        value: props.stats.available_rooms + '/' + props.stats.total_rooms,
        icon: HomeOutlined,
        color: '#0ea5e9',
        trend: 'Status',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #0c4a6e 0%, #111827 100%)' : 'linear-gradient(135deg, #e0f2fe 0%, #ffffff 100%)'
    }
])
</script>

<template>
    <AuthenticatedLayout header-title="Guesthouse Dashboard">
        <PageHeader title="Guesthouse Dashboard">
            <template #subTitle>ផ្ទាំងគ្រប់គ្រងទូទៅ</template>
        </PageHeader>

        <!-- STATS GRID -->
        <DashboardStats :stats="dashboardStats" />

        <a-row :gutter="[24, 24]" class="mt-4">
            <!-- Recent Activities -->
            <a-col :xs="24" :lg="16">
                <a-card title="Recent Check-ins (សកម្មភាពថ្មីៗ)">
                    <template #extra>
                        <a-button type="link" size="small" @click="goTo('bookings.index')">View All</a-button>
                    </template>
                    <GuesthouseRecentActivities :activities="recent_activities" />
                </a-card>
            </a-col>

            <!-- Occupancy Widget -->
            <a-col :xs="24" :lg="8">
                <a-card title="Occupancy Rate">
                    <GuesthouseOccupancy :stats="stats" />
                </a-card>
            </a-col>
        </a-row>
    </AuthenticatedLayout>
</template>








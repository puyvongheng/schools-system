<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { 
    CalendarOutlined, 
    DollarOutlined, 
    TeamOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import ClinicRecentAppointments from './components/ClinicRecentAppointments.vue'
import ClinicRecentSales from './components/ClinicRecentSales.vue'
import { useI18n } from 'vue-i18n'
import { isDarkMode } from '@/theme/store/theme'

const props = defineProps(['stats', 'recent_appointments', 'recent_sales']);
const { t } = useI18n();

const dashboardStats = computed(() => [
    {
        title: t('clinic.appointments_today'),
        value: props.stats.appointments_today,
        icon: CalendarOutlined,
        color: '#6366f1',
        trend: t('clinic.status').toUpperCase() + ': ' + props.stats.pending,
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
    {
        title: t('clinic.revenue_today'),
        value: '$' + props.stats.revenue_today,
        icon: DollarOutlined,
        color: '#10b981',
        trend: 'COMPLETED: ' + props.stats.completed_today,
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: t('clinic.total_patients'),
        value: props.stats.total_patients,
        icon: TeamOutlined,
        color: '#0ea5e9',
        trend: t('clinic.doctors').toUpperCase() + ': ' + props.stats.total_doctors,
        bg: isDarkMode.value ? 'linear-gradient(135deg, #0c4a6e 0%, #111827 100%)' : 'linear-gradient(135deg, #e0f2fe 0%, #ffffff 100%)'
    }
])
</script>

<template>
    <AuthenticatedLayout :header-title="t('clinic.clinic') + ' ' + t('clinic.dashboard')">
        <PageHeader :title="t('clinic.clinic') + ' ' + t('clinic.dashboard')">
            <template #subTitle>Overview of clinic performance and recent activities</template>
        </PageHeader>

            <!-- STATS GRID -->
            <DashboardStats :stats="dashboardStats" />

                <!-- Recent Appointments -->
                    <a-card :title="t('clinic.appointments')" class="dashboard-card">
                        <template #extra>
                            <Link :href="route('clinic.appointments.index')" class="small text-primary">View All</Link>
                        </template>
                        <ClinicRecentAppointments :appointments="recent_appointments" />
                    </a-card>
       

                <!-- Recent Sales (POS) -->
                    <a-card :title="t('clinic.pos')" class="dashboard-card">
                        <template #extra>
                            <Link :href="route('clinic.pos.history')" class="small text-primary">View History</Link>
                        </template>
                        <ClinicRecentSales :sales="recent_sales" />
                    </a-card>
    </AuthenticatedLayout>
</template>








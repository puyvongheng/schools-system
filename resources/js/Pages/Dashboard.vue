<script setup>
    import { ref, onMounted, watch, computed, onBeforeUnmount } from 'vue'
    import { Head, usePage } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import axios from 'axios'
    import dayjs from 'dayjs'

    // Import Sub-Components
    import WelcomeBanner from './Partials/WelcomeBanner.vue'
    import KpiStatsCard from './Partials/KpiStatsCard.vue'
    import OrderStatusCards from '@/Pages/Ecommerce/OrderStatusCards.vue'
    import BarChart from './BarChart.vue'
    import CambodiaMap from './CambodiaMap.vue'

    // Icons
    import { UserOutlined, RiseOutlined, BarChartOutlined, PieChartOutlined, EnvironmentOutlined } from '@ant-design/icons-vue'
    import { theme } from 'ant-design-vue'

    const { useToken } = theme
    const { token } = useToken()
    const { props: pageProps } = usePage()
    const user = pageProps.auth.user

    // State
    const loading = ref(true)
    const stats = ref([])
    const provinceData = ref([])
    const ecommerce = ref([])
    const studentregisters = ref({ labels: [], datasets: [] })
    const studentregisterschartType = ref('bar')
    const filters = ref({ group: 'month', dates: [dayjs().startOf('year'), dayjs()] })

    // Dynamic Styles
    const cardStyle = computed(() => ({
        backgroundColor: token.value.colorBgContainer,
        borderRadius: '16px',
        border: `1px solid ${token.value.colorBorderSecondary}`,
        transition: 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)'
    }))

    const bannerStyle = computed(() => ({
        background: `linear-gradient(135deg, ${token.value.colorPrimaryDark || '#001529'} 0%, ${token.value.colorPrimary || '#1677ff'} 100%)`
    }))

    onMounted(async () => {
        try {
            const [totalBalance, res, resUsers, online, today, resecommerce] = await Promise.all([
                axios.get('/dashboard/total-balance'), axios.get('/dashboard/summary'),
                axios.get('/dashboard/total-users'), axios.get('/dashboard/online-users'),
                axios.get('/dashboard/traffic-today'), axios.get('/dashboard/ecommerce-stats')
            ])

            stats.value = [
                { title: 'អ្នកមើលថ្ងៃនេះ', value: today.data.traffic_today, icon: RiseOutlined, color: 'linear-gradient(135deg, #722ed1 0%, #b37feb 100%)' },
                { title: 'កំពុង Online', value: online.data.online_users, icon: RiseOutlined, color: 'linear-gradient(135deg, #52c41a 0%, #95de64 100%)' },
                { title: 'សិស្សសរុប', value: resUsers.data.total_users, icon: UserOutlined, color: 'linear-gradient(135deg, #1677ff 0%, #80b3ff 100%)', diff: resUsers.data.diff },
                { title: 'ចំណូលខែនេះ', value: `$${res.data.monthly_income}`, icon: BarChartOutlined, color: 'linear-gradient(135deg, #faad14 0%, #ffc53d 100%)' }
            ]
            ecommerce.value = resecommerce.data.statuses
            const resProv = await axios.get('/students/analysis/province')
            provinceData.value = resProv.data.data
            await fetchReport()
        } finally {
            loading.value = false
        }
    })

    const fetchReport = async () => { /* ទុកដដែលដូចកូដចាស់បង... */ }


    watch(filters, fetchReport, { deep: true })


    import VueApexCharts from "vue3-apexcharts";
    const series = [{ name: "Sales", data: [30, 40, 45, 50, 49] }];
    const options = {
        chart: { id: "vuechart-example" },
        series: [{ name: "Sales", data: [10, 20, 30] }],
        xaxis: { categories: ["Jan", "Feb", "Mar"] }
    };


</script>

<template>

  <Head title="Dashboard" />


 <AuthenticatedLayout :nav_buttom_phone="true">








<div class="dashboard-wrapper">
            <WelcomeBanner :userName="user.name" :bannerStyle="bannerStyle" />

          <div class="mt-6">
                <OrderStatusCards :statuses="ecommerce" />
            </div>
            
           <a-row :gutter="[24, 24]" class="mt-4">
                <KpiStatsCard v-for="(stat, i) in stats" :key="i" v-bind="stat" :iconBg="stat.color" :loading="loading"
                    :cardStyle="cardStyle" />
            </a-row>

          <a-row :gutter="[24, 24]" class="mt-6">
                <a-col :xs="24" :lg="8">
                    <a-card class="content-card shadow-sm" :style="cardStyle">

                      <VueApexCharts type="bar" :options="options" :series="series" />
                    </a-card>
                </a-col>
                <a-col :xs="24" :lg="8">
                </a-col>
            </a-row>
        </div>
   </AuthenticatedLayout>
</template>

<style scoped>
    .dashboard-wrapper {
        /* កំណត់ឱ្យពេញ 100% នៃផ្ទៃ Glass Content */
        width: 100%;

        /* បន្ថែម padding តិចតួចសងខាង ដើម្បីកុំឱ្យ Content ប៉ះគែម Glass ពេក */
        padding: 16px;

        /* ការពារកុំឱ្យការថែម Padding ធ្វើឱ្យលើស Width 100% */
        box-sizing: border-box;
    }

    /* សម្រាប់ Mobile យើងបង្រួម Padding ឱ្យនៅសល់តិចបំផុត */
    @media (max-width: 576px) {
        .dashboard-wrapper {
            padding: 8px 16px;
            /* បង្រួមសងខាងមកត្រឹម 4px ឱ្យ Content រីកបានធំ */
        }
    }

    .mt-4 {
        margin-top: 16px;
    }

    .mt-6 {
        margin-top: 24px;
    }

    .hover-lift:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1) !important;
    }
</style>
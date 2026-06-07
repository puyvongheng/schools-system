<script setup>
    import { ref, computed, reactive } from 'vue'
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
        filters: { type: Object, default: () => ({ academic_year_id: null, semester_id: null }) },
        yearSummary: { type: Array, default: () => [] },
        academicYears: { type: Array, default: () => [] },
        semesters: { type: Array, default: () => [] },
    })

    // បង្កើត Reactive state សម្រាប់ចងជាមួយ Input Form ឱ្យបានត្រឹមត្រូវ
    const filterData = reactive({
        academic_year_id: props.filters?.academic_year_id ? Number(props.filters.academic_year_id) : null,
        semester_id: props.filters?.semester_id ? Number(props.filters.semester_id) : null
    });

    // ចម្រោះយក Semester មកបង្ហាញឱ្យត្រូវតាមឆ្នាំសិក្សា
    const filteredSemesters = computed(() => {
        if (!filterData.academic_year_id) return props.semesters || [];
        return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id));
    });

    // ទាញយកឈ្មោះឆ្នាំសិក្សាដែលបានរើសសម្រាប់បង្ហាញលើ Title
    const selectedYearName = computed(() => {
        const currentYear = props.academicYears.find(y => Number(y.id) === Number(filterData.academic_year_id));
        return currentYear ? currentYear.name : new Date().getFullYear();
    });

    // KPI Stats
    const stats = computed(() => {
        if (!props.total || Object.keys(props.total).length === 0) return []

        return [
            {
                title: t('dashboard.total_user'),
                value: props.total.totalUser,
                icon: TeamOutlined,
                color: '#10b981',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
            },


            {
                title: t('dashboard.total_students'),
                value: props.total.totalStudents,
                icon: TeamOutlined,
                color: '#10b981',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
            },

            
            {
                title: 'គ្រូបង្រៀនសរុប',
                value: props.total.totalTeacher,
                icon: SolutionOutlined,
                color: '#8b5cf6',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #312e81 0%, #111827 100%)' : 'linear-gradient(135deg, #ede9fe 0%, #ffffff 100%)'
            },
            {
                title: 'ជំនាញសិក្សាសរុប',
                value: props.total.totalMajors,
                icon: UserAddOutlined,
                color: '#6366f1',
                bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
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
                academic_year_id: filterData.academic_year_id,
                semester_id: filterData.semester_id,
                chartImages: chartImages
            }, { responseType: 'blob' })

            const url = window.URL.createObjectURL(new Blob([response.data]))
            const link = document.createElement('a')
            link.href = url
            link.setAttribute('download', `Dashboard_Report_${selectedYearName.value}.pdf`)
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

    const handleYearChange = () => {
        // នៅពេលដូរឆ្នាំសិក្សា ត្រូវលុបឆមាសចាស់ចេញសិន ដើម្បីកុំឱ្យជាន់គ្នា
        filterData.semester_id = null;
        handleFilter();
    };

    const handleFilter = () => {
        const queryParams = {};

        if (filterData.academic_year_id) {
            queryParams.academic_year_id = filterData.academic_year_id;
        }
        if (filterData.semester_id) {
            queryParams.semester_id = filterData.semester_id;
        }

        // បញ្ជូនទៅកាន់ backend តាមរយៈ Inertia
        router.get(route('dashboard'), queryParams, {
            preserveState: true,
            replace: true
        });
    };
</script>

<template>
    <AuthenticatedLayout>
        <PageHeader>
            <template #title>
                {{ t('dashboard.title') }}
            </template>
            <template #subTitle>
                {{ t('dashboard.subtitle') }} {{ selectedYearName }}
            </template>
            <template #extra>
                <a-select style="width: 180px;" v-model:value="filterData.academic_year_id"
                    placeholder="ជ្រើសរើសឆ្នាំសិក្សា" allowClear @change="handleYearChange">
                    <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                        {{ year.name }}
                    </a-select-option>
                </a-select>

                <a-select style="width: 140px;" v-model:value="filterData.semester_id" placeholder="ជ្រើសរើសឆមាស"
                    allowClear :disabled="!filterData.academic_year_id" @change="handleFilter">
                    <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">
                        {{ s.name }}
                    </a-select-option>
                </a-select>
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

            <Deferred data="yearSummary">
            <template #fallback>
                <a-skeleton active />
            </template>

         

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 p-4">

  
            <div v-for="item in yearSummary" :key="item.year"
                class="flex items-center gap-4 p-4 bg-white border border-gray-100 rounded-xl shadow-sm hover:shadow-md transition-shadow">
                <div class="flex-shrink-0">
                    <a-progress type="dashboard"
                        :percent="item.total_student > 0 ? Number(((item.joined_student / item.total_student) * 100).toFixed(2)) : 0"
                        :size="80">
                        <template #format>
                            <span class="text-xs font-bold text-gray-700">ឆ្នាំទី {{ item.year }}</span>
                        </template>
                    </a-progress>
                </div>

                <div class="text-left">
                    <div class="text-gray-400 text-xs font-medium uppercase tracking-wider">និស្សិត</div>
                    <div class="text-lg font-bold text-slate-800 mt-1">
                    
                    
                    <!-- {{ item.joined_student }} /     -->
                    {{ item.total_student }} នាក់
                    </div>


                    <!-- <div class="text-xs text-blue-500 mt-0.5">
                        {{ item.total_student > 0 ? ((item.joined_student / item.total_student) * 100).toFixed(1) : 0
                        }}%
                        រួចរាល់
                    </div> -->
                </div>
            </div>
            </div>










            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 p-4">


                <div v-for="item in yearSummary" :key="item.year"
                    class="flex items-center gap-4 p-4 bg-white border border-gray-100 rounded-xl shadow-sm hover:shadow-md transition-shadow">
                    <div class="flex-shrink-0">
                        <a-progress type="dashboard"
                            :percent="item.passed_student > 0 ? Number(((item.passed_student / item.total_student) * 100).toFixed(2)) : 0"
                            :size="80">
                            <template #format>
                                <span class="text-xs font-bold text-gray-700">ឆ្នាំទី {{ item.year }}</span>
                            </template>
                        </a-progress>
                    </div>

                    <div class="text-left">
                        <div class="text-gray-400 text-xs font-medium uppercase tracking-wider">ដាក់ពិន្ទុក</div>
                        <div class="text-lg font-bold text-slate-800 mt-1">
                            <!-- {{ item.joined_student }} /     -->
                            {{ item.passed_student }} នាក់
                        </div>

                        {{ item.passed_student }}
                        <!-- <div class="text-xs text-blue-500 mt-0.5">
                        {{ item.total_student > 0 ? ((item.joined_student / item.total_student) * 100).toFixed(1) : 0
                        }}%
                        រួចរាល់
                    </div> -->
                    </div>
                </div>
            </div>

            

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







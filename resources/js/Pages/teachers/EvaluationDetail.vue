<script setup>
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { theme } from 'ant-design-vue'
import {
    LeftOutlined,
    TrophyOutlined,
    StarOutlined,
    BarChartOutlined,
    LineChartOutlined,
    UserOutlined,
    CalendarOutlined,
    FileTextOutlined
} from '@ant-design/icons-vue'
import VueApexCharts from 'vue3-apexcharts'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    teacher: Object,
    criteriaBreakdown: Array,
    historyWithRanking: Array,
    filters: Object,
    options: Object
})

const selectedYear = ref(props.filters.academic_year_id)
const selectedSemester = ref(props.filters.semester_id)

const handleFilterChange = () => {
    router.get(route('dashboard.teachers.evaluation'), {
        academic_year_id: selectedYear.value,
        semester_id: selectedSemester.value
    }, {
        preserveState: true,
        preserveScroll: true
    })
}

// Radar Chart Configuration for Criteria Breakdown
const radarOptions = computed(() => ({
    chart: {
        type: 'radar',
        toolbar: { show: false }
    },
    labels: props.criteriaBreakdown.map(c => c.code),
    colors: [token.value.colorPrimary],
    xaxis: {
        labels: {
            show: true,
            style: {
                colors: props.criteriaBreakdown.map(() => '#888'),
                fontSize: '10px'
            }
        }
    },
    yaxis: {
        min: 0,
        max: 5,
        tickAmount: 5
    },
    markers: {
        size: 4,
        colors: ['#fff'],
        strokeColor: token.value.colorPrimary,
        strokeWidth: 2,
    },
    tooltip: {
        y: {
            formatter: (val) => `${val} / 5`
        }
    }
}))

const radarSeries = computed(() => [{
    name: 'Average Score',
    data: props.criteriaBreakdown.map(c => parseFloat(c.avg_score))
}])

// History Chart Configuration
const historyOptions = computed(() => ({
    chart: {
        type: 'area',
        toolbar: { show: false }
    },
    colors: [token.value.colorPrimary, '#fbbf24'],
    stroke: {
        curve: 'smooth',
        width: 3
    },
    xaxis: {
        categories: props.historyWithRanking.map(h => `${h.academic_year} ${h.semester}`),
        labels: { style: { fontSize: '10px' } }
    },
    yaxis: [
      {
        title: { text: 'Average Score' },
        min: 0,
        max: 5
      }
    ],
    fill: {
        type: 'gradient',
        gradient: {
            shadeIntensity: 1,
            opacityFrom: 0.4,
            opacityTo: 0.1,
            stops: [0, 90, 100]
        }
    },
    dataLabels: { enabled: true }
}))

const historySeries = computed(() => [
    {
        name: 'Score',
        data: props.historyWithRanking.map(h => h.avg_score)
    }
])

const currentRanking = computed(() => {
    return props.historyWithRanking.find(h => 
        h.academic_year_id === props.filters.academic_year_id && 
        h.semester_id === props.filters.semester_id
    )
})

</script>

<template>
    <AuthenticatedLayout :header-title="$t('evaluation_details')">
        <div class="space-y-8 pb-12">
            <PageHeader :title="$t('performance_analytics') || 'វិភាគលទ្ធផលវាយតម្លៃ'" :sub-title="teacher.user_information?.full_name">
                <template #extra>
                    <div class="flex flex-wrap items-center gap-4">
                        <Btn 
                            routeName="dashboard.teachers"
                            gradient="light"
                            size="large"
                            class="!rounded-2xl !px-6"
                            :icon-name="LeftOutlined"
                            :text="$t('back')"
                        />
                        
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2">
                            <CalendarOutlined class="text-slate-400" />
                            <a-select 
                                v-model:value="selectedYear" 
                                placeholder="Academic Year"
                                class="min-w-[160px] text-xs"
                                @change="() => { selectedSemester = null; handleFilterChange(); }"
                                :bordered="false"
                            >
                                <a-select-option v-for="y in options.academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2">
                            <FileTextOutlined class="text-slate-400" />
                            <a-select 
                                v-model:value="selectedSemester" 
                                placeholder="Semester"
                                class="min-w-[130px] text-xs"
                                @change="handleFilterChange"
                                :bordered="false"
                            >
                                <a-select-option v-for="s in options.semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </div>
                    </div>
                </template>
            </PageHeader>

            <!-- Top Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <a-card class="premium-card !bg-primary/5 !border-primary/20 shadow-xl" :bordered="false" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-primary text-white shadow-lg shadow-primary/20">
                            <StarOutlined class="text-xl" />
                        </div>
                        <div>
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Global Rank</div>
                            <div class="text-2xl font-black text-primary">#{{ currentRanking?.rank || 'N/A' }}</div>
                        </div>
                    </div>
                </a-card>

                <a-card class="premium-card !bg-amber-500/5 !border-amber-500/20 shadow-xl" :bordered="false" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-amber-500 text-white shadow-lg shadow-amber-500/20">
                            <TrophyOutlined class="text-xl" />
                        </div>
                        <div>
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Respondents</div>
                            <div class="text-2xl font-black text-amber-500">{{ currentRanking?.total_teachers || 0 }} Teachers</div>
                        </div>
                    </div>
                </a-card>

                <a-card class="premium-card !bg-emerald-500/5 !border-emerald-500/20 shadow-xl" :bordered="false" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-emerald-500 text-white shadow-lg shadow-emerald-500/20">
                            <BarChartOutlined class="text-xl" />
                        </div>
                        <div>
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Average Score</div>
                            <div class="text-2xl font-black text-emerald-500">{{ currentRanking?.avg_score || 0 }} / 5</div>
                        </div>
                    </div>
                </a-card>

                <a-card class="premium-card !bg-indigo-500/5 !border-indigo-500/20 shadow-xl" :bordered="false" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl flex items-center justify-center bg-indigo-500 text-white shadow-lg shadow-indigo-500/20">
                            <UserOutlined class="text-xl" />
                        </div>
                        <div>
                            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Teacher ID</div>
                            <div class="text-2xl font-black text-indigo-500">{{ teacher.code }}</div>
                        </div>
                    </div>
                </a-card>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <!-- Main Analysis -->
                <div class="lg:col-span-8 space-y-8">
                    <!-- Radar Chart: Criteria Breakdown -->
                    <div class="bg-white dark:bg-antdark rounded-[2.8rem] shadow-2xl p-8 border-0 dark:border dark:border-slate-800">
                        <div class="flex items-center justify-between mb-8">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center">
                                    <BarChartOutlined />
                                </div>
                                <h3 class="m-0 text-lg font-black uppercase tracking-tight">កម្រិតវាយតម្លៃតាមលក្ខណៈវិនិច្ឆ័យ (Criteria Breakdown)</h3>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-center">
                            <div class="md:col-span-7">
                                <VueApexCharts 
                                    height="380"
                                    type="radar"
                                    :options="radarOptions"
                                    :series="radarSeries"
                                />
                            </div>
                            <div class="md:col-span-5 space-y-4">
                                <div v-for="(c, cidx) in criteriaBreakdown.slice(0, 5)" :key="cidx" class="p-4 rounded-2xl bg-slate-50 dark:bg-white/2 border border-slate-100 dark:border-white/5">
                                    <div class="flex justify-between items-center mb-1">
                                        <span class="text-[10px] font-black text-slate-400">{{ c.code }}</span>
                                        <span class="text-xs font-black text-primary">{{ c.avg_score }}</span>
                                    </div>
                                    <div class="text-[11px] font-medium text-slate-600 dark:text-slate-400 line-clamp-1">{{ c.question }}</div>
                                </div>
                                <div v-if="criteriaBreakdown.length > 5" class="text-center">
                                    <a-typography-text type="secondary" class="!text-[10px]">And {{ criteriaBreakdown.length - 5 }} more criteria...</a-typography-text>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- History Trend Chart -->
                    <div class="bg-white dark:bg-antdark rounded-[2.8rem] shadow-2xl p-8 border-0 dark:border dark:border-slate-800">
                        <div class="flex items-center justify-between mb-8">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center">
                                    <LineChartOutlined />
                                </div>
                                <h3 class="m-0 text-lg font-black uppercase tracking-tight">និន្នាការលទ្ធផលតាមឆមាស (Semester Trends)</h3>
                            </div>
                        </div>
                        
                        <VueApexCharts 
                            height="350"
                            type="area"
                            :options="historyOptions"
                            :series="historySeries"
                        />
                    </div>
                </div>

                <!-- Rankings Sidebar -->
                <div class="lg:col-span-4 space-y-8">
                    <div class="bg-white dark:bg-antdark rounded-[2.8rem] p-8 shadow-2xl border-0 dark:border dark:border-slate-800">
                        <div class="flex items-center gap-3 mb-8">
                            <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                                <TrophyOutlined />
                            </div>
                            <h4 class="m-0 text-sm font-black uppercase tracking-widest">ប្រវត្តិនៃការចំណាត់ថ្នាក់ (Ranking History)</h4>
                        </div>

                        <div class="space-y-4">
                            <div v-for="(h, hidx) in historyWithRanking" :key="hidx" 
                                class="p-6 rounded-[2rem] bg-slate-50 dark:bg-white/2 border-2 border-transparent transition-all hover:border-primary/20 hover:bg-white shadow-sm">
                                <div class="flex justify-between items-center mb-3">
                                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ h.academic_year }}</div>
                                    <div class="flex items-center gap-2">
                                        <div v-if="h.rank <= 3" class="w-6 h-6 rounded-full bg-amber-400 flex items-center justify-center text-[10px] text-white shadow-lg">🏆</div>
                                        <span class="text-xs font-black text-slate-900 dark:text-white">Rank #{{ h.rank }}</span>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-600 dark:text-slate-400">{{ h.semester }}</span>
                                    <a-tag :color="h.avg_score >= 4 ? 'success' : 'processing'" class="!rounded-lg !border-none !px-3 font-black">{{ h.avg_score }} / 5</a-tag>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.ant-select-selector) {
    @apply !rounded-2xl !bg-slate-100/50 dark:!bg-white/5 !border-none !px-6 !py-2 dark:!text-white transition-all hover:!bg-slate-100;
}
</style>

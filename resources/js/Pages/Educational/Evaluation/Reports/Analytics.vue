
<template>
  <AuthenticatedLayout :title="t('evaluation_analytics') || 'Evaluation Analytics'">
    <div class="space-y-8 pb-12">
      <PageHeader :title="'វិភាគលទ្ធផលវាយតម្លៃ (Evaluation Analytics Reports)'">
        <template #extra>
          <a-space>
             <a-button type="primary" class="!rounded-2xl shadow-md" @click="handlePrint">
               <template #icon><PrinterOutlined /></template>
               បោះពុម្ព (Print Report)
             </a-button>
             <a-button class="!rounded-2xl" @click="router.visit(route('evaluation.dashboard'))">
               <template #icon><ArrowLeftOutlined /></template>
               ត្រឡប់ក្រោយ
             </a-button>
          </a-space>
        </template>
      </PageHeader>

      <!-- KPI Summary -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 px-1">
          <div v-for="stat in kpiStats" :key="stat.title" 
            class="bg-white dark:bg-antdark p-6 rounded-[2rem] border dark:border-slate-800 shadow-sm flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl" 
                :style="{ backgroundColor: stat.color + '15', color: stat.color }">
                <component :is="stat.icon" />
            </div>
            <div>
                <a-typography-text class="!text-[10px] !text-slate-400 !mb-0.5 !block">{{ stat.title }}</a-typography-text>
                <a-typography-text class="!text-2xl !text-slate-800 dark:!text-white !leading-none !block">{{ stat.value }}</a-typography-text>
            </div>
          </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start px-1">
        <!-- Top Ranked Teachers -->
        <div class="lg:col-span-8 space-y-8">
          <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800">
             <div class="flex items-center justify-between mb-8">
                 <div>
                    <a-typography-title :level="3" class="!text-base !text-slate-900 dark:!text-white !m-0">ចំណាត់ថ្នាក់គ្រូបង្រៀន (Teacher Performance Rankings)</a-typography-title>
                    <p class="text-xs text-slate-500 m-0">ផ្អែកលើមធ្យមភាគពិន្ទុពីការវាយតម្លៃរបស់និស្សិត</p>
                 </div>
                 <div class="flex items-center gap-2 px-4 py-2 bg-indigo-50 dark:bg-indigo-500/10 rounded-2xl">
                     <TrophyOutlined class="text-indigo-600" />
                     <a-typography-text class="!text-xs !text-indigo-600">Top 10</a-typography-text>
                 </div>
             </div>

             <div class="space-y-4">
                <div v-for="(teacher, index) in teacherStats" :key="teacher.id" 
                    class="group flex items-center gap-4 p-4 rounded-3xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 transition-all hover:bg-white dark:hover:bg-slate-800 hover:shadow-lg hover:-translate-y-0.5">
                     <div class="w-8 text-center">
                         <span v-if="index < 3" class="text-xl">
                             {{ index === 0 ? '🥇' : index === 1 ? '🥈' : '🥉' }}
                         </span>
                         <a-typography-text v-else class="!text-sm !text-slate-400">#{{ index + 1 }}</a-typography-text>
                     </div>
                    <AvatarTable 
                        :avatar="teacher.avatar" 
                        :first-name="teacher.first_name" 
                        :size="48"
                        class="shadow-md"
                    />
                     <div class="flex-1">
                         <a-typography-text class="!text-sm !text-slate-800 dark:!text-white !block">{{ teacher.first_name }} {{ teacher.last_name }}</a-typography-text>
                         <a-typography-text class="!text-[10px] !text-slate-400 !block">{{ teacher.total_reviews }} Reviews Collected</a-typography-text>
                     </div>
                     <div class="text-right">
                         <a-typography-text class="!text-lg !text-indigo-600 dark:!text-indigo-400 !leading-none !mb-1 !block">{{ parseFloat(teacher.avg_score).toFixed(2) }}</a-typography-text>
                         <a-rate :value="teacher.avg_score" disabled size="small" style="font-size: 10px;" />
                     </div>
                </div>
             </div>
          </div>

          <!-- Evaluation Trend Chart -->
          <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800">
              <a-typography-title :level="3" class="!text-base !text-slate-900 dark:!text-white !mb-8 !flex !items-center !gap-2">
                 <LineChartOutlined class="text-indigo-600" />
                 និន្នាការនៃការវាយតម្លៃ (Evaluation Submission Trend)
              </a-typography-title>
             <div class="h-[350px]">
                <apexchart type="line" height="350" :options="trendChartOptions" :series="trendChartSeries"></apexchart>
             </div>
          </div>
        </div>

        <!-- Sidebar Analytics -->
        <div class="lg:col-span-4 space-y-8">
            <!-- Criteria Breakdown -->
            <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800">
                 <a-typography-title :level="3" class="!text-base !text-slate-900 dark:!text-white !mb-6 !flex !items-center !gap-2">
                     <PieChartOutlined class="text-indigo-600" />
                     វិភាគតាមលក្ខខណ្ឌ (Criteria Analytics)
                 </a-typography-title>
                <div class="h-[350px]">
                    <apexchart type="radar" height="350" :options="criteriaChartOptions" :series="criteriaChartSeries"></apexchart>
                </div>
                <div class="mt-6 space-y-3">
                     <div v-for="item in criteriaStats.slice(0, 5)" :key="item.id" class="flex items-center justify-between text-xs">
                         <a-typography-text class="!text-slate-400 !truncate !max-w-[200px]">{{ item.code }}: {{ item.question.substring(0, 30) }}...</a-typography-text>
                         <a-typography-text class="!text-indigo-600">{{ parseFloat(item.avg_score).toFixed(1) }}</a-typography-text>
                     </div>
                </div>
            </div>

            <!-- Academic Year Breakdown -->
            <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800">
                 <a-typography-title :level="3" class="!text-base !text-slate-900 dark:!text-white !mb-6 !flex !items-center !gap-2">
                     <BarChartOutlined class="text-indigo-600" />
                     ឆ្នាំសិក្សា (Academic Distribution)
                 </a-typography-title>
                <div class="h-[250px]">
                    <apexchart type="donut" height="250" :options="academicChartOptions" :series="academicChartSeries"></apexchart>
                </div>
            </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { 
  LineChartOutlined, 
  PieChartOutlined, 
  BarChartOutlined,
  TrophyOutlined,
  UserOutlined,
  FileDoneOutlined,
  StarOutlined,
  AuditOutlined,
  PrinterOutlined,
  ArrowLeftOutlined
} from '@ant-design/icons-vue';
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';
import { isDarkMode } from '@/theme/store/theme';
import dayjs from 'dayjs';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import apexchart from 'vue3-apexcharts';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  criteriaStats: Array,
  teacherStats: Array,
  monthlyTrend: Array,
  academicYearStats: Array
});

const kpiStats = computed(() => [
    { title: 'គ្រូបង្រៀនសរុប', value: props.teacherStats.length, icon: UserOutlined, color: '#4f46e5' },
    { title: 'មធ្យមភាគពិន្ទុ', value: (props.criteriaStats.reduce((a, b) => a + parseFloat(b.avg_score), 0) / props.criteriaStats.length || 0).toFixed(2), icon: StarOutlined, color: '#f59e0b' },
    { title: 'សរុបលក្ខខណ្ឌ', value: props.criteriaStats.length, icon: AuditOutlined, color: '#ec4899' },
    { title: 'ការវាយតម្លៃសរុប', value: props.academicYearStats.reduce((a, b) => a + b.total, 0), icon: FileDoneOutlined, color: '#10b981' },
]);

// Trend Chart
const trendChartSeries = computed(() => [{
    name: 'Submissions',
    data: props.monthlyTrend.map(i => i.total)
}]);

const trendChartOptions = computed(() => ({
    chart: { type: 'line', toolbar: { show: false }, fontFamily: 'Inter' },
    colors: ['#4f46e5'],
    stroke: { curve: 'smooth', width: 4 },
    markers: { size: 6, colors: ['#4f46e5'], strokeColors: '#fff', strokeWidth: 3 },
    grid: { borderColor: isDarkMode.value ? '#1e293b' : '#f1f5f9', strokeDashArray: 4 },
    xaxis: { categories: props.monthlyTrend.map(i => dayjs(i.month).format('MMM YY')) },
    tooltip: { theme: isDarkMode.value ? 'dark' : 'light' }
}));

// Criteria Chart (Radar)
const criteriaChartSeries = computed(() => [{
    name: 'Avg Score',
    data: props.criteriaStats.map(i => parseFloat(i.avg_score).toFixed(2))
}]);

const criteriaChartOptions = computed(() => ({
    chart: { type: 'radar', toolbar: { show: false }, fontFamily: 'Inter' },
    labels: props.criteriaStats.map(i => i.code),
    colors: ['#ec4899'],
    fill: { opacity: 0.3 },
    markers: { size: 4 },
    tooltip: { theme: isDarkMode.value ? 'dark' : 'light' },
    yaxis: { min: 0, max: 5 }
}));

// Academic Chart (Donut)
const academicChartSeries = computed(() => props.academicYearStats.map(i => i.total));

const academicChartOptions = computed(() => ({
    chart: { type: 'donut', fontFamily: 'Inter' },
    labels: props.academicYearStats.map(i => i.name),
    colors: ['#4f46e5', '#10b981', '#f59e0b', '#ec4899', '#3b82f6'],
    legend: { position: 'bottom', labels: { colors: isDarkMode.value ? '#fff' : '#000' } },
    plotOptions: { pie: { donut: { size: '70%' } } }
}));

const handlePrint = () => {
    window.print();
};
</script>

<style scoped>
@media print {
    .ant-layout-sider, .ant-layout-header, .page-header-extra, .btn-back-wrapper {
        display: none !important;
    }
    .bg-slate-50, .dark\:bg-antdark {
        background: white !important;
    }
    .shadow-xl {
        box-shadow: none !important;
    }
    .rounded-\[2\.5rem\] {
        border-radius: 0 !important;
    }
}
</style>







<template>
  <AuthenticatedLayout :title="t('evaluation_dashboard') || 'Evaluation Dashboard'">
      <CollaborationOverlay :page-key="$page.component.replace(/\//g, '_')" />
      <PageHeader :title="t('evaluation_dashboard_kh') || 'ផ្ទាំងគ្រប់គ្រងការវាយតម្លៃ (Evaluation Dashboard)'">
        <template #extra>
           <a-select 
                v-model:value="filterData.academic_year_id" 
                placeholder="ជ្រើសរើសឆ្នាំសិក្សា" 
                allowClear 
                @change="handleYearChange"
              >
                <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                  {{ year.name }}
                </a-select-option>
              </a-select>
              <a-select 
                v-model:value="filterData.semester_id" 
                placeholder="ជ្រើសរើសឆមាស" 
                allowClear 
                @change="handleFilter"
              >
                <a-select-option v-for="semester in filteredSemesters" :key="semester.id" :value="semester.id">
                  ឆមាស {{ semester.name }}
                </a-select-option>
             </a-select>
        </template>
      </PageHeader>

      <Deferred data="stats">
        <template #fallback>
          <div class="mt-8">
            <a-row :gutter="[16, 16]">
              <a-col v-for="i in 4" :key="i" :xs="24" :sm="12" :xl="6">
                  <a-skeleton active :paragraph="{ rows: 2 }" />
              </a-col>
            </a-row>
            <div class="mt-8">
              <a-skeleton active :paragraph="{ rows: 10 }" />
            </div>
          </div>
        </template>
        <div>
      <DashboardStats v-if="kpiStats.length > 0" :stats="kpiStats" :lg="6" :xl="6" />
      <br>

      <a-row :gutter="[32, 32]">
        <!-- Shift Distribution -->
        <a-col :xs="24" :md="8">
          <a-card :bordered="false" class="!rounded-[2.5rem] shadow-sm h-full">
            <a-flex vertical :gap="24">
              <a-flex align="center" :gap="8">
                <ProjectOutlined :style="{ color: token.colorPrimary }" />
                <a-typography-text type="secondary" class="!text-[10px] !block">
                  ការបែងចែកតាមវេនសិក្សា (Shift Distribution)
                </a-typography-text>
              </a-flex>
              <div class="h-[260px]">
                <apexchart type="donut" height="260" :options="donutOptions" :series="donutSeries" />
              </div>
            </a-flex>
          </a-card>
        </a-col>

        <!-- Top Evaluated Teachers -->
        <a-col :xs="24" :md="16">
          <a-card :bordered="false" class="!rounded-[2.5rem] shadow-sm h-full">
            <a-flex vertical :gap="20">
              <a-flex align="center" :gap="8">
                <UserOutlined :style="{ color: token.colorPrimary }" />
                <a-typography-text class="!text-sm !block">គ្រូបង្រៀនឆ្នើម (Top Evaluated)</a-typography-text>
              </a-flex>
              <a-row :gutter="[16, 16]">
                <a-col v-for="item in stats.teacherStats" :key="item.teacher?.id" :xs="24" :sm="12" :lg="8">
                  <div class="flex items-center gap-3 p-3 rounded-2xl bg-black/5 dark:bg-white/5 hover:bg-black/10 dark:hover:bg-white/10 transition-all group">
                    <AvatarTable
                      :avatar="item.teacher?.user_information?.avatar"
                      :first-name="item.teacher?.user_information?.full_name"
                      :size="40"
                      class="shadow-sm group-hover:scale-105 transition-transform flex-shrink-0"
                    />
                    <div style="flex: 1; min-width: 0">
                      <a-typography-text class="!text-xs !truncate !block !font-semibold">{{ item.teacher?.user_information?.full_name }}</a-typography-text>
                      <a-flex align="center" :gap="6" class="mt-1">
                        <a-progress
                          :percent="(parseFloat(item.avg_score || 0) / 5) * 100"
                          :steps="5"
                          size="small"
                          :stroke-color="getScoreHexColor(item.avg_score)"
                          :show-info="false"
                          class="!m-0 !w-10"
                        />
                        <a-typography-text class="!text-xs !font-bold" :style="{ color: getScoreHexColor(item.avg_score) }">
                          {{ parseFloat(item.avg_score).toFixed(1) }}
                        </a-typography-text>
                      </a-flex>
                    </div>
                  </div>
                </a-col>
              </a-row>
            </a-flex>
          </a-card>
        </a-col>
      </a-row>

      <!-- Monthly Trend Line Chart -->
      <a-row :gutter="[32, 32]" class="mt-8">
        <a-col :xs="24" :lg="14">
          <a-card :bordered="false" class="!rounded-[2.5rem] shadow-sm overflow-hidden" :body-style="{ padding: 0 }">
            <a-flex align="center" justify="space-between" class="p-6 border-b dark:border-slate-800 bg-slate-50/50 dark:bg-white/5">
              <a-flex align="center" :gap="8">
                <LineChartOutlined :style="{ color: token.colorPrimary }" />
                <a-typography-text class="!text-sm !block">និន្នាការការវាយតម្លៃ (Monthly Trend)</a-typography-text>
              </a-flex>
            </a-flex>
            <div class="p-4 h-[280px]">
              <apexchart type="area" height="100%" :options="chartOptions" :series="chartSeries" />
            </div>
          </a-card>
        </a-col>

        <!-- Department Teacher Count Chart -->
        <a-col :xs="24" :lg="10">
          <a-card :bordered="false" class="!rounded-[2.5rem] shadow-sm overflow-hidden" :body-style="{ padding: 0 }">
            <a-flex align="center" justify="space-between" class="p-6 border-b dark:border-slate-800 bg-slate-50/50 dark:bg-white/5">
              <a-flex align="center" :gap="8">
                <UserOutlined :style="{ color: '#8b5cf6' }" />
                <a-typography-text class="!text-sm !block">ចំនួនគ្រូតាមដេប៉ាតេម៉ង់ (Teachers per Dept)</a-typography-text>
              </a-flex>
            </a-flex>
            <div class="p-4 h-[280px]">
              <apexchart v-if="deptBarSeries[0]?.data?.length" type="bar" height="100%" :options="deptBarOptions" :series="deptBarSeries" />
              <div v-else class="h-full flex items-center justify-center">
                <a-empty description="គ្មានទិន្នន័យ (No Data)" />
              </div>
            </div>
          </a-card>
        </a-col>
      </a-row>
      </div>
      </Deferred>

  </AuthenticatedLayout>
</template>

<script setup>
import { 
  FileDoneOutlined, 
  CalendarOutlined, 
  UserOutlined, 
  HistoryOutlined,
  FilterOutlined,
  ArrowRightOutlined,
  ClockCircleOutlined,
  LineChartOutlined,
  SettingOutlined,
  FileTextOutlined,
  ProjectOutlined,
  SafetyCertificateTwoTone
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import { reactive, computed } from 'vue';
import { isDarkMode } from '@/theme/store/theme'
import { router, Link } from '@inertiajs/vue3';
import { theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { Deferred } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import apexchart from 'vue3-apexcharts';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  stats: Object,
  academicYears: Array,
  semesters: Array,
  filters: Object,
});

const kpiStats = computed(() => {
    if (!props.stats) return [];
    return [
    {
        title: 'សរុបការវាយតម្លៃ',
        value: props.stats.totalEvaluations,
        icon: FileDoneOutlined,
        color: '#1890ff',
        trend: 'Live',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
    {
        title: 'វេនសិក្សា',
        value: props.stats.shiftStats?.length || 0,
        icon: CalendarOutlined,
        color: '#52c41a',
        trend: 'Shifts',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: 'គ្រូបង្រៀន',
        value: props.stats.teacherStats?.length || 0,
        icon: UserOutlined,
        color: '#faad14',
        trend: 'Teachers',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
    },
    {
        title: 'សកម្មភាពចុងក្រោយ',
        value: 'ថ្មីៗ',
        icon: HistoryOutlined,
        color: '#13c2c2',
        trend: 'Active',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #164e63 0%, #111827 100%)' : 'linear-gradient(135deg, #cffafe 0%, #ffffff 100%)'
    }
]});

const quickActions = [
  { title: 'គ្រប់គ្រងការវាយតម្លៃ', subtitle: 'Management', icon: ProjectOutlined, href: route('evaluation.index'), color: '#4f46e5', permission: 'evaluations.evaluations.view' },
  { title: 'គ្រប់គ្រងលក្ខខណ្ឌ', subtitle: 'Criteria', icon: SettingOutlined, href: route('evaluation.criteria.index'), color: '#ec4899', permission: 'evaluations.evaluationcriteria.view' },
  { title: 'គ្រប់គ្រងទម្រង់', subtitle: 'Forms', icon: FileDoneOutlined, href: route('evaluation.forms.index'), color: '#10b981', permission: 'evaluations.evaluationforms.view' },
  { title: 'របាយការណ៍សរុប', subtitle: 'Reports', icon: FileTextOutlined, href: route('evaluation.reports.index'), color: '#f59e0b', permission: 'evaluations.evaluationreports.view' },
];

const chartSeries = computed(() => {
    if (!props.stats) return [];
    return [{
        name: 'Total Evaluations',
        data: props.stats.monthlyTrend?.map(item => item.total) || []
    }];
});

const chartOptions = computed(() => {
    if (!props.stats) return {};
    return {
    chart: {
        type: 'area',
        toolbar: { show: false },
        zoom: { enabled: false },
        fontFamily: 'Inter',
        sparkline: { enabled: false },
        foreColor: isDarkMode.value ? '#94a3b8' : '#64748b',
    },
    colors: [token.value.colorPrimary],
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 3 },
    fill: {
        type: 'gradient',
        gradient: {
            shadeIntensity: 1,
            opacityFrom: 0.45,
            opacityTo: 0.05,
            stops: [20, 100, 100, 100]
        }
    },
    grid: {
        borderColor: isDarkMode.value ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)',
        strokeDashArray: 4,
    },
    xaxis: {
        categories: props.stats.monthlyTrend?.map(item => dayjs(item.month).format('MMM YYYY')) || [],
        axisBorder: { show: false },
        axisTicks: { show: false },
    },
    tooltip: {
        theme: isDarkMode.value ? 'dark' : 'light',
        x: { format: 'MMM yyyy' },
    },
    markers: {
        size: 5,
        colors: [token.value.colorPrimary],
        strokeColors: isDarkMode.value ? '#1e293b' : '#fff',
        strokeWidth: 2,
    }
}});

const deptBarSeries = computed(() => [{
  name: 'ចំនួនគ្រូ (Teachers)',
  data: props.stats?.departmentStats?.map(d => d.total_teachers) || []
}]);

const deptBarOptions = computed(() => ({
  chart: {
    type: 'bar',
    toolbar: { show: false },
    fontFamily: 'Inter',
    foreColor: isDarkMode.value ? '#94a3b8' : '#64748b',
  },
  colors: ['#8b5cf6'],
  plotOptions: {
    bar: {
      borderRadius: 6,
      horizontal: true,
      barHeight: '55%',
      dataLabels: { position: 'top' }
    }
  },
  dataLabels: {
    enabled: true,
    formatter: val => val + ' នាក់',
    offsetX: 30,
    style: { fontSize: '11px', colors: [isDarkMode.value ? '#94a3b8' : '#64748b'] }
  },
  xaxis: {
    categories: props.stats?.departmentStats?.map(d => d.department_name) || [],
    axisBorder: { show: false },
    axisTicks: { show: false },
    labels: { style: { fontSize: '11px' } }
  },
  grid: {
    borderColor: isDarkMode.value ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)',
    strokeDashArray: 4,
  },
  tooltip: { theme: isDarkMode.value ? 'dark' : 'light' },
}));

const donutSeries = computed(() => props.stats?.shiftStats?.map(item => item.total) || []);
const donutOptions = computed(() => {
    if (!props.stats) return {};
    return {
    chart: {
        type: 'donut',
        fontFamily: 'Inter',
    },
    labels: props.stats.shiftStats?.map(item => item.study_shift?.name || 'Unknown') || [],
    colors: ['#1890ff', '#52c41a', '#faad14', '#722ed1', '#13c2c2'],
    stroke: { show: false },
    dataLabels: { enabled: false },
    legend: {
        position: 'bottom',
        fontSize: '11px',
        labels: { colors: isDarkMode.value ? '#94a3b8' : '#64748b' },
        markers: { radius: 12 }
    },
    plotOptions: {
        pie: {
            donut: {
                size: '75%',
                labels: {
                    show: true,
                    total: {
                        show: true,
                        label: 'សរុប',
                        fontSize: '12px',
                        color: isDarkMode.value ? '#94a3b8' : '#64748b',
                        formatter: () => props.stats.totalEvaluations
                    },
                    value: {
                        fontSize: '20px',
                        color: isDarkMode.value ? '#fff' : '#1e293b',
                    }
                }
            }
        }
    }
}});

  const filterData = reactive({
    academic_year_id: props.filters?.academic_year_id ? Number(props.filters.academic_year_id) : null,
    semester_id: props.filters?.semester_id ? Number(props.filters.semester_id) : null
  });
  // ចម្រោះយក Semester មកបង្ហាញឱ្យត្រូវតាមឆ្នាំសិក្សា
  const filteredSemesters = computed(() => {
    if (!filterData.academic_year_id) return props.semesters || [];
    return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id));
  });


const handleYearChange = () => {
    filterData.semester_id = null;
    handleFilter();
};

  const handleFilter = () => {
    // បង្កើត Object ថ្មីមួយសម្រាប់ផ្ញើទៅកាន់ Backend ដោយមិនយកតម្លៃណាដែលទទេ ឬ null ឡើយ
    const queryParams = {};

    if (filterData.academic_year_id) {
      queryParams.academic_year_id = filterData.academic_year_id;
    }
    if (filterData.semester_id) {
      queryParams.semester_id = filterData.semester_id;
    }

    // ហៅទៅកាន់ Inertia ដោយសុវត្ថិភាព
    router.get(route('evaluation.dashboard'), queryParams, {
      preserveState: true,
      replace: true
    });
  };
  

const recentColumns = [
  { title: 'គ្រូបង្រៀន', key: 'teacher' },
  { title: 'ជំនាញ', key: 'major' },
  { title: 'វេនសិក្សា', key: 'shift' },
  { title: 'កាលបរិច្ឆេទ', key: 'created_at' },
];

const formatDate = (date) => {
  return dayjs(date).format('DD-MM-YYYY HH:mm');
};

const getScoreHexColor = (score) => {
  const s = parseFloat(score);
  if (s >= 4) return '#10b981'; // Emerald
  if (s >= 3) return '#3b82f6'; // Blue
  if (s >= 2) return '#f59e0b'; // Amber
  return '#ef4444'; // Red
};
</script>







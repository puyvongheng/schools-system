<template>
  <AuthenticatedLayout :title="t('evaluation_dashboard') || 'Evaluation Dashboard'">

    
      <CollaborationOverlay :page-key="$page.component.replace(/\//g, '_')" />

      <PageHeader :title="t('evaluation_dashboard_kh') || 'ផ្ទាំងគ្រប់គ្រងការវាយតម្លៃ (Evaluation Dashboard)'">
    
        <template #extra>
                      <!-- <CollaborationOverlay page-key="evaluation-dashboard" /> -->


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

      <DashboardStats :stats="kpiStats" :lg="6" :xl="6" />

      <!-- Quick Actions (Shortcuts) -->
      <a-row :gutter="[16, 16]">
        <a-col v-for="action in quickActions" :key="action.title" :xs="24" :sm="12" :md="6">
          <Link :href="action.href">
            <a-card hoverable class="group !rounded-[2rem] !border-slate-100 dark:!border-slate-800">
              <a-flex align="center" :gap="16">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-xl transition-transform group-hover:scale-110"
                  :style="{ backgroundColor: action.color + '15', color: action.color }">
                  <component :is="action.icon" />
                </div>
                <a-flex vertical :gap="0">
                  <a-typography-text type="secondary" class="text-[10px] font-black uppercase tracking-widest">
                    {{ action.subtitle }}
                  </a-typography-text>
                  <a-typography-text strong class="text-sm">
                    {{ action.title }}
                  </a-typography-text>
                </a-flex>
              </a-flex>
            </a-card>
          </Link>
        </a-col>
      </a-row>

      <a-row :gutter="[32, 32]">
        <!-- Monthly Trend Chart -->
        <a-col :span="24">
          <a-card :bordered="false" class="!rounded-[2.5rem] shadow-sm">
            <a-flex vertical :gap="24">
              <a-flex align="center" justify="space-between">
                <a-flex vertical :gap="4">
                  <a-flex align="center" :gap="8">
                    <LineChartOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                    <a-typography-text strong type="secondary" class="text-[10px] uppercase tracking-widest">
                      ស្ថិតិនៃការវាយតម្លៃប្រចាំខែ (Monthly Evaluation Trend)
                    </a-typography-text>
                  </a-flex>
                  <a-typography-text type="secondary" class="text-xs">
                    បង្ហាញពីសកម្មភាពនៃការវាយតម្លៃក្នុងរយៈពេល ៦ ខែចុងក្រោយ
                  </a-typography-text>
                </a-flex>
              </a-flex>
              <div class="h-[320px]">
                <apexchart type="area" height="320" :options="chartOptions" :series="chartSeries" />
              </div>
            </a-flex>
          </a-card>
        </a-col>

        <!-- Left Column: Recent Evaluations -->
        <a-col :xs="24" :lg="16">
          <a-card :bordered="false" class="!rounded-[2.5rem] shadow-sm overflow-hidden" :body-style="{ padding: 0 }">
            <a-flex align="center" justify="space-between" class="p-8 border-b dark:border-slate-800 bg-slate-50/50 dark:bg-white/5">
              <a-typography-text strong class="text-base">ការវាយតម្លៃថ្មីៗ (Recent Evaluations)</a-typography-text>
              <Link :href="route('evaluation.index')">
                <a-button type="link" size="small" class="!font-black !text-xs">
                  មើលទាំងអស់ <ArrowRightOutlined />
                </a-button>
              </Link>
            </a-flex>
            
            <a-table 
              :columns="recentColumns" 
              :data-source="stats.recentEvaluations" 
              :pagination="false"
              row-key="id"
              class="premium-table"
            >
              <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'teacher'">
                  <a-space :size="12">
                    <AvatarTable 
                      :avatar="record.teacher?.user_information?.avatar" 
                      :first-name="record.teacher?.user_information?.full_name" 
                      :size="36"
                    />
                    <a-typography-text strong class="text-xs leading-tight">
                      {{ record.teacher?.user_information?.full_name }}
                    </a-typography-text>
                  </a-space>
                </template>
                <template v-if="column.key === 'major'">
                  <a-typography-text type="secondary" strong class="text-xs">
                    {{ record.major_degree_level?.major?.name || '—' }}
                  </a-typography-text>
                </template>
                <template v-if="column.key === 'shift'">
                  <a-tag color="processing" class="!border-none !font-black !text-[10px] uppercase tracking-widest !rounded-full">
                    {{ record.study_shift?.name }}
                  </a-tag>
                </template>
                <template v-if="column.key === 'created_at'">
                  <a-typography-text type="secondary" class="text-[10px] font-black uppercase tracking-widest">
                    {{ formatDate(record.created_at) }}
                  </a-typography-text>
                </template>
              </template>
            </a-table>
          </a-card>
        </a-col>

        <!-- Right Column: Distribution & Top Teachers -->
        <a-col :xs="24" :lg="8">
          <a-flex vertical :gap="32">
            <!-- Shift Distribution Chart -->
            <a-card :bordered="false" class="!rounded-[2.5rem] shadow-sm">
              <a-flex vertical :gap="24">
                <a-flex align="center" :gap="8">
                  <ProjectOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                  <a-typography-text strong type="secondary" class="text-[10px] uppercase tracking-widest">
                    ការបែងចែកតាមវេនសិក្សា (Shift Distribution)
                  </a-typography-text>
                </a-flex>
                <div class="h-[240px]">
                  <apexchart type="donut" height="240" :options="donutOptions" :series="donutSeries" />
                </div>
              </a-flex>
            </a-card>

            <!-- Top Evaluated -->
            <a-card :bordered="false" class="!rounded-[2.5rem] shadow-sm">
              <a-flex vertical :gap="24">
                <a-flex align="center" :gap="8">
                  <UserOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                  <a-typography-text strong type="secondary" class="text-[10px] uppercase tracking-widest">
                    គ្រូបង្រៀនឆ្នើម (Top Evaluated)
                  </a-typography-text>
                </a-flex>
                
                <a-flex vertical :gap="24">
                  <a-flex v-for="item in stats.teacherStats" :key="item.teacher?.id" align="center" :gap="16" class="group">
                    <AvatarTable 
                      :avatar="item.teacher?.user_information?.avatar" 
                      :first-name="item.teacher?.user_information?.full_name" 
                      :size="48"
                      class="shadow-sm group-hover:scale-105 transition-transform"
                    />
                    <a-flex vertical :gap="4" style="flex: 1; min-width: 0">
                      <a-typography-text strong class="text-xs truncate">{{ item.teacher?.user_information?.full_name }}</a-typography-text>
                      <a-flex align="center" :gap="8">
                        <a-typography-text type="secondary" class="text-[9px] font-black uppercase tracking-widest">
                          វាយតម្លៃ៖ {{ item.total_evaluations }}
                        </a-typography-text>
                        <a-divider type="vertical" />
                        <a-flex align="center" :gap="6">
                          <a-progress 
                            :percent="(parseFloat(item.avg_score || 0) / 5) * 100" 
                            :steps="5" 
                            size="small" 
                            :stroke-color="getScoreHexColor(item.avg_score)"
                            :show-info="false"
                            class="!m-0 !w-12"
                          />
                          <a-typography-text strong class="text-xs" :style="{ color: getScoreHexColor(item.avg_score) }">
                            {{ parseFloat(item.avg_score).toFixed(1) }}
                          </a-typography-text>
                        </a-flex>
                      </a-flex>
                    </a-flex>
                  </a-flex>
                </a-flex>
              </a-flex>
            </a-card>
          </a-flex>
        </a-col>
      </a-row>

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
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue'
import AvatarTable from '../components/AvatarTable.vue';
import apexchart from 'vue3-apexcharts';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  stats: Object,
  academicYears: Array,
  semesters: Array,
  filters: Object,
});

const kpiStats = computed(() => [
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
        value: props.stats.shiftStats.length,
        icon: CalendarOutlined,
        color: '#52c41a',
        trend: 'Shifts',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    {
        title: 'គ្រូបង្រៀន',
        value: props.stats.teacherStats.length,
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
]);

const quickActions = [
  { title: 'គ្រប់គ្រងការវាយតម្លៃ', subtitle: 'Management', icon: ProjectOutlined, href: route('evaluation.index'), color: '#4f46e5' },
  { title: 'គ្រប់គ្រងលក្ខខណ្ឌ', subtitle: 'Criteria', icon: SettingOutlined, href: route('evaluation.criteria.index'), color: '#ec4899' },
  { title: 'គ្រប់គ្រងទម្រង់', subtitle: 'Forms', icon: FileDoneOutlined, href: route('evaluation.forms.index'), color: '#10b981' },
  { title: 'របាយការណ៍សរុប', subtitle: 'Reports', icon: FileTextOutlined, href: route('evaluation.reports.index'), color: '#f59e0b' },
];

const chartSeries = computed(() => [{
    name: 'Total Evaluations',
    data: props.stats.monthlyTrend.map(item => item.total)
}]);

const chartOptions = computed(() => ({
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
        categories: props.stats.monthlyTrend.map(item => dayjs(item.month).format('MMM YYYY')),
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
}));

const donutSeries = computed(() => props.stats.shiftStats.map(item => item.total));
const donutOptions = computed(() => ({
    chart: {
        type: 'donut',
        fontFamily: 'Inter',
    },
    labels: props.stats.shiftStats.map(item => item.study_shift?.name || 'Unknown'),
    colors: ['#1890ff', '#52c41a', '#faad14', '#722ed1', '#13c2c2'],
    stroke: { show: false },
    dataLabels: { enabled: false },
    legend: {
        position: 'bottom',
        fontSize: '11px',
        fontWeight: 600,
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
                        fontWeight: 900,
                        color: isDarkMode.value ? '#94a3b8' : '#64748b',
                        formatter: () => props.stats.totalEvaluations
                    },
                    value: {
                        fontSize: '20px',
                        fontWeight: 900,
                        color: isDarkMode.value ? '#fff' : '#1e293b',
                    }
                }
            }
        }
    }
}));

const filterData = reactive({
    academic_year_id: props.filters?.academic_year_id || null,
    semester_id: props.filters?.semester_id || null
});

const filteredSemesters = computed(() => {
    if (!filterData.academic_year_id) return props.semesters;
    return props.semesters.filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id));
});

const handleYearChange = () => {
    filterData.semester_id = null;
    handleFilter();
};

const handleFilter = () => {
    router.get(route('evaluation.dashboard'), filterData, {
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







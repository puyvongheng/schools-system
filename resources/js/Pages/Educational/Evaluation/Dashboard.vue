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
              <div class="text-gray-400 text-xs font-medium uppercase tracking-wider">ការចូលរួមសរុប</div>
              <div class="text-lg font-bold text-slate-800 mt-1">
                {{ item.joined_student }} / {{ item.total_student }} នាក់
              </div>
              <div class="text-xs text-blue-500 mt-0.5">
                {{ item.total_student > 0 ? ((item.joined_student / item.total_student) * 100).toFixed(1) : 0 }}%
                រួចរាល់
              </div>
            </div>
          </div>
        </div>

      <a-row :gutter="[32, 32]">
        <!-- Shift Distribution -->
    

        <!-- Top Evaluated Teachers -->
        <a-col :xs="24" :md="16">
          <a-card :bordered="false" >
            <a-flex vertical :gap="20">
              <a-flex align="center" :gap="8">
                <UserOutlined :style="{ color: token.colorPrimary }" />
                <a-typography-text class="!text-sm !block">គ្រូបង្រៀនឆ្នើម (Top Evaluated)</a-typography-text>
              </a-flex>
              <a-row :gutter="[16, 16]">
                <a-col v-for="item in stats.teacherStats" :key="item.teacher?.id" :xs="24" :sm="12" :lg="8">
                  <div class="flex items-center gap-3 p-3  bg-black/5 dark:bg-white/5 hover:bg-black/10 dark:hover:bg-white/10 transition-all group">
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
                           :stroke-color="item.grade_color"
                             :show-info="false"
                          class="!m-0 !w-10"
                        />
                        <a-typography-text class="!text-xs !font-bold" :style="{ color: getScoreHexColor(item.avg_score) }">
                          {{ parseFloat(item.avg_score).toFixed(1) }}
                        </a-typography-text>

                          <a-tag :color="item.grade_color" class="!m-0 !ml-2">
                            {{ item.grade }}
                          </a-tag>
                       

                      </a-flex>
                    </div>
                  </div>
                </a-col>
              </a-row>
            </a-flex>
          </a-card>


          <a-card :bordered="false" >
            <a-flex vertical :gap="20">
              <a-flex align="center" :gap="8">
                <UserOutlined :style="{ color: token.colorPrimary }" />
                <a-typography-text class="!text-sm !block">គ្រូបង្រៀនទាបជាងគេ (Unrated Teachers)</a-typography-text>
              </a-flex>
              <a-row :gutter="[16, 16]">
                <a-col v-for="item in stats.teacherStatsUn" :key="item.teacher?.id" :xs="24" :sm="12" :lg="8">
                  <div class="flex items-center gap-3 p-3  bg-black/5 dark:bg-white/5 hover:bg-black/10 dark:hover:bg-white/10 transition-all group">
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

                          :stroke-color="item.grade_color"
                          :show-info="false"
                          class="!m-0 !w-10"
                        />


                        <a-typography-text class="!text-xs !font-bold" :style="{ color: getScoreHexColor(item.avg_score) }">
                          {{ parseFloat(item.avg_score).toFixed(1) }}
                        </a-typography-text>

                          <a-tag :color="item.grade_color" class="!m-0 !ml-2">
                            {{ item.grade }}
                          </a-tag>
                      </a-flex>
                    </div>
                  </div>
                </a-col>
              </a-row>
            </a-flex>
          </a-card>

        </a-col>




         

        

              <!-- Department Teacher Count Chart -->
        <a-col :xs="24" :lg="7">
          <a-card :bordered="false"  :body-style="{ padding: 0 }">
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

      {{ managementRatio }}
        {{ studentRatio }}


      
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
  limit: Number,
  total_teachers: Number,
  total_teachers_have_form:Number,
  total_management_have_form: Number,
  total_students_have_form: Number,
  management_limit:Number,
  student_limit: Number,
  managementRatio: Number,
  studentRatio: Number,
  yearSummary: Array,
});

const remaining_students = computed(() => {
  return "Total: " +(props.stats.totalEvaluationsManagement+props.stats.totalEvaluationsStudent)   + "/"+ props.limit  ;
});


const remaining_students_percent = computed(() => {
    if (!props.limit) return 0; // ការពារ Division by zero
    const totalEvaluations = (props.stats.totalEvaluationsManagement || 0) + (props.stats.totalEvaluationsStudent || 0);
    const percent = (totalEvaluations / props.limit) * 100;
   return Math.round(percent); 
    
});




const remaining_teachers = computed(() => {
  return "Total: " + props.total_teachers_have_form  + "/"+ props.total_teachers  ;
});

const remaining_teachers_percent = computed(() => {
    if (!props.total_teachers) return 0; // ការពារកុំឱ្យចែកនឹង 0 (Division by zero)
    return Math.round((props.total_teachers_have_form / props.total_teachers) * 100);
});



const management = computed(() => {
    return  "Total: " +props.stats.totalEvaluationsManagement + "/"+  props.management_limit ;
});

const management_percent = computed(() => {
    if (!props.management_limit) return 0; // ការពារ Division by zero
    const totalEvaluations =  props.stats.totalEvaluationsManagement  ;
    const percent = (totalEvaluations / props.management_limit) * 100;
   return Math.round(percent); 
    
});

const student = computed(() => {
    return  "Total: " +props.stats.totalEvaluationsStudent +"/"+ props.student_limit ;
});

const student_percent = computed(() => {
    if (!props.student_limit) return 0; // ការពារ Division by zero
    const totalEvaluations =  props.stats.totalEvaluationsStudent  ;
    const percent = (totalEvaluations / props.student_limit) * 100;
   return Math.round(percent); 
    
});




const kpiStats = computed(() => {
    if (!props.stats) return [];
    return [
    {
        title: 'សរុបការវាយតម្លៃ',
        value:remaining_students,
        icon: FileDoneOutlined,
        color: '#1890ff',
percent: remaining_students_percent.value,        // trend: remaining_students_percent,
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },

           {
        title: 'សិស្សដែលបានវាយតម្លៃ',
        value:student || 0,
        icon: FileDoneOutlined,
        percent: student_percent.value,  
        color: '#1890ff',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },



    

       {
        title: 'អ្នកគ្រប់គ្រងដែលបានវាយតម្លៃ',
        value:management,
        icon: FileDoneOutlined,
        percent: management_percent.value,    
        color: '#1890ff',
        // trend: remaining_students_percent,
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },


    {
        title: 'គ្រូបង្រៀន',
        value: remaining_teachers,
        icon: UserOutlined,
        color: '#faad14',
        percent: remaining_teachers_percent.value, 
       
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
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
        name: 'ការវាយតម្លៃ (Evaluations)',
        data: props.stats.monthlyTrend?.map(item => item.total) || []
    }];
});

const chartOptions = computed(() => {
    if (!props.stats) return {};
    const dark = isDarkMode.value;
    const text = dark ? '#e2e8f0' : '#64748b';
    const grid = dark ? '#334155' : '#f1f5f9';
    return {
        chart: {
            type: 'bar',
            background: dark ? '#0f172a' : '#fff',
            toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } },
            fontFamily: 'inherit',
            animations: { enabled: true, easing: 'easeinout', speed: 700 }
        },
        colors: [token.value.colorPrimary],
        plotOptions: {
            bar: { horizontal: false, columnWidth: '55%', borderRadius: 6, dataLabels: { position: 'top' } }
        },
        dataLabels: {
            enabled: true,
            offsetY: -20,
            style: { fontSize: '11px', fontWeight: 700, colors: [dark ? '#e2e8f0' : '#334155'] },
            formatter: val => val
        },
        stroke: { show: true, width: 1, colors: [dark ? '#1e293b' : '#fff'] },
        grid: { borderColor: grid, strokeDashArray: 4, yaxis: { lines: { show: true } }, xaxis: { lines: { show: false } } },
        xaxis: {
            categories: props.stats.monthlyTrend?.map(item => dayjs(item.month).format('MMM YYYY')) || [],
            labels: { style: { colors: text, fontSize: '11px' } },
            axisBorder: { color: grid },
            axisTicks: { color: grid }
        },
        yaxis: {
            title: { text: 'ចំនួនការវាយតម្លៃ', style: { color: text } },
            labels: { style: { colors: text } }
        },
        legend: { labels: { colors: text } },
        tooltip: { theme: dark ? 'dark' : 'light' }
    };
});

const deptBarSeries = computed(() => [{
  name: 'ចំនួនគ្រូ (Teachers)',
  data: props.stats?.departmentStats?.map(d => d.total_teachers) || []
}]);

const deptBarOptions = computed(() => {
  const dark = isDarkMode.value;
  const text = dark ? '#e2e8f0' : '#64748b';
  const grid = dark ? '#334155' : '#f1f5f9';
  return {
    chart: {
      type: 'bar',
      background: dark ? '#0f172a' : '#fff',
      toolbar: { show: false },
      fontFamily: 'inherit',
      animations: { enabled: true, easing: 'easeinout', speed: 700 }
    },
    colors: ['#8b5cf6'],
    plotOptions: {
      bar: { borderRadius: 6, horizontal: true, barHeight: '55%', dataLabels: { position: 'top' } }
    },
    dataLabels: {
      enabled: true,
      formatter: val => val + ' នាក់',
      offsetX: 30,
      style: { fontSize: '11px', fontWeight: 700, colors: [dark ? '#e2e8f0' : '#64748b'] }
    },
    stroke: { show: true, width: 1, colors: [dark ? '#1e293b' : '#fff'] },
    xaxis: {
      categories: props.stats?.departmentStats?.map(d => d.department_name) || [],
      axisBorder: { color: grid },
      axisTicks: { color: grid },
      labels: { style: { fontSize: '11px', colors: text } }
    },
    yaxis: { labels: { style: { colors: text } } },
    grid: { borderColor: grid, strokeDashArray: 4 },
    tooltip: { theme: dark ? 'dark' : 'light' }
  };
});

const donutSeries = computed(() => [{
    name: 'ការវាយតម្លៃ (Evaluations)',
    data: props.stats?.shiftStats?.map(item => item.total) || []
}]);

const donutOptions = computed(() => {
    if (!props.stats) return {};
    const dark = isDarkMode.value;
    const text = dark ? '#e2e8f0' : '#64748b';
    const grid = dark ? '#334155' : '#f1f5f9';
    return {
        chart: {
            type: 'bar',
            background: dark ? '#0f172a' : '#fff',
            toolbar: { show: false },
            fontFamily: 'inherit',
            animations: { enabled: true, easing: 'easeinout', speed: 700 }
        },
        colors: ['#1890ff', '#52c41a', '#faad14', '#722ed1', '#13c2c2'],
        plotOptions: {
            bar: { horizontal: false, columnWidth: '55%', borderRadius: 6, distributed: true, dataLabels: { position: 'top' } }
        },
        dataLabels: {
            enabled: true,
            offsetY: -20,
            style: { fontSize: '11px', fontWeight: 700, colors: [dark ? '#e2e8f0' : '#334155'] },
            formatter: val => val
        },
        stroke: { show: true, width: 1, colors: [dark ? '#1e293b' : '#fff'] },
        xaxis: {
            categories: props.stats.shiftStats?.map(item => item.study_shift?.name || 'Unknown') || [],
            labels: { style: { fontSize: '11px', fontWeight: 600, colors: text } },
            axisBorder: { color: grid },
            axisTicks: { color: grid }
        },
        yaxis: {
            title: { text: 'ចំនួនការវាយតម្លៃ', style: { color: text } },
            labels: { style: { colors: text } }
        },
        grid: { borderColor: grid, strokeDashArray: 4, yaxis: { lines: { show: true } } },
        legend: { show: false },
        tooltip: { theme: dark ? 'dark' : 'light', y: { formatter: val => val + ' ការវាយតម្លៃ' } }
    };
});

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







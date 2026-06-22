<template>
  <CollaborationOverlay page-key="evaluation-teacher-report" />

  <PageHeader title="របាយការណ៍វាយតម្លៃគ្រូបង្រៀន (Teacher Evaluation Reports)">
    <template #extra>
    
          <!-- <PdfExporter 
            :pdf-url="route('evaluation.reports.export', { ...filterData, format: 'xlsx' })" 
            :show-drawer="false"
          >
            <template #button-label>Export Excel</template>
          </PdfExporter>

          <PdfExporter 
            :pdf-url="route('evaluation.reports.export', { ...filterData, format: 'pdf' })" 
            :show-drawer="true"
          >
            <template #button-label>Export PDF</template>
          </PdfExporter> -->
  
    </template>
  </PageHeader>


  <!-- FILTERS -->
    <a-form layout="vertical">
      <a-row :gutter="[16, 16]" align="bottom">
        <a-col :xs="24" :sm="12" :md="8" :lg="5">
          <a-form-item label="ឆ្នាំសិក្សា (Academic Year)" class="mb-0">
            <a-select 
              v-model:value="filterData.academic_year_id" 
              class="w-full" 
              placeholder="គ្រប់ឆ្នាំសិក្សា" 
              allowClear 
              @change="handleFilter"
            >
              <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                {{ y.name }}
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>

        <a-col :xs="24" :sm="12" :md="8" :lg="5">
          <a-form-item label="ឆមាស (Semester)" class="mb-0">
            <a-select 
              v-model:value="filterData.semester_id" 
              class="w-full" 
              placeholder="គ្រប់ឆមាស" 
              allowClear 
              @change="handleFilter"
            >
              <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                ឆមាសទី {{ s.name }}
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>

        <a-col :xs="24" :sm="12" :md="8" :lg="5">
          <a-form-item label="មហាវិទ្យាល័យ (Faculty)" class="mb-0">
            <a-select 
              v-model:value="filterData.faculty_id" 
              class="w-full" 
              placeholder="គ្រប់មហាវិទ្យាល័យ" 
              allowClear 
              @change="handleFacultyChange"
            >
              <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                {{ f.name }}
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>

        <a-col :xs="24" :sm="12" :md="8" :lg="5">
          <a-form-item label="ដេប៉ាតេម៉ង់ (Department)" class="mb-0">
            <a-select 
              v-model:value="filterData.department_id" 
              class="w-full" 
              placeholder="ជ្រើសរើសដេប៉ាតេម៉ង់" 
              allowClear 
              @change="handleFilter"
              :disabled="!filterData.faculty_id"
            >
              <a-select-option v-for="d in filteredDepartments" :key="d.id" :value="d.id">
                {{ d.name }}
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>

        <a-col>
          <a-button @click="resetFilters" class="!rounded-2xl">
            <template #icon><ReloadOutlined /></template>
            លុបការចម្រាញ់
          </a-button>
        </a-col>
      </a-row>
    </a-form>

    <br>
  <a-row :gutter="[24, 24]">
    <!-- LEFT COLUMN: TEACHER EVALUATION CHART -->
    <a-col :xs="24" :lg="16">
      
        <apexchart 
          type="bar" 
          height="500" 
          :options="teacherChartOptions" 
          :series="teacherChartSeries"
        ></apexchart>



    </a-col>

    <!-- RIGHT COLUMN: CHARTS -->
    <a-col :xs="24" :lg="8">
      <a-space direction="vertical" size="large" class="w-full">
        <!-- Grade Distribution Chart -->
          <apexchart 
             type="bar" 
             height="320" 
             :options="pieOptions" 
             :series="pieSeries"
          />

        <!-- Top 5 Performers Chart -->
          <apexchart 
             type="bar" 
             height="320" 
             :options="barOptions" 
             :series="barSeries"
          />
      </a-space>
    </a-col>
  </a-row>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import apexchart from "vue3-apexcharts";
import { isDarkMode } from '@/theme/store/theme';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import { 
  DownloadOutlined, 
  UserOutlined, 
  FormOutlined, 
  StarOutlined, 
  TrophyOutlined,
  EyeOutlined,
  SearchOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  FilePdfOutlined,
  ReloadOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
  teachers: Array,
  gradeDistribution: Object,
  top5Teachers: Array,
  academicYears: Array,
  semesters: Array,
  faculties: Array,
  departments: Array,
  filters: Object
});

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
  faculty_id: props.filters.faculty_id ? parseInt(props.filters.faculty_id) : null,
  department_id: props.filters.department_id ? parseInt(props.filters.department_id) : null,
});

// COMPUTED STATS
const totalResponses = computed(() => {
  return props.teachers.reduce((sum, t) => sum + t.response_count, 0);
});

const globalAvg = computed(() => {
  const activeTeachers = props.teachers.filter(t => t.response_count > 0);
  if (activeTeachers.length === 0) return 0;
  const sum = activeTeachers.reduce((acc, t) => acc + t.avg_score, 0);
  return (sum / activeTeachers.length).toFixed(2);
});

const topTeacherName = computed(() => {
  const sorted = [...props.teachers].sort((a, b) => b.avg_score - a.avg_score);
  return sorted[0]?.avg_score > 0 ? sorted[0].name : 'N/A';
});

// HANDLERS
const handleFilter = () => {
  router.get(route('evaluation.reports.index'), filterData, {
    preserveState: true,
    replace: true
  });
};

const handleFacultyChange = () => {
  filterData.department_id = null;
  handleFilter();
};

const filteredDepartments = computed(() => {
  if (!filterData.faculty_id) return (props.departments || []);
  return (props.departments || []).filter(d => Number(d.faculty_id) === Number(filterData.faculty_id));
});

// CHART DATA
const gradeLabels = computed(() => Object.keys(props.gradeDistribution));
const gradeValues = computed(() => Object.values(props.gradeDistribution));

const pieSeries = computed(() => [
  {
    name: 'ចំនួនគ្រូ (Teachers)',
    data: gradeValues.value
  }
]);

const pieOptions = computed(() => {
  const dark = isDarkMode.value;
  const text = dark ? '#e2e8f0' : '#64748b';
  const grid = dark ? '#334155' : '#f1f5f9';

  return {
    chart: {
      type: 'bar',
      fontFamily: 'inherit',
      background: dark ? '##0f172a' : '#fbfdfe',
      toolbar: { show: false },
      animations: { enabled: true, easing: 'easeinout', speed: 700 }
    },
    colors: ['#52c41a', '#1890ff', '#faad14', '#ff4d4f', '#94a3b8'],
    plotOptions: {
      bar: {
        horizontal: false,
        borderRadius: 0,
        columnWidth: '55%',
        distributed: true,
        dataLabels: { position: 'top' }
      }
    },

        // ថែម Title នៅត្រង់នេះ
  title: {
    text: '  ការចែកចាយនិទ្ទេស ', // ឈ្មោះ Title
    align: 'left', // អាចដូរជា 'center' ឬ 'right'
    offsetX: 0,
    offsetY: 0,
    floating: false,
    style: {
      fontSize: '18px',
      fontWeight: 'bold',
      fontFamily: 'Kantumruy Pro, sans-serif', // ប្រើ Font ខ្មែរឱ្យសមរម្យ
      color: '#263238'
    },
  },
    dataLabels: {
      enabled: true,
      offsetY: -22,
      style: { fontSize: '13px', fontWeight: 700, colors: [dark ? '#e2e8f0' : '#334155'] },
      formatter: (val) => val + ' នាក់'
    },
    xaxis: {
      categories: gradeLabels.value,
      labels: { style: { fontSize: '13px', fontWeight: 700, colors: text } },
      axisBorder: { show: false },
      axisTicks: { show: false }
    },
    yaxis: {
      title: { text: 'ចំនួនគ្រូ', style: { color: text } },
      labels: { style: { colors: text } }
    },
    grid: { borderColor: grid, strokeDashArray: 4, yaxis: { lines: { show: true } } },
    legend: { show: false },
    tooltip: {
      theme: dark ? 'dark' : 'light',
      y: { formatter: (val) => val + ' នាក់' }
    }
  };
});

const teacherChartSeries = computed(() => [
  {
    name: 'ពិន្ទុមធ្យម (Avg Score)',
    data: props.teachers.map(t => parseFloat(t.avg_score).toFixed(2))
  },
  {
    name: 'និស្សិតចូលរួម % (Student Participation)',
    data: props.teachers.map(t => t.student_limit > 0 ? Math.round((t.student_response_count / t.student_limit) * 100) : 0)
  },
  {
    name: 'ថ្នាក់ដឹកនាំចូលរួម % (Management Participation)',
    data: props.teachers.map(t => t.management_limit > 0 ? Math.round((t.management_response_count / t.management_limit) * 100) : 0)
  }
]);


const teacherChartOptions = computed(() => {
  const dark = isDarkMode.value;
  const text = dark ? '#e2e8f0' : '#64748b';
  const grid = dark ? '#334155' : '#f1f5f9';
  return {

    chart: {
      id: 'teacher-chart',
      type: 'bar',
      stacked: false,
      background: dark ? '##0f172a' : '#fbfdfe',
      toolbar: {
        show: true,
        tools: {
          download: true,
          selection: true,
          zoom: true,
          zoomin: true,
          zoomout: true,
          pan: true,
          reset: true
        }
      },


      animations: {
        enabled: true,
        easing: 'easeinout',
        speed: 800,
        animateGradually: { enabled: true, delay: 150 }
      }
    },

    // ថែម Title នៅត្រង់នេះ
  title: {
    text: 'របាយការណ៍វាយតម្លៃគ្រូបង្រៀន (Teacher Evaluation Reports)', // ឈ្មោះ Title
    align: 'left', // អាចដូរជា 'center' ឬ 'right'
    offsetX: 0,
    offsetY: 0,
    floating: false,
    style: {
      fontSize: '18px',
      fontWeight: 'bold',
      fontFamily: 'Kantumruy Pro, sans-serif', // ប្រើ Font ខ្មែរឱ្យសមរម្យ
      color: '#263238'
    },
  },


    colors: ['#4f46e5', '#10b981', '#f59e0b'],
    plotOptions: {
      bar: {
        horizontal: false,
        columnWidth: '75%',// 
        borderRadius: 0,
        dataLabels: {
          orientation: 'vertical',
           position: 'top'

           },
        distributed: false
      }
    },

      dataLabels: {
          orientation: 'vertical',

offsetY: 10,
          style: {
          fontSize: '9px',
          verticalAlign: 'top',
          horizontalAlign: 'center',
          fontWeight: 600,
          colors: dark ? ['#93c5fd', '#86efac', '#fcd34d'] : ['#4f46e5', '#10b981', '#f59e0b']
        },

      formatter: function(val, { seriesIndex }) {
        if (val > 100) return "";
        if (seriesIndex === 0) return val.toFixed(2);
        return val + '%';
      }
    },


    stroke: {
      show: true,
      width: 1,
      colors: [dark ? '#1e293b' : '#fff']
    },
    xaxis: {
      categories: props.teachers.map(t => t.name),
      labels: {

        show: true,
    // --- ថែម ឬកែសម្រួលត្រង់ចំណុចទាំងនេះ ---
    rotate: -90,          // បង្ខំឱ្យបង្វិល -90 ដឺក្រេ ដើម្បីឱ្យអក្សរឈរត្រង់ស្អាត
    rotateAlways: true,   // បើកទោះបីជាបង្គោលតិច ឬច្រើន ក៏ត្រូវតែឈរដែរ
    minHeight: 120,       // ផ្ដល់កម្ពស់ផ្នែកខាងក្រោមឱ្យវែងបន្តិច កុំឱ្យដាច់ឈ្មោះគ្រូដែលវែងៗ
    maxHeight: 180,       // កម្រិតកម្ពស់អតិបរមាសម្រាប់ឈ្មោះ


         style: { colors: text, fontSize: '12px', fontWeight: 600 } },
      axisBorder: { color: dark ? '#334155' : '#e2e8f0' },
      axisTicks: { color: dark ? '#334155' : '#e2e8f0' }

    },

    yaxis: [
      {
        min: 0,
        max: 5,
        tickAmount: 5,
        title: {
          text: 'ពិន្ទុមធ្យម (Avg Score / 5)',
          style: { color: dark ? '#93c5fd' : '#4f46e5', fontWeight: 700 }
        },
        labels: { style: { colors: text, fontWeight: 600 } }
      },
      {
        min: 0,
        max: 100,
        opposite: true,
        title: {
          text: 'ភាគរយចូលរួម (%)',
          style: { color: text, fontWeight: 700 }
        },
        labels: { style: { colors: text, fontWeight: 600 } }
      },
      {
        show: false,
        min: 0,
        max: 100
      }
    ],

    grid: {
      borderColor: grid,
      strokeDashArray: 4,
      xaxis: { lines: { show: false } },
      yaxis: { lines: { show: true } }
    },
    legend: {
      position: 'top',
      horizontalAlign: 'right',
      offsetY: -10,
      itemMargin: { horizontal: 10, vertical: 0 },
      markers: { radius: 6 },
      labels: { colors: text }
    },
    fill: { opacity: 0.85, type: 'solid' },
    tooltip: {
      shared: true,
      intersect: false,
      theme: dark ? 'dark' : 'light',
      style: { fontSize: '12px' },
      y: {
        formatter: function (y, { seriesIndex }) {
          if (typeof y !== 'undefined') {
            if (seriesIndex === 0) return y.toFixed(2) + ' ពិន្ទុ/5';
            return y.toFixed(0) + '%';
          }
          return y;
        }
      }
    }
  };
});

const resetFilters = () => {
  filterData.academic_year_id = null;
  filterData.semester_id = null;
  filterData.faculty_id = null;
  filterData.department_id = null;
  handleFilter();
};

const handleExport = (format) => {
  window.open(route('evaluation.reports.export', { ...filterData, format }), '_blank');
};

const viewDetails = (record) => {
   // Navigate to teacher specific analysis if needed
   message.info('Detailed analysis for ' + record.name + ' coming soon!');
};

// HELPERS
const getScoreColor = (score) => {
  if (score >= 4.5) return '#52c41a'; // Green
  if (score >= 4.0) return '#1890ff'; // Blue
  if (score >= 3.0) return '#faad14'; // Warning
  if (score > 0) return '#f5222d'; // Error
  return '#bfbfbf'; // Gray
};

const columns = [
  { title: 'គ្រូបង្រៀន (Teacher)', key: 'teacher', },
  { title: 'ភេទ (Gender)', dataIndex: 'gender', key: 'gender', },
  { title: 'មតិវាយតម្លៃ (Responses)', key: 'response_count', align: 'center', sorter: (a, b) => a.response_count - b.response_count },
  { title: 'ពិន្ទុសរុប (Total)', key: 'total_score', align: 'center' },
  { title: 'មធ្យមភាគ (Average)', key: 'avg_score', sorter: (a, b) => a.avg_score - b.avg_score },
  { title: 'និទ្ទេស (Grade)', key: 'grade', align: 'center' },
  { title: 'សកម្មភាព', key: 'action', align: 'center'},
];
</script>

<style scoped>
.premium-table :deep(.ant-table-thead > tr > th) {
  background: #f8fafc;
  font-size: 10px;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  font-weight: 900;
  color: #64748b;
  border-bottom: 1px solid #f1f5f9;
}

.premium-table :deep(.ant-table-tbody > tr > td) {
  border-bottom: 1px solid #f8fafc;
}

.premium-table :deep(.ant-table-row:hover > td) {
  background-color: #f1f5f9 !important;
}
</style>

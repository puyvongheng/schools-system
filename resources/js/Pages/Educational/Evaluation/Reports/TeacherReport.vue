<template>
  <CollaborationOverlay page-key="evaluation-teacher-report" />

  <PageHeader title="របាយការណ៍វាយតម្លៃគ្រូបង្រៀន (Teacher Evaluation Reports)">
    <template #extra>
    
          <PdfExporter 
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
          </PdfExporter>
  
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
    <!-- LEFT COLUMN: TEACHER LIST TABLE -->
    <a-col :xs="24" :lg="16">
      <a-card class="!rounded-3xl shadow-sm border-0 h-full" title="បញ្ជីគ្រូបង្រៀន (Teacher List)">
        <a-table 
          :columns="columns" 
          :data-source="teachers" 
          row-key="id"
          :scroll="{ x: 'max-content' }"
          :pagination="{ pageSize: 15, showSizeChanger: true, showTotal: (total) => `Total ${total} Teachers` }"
        >
          <template #bodyCell="{ column, record }">
            <!-- Teacher Profile -->
            <template v-if="column.key === 'teacher'">
              <div class="flex items-center gap-4 py-2">
                <AvatarTable 
                  :avatar="record.avatar" 
                  :first-name="record.name" 
                  :size="48"
                  class="border-2 border-primary/10 shadow-sm"
                />
                <div class="flex flex-col">
                  <a-typography-text class="!font-black !text-slate-800 dark:!text-white">{{ record.name }}</a-typography-text>
                  <a-typography-text type="secondary" class="!text-[10px] uppercase font-bold">{{ record.code }}</a-typography-text>
                </div>
              </div>
            </template>

            <!-- Stats -->
            <template v-if="column.key === 'response_count'">
               <a-tag color="blue" class="!rounded-full !px-3 font-bold">{{ record.response_count }}</a-tag>
            </template>

            <template v-if="column.key === 'total_score'">
               <a-typography-text strong class="!text-slate-600 dark:!text-slate-400">{{ record.total_score }}</a-typography-text>
            </template>

            <!-- Average Score & Progress Bar -->
            <template v-if="column.key === 'avg_score'">
              <div class="flex flex-col gap-2 min-w-[120px]">
                <div class="flex items-center justify-between">
                   <a-typography-text strong :style="{ color: getScoreColor(record.avg_score) }">
                     {{ record.avg_score.toFixed(2) }}
                   </a-typography-text>
                   <span class="text-[10px] text-slate-400">/ 5.00</span>
                </div>
                <div class="flex flex-col gap-1 mt-2 mb-2">
                  <div class="flex items-center gap-2">
                     <span class="text-[10px] text-slate-500 min-w-[70px]">និស្សិត: {{ record.student_response_count }}/{{ record.student_limit }}</span>
                     <a-progress 
                       :percent="record.student_limit > 0 ? Math.round((record.student_response_count / record.student_limit) * 100) : 0" 
                       size="small" 
                       stroke-color="#10b981"
                       class="m-0 flex-1"
                     />
                  </div>
                  <div class="flex items-center gap-2">
                     <span class="text-[10px] text-slate-500 min-w-[70px]">ថ្នាក់ដឹកនាំ: {{ record.management_response_count }}/{{ record.management_limit }}</span>
                     <a-progress 
                       :percent="record.management_limit > 0 ? Math.round((record.management_response_count / record.management_limit) * 100) : 0" 
                       size="small" 
                       stroke-color="#f59e0b"
                       class="m-0 flex-1"
                     />
                  </div>
                </div>
                <a-progress 
                  :percent="record.avg_score * 20" 
                  size="small" 
                  :stroke-color="getScoreColor(record.avg_score)"
                />
              </div>
            </template>

            <!-- Grade/Result -->
            <template v-if="column.key === 'grade'">
               <a-tag :color="record.grade_color" >
                  {{ record.grade }}
               </a-tag>
            </template>

            <!-- Action -->
            <template v-if="column.key === 'action'">
      
               <BtnView   @click="router.get(route('evaluation.reports.teacher', record.id))"/>
            </template>
          </template>
        </a-table>
      </a-card>
    </a-col>

    <!-- RIGHT COLUMN: CHARTS -->
    <a-col :xs="24" :lg="8">
      <a-space direction="vertical" size="large" class="w-full">
        <!-- Grade Distribution Chart -->
        <a-card class="!rounded-3xl shadow-sm border-0 w-full" title="ការចែកចាយនិទ្ទេស (Grade Distribution)">
          <apexchart 
             type="donut" 
             height="320" 
             :options="pieOptions" 
             :series="pieSeries"
          ></apexchart>
        </a-card>

        <!-- Top 5 Performers Chart -->
        <a-card class="!rounded-3xl shadow-sm border-0 w-full" title="គ្រូឆ្នើមទាំង ៥ (Top 5 Performers)">
          <apexchart 
             type="bar" 
             height="320" 
             :options="barOptions" 
             :series="barSeries"
          ></apexchart>
        </a-card>
      </a-space>
    </a-col>
  </a-row>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import apexchart from "vue3-apexcharts";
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
const pieSeries = computed(() => Object.values(props.gradeDistribution));
const pieOptions = {
  labels: Object.keys(props.gradeDistribution),
  colors: ['#52c41a', '#1890ff', '#faad14', '#ff4d4f', '#d9d9d9'],
  chart: { fontFamily: 'inherit' },
  plotOptions: {
     pie: { donut: { size: '75%' } }
  },
  legend: { position: 'bottom' }
};

const barSeries = [{
  name: 'Average Score',
  data: props.top5Teachers.map(t => t.avg_score)
}];
const barOptions = {
  chart: { type: 'bar', toolbar: { show: false } },
  colors: ['#6366f1'],
  plotOptions: {
    bar: { borderRadius: 8, horizontal: true, barHeight: '40%' }
  },
  xaxis: {
    categories: props.top5Teachers.map(t => t.name),
    max: 5
  },
  grid: { borderColor: '#f1f5f9' }
};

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

<template>
  <CollaborationOverlay page-key="evaluation-teacher-report" />

  <PageHeader title="របាយការណ៍វាយតម្លៃគ្រូបង្រៀន (Teacher Evaluation Reports)">
    <template #extra>
      <a-space>
        <a-dropdown>
          <template #overlay>
            <a-menu>
              <a-menu-item key="xlsx" @click="handleExport('xlsx')">
                <FileExcelOutlined /> ទាញយកជា Excel (.xlsx)
              </a-menu-item>
              <a-menu-item key="csv" @click="handleExport('csv')">
                <FileTextOutlined /> ទាញយកជា CSV (.csv)
              </a-menu-item>
              <a-menu-item key="pdf" @click="handleExport('pdf')">
                <FilePdfOutlined /> ទាញយកជា PDF (.pdf)
              </a-menu-item>
            </a-menu>
          </template>
          <a-button type="primary" class="!rounded-2xl shadow-md">
            <template #icon><DownloadOutlined /></template>
            នាំចេញ (Export)
          </a-button>
        </a-dropdown>
      </a-space>
    </template>
  </PageHeader>

  <!-- FILTERS -->
  <a-card class="!mb-6 !rounded-2xl shadow-sm border-0 bg-white/50 backdrop-blur-md">
    <a-form layout="vertical">
      <a-row :gutter="[16, 16]" align="bottom">
        <a-col :xs="24" :sm="12" :md="8" :lg="6">
          <a-form-item label="ឆ្នាំសិក្សា (Academic Year)" class="mb-0">
            <a-select 
              v-model:value="filterData.academic_year_id" 
              class="w-full" 
              placeholder="គ្រប់ឆ្នាំសិក្សា" 
              allowClear 
              size="large"
              @change="handleFilter"
            >
              <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                {{ y.name }}
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>

        <a-col :xs="24" :sm="12" :md="8" :lg="6">
          <a-form-item label="ឆមាស (Semester)" class="mb-0">
            <a-select 
              v-model:value="filterData.semester_id" 
              class="w-full" 
              placeholder="គ្រប់ឆមាស" 
              allowClear 
              size="large"
              @change="handleFilter"
            >
              <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                ឆមាសទី {{ s.name }}
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>

        <a-col :xs="24" :sm="12" :md="8" :lg="6">
          <a-form-item label="មហាវិទ្យាល័យ (Faculty)" class="mb-0">
            <a-select 
              v-model:value="filterData.faculty_id" 
              class="w-full" 
              placeholder="គ្រប់មហាវិទ្យាល័យ" 
              allowClear 
              size="large"
              @change="handleFilter"
            >
              <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                {{ f.name }}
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
  </a-card>

  <!-- CHARTS SECTION -->
  <a-row :gutter="[24, 24]" class="mb-8">
    <a-col :xs="24" :lg="10">
       <a-card class="!rounded-3xl shadow-sm border-0 h-full" title="ការចែកចាយនិទ្ទេស (Grade Distribution)">
          <apexchart 
             type="donut" 
             height="320" 
             :options="pieOptions" 
             :series="pieSeries"
          ></apexchart>
       </a-card>
    </a-col>
    <a-col :xs="24" :lg="14">
       <a-card class="!rounded-3xl shadow-sm border-0 h-full" title="គ្រូឆ្នើមទាំង ៥ (Top 5 Performers)">
          <apexchart 
             type="bar" 
             height="320" 
             :options="barOptions" 
             :series="barSeries"
          ></apexchart>
       </a-card>
    </a-col>
  </a-row>

  <!-- STATISTICS SUMMARY -->
  <a-row :gutter="[24, 24]" class="mb-8">
     <a-col :xs="24" :sm="12" :md="6">
        <a-card class="!rounded-3xl shadow-sm hover:shadow-md transition-all border-0 bg-gradient-to-br from-blue-500 to-blue-600 !p-1 overflow-hidden">
           <div class="p-6 text-white relative">
              <div class="text-[10px] font-black uppercase tracking-widest opacity-70">Total Teachers</div>
              <div class="text-3xl font-black mt-2">{{ teachers.length }}</div>
              <UserOutlined class="absolute right-6 top-1/2 -translate-y-1/2 text-5xl opacity-10" />
           </div>
        </a-card>
     </a-col>
     <a-col :xs="24" :sm="12" :md="6">
        <a-card class="!rounded-3xl shadow-sm hover:shadow-md transition-all border-0 bg-gradient-to-br from-purple-500 to-purple-600 !p-1 overflow-hidden">
           <div class="p-6 text-white relative">
              <div class="text-[10px] font-black uppercase tracking-widest opacity-70">Total Responses</div>
              <div class="text-3xl font-black mt-2">{{ totalResponses }}</div>
              <FormOutlined class="absolute right-6 top-1/2 -translate-y-1/2 text-5xl opacity-10" />
           </div>
        </a-card>
     </a-col>
     <a-col :xs="24" :sm="12" :md="6">
        <a-card class="!rounded-3xl shadow-sm hover:shadow-md transition-all border-0 bg-gradient-to-br from-green-500 to-green-600 !p-1 overflow-hidden">
           <div class="p-6 text-white relative">
              <div class="text-[10px] font-black uppercase tracking-widest opacity-70">Average Rating</div>
              <div class="text-3xl font-black mt-2">{{ globalAvg }} <span class="text-sm font-normal">/ 5</span></div>
              <StarOutlined class="absolute right-6 top-1/2 -translate-y-1/2 text-5xl opacity-10" />
           </div>
        </a-card>
     </a-col>
     <a-col :xs="24" :sm="12" :md="6">
        <a-card class="!rounded-3xl shadow-sm hover:shadow-md transition-all border-0 bg-gradient-to-br from-orange-500 to-orange-600 !p-1 overflow-hidden">
           <div class="p-6 text-white relative">
              <div class="text-[10px] font-black uppercase tracking-widest opacity-70">Top Performance</div>
              <div class="text-lg font-black mt-2 truncate">{{ topTeacherName }}</div>
              <TrophyOutlined class="absolute right-6 top-1/2 -translate-y-1/2 text-5xl opacity-10" />
           </div>
        </a-card>
     </a-col>
  </a-row>

  <!-- TEACHER LIST TABLE -->
  <a-card class="!rounded-3xl shadow-sm border-0 overflow-hidden" :body-style="{ padding: '0' }">
    <a-table 
      :columns="columns" 
      :data-source="teachers" 
      row-key="id"
      :pagination="{ pageSize: 15, showSizeChanger: true, showTotal: (total) => `Total ${total} Teachers` }"
      class="premium-table"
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
            <a-progress 
              :percent="record.avg_score * 20" 
              size="small" 
              :stroke-color="getScoreColor(record.avg_score)"
              :show-info="false"
              class="!m-0"
            />
          </div>
        </template>

        <!-- Grade/Result -->
        <template v-if="column.key === 'grade'">
           <a-tag :color="record.grade_color" class="!rounded-xl !px-3 !py-1 font-black !border-0 uppercase tracking-widest text-[10px]">
              {{ record.grade }}
           </a-tag>
        </template>

        <!-- Action -->
        <template v-if="column.key === 'action'">
           <a-button type="link" @click="router.get(route('evaluation.reports.teacher', record.id))">
              <template #icon><EyeOutlined /></template>
              View Analysis
           </a-button>
        </template>
      </template>
    </a-table>
  </a-card>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import apexchart from "vue3-apexcharts";
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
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
  filters: Object
});

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
  faculty_id: props.filters.faculty_id ? parseInt(props.filters.faculty_id) : null,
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
  { title: 'គ្រូបង្រៀន (Teacher)', key: 'teacher', fixed: 'left' },
  { title: 'ភេទ (Gender)', dataIndex: 'gender', key: 'gender', width: 100, align: 'center' },
  { title: 'មតិវាយតម្លៃ (Responses)', key: 'response_count', align: 'center', sorter: (a, b) => a.response_count - b.response_count },
  { title: 'ពិន្ទុសរុប (Total)', key: 'total_score', align: 'center' },
  { title: 'មធ្យមភាគ (Average)', key: 'avg_score', sorter: (a, b) => a.avg_score - b.avg_score },
  { title: 'និទ្ទេស (Grade)', key: 'grade', align: 'center' },
  { title: 'សកម្មភាព', key: 'action', align: 'center', fixed: 'right' },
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

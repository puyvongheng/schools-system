<template>
  <CollaborationOverlay page-key="evaluation-comparison" />

  <PageHeader title="ការប្រៀបធៀបតាមមហាវិទ្យាល័យ (Faculty Comparison)">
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
        <a-button class="!rounded-2xl" @click="router.visit(route('evaluation.reports.index'))">
          <template #icon><ArrowLeftOutlined /></template>
          ត្រឡប់ទៅរបាយការណ៍គ្រូ
        </a-button>
      </a-space>
    </template>
  </PageHeader>

  <!-- FILTERS -->
    <a-form layout="vertical">
      <a-row :gutter="[16, 16]" align="bottom">
        <a-col :xs="24" :sm="12" :md="8">
          <a-form-item label="ឆ្នាំសិក្សា (Academic Year)" class="mb-0">
            <a-select v-model:value="filterData.academic_year_id" class="w-full" allowClear @change="handleFilter">
              <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                {{ y.name }} {{ y.generations ? `(ជំានន់ទី ${y.generations})` : '' }}
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>
        <a-col :xs="24" :sm="12" :md="8">
          <a-form-item label="ឆមាស (Semester)" class="mb-0">
            <a-select v-model:value="filterData.semester_id" class="w-full" allowClear  @change="handleFilter">
              <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">ឆមាសទី {{ s.name }}</a-select-option>
            </a-select>
          </a-form-item>
        </a-col>
        <a-col>
          <a-button @click="resetFilters">
            <template #icon><ReloadOutlined /></template>
            លុបការចម្រាញ់
          </a-button>
        </a-col>
      </a-row>
    </a-form>

    <br>
  <!-- CHARTS SECTION -->
  <a-row :gutter="[24, 24]" class="mb-8">
     <a-col :xs="24" :lg="12">
        <a-card class="!rounded-3xl shadow-sm border-0 h-full" title="ការប្រៀបធៀបគុណភាព (Faculty Quality Benchmark)">
           <apexchart 
              type="radar" 
              height="350" 
              :options="radarOptions" 
              :series="radarSeries"
           ></apexchart>
        </a-card>
     </a-col>
     <a-col :xs="24" :lg="12" v-if="!filterData.academic_year_id">
        <a-card class="!rounded-3xl shadow-sm border-0 h-full" title="និន្នាការគុណភាពរួម (Institutional Trend)">
           <apexchart 
              type="line" 
              height="350" 
              :options="trendOptions" 
              :series="trendSeries"
           ></apexchart>
        </a-card>
     </a-col>
  </a-row>

  <a-row :gutter="[24, 24]">
    <!-- RANKING LIST -->
    <a-col :xs="24" :lg="14">
       <a-card class="!rounded-3xl shadow-sm border-0" title="ចំណាត់ថ្នាក់តាមមហាវិទ្យាល័យ (Faculty Rankings)">
          <div class="space-y-6">
             <div v-for="(item, index) in comparisonData" :key="item.id" class="relative group">
                <div class="flex items-center gap-4 mb-3">
                   <!-- Rank Badge -->
                   <div 
                      :class="[
                         'w-10 h-10 rounded-2xl flex items-center justify-center font-black text-lg shadow-sm transition-transform group-hover:scale-110',
                         index === 0 ? 'bg-gradient-to-br from-yellow-400 to-orange-500 text-white' : 
                         index === 1 ? 'bg-gradient-to-br from-slate-300 to-slate-400 text-white' :
                         index === 2 ? 'bg-gradient-to-br from-orange-400 to-amber-600 text-white' :
                         'bg-slate-100 text-slate-400'
                      ]"
                   >
                      {{ index + 1 }}
                   </div>

                   <div class="flex-1">
                      <div class="flex items-center justify-between mb-1">
                         <a-typography-text class="!font-black !text-slate-800 dark:!text-white !text-base">{{ item.name }}</a-typography-text>
                         <div class="text-right">
                            <a-typography-text strong class="!text-lg" :style="{ color: getScoreColor(item.avg_score) }">
                               {{ parseFloat(item.avg_score).toFixed(2) }}
                            </a-typography-text>
                            <span class="text-[10px] text-slate-400 ml-1">/ 5.00</span>
                         </div>
                      </div>
                      
                      <!-- Progress Bar -->
                      <a-progress 
                         :percent="item.avg_score * 20" 
                         size="small" 
                         :stroke-color="getScoreColor(item.avg_score)"
                         :show-info="false"
                         stroke-width="12"
                         class="!m-0"
                         :style="{ borderRadius: '10px' }"
                      />
                   </div>
                </div>
                
                <!-- Sub Stats -->
                <div class="flex items-center gap-4 ml-14">
                   <a-tag color="blue" class="!rounded-full !px-3 font-bold !text-[9px] uppercase tracking-widest">
                      {{ item.response_count }} Responses
                   </a-tag>
                   <a-tag color="purple" class="!rounded-full !px-3 font-bold !text-[9px] uppercase tracking-widest">
                      {{ item.total_points }} Points
                   </a-tag>
                </div>
             </div>

             <div v-if="comparisonData.length === 0" class="py-20 text-center">
                <a-empty description="មិនទាន់មានទិន្នន័យប្រៀបធៀបសម្រាប់គ្រានេះទេ" />
             </div>
          </div>
       </a-card>
    </a-col>

    <!-- SUMMARY & TRENDS -->
    <a-col :xs="24" :lg="10">
       <div class="space-y-6">
          <a-card class="!rounded-3xl shadow-sm border-0 bg-gradient-to-br from-indigo-600 to-blue-700 text-white !p-2 overflow-hidden relative">
             <div class="p-6 relative z-10">
                <a-typography-text class="!text-white/70 font-black uppercase tracking-widest !text-[10px]">Best Performing Faculty</a-typography-text>
                <a-typography-title :level="2" class="!text-white !mt-2 !mb-6 !font-black italic">
                   {{ comparisonData[0]?.name || 'N/A' }}
                </a-typography-title>
                <div class="flex items-center gap-2">
                   <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl">🏆</div>
                   <div>
                      <div class="text-xs opacity-70">Average Score</div>
                      <div class="text-2xl font-black">{{ comparisonData[0] ? parseFloat(comparisonData[0].avg_score).toFixed(2) : '0.00' }}</div>
                   </div>
                </div>
             </div>
             <TrophyOutlined class="absolute -right-4 -bottom-4 text-[160px] text-white/5 -rotate-12" />
          </a-card>

          <!-- INSIGHTS -->
          <a-card class="!rounded-3xl shadow-sm border-0" title="ការវិភាគទូទៅ (Global Insights)">
             <div class="space-y-6">
                <div class="p-4 rounded-3xl bg-blue-50 dark:bg-white/5 border border-blue-100 dark:border-white/10">
                   <div class="flex items-center gap-3 mb-3">
                      <div class="w-8 h-8 rounded-xl bg-blue-500 flex items-center justify-center text-white"><BarChartOutlined /></div>
                      <span class="text-xs font-black uppercase tracking-widest text-slate-500">Overall Participation</span>
                   </div>
                   <div class="text-2xl font-black text-slate-800 dark:text-white">{{ globalTotalResponses }} <span class="text-xs font-normal opacity-50 ml-1">Evaluations Submitted</span></div>
                </div>

                <div class="p-4 rounded-3xl bg-emerald-50 dark:bg-white/5 border border-emerald-100 dark:border-white/10">
                   <div class="flex items-center gap-3 mb-3">
                      <div class="w-8 h-8 rounded-xl bg-emerald-500 flex items-center justify-center text-white"><StarOutlined /></div>
                      <span class="text-xs font-black uppercase tracking-widest text-slate-500">Global Avg Quality</span>
                   </div>
                   <div class="text-2xl font-black text-slate-800 dark:text-white">{{ globalAvgScore }} <span class="text-xs font-normal opacity-50 ml-1">/ 5.00</span></div>
                </div>
             </div>
          </a-card>
       </div>
    </a-col>
  </a-row>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import apexchart from "vue3-apexcharts";
import PageHeader from '@/Pages/components/PageHeader.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import { 
  TrophyOutlined, 
  BarChartOutlined, 
  StarOutlined, 
  LineChartOutlined,
  DashboardOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  FilePdfOutlined,
  ArrowLeftOutlined,
  ReloadOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
  comparisonData: Array,
  trends: Array,
  academicYears: Array,
  semesters: Array,
  filters: Object
});

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
});

// CHART DATA
const radarSeries = [{
  name: 'Average Score',
  data: props.comparisonData.map(item => parseFloat(item.avg_score).toFixed(2))
}];
const radarOptions = {
  chart: { toolbar: { show: false } },
  xaxis: {
    categories: props.comparisonData.map(item => item.name)
  },
  colors: ['#4f46e5'],
  markers: { size: 4 },
  fill: { opacity: 0.2 }
};

const trendSeries = [{
  name: 'Global Avg',
  data: props.trends.map(t => parseFloat(t.avg_score).toFixed(2))
}];
const trendOptions = {
  chart: { toolbar: { show: false }, zoom: { enabled: false } },
  stroke: { curve: 'smooth', width: 4 },
  colors: ['#10b981'],
  xaxis: {
    categories: props.trends.map(t => t.year_name)
  },
  yaxis: { min: 0, max: 5 },
  markers: { size: 6 }
};

// COMPUTED
const globalTotalResponses = computed(() => {
  return props.comparisonData.reduce((sum, item) => sum + item.response_count, 0);
});

const globalAvgScore = computed(() => {
  if (props.comparisonData.length === 0) return '0.00';
  const sum = props.comparisonData.reduce((acc, item) => acc + parseFloat(item.avg_score), 0);
  return (sum / props.comparisonData.length).toFixed(2);
});

// HANDLERS
const handleFilter = () => {
  router.get(route('evaluation.reports.comparison'), filterData, {
    preserveState: true,
    replace: true
  });
};

const handleExport = (format) => {
  window.open(route('evaluation.reports.exportComparison', { ...filterData, format }), '_blank');
};

const resetFilters = () => {
  filterData.academic_year_id = null;
  filterData.semester_id = null;
  handleFilter();
};

const getScoreColor = (score) => {
  if (score >= 4.5) return '#52c41a';
  if (score >= 4.0) return '#1890ff';
  if (score >= 3.0) return '#faad14';
  return '#f5222d';
};
</script>

<style scoped>
:deep(.ant-progress-inner) {
   background-color: #f1f5f9;
}
</style>

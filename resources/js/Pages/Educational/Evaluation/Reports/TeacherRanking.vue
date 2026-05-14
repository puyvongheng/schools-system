<template>
  <CollaborationOverlay page-key="evaluation-teacher-ranking" />

  <PageHeader title="ចំណាត់ថ្នាក់គ្រូបង្រៀន (Teacher Performance Rankings)">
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
          ត្រឡប់ក្រោយ
        </a-button>
      </a-space>
    </template>
  </PageHeader>

  <!-- FILTERS -->
    <a-form layout="vertical">
      <a-row :gutter="[16, 16]" align="bottom">
        <a-col :xs="24" :sm="12" :md="6">
          <a-form-item label="ឆ្នាំសិក្សា (Academic Year)" class="mb-0">
            <a-select v-model:value="filterData.academic_year_id" class="w-full" allowClear @change="handleFilter">
            <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
              {{ y.name }} {{ y.generations ? `(ជំានន់ទី ${y.generations})` : '' }}
            </a-select-option>
          </a-select>
          </a-form-item>
        </a-col>
        <a-col :xs="24" :sm="12" :md="6">
          <a-form-item label="ឆមាស (Semester)" class="mb-0">
            <a-select v-model:value="filterData.semester_id" class="w-full" allowClear  @change="handleFilter">
              <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">ឆមាសទី {{ s.name }}</a-select-option>
            </a-select>
          </a-form-item>
        </a-col>
        <a-col :xs="24" :sm="12" :md="6">
          <a-form-item label="មហាវិទ្យាល័យ (Faculty)" class="mb-0">
            <a-select v-model:value="filterData.faculty_id" class="w-full" allowClear  @change="handleFilter">
              <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">{{ f.name }}</a-select-option>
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

  <!-- TOP PERFORMANCE & NEEDS DEVELOPMENT SIDE-BY-SIDE -->
  <a-row :gutter="[24, 24]" class="mb-12">
    <!-- CHAMPIONS SECTION (TOP 3) -->
    <a-col :xs="24" :lg="14">
      <div class="flex items-center gap-3 mb-6">
         <div class="w-10 h-10 rounded-2xl bg-yellow-500 flex items-center justify-center text-white shadow-lg shadow-yellow-500/40">
            <TrophyOutlined class="text-xl" />
         </div>
         <h2 class="text-xl font-black uppercase tracking-widest text-slate-800 dark:text-white m-0">Institutional Champions (គ្រូឆ្នើម)</h2>
      </div>

      <a-row :gutter="[16, 16]" align="bottom">
         <!-- 1st Place -->
         <a-col :span="24" class="mb-4">
            <a-card class="!rounded-3xl shadow-xl border-0 bg-gradient-to-br from-yellow-400 to-orange-500 text-white hover:-translate-y-2 transition-all duration-300">
               <div class="flex items-center p-6 relative overflow-hidden">
                  <div class="relative mr-6">
                     <AvatarTable :avatar="topTeachers[0]?.avatar" :first-name="topTeachers[0]?.name" :size="100" class="border-4 border-white shadow-xl" />
                     <div class="absolute -bottom-2 -right-2 w-8 h-8 rounded-full bg-yellow-400 flex items-center justify-center text-white border-2 border-white font-black">1</div>
                  </div>
                  <div class="flex-1">
                    <h2 class="text-xl font-black text-white italic mb-1">{{ topTeachers[0]?.name || 'N/A' }}</h2>
                    <div class="text-3xl font-black text-white mb-2">{{ topTeachers[0]?.avg_score?.toFixed(2) || '0.00' }}</div>
                    <a-tag color="white" class="!rounded-full !text-orange-600 font-black !text-[10px] uppercase !px-3">{{ topTeachers[0]?.grade }}</a-tag>
                  </div>
                  <div class="ml-auto">
                    <a-button v-if="topTeachers[0]" ghost class="!rounded-2xl !text-white !border-white/50 hover:!bg-white/10 !text-[9px] font-black uppercase tracking-widest" @click="router.get(route('evaluation.reports.teacher', topTeachers[0].id))">
                       <EyeOutlined /> View Analysis
                    </a-button>
                  </div>
                  <CrownOutlined class="absolute top-2 right-2 text-6xl opacity-10 -rotate-12" />
               </div>
            </a-card>
         </a-col>

         <!-- 2nd Place -->
         <a-col :xs="24" :sm="12">
            <a-card class="!rounded-3xl shadow-sm border-0 bg-white/80 backdrop-blur-xl hover:-translate-y-2 transition-all duration-300">
               <div class="text-center p-6">
                  <div class="relative inline-block mb-4">
                     <AvatarTable :avatar="topTeachers[1]?.avatar" :first-name="topTeachers[1]?.name" :size="70" class="border-4 border-slate-200" />
                     <div class="absolute -bottom-2 -right-2 w-6 h-6 rounded-full bg-slate-300 flex items-center justify-center text-white border-2 border-white font-black text-[10px]">2</div>
                  </div>
                  <h3 class="font-black text-slate-800 dark:text-white truncate text-sm">{{ topTeachers[1]?.name || 'N/A' }}</h3>
                  <div class="text-xl font-black text-slate-400">{{ topTeachers[1]?.avg_score?.toFixed(2) || '0.00' }}</div>
                  <div class="mt-4">
                    <a-button v-if="topTeachers[1]" type="link" size="small" class="!text-[9px] uppercase font-black" @click="router.get(route('evaluation.reports.teacher', topTeachers[1].id))">
                       <EyeOutlined /> Analysis
                    </a-button>
                  </div>
               </div>
            </a-card>
         </a-col>

         <!-- 3rd Place -->
         <a-col :xs="24" :sm="12">
            <a-card class="!rounded-3xl shadow-sm border-0 bg-white/80 backdrop-blur-xl hover:-translate-y-2 transition-all duration-300">
               <div class="text-center p-6">
                  <div class="relative inline-block mb-4">
                     <AvatarTable :avatar="topTeachers[2]?.avatar" :first-name="topTeachers[2]?.name" :size="70" class="border-4 border-orange-200" />
                     <div class="absolute -bottom-2 -right-2 w-6 h-6 rounded-full bg-orange-400 flex items-center justify-center text-white border-2 border-white font-black text-[10px]">3</div>
                  </div>
                  <h3 class="font-black text-slate-800 dark:text-white truncate text-sm">{{ topTeachers[2]?.name || 'N/A' }}</h3>
                  <div class="text-xl font-black text-orange-400">{{ topTeachers[2]?.avg_score?.toFixed(2) || '0.00' }}</div>
                  <div class="mt-4">
                    <a-button v-if="topTeachers[2]" type="link" size="small" class="!text-[9px] uppercase font-black !text-orange-500" @click="router.get(route('evaluation.reports.teacher', topTeachers[2].id))">
                       <EyeOutlined /> Analysis
                    </a-button>
                  </div>
               </div>
            </a-card>
         </a-col>
      </a-row>
    </a-col>

    <!-- NEEDS IMPROVEMENT (BOTTOM 3) -->
    <a-col :xs="24" :lg="10" v-if="bottomTeachers.length > 0">
      <div class="flex items-center gap-3 mb-6">
         <div class="w-10 h-10 rounded-2xl bg-rose-500 flex items-center justify-center text-white shadow-lg shadow-rose-500/40">
            <WarningOutlined class="text-xl" />
         </div>
         <h2 class="text-xl font-black uppercase tracking-widest text-slate-800 dark:text-white m-0">Needs Development (គ្រូដែលត្រូវកែលម្អ)</h2>
      </div>

      <div class="space-y-4">
         <div v-for="t in bottomTeachers" :key="t.id">
            <a-card class="!rounded-3xl shadow-sm border-0 bg-rose-50/50 dark:bg-rose-900/10 border-rose-100 dark:border-rose-800/30">
               <div class="flex items-center gap-4">
                  <AvatarTable :avatar="t.avatar" :first-name="t.name" :size="56" class="border-2 border-rose-200" />
                  <div class="flex-1 min-w-0">
                     <div class="font-black text-slate-800 dark:text-white truncate">{{ t.name }}</div>
                     <div class="text-lg font-black text-rose-500">{{ t.avg_score.toFixed(2) }}</div>
                  </div>
                  <div class="text-right flex flex-col items-end gap-2">
                     <a-tag color="error" class="!rounded-full !m-0 !text-[9px] font-black uppercase">{{ t.grade }}</a-tag>
                     <a-button type="text" size="small" class="!text-rose-500 !flex !items-center" @click="router.get(route('evaluation.reports.teacher', t.id))">
                        <template #icon><EyeOutlined /></template>
                     </a-button>
                  </div>
               </div>
            </a-card>
         </div>
      </div>
    </a-col>
  </a-row>

  <!-- FULL LEADERBOARD -->
  <a-card class="!rounded-3xl shadow-sm border-0" title="តារាងចំណាត់ថ្នាក់រួម (Full Leaderboard)">
     <a-table 
       :columns="columns" 
       :data-source="rankedTeachers" 
       row-key="id"
       class="premium-table"
       :pagination="{ pageSize: 20 }"
     >
       <template #bodyCell="{ column, record, index }">
          <template v-if="column.key === 'rank'">
             <div class="font-black text-slate-400">#{{ index + 1 }}</div>
          </template>

          <template v-if="column.key === 'teacher'">
             <div class="flex items-center gap-3">
                <AvatarTable :avatar="record.avatar" :name="record.name" :size="32" />
                <span class="font-bold">{{ record.name }}</span>
             </div>
          </template>

          <template v-if="column.key === 'avg_score'">
             <div class="flex items-center gap-2">
                <a-progress :percent="record.avg_score * 20" size="small" :stroke-color="getScoreColor(record.avg_score)" :show-info="false" style="width: 60px" />
                <span class="font-black" :style="{ color: getScoreColor(record.avg_score) }">{{ record.avg_score.toFixed(2) }}</span>
             </div>
          </template>

          <template v-if="column.key === 'action'">
             <a-button type="link" @click="router.get(route('evaluation.reports.teacher', record.id))">
                <EyeOutlined /> View
             </a-button>
          </template>
       </template>
     </a-table>
  </a-card>
</template>

<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import { 
  TrophyOutlined, 
  CrownOutlined, 
  WarningOutlined, 
  EyeOutlined,
  DashboardOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  FilePdfOutlined,
  ReloadOutlined,
  ArrowLeftOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
  rankedTeachers: Array,
  topTeachers: Array,
  bottomTeachers: Array,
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

const handleFilter = () => {
  router.get(route('evaluation.reports.rankings'), filterData, {
    preserveState: true,
    replace: true
  });
};

const handleExport = (format) => {
  window.open(route('evaluation.reports.exportRanking', { ...filterData, format }), '_blank');
};

const resetFilters = () => {
  filterData.academic_year_id = null;
  filterData.semester_id = null;
  filterData.faculty_id = null;
  handleFilter();
};

const getScoreColor = (score) => {
  if (score >= 4.5) return '#52c41a';
  if (score >= 4.0) return '#1890ff';
  if (score >= 3.0) return '#faad14';
  return '#f5222d';
};

const columns = [
  { title: 'ចំណាត់ថ្នាក់', key: 'rank', width: 80, align: 'center' },
  { title: 'គ្រូបង្រៀន', key: 'teacher' },
  { title: 'មតិវាយតម្លៃ', dataIndex: 'response_count', key: 'response_count', align: 'center' },
  { title: 'មធ្យមភាគ', key: 'avg_score', align: 'center' },
  { title: 'និទ្ទេស', dataIndex: 'grade', key: 'grade', align: 'center' },
  { title: 'សកម្មភាព', key: 'action', align: 'center' },
];
</script>


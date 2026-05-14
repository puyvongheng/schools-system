<template>
  <CollaborationOverlay page-key="evaluation-teacher-analysis" />

  <PageHeader :title="`ការវិភាគលម្អិត៖ ${teacher.name}`">
    <template #extra>
       <a-button class="!rounded-2xl" @click="router.visit(route('evaluation.reports.index'))">
         <template #icon><ArrowLeftOutlined /></template>
         ត្រឡប់ក្រោយ
       </a-button>
    </template>
  </PageHeader>

  <!-- FILTERS AT TOP -->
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
                 <a-select v-model:value="filterData.semester_id" class="w-full" allowClear @change="handleFilter">
                    <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">ឆមាសទី {{ s.name }}</a-select-option>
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
    <!-- LEFT: Teacher Info & Filters -->
    <a-col :xs="24" :lg="8">
       <div class="sticky top-6 space-y-6">
          <a-card class="!rounded-3xl shadow-sm border-0  backdrop-blur-xl overflow-hidden">
             <div class="h-24 bg-gradient-to-r from-blue-500 to-indigo-600"></div>
             <div class="px-6 pb-6 -mt-12 text-center">
                <AvatarTable 
                  :avatar="teacher.avatar" 
                  :first-name="teacher.name" 
                  :size="100"
                  class="border-4 border-white shadow-lg mx-auto"
                />
                <div class="mt-4">
                   <a-typography-title :level="4" class="!m-0 !font-black">{{ teacher.name }}</a-typography-title>
                   <a-typography-text type="secondary" class="!text-xs uppercase font-bold tracking-widest">{{ teacher.code }}</a-typography-text>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mt-6">
                   <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                      <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Responses</div>
                      <div class="text-xl font-black text-blue-600">{{ evaluations.length }}</div>
                   </div>
                   <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                      <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Avg Rating</div>
                      <div class="text-xl font-black text-indigo-600">{{ totalAvg }}</div>
                   </div>
                </div>
             </div>
          </a-card>

       </div>
    </a-col>

    <!-- RIGHT: Analysis Content -->
    <a-col :xs="24" :lg="16">
       <!-- CRITERIA BREAKDOWN -->
       <a-card class="!rounded-3xl shadow-sm border-0 mb-6" title="ការវិភាគតាមលក្ខខណ្ឌនីមួយៗ (Criteria Breakdown)">
          <div class="space-y-6">
             <div v-for="item in criteriaBreakdown" :key="item.id" class="group">
                <div class="flex items-start justify-between mb-2">
                   <div class="flex gap-3">
                      <span class="font-black text-blue-600 text-xs mt-0.5">{{ item.code }}</span>
                      <a-typography-text class="!text-xs font-bold !text-slate-700 dark:!text-slate-300 leading-relaxed">{{ item.question }}</a-typography-text>
                   </div>
                   <div class="text-right">
                      <a-typography-text strong :style="{ color: getScoreColor(item.avg_score) }">{{ parseFloat(item.avg_score).toFixed(2) }}</a-typography-text>
                      <div class="text-[8px] text-slate-400 uppercase">{{ item.response_count }} Res.</div>
                   </div>
                </div>
                <a-progress 
                   :percent="item.avg_score * 20" 
                   size="small" 
                   :stroke-color="getScoreColor(item.avg_score)"
                   :show-info="false"
                />
             </div>
          </div>
       </a-card>

       <!-- PERFORMANCE BY CLASS -->
       <a-card class="!rounded-3xl shadow-sm border-0 mb-6" title="លទ្ធផលតាមថ្នាក់នីមួយៗ (Performance by Class)">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
             <div v-for="cls in classBreakdown" :key="cls.form_id" class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 hover:border-blue-200 transition-all group">
                <div class="flex items-center justify-between mb-2">
                   <div class="flex flex-col">
                      <a-typography-text class="!text-xs !font-black !text-slate-800 dark:!text-white">{{ cls.major_name }}</a-typography-text>
                      <a-typography-text type="secondary" class="!text-[10px] uppercase font-bold tracking-widest">Year {{ cls.year_level }}</a-typography-text>
                   </div>
                   <div class="text-right">
                      <div class="text-lg font-black" :style="{ color: getScoreColor(cls.avg_score) }">{{ parseFloat(cls.avg_score).toFixed(2) }}</div>
                      <div class="text-[8px] text-slate-400 uppercase tracking-widest">{{ cls.response_count }} Responses</div>
                   </div>
                </div>
                <a-progress 
                   :percent="cls.avg_score * 20" 
                   size="small" 
                   :stroke-color="getScoreColor(cls.avg_score)"
                   :show-info="false"
                   stroke-width="4"
                />
             </div>
          </div>
          <div v-if="classBreakdown.length === 0" class="py-10 text-center">
             <a-empty description="មិនមានទិន្នន័យតាមថ្នាក់" />
          </div>
       </a-card>

       <!-- FEEDBACK & COMMENTS -->
       <a-tabs default-active-key="1" class="premium-tabs">
          <a-tab-pane key="1">
             <template #tab>
                <span class="flex items-center gap-2">
                   <SmileTwoTone two-tone-color="#52c41a" /> ចំណុចល្អ (Good Points)
                </span>
             </template>
             <div class="space-y-4 py-4">
                <template v-for="evalItem in evaluations" :key="evalItem.id">
                   <div v-if="evalItem.good_points" class="p-4 rounded-2xl bg-green-50 dark:bg-green-900/10 border border-green-100 dark:border-green-800/30">
                      <div class="flex items-center justify-between mb-2">
                         <a-typography-text class="!text-[9px] !font-black !text-green-600 uppercase">{{ evalItem.form?.academic_year?.name }} - {{ evalItem.form?.semester?.name ? 'S' + evalItem.form.semester.name : '' }}</a-typography-text>
                         <a-typography-text class="!text-[9px] !text-slate-400 italic">{{ formatDate(evalItem.created_at) }}</a-typography-text>
                      </div>
                      <p class="!m-0 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">{{ evalItem.good_points }}</p>
                   </div>
                </template>
                <div v-if="!hasGoodPoints" class="text-center py-12 bg-slate-50 dark:bg-white/5 rounded-3xl">
                   <a-empty description="មិនទាន់មានចំណុចល្អ" />
                </div>
             </div>
          </a-tab-pane>

          <a-tab-pane key="2">
             <template #tab>
                <span class="flex items-center gap-2">
                   <MessageTwoTone two-tone-color="#faad14" /> ចំណុចត្រូវកែលម្អ (Improvements)
                </span>
             </template>
             <div class="space-y-4 py-4">
                <template v-for="evalItem in evaluations" :key="evalItem.id">
                   <div v-if="evalItem.improvements" class="p-4 rounded-2xl bg-orange-50 dark:bg-orange-900/10 border border-orange-100 dark:border-orange-800/30">
                      <div class="flex items-center justify-between mb-2">
                         <a-typography-text class="!text-[9px] !font-black !text-orange-600 uppercase">{{ evalItem.form?.academic_year?.name }} - {{ evalItem.form?.semester?.name ? 'S' + evalItem.form.semester.name : '' }}</a-typography-text>
                         <a-typography-text class="!text-[9px] !text-slate-400 italic">{{ formatDate(evalItem.created_at) }}</a-typography-text>
                      </div>
                      <p class="!m-0 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">{{ evalItem.improvements }}</p>
                   </div>
                </template>
                <div v-if="!hasImprovements" class="text-center py-12 bg-slate-50 dark:bg-white/5 rounded-3xl">
                   <a-empty description="មិនទាន់មានចំណុចត្រូវកែលម្អ" />
                </div>
             </div>
          </a-tab-pane>
       </a-tabs>
    </a-col>
  </a-row>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import { 
  SmileTwoTone, 
  MessageTwoTone, 
  LeftOutlined,
  CalendarOutlined,
  ArrowLeftOutlined,
  ReloadOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
  teacher: Object,
  evaluations: Array,
  criteriaBreakdown: Array,
  classBreakdown: Array,
  academicYears: Array,
  semesters: Array,
  filters: Object
});

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
});

// COMPUTED
const totalAvg = computed(() => {
  if (props.criteriaBreakdown.length === 0) return '0.00';
  const sum = props.criteriaBreakdown.reduce((acc, item) => acc + parseFloat(item.avg_score), 0);
  return (sum / props.criteriaBreakdown.length).toFixed(2);
});

const hasGoodPoints = computed(() => props.evaluations.some(e => e.good_points));
const hasImprovements = computed(() => props.evaluations.some(e => e.improvements));

// HANDLERS
const handleFilter = () => {
  router.get(route('evaluation.reports.teacher', props.teacher.id), filterData, {
    preserveState: true,
    replace: true
  });
};

const resetFilters = () => {
  filterData.academic_year_id = null;
  filterData.semester_id = null;
  handleFilter();
};

const formatDate = (date) => {
  return dayjs(date).format('DD MMM YYYY');
};

const getScoreColor = (score) => {
  if (score >= 4.5) return '#52c41a';
  if (score >= 4.0) return '#1890ff';
  if (score >= 3.0) return '#faad14';
  return '#f5222d';
};
</script>

<style scoped>
.premium-tabs :deep(.ant-tabs-nav::before) {
   border-bottom: 2px solid #f1f5f9;
}

.premium-tabs :deep(.ant-tabs-tab) {
   padding: 12px 24px;
   font-weight: 800;
   font-size: 11px;
   text-transform: uppercase;
   letter-spacing: 0.1em;
}
</style>

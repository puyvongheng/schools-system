<template>
  <AuthenticatedLayout :title="t('evaluation_list') || 'Evaluation List'">
          <CollaborationOverlay :page-key="$page.component.replace(/\//g, '_')" />

      <PageHeader :title="t('teacher_evaluations_kh') || 'បញ្ជីការវាយតម្លៃគ្រូ (Teacher Evaluations)'">
    
        <template #extra>
          <BtnReset @click="resetFilters" :text="t('reset_filters') || 'លុបការចម្រាញ់'" />
        </template>
      </PageHeader>

      <!-- FILTERS -->
      <a-card :bordered="false" style="border-radius: 2rem;" class="shadow-sm">
        <a-flex wrap="wrap" :gap="16" align="center">
        
          
          <a-flex wrap="wrap" :gap="16" style="flex: 1">
            <a-select 
              v-model:value="filterData.teacher_id" 
              placeholder="ជ្រើសរើសគ្រូបង្រៀន" 
              allowClear 
              show-search
              option-filter-prop="label"
              @change="handleFilter"
            >
              <a-select-option v-for="t in teachers" :key="t.id" :value="t.id" :label="t.name">
                {{ t.name }}
              </a-select-option>
            </a-select>

            <a-select 
              v-model:value="filterData.study_shift_id" 
              placeholder="វេនសិក្សា" 
              allowClear 
              @change="handleFilter"
            >
              <a-select-option v-for="s in shifts" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
            </a-select>

            <a-select 
              v-model:value="filterData.major_id" 
              placeholder="ជំនាញ" 
              allowClear 
              show-search
              option-filter-prop="children"
              @change="handleFilter"
            >
              <a-select-option v-for="m in majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
            </a-select>
          </a-flex>
        </a-flex>
      </a-card>

      <!-- TABLE -->
      <a-table
        :columns="columns"
        :data-source="evaluations.data"
        :pagination="{ ...pagination, class: 'premium-pagination' }"
        @change="handleTableChange"
        row-key="id"
        class="premium-table"
      >
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'teacher_photo'">
            <AvatarTable 
              :avatar="record.teacher?.user_information?.avatar" 
              :first-name="record.teacher?.user_information?.full_name" 
              :size="40"
              class="shadow-sm !rounded-xl"
            />
          </template>

          <template v-if="column.key === 'teacher_name'">
            <a-typography-text strong class="text-sm">
              {{ record.teacher?.user_information?.full_name || record.teacher?.code }}
            </a-typography-text>
          </template>

          <template v-if="column.key === 'teacher_code'">
            <a-tag class="!border-none !bg-slate-100 !text-slate-600 !font-bold !text-[10px] uppercase tracking-widest">
              {{ record.teacher?.code }}
            </a-tag>
          </template>

          <template v-if="column.key === 'student'">
            <div v-if="record.is_anonymous">
              <a-tag color="default" class="!border-none !bg-slate-100 !text-slate-500 !font-bold !text-[10px] uppercase tracking-widest">
                {{ t('anonymous_kh') || 'អនាមិក (Anonymous)' }}
              </a-tag>
            </div>
            <div v-else-if="record.student">
              <a-typography-text strong class="text-indigo-600">
                {{ record.student?.user_information?.full_name || record.student?.code }}
              </a-typography-text>
            </div>
            <div v-else><a-typography-text type="secondary">-</a-typography-text></div>
          </template>

          <template v-if="column.key === 'year_level'">
            <a-typography-text strong>ឆ្នាំទី {{ record.year_level }}</a-typography-text>
          </template>

          <template v-if="column.key === 'semester'">
            <a-tag color="blue" class="!border-none !font-bold">ឆមាស {{ record.semester?.name }}</a-tag>
          </template>

          <template v-if="column.key === 'academic_year'">
            <a-typography-text type="secondary">{{ record.academic_year?.name }}</a-typography-text>
          </template>

          <template v-if="column.key === 'major'">
            <a-typography-text strong>{{ record.major_degree_level?.major?.name }}</a-typography-text>
          </template>

          <template v-if="column.key === 'degree_level'">
            <a-tag class="!border-none !bg-primary/10 !text-primary !font-bold">
              {{ record.major_degree_level?.degree_level?.name }}
            </a-tag>
          </template>

          <template v-if="column.key === 'shift'">
            <a-tag color="cyan" class="!border-none !font-bold uppercase tracking-widest text-[10px]">
              {{ record.study_shift?.name }}
            </a-tag>
          </template>

          <template v-if="column.key === 'created_at'">
            <a-typography-text type="secondary" class="text-[11px] font-bold">
              {{ formatDate(record.created_at) }}
            </a-typography-text>
          </template>

          <template v-if="column.key === 'action'">
            <BtnView @click="viewDetails(record)" />
          </template>
        </template>
      </a-table>

      <!-- Details Modal -->
      <a-modal v-model:open="modalVisible" :title="null" width="750px" :footer="null" centered class="premium-modal">
        <div v-if="selectedEvaluation" class="py-6 space-y-8">
          <a-flex align="center" :gap="24" class="p-6 rounded-[2.5rem] bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
            <AvatarTable 
              :avatar="selectedEvaluation.teacher?.user_information?.avatar" 
              :first-name="selectedEvaluation.teacher?.user_information?.full_name" 
              :size="80"
              class="shadow-xl !rounded-[1.5rem] ring-4 ring-white dark:ring-slate-900"
            />
            <a-flex vertical :gap="4" style="flex: 1">
              <a-typography-title :level="4" class="!m-0 !font-black !leading-tight">
                {{ selectedEvaluation.teacher?.user_information?.full_name }}
              </a-typography-title>
              <a-typography-text type="secondary" class="text-xs font-bold">
                Evaluation Details — {{ formatDate(selectedEvaluation.created_at) }}
              </a-typography-text>
            </a-flex>
          </a-flex>

          <a-row :gutter="[16, 16]">
            <a-col :span="6">
              <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                <a-typography-text type="secondary" class="text-[9px] font-black uppercase tracking-widest mb-1 block">
                  {{ t('shift_kh') || 'វេនសិក្សា' }}
                </a-typography-text>
                <a-typography-text strong class="text-xs">{{ selectedEvaluation.study_shift?.name }}</a-typography-text>
              </div>
            </a-col>
            <a-col :span="12">
              <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                <a-typography-text type="secondary" class="text-[9px] font-black uppercase tracking-widest mb-1 block">
                  {{ t('major_kh') || 'ជំនាញ' }}
                </a-typography-text>
                <a-typography-text strong class="text-xs">{{ selectedEvaluation.major_degree_level?.major?.name }}</a-typography-text>
              </div>
            </a-col>
            <a-col :span="6">
              <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                <a-typography-text type="secondary" class="text-[9px] font-black uppercase tracking-widest mb-1 block">
                  {{ t('student_kh') || 'និស្សិត' }}
                </a-typography-text>
                <div v-if="selectedEvaluation.is_anonymous">
                  <a-typography-text type="secondary" italic class="text-xs font-black">Anonymous</a-typography-text>
                </div>
                <div v-else>
                  <a-typography-text strong class="text-xs text-indigo-600">{{ selectedEvaluation.student?.user_information?.full_name }}</a-typography-text>
                </div>
              </div>
            </a-col>
          </a-row>

          <a-divider />

          <a-space vertical direction="vertical" :size="24" class="w-full">
            <a-flex vertical :gap="12">
              <a-flex align="center" :gap="8">
                <div class="w-1.5 h-4 rounded-full bg-emerald-500"></div>
                <a-typography-text type="secondary" class="text-[10px] font-black uppercase tracking-[0.2em]">
                  ចំណុចល្អៗ (Good Points)
                </a-typography-text>
              </a-flex>
              <div class="p-6 rounded-[2rem] bg-emerald-500/5 border border-emerald-500/10 text-sm font-bold text-slate-700 dark:text-slate-300 leading-loose">
                {{ selectedEvaluation.good_points || 'គ្មាន (None)' }}
              </div>
            </a-flex>

            <a-flex vertical :gap="12">
              <a-flex align="center" :gap="8">
                <div class="w-1.5 h-4 rounded-full bg-amber-500"></div>
                <a-typography-text type="secondary" class="text-[10px] font-black uppercase tracking-[0.2em]">
                  ចំណុចដែលត្រូវកែលម្អ (Improvements)
                </a-typography-text>
              </a-flex>
              <div class="p-6 rounded-[2rem] bg-amber-500/5 border border-amber-500/10 text-sm font-bold text-slate-700 dark:text-slate-300 leading-loose">
                {{ selectedEvaluation.improvements || 'គ្មាន (None)' }}
              </div>
            </a-flex>
          </a-space>
        </div>
      </a-modal>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import { theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { 
  FilterOutlined, 
  ReloadOutlined, 
  EyeOutlined,
  CalendarOutlined,
  SafetyCertificateTwoTone
} from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '../components/AvatarTable.vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import BtnReset from '@/Pages/components/buttons/BtnReset.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';


const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  evaluations: Object,
  filters: Object,
  teachers: Array,
  shifts: Array,
  majors: Array,
});

const filterData = reactive({
  teacher_id: props.filters.teacher_id ? parseInt(props.filters.teacher_id) : null,
  study_shift_id: props.filters.study_shift_id ? parseInt(props.filters.study_shift_id) : null,
  major_id: props.filters.major_id ? parseInt(props.filters.major_id) : null,
});

const handleFilter = () => {
  router.get(route('evaluation.index'), filterData, {
    preserveState: true,
    replace: true
  });
};

const resetFilters = () => {
  filterData.teacher_id = null;
  filterData.study_shift_id = null;
  filterData.major_id = null;
  handleFilter();
};

const columns = [
  { title: 'រូបថត', key: 'teacher_photo', width: 60, align: 'center' },
  { title: 'គ្រូបង្រៀន', key: 'teacher_name' },
  { title: 'អត្តលេខគ្រូ', key: 'teacher_code' },
  { title: 'និស្សិត', key: 'student' },
  { title: 'ឆ្នាំទី', key: 'year_level' },
  { title: 'ឆមាស', key: 'semester' },
  { title: 'ឆ្នាំសិក្សា', key: 'academic_year' },
  { title: 'ជំនាញ', key: 'major' },
  { title: 'កម្រិតសិក្សា', key: 'degree_level' },
  { title: 'វេនសិក្សា', key: 'shift' },
  { title: 'កាលបរិច្ឆេទ', key: 'created_at' },
  { title: 'សកម្មភាព', key: 'action', align: 'center' },
];

const pagination = computed(() => ({
  total: props.evaluations.total,
  current: props.evaluations.current_page,
  pageSize: props.evaluations.per_page,
  showSizeChanger: false,
}));

const handleTableChange = (pag) => {
  router.get(route('evaluation.index'), { ...filterData, page: pag.current }, { preserveState: true });
};

const modalVisible = ref(false);
const selectedEvaluation = ref(null);

const viewDetails = (evaluation) => {
  selectedEvaluation.value = evaluation;
  modalVisible.value = true;
};

const formatDate = (date) => {
  return dayjs(date).format('DD-MM-YYYY HH:mm');
};
</script>








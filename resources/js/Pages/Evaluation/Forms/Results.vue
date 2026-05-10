<template>
    <CollaborationOverlay :page-key="'results-' + form.id" />

  <PageHeader>
    <template #title>
      <span>លទ្ធផលវាយតម្លៃ: {{ form.title }}</span>
    </template>
    <template #subTitle>
      <div class="text-gray-500 mt-1">{{ form.description }}</div>
    </template>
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
              </a-menu>
            </template>
            <Btn gradient="primary" :icon-name="DownloadOutlined" size="large" text="នាំចេញលទ្ធផល (Export Results)" />
          </a-dropdown>
        <BtnBack route-name="evaluation.forms.index" />
      </a-space>
    </template>
  </PageHeader>

  <div class="px-6 pb-12">
    <a-row :gutter="[24, 24]">
      <!-- Left Column: Form Details & Link -->
      <a-col :xs="24" :lg="8">
        <div class="space-y-6 sticky top-6">
          <!-- Form Info Card -->
          <a-card class="!rounded-[2rem] shadow-sm border-slate-100 dark:border-slate-800 dark:bg-antdark overflow-hidden" :bordered="false">
             <div class="p-6">
                <div class="flex items-center gap-3 mb-6">
                   <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 flex items-center justify-center text-indigo-600">
                      <InfoCircleOutlined class="text-xl" />
                   </div>
                   <div>
                      <h3 class="text-lg font-black text-slate-800 dark:text-white m-0 tracking-tight">ព័ត៌មានទម្រង់</h3>
                      <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Form Information</p>
                   </div>
                </div>

                <div class="space-y-4">
                   <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                      <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">ឈ្មោះទម្រង់</div>
                      <div class="text-sm font-bold text-slate-700 dark:text-slate-200">{{ form.title }}</div>
                   </div>

                   <div v-if="form.description" class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                      <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">ការពិពណ៌នា</div>
                      <div class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ form.description }}</div>
                   </div>

                   <div class="grid grid-cols-2 gap-4">
                      <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                         <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">ឆ្នាំសិក្សា</div>
                         <div class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ form.academic_year?.name || 'N/A' }}</div>
                      </div>
                      <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                         <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">ឆមាស</div>
                         <div class="text-xs font-bold text-slate-700 dark:text-slate-200">ឆមាសទី {{ form.semester?.name || 'N/A' }}</div>
                      </div>
                   </div>

                   <div class="p-4 rounded-2xl bg-red-50 dark:bg-red-500/5 border border-red-100 dark:border-red-500/20" v-if="form.expires_at">
                      <div class="text-[10px] font-black text-red-400 uppercase tracking-widest mb-1">ថ្ងៃផុតកំណត់</div>
                      <div class="text-xs font-bold text-red-600 dark:text-red-400 flex items-center gap-2">
                         <ClockCircleOutlined />
                         {{ new Date(form.expires_at).toLocaleString('km-KH') }}
                      </div>
                   </div>
                </div>
             </div>
          </a-card>


<!-- Public Link Card -->
<a-card
  :bordered="false"
  class="overflow-hidden !rounded-[32px] border "
  :bodyStyle="{ padding: '0px' }"
>
  <div class="p-6">
    
    <!-- Header -->
    <div class="flex items-center gap-4 mb-6">
      <div
        class="w-14 h-14 rounded-2xl bg-emerald-500/10 flex items-center justify-center"
      >
        <LinkOutlined class="text-2xl text-emerald-600" />
      </div>

      <div>
        <h3
          class="text-lg font-black text-slate-800 dark:text-white leading-tight m-0"
        >
          តំណភ្ជាប់សាធារណៈ
        </h3>

        <p
          class="text-[10px] font-black uppercase tracking-[0.25em] text-slate-400 mb-0"
        >
          Public Evaluation Link
        </p>
      </div>
    </div>

    <!-- URL Box -->
    <div
      class="rounded-3xl border border-slate-200  p-5 mb-5"
    >
      <div
        class="text-[10px] uppercase tracking-[0.2em] font-black text-slate-400 mb-3"
      >
        Evaluation URL
      </div>

      <div class="flex flex-col items-center gap-5">
        
        <!-- URL -->
        <div
          class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-antdark p-4"
        >
          <p
            class="text-[11px] font-mono text-center break-all text-indigo-600 dark:text-indigo-400 mb-0"
          >
            {{ publicUrl }}
          </p>
        </div>

        <!-- QR -->
        <div
          class="rounded-3xl bg-white dark:bg-antdark border border-slate-200 dark:border-slate-800 p-4 shadow-sm"
        >
          <a-qrcode
            :value="publicUrl"
            :size="160"
          />
        </div>
      </div>
    </div>

    <!-- Button -->
    <Btn
      block
      gradient="primary"
      :icon-name="CopyOutlined"
      @click="copyUrl"
      text="ចម្លងតំណភ្ជាប់ (Copy Link)"
      class="!h-12 !rounded-2xl !font-bold"
    />
  </div>
</a-card>



        </div>
      </a-col>

      <!-- Right Column: Filters & Table -->
      <a-col :xs="24" :lg="16">
        <div class="space-y-6">

          <a-table 
            :data-source="evaluations.data" 
            :pagination="pagination" 
            @change="handleTableChange" 
            size="middle" 
            class="custom-table shadow-sm rounded-[2rem] overflow-hidden border dark:border-slate-800"
          >
            <a-table-column 
              title="ID" 
              data-index="id" 
              key="id" 
              :sorter="true" 
              :sort-order="filterForm.sort_by === 'id' ? (filterForm.sort_order === 'asc' ? 'ascend' : 'descend') : null" 
              width="80px"
              :custom-filter-dropdown="true"
            >
              <template #filterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters }">
                <div class="p-3 bg-white dark:bg-antdark shadow-2xl rounded-2xl border dark:border-slate-800">
                  <a-input
                    placeholder="ស្វែងរក ID..."
                    :value="selectedKeys[0]"
                    class="mb-3 !rounded-xl"
                    @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                    @pressEnter="handleSearch(selectedKeys, confirm)"
                  />
                  <div class="flex gap-2">
                    <Btn 
                      size="small" 
                      gradient="primary" 
                      @click="handleSearch(selectedKeys, confirm)" 
                      text="ស្វែងរក" 
                      :icon-name="SearchOutlined"
                      class="flex-1 !rounded-lg"
                    />
                    <Btn 
                      size="small" 
                      @click="handleReset(clearFilters, confirm)" 
                      text="Reset" 
                      class="flex-1 !rounded-lg"
                    />
                  </div>
                </div>
              </template>
              <template #filterIcon="{ filtered }">
                <SearchOutlined :style="{ color: filtered ? '#6366f1' : undefined }" />
              </template>
            </a-table-column>
            
            <a-table-column 
              title="គ្រូបង្រៀន" 
              key="teacher"
              :custom-filter-dropdown="true"
            >
              <template #filterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters }">
                <div class="p-3 bg-white dark:bg-antdark shadow-2xl rounded-2xl border dark:border-slate-800 w-[280px]">
                  <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 ml-1">ជ្រើសរើសគ្រូបង្រៀន</div>
                  <a-select 
                    v-model:value="filterForm.teacher_id" 
                    placeholder="ទាំងអស់ (All)" 
                    class="w-full mb-3 custom-select" 
                    allow-clear
                    @change="handleFilter"
                  >
                    <a-select-option v-for="t in form.teachers" :key="t.id" :value="t.id">
                      {{ t.user_information?.full_name || t.code }}
                    </a-select-option>
                  </a-select>
                  <Btn 
                    block
                    size="small" 
                    @click="handleResetTeacher(clearFilters, confirm)" 
                    text="Reset Filter" 
                    class="!rounded-lg"
                  />
                </div>
              </template>
              <template #filterIcon="{ filtered }">
                <UserOutlined :style="{ color: filterForm.teacher_id ? '#6366f1' : undefined }" />
              </template>
              <template #default="{ record }">
                <div class="flex items-center">
                  <AvatarTable 
                    :avatar="record.teacher?.user_information?.avatar" 
                    :first-name="record.teacher?.user_information?.full_name" 
                    :size="40"
                    class="shadow-sm border-2 border-white dark:border-slate-800"
                  />
                  <div class="ml-3">
                    <div class="font-bold text-slate-800 dark:text-slate-200">{{ record.teacher?.user_information?.full_name || record.teacher?.code }}</div>
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ record.teacher?.code }}</div>
                  </div>
                </div>
              </template>
            </a-table-column>

            <a-table-column title="ឆ្នាំ/ឆមាស" key="academic_info">
              <template #default="{ record }">
                <div class="font-bold text-slate-700 dark:text-slate-300">ឆ្នាំទី {{ record.year_level }}</div>
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                  ឆមាស {{ record.semester?.name }} ({{ record.academic_year?.name }})
                </div>
              </template>
            </a-table-column>

            <a-table-column title="ជំនាញ" :data-index="['major_degree_level', 'major', 'name']" key="major" />

            <a-table-column 
              title="ការដាក់ពិន្ទុ" 
              key="avg_score" 
              :sorter="true" 
              :sort-order="filterForm.sort_by === 'avg_score' ? (filterForm.sort_order === 'asc' ? 'ascend' : 'descend') : null"
            >
              <template #default="{ record }">
                <div class="flex flex-col">
                  <Btn 
                    type="link" 
                    @click="showDetail(record)" 
                    class="!p-0 !text-left !text-xs !font-black !uppercase !tracking-widest"
                    :icon-name="EyeOutlined"
                    :text="'ពិន្ទុលម្អិត (' + (record.scores?.length || 0) + ' Qs)'"
                  />
                  <div class="mt-2 flex items-center gap-2">
                    <a-progress 
                      :percent="(parseFloat(record.scores_avg_score || 0) / (form.settings?.max_score || 5)) * 100" 
                      :steps="form.settings?.max_score || 5" 
                      size="small" 
                      :stroke-color="getScoreHexColor(record.scores_avg_score)"
                      :show-info="false"
                      class="m-0"
                      style="width: 70px"
                    />
                    <span class="font-black text-xs" :style="{ color: getScoreHexColor(record.scores_avg_score) }">
                       {{ parseFloat(record.scores_avg_score || 0).toFixed(1) }}
                    </span>
                  </div>
                </div>
              </template>
            </a-table-column>


            <a-table-column title="កាលបរិច្ឆេទ" key="created_at" :sorter="true" :sort-order="filterForm.sort_by === 'date' ? (filterForm.sort_order === 'asc' ? 'ascend' : 'descend') : null">
              <template #default="{ record }">
                 <div class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ new Date(record.created_at).toLocaleDateString('km-KH') }}</div>
                 <div class="text-[9px] font-black text-slate-400 uppercase tracking-widest">{{ new Date(record.created_at).toLocaleTimeString('km-KH', { hour: '2-digit', minute: '2-digit' }) }}</div>
              </template>
            </a-table-column>
          </a-table>
        </div>
      </a-col>
    </a-row>
  </div>
 
    <!-- Detail Modal -->
    <a-modal v-model:visible="modalVisible" title="ពិន្ទុវាយតម្លៃលម្អិត (Evaluation Detail)" :footer="null" width="900px">
      <div v-if="selectedRecord" class="p-2">
        <a-card class="mb-6 bg-gray-50 border-gray-100" size="small">
          <a-row :gutter="[24, 12]">
            <a-col :span="12"><strong>គ្រូបង្រៀន:</strong> {{ selectedRecord.teacher?.user_information?.full_name }}</a-col>
            <a-col :span="12"><strong>ជំនាញ:</strong> {{ selectedRecord.major_degree_level?.major?.name }}</a-col>
            <a-col :span="12"><strong>ឆ្នាំសិក្សា:</strong> {{ selectedRecord.academic_year?.name }}</a-col>
            <a-col :span="12"><strong>ឆមាស:</strong> ឆមាសទី {{ selectedRecord.semester?.name }}</a-col>
            <a-col :span="12"><strong>ឆ្នាំទី:</strong> ឆ្នាំទី {{ selectedRecord.year_level }}</a-col>
            <a-col :span="12"><strong>វេនសិក្សា:</strong> {{ selectedRecord.study_shift?.name }}</a-col>
          </a-row>
        </a-card>

        <h3 class="font-bold mb-4 flex items-center text-primary">
          <CheckCircleOutlined class="mr-2" /> ការដាក់ពិន្ទុតាមលក្ខខណ្ឌ
        </h3>
        
        <a-table 
          :columns="detailColumns" 
          :data-source="selectedRecord.scores" 
          :pagination="false" 
          size="small" 
          bordered
          class="mb-6"
        >
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'score'">
              <a-tag :color="getScoreColor(record.score)" class="font-bold px-4">{{ record.score }}</a-tag>
            </template>
            <template v-if="column.key === 'code'">
              <span class="font-bold">{{ record.criteria?.code }}</span>
            </template>
            <template v-if="column.key === 'question'">
              {{ record.criteria?.question }}
            </template>
          </template>
        </a-table>

        <a-row :gutter="[16, 16]">
          <a-col :xs="24" :md="12">
            <div class="bg-green-50 p-4 rounded-lg border border-green-100 h-full">
              <h4 class="font-bold text-green-700 mb-2 flex items-center">
                <SmileOutlined class="mr-2" /> ចំណុចល្អ (Good Points)
              </h4>
              <p class="m-0 text-gray-700 italic">{{ selectedRecord.good_points || 'គ្មានមតិ' }}</p>
            </div>
          </a-col>
          <a-col :xs="24" :md="12">
            <div class="bg-orange-50 p-4 rounded-lg border border-orange-100 h-full">
              <h4 class="font-bold text-orange-700 mb-2 flex items-center">
                <BulbOutlined class="mr-2" /> ចំណុចត្រូវកែលម្អ (Improvements)
              </h4>
              <p class="m-0 text-gray-700 italic">{{ selectedRecord.improvements || 'គ្មានមតិ' }}</p>
            </div>
          </a-col>
        </a-row>
      </div>
    </a-modal>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import { 
  EyeOutlined, 
  CheckCircleOutlined, 
  SmileOutlined, 
  BulbOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  ReloadOutlined,
  InfoCircleOutlined,
  LinkOutlined,
  CopyOutlined,
  ClockCircleOutlined,
  SearchOutlined,
  UserOutlined
} from '@ant-design/icons-vue';
import PageHeader from '../../components/PageHeader.vue';
import Btn from '../../components/buttons/Btn.vue';
import BtnBack from '../../components/buttons/BtnBack.vue';
import BtnReset from '../../components/buttons/BtnReset.vue';
import BtnView from '../../components/buttons/BtnView.vue';
import AvatarTable from '../../components/AvatarTable.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';

const props = defineProps({
  form: Object,
  evaluations: Object,
  filters: Object
});

const filterForm = ref({
  teacher_id: props.filters?.teacher_id || null,
  sort_by: props.filters?.sort_by || 'date',
  sort_order: props.filters?.sort_order || 'desc',
  id: props.filters?.id || null
});

const columns = [
  { title: 'គ្រូបង្រៀន', key: 'teacher' },
  { title: 'ឆ្នាំ/ឆមាស', key: 'academic_info' },
  { title: 'ជំនាញ', dataIndex: ['major_degree_level', 'major', 'name'] },
  { title: 'ការដាក់ពិន្ទុ', key: 'scores' },
  { title: 'កាលបរិច្ឆេទ', key: 'created_at' },
];

const detailColumns = [
  { title: 'កូដ', key: 'code', width: 80 },
  { title: 'សំណួរ', key: 'question' },
  { title: 'ពិន្ទុ', key: 'score', align: 'center', width: 100 },
];

const modalVisible = ref(false);
const selectedRecord = ref(null);

const showDetail = (record) => {
  selectedRecord.value = record;
  modalVisible.value = true;
};

const getScoreColor = (score) => {
  if (score >= 4) return 'green';
  if (score >= 3) return 'blue';
  if (score >= 2) return 'orange';
  return 'red';
};

const getScoreHexColor = (score) => {
  const s = parseFloat(score);
  if (s >= 4) return '#52c41a'; // Green
  if (s >= 3) return '#1890ff'; // Blue
  if (s >= 2) return '#faad14'; // Orange/Yellow
  return '#f5222d'; // Red
};

const pagination = computed(() => ({
  total: props.evaluations.total,
  current: props.evaluations.current_page,
  pageSize: props.evaluations.per_page,
}));

const handleFilter = () => {
  router.get(route('evaluation.forms.results', props.form.id), filterForm.value, { 
    preserveState: true,
    preserveScroll: true,
    replace: true
  });
};

const resetFilters = () => {
  filterForm.value = {
    teacher_id: null,
    sort_by: 'date',
    sort_order: 'desc'
  };
  handleFilter();
};

const handleTableChange = (pag, filters, sorter) => {
  if (sorter && sorter.field) {
    filterForm.value.sort_by = sorter.field === 'created_at' ? 'date' : sorter.field;
    filterForm.value.sort_order = sorter.order === 'ascend' ? 'asc' : 'desc';
  }

  router.get(route('evaluation.forms.results', props.form.id), { 
    ...filterForm.value,
    page: pag.current 
  }, { 
    preserveState: true,
    preserveScroll: true 
  });
};

const handleSearch = (selectedKeys, confirm) => {
  confirm();
  filterForm.value.id = selectedKeys[0];
  handleFilter();
};

const handleReset = (clearFilters, confirm) => {
  clearFilters();
  confirm();
  filterForm.value.id = null;
  handleFilter();
};

const handleResetTeacher = (clearFilters, confirm) => {
  clearFilters();
  confirm();
  filterForm.value.teacher_id = null;
  handleFilter();
};

const handleExport = (format) => {
  window.open(route('evaluation.forms.export-results', { form: props.form.id, format, ...filterForm.value }), '_blank');
};

const publicUrl = computed(() => {
   return route('evaluation.custom', btoa(props.form.id));
});

const copyUrl = () => {
   navigator.clipboard.writeText(publicUrl.value);
   message.success('តំណភ្ជាប់ត្រូវបានចម្លងទុកក្នុង Clipboard!');
};

// Real-time updates
onMounted(() => {
  if (window.Echo) {
    window.Echo.channel(`evaluation.${props.form.id}`)
      .listen('.EvaluationStored', (e) => {
        router.reload({ 
          preserveScroll: true, 
          preserveState: true,
          onSuccess: () => {
            message.success('ទិន្នន័យថ្មីត្រូវបានបញ្ចូល! (New evaluation received)');
          }
        });
      });
  }
});

onUnmounted(() => {
  if (window.Echo) {
    window.Echo.leave(`evaluation.${props.form.id}`);
  }
});
</script>







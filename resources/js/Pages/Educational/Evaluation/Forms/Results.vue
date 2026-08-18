<template>
    <CollaborationOverlay :page-key="'results-' + form.id" />

  <PageHeader>
    <template #title>
     {{ t('evaluation_results_for', { title: form.title }) }}
    </template>
    <template #subTitle>
     {{ form.description }}
    </template>
    <template #extra>
      <a-space wrap>
        <Btn block gradient="primary" :icon-name="CopyOutlined" @click="copyUrl" :text="t('copy_link')" />

        <a-tooltip :title="isParticipationLow ? t('export_participation_warning') : ''">
          <a-dropdown :disabled="isParticipationLow">
            <!-- <template #overlay>
              <a-menu>
                <a-menu-item key="xlsx" @click="handleExport('xlsx')">
                  <FileExcelOutlined /> {{ t('download_excel') }}
                </a-menu-item>
                <a-menu-item key="csv" @click="handleExport('csv')">
                  <FileTextOutlined /> {{ t('download_csv') }}
                </a-menu-item>
              </a-menu>
            </template> -->
            <Btn :disabled="isParticipationLow" :icon-name="DownloadOutlined" :text="t('export_results')" />
          </a-dropdown>
        </a-tooltip>

        <!-- ═══ DEV: Fake Data Buttons ═══ -->
        <a-dropdown v-if="isLocalEnv" :disabled="fakeLoading">
          <template #overlay>
            <a-menu>
              <a-menu-item key="generate" @click="showFakeConfirm = true">
                <ThunderboltOutlined class="text-amber-500" />
                <span class="ml-1 text-amber-600 font-semibold">{{ t('dev_fill_fake_data') || 'បំពេញទិន្នន័យក្លែងក្លាយ' }}</span>
              </a-menu-item>
              <a-menu-item key="clear" @click="showClearConfirm = true">
                <DeleteOutlined class="text-red-500" />
                <span class="ml-1 text-red-500 font-semibold">{{ t('dev_clear_all_evaluations') || 'លុបការវាយតម្លៃទាំងអស់' }}</span>
              </a-menu-item>
            </a-menu>
          </template>
          <a-button danger ghost size="small" class="!rounded-xl">
            <ThunderboltOutlined /> {{ t('dev_tools') || 'DEV Tools' }}
          </a-button>
        </a-dropdown>
      </a-space>
    </template>
  </PageHeader>

  <!-- Fake Generate Confirm Modal -->
  <a-modal
    v-if="isLocalEnv"
    v-model:open="showFakeConfirm"
    :title="'⚡ ' + (t('dev_fill_fake_data') || 'បំពេញទិន្នន័យក្លែងក្លាយ')"
    :ok-text="t('generate') || 'បំពេញ'"
    :cancel-text="t('cancel')"
    ok-type="primary"
    :confirm-loading="fakeLoading"
    @ok="handleFakeGenerate"
    @cancel="showFakeConfirm = false"
  >
    <a-alert type="warning" show-icon class="mb-4">
      <template #message>{{ t('testing_only') || 'ប្រើសម្រាប់ Testing តែប៉ុណ្ណោះ!' }}</template>
      <template #description>{{ t('fake_data_generation_desc', { limit: form.response_limit || 10 }) }}</template>
    </a-alert>

    <a-descriptions :column="1" size="small">
      <a-descriptions-item :label="t('form') || 'Form'">{{ form.title }}</a-descriptions-item>
      <a-descriptions-item :label="t('teachers')">{{ form.teachers?.length || 0 }}</a-descriptions-item>
      <a-descriptions-item :label="t('limit_label') || 'ដែនកំណត់'">{{ form.response_limit || t('unlimited') || 'មិនកំណត់' }}</a-descriptions-item>
    </a-descriptions>
  </a-modal>

  <!-- Clear Confirm Modal -->
  <a-modal
    v-if="isLocalEnv"
    v-model:open="showClearConfirm"
    :title="'🗑 ' + (t('dev_clear_all_evaluations') || 'លុបការវាយតម្លៃទាំងអស់')"
    :ok-text="t('delete_all')"
    :cancel-text="t('cancel')"
    ok-type="danger"
    :confirm-loading="clearLoading"
    @ok="handleFakeClear"
    @cancel="showClearConfirm = false"
  >
    <a-alert type="error" show-icon class="mb-4">
      <template #message>{{ t('operation_irreversible') || 'ប្រតិបត្តិការនេះមិនអាចដកវិញបានទេ!' }}</template>
      <template #description>{{ t('clear_all_evaluations_desc') || 'ការវាយតម្លៃទាំងអស់ក្នុងទម្រង់នេះនឹងត្រូវបានលុបចោលទាំងស្រុង។' }}</template>
    </a-alert>
  </a-modal>

    <a-row :gutter="[24, 24]">
      <!-- Left Column: Form Details & Link -->
      <a-col :xs="24" :lg="8">
        <div class="space-y-6 sticky top-6">
          <!-- Form Info Card -->
          








   <!-- Header -->


   <!-- Content -->
   <a-descriptions
      :column="1"
      bordered
      size="middle"
   >
      <!-- Title -->
      <a-descriptions-item :label="t('form_name')">
         {{ form.title }}
      </a-descriptions-item>


      <!-- Description -->
      <a-descriptions-item
         v-if="form.description"
         :label="t('description')"
      >
         <span class="text-slate-500 dark:text-slate-400">
            {{ form.description }}
         </span>
      </a-descriptions-item>

      <!-- Academic Year -->
      <a-descriptions-item :label="t('academic_year')">
         <a-tag color="blue">
            {{ form.academic_year?.name || 'N/A' }}
         </a-tag>
      </a-descriptions-item>

      <!-- Semester -->
      <a-descriptions-item :label="t('semester')">
          <a-tag color="purple">
             {{ t('semester_num', { num: form.semester?.name || 'N/A' }) }}
          </a-tag>
      </a-descriptions-item>

      <!-- Expire -->
      <a-descriptions-item
         v-if="form.expires_at"
         :label="t('expiry_date')"
      >
         <a-space class="text-red-500">
            <ClockCircleOutlined />
            <span>
               {{
                  new Date(form.expires_at).toLocaleString('km-KH')
               }}
            </span>
         </a-space>
      </a-descriptions-item>
   </a-descriptions>



        </div>
      </a-col>


      <!-- Right Column: Filters & Table -->
      <a-col :xs="24" :lg="16">
 
        <div class="space-y-6">
          <a-tabs v-model:activeKey="activeTab" type="card">



            <!-- Tab 3: Bar Chart -->
            <a-tab-pane key="chart">
              <template #tab>
                <a-space>
                  <BarChartOutlined />
                  <span>{{ t('chart_tab') || 'តារាងក្រាហ្វ' }}</span>
                </a-space>
              </template>


              <Deferred data="evaluations">
                <template #fallback>
                  <div class="p-8 space-y-4">
                    <a-skeleton active :paragraph="{ rows: 8 }" />
                  </div>
                </template>

                <div class="mt-4 space-y-4">
                  <!-- Chart Filter -->
                  <a-card size="small" class="!rounded-2xl">
                    <a-row :gutter="[16, 0]" align="middle">
                      <a-col :xs="24" :sm="10" :md="8">
                        <a-select
                          v-model:value="chartTeacherId"
                          class="w-full"
                          allow-clear
                          :placeholder="t('all_teachers') || 'គ្រូទាំងអស់'"
                        >
                          <a-select-option v-for="teacher in chartTeachers" :key="teacher.id" :value="teacher.id">
                            {{ teacher.user_information?.full_name || teacher.code }}
                          </a-select-option>
                        </a-select>
                      </a-col>
                      <a-col :xs="24" :sm="14" :md="16" class="flex items-end gap-3 pt-4 sm:pt-0">
                      
                        <a-typography-text type="secondary" class="text-xs">
                          {{ filteredChartEvals.length }} {{ t('evaluations_count') || 'មតិវាយតម្លៃ' }} · {{ chartSeries.length }} {{ t('teacher') || 'គ្រូ' }}
                        </a-typography-text>
                        <a-button
                          v-if="chartTeacherId"
                          size="small"
                          @click="chartTeacherId = null"
                          class="!rounded-xl ml-auto"
                        >{{ t('reset_filter') || 'លុបការចម្រាញ់' }}</a-button>
                      </a-col>
                    </a-row>
                  </a-card>

                  <!-- Chart -->
                  <a-card size="small" class="!rounded-2xl" :title="t('avg_score_per_criteria') || 'ពិន្ទុមធ្យមតាមលក្ខណៈវិនិច្ឆ័យ'">
                    <div v-if="chartSeries.length">
                      <apexchart
                        type="bar"
                        height="420"
                        :options="chartOptions"
                        :series="chartSeries"
                      />
                    </div>
                    <a-empty v-else :description="t('no_data')" class="py-12" />
                  </a-card>
                </div>
              </Deferred>
            </a-tab-pane>

            <!-- Tab 2: Participation List -->
            <a-tab-pane key="participation">
              <template #tab>
                <a-space>
                  <TeamOutlined />
                  <span>{{ t('participation') }}</span>
                  <a-badge 
                    :count="(evaluatedCount || 0) + '/' + (totalStudentsCount || 0)" 
                    :number-style="{ backgroundColor: isParticipationLow ? '#ef4444' : '#10b981' }" 
                  />
                </a-space>
              </template>
              
              <Deferred data="enrolledStudents">
                <template #fallback>
                  <div class="p-8 space-y-4">
                    <a-skeleton active :paragraph="{ rows: 8 }" />
                  </div>
                </template>
                <div v-if="isParticipationLow" class="mt-4">
                 <a-alert
                   type="warning"
                   show-icon
                 >
                   <template #message>
                      <span class="font-bold">{{ t('insufficient_participation') }}</span>
                   </template>
                   <template #description>
                      {{ t('insufficient_participation_desc', { rate: participationRate.toFixed(1) }) }}
                   </template>
                 </a-alert>
              </div>



              <div class="mt-4 overflow-hidden ">
                <a-list :data-source="enrolledStudents" :pagination="{ pageSize: 12 }">
                  <template #renderItem="{ item }">
                    <a-list-item class="!px-6 !py-4 hover:bg-slate-50/50 dark:hover:bg-white/5 transition-colors">
                      <a-list-item-meta>

                        <template #avatar>
                          <Link v-if="item.id" :href="`/students/${item.id}`">
                            <AvatarTable :avatar="item.avatar" :first-name="item.name" />
                          </Link>
                          <AvatarTable v-else :avatar="item.avatar" :first-name="item.name" />
                        </template>


                        <template #title>
                          <Link v-if="item.id" :href="`/students/${item.id}`" class="hover:text-primary transition-colors font-semibold">
                            {{ item.name }}
                          </Link>
                          <span v-else>{{ item.name }}</span>
                        </template>
                     
                      </a-list-item-meta>
                      <template #actions>
                        <a-tag :color="item.has_evaluated ? 'success' : 'warning'" class="rounded-pill px-3">
                          <template #icon>
                            <CheckCircleOutlined v-if="item.has_evaluated" />
                            <ClockCircleOutlined v-else />
                          </template>
                          {{ item.has_evaluated ? t('evaluated_done') : t('evaluated_pending') }}
                        </a-tag>
                      </template>
                    </a-list-item>
                  </template>
                </a-list>

                <div v-if="enrolledStudents.length === 0" class="p-12 text-center">
                  <a-empty :description="t('no_students_found_in_class')" />
                </div>
              </div>
              </Deferred>
            </a-tab-pane>
          </a-tabs>
        </div>
      </a-col>
    </a-row>
 
    <!-- Detail Modal -->
    <a-modal v-model:visible="modalVisible" :title="t('evaluation_detail_title')" :footer="null" width="900px">
      <div v-if="selectedRecord" class="p-2">
        <a-card class="mb-6 " size="small">
          <a-row :gutter="[24, 12]">
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('teachers') }}៖</a-typography-text> <a-typography-text>{{ selectedRecord.teacher?.user_information?.full_name }}</a-typography-text></a-col>
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('major_degree') }}៖</a-typography-text> <a-typography-text>{{ selectedRecord.major_degree_level?.major?.name }}</a-typography-text></a-col>
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('academic_year') }}៖</a-typography-text> <a-typography-text>{{ selectedRecord.academic_year?.name }}</a-typography-text></a-col>
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('semester') }}៖</a-typography-text> <a-typography-text>{{ t('semester_num', { num: selectedRecord.semester?.name }) }}</a-typography-text></a-col>
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('year_level') }}៖</a-typography-text> <a-typography-text>{{ t('year_level_with_number', { n: selectedRecord.year_level }) }}</a-typography-text></a-col>
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('study_shift') }}៖</a-typography-text> <a-typography-text>{{ selectedRecord.study_shift?.name }}</a-typography-text></a-col>
          </a-row>
        </a-card>

        <a-typography-title :level="3" class="!mb-4 !flex !items-center !text-primary">
          <CheckCircleOutlined class="!mr-2" /> {{ t('criteria_scoring') }}
        </a-typography-title>
        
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
              <a-typography-text :style="{ color: getScoreHexColor(record.score) }">{{ record.score }}</a-typography-text>
            </template>
            <template v-if="column.key === 'code'">
              <a-typography-text>{{ record.criteria?.code }}</a-typography-text>
            </template>
            <template v-if="column.key === 'question'">
              {{ record.criteria?.question }}
            </template>
          </template>
        </a-table>

        <a-row :gutter="[16, 16]">
          <a-col :xs="24" :md="12">
            <div class=" p-4  border-green-100 h-full">
              <a-typography-title :level="4" class="!text-green-700 !mb-2 !flex !items-center">
                <SmileOutlined class="!mr-2" /> {{ t('good_points_title') }}
              </a-typography-title>
              <a-typography-paragraph class="!m-0 !text-gray-700">{{ selectedRecord.good_points || t('no_comments') }}</a-typography-paragraph>
            </div>
          </a-col>
          <a-col :xs="24" :md="12">
            <div class=" p-4  border-orange-100 h-full">
              <a-typography-title :level="4" class="!text-orange-700 !mb-2 !flex !items-center">
                <BulbOutlined class="!mr-2" /> {{ t('improvements_title') }}
              </a-typography-title>
              <a-typography-paragraph class="!m-0 !text-gray-700">{{ selectedRecord.improvements || t('no_comments') }}</a-typography-paragraph>
            </div>
          </a-col>
        </a-row>
      </div>
    </a-modal>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { useI18n } from 'vue-i18n';
const { t } = useI18n();
import { router, Deferred, usePage, Link } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import apexchart from 'vue3-apexcharts';
import { isDarkMode } from '@/theme/store/theme';
import {
  EyeOutlined, 
  CheckCircleOutlined, 
  SmileOutlined, 
  BulbOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  InfoCircleOutlined,
  CopyOutlined,
  ClockCircleOutlined,
  SearchOutlined,
  UserOutlined,
  FileDoneOutlined,
  TeamOutlined,
  BarChartOutlined,
  ThunderboltOutlined,
  DeleteOutlined
} from '@ant-design/icons-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';

const props = defineProps({
  form: Object,
  evaluations: Object,
  enrolledStudents: Array,
  filters: Object
});

const page = usePage();
const isLocalEnv = computed(() => page.props.app_env === 'local');

const filterForm = ref({
  teacher_id: props.filters?.teacher_id || null,
  sort_by: props.filters?.sort_by || 'date',
  sort_order: props.filters?.sort_order || 'desc',
  id: props.filters?.id || null
});

// ─── Fake Data state ──────────────────────────────────────────────────
const showFakeConfirm  = ref(false);
const showClearConfirm = ref(false);
const fakeLoading      = ref(false);
const clearLoading     = ref(false);



const handleFakeGenerate = () => {
  fakeLoading.value = true;
  router.post(
    route('evaluation.forms.fake-generate', props.form.id),
    {},
    {
      preserveScroll: true,
      onSuccess: () => { showFakeConfirm.value = false;},
      onError:   (e) => { message.error(t('error') + ' ' + (e.message || '')); },
      onFinish:  () => { fakeLoading.value = false; }
    }
  );
};



const handleFakeClear = () => {
  clearLoading.value = true;
  router.delete(
    route('evaluation.forms.fake-clear', props.form.id),
    {
      preserveScroll: true,
      onSuccess: () => { showClearConfirm.value = false; },
      onError:   (e) => { message.error('មានការខុស់! ' + (e.message || '')); },
      onFinish:  () => { clearLoading.value = false; }
    }
  );
};

const columns = computed(() => [
  { title: t('teachers'), key: 'teacher' },
  { title: t('year_semester'), key: 'academic_info' },
  { title: t('major_degree'), dataIndex: ['major_degree_level', 'major', 'name'] },
  { title: t('scoring_title'), key: 'scores' },
  { title: t('date_title'), key: 'created_at' },
]);

const detailColumns = computed(() => [
  { title: t('id'), key: 'code', width: 80 },
  { title: t('template_label'), key: 'question' },
  { title: t('score'), key: 'score', align: 'center', width: 100 },
]);

const modalVisible = ref(false);
const selectedRecord = ref(null);
const activeTab = ref('responses');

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
  total: props.evaluations?.total || 0,
  current: props.evaluations?.current_page || 1,
  pageSize: props.evaluations?.per_page || 10,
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
  if (isParticipationLow.value) {
    message.error(t('participation_low_error'));
    return;
  }
  window.open(route('evaluation.forms.export-results', { form: props.form.id, format, ...filterForm.value }), '_blank');
};

const publicUrl = computed(() => {
   return route('evaluation.custom', btoa(props.form.id));
});

const copyUrl = () => {
   navigator.clipboard.writeText(publicUrl.value);
   message.success(t('copied_to_clipboard'));
};

const evaluatedCount = computed(() => props.enrolledStudents?.filter(s => s.has_evaluated).length || 0);
const totalStudentsCount = computed(() => props.enrolledStudents?.length || 0);
const participationRate = computed(() => totalStudentsCount.value > 0 ? (evaluatedCount.value / totalStudentsCount.value) * 100 : 0);
const isParticipationLow = computed(() => props.form?.requires_login && participationRate.value < 50);

// ─── CHART ───────────────────────────────────────────────────────────────────
const chartTeacherId = ref(null);

// All evaluations (unpaginated) already available via form.teachers scores
// Build per-criteria avg from already-loaded evaluations.data
const chartTeachers = computed(() => props.form?.teachers || []);

const filteredChartEvals = computed(() => {
  const evals = props.evaluations?.data || [];
  if (!chartTeacherId.value) return evals;
  return evals.filter(e => e.teacher?.id === chartTeacherId.value);
});

const criteriaLabels = computed(() => {
  const evals = filteredChartEvals.value;
  if (!evals.length) return [];
  const first = evals.find(e => e.scores?.length);
  if (!first) return [];
  return first.scores.map(s => s.criteria?.code || s.criteria?.question?.substring(0, 20) || 'C' + s.criteria_id);
});

const chartSeries = computed(() => {
  const evals = filteredChartEvals.value;
  if (!evals.length || !criteriaLabels.value.length) return [];

  // Group by teacher
  const byTeacher = {};
  evals.forEach(ev => {
    const key = ev.teacher?.user_information?.full_name || ev.teacher?.code || 'Unknown';
    if (!byTeacher[key]) byTeacher[key] = {};
    (ev.scores || []).forEach(s => {
      const label = s.criteria?.code || s.criteria?.question?.substring(0, 20) || 'C' + s.criteria_id;
      if (!byTeacher[key][label]) byTeacher[key][label] = [];
      byTeacher[key][label].push(parseFloat(s.score || 0));
    });
  });
  return Object.entries(byTeacher).map(([name, criteriaMap]) => ({
    name,
    data: criteriaLabels.value.map(label => {
      const vals = criteriaMap[label] || [];
      if (!vals.length) return 0;
      return parseFloat((vals.reduce((a, b) => a + b, 0) / vals.length).toFixed(2));
    })
  }));
});


const chartOptions = computed(() => {
  const dark = isDarkMode.value;
  const text = dark ? '#e2e8f0' : '#64748b';
  const grid = dark ? '#334155' : '#f1f5f9';
  const maxScore = props.form?.settings?.max_score || 5;
  return {
    chart: {
      type: 'bar',
      stacked: false,
      background: dark ? '#0f172a' : '#fff',
      toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } },
      animations: { enabled: true, easing: 'easeinout', speed: 700, animateGradually: { enabled: true, delay: 100 } }
    },
    colors: ['#4f46e5','#10b981','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#f97316'],
    plotOptions: {
      bar: {
        horizontal: false,
        columnWidth: '70%',
        borderRadius: 5,
        dataLabels: { position: 'top' },
        distributed: false
      }
    },
    dataLabels: {
      enabled: true,
      offsetY: -20,
      style: { fontSize: '10px', fontWeight: 700, colors: [dark ? '#e2e8f0' : '#334155'] },
      formatter: val => val
    },
    stroke: { show: true, width: 1, colors: [dark ? '#1e293b' : '#fff'] },
    xaxis: {
      categories: criteriaLabels.value,
      labels: { style: { colors: text, fontSize: '12px', fontWeight: 600 } },
      axisBorder: { color: grid },
      axisTicks: { color: grid }
    },
    yaxis: {
      min: 0,
      max: maxScore,
      title: { text: `ពិន្ទុ / ${maxScore}`, style: { color: text, fontWeight: 700 } },
      labels: { style: { colors: text, fontWeight: 600 } }
    },
    grid: { borderColor: grid, strokeDashArray: 4, yaxis: { lines: { show: true } }, xaxis: { lines: { show: false } } },
    legend: { position: 'top', horizontalAlign: 'right', labels: { colors: text }, markers: { radius: 6 }, itemMargin: { horizontal: 8 } },
    fill: { opacity: 0.88 },
    tooltip: {
      shared: true,
      intersect: false,
      theme: dark ? 'dark' : 'light',
      y: { formatter: val => val + ` /${maxScore}` }
    }
  };
});
// ─────────────────────────────────────────────────────────────────────────────


// Real-time updates
onMounted(() => {
  if (window.Echo) {
    window.Echo.channel(`evaluation.${props.form.id}`)
      .listen('.EvaluationStored', (e) => {
        router.reload({ 
          preserveScroll: true, 
          preserveState: true,
          onSuccess: () => {
            message.success(t('new_evaluation_received'));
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







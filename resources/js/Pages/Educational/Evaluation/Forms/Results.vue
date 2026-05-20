<template>
    <CollaborationOverlay :page-key="'results-' + form.id" />

  <PageHeader>
    <template #title>
      <a-typography-text>{{ t('evaluation_results_for', { title: form.title }) }}</a-typography-text>
    </template>
    <template #subTitle>
      <a-typography-text class="!text-gray-500 !mt-1 !block">{{ form.description }}</a-typography-text>
    </template>
    <template #extra>
          <a-tooltip :title="isParticipationLow ? t('export_participation_warning') : ''">
            <a-dropdown :disabled="isParticipationLow">
              <template #overlay>
                <a-menu>
                  <a-menu-item key="xlsx" @click="handleExport('xlsx')">
                    <FileExcelOutlined /> {{ t('download_excel') }}
                  </a-menu-item>
                  <a-menu-item key="csv" @click="handleExport('csv')">
                    <FileTextOutlined /> {{ t('download_csv') }}
                  </a-menu-item>
                </a-menu>
              </template>
              <Btn :gradient="isParticipationLow ? null : 'primary'" :disabled="isParticipationLow" :icon-name="DownloadOutlined" :text="t('export_results')" />
            </a-dropdown>
          </a-tooltip>
    </template>
  </PageHeader>

  <div class="px-6 pb-12">
    <a-row :gutter="[24, 24]">
      <!-- Left Column: Form Details & Link -->
      <a-col :xs="24" :lg="8">
        <div class="space-y-6 sticky top-6">
          <!-- Form Info Card -->
          <a-card >
          





   <!-- Header -->
   <div class="flex items-center gap-3 mb-6">
      <div
         class="w-12 h-12 rounded-2xl bg-indigo-500/10 flex items-center justify-center text-indigo-600"
      >
         <InfoCircleOutlined class="text-xl" />
      </div>

      <div>
         <a-typography-title
            :level="4"
            class="!m-0 dark:!text-white"
         >
            {{ t('form_info_title') }}
         </a-typography-title>

         <a-typography-text class="!text-xs !text-slate-400">
            {{ t('form_info_sub') }}
         </a-typography-text>
      </div>
   </div>

   <!-- Content -->
   <a-descriptions
      :column="1"
      bordered
      size="middle"
      class="custom-descriptions"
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
            {{ t('semester_with_number', { n: form.semester?.name || 'N/A' }) }}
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

          </a-card>


<!-- Public Link Card -->
<a-card>
  <div class="p-6">
    
    <!-- Header -->
    <div class="flex items-center gap-4 mb-6">
      <div
        class="w-14 h-14 rounded-2xl bg-emerald-500/10 flex items-center justify-center"
      >
        <LinkOutlined class="text-2xl text-emerald-600" />
      </div>

      <div>
        <a-typography-title
          :level="3"
          class="!text-lg !text-slate-800 dark:!text-white !m-0"
        >
          {{ t('public_link_title') }}
        </a-typography-title>

        <a-typography-text
          class="!text-[10px] !text-slate-400 !block"
        >
          {{ t('public_link_sub') }}
        </a-typography-text>
      </div>
    </div>

    <!-- URL Box -->
    <div
      class="rounded-3xl border border-slate-200  p-5 mb-5"
    >
      <a-typography-text
        class="!text-[10px] !text-slate-400 !mb-3 !block"
      >
        {{ t('evaluation_url_label') }}
      </a-typography-text>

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
      :text="t('copy_link')"
      class="!h-12 !rounded-2xl"
    />
  </div>
</a-card>



        </div>
      </a-col>

      <!-- Right Column: Filters & Table -->
      <a-col :xs="24" :lg="16">
        <div class="space-y-6">
          <a-tabs v-model:activeKey="activeTab" type="card">
            <!-- Tab 1: Responses -->
            <a-tab-pane key="responses">
              <template #tab>
                <a-space>
                  <FileDoneOutlined />
                  <span>{{ t('responses') }}</span>
                  <a-badge :count="evaluations.total" :overflow-count="999" :number-style="{ backgroundColor: '#6366f1' }" />
                </a-space>
              </template>
              
              <div class="mt-4">
                 <a-alert
                   v-if="isParticipationLow"
                   type="info"
                   show-icon
                 >
                   <template #message>
                      <span class="font-bold">{{ t('preliminary_results') }}</span>
                   </template>
                   <template #description>
                      {{ t('preliminary_results_desc', { rate: participationRate.toFixed(1) }) }}
                   </template>
                 </a-alert>
                 <br>
                <div v-if="isParticipationLow" class="p-12 text-center bg-slate-50 dark:bg-white/5 rounded-3xl border-2 border-dashed border-slate-200 dark:border-slate-800">
                  <div class="w-20 h-20 bg-amber-100 dark:bg-amber-900/30 rounded-full flex items-center justify-center mx-auto mb-6">
                    <ClockCircleOutlined class="text-4xl text-amber-600" />
                  </div>
                  <a-typography-title :level="4" class="!mb-2">{{ t('results_locked') }}</a-typography-title>
                  <a-typography-text class="!text-slate-500 dark:!text-slate-400 !block !mb-6">
                    {{ t('results_locked_desc') }}<br>
                    <span v-html="t('participation_status', { rate: participationRate.toFixed(1), done: evaluatedCount, total: totalStudentsCount })"></span>
                  </a-typography-text>
                  <Btn 
                    gradient="primary" 
                    @click="activeTab = 'participation'" 
                    :text="t('view_participation_list')" 
                    :icon-name="TeamOutlined"
                  />
                </div>

                <a-table 
                  v-else
                  :data-source="evaluations.data" 
                  :pagination="pagination" 
                  @change="handleTableChange" 
                  size="middle" 
                  :scroll="{ x: 'max-content' }"
                >
                  <a-table-column 
                    :title="t('id')" 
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
                          :placeholder="t('search_id_placeholder')"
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
                            :text="t('search')" 
                            :icon-name="SearchOutlined"
                            class="flex-1 !rounded-lg"
                          />
                          <Btn 
                            size="small" 
                            @click="handleReset(clearFilters, confirm)" 
                            :text="t('reset')" 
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
                    :title="t('teachers')" 
                    key="teacher"
                    :custom-filter-dropdown="true"
                  >
                    <template #filterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters }">
                      <div class="p-3 bg-white dark:bg-antdark shadow-2xl rounded-2xl border dark:border-slate-800 w-[280px]">
                        <a-typography-text class="!text-[10px] !text-slate-400 !mb-2 !ml-1 !block">{{ t('select_teacher') }}</a-typography-text>
                        <a-select 
                          v-model:value="filterForm.teacher_id" 
                          :placeholder="t('all_placeholder')" 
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
                          :text="t('reset_filter')" 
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
                          <a-typography-text class="!text-slate-800 dark:!text-slate-200 !block">{{ record.teacher?.user_information?.full_name || record.teacher?.code }}</a-typography-text>
                          <a-typography-text class="!text-[10px] !text-slate-400 !block">{{ record.teacher?.code }}</a-typography-text>
                        </div>
                      </div>
                    </template>
                  </a-table-column>

                  <a-table-column :title="t('year_semester')" key="academic_info">
                    <template #default="{ record }">
                      <a-typography-text class="!text-slate-700 dark:!text-slate-300 !block">{{ t('year_level_with_number', { n: record.year_level }) }}</a-typography-text>
                      <a-typography-text class="!text-[10px] !text-slate-400 !block">
                        {{ t('semester_with_number', { n: record.semester?.name }) }} ({{ record.academic_year?.name }})
                      </a-typography-text>
                    </template>
                  </a-table-column>

                  <a-table-column :title="t('major_degree')" :data-index="['major_degree_level', 'major', 'name']" key="major" />

                  <a-table-column 
                    :title="t('scoring_title')" 
                    key="avg_score" 
                    :sorter="true" 
                    :sort-order="filterForm.sort_by === 'avg_score' ? (filterForm.sort_order === 'asc' ? 'ascend' : 'descend') : null"
                  >
                    <template #default="{ record }">
                      <div class="flex flex-col">
                        <Btn 
                          type="link" 
                          @click="showDetail(record)" 
                          class="!p-0 !text-left !text-xs"
                          :icon-name="EyeOutlined"
                          :text="t('detailed_scores', { count: record.scores?.length || 0 })"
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
                          <a-typography-text class="!text-xs" :style="{ color: getScoreHexColor(record.scores_avg_score) }">
                            {{ parseFloat(record.scores_avg_score || 0).toFixed(1) }}
                          </a-typography-text>
                        </div>
                      </div>
                    </template>
                  </a-table-column>


                  <a-table-column :title="t('date_title')" key="created_at" :sorter="true" :sort-order="filterForm.sort_by === 'date' ? (filterForm.sort_order === 'asc' ? 'ascend' : 'descend') : null">
                    <template #default="{ record }">
                      <a-typography-text class="!text-xs !text-slate-500 dark:!text-slate-400 !block">{{ new Date(record.created_at).toLocaleDateString('km-KH') }}</a-typography-text>
                      <a-typography-text class="!text-[9px] !text-slate-400 !block">{{ new Date(record.created_at).toLocaleTimeString('km-KH', { hour: '2-digit', minute: '2-digit' }) }}</a-typography-text>
                    </template>
                  </a-table-column>
                </a-table>
              </div>
            </a-tab-pane>



            <!-- Tab 2: Participation List -->
            <a-tab-pane key="participation">
              <template #tab>
                <a-space>
                  <TeamOutlined />
                  <span>{{ t('participation') }}</span>
                  <a-badge 
                    :count="evaluatedCount + '/' + totalStudentsCount" 
                    :number-style="{ backgroundColor: isParticipationLow ? '#ef4444' : '#10b981' }" 
                  />
                </a-space>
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

              <div class="mt-4 bg-white dark:bg-antdark rounded-2xl overflow-hidden border dark:border-slate-800">
                <a-list :data-source="enrolledStudents" :pagination="{ pageSize: 12 }">
                  <template #renderItem="{ item }">
                    <a-list-item class="!px-6 !py-4 hover:bg-slate-50/50 dark:hover:bg-white/5 transition-colors">
                      <a-list-item-meta>
                        <template #avatar>
                          <AvatarTable :avatar="item.avatar" :first-name="item.name" />
                        </template>
                        <template #title>
                          <span class="fw-bold">{{ item.name }}</span>
                        </template>
                        <template #description>
                          <a-tag size="small" class="!text-[10px]">{{ item.enrollment_status?.toUpperCase() }}</a-tag>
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
            </a-tab-pane>
          </a-tabs>
        </div>
      </a-col>
    </a-row>
  </div>
 
    <!-- Detail Modal -->
    <a-modal v-model:visible="modalVisible" :title="t('evaluation_detail_title')" :footer="null" width="900px">
      <div v-if="selectedRecord" class="p-2">
        <a-card class="mb-6 bg-gray-50 border-gray-100" size="small">
          <a-row :gutter="[24, 12]">
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('teachers') }}៖</a-typography-text> <a-typography-text>{{ selectedRecord.teacher?.user_information?.full_name }}</a-typography-text></a-col>
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('major_degree') }}៖</a-typography-text> <a-typography-text>{{ selectedRecord.major_degree_level?.major?.name }}</a-typography-text></a-col>
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('academic_year') }}៖</a-typography-text> <a-typography-text>{{ selectedRecord.academic_year?.name }}</a-typography-text></a-col>
            <a-col :span="12"><a-typography-text class="!text-slate-500 !mr-1">{{ t('semester') }}៖</a-typography-text> <a-typography-text>{{ t('semester_with_number', { n: selectedRecord.semester?.name }) }}</a-typography-text></a-col>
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
            <div class="bg-green-50 p-4 rounded-lg border border-green-100 h-full">
              <a-typography-title :level="4" class="!text-green-700 !mb-2 !flex !items-center">
                <SmileOutlined class="!mr-2" /> {{ t('good_points_title') }}
              </a-typography-title>
              <a-typography-paragraph class="!m-0 !text-gray-700">{{ selectedRecord.good_points || t('no_comments') }}</a-typography-paragraph>
            </div>
          </a-col>
          <a-col :xs="24" :md="12">
            <div class="bg-orange-50 p-4 rounded-lg border border-orange-100 h-full">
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
  UserOutlined,
  FileDoneOutlined,
  TeamOutlined
} from '@ant-design/icons-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import BtnBack from '@/Pages/components/buttons/BtnBack.vue';
import BtnReset from '@/Pages/components/buttons/BtnReset.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';

const props = defineProps({
  form: Object,
  evaluations: Object,
  enrolledStudents: Array,
  filters: Object
});

const filterForm = ref({
  teacher_id: props.filters?.teacher_id || null,
  sort_by: props.filters?.sort_by || 'date',
  sort_order: props.filters?.sort_order || 'desc',
  id: props.filters?.id || null
});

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

const evaluatedCount = computed(() => props.enrolledStudents.filter(s => s.has_evaluated).length);
const totalStudentsCount = computed(() => props.enrolledStudents.length);
const participationRate = computed(() => totalStudentsCount.value > 0 ? (evaluatedCount.value / totalStudentsCount.value) * 100 : 0);
const isParticipationLow = computed(() => participationRate.value < 50);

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







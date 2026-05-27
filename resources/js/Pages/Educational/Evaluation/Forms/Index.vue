<template>
  <div class="no-print">
    <CollaborationOverlay page-key="evaluation-forms-index" />

    <PageHeader :title="t('evaluation_forms_management')">
      <template #extra>
        
        
          <a-space>
            <PdfExporter 
              :pdf-url="route('evaluation.forms.export', { ...filterData, format: 'xlsx' })" 
              :show-drawer="false"
            >
              <template #button-label>Export Excel</template>
            </PdfExporter>

            <PdfExporter 
              :pdf-url="route('evaluation.forms.export', { ...filterData, format: 'pdf' })" 
              :show-drawer="true"
            >
              <template #button-label>Export PDF</template>
            </PdfExporter>
          </a-space>

          <!-- ── Delete All Forms by Academic Year ── -->
          <a-popconfirm
            v-if="hasPermission('evaluations.evaluationforms.delete')"
            :title="filterData.academic_year_id
              ? t('delete_all_forms_for', { year: selectedAcademicYearName })
              : t('delete_all_forms_confirm')"
            :description="filterData.academic_year_id
              ? t('delete_all_forms_desc')
              : t('select_academic_year_to_delete')"
            :ok-text="t('delete_all')"
            :cancel-text="t('cancel')"
            @confirm="handleDeleteByYear"
            :disabled="!filterData.academic_year_id"
          >
            <a-button
              type="primary"
              danger
              :loading="deleteByYearLoading"
              :disabled="!filterData.academic_year_id"
            >
              <template #icon><DeleteOutlined /></template>
              {{ t('delete_by_academic_year') }}
            </a-button>
          </a-popconfirm>

            <Btn 
            v-if="hasPermission('evaluations.evaluationforms.create')"
            gradient="success"
            @click="showAutoCreateModal = true" 
            :icon-name="SyncOutlined"
            :text="t('auto_create')"
          />

          
          <BtnCreate v-if="hasPermission('evaluations.evaluationforms.create')" @click="router.get(route('evaluation.forms.create'))" />
      </template>
    </PageHeader>

      <a-form layout="vertical">
        <a-row :gutter="[16, 16]" align="bottom">
    
  
          <a-col :xs="24" :sm="12" :md="6" :lg="3">
            <a-form-item :label="t('academic_year')" class="mb-0">
              <a-select v-model:value="filterData.academic_year_id" class="w-full" :placeholder="t('academic_year')" allowClear @change="handleYearChange">
                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="6" :lg="3">
            <a-form-item :label="t('semester')" class="mb-0">
              <a-select v-model:value="filterData.semester_id" class="w-full" :placeholder="t('semester')" allowClear @change="handleFilter">
                <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">ឆមាសទី {{ s.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>

          <a-col :xs="24" :sm="12" :md="6" :lg="3">
            <a-form-item :label="t('generation_gen')" class="mb-0">
              <a-select v-model:value="filterData.generations_id" class="w-full" :placeholder="t('generation_gen')" allowClear @change="handleFilter">
                <a-select-option v-for="g in generations" :key="g" :value="g">ជំនាន់ទី {{ g }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>

          <a-col :xs="24" :sm="12" :md="6" :lg="2">
            <a-form-item :label="t('year_level')" class="mb-0">
              <a-select v-model:value="filterData.year_level" class="w-full" :placeholder="t('year_level')" allowClear @change="handleFilter">
                <a-select-option v-for="n in 4" :key="n" :value="n">ឆ្នាំទី {{ n }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="12" :lg="5">
            <a-form-item :label="t('faculty')" class="mb-0">
              <a-select v-model:value="filterData.faculty_id" class="w-full" :placeholder="t('select_faculty')" allowClear show-search option-filter-prop="label" @change="handleFacultyChange">
                <a-select-option v-for="f in faculties" :key="f.id" :value="f.id" :label="f.name">{{ f.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="12" :lg="5">
            <a-form-item :label="t('major_degree')" class="mb-0">
              <a-select v-model:value="filterData.major_degree_level_id" class="w-full" :placeholder="t('select_major')" allowClear show-search option-filter-prop="label" @change="handleFilter">
                <a-select-option v-for="m in modalFilteredMajorDegreeLevels" :key="m.id" :value="m.id" :label="m.name">{{ m.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="6" :lg="3">
            <a-form-item :label="t('study_shift')" class="mb-0">
              <a-select v-model:value="filterData.study_shift_id" class="w-full" :placeholder="t('study_shift')" allowClear @change="handleFilter">
                <a-select-option v-for="shift in shifts" :key="shift.id" :value="shift.id">{{ shift.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="6" :lg="3">
            <a-form-item label="ប្រភេទអ្នកវាយតម្លៃ" class="mb-0">
              <a-select v-model:value="filterData.evaluator_type" class="w-full" placeholder="ជ្រើសរើសប្រភេទ" allowClear @change="handleFilter">
                <a-select-option value="student">និស្សិត (Student)</a-select-option>
                <a-select-option value="management">ថ្នាក់ដឹកនាំ (Management)</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col>
            <BtnReset @click="resetFilters" :text="t('reset_filter')" />
          </a-col>
        </a-row>
      </a-form>
      <br>

      <a-table :columns="columns" :data-source="forms" row-key="id"             :scroll="{ x: 'max-content' }"
 @change="handleTableChange">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'teachers'">
            <a-flex align="center" :gap="8" v-if="record.teachers_count > 0">
              <a-flex align="center" style="margin-left: 8px">
                <template v-for="(teacher, index) in (record.teachers || []).slice(0, 5)" :key="teacher.id">
                  <a-tooltip :title="teacher.user_information?.full_name || teacher.userInformation?.full_name || teacher.code">
                    <AvatarTable 
                      :avatar="teacher.user_information?.avatar || teacher.userInformation?.avatar" 
                      :first-name="teacher.user_information?.full_name || teacher.userInformation?.full_name || teacher.code" 
                      :size="32"
                    />
                  </a-tooltip>
                </template>

                
              </a-flex>
              <a-tag v-if="record.teachers_count > 5" color="blue" class="!m-0">
                +{{ record.teachers_count - 5 }}
              </a-tag>
            </a-flex>
            <a-typography-text type="secondary" italic v-else>{{ t('general_no_teacher') }}</a-typography-text>
          </template>

          <template v-if="column.key === 'academic_year'">
            <div v-if="record.academic_year">
              <a-typography-text class="!block">{{ record.academic_year.name }}</a-typography-text>
              <a-tag v-if="record.academic_year.generations" color="cyan" class="!m-0 text-[10px]">ជំនាន់ទី {{ record.academic_year.generations }}</a-tag>
            </div>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'evaluator_type'">
            <a-tag :color="record.evaluator_type === 'management' ? 'purple' : 'blue'">
              {{ record.evaluator_type === 'management' ? 'ថ្នាក់ដឹកនាំ (Management)' : 'និស្សិត (Student)' }}
            </a-tag>
          </template>

          <template v-if="column.key === 'generations'">
            <div v-if="record.generation">
              <a-tag color="cyan" class="!m-0 font-bold">ជំនាន់ទី {{ record.generation.generations }}</a-tag>
            </div>
            <div v-else-if="record.generations">
              <a-tag color="cyan" class="!m-0 font-bold">ជំនាន់ទី {{ record.generations.generations || record.generations }}</a-tag>
            </div>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>
          



          <template v-if="column.key === 'semester'">
            <a-tag color="blue" v-if="record.semester" class="!m-0">ឆមាសទី {{ record.semester.name }}</a-tag>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'year_level'">
            <a-tag color="purple" v-if="record.year_level" class="!m-0">ឆ្នាំទី {{ record.year_level }}</a-tag>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'major'">
            <div v-if="record.major_degree_level">
              <div class="font-bold text-[12px] text-blue-600">{{ record.major_degree_level.major?.department?.faculty?.name }}</div>
              <div class="font-bold text-[11px]">{{ record.major_degree_level.major?.name }}</div>
              <div class="text-[10px] text-slate-400 italic">{{ record.major_degree_level.degree_level?.name }}</div>
            </div>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'study_shift'">
            <a-tag color="orange" v-if="record.study_shift" class="!m-0 text-[11px]">{{ record.study_shift.name }}</a-tag>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'settings_info'">
            <a-space direction="vertical" :size="4">
              <a-tag :color="record.requires_login ? 'orange' : 'blue'" class="!m-0 text-[10px]">
                <UserOutlined /> {{ record.requires_login ? t('requires_login_tag') : t('public_tag') }}
              </a-tag>
            </a-space>
          </template>

          <template v-if="column.key === 'expiry_info'">
            <div v-if="record.expires_at">
              <div v-if="!isExpired(record.expires_at)">
                <a-statistic-countdown
                  :value="dayjs(record.expires_at).valueOf()"
                  format="D [ថ្ងៃ] HH:mm:ss"
                  :value-style="{ fontSize: '12px', color: '#1890ff', fontWeight: 'bold' }"
                >
                  <template #title>
                    <a-typography-text type="secondary" class="text-[10px]"><ClockCircleOutlined /> {{ t('expires_in_countdown') }}</a-typography-text>
                  </template>
                </a-statistic-countdown>
              </div>
              <div v-else>
                <a-typography-text type="danger">
                  <ClockCircleOutlined /> {{ formatDate(record.expires_at) }}
                </a-typography-text>
                <a-tag color="error" class="mt-1 block text-[9px] w-fit">{{ t('expired_tag') }}</a-tag>
              </div>
            </div>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'evaluations_count'">
             <a-flex vertical align="center" :gap="2" class="w-full">
                <div class="text-sm font-bold">
                   {{ record.unique_evaluations_count }}
                   <span class="text-slate-300 mx-0.5">/</span>
                   <span class="text-slate-500">{{ record.students_enrolled_count || 0 }}</span>
                </div>
                <a-progress 
                   :percent="record.students_enrolled_count > 0 ? Number(Math.min((record.unique_evaluations_count / record.students_enrolled_count) * 100, 100).toFixed(1)) : 0" 
                   size="small" 
                   :status="record.students_enrolled_count > 0 && record.unique_evaluations_count < record.students_enrolled_count ? 'active' : 'success'"
                   style="width: 100px"
                   class="!m-0"
                 />
             </a-flex>
          </template>

           <template v-if="column.key === 'limit_info'">
              <a-flex vertical align="center" :gap="2" class="w-full">
                 <div class="text-[11px] font-black">
                    <span :class="record.response_limit && record.unique_evaluations_count < record.response_limit ? 'text-orange-500' : 'text-green-600'">
                       {{ record.unique_evaluations_count }}
                    </span>
                    <span class="text-slate-300 mx-1">/</span>
                    <span class="text-slate-500">{{ record.response_limit || '∞' }}</span>
                 </div>
                 <a-progress 
                    v-if="record.response_limit"
                    :percent="Number(Math.min((record.unique_evaluations_count / record.response_limit) * 100, 100).toFixed(1))" 
                    size="small" 
                    :status="record.unique_evaluations_count < record.response_limit ? 'active' : 'success'"
                    style="width: 100px"
                    class="!m-0"
                 />
                 <div v-if="record.response_limit && record.unique_evaluations_count < record.response_limit" class="text-[9px] font-bold text-orange-500 uppercase tracking-tighter mt-1">
                    {{ t('missing_responses', { n: record.response_limit - record.unique_evaluations_count }) }}
                 </div>
              </a-flex>
           </template>

          <template v-if="column.key === 'is_active'">
            <a-switch 
              :disabled="!hasPermission('evaluations.evaluationforms.edit')"
              :checked="record.is_active" 
              @change="toggleStatus(record)" 
            
            />
          </template>

          <template v-if="column.key === 'action'">
            <a-space>
              <BtnView @click="router.get(route('evaluation.forms.results', record.id))" :tooltip="t('view_results')" />
              
              <Btn 
                v-if="record.evaluator_type !== 'management'"
                :icon-name="LinkOutlined" 
                @click="copyLink(record)"
                gradient="primary"
                :tooltip="t('copy_link')"
              />

              <Btn 
                v-if="record.evaluator_type === 'management'"
                :icon-name="LinkOutlined" 
                @click="copyManagementLink(record)"
                gradient="purple"
                :tooltip="'Copy Management Link'"
              />

              <a-popconfirm
                v-if="record.evaluator_type !== 'management'"
                :title="t('confirm_notify_students') || 'Are you sure you want to notify students?'"
                @confirm="notifyStudents(record)"
              >
                <Btn 
                  v-if="hasPermission('evaluations.evaluationforms.create')"
                  :icon-name="SendOutlined"
                  gradient="success"
                  :tooltip="t('notify_students') || 'Notify Students'"
                  :loading="notifyingId === record.id"
                />
              </a-popconfirm>
              
              <BtnEdit v-if="hasPermission('evaluations.evaluationforms.edit')" editRoute="evaluation.forms.edit" :id="record.id" :tooltip="t('edit')" />
              
              <BtnDelete v-if="hasPermission('evaluations.evaluationforms.delete')" deleteRoute="evaluation.forms.destroy" :id="record.id" :tooltip="t('delete')" />
            </a-space>
          </template>
        </template>
      </a-table>

    <!-- AUTO CREATE MODAL -->
    <a-modal
      v-model:visible="showAutoCreateModal"
      :title="t('auto_create_modal_title')"
      @ok="handleAutoCreate"
      :confirmLoading="autoCreating"
      :okText="t('start_creation')"
      :cancelText="t('cancel')"
      :okButtonProps="{ disabled: !selectedTemplateId }"
      centered
      :bodyStyle="{ padding: '24px' }"
    >
      <div class="mb-6">
        <div class="flex items-center gap-3 mb-4">
          <div class="w-10 h-10 rounded-2xl bg-green-500/10 flex items-center justify-center text-green-600">
            <SyncOutlined class="text-xl" />
          </div>
          <div>
            <div class="text-sm font-black text-slate-800 dark:text-white uppercase tracking-widest">{{ t('select_template') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5 italic">{{ t('auto_create_modal_desc') }}</div>
          </div>
        </div>

        <div class="space-y-4">
          <div>
            <div class="text-[11px] font-bold text-slate-400 mb-1 uppercase">{{ t('template_label') }}</div>
            <a-select 
              v-model:value="selectedTemplateId" 
              :placeholder="t('select_template_placeholder')" 
              size="large"
              style="width: 100%"
              class="premium-select"
            >
              <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                {{ cat.name }} ({{ cat.criteria_count || 0 }} Criteria)
              </a-select-option>
            </a-select>
          </div>

          <a-row :gutter="16">
            <a-col :span="12">
              <div class="text-[11px] font-bold text-slate-400 mb-1 uppercase">{{ t('academic_year') }}</div>
              <a-select 
                v-model:value="autoCreateData.academic_year_id" 
                :placeholder="t('select_academic_year')" 
                size="large"
                style="width: 100%"
                allowClear
                @change="autoCreateData.semester_id = null"
              >
                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                  {{ y.name }} {{ y.generations ? `(ជំនាន់ទី ${y.generations})` : '' }}
                </a-select-option>
              </a-select>
            </a-col>
            <a-col :span="12">
              <div class="text-[11px] font-bold text-slate-400 mb-1 uppercase">{{ t('semester') }}</div>
              <a-select 
                v-model:value="autoCreateData.semester_id" 
                :placeholder="t('select_semester')" 
                size="large"
                style="width: 100%"
                allowClear
              >
                <a-select-option v-for="s in modalFilteredSemesters" :key="s.id" :value="s.id">
                  ឆមាសទី {{ s.name }}
                </a-select-option>
              </a-select>
            </a-col>
          </a-row>
          <div class="mt-2">
            <a-checkbox v-model:checked="autoCreateData.ignore_student_count">
              <span class="text-[11px] font-bold text-slate-500 uppercase">{{ t('create_with_no_student_count') || 'បង្កើតទោះបីគ្មានសិស្សចុះឈ្មោះ' }}</span>
            </a-checkbox>
          </div>
        </div>

        <div v-if="selectedTemplateId" class="mt-4 p-4 rounded-2xl bg-blue-50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-800/30">
           <div class="flex items-center gap-2 text-blue-600 dark:text-blue-400">
              <InfoCircleOutlined />
              <span class="text-xs font-bold italic">{{ t('new_forms_will_include_all_questions') }}</span>
           </div>
        </div>
      </div>
    </a-modal>
  </div>

  <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
  <PrintReportLayout
    :title="t('forms_list_print_title')"
    :sub-title="[
      selectedAcademicYearName ? `${t('academic_year')}៖ ${selectedAcademicYearName}` : '',
      selectedSemesterName ? `${t('semester')}៖ ឆមាសទី ${selectedSemesterName}` : '',
      selectedFacultyName ? `${t('faculty')}៖ ${selectedFacultyName}` : ''
    ].filter(Boolean).join(' | ')"
    :faculty-name="selectedFacultyName"
  >
    <div class="print-section mb-12">
      <table class="print-table w-full">
        <thead>
          <tr>
            <th style="width: 50px;">{{ t('id') }}</th>
            <th>{{ t('evaluationforms') }}</th>
            <th style="width: 120px;">{{ t('academic_year') }}</th>
            <th style="width: 80px;">{{ t('semester') }}</th>
            <th style="width: 80px;">{{ t('year_level') }}</th>
            <th>{{ t('major_degree') }}</th>
            <th>{{ t('teachers') }}</th>
            <th style="width: 80px;">{{ t('status') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(f, index) in forms" :key="f.id">
            <td class="text-center">{{ index + 1 }}</td>
            <td class="font-bold">{{ f.title }}</td>
            <td class="text-center">
              {{ f.academic_year?.name }}
              <div v-if="f.academic_year?.generations" class="text-[9px] text-slate-500 font-bold">
                (ជំនាន់ទី {{ f.academic_year.generations }})
              </div>
            </td>
            <td class="text-center">
              {{ f.semester ? `ឆមាសទី ${f.semester.name}` : '-' }}
            </td>
            <td class="text-center">
              {{ f.year_level ? `ឆ្នាំទី ${f.year_level}` : '-' }}
            </td>
            <td>
              <div class="font-bold text-[10px] text-blue-800" v-if="f.major_degree_level?.major?.department?.faculty?.name">
                {{ f.major_degree_level.major.department.faculty.name }}
              </div>
              <div class="text-[10px]" v-if="f.major_degree_level?.major?.name">
                {{ f.major_degree_level.major.name }}
              </div>
            </td>
            <td>
              <div v-if="f.teachers_count > 0" class="text-[10px]">
                {{ f.teachers.map(t => t.user_information?.full_name || t.userInformation?.full_name || t.code).join(', ') }}
              </div>
              <div class="italic text-slate-400" v-else>{{ t('general_no_teacher') }}</div>
            </td>
            <td class="text-center">
              <span :class="['print-badge', f.is_active ? 'gold-badge' : 'red-badge']">
                {{ f.is_active ? t('active') : t('inactive') }}
              </span>
            </td>
          </tr>
          <tr v-if="forms.length === 0">
            <td colspan="8" class="text-center py-4 text-slate-400">{{ t('no_data') }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </PrintReportLayout>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { 
  EditOutlined, 
  LinkOutlined, 
  FilterOutlined, 
  DownloadOutlined, 
  FileExcelOutlined, 
  FileTextOutlined,
  UserOutlined,
  LockOutlined,
  ClockCircleOutlined,
  SyncOutlined,
  PlusOutlined,
  EyeOutlined,
  DeleteOutlined,
  ReloadOutlined,
  InfoCircleOutlined,
  FilePdfOutlined,
  PrinterOutlined,
  SendOutlined
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import { message } from 'ant-design-vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();
import { useI18n } from 'vue-i18n';
const { t } = useI18n();
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';
import BtnReset from '@/Pages/components/buttons/BtnReset.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import PrintReportLayout from '../Reports/components/PrintReportLayout.vue';

const props = defineProps({
  forms: Array,
  filters: Object,
  academicYears: Array,
  generations: Array,
  semesters: Array,
  categories: Array,
  faculties: Array,
  majorDegreeLevels: Array,
  shifts: Array
});

const autoCreating = ref(false);
const showAutoCreateModal = ref(false);
const selectedTemplateId = ref(null);
const autoCreateData = reactive({
    academic_year_id: null,
    generations_id: null,
    semester_id: null,
    ignore_student_count: false,
});

const modalFilteredSemesters = computed(() => {
    if (!autoCreateData.academic_year_id) return [];
    return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(autoCreateData.academic_year_id));
});

// Watch academic year in modal to fetch new ones from server
watch(() => autoCreateData.academic_year_id, (newVal) => {
  autoCreateData.semester_id = null;
  if (newVal) {
    router.reload({
      data: { academic_year_id: newVal },
      only: ['semesters'],
      preserveState: true,
      preserveScroll: true
    });
  }
});

const handleAutoCreate = () => {
    if (!selectedTemplateId.value) return;
    
    autoCreating.value = true;
    router.post(route('evaluation.forms.auto-create'), {
        category_id: selectedTemplateId.value,
        academic_year_id: autoCreateData.academic_year_id,
        semester_id: autoCreateData.semester_id,
        ignore_student_count: autoCreateData.ignore_student_count,
    }, {
        onSuccess: (page) => {
            autoCreating.value = false;
            // Check if the server returned an error via flash (back()->with('error'))
            // Inertia treats any redirect (including back()->with('error')) as onSuccess
            const flash = page.props?.flash || {};
            if (flash.error) {
                message.error(flash.error);
                // Do NOT close the modal so user can fix the template first
                return;
            }
            if (flash.warning) {
                message.warning(flash.warning);
                return;
            }
            // Genuine success
            showAutoCreateModal.value = false;
            selectedTemplateId.value = null;
            autoCreateData.academic_year_id = null;
            autoCreateData.semester_id = null;
            message.success(flash.success || t('auto_create_success_msg'));
        },
        onError: (errors) => {
            autoCreating.value = false;
            const firstError = Object.values(errors)[0];
            message.error(firstError || t('operation_error_msg'));
        }
    });
};

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  generations_id: props.filters.generations_id ? parseInt(props.filters.generations_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
  year_level: props.filters.year_level ? parseInt(props.filters.year_level) : null,
  faculty_id: props.filters.faculty_id ? parseInt(props.filters.faculty_id) : null,
  major_degree_level_id: props.filters.major_degree_level_id ? parseInt(props.filters.major_degree_level_id) : null,
  study_shift_id: props.filters.study_shift_id ? parseInt(props.filters.study_shift_id) : null,
});

const sortData = reactive({
  sort_field: props.filters.sort_field || 'created_at',
  sort_order: props.filters.sort_order || 'descend',
});

const filteredSemesters = computed(() => {
  if (!filterData.academic_year_id) return props.semesters;
  return props.semesters.filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id));
});

const modalFilteredMajorDegreeLevels = computed(() => {
    if (!filterData.faculty_id) return props.majorDegreeLevels;
    return props.majorDegreeLevels.filter(m => Number(m.faculty_id) === Number(filterData.faculty_id));
});

const handleYearChange = () => {
    filterData.semester_id = null;
    handleFilter();
};

const handleFacultyChange = () => {
    filterData.major_degree_level_id = null;
    handleFilter();
};

const handleTableChange = (pagination, filters, sorter) => {
  sortData.sort_field = sorter.field;
  sortData.sort_order = sorter.order;
  handleFilter();
};

const handleFilter = () => {
  router.get(route('evaluation.forms.index'), { ...filterData, ...sortData }, {
    preserveState: true,
    replace: true
  });
};

const resetFilters = () => {
  filterData.academic_year_id = null;
  filterData.generations_id = null;
  filterData.semester_id = null;
  filterData.year_level = null;
  filterData.faculty_id = null;
  filterData.major_degree_level_id = null;
  filterData.study_shift_id = null;
  handleFilter();
};

const columns = computed(() => [
  { title: t('id'), dataIndex: 'id', key: 'id', width: 60, sorter: true },
  { title: t('evaluationforms'), dataIndex: 'title', key: 'title', sorter: true },
  { title: 'ប្រភេទអ្នកវាយតម្លៃ (Type)', key: 'evaluator_type', align: 'center' },
  { title: t('teachers'), key: 'teachers' },
  { title: t('academic_year'), key: 'academic_year' },
  { title: t('generation_gen'), key: 'generations', align: 'center' },
  { title: t('semester'), key: 'semester' },
  { title: t('year_level'), key: 'year_level' },
  { title: t('major_degree'), key: 'major' },
  { title: t('study_shift'), key: 'study_shift' },
  { title: t('settings_info'), key: 'settings_info' },
  { title: t('expiry_info'), key: 'expiry_info' },
  { title: t('question_count'), dataIndex: 'criteria_count', key: 'criteria_count', align: 'center' },
  { title: t('evaluated_students_count'), key: 'evaluations_count', align: 'center', sorter: true },
  { title: t('limit_responses'), key: 'limit_info', dataIndex: 'response_limit', align: 'center', sorter: true },
  { title: t('status'), key: 'is_active', dataIndex: 'is_active', align: 'center' },
  { title: t('action'), key: 'action', align: 'center' },
]);

const handleExport = (format) => {
  window.open(route('evaluation.forms.export', { ...filterData, format }), '_blank');
};

const copyLink = (record) => {
  // Using Base64 encoded ID as requested for "sharing link"
  const encodedId = btoa(record.id.toString());
  const url = window.location.origin + '/evaluation/f/' + encodedId;
  
  navigator.clipboard.writeText(url);
  message.success(t('copied_link_success'));
};

const copyManagementLink = (record) => {
  const encodedId = btoa(record.id.toString());
  const url = window.location.origin + '/evaluation/f/' + encodedId;
  
  navigator.clipboard.writeText(url);
  message.success('បានចម្លងតំណភ្ជាប់វាយតម្លៃសម្រាប់ថ្នាក់ដឹកនាំ');
};

const deleteForm = (id) => {
  router.delete(route('evaluation.forms.destroy', id), {
    onSuccess: () => message.success(t('msg_deleted'))
  });
};

const toggleStatus = (record) => {
  router.patch(route('evaluation.forms.toggle-status', record.id), {}, {
    preserveScroll: true,
    onSuccess: () => message.success(t('msg_status_updated'))
  });
};

const notifyingId = ref(null);
const notifyStudents = (record) => {
  notifyingId.value = record.id;
  router.post(route('evaluation.forms.notify', record.id), {}, {
    preserveScroll: true,
    onSuccess: (page) => {
      notifyingId.value = null;
      const flash = page.props?.flash || {};
      if (flash.success) message.success(flash.success);
      if (flash.error) message.error(flash.error);
    },
    onError: () => {
      notifyingId.value = null;
      message.error(t('operation_error_msg') || 'Operation failed');
    }
  });
};

const formatDate = (date) => {
  return dayjs(date).format('DD-MM-YYYY HH:mm');
};

const isExpired = (date) => {
  if (!date) return false;
  return dayjs().isAfter(dayjs(date));
};

const getScoreHexColor = (score) => {
  const s = parseFloat(score);
  if (s >= 4) return '#52c41a'; // Green
  if (s >= 3) return '#1890ff'; // Blue
  if (s >= 2) return '#faad14'; // Orange/Yellow
  return '#f5222d'; // Red
};

const selectedAcademicYearName = computed(() => {
  const item = props.academicYears?.find(y => Number(y.id) === Number(filterData.academic_year_id));
  return item ? item.name : '';
});

const selectedSemesterName = computed(() => {
  const item = props.semesters?.find(s => Number(s.id) === Number(filterData.semester_id));
  return item ? item.name : '';
});

const selectedFacultyName = computed(() => {
  const item = props.faculties?.find(f => Number(f.id) === Number(filterData.faculty_id));
  return item ? item.name : '';
});

const handlePrint = () => {
  window.print();
};

// ── Delete all forms by academic year ──
const deleteByYearLoading = ref(false);

const handleDeleteByYear = () => {
  if (!filterData.academic_year_id) {
    message.warning(t('select_academic_year_to_delete'));
    return;
  }
  router.delete(route('evaluation.forms.delete-by-year', filterData.academic_year_id), {
    onStart: () => { deleteByYearLoading.value = true; },
    onFinish: () => { deleteByYearLoading.value = false; },
    onSuccess: () => { message.success(t('msg_deleted')); },
    onError: () => { message.error(t('operation_error_msg')); },
  });
};
</script>







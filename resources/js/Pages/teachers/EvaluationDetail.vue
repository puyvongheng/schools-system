<script setup>
import { reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import dayjs from 'dayjs'

import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import TeacherEvaluationCard from '@/Pages/Educational/Evaluation/components/TeacherEvaluationCard.vue'
import {
  SmileTwoTone,
  MessageTwoTone,
  CalendarOutlined,
  ArrowLeftOutlined,
  ReloadOutlined,
  UserOutlined,
  SolutionOutlined,
  PieChartOutlined,
  BarChartOutlined,
  RocketOutlined,
  MessageOutlined,
  LikeOutlined,
  DislikeOutlined,
  IdcardOutlined,
  SafetyCertificateOutlined,
  TeamOutlined,
  FilePdfOutlined,
  FileExcelOutlined,
  TrophyOutlined,
  CheckCircleFilled,
  BulbOutlined,
  InfoCircleFilled
} from '@ant-design/icons-vue'

import { usePermission } from '@/Pages/Permissions/usePermission'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token } = useToken()
const { hasPermission } = usePermission()
const { t } = useI18n()

const props = defineProps({
  teacher: Object,
  evaluations: Array,
  pagination: Object,
  criteriaBreakdown: Array,
  classBreakdown: Array,
  subjectBreakdown: Array,
  scoreSummary: Object,
  academicYears: Array,
  semesters: Array,
  filters: Object,
  historyWithRanking: Array,
  multiplication: Object,
  evaluationData: {
    type: Object,
    default: () => ({
      has_evaluations: false,
      groups: [],
      strengths: [],
      improvements: [],
      total_responses: 0
    })
  }
})

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null
})

// COMPUTED
const totalAvg = computed(() => {
  if (!props.scoreSummary) return '0.00'
  return props.scoreSummary.combined_avg.toFixed(2)
})

const getScoreColor = score => {
  if (score >= 4.5) return '#10b981'
  if (score >= 4.0) return '#3b82f6'
  if (score >= 3.0) return '#f59e0b'
  return '#ef4444'
}

const getScoreGrade = (score) => {
    const val = parseFloat(score);
    if (val < 3.0) return { label: 'ខ្សោយ', color: 'error' };
    if (val < 3.6) return { label: 'មធ្យម', color: 'warning' };
    if (val < 4.2) return { label: 'ល្អបង្គួរ', color: 'processing' };
    if (val < 4.9) return { label: 'ល្អ', color: 'success' };
    return { label: 'ល្អណាស់', color: 'success' };
};

const getProgressColor = (score) => {
    const val = parseFloat(score);
    if (val < 3.0) return '#ff4d4f'; // Red
    if (val < 3.6) return '#faad14'; // Amber
    if (val < 4.2) return '#1890ff'; // Blue
    if (val < 4.9) return '#52c41a'; // Green
    return '#13c2c2'; // Teal
};

const studentCriteria = computed(() => Object.values(props.criteriaBreakdown || []).filter(item => item.evaluator_type === 'student'))
const managementCriteria = computed(() => Object.values(props.criteriaBreakdown || []).filter(item => item.evaluator_type === 'management'))

const hasGoodPoints = computed(() => props.evaluations.some(e => e.good_points))
const hasImprovements = computed(() => props.evaluations.some(e => e.improvements))

// HANDLERS
const handleFilter = () => {
  router.get(route('dashboard.teachers.evaluation'), filterData, {
    preserveState: true,
    replace: true
  })
}

const resetFilters = () => {
  filterData.academic_year_id = null
  filterData.semester_id = null
  handleFilter()
}

const formatDate = date => {
  return dayjs(date).format('DD MMM YYYY')
}

const filteredSemesters = computed(() => {
  if (!filterData.academic_year_id) return []
  return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id))
})

const onYearChange = () => {
  filterData.semester_id = null
  handleFilter()
}

const getExportUrl = (format) => {
  let url = route('evaluation.reports.teacher.export', props.teacher.id) + '?format=' + format;
  if (filterData.academic_year_id) url += '&academic_year_id=' + filterData.academic_year_id;
  if (filterData.semester_id) url += '&semester_id=' + filterData.semester_id;
  return url;
}

const scrollToElement = (id) => {
  const el = document.getElementById(id);
  if (el) el.scrollIntoView({ behavior: 'smooth' });
}
</script>

<template>
  <CollaborationOverlay page-key="evaluation-teacher-analysis" />
    <PageHeader :title="`${t('detailed_analysis') || 'ការវិភាគលម្អិត'}៖ ${teacher.name}`" >
        <template #extra>
              <a-space>
                <PdfExporter 
                  :pdf-url="getExportUrl('pdf')" 
                  :show-drawer="true" 
                />
                
                <PdfExporter 
                  :pdf-url="getExportUrl('xlsx')" 
                  :show-drawer="false" 
                />

                <PdfExporter 
                  :pdf-url="route('evaluation.reports.teacher.summaryPdf', { teacher: teacher.id, ...filterData })" 
                  :show-drawer="true"
                >
                  <template #button-label>
                   {{ 'សង្ខេប PDF' }}
                  </template>
                </PdfExporter>

                <PdfExporter 
                  :pdf-url="route('evaluation.reports.teacher.summaryWord', { teacher: teacher.id, ...filterData })" 
                  :show-drawer="false"
                  export-type="word"
                >
                  <template #button-label>
                    {{ 'សង្ខេប Word' }}
                  </template>
                </PdfExporter>
              </a-space>

              <a-button type="primary" @click="router.get(route('evaluation.reports.teacherChart', teacher.id), filterData)">
                <template #icon><BarChartOutlined /></template>
                {{ t('view_chart') || 'មើលតារាងក្រាហ្វិក (View Chart)' }}
              </a-button>
            </template>
    </PageHeader>

    <!-- Filters -->
    <a-form layout="vertical">
      <a-row :gutter="[24, 24]" align="bottom">
        <a-col :xs="24" :sm="12" :md="10">
          <a-form-item :label="t('academic_year')">
            <a-select
              v-model:value="filterData.academic_year_id"
              class="w-full"
              allow-clear
              @change="onYearChange"
              :placeholder="t('select_year_placeholder') || 'Select Year'"
            >
              <template #prefix><CalendarOutlined class="opacity-50" /></template>
              <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                {{ y.name  }}
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>

        <a-col :xs="24" :sm="12" :md="10">
          <a-form-item :label="t('semester')">
            <a-select
              v-model:value="filterData.semester_id"
              class="w-full"
              allow-clear
              @change="handleFilter"
              :placeholder="t('select_semester_placeholder') || 'Select Semester'"
              :disabled="!filterData.academic_year_id"
            >
              <template #prefix><SolutionOutlined class="opacity-50" /></template>
              <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id"> {{ s.name }}</a-select-option>
            </a-select>
          </a-form-item>
        </a-col>

        <a-col :xs="24" :md="4">
          <a-form-item :label="t('reset')">
            <a-button block @click="resetFilters">
              <template #icon><ReloadOutlined /></template>
              {{ t('reset') || 'Reset' }}
            </a-button>
          </a-form-item>
        </a-col>
      </a-row>
    </a-form>

    <br>

    <a-row :gutter="[24, 24]">
      <!-- Left Profile Column -->
      <a-col :xs="24" :lg="8">
        <TeacherEvaluationCard
          :teacher="teacher"
          :scoreSummary="scoreSummary"
          :multiplication="multiplication"
          @subject-click="scrollToElement('subjects-section')"
          @class-click="scrollToElement('classes-section')"
        />
      </a-col>
     
      <!-- Right Analysis Column -->
      <a-col :xs="24" :lg="16">
        <a-space direction="vertical" :size="24" class="w-full">
          
          <!-- Evaluation Results & Recommendations (លទ្ធផលវាយតម្លៃ & អនុសាសន៍) -->
          <a-card :bordered="false" class="!rounded-3xl shadow-sm">
            <template #title>
              <span class="font-bold text-slate-800 dark:text-slate-100 text-lg">{{ t('eval_results_recommendations') || 'លទ្ធផលវាយតម្លៃ & អនុសាសន៍' }}</span>
            </template>
            <div v-if="evaluationData && evaluationData.has_evaluations">
              <a-row :gutter="[24, 24]">
                <!-- Left Panel: Group Averages -->
                <a-col :xs="24" :lg="13">
                  <div class="space-y-4">
                    <div v-for="group in evaluationData.groups" :key="group.group_id" class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-xl border border-slate-100 dark:border-slate-700 shadow-2xs">
                      <div class="flex justify-between items-center mb-2">
                        <span class="font-semibold text-xs text-slate-850 dark:text-slate-200">{{ group.name }}</span>
                        <div class="flex items-center gap-2">
                          <a-tag :color="getScoreGrade(group.average_score).color" class="!text-[10px] rounded border-0">
                            {{ getScoreGrade(group.average_score).label }}
                          </a-tag>
                          <span class="font-bold text-xs text-slate-900 dark:text-slate-100">{{ parseFloat(group.average_score).toFixed(2) }} / 5.00</span>
                        </div>
                      </div>
                      <a-progress 
                        :percent="parseFloat(group.average_score) * 20" 
                        :show-info="false" 
                        :stroke-color="getProgressColor(group.average_score)"
                        status="active"
                        size="small"
                      />
                    </div>
                  </div>
                </a-col>

                <!-- Right Panel: Smart Recommendations -->
                <a-col :xs="24" :lg="11">
                  <div class="space-y-4">
                    <!-- Strengths (ចំណុចខ្លាំង) -->
                    <a-card :bordered="false" class="shadow-sm rounded-2xl border-l-4 border-emerald-500" style="background: rgba(16, 185, 129, 0.04)">
                      <div class="flex items-center mb-3">
                        <LikeOutlined class="text-emerald-600 text-lg mr-2" />
                        <h4 class="text-xs font-bold text-emerald-850 dark:text-emerald-300 m-0">{{ t('strengths_label') || 'ចំណុចខ្លាំង' }}</h4>
                      </div>
                      <div class="space-y-2">
                        <div v-for="(item, idx) in evaluationData.strengths" :key="idx" class="flex items-start text-xs text-emerald-950 dark:text-emerald-200 leading-relaxed">
                          <CheckCircleFilled class="text-emerald-500 mr-2 mt-0.5 shrink-0" />
                          <span>{{ item.feedback }}</span>
                        </div>
                        <div v-if="!evaluationData.strengths || !evaluationData.strengths.length" class="text-xs text-slate-500 italic">
                          {{ t('no_high_scores_yet') || 'មិនមានចំណុចលេចធ្លោពិន្ទុខ្ពស់ នៅឡើយទេ។' }}
                        </div>
                      </div>
                    </a-card>

                    <!-- Areas for Improvement (ចំណុចត្រូវកែលម្អ) -->
                    <a-card :bordered="false" class="shadow-sm rounded-2xl border-l-4 border-amber-500" style="background: rgba(245, 158, 11, 0.04)">
                      <div class="flex items-center mb-3">
                        <BulbOutlined class="text-amber-600 text-lg mr-2" />
                        <h4 class="text-xs font-bold text-amber-850 dark:text-amber-300 m-0">{{ t('improvements_title') || 'ចំណុចត្រូវកែលម្អ' }}</h4>
                      </div>
                      <div class="space-y-2">
                        <div v-for="(item, idx) in evaluationData.improvements" :key="idx" class="flex items-start text-xs text-amber-955 dark:text-amber-200 leading-relaxed">
                          <InfoCircleFilled class="text-amber-500 mr-2 mt-0.5 shrink-0" />
                          <span>{{ item.feedback }}</span>
                        </div>
                        <div v-if="!evaluationData.improvements || !evaluationData.improvements.length" class="text-xs text-slate-500 italic">
                          {{ t('no_improvements_needed') || 'គ្រូបង្រៀនទទួលបានពិន្ទុខ្ពស់គ្រប់ផ្នែកទាំងអស់!' }}
                        </div>
                      </div>
                    </a-card>
                  </div>
                </a-col>
              </a-row>
            </div>
            <div v-else>
              <a-empty :description="t('no_evaluation_results_yet') || 'មិនទាន់មានលទ្ធផលវាយតម្លៃសម្រាប់គ្រូបង្រៀននេះនៅឡើយទេ'" />
            </div>
          </a-card>

          <!-- Criteria Breakdown -->
          <a-row :gutter="[24, 24]">
            <!-- Student Questions -->
            <a-col :xs="24" :md="12">
              <a-typography-title :level="5" class="!mb-6 text-emerald-600 dark:text-emerald-500">{{ t('student_criteria') || 'លក្ខណៈវិនិច្ឆ័យនិស្សិត' }}</a-typography-title>
              <div class="space-y-6">
                <div v-for="item in studentCriteria" :key="item.id" class="relative">
                  <div class="flex items-start justify-between mb-2">
                    <div class="flex gap-3">
                      <a-typography-text>
                        <a-avatar
                          shape="square"
                          size="small"
                        >
                          {{ item.code }}
                        </a-avatar>
                        {{ item.question }}
                      </a-typography-text>
                    </div>
                    <div class="text-right shrink-0 ml-2">
                      <div class="text-base font-black" :style="{ color: getScoreColor(item.avg_score) }">
                        {{ parseFloat(item.avg_score).toFixed(2) }}
                      </div>
                      {{ item.response_count }}
                    </div>
                  </div>
                  <a-progress
                    :percent="item.avg_score * 20"
                    size="small"
                    :stroke-color="getScoreColor(item.avg_score)"
                    :show-info="false"
                    stroke-width="6"
                  />
                </div>
                <a-empty v-if="!studentCriteria.length" description="គ្មានទិន្នន័យ (No Data)" />
              </div>
            </a-col>

            <!-- Management Questions -->
            <a-col :xs="24" :md="12">
              <a-typography-title :level="5" class="!mb-6 text-amber-600 dark:text-amber-500">{{ t('management_criteria') || 'លក្ខណៈវិនិច្ឆ័យថ្នាក់ដឹកនាំ' }}</a-typography-title>
              <div class="space-y-6">
                <div v-for="item in managementCriteria" :key="item.id" class="relative">
                  <div class="flex items-start justify-between mb-2">
                    <div class="flex gap-3">
                      <a-typography-text>
                        <a-avatar
                          shape="square"
                          size="small"
                        >
                          {{ item.code }}
                        </a-avatar>
                        {{ item.question }}
                      </a-typography-text>
                    </div>
                    <div class="text-right shrink-0 ml-2">
                      <div class="text-base font-black" :style="{ color: getScoreColor(item.avg_score) }">
                        {{ parseFloat(item.avg_score).toFixed(2) }}
                      </div>
                      {{ item.response_count }} 
                    </div>
                  </div>
                  <a-progress
                    :percent="item.avg_score * 20"
                    size="small"
                    :stroke-color="getScoreColor(item.avg_score)"
                    :show-info="false"
                    stroke-width="6"
                  />
                </div>
                <a-empty v-if="!managementCriteria.length" description="គ្មានទិន្នន័យ (No Data)" />
              </div>
            </a-col>
          </a-row>

          <!-- Subject Performance Grid -->
          <a-typography-title id="subjects-section" :level="5" class="!mb-6 text-emerald-600 dark:text-emerald-500">
            {{ t('results_by_subject') || 'លទ្ធផលតាមមុខវិជ្ជា' }}
          </a-typography-title>

          <a-empty
              v-if="!subjectBreakdown?.length"
              description="មិនមានទិន្នន័យ"
          />

          <a-row v-else :gutter="[20, 20]">
              <a-col
                  v-for="sub in subjectBreakdown"
                  :key="sub.subject_id"
                  :xs="24"
                  :md="12"
              >
                  <a-card size="small">
                      <div class="flex justify-between items-start mb-4">
                          <div>
                              <a-typography-title :level="5" class="!mb-0">
                                  {{ sub.subject_name }}
                              </a-typography-title>
                              <a-tag color="cyan">
                                  {{ sub.subject_code }}
                              </a-tag>
                          </div>
                          <a-space direction="vertical" size="small" align="end">
                              <a-statistic
                                  :value="parseFloat(sub.avg_score).toFixed(2)"
                                  :value-style="{
                                      color: getScoreColor(sub.avg_score),
                                      fontSize: '22px',
                                      fontWeight: 800
                                  }"
                              />
                              <a-tag color="blue">
                                  {{ sub.response_count }} / {{ sub.limit || 0 }} {{ t('teachers_count_suffix') || 'នាក់' }}
                              </a-tag>
                          </a-space>
                      </div>

                      <a-progress
                          :percent="sub.avg_score * 20"
                          :stroke-color="getScoreColor(sub.avg_score)"
                          :show-info="false"
                          stroke-width="8"
                      />

                      <div class="mt-3 flex justify-between">
                          <a-typography-text type="secondary">
                              {{ t('avg_score') || 'ពិន្ទុមធ្យម' }}
                          </a-typography-text>
                          <a-tag
                              :color="
                                  sub.avg_score >= 4.5
                                      ? 'success'
                                      : sub.avg_score >= 3.5
                                      ? 'processing'
                                      : sub.avg_score >= 2.5
                                      ? 'warning'
                                      : 'error'
                              "
                          >
                              {{
                                  sub.avg_score >= 4.5
                                      ? 'ល្អណាស់'
                                      : sub.avg_score >= 3.5
                                      ? 'ល្អ'
                                      : sub.avg_score >= 2.5
                                      ? 'មធ្យម'
                                      : 'ខ្សោយ'
                              }}
                          </a-tag>
                      </div>
                  </a-card>
              </a-col>
          </a-row>

          <!-- Class Performance Grid -->
          <a-typography-title id="classes-section" :level="5" class="!mb-6 text-emerald-600 dark:text-emerald-500">
            {{ t('results_by_class') || 'លទ្ធផលតាមថ្នាក់នីមួយៗ' }}
          </a-typography-title>

          <a-empty
              v-if="!classBreakdown?.length"
              description="មិនមានទិន្នន័យ"
          />

          <a-row v-else :gutter="[20, 20]">
              <a-col
                  v-for="cls in classBreakdown"
                  :key="cls.form_id"
                  :xs="24"
                  :md="12"
              >
                  <a-card size="small">
                      <div class="flex justify-between items-start mb-4">
                          <div>
                              <a-typography-title :level="5" class="!mb-0">
                                  {{ cls.major_name }}
                              </a-typography-title>
                              <a-typography-text type="secondary">
                                  Year {{ cls.year_level }} • Semester {{ cls.semester_name }}
                              </a-typography-text>
                          </div>
                          <a-space direction="vertical" size="small" align="end">
                              <a-statistic
                                  :value="parseFloat(cls.avg_score).toFixed(2)"
                                  :value-style="{
                                      color: getScoreColor(cls.avg_score),
                                      fontSize: '22px',
                                      fontWeight: 800
                                  }"
                              />
                              <a-tag color="blue">
                                  {{ cls.response_count }} / {{ cls.limit || 0 }} {{ t('teachers_count_suffix') || 'នាក់' }}
                              </a-tag>
                          </a-space>
                      </div>

                      <a-progress
                          :percent="cls.avg_score * 20"
                          :stroke-color="getScoreColor(cls.avg_score)"
                          :show-info="false"
                          stroke-width="8"
                      />
                  </a-card>
              </a-col>
          </a-row>

          <!-- Qualitative Feedback Tabs -->
          <a-tabs default-active-key="1" type="card">
            <a-tab-pane key="1">
              <template #tab>
                <a-space>
                  <LikeOutlined />
                  <span>{{ t('good_points_title') || 'ចំណុចល្អ' }}</span>
                </a-space>
              </template>
              <div class="space-y-4 py-4">
                <template v-for="evalItem in evaluations" :key="evalItem.id">
                  <div v-if="evalItem.good_points" class="p-6 relative bg-green-50 dark:bg-emerald-900/20 border border-green-100 dark:border-emerald-800">
                    <div class="flex justify-between items-center mb-3">
                      <a-tag color="success" class="rounded-full text-[9px] font-black uppercase">
                        {{ evalItem.form?.academic_year?.name }} • S{{ evalItem.form?.semester?.name }}
                      </a-tag>
                      <a-typography-text type="secondary" class="text-[10px] italic">{{ formatDate(evalItem.created_at) }}</a-typography-text>
                    </div>
                    <p class="m-0 text-sm leading-relaxed">{{ evalItem.good_points }}</p>
                  </div>
                </template>
                <a-empty v-if="!hasGoodPoints" :description="t('no_positive_feedback_yet') || 'មិនទាន់មានមតិយោបល់ល្អៗនៅឡើយទេ'" />
              </div>
            </a-tab-pane>

            <a-tab-pane key="2">
              <template #tab>
                <a-space>
                  <DislikeOutlined />
                  <span>{{ t('improvements_title') || 'ចំណុចត្រូវកែលម្អ' }}</span>
                </a-space>
              </template>
              <div class="space-y-4 py-4">
                <template v-for="evalItem in evaluations" :key="evalItem.id">
                  <div v-if="evalItem.improvements" class="p-6 relative bg-amber-50 dark:bg-amber-900/20 border border-amber-100 dark:border-amber-800">
                    <div class="flex justify-between items-center mb-3">
                      <a-tag color="warning" class="rounded-full text-[9px] font-black uppercase">
                        {{ evalItem.form?.academic_year?.name }} • S{{ evalItem.form?.semester?.name }}
                      </a-tag>
                      <a-typography-text type="secondary" class="text-[10px] italic">{{ formatDate(evalItem.created_at) }}</a-typography-text>
                    </div>
                    <p class="m-0 text-sm leading-relaxed">{{ evalItem.improvements }}</p>
                  </div>
                </template>
                <a-empty v-if="!hasImprovements" :description="t('no_improvement_suggestions_yet') || 'មិនទាន់មានអនុសាសន៍កែលម្អនៅឡើយទេ'" />
              </div>
            </a-tab-pane>
          </a-tabs>

          <!-- Ranking History Table -->
          <a-card :bordered="false" class="!rounded-2xl shadow-sm">
            <template #title>
              <div class="flex items-center gap-2">
                <TrophyOutlined class="text-yellow-500" />
                <span>Complete Ranking History</span>
              </div>
            </template>

            <a-table
              :columns="[
                { title: 'Academic Year', dataIndex: 'academic_year', key: 'academic_year' },
                { title: 'Semester', dataIndex: 'semester', key: 'semester' },
                { title: 'Score', dataIndex: 'avg_score', key: 'avg_score', align: 'center' },
                { title: 'Rank', dataIndex: 'rank', key: 'rank', align: 'center' },
                { title: 'Total Teachers', dataIndex: 'total_teachers', key: 'total_teachers', align: 'center' }
              ]"
              :data-source="historyWithRanking"
              :pagination="false"
              size="small"
              :bordered="false"
              row-key="rank"
            >
              <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'avg_score'">
                  <a-tag :color="getScoreColor(record.avg_score)" class="font-bold">
                    {{ record.avg_score }}/5
                  </a-tag>
                </template>
                <template v-else-if="column.key === 'rank'">
                  <div class="flex items-center justify-center gap-2">
                    <span v-if="record.rank <= 3" class="text-lg">
                      {{ record.rank === 1 ? '🥇' : record.rank === 2 ? '🥈' : '🥉' }}
                    </span>
                    <span class="font-bold">#{{ record.rank }}</span>
                  </div>
                </template>
              </template>
            </a-table>
          </a-card>

        </a-space>
      </a-col>

    </a-row>
</template>
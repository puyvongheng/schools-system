<script setup>
import { reactive, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Deferred } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'

import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import PrintReportLayout from './components/PrintReportLayout.vue'



import {
  TrophyOutlined,
  CrownOutlined,
  WarningOutlined,
  EyeOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  FilePdfOutlined,
  ReloadOutlined,
  ArrowLeftOutlined,
  CalendarOutlined,
  SolutionOutlined,
  BankOutlined,
  SafetyCertificateOutlined,
  RocketOutlined,
  TeamOutlined,
  PrinterOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  rankedTeachers: Array,
  academicYears: Array,
  semesters: Array,
  faculties: Array,
  filters: Object
})

const topTeachers = computed(() => {
  return props.rankedTeachers ? props.rankedTeachers.slice(0, 3) : []
})

const bottomTeachers = computed(() => {
  return props.rankedTeachers ? props.rankedTeachers.slice().reverse().slice(0, 3) : []
})

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
  faculty_id: props.filters.faculty_id ? parseInt(props.filters.faculty_id) : null
})

const handleFilter = () => {
  router.get(route('evaluation.reports.rankings'), filterData, {
    preserveState: true,
    replace: true
  })
}

const handleExport = format => {
  window.open(route('evaluation.reports.exportRanking', { ...filterData, format }), '_blank')
}

const printPage = () => {
  window.print()
}

const resetFilters = () => {
  filterData.academic_year_id = null
  filterData.semester_id = null
  filterData.faculty_id = null
  handleFilter()
}

const getScoreColor = score => {
  if (score >= 4.5) return '#10b981'
  if (score >= 4.0) return '#3b82f6'
  if (score >= 3.0) return '#f59e0b'
  return '#ef4444'
}

const filteredSemesters = computed(() => {
  if (!filterData.academic_year_id) return []
  return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id))
})

const selectedFacultyName = computed(() => {
  const f = (props.faculties || []).find(x => x.id === filterData.faculty_id)
  return f ? f.name : ''
})

const selectedAcademicYearName = computed(() => {
  const y = (props.academicYears || []).find(x => x.id === filterData.academic_year_id)
  return y ? y.name : ''
})

const selectedSemesterName = computed(() => {
  const s = (props.semesters || []).find(x => x.id === filterData.semester_id)
  return s ? t('semester_num', { num: s.name }) : ''
})

const onYearChange = () => {
  filterData.semester_id = null
  handleFilter()
}

const columns = computed(() => [
  { title: 'ល.រ', key: 'index', width: 60, align: 'center' },
  { title: 'ឈ្មោះគ្រូបង្រៀន', key: 'teacher', width: 250 },
  { title: 'មុខវិជ្ជា', dataIndex: 'subject', key: 'subject', width: 300 },
  { title: 'ជំនាន់ទី', dataIndex: 'generation', key: 'generation', align: 'center', width: 100 },
  { title: 'ឆ្នាំទី', dataIndex: 'year_level', key: 'year_level', align: 'center', width: 80 },
  { title: 'ពេលសិក្សា', dataIndex: 'study_shift', key: 'study_shift', align: 'center', width: 120 },
  { title: 'ចំនួននិសិ្សតវាយតម្លៃ', dataIndex: 'student_response_count', key: 'student_response_count', align: 'center', width: 150 },
  { title: 'ចំនួននិសិ្សតសរុប', dataIndex: 'student_limit', key: 'student_limit', align: 'center', width: 150 },
  { 
    title: 'ពិន្ទុទទួលបាន', 
    children: [
      { title: 'និស្សិត', key: 'student_avg', dataIndex: 'student_avg', align: 'center', width: 120 },
      { title: 'ថ្នាក់ដឹកនាំ', key: 'management_avg', dataIndex: 'management_avg', align: 'center', width: 120 },
      { title: 'មធ្យមរួម', key: 'avg_score', dataIndex: 'avg_score', align: 'center', width: 120, customCell: () => ({ style: { backgroundColor: '#f1f5f9', fontWeight: 'bold' } }) }
    ]
  },
  { title: 'និទ្ទេស', dataIndex: 'grade', key: 'grade', align: 'center', width: 120 },
  { title: 'ចំណាត់ថ្នាក់', dataIndex: 'rank', key: 'rank', align: 'center', width: 100, customCell: () => ({ style: { fontWeight: 'bold' } }) }
])
</script>

<template>
  <CollaborationOverlay page-key="evaluation-teacher-ranking" class="no-print" />


    <!-- PRINT-ONLY HEADER -->
    <div class="print-header text-center w-full mb-6">
      <h2 class="text-xl font-bold m-0" >
        {{ selectedFacultyName 
             ? t('faculty_report_title', { faculty: selectedFacultyName }) 
             : t('university_report_title') }}

      </h2>
      
      <div class="text-sm font-medium text-slate-500 mt-2" v-if="selectedAcademicYearName || selectedSemesterName">
        {{ selectedAcademicYearName ? t('academic_year_prefix', { year: selectedAcademicYearName }) : '' }}
        {{ selectedSemesterName ? ` | ${selectedSemesterName}` : '' }}
      </div>
    </div>

    <!-- Header -->
    <PageHeader class="no-print"
      :title="t('teacher_rankings_title')"
    >
  

      <template #extra>
        
        <a-space>
          <PdfExporter 
            :pdf-url="route('evaluation.reports.exportRanking', { ...filterData, format: 'xlsx' })" 
            :show-drawer="false"
          >
            <template #button-label>Export Excel</template>
          </PdfExporter>

          <PdfExporter 
            :pdf-url="route('evaluation.reports.exportRanking', { ...filterData, format: 'pdf' })" 
            :show-drawer="true"
          >
            <template #button-label>Export PDF</template>
          </PdfExporter>
        </a-space>
      </template>
    </PageHeader>

    <Deferred data="rankedTeachers">
      <template #fallback>
        <div class="p-8 space-y-4">
          <a-skeleton active :paragraph="{ rows: 8 }" />
        </div>
      </template>
      <div>
    <!-- Filters -->
      <a-row :gutter="[24, 24]" align="bottom"  class="no-print">
        <a-col :xs="24" :sm="12" :md="7">
          <a-space direction="vertical" class="w-full" size="small">
            <a-typography-text type="secondary" class="text-xs">{{ t('academic_year') }}</a-typography-text>
            <a-select
              v-model:value="filterData.academic_year_id"
              class="w-full"
              allow-clear
              @change="onYearChange"
              :placeholder="t('select_year_placeholder')"
            >
              <template #prefix><CalendarOutlined class="opacity-50" /></template>
              <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                {{ y.name }} {{ y.generations ? `(Gen ${y.generations})` : '' }}
              </a-select-option>
            </a-select>
          </a-space>
        </a-col>

        <a-col :xs="24" :sm="12" :md="6">
          <a-space direction="vertical" class="w-full" size="small">
            <a-typography-text type="secondary" class="text-xs">{{ t('semester') }}</a-typography-text>
            <a-select
              v-model:value="filterData.semester_id"
              class="w-full"
              allow-clear
              @change="handleFilter"
              :placeholder="t('select_semester_placeholder')"
              :disabled="!filterData.academic_year_id"
            >
              <template #prefix><SolutionOutlined class="opacity-50" /></template>
              <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">{{ t('semester_num', { num: s.name }) }}</a-select-option>
            </a-select>
          </a-space>
        </a-col>

        <a-col :xs="24" :sm="12" :md="7">
          <a-space direction="vertical" class="w-full" size="small">
            <a-typography-text type="secondary" class="text-xs">{{ t('faculty') }}</a-typography-text>
            <a-select
              v-model:value="filterData.faculty_id"
              class="w-full"
              allow-clear
              @change="handleFilter"
              :placeholder="t('select_faculty_placeholder')"
            >
              <template #prefix><BankOutlined class="opacity-50" /></template>
              <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">{{ f.name }}</a-select-option>
            </a-select>
          </a-space>
        </a-col>

        <a-col :xs="24" :md="4">
          <a-button block @click="resetFilters">
            <template #icon><ReloadOutlined /></template>
            {{ t('reset') }}
          </a-button>
        </a-col>
      </a-row>


    <a-row :gutter="[24, 24]" class="mt-4">
      <!-- FULL WIDTH TABLE -->
      <a-col :span="24" >
          <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->

  

  
            <a-table
              :columns="columns"
              :data-source="rankedTeachers"
              row-key="id"
              :pagination="{ pageSize: 20 }"
              size="small"
              bordered
              :scroll="{ x: 'max-content' }"
              class="no-print"
            >
              <template #bodyCell="{ column, record, index }">
                <template v-if="column.key === 'index'">
                  <a-typography-text type="secondary">{{ index + 1 }}</a-typography-text>
                </template>

                <template v-if="column.key === 'teacher'">
                  <div class="flex items-center gap-2 cursor-pointer hover:bg-slate-50 p-1 rounded transition-colors" @click="router.get(route('evaluation.reports.teacher', record.teacher_id))">
                    <AvatarTable :avatar="record.avatar" :name="record.name" :size="32" />
                    <a-typography-text strong>{{ record.name }}</a-typography-text>
                  </div>
                </template>

                <template v-if="column.key === 'avg_score'">
                  <a-tooltip placement="top">
                    <template #title>
                      <div class="text-xs leading-relaxed">
                        <div class="font-bold mb-1">រូបមន្ត (Formula):</div>
                        <div v-if="record.student_avg > 0 && record.management_avg > 0">
                          (និស្សិត×3 + ថ្នាក់ដឹកនាំ×5) ÷ 8<br/>
                          = ({{ record.student_avg.toFixed(2) }}×3 + {{ record.management_avg.toFixed(2) }}×5) ÷ 8<br/>
                          = ({{ (record.student_avg*3).toFixed(2) }} + {{ (record.management_avg*5).toFixed(2) }}) ÷ 8<br/>
                          = {{ record.avg_score.toFixed(2) }}
                        </div>
                        <div v-else-if="record.student_avg > 0">
                          មានតែពិន្ទុនិស្សិត = {{ record.student_avg.toFixed(2) }}
                        </div>
                        <div v-else-if="record.management_avg > 0">
                          មានតែពិន្ទុថ្នាក់ដឹកនាំ = {{ record.management_avg.toFixed(2) }}
                        </div>
                      </div>
                    </template>
                    <div class="text-center cursor-help">
                      <a-typography-text strong :style="{ color: getScoreColor(record.avg_score) }">
                        {{ record.avg_score.toFixed(2) }}
                      </a-typography-text>
                      <div v-if="record.student_avg > 0 && record.management_avg > 0" class="text-[9px] text-slate-400">
                        (×3+×5)÷8
                      </div>
                    </div>
                  </a-tooltip>
                </template>

                <template v-if="column.key === 'student_avg'">
                  <a-tooltip :title="record.student_avg > 0 ? `និស្សិត × 3 = ${(record.student_avg * 3).toFixed(2)}` : 'មិនមានទិន្នន័យ'">
                    <div class="text-center cursor-help">
                      <div class="font-semibold">{{ record.student_avg > 0 ? record.student_avg.toFixed(2) : '—' }}</div>
                      <div v-if="record.student_avg > 0" class="text-[10px] text-blue-400 font-bold">×3 = {{ (record.student_avg * 3).toFixed(2) }}</div>
                    </div>
                  </a-tooltip>
                </template>

                <template v-if="column.key === 'management_avg'">
                  <a-tooltip :title="record.management_avg > 0 ? `ថ្នាក់ដឹកនាំ × 5 = ${(record.management_avg * 5).toFixed(2)}` : 'មិនមានទិន្នន័យ'">
                    <div class="text-center cursor-help">
                      <div class="font-semibold">{{ record.management_avg > 0 ? record.management_avg.toFixed(2) : '—' }}</div>
                      <div v-if="record.management_avg > 0" class="text-[10px] text-purple-400 font-bold">×5 = {{ (record.management_avg * 5).toFixed(2) }}</div>
                    </div>
                  </a-tooltip>
                </template>

                <template v-if="column.key === 'grade'">
                  <a-tag :color="getScoreColor(record.avg_score) === '#10b981' ? 'success' : 'processing'" class="!m-0">
                    {{ record.grade }}
                  </a-tag>
                </template>

              </template>
            </a-table>

      </a-col>
    </a-row>
      </div>
    </Deferred>



      <PrintReportLayout
    :title="selectedFacultyName 
             ? t('faculty_report_title', { faculty: selectedFacultyName }) 
             : t('university_report_title')"
    :sub-title="[
      selectedAcademicYearName ? t('academic_year_prefix', { year: selectedAcademicYearName }) : '',
      selectedSemesterName ? `${selectedSemesterName}` : ''
    ].filter(Boolean).join(' | ')"
    :faculty-name="selectedFacultyName"
  >
              </PrintReportLayout>


</template>

<style scoped>
:deep(.ant-card) {
  border-radius: 24px;
}

.champion-card {
  text-align: center;
  position: relative;
  overflow: hidden;
  border-radius: 32px;
  border: none;
  background: rgba(255, 255, 255, 0.8);
}

.champion-card.gold {
  padding: 2rem 0;
  border-top: 4px solid #f59e0b;
}

.champion-card.silver {
  border-top: 4px solid #94a3b8;
}

.champion-card.bronze {
  border-top: 4px solid #d97706;
}

.rank-badge {
  position: absolute;
  top: 1rem;
  left: 1rem;
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 900;
  background: #f1f5f9;
  color: #64748b;
  box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
}

.rank-badge.gold-bg {
  background: #f59e0b;
  color: white;
  width: 3rem;
  height: 3rem;
  font-size: 1.2rem;
  top: 0;
  left: 0;
  border-radius: 0 0 24px 0;
}

.avatar-wrapper {
  padding: 8px;
  border-radius: 50%;
  background: white;
  box-shadow: 0 10px 20px rgba(0,0,0,0.05);
  display: inline-block;
}

.avatar-wrapper.larger {
  padding: 12px;
  background: linear-gradient(135deg, #f59e0b, #fbbf24);
}

.score-text {
  font-size: 2.5rem;
  font-weight: 900;
  line-height: 1;
  margin-bottom: 0.5rem;
}

.text-gold { color: #f59e0b; }
.text-silver { color: #64748b; }
.text-bronze { color: #d97706; }

.premium-tag {
  background: #fef3c7 !important;
  color: #92400e !important;
  border: none !important;
  padding: 4px 12px !important;
  font-weight: 800 !important;
  text-transform: uppercase;
}

.bg-error-light {
  background: #fef2f2;
}

.text-error {
  color: #ef4444;
}

.border-error-border {
  border-color: #fee2e2;
}

:deep(.ant-table-thead > tr > th) {
  background: transparent !important;
  font-size: 11px;
  text-transform: uppercase;
  color: #94a3b8;
}

.performer-item {
  transition: transform 0.2s ease;
}

.performer-item:hover {
  transform: translateX(4px);
}

.dark .champion-card {
  background: rgba(255, 255, 255, 0.05);
}

.dark .avatar-wrapper {
  background: #1e293b;
}

.dark .rank-badge {
  background: #334155;
  color: #94a3b8;
}

.dark .bg-error-light {
  background: rgba(239, 68, 68, 0.05);
}

.dark .border-error-border {
  border-color: rgba(239, 68, 68, 0.1);
}

</style>

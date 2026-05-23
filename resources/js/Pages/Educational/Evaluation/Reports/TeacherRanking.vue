<script setup>
import { reactive, computed } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'

import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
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

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  rankedTeachers: Array,
  topTeachers: Array,
  bottomTeachers: Array,
  academicYears: Array,
  semesters: Array,
  faculties: Array,
  filters: Object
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
  { title: t('rank_label'), key: 'rank', width: 100, align: 'center' },
  { title: t('cat_teacher'), key: 'teacher' },
  { title: t('evaluations_count'), dataIndex: 'response_count', key: 'response_count', align: 'center', width: 150 },
  { title: t('average_label'), key: 'avg_score', align: 'center', width: 180 },
  { title: t('grade_label'), dataIndex: 'grade', key: 'grade', align: 'center', width: 120 },
  { title: t('actions'), key: 'action', align: 'center', width: 120 }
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
        
          <a-dropdown>
            <a-button type="primary">
              <template #icon><DownloadOutlined /></template>
              {{ t('export') }}
            </a-button>
            <template #overlay>
              <a-menu>
                <a-menu-item @click="handleExport('xlsx')">
                  <FileExcelOutlined /> Excel (.xlsx)
                </a-menu-item>
                <a-menu-item @click="handleExport('csv')">
                  <FileTextOutlined /> CSV (.csv)
                </a-menu-item>
                <a-menu-item @click="handleExport('pdf')">
                  <FilePdfOutlined /> PDF (.pdf)
                </a-menu-item>
              </a-menu>
            </template>
          </a-dropdown>
      </template>
    </PageHeader>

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
      <!-- LEFT COLUMN: Champions & Bottom Performers -->
      <a-col :xs="24" :lg="8">
        <a-space direction="vertical" class="w-full" :size="24">
          <!-- Top 3 Champions -->
          <div class="champions-container w-full">

            <div class="flex items-center gap-3 mb-6 px-2">
              <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
              <a-typography-title :level="4" class="m-0  ">{{ t('champions_title') }}</a-typography-title>
            </div>

            <a-row :gutter="[16, 16]">
              <!-- 1st Place -->
              <a-col :span="24">
                <a-card class="champion-card gold w-full" hoverable :body-style="{ padding: '16px' }">
                  <div class="rank-badge gold-bg"><CrownOutlined /> 1</div>
                  <div class="flex items-center gap-4">
                    <div class="avatar-wrapper mb-2">
                      <AvatarTable :avatar="topTeachers[0]?.avatar" :first-name="topTeachers[0]?.name" :size="64" />
                    </div>
                    <div class="flex flex-col items-start min-w-0">
                      <a-typography-title :level="5" class="m-0 truncate w-full">{{ topTeachers[0]?.name || 'N/A' }}</a-typography-title>
                      <div class="score-text text-gold !text-2xl my-1">{{ topTeachers[0]?.avg_score?.toFixed(2) || '0.00' }}</div>
                      <a-space>
                        <a-tag color="warning" class="premium-tag">{{ topTeachers[0]?.grade }}</a-tag>
                        <a-button type="primary" size="small" shape="circle" v-if="topTeachers[0]" @click="router.get(route('evaluation.reports.teacher', topTeachers[0].id))">
                          <template #icon><EyeOutlined /></template>
                        </a-button>
                      </a-space>
                    </div>
                  </div>
                </a-card>
              </a-col>

              <!-- 2nd Place -->
              <a-col :xs="24" :sm="12">
                <a-card class="champion-card silver w-full h-full text-center" hoverable :body-style="{ padding: '12px' }">
                  <div class="rank-badge !top-0 !left-0 !rounded-br-2xl !rounded-tl-2xl !w-6 !h-6 !text-xs !leading-6">2</div>
                  <div class="flex flex-col items-center gap-2">
                    <div class="avatar-wrapper !p-1">
                      <AvatarTable :avatar="topTeachers[1]?.avatar" :first-name="topTeachers[1]?.name" :size="48" />
                    </div>
                    <a-typography-text strong class="truncate w-full text-xs" :title="topTeachers[1]?.name">{{ topTeachers[1]?.name || 'N/A' }}</a-typography-text>
                    <div class="font-black text-silver text-lg leading-none">{{ topTeachers[1]?.avg_score?.toFixed(2) || '0.00' }}</div>
                    <a-tag color="processing" class="!m-0 text-[10px]">{{ topTeachers[1]?.grade }}</a-tag>
                    <a-button type="text" shape="circle" size="small" v-if="topTeachers[1]" @click="router.get(route('evaluation.reports.teacher', topTeachers[1].id))">
                      <template #icon><EyeOutlined /></template>
                    </a-button>
                  </div>
                </a-card>
              </a-col>

              <!-- 3rd Place -->
              <a-col :xs="24" :sm="12">
                <a-card class="champion-card bronze w-full h-full text-center" hoverable :body-style="{ padding: '12px' }">
                  <div class="rank-badge !top-0 !left-0 !rounded-br-2xl !rounded-tl-2xl !w-6 !h-6 !text-xs !leading-6">3</div>
                  <div class="flex flex-col items-center gap-2">
                    <div class="avatar-wrapper !p-1">
                      <AvatarTable :avatar="topTeachers[2]?.avatar" :first-name="topTeachers[2]?.name" :size="48" />
                    </div>
                    <a-typography-text strong class="truncate w-full text-xs" :title="topTeachers[2]?.name">{{ topTeachers[2]?.name || 'N/A' }}</a-typography-text>
                    <div class="font-black text-bronze text-lg leading-none">{{ topTeachers[2]?.avg_score?.toFixed(2) || '0.00' }}</div>
                    <a-tag color="warning" class="!m-0 text-[10px]">{{ topTeachers[2]?.grade }}</a-tag>
                    <a-button type="text" shape="circle" size="small" v-if="topTeachers[2]" @click="router.get(route('evaluation.reports.teacher', topTeachers[2].id))">
                      <template #icon><EyeOutlined /></template>
                    </a-button>
                  </div>
                </a-card>
              </a-col>
            </a-row>
          </div>

          <!-- Bottom Performers -->
          <a-card v-if="bottomTeachers.length > 0" :bordered="false" class="w-full h-full shadow-sm !rounded-3xl">
            <template #title>
              <a-space>
                <WarningOutlined class="text-error" />
                <span>{{ t('needs_dev_title') }}</span>
              </a-space>
            </template>
            
            <a-space direction="vertical" class="w-full" :size="16">
              <div v-for="teacher in bottomTeachers" :key="teacher.id" class="performer-item">
                <div class="flex items-center gap-4 p-4 rounded-2xl bg-error-light border border-error-border">
                  <AvatarTable :avatar="teacher.avatar" :first-name="teacher.name" :size="48" />
                  <div class="flex-1 min-w-0">
                    <div class="font-bold truncate text-sm">{{ teacher.name }}</div>
                    <div class="text-error font-black">{{ teacher.avg_score.toFixed(2) }}</div>
                  </div>
                  <a-button type="text" shape="circle" @click="router.get(route('evaluation.reports.teacher', teacher.id))">
                    <template #icon><EyeOutlined /></template>
                  </a-button>
                </div>
              </div>
            </a-space>
          </a-card>
        </a-space>
      </a-col>

      <!-- RIGHT COLUMN: Full Leaderboard Table -->
      <a-col :xs="24" :lg="16" class="no-print">
          <a-card class="!rounded-3xl shadow-sm border-0 h-full" title="បញ្ជីចំណាត់ថ្នាក់គ្រូបង្រៀន (Full Leaderboard)">
            <a-table
              :columns="columns"
              :data-source="rankedTeachers"
              row-key="id"
              :pagination="{ pageSize: 15 }"
              size="middle"
              :scroll="{ x: 'max-content' }"
              class="no-print"
            >
              <template #bodyCell="{ column, record, index }">
                <template v-if="column.key === 'rank'">
                  <a-typography-text strong type="secondary">#{{ index + 1 }}</a-typography-text>
                </template>

                <template v-if="column.key === 'teacher'">
                  <a-space>
                    <AvatarTable :avatar="record.avatar" :name="record.name" :size="32" />
                    <a-typography-text strong>{{ record.name }}</a-typography-text>
                  </a-space>
                </template>

                <template v-if="column.key === 'avg_score'">
                  <a-space direction="vertical" :size="0" class="w-full">
                    <div class="flex justify-between items-center mb-1">
                      <a-typography-text strong :style="{ color: getScoreColor(record.avg_score) }">
                        {{ record.avg_score.toFixed(2) }}
                      </a-typography-text>
                      <a-typography-text type="secondary" class="text-[10px]">/ 5.00</a-typography-text>
                    </div>
                    <a-progress
                      :percent="record.avg_score * 20"
                      size="small"
                      :stroke-color="getScoreColor(record.avg_score)"
                    />
                  </a-space>
                </template>

                <template v-if="column.key === 'grade'">
                  <a-tag :color="getScoreColor(record.avg_score) === '#10b981' ? 'success' : 'processing'">
                    {{ record.grade }}
                  </a-tag>
                </template>

                <template v-if="column.key === 'action'">
                  
                  <BtnView @click="router.get(route('evaluation.reports.teacher', record.id))" />
                </template>
              </template>
            </a-table>
          </a-card>
      </a-col>
    </a-row>


  <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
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
  
    <!-- 1. Champions Section -->
    <div class="print-section mb-8">
      <h3 class="section-title mb-4">I. {{ t('champions_title') }}</h3>
      <table class="print-table w-full">
        <thead>
          <tr>
            <th style="width: 100px;">{{ t('rank_label') }}</th>
            <th>{{ t('cat_teacher') }}</th>
            <th style="width: 150px;">{{ t('average_label') }}</th>
            <th style="width: 150px;">{{ t('grade_label') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(teacher, index) in topTeachers.slice(0, 3)" :key="teacher.id">
            <td class="text-center font-bold">{{ t('rank_num_prefix', { num: index + 1 }) }}</td>
            <td class="font-bold">{{ teacher.name }}</td>
            <td class="text-center font-bold" style="color: #d97706;">{{ teacher.avg_score?.toFixed(2) }} / 5.00</td>
            <td class="text-center"><span class="print-badge gold-badge">{{ teacher.grade }}</span></td>
          </tr>
          <tr v-if="topTeachers.length === 0">
            <td colspan="4" class="text-center text-slate-400 py-4">{{ t('no_data') }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- 2. Needs Development Section -->
    <div class="print-section mb-12" v-if="bottomTeachers.length > 0">
      <h3 class="section-title mb-4">II. {{ t('needs_dev_title') }}</h3>
      <table class="print-table w-full">
        <thead>
          <tr>
            <th style="width: 100px;">{{ t('no_abbr') }}</th>
            <th>{{ t('cat_teacher') }}</th>
            <th style="width: 150px;">{{ t('average_label') }}</th>
            <th style="width: 150px;">{{ t('grade_label') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(teacher, index) in bottomTeachers" :key="teacher.id">
            <td class="text-center">{{ index + 1 }}</td>
            <td>{{ teacher.name }}</td>
            <td class="text-center font-bold text-red-600">{{ teacher.avg_score?.toFixed(2) }} / 5.00</td>
            <td class="text-center"><span class="print-badge red-badge">{{ teacher.grade }}</span></td>
          </tr>
        </tbody>
      </table>
    </div>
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

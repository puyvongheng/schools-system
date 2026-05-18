<script setup>
import { reactive, computed } from 'vue'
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
  return s ? `ឆមាសទី ${s.name}` : ''
})

const onYearChange = () => {
  filterData.semester_id = null
  handleFilter()
}

const columns = [
  { title: 'ចំណាត់ថ្នាក់', key: 'rank', width: 100, align: 'center' },
  { title: 'គ្រូបង្រៀន', key: 'teacher' },
  { title: 'មតិវាយតម្លៃ', dataIndex: 'response_count', key: 'response_count', align: 'center', width: 150 },
  { title: 'មធ្យមភាគ', key: 'avg_score', align: 'center', width: 180 },
  { title: 'និទ្ទេស', dataIndex: 'grade', key: 'grade', align: 'center', width: 120 },
  { title: 'សកម្មភាព', key: 'action', align: 'center', width: 120 }
]
</script>

<template>
  <CollaborationOverlay page-key="evaluation-teacher-ranking" class="no-print" />

  <a-space
    direction="vertical"
    :size="24"
    class="w-full"
  >

    <!-- PRINT-ONLY HEADER -->
    <div class="print-header text-center w-full mb-6">
      <h2 class="text-xl font-bold m-0" style="font-family: 'Khmer OS Muol Light', 'Inter', sans-serif; line-height: 1.8;">
        {{ selectedFacultyName 
             ? `របាយការណ៍វាយតម្លៃលទ្ធផលការបង្រៀនរបស់គ្រូប្រចាំមហាវិទ្យាល័យ ${selectedFacultyName}` 
             : 'របាយការណ៍វាយតម្លៃលទ្ធផលការបង្រៀនរបស់គ្រូប្រចាំសាកលវិទ្យាល័យ' }}
      </h2>
      <div class="text-sm font-medium text-slate-500 mt-2" v-if="selectedAcademicYearName || selectedSemesterName">
        {{ selectedAcademicYearName ? `ឆ្នាំសិក្សា៖ ${selectedAcademicYearName}` : '' }}
        {{ selectedSemesterName ? ` | ${selectedSemesterName}` : '' }}
      </div>
    </div>

    <!-- Header -->
    <PageHeader class="no-print"
      title="ចំណាត់ថ្នាក់គ្រូបង្រៀន (Teacher Performance Rankings)"
    >
  

      <template #extra>
        <a-space wrap class="no-print">
          <a-button type="default" @click="printPage">
            <template #icon><PrinterOutlined /></template>
            Print
          </a-button>

          <a-dropdown>
            <a-button type="primary">
              <template #icon><DownloadOutlined /></template>
              Export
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

          <a-button @click="router.visit(route('evaluation.reports.index'))">
            <template #icon><ArrowLeftOutlined /></template>
            Back
          </a-button>
        </a-space>
      </template>
    </PageHeader>

    <!-- Filters -->
      <a-row :gutter="[24, 24]" align="bottom"  class="no-print">
        <a-col :xs="24" :sm="12" :md="7">
          <a-space direction="vertical" class="w-full" size="small">
            <a-typography-text type="secondary" class="text-xs">ឆ្នាំសិក្សា (Academic Year)</a-typography-text>
            <a-select
              v-model:value="filterData.academic_year_id"
              class="w-full"
              allow-clear
              @change="onYearChange"
              placeholder="Select Year"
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
            <a-typography-text type="secondary" class="text-xs">ឆមាស (Semester)</a-typography-text>
            <a-select
              v-model:value="filterData.semester_id"
              class="w-full"
              allow-clear
              @change="handleFilter"
              placeholder="Select Semester"
              :disabled="!filterData.academic_year_id"
            >
              <template #prefix><SolutionOutlined class="opacity-50" /></template>
              <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">Semester {{ s.name }}</a-select-option>
            </a-select>
          </a-space>
        </a-col>

        <a-col :xs="24" :sm="12" :md="7">
          <a-space direction="vertical" class="w-full" size="small">
            <a-typography-text type="secondary" class="text-xs">មហាវិទ្យាល័យ (Faculty)</a-typography-text>
            <a-select
              v-model:value="filterData.faculty_id"
              class="w-full"
              allow-clear
              @change="handleFilter"
              placeholder="Select Faculty"
            >
              <template #prefix><BankOutlined class="opacity-50" /></template>
              <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">{{ f.name }}</a-select-option>
            </a-select>
          </a-space>
        </a-col>

        <a-col :xs="24" :md="4">
          <a-button block @click="resetFilters">
            <template #icon><ReloadOutlined /></template>
            Reset
          </a-button>
        </a-col>
      </a-row>

    <!-- Top 3 Champions -->
    <div class="champions-container">
      <div class="flex items-center gap-3 mb-8 px-2">
        <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
        <a-typography-title :level="4" class="m-0 uppercase tracking-wider">Institutional Champions</a-typography-title>
      </div>

      <a-row :gutter="[24, 24]" align="bottom">
        <!-- 2nd Place -->
        <a-col :xs="24" :md="8" class="order-2 md:order-1">
          <a-card class="champion-card silver" hoverable>
            <div class="rank-badge">2</div>
            <a-space direction="vertical" align="center" class="w-full" :size="16">
              <div class="avatar-wrapper">
                <AvatarTable :avatar="topTeachers[1]?.avatar" :first-name="topTeachers[1]?.name" :size="80" />
              </div>
              <div class="text-center">
                <a-typography-title :level="5" class="m-0 truncate max-w-[180px]">{{ topTeachers[1]?.name || 'N/A' }}</a-typography-title>
                <div class="score-text text-silver">{{ topTeachers[1]?.avg_score?.toFixed(2) || '0.00' }}</div>
                <a-tag color="processing">{{ topTeachers[1]?.grade }}</a-tag>
              </div>
              <Btn
                v-if="topTeachers[1]"
                @click="router.get(route('evaluation.reports.teacher', topTeachers[1].id))"
                :icon-name="EyeOutlined"
                text="Analysis"
                size="small"
              />
            </a-space>
          </a-card>
        </a-col>

        <!-- 1st Place -->
        <a-col :xs="24" :md="8" class="order-1 md:order-2">
          <a-card class="champion-card gold" hoverable>
            <div class="rank-badge gold-bg"><CrownOutlined /> 1</div>
            <a-space direction="vertical" align="center" class="w-full" :size="20">
              <div class="avatar-wrapper larger">
                <AvatarTable :avatar="topTeachers[0]?.avatar" :first-name="topTeachers[0]?.name" :size="110" />
              </div>
              <div class="text-center">
                <a-typography-title :level="4" class="m-0 truncate max-w-[220px]">{{ topTeachers[0]?.name || 'N/A' }}</a-typography-title>
                <div class="score-text text-gold">{{ topTeachers[0]?.avg_score?.toFixed(2) || '0.00' }}</div>
                <a-tag color="warning" class="premium-tag">{{ topTeachers[0]?.grade }}</a-tag>
              </div>
              <Btn
                v-if="topTeachers[0]"
                @click="router.get(route('evaluation.reports.teacher', topTeachers[0].id))"
                :icon-name="EyeOutlined"
                text="Detailed Analysis"
                gradient="primary"
              />
            </a-space>
          </a-card>
        </a-col>

        <!-- 3rd Place -->
        <a-col :xs="24" :md="8" class="order-3">
          <a-card class="champion-card bronze" hoverable>
            <div class="rank-badge">3</div>
            <a-space direction="vertical" align="center" class="w-full" :size="16">
              <div class="avatar-wrapper">
                <AvatarTable :avatar="topTeachers[2]?.avatar" :first-name="topTeachers[2]?.name" :size="80" />
              </div>
              <div class="text-center">
                <a-typography-title :level="5" class="m-0 truncate max-w-[180px]">{{ topTeachers[2]?.name || 'N/A' }}</a-typography-title>
                <div class="score-text text-bronze">{{ topTeachers[2]?.avg_score?.toFixed(2) || '0.00' }}</div>
                <a-tag color="warning">{{ topTeachers[2]?.grade }}</a-tag>
              </div>
              <Btn
                v-if="topTeachers[2]"
                @click="router.get(route('evaluation.reports.teacher', topTeachers[2].id))"
                :icon-name="EyeOutlined"
                text="Analysis"
                size="small"
              />
            </a-space>
          </a-card>
        </a-col>
      </a-row>
    </div>

    <a-row :gutter="[24, 24]">
      <!-- Bottom Performers -->
      <a-col :xs="24" :lg="8" v-if="bottomTeachers.length > 0">
        <a-card :bordered="false" class="h-full">
          <template #title>
            <a-space>
              <WarningOutlined class="text-error" />
              <span>Needs Development</span>
            </a-space>
          </template>
          
          <a-space direction="vertical" class="w-full" :size="16">
            <div v-for="t in bottomTeachers" :key="t.id" class="performer-item">
              <div class="flex items-center gap-4 p-4 rounded-2xl bg-error-light border border-error-border">
                <AvatarTable :avatar="t.avatar" :first-name="t.name" :size="48" />
                <div class="flex-1 min-w-0">
                  <div class="font-bold truncate text-sm">{{ t.name }}</div>
                  <div class="text-error font-black">{{ t.avg_score.toFixed(2) }}</div>
                </div>
                <a-button type="text" shape="circle" @click="router.get(route('evaluation.reports.teacher', t.id))">
                  <template #icon><EyeOutlined /></template>
                </a-button>
              </div>
            </div>
          </a-space>
        </a-card>
      </a-col>

      <!-- Full Leaderboard -->
      <a-col :xs="24" :lg="bottomTeachers.length > 0 ? 16 : 24" class="no-print">
        <a-card :bordered="false" title="តារាងចំណាត់ថ្នាក់រួម (Full Leaderboard)">
          <a-table
            :columns="columns"
            :data-source="rankedTeachers"
            row-key="id"
            :pagination="{ pageSize: 15 }"
            size="middle"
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
                    :show-info="false"
                  />
                </a-space>
              </template>

              <template v-if="column.key === 'grade'">
                <a-tag :color="getScoreColor(record.avg_score) === '#10b981' ? 'success' : 'processing'">
                  {{ record.grade }}
                </a-tag>
              </template>

              <template v-if="column.key === 'action'">
                <a-button type="link" size="small" @click="router.get(route('evaluation.reports.teacher', record.id))">
                  View
                </a-button>
              </template>
            </template>
          </a-table>
        </a-card>
      </a-col>
    </a-row>

  </a-space>

  <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
  <PrintReportLayout
    :title="selectedFacultyName 
             ? `របាយការណ៍វាយតម្លៃលទ្ធផលការបង្រៀនរបស់គ្រូប្រចាំមហាវិទ្យាល័យ ${selectedFacultyName}` 
             : 'របាយការណ៍វាយតម្លៃលទ្ធផលការបង្រៀនរបស់គ្រូប្រចាំសាកលវិទ្យាល័យ'"
    :sub-title="[
      selectedAcademicYearName ? `ឆ្នាំសិក្សា៖ ${selectedAcademicYearName}` : '',
      selectedSemesterName ? `ឆមាសទី៖ ${selectedSemesterName}` : ''
    ].filter(Boolean).join(' | ')"
    :faculty-name="selectedFacultyName"
  >
  
    <!-- 1. Champions Section -->
    <div class="print-section mb-8">
      <h3 class="section-title mb-4">I. គ្រូបង្រៀនឆ្នើមប្រចាំស្ថាប័ន (Institutional Champions)</h3>
      <table class="print-table w-full">
        <thead>
          <tr>
            <th style="width: 100px;">ចំណាត់ថ្នាក់</th>
            <th>ឈ្មោះគ្រូបង្រៀន</th>
            <th style="width: 150px;">ពិន្ទុមធ្យមភាគ</th>
            <th style="width: 150px;">និទ្ទេស</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(t, index) in topTeachers.slice(0, 3)" :key="t.id">
            <td class="text-center font-bold">លេខ {{ index + 1 }}</td>
            <td class="font-bold">{{ t.name }}</td>
            <td class="text-center font-bold" style="color: #d97706;">{{ t.avg_score?.toFixed(2) }} / 5.00</td>
            <td class="text-center"><span class="print-badge gold-badge">{{ t.grade }}</span></td>
          </tr>
          <tr v-if="topTeachers.length === 0">
            <td colspan="4" class="text-center text-slate-400 py-4">គ្មានទិន្នន័យ</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- 2. Needs Development Section -->
    <div class="print-section mb-12" v-if="bottomTeachers.length > 0">
      <h3 class="section-title mb-4">II. គ្រូបង្រៀនដែលត្រូវគាំទ្រ និងកែលម្អ (Needs Development)</h3>
      <table class="print-table w-full">
        <thead>
          <tr>
            <th style="width: 100px;">ល.រ</th>
            <th>ឈ្មោះគ្រូបង្រៀន</th>
            <th style="width: 150px;">ពិន្ទុមធ្យមភាគ</th>
            <th style="width: 150px;">និទ្ទេស</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(t, index) in bottomTeachers" :key="t.id">
            <td class="text-center">{{ index + 1 }}</td>
            <td>{{ t.name }}</td>
            <td class="text-center font-bold text-red-600">{{ t.avg_score?.toFixed(2) }} / 5.00</td>
            <td class="text-center"><span class="print-badge red-badge">{{ t.grade }}</span></td>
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
  backdrop-filter: blur(10px);
}

.champion-card.gold {
  padding: 2rem 0;
  box-shadow: 0 20px 40px rgba(245, 158, 11, 0.15);
  border-top: 4px solid #f59e0b;
}

.champion-card.silver {
  box-shadow: 0 10px 30px rgba(148, 163, 184, 0.1);
  border-top: 4px solid #94a3b8;
}

.champion-card.bronze {
  box-shadow: 0 10px 30px rgba(217, 119, 6, 0.1);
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

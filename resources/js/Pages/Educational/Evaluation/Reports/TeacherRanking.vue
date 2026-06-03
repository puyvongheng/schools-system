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
  departments: Array,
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
  faculty_id: props.filters.faculty_id ? parseInt(props.filters.faculty_id) : null,
  department_id: props.filters.department_id ? parseInt(props.filters.department_id) : null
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
  filterData.department_id = null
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

const onFacultyChange = () => {
  filterData.department_id = null
  handleFilter()
}

const filteredDepartments = computed(() => {
  if (!filterData.faculty_id) return (props.departments || [])
  return (props.departments || []).filter(d => Number(d.faculty_id) === Number(filterData.faculty_id))
})

const columns = computed(() => [
  { title: 'ល.រ', key: 'index',  align: 'center' },
  { title: t('avatar'), key: 'avatar', },

  { title: 'ឈ្មោះគ្រូបង្រៀន', key: 'teacher', },
  { title: 'មុខវិជ្ជា', dataIndex: 'subject', key: 'subject', width: 150 },
  { title: 'ជំនាន់ទី', dataIndex: 'generation', key: 'generation', align: 'center',},
  { title: 'ឆ្នាំទី', dataIndex: 'year_level', key: 'year_level', align: 'center',  },
  { title: 'ពេលសិក្សា', dataIndex: 'study_shift', key: 'study_shift', align: 'center', },
 
  { 
    title: 'ការចូលរួមរបស់និស្សិត', 
    children: [
      { title: 'សរុប', dataIndex: 'student_limit', key: 'student_limit', align: 'center', customHeaderCell: () => ({ style: { fontSize: '11px' , writingMode: 'vertical-rl', transform: 'rotate(180deg)',} }) },
      { title: 'បានចូលរួម', dataIndex: 'student_response_count', key: 'student_response_count', align: 'center', customHeaderCell: () => ({ style: { fontSize: '11px' , writingMode: 'vertical-rl', transform: 'rotate(180deg)',} }) },
      { title: ' (%)', key: 'student_percent', align: 'center', customHeaderCell: () => ({ style: { fontSize: '11px', color: '#10b981', writingMode: 'vertical-rl', transform: 'rotate(180deg)', } }) }
    ]
  },
  { 
    title: 'ការចូលរួមរបស់ថ្នាក់ដឹកនាំ', 
    children: [
      { title: 'សរុប', dataIndex: 'management_limit', key: 'management_limit', align: 'center',customHeaderCell: () => ({ style: { fontSize: '11px' , writingMode: 'vertical-rl', transform: 'rotate(180deg)',} }) },
      { title: 'បានចូលរួម', dataIndex: 'management_response_count', key: 'management_response_count', align: 'center', customHeaderCell: () => ({ style: { fontSize: '11px' , writingMode: 'vertical-rl', transform: 'rotate(180deg)',} }) },
      { title: ' (%)', key: 'management_percent', align: 'center', customHeaderCell: () => ({ style: { fontSize: '11px', color: '#10b981', writingMode: 'vertical-rl', transform: 'rotate(180deg)', } }) }
    ]
  },
  { title: 'ស្ថានភាពទិន្នន័យ', key: 'data_status', align: 'center'
    }
    ,
  { 
    title: 'ពិន្ទុទទួលបាន', 
     
    children: [
      { title: 'និស្សិត', key: 'student_avg', dataIndex: 'student_avg', align: 'center' },
      { title: 'ថ្នាក់ដឹកនាំ', key: 'management_avg', dataIndex: 'm,anagement_avg', align: 'center' },
      { title: 'មធ្យមរួម', key: 'avg_score', dataIndex: 'avg_score', align: 'center', customCell: () => ({ style: { fontWeight: 'bold' } }) }
    ]
  },
  { title: 'និទ្ទេស', dataIndex: 'grade', key: 'grade', align: 'center'},
  { title: 'ចំណាត់ថ្នាក់', dataIndex: 'rank', key: 'rank', align: 'center',    customHeaderCell: () => ({ style: { writingMode: 'vertical-rl', transform: 'rotate(180deg)', whiteSpace: 'nowrap', padding: '8px 4px', height: '100px', verticalAlign: 'bottom', fontSize: '12px' } })
 }
])

const summaryData = computed(() => {
  if (!props.rankedTeachers || props.rankedTeachers.length === 0) return null;
  let totalStudentLimit = 0;
  let totalStudentResponse = 0;
  let totalManagementLimit = 0;
  let totalManagementResponse = 0;
  let sumAvgScore = 0;
  
  props.rankedTeachers.forEach(item => {
    totalStudentLimit += Number(item.student_limit) || 0;
    totalStudentResponse += Number(item.student_response_count) || 0;
    totalManagementLimit += Number(item.management_limit) || 0;
    totalManagementResponse += Number(item.management_response_count) || 0;
    sumAvgScore += Number(item.avg_score) || 0;
  });

  const overallAvg = (sumAvgScore / props.rankedTeachers.length).toFixed(2);
  let overallGrade = '';
  if (overallAvg >= 4.5) overallGrade = 'A';
  else if (overallAvg >= 4.0) overallGrade = 'B';
  else if (overallAvg >= 3.0) overallGrade = 'C';
  else if (overallAvg >= 2.0) overallGrade = 'D';
  else overallGrade = 'E';

  return {
    totalTeachers: props.rankedTeachers.length,
    studentLimit: totalStudentLimit,
    studentResponse: totalStudentResponse,
    studentPercent: totalStudentLimit > 0 ? ((totalStudentResponse / totalStudentLimit) * 100).toFixed(1) + '%' : 'N/A',
    managementLimit: totalManagementLimit,
    managementResponse: totalManagementResponse,
    managementPercent: totalManagementLimit > 0 ? ((totalManagementResponse / totalManagementLimit) * 100).toFixed(1) + '%' : 'N/A',
    avgScore: overallAvg,
    grade: overallGrade
  }
})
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

        <a-col :xs="24" :sm="12" :md="5">
          <a-space direction="vertical" class="w-full" size="small">
            <a-typography-text type="secondary" class="text-xs">{{ t('faculty') }}</a-typography-text>
            <a-select
              v-model:value="filterData.faculty_id"
              class="w-full"
              allow-clear
              @change="onFacultyChange"
              :placeholder="t('select_faculty_placeholder')"
            >
              <template #prefix><BankOutlined class="opacity-50" /></template>
              <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">{{ f.name }}</a-select-option>
            </a-select>

            
          </a-space>
        </a-col>

        <a-col :xs="24" :sm="12" :md="5">
          <a-space direction="vertical" class="w-full" size="small">
            <a-typography-text type="secondary" class="text-xs">ដេប៉ាតេម៉ង់ (Department)</a-typography-text>
            <a-select
              v-model:value="filterData.department_id"
              class="w-full"
              allow-clear
              @change="handleFilter"
              placeholder="ជ្រើសរើសដេប៉ាតេម៉ង់"
              :disabled="!filterData.faculty_id"
            >
              <template #prefix><TeamOutlined class="opacity-50" /></template>
              <a-select-option v-for="d in filteredDepartments" :key="d.id" :value="d.id">{{ d.name }}</a-select-option>
            </a-select>
          </a-space>
        </a-col>

        <a-col :xs="24" :md="4">
          <a-button  @click="resetFilters" >
            <template #icon><ReloadOutlined /></template>
            {{ t('reset') }}
          </a-button>
        </a-col>
      </a-row>



      
    <Deferred data="rankedTeachers">
      <template #fallback>
        <div class="p-8 space-y-4">
          <a-skeleton active :paragraph="{ rows: 8 }" />
        </div>
      </template>


      <div>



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
            >



              <template #bodyCell="{ column, record, index }">
                <template v-if="column.key === 'index'">
                  <a-typography-text type="secondary">{{ index + 1 }}</a-typography-text>
                </template>
                  <template v-if="column.key === 'avatar'">
                    <AvatarTable :avatar="record.avatar" :name="record.name" :size="32" />
                </template>


                

                <template v-if="column.key === 'teacher'">
                  <div class="flex items-center gap-2 cursor-pointer  p-1 rounded transition-colors" @click="router.get(route('evaluation.reports.teacher', record.teacher_id))">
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
                    
                    </div>
                  </a-tooltip>
                </template>

                <template v-if="column.key === 'student_avg'">
                  <a-tooltip :title="record.student_avg > 0 ? `និស្សិត × 3 = ${(record.student_avg * 3).toFixed(2)}` : 'មិនមានទិន្នន័យ'">
                    <div class="text-center cursor-help">
                      <div class="font-semibold">{{ record.student_avg > 0 ? record.student_avg.toFixed(2) : '—' }}</div>
                    </div>
                  </a-tooltip>
                </template>

                <template v-if="column.key === 'management_avg'">
                  <a-tooltip :title="record.management_avg > 0 ? `ថ្នាក់ដឹកនាំ × 5 = ${(record.management_avg * 5).toFixed(2)}` : 'មិនមានទិន្នន័យ'">
                    <div class="text-center cursor-help">
                      <div class="font-semibold">{{ record.management_avg > 0 ? record.management_avg.toFixed(2) : '—' }}</div>
                    </div>
                  </a-tooltip>
                </template>

                <template v-if="column.key === 'student_percent'">
                  <div class="text-center font-medium" style="color: #10b981;">
                    {{ record.student_limit > 0 ? ((record.student_response_count / record.student_limit) * 100).toFixed(1) + '%' : 'N/A' }}
                  </div>
                </template>

                <template v-if="column.key === 'management_percent'">
                  <div class="text-center font-medium" style="color: #10b981;">
                    {{ record.management_limit > 0 ? ((record.management_response_count / record.management_limit) * 100).toFixed(1) + '%' : 'N/A' }}
                  </div>
                </template>

                <template v-if="column.key === 'grade'">
                  <a-tag :color="getScoreColor(record.avg_score) === '#10b981' ? 'success' : 'processing'" class="!m-0">
                    {{ record.grade }}
                  </a-tag>
                </template>

                <template v-if="column.key === 'data_status'">
                  <template v-if="record.student_limit > 0">
                    <a-tooltip :title="`ភាគរយចូលរួម: ${((record.student_response_count / record.student_limit) * 100).toFixed(1)}%`">
                      <a-tag :color="(record.student_response_count / record.student_limit) >= 0.5 ? 'success' : ((record.student_response_count / record.student_limit) >= 0.3 ? 'warning' : 'error')" class="!m-0">
                        {{ (record.student_response_count / record.student_limit) >= 0.5 ? 'គួរឲ្យទុកចិត្ត' : ((record.student_response_count / record.student_limit) >= 0.3 ? 'អាចប្រើបាន' : 'មិនគ្រប់គ្រាន់') }}
                      </a-tag>
                    </a-tooltip>
                  </template>
                  <template v-else>
                    <a-tag color="default" class="!m-0">N/A</a-tag>
                  </template>
                </template>

              </template>

              <template #summary>
                <a-table-summary fixed v-if="summaryData">
                  <a-table-summary-row >
                    <a-table-summary-cell :index="0" :col-span="6" class="text-right font-bold" style="padding-right: 16px;">
                      សរុប (គ្រូបង្រៀន: {{ summaryData.totalTeachers }} នាក់)
                    </a-table-summary-cell>
                    
                    <a-table-summary-cell :index="1" class="text-center font-bold">
                      {{ summaryData.studentLimit }}
                    </a-table-summary-cell>
                    <a-table-summary-cell :index="2" class="text-center font-bold">
                      {{ summaryData.studentResponse }}
                    </a-table-summary-cell>
                    <a-table-summary-cell :index="3" class="text-center font-bold" style="color: #10b981;">
                      {{ summaryData.studentPercent }}
                    </a-table-summary-cell>
                    
                    <a-table-summary-cell :index="4" class="text-center font-bold">
                      {{ summaryData.managementLimit }}
                    </a-table-summary-cell>
                    <a-table-summary-cell :index="5" class="text-center font-bold">
                      {{ summaryData.managementResponse }}
                    </a-table-summary-cell>
                    <a-table-summary-cell :index="6" class="text-center font-bold" style="color: #10b981;">
                      {{ summaryData.managementPercent }}
                    </a-table-summary-cell>

                    <a-table-summary-cell :index="7"></a-table-summary-cell>
                    <a-table-summary-cell :index="8"></a-table-summary-cell>
                    <a-table-summary-cell :index="9"></a-table-summary-cell>
                    
                    <a-table-summary-cell :index="10" class="text-center font-bold" style="color: #2563eb; font-size: 14px;">
                      {{ summaryData.avgScore }}
                    </a-table-summary-cell>
                    <a-table-summary-cell :index="11" class="text-center font-bold">
                      {{ summaryData.grade }}
                    </a-table-summary-cell>
                    <a-table-summary-cell :index="12"></a-table-summary-cell>
                  </a-table-summary-row>
                </a-table-summary>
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

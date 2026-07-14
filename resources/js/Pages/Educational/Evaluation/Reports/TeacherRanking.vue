<script setup>
import { reactive, computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Deferred } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import PrintReportLayout from './components/PrintReportLayout.vue'
import {ReloadOutlined, CalendarOutlined, SolutionOutlined, BankOutlined,TeamOutlined, BookOutlined, DownOutlined} from '@ant-design/icons-vue'
import axios from 'axios'
import { usePermission } from '@/Pages/Permissions/usePermission'
import Collapse from '@/Pages/components/Collapse.vue'
import BtnReset from '@/Pages/components/buttons/BtnReset.vue'

const { t } = useI18n()
const { hasPermission } = usePermission()
const props = defineProps({
  rankedTeachers: Array,
  academicYears: Array,
  semesters: Array,
  faculties: Array,
  departments: Array,
  filters: Object,
  multiplication: Object,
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
    studentPercent: ( ( (totalStudentResponse / totalStudentLimit) * 100)/ props.rankedTeachers.length ).toFixed(1) ,
    managementLimit: totalManagementLimit,
    managementResponse: totalManagementResponse,
    managementPercent: ((( totalManagementResponse / totalManagementLimit) * 100) / props.rankedTeachers.length).toFixed(1),
    avgScore: overallAvg,
    grade: overallGrade
  }
})

// Column visibility toggles
const showSubjectCol = ref(false)
const showStudentPercentCol = ref(true)
const showManagementPercentCol = ref(true)
const showDataStatusCol = ref(true)

const columns = computed(() => {
  const base = [
    { title: t('no_abbr') || 'ល.រ', key: 'index', align: 'center' },
    { title: t('avatar'), key: 'avatar' },
    { title: t('teacher') || 'ឈ្មោះគ្រូបង្រៀន', key: 'teacher' },
    { title: t('subject') || 'មុខវិជ្ជា', dataIndex: 'subject', key: 'subject', width: 150 },
    { title: t('generation_gen') || 'ជំនាន់ទី', dataIndex: 'generation', key: 'generation', align: 'center' },
    { title: t('year_level') || 'ឆ្នាំទី', dataIndex: 'year_level', key: 'year_level', align: 'center' },
    { title: t('study_shift') || 'ពេលសិក្សា', dataIndex: 'study_shift', key: 'study_shift', align: 'center' },
  ]

  if (showSubjectCol.value) {
    base.push({
      title: t('class_and_subject') || 'ថ្នាក់ & មុខវិជ្ជា',
      key: 'teacher_subjects',
      align: 'center',
      width: 130
    })
  }

  base.push(
    {
      title: t('student_participation') || 'ការចូលរួមរបស់និស្សិត',
      children: [
        { title: t('total') || 'សរុប', dataIndex: 'student_limit', key: 'student_limit', align: 'center' },
        { title: t('participated') || 'បានចូលរួម', dataIndex: 'student_response_count', key: 'student_response_count', align: 'center' },
        ...(showStudentPercentCol.value ? [{ title: '%', key: 'student_percent', align: 'center' }] : [])
      ]
    },
    {
      title: t('management_participation') || 'ការចូលរួមរបស់ថ្នាក់ដឹកនាំ',
      children: [
        { title: t('total') || 'សរុប', dataIndex: 'management_limit', key: 'management_limit', align: 'center' },
        { title: t('participated') || 'បានចូលរួម', dataIndex: 'management_response_count', key: 'management_response_count', align: 'center' },
        ...(showManagementPercentCol.value ? [{ title: '%', key: 'management_percent', align: 'center' }] : [])
      ]
    },
    ...(showDataStatusCol.value ? [{ title: t('data_status') || 'ស្ថានភាពទិន្នន័យ', key: 'data_status', align: 'center' }] : []),
    {
      title: t('points_earned') || 'ពិន្ទុទទួលបាន',
      children: [
        { title: t('student') || 'និស្សិត', key: 'student_avg', dataIndex: 'student_avg', align: 'center' },
        { title: t('management') || 'ថ្នាក់ដឹកនាំ', key: 'management_avg', dataIndex: 'management_avg', align: 'center' },
        { title: t('overall_average') || 'មធ្យមរួម', key: 'avg_score', dataIndex: 'avg_score', align: 'center' }
      ]
    },
    { title: t('grade_label') || 'និទ្ទេស', dataIndex: 'grade', key: 'grade', align: 'center' },
    { title: t('rank') || 'ចំណាត់ថ្នាក់', key: 'rank', dataIndex: 'rank', align: 'center' }
  )

  return base
})

const printColumns = computed(() =>
  columns.value.filter(col =>
    !['avatar', 'student_percent', 'management_percent', 'teacher_subjects'].includes(col.key)
  )
)

// Teacher subjects popover state (lazy load per teacher)
const teacherSubjectsCache = ref({})
const loadingTeacherSubjects = ref({})

const loadTeacherSubjects = async (teacherId) => {
  if (teacherSubjectsCache.value[teacherId]) return
  loadingTeacherSubjects.value[teacherId] = true
  try {
    const res = await axios.get(route('evaluation.teacher.subjects', { teacher: teacherId }), {
      params: {
        academic_year_id: filterData.academic_year_id,
        semester_id: filterData.semester_id
      }
    })
    teacherSubjectsCache.value[teacherId] = res.data
  } catch (e) {
    teacherSubjectsCache.value[teacherId] = []
  } finally {
    loadingTeacherSubjects.value[teacherId] = false
  }
}

const getDataStatus = (record) => {
  const studentLimit = record.student_limit || 0
  const studentCount = record.student_response_count || 0
  const studentPercent = studentLimit > 0 ? (studentCount / studentLimit) * 100 : 0

  const managementLimit = record.management_limit || 0
  const managementCount = record.management_response_count || 0
  const managementPercent = managementLimit > 0 ? (managementCount / managementLimit) * 100 : 0

  const isUsable = studentPercent >= 80 && managementPercent >= 80

  const parts = []
  if (studentPercent < 80) {
    parts.push(`និស្សិតចូលរួម < 80% (${studentPercent.toFixed(1)}%)`)
  }
  if (managementPercent < 80) {
    parts.push(`ថ្នាក់ដឹកនាំចូលរួម < 80% (${managementPercent.toFixed(1)}%)`)
  }

  return {
    isUsable,
    tooltip: parts.length > 0 ? parts.join(' និង ') : `ការចូលរួមគ្រប់គ្រាន់ (និស្សិត: ${studentPercent.toFixed(1)}%, ថ្នាក់ដឹកនាំ: ${managementPercent.toFixed(1)}%)`,
    label: isUsable ? (t('data_usable') || 'អាចប្រើបាន') : (t('data_insufficient') || 'មិនគ្រប់គ្រាន់')
  }
}

</script>

<style scoped>

  .vertical-text-wrapper {
    writing-mode: vertical-rl !important;
    transform: rotate(180deg) !important;

    white-space: nowrap !important;
    display: inline-block !important;
    margin: 0 auto !important;
    padding: 8px 0 !important;
    font-size: 12px !important;
  }
  :deep(.ant-table-thead > tr > th) {
    text-align: center !important;
    vertical-align: middle !important;
  }
</style>


<template>
  <CollaborationOverlay page-key="evaluation-teacher-ranking" class="no-print" />


 
    <!-- Header -->
    <PageHeader class="no-print"
      :title="t('teacher_rankings_title')"
    >
  

      <template #extra>
        
        <a-space v-if="hasPermission('evaluations.evaluationreports.export')">
          <PdfExporter 
            :pdf-url="route('evaluation.reports.exportRankingCombined', { ...filterData })" 
            :show-drawer="false"
          >
            <template #button-label>Export Combined XLS</template>
          </PdfExporter>

          <PdfExporter 
            :pdf-url="route('evaluation.reports.exportRanking', { ...filterData, format: 'xlsx' })" 
            :show-drawer="false"
          >
            <template #button-label>Export Excel</template>
          </PdfExporter>

          <PdfExporter 
            :pdf-url="route('evaluation.reports.exportRanking', { ...filterData, format: 'docx' })" 
            :show-drawer="false"
            export-type="word"
          >
            <template #button-label>Export Word</template>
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


    <a-form layout="vertical">
     

    <!-- Filters -->
      <a-row :gutter="[24, 24]" align="bottom"  class="no-print">
        <a-col :xs="24" :sm="12" :md="3">
         
            <a-form-item :label="t('academic_year')">

            <a-select
              v-model:value="filterData.academic_year_id"
              class="w-full"
              allow-clear
              @change="onYearChange"
              :placeholder="t('select_year_placeholder')"
            >
              <template #prefix><CalendarOutlined class="opacity-50" /></template>
              <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                {{ y.name }}
              </a-select-option>
            </a-select>
            </a-form-item>
        </a-col>

        <a-col :xs="24" :sm="12" :md="2">
        <a-form-item :label="t('semester')">
         
          <a-select
              v-model:value="filterData.semester_id"
              class="w-full"
              allow-clear
              @change="handleFilter"
              :placeholder="t('select_semester_placeholder')"
              :disabled="!filterData.academic_year_id"
            >
              <template #prefix><SolutionOutlined class="opacity-50" /></template>
              <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">{{  s.name  }}</a-select-option>
            </a-select>

            </a-form-item>
       
        </a-col>

        <a-col :xs="24" :sm="12" :md="7">
          <a-form-item :label="t('faculty')">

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
          </a-form-item>
            
        </a-col>

        <a-col :xs="24" :sm="12" :md="5">
          <a-form-item :label="t('department')">

            <a-select
              v-model:value="filterData.department_id"
              class="w-full"
              allow-clear
              @change="handleFilter"
              :placeholder="t('ph_select_department') || 'ជ្រើសរើសដេប៉ាតេម៉ង់'"
              :disabled="!filterData.faculty_id"
            >
              <template #prefix><TeamOutlined class="opacity-50" /></template>
              <a-select-option v-for="d in filteredDepartments" :key="d.id" :value="d.id">{{ d.name }}</a-select-option>
            </a-select>
            </a-form-item>
        </a-col>

        <a-col :xs="24" :md="4">
          <a-form-item :label="t('reset')">

    
          <BtnReset   @click="resetFilters"  /> 
          </a-form-item>
        </a-col>
      </a-row>

  </a-form>
  <Collapse :title="t('column_options')">
    <a-space size="middle" class="flex flex-wrap py-2 px-1">
      <a-checkbox v-model:checked="showSubjectCol">
        <a-space size="small">
          <BookOutlined />
          {{ t('teacher_taught_classes') || 'ថ្នាក់ & មុខវិជ្ជា (ដែលគ្រូបានបង្រៀន)' }}
        </a-space>
      </a-checkbox>
      <a-checkbox v-model:checked="showStudentPercentCol">
        <a-space size="small">
          <TeamOutlined />
          {{ t('student_participation') }}
        </a-space>
      </a-checkbox>
      <a-checkbox v-model:checked="showManagementPercentCol">
        <a-space size="small">
          <BankOutlined />
          {{ t('management_participation') }}
        </a-space>
      </a-checkbox>
      <a-checkbox v-model:checked="showDataStatusCol">
        <a-space size="small">
          <SolutionOutlined />
          {{ t('data_status') }}
        </a-space>
      </a-checkbox>
    </a-space>
  </Collapse>

      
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

            <template #headerCell="{ column }">
    <template v-if="column.slots?.customHeader === 'verticalHeader'">
      <span class="vertical-text-wrapper">{{ column.title }}</span>
    </template>
    <template v-else>
      {{ column.title }}
    </template>
  </template>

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
                      <a-typography-text strong :style="{ color: record.grade_color }">
                        {{ record.avg_score.toFixed(2) }}
                      </a-typography-text>
                
                    </div>
                  </a-tooltip>
                </template>


                          <template v-else-if="column.key === 'student_percent'">
                              <a-tooltip :title="record.student_avg > 0 ? `និស្សិត × 5 = ${(record.student_avg * 5).toFixed(2)}` : 'មិនមានទិន្នន័យ'">
                                      
                    
                                      <a-progress 
                                         
                                          type="dashboard" 
                                          :percent="Math.round((record.student_response_count / record.student_limit) *100 )" 
                                          :size="25" 
                                      >
                                
                                      </a-progress>
                                  
                              </a-tooltip>
                              
                          </template>
                          <template v-if="column.key === 'management_percent'">
                              <a-tooltip
                                :title="record.management_avg > 0 ? `ថ្នាក់ដឹកនាំ × 5 = ${(record.management_avg * 5).toFixed(2)}` : 'មិនមានទិន្នន័យ'">
                                <div class="flex flex-col items-center justify-center gap-1 cursor-help" style="min-height: 50px;">

                                  <a-progress  type="dashboard"
                                    :percent="Math.round((record.management_response_count / record.management_limit) * 100)"
                                    :size="25">
                                    
                                  </a-progress>
                                                      <!-- {{ record.student_limit > 0 ? ((record.student_response_count / record.student_limit) * 100).toFixed(1) + '%' : 'N/A' }}
                -->

                                  
                                </div>
                              </a-tooltip>
                            </template>
                            

                  <template v-if="column.key === 'student_avg'">

                    <a-tooltip :title="record.student_avg > 0 ? `និស្សិត × ${multiplication.student_multiplication} = ${(record.student_avg * multiplication.student_multiplication).toFixed(2)}` : 'មិនមានទិន្នន័យ'">
                     
                     
                      <div class="text-center cursor-help">
                        <div class="font-semibold">{{ record.student_avg > 0 ? record.student_avg.toFixed(2) : '—' }}</div>
                      </div>
                    </a-tooltip>
                  </template>

                <template v-if="column.key === 'management_avg'">
                  <a-tooltip :title="record.management_avg > 0 ? `ថ្នាក់ដឹកនាំ × ${multiplication.management_multiplication} = ${(record.management_avg * multiplication.management_multiplication).toFixed(2)}` : 'មិនមានទិន្នន័យ'">
                    <div class="text-center cursor-help">
                      <div class="font-semibold">{{ record.management_avg > 0 ? record.management_avg.toFixed(2) : '—' }}</div>
                    </div>
                  </a-tooltip>
                </template>

              

                <!-- Teacher Subjects Column -->
                <template v-if="column.key === 'teacher_subjects'">
                  <a-popover
                    trigger="click"
                    placement="left"
                    @open-change="(v) => v && loadTeacherSubjects(record.teacher_id)"
                  >
                    <template #title>
                      <a-space>
                        <BookOutlined />
                        <span>{{ record.name }}</span>
                      </a-space>
                    </template>
                    <template #content>
                      <div style="min-width:280px; max-height:300px; overflow-y:auto">
                        <a-spin v-if="loadingTeacherSubjects[record.teacher_id]" />
                        <a-empty
                          v-else-if="!teacherSubjectsCache[record.teacher_id]?.length"
                          :image="'simple'"
                          description="មិនមានទិន្នន័យ"
                          style="padding: 8px"
                        />
                        <a-list
                          v-else
                          :data-source="teacherSubjectsCache[record.teacher_id]"
                          size="small"
                          :split="true"
                        >
                          <template #renderItem="{ item }">
                            <a-list-item style="padding: 4px 0">
                              <a-space direction="vertical" :size="2">
                                <a-typography-text strong style="font-size:12px">{{ item.subject_name }}</a-typography-text>
                                <a-space wrap :size="4">
                                  <a-tag color="blue" style="font-size:10px;margin:0">{{ item.major_name }}</a-tag>
                                  <a-tag color="purple" style="font-size:10px;margin:0">ឆ្នាំទី {{ item.year_level }}</a-tag>
                                  <a-tag v-if="item.shift_name && item.shift_name !== 'N/A'" color="green" style="font-size:10px;margin:0">{{ item.shift_name }}</a-tag>
                                  <a-tag style="font-size:10px;margin:0">ឆមាស {{ item.semester_name }}</a-tag>
                                </a-space>
                              </a-space>
                            </a-list-item>
                          </template>
                        </a-list>
                      </div>
                    </template>
                    <a-button type="link" size="small" style="padding:0" @click.stop>
                      <a-badge
                        :count="teacherSubjectsCache[record.teacher_id]?.length ?? '?'"
                        :number-style="{ backgroundColor: '#1677ff', fontSize: '10px' }"
                      >
                        <a-tag style="cursor:pointer; margin:0">
                          <BookOutlined /> {{ teacherSubjectsCache[record.teacher_id] ? teacherSubjectsCache[record.teacher_id].length + ' ថ្នាក់' : 'មើល' }}
                        </a-tag>
                      </a-badge>
                    </a-button>
                  </a-popover>
                </template>

                <template v-if="column.key === 'grade'">
                  <a-tag :color="record.grade_color">
                    {{ record.grade }}
                  </a-tag>
                </template>

                <template v-if="column.key === 'data_status'">
                  <template v-if="record.student_limit > 0 || record.management_limit > 0">
                    <a-tooltip :title="getDataStatus(record).tooltip">
                      <a-tag :color="getDataStatus(record).isUsable ? 'success' : 'error'" class="!m-0 font-medium">
                        {{ getDataStatus(record).label }}
                      </a-tag>
                    </a-tooltip>
                  </template>
                  <template v-else>
                    <a-tag color="default" class="!m-0">N/A</a-tag>
                  </template>
                </template>

              </template>

              <!-- <template #summary>
                <a-table-summary fixed v-if="summaryData">
                  <a-table-summary-row >
                    <a-table-summary-cell :index="0" :col-span="7" class="text-right font-bold" style="padding-right: 16px;">
                      សរុប (គ្រូបង្រៀន: {{ summaryData.totalTeachers }} នាក់)
                    </a-table-summary-cell>
                    
                    <a-table-summary-cell :index="1" class="text-center font-bold">
                      {{ summaryData.studentLimit }}
                    </a-table-summary-cell>
                    <a-table-summary-cell :index="2" class="text-center font-bold">
                      {{ summaryData.studentResponse }}
                    </a-table-summary-cell>
                    <a-table-summary-cell :index="3" class="text-center font-bold" style="color: #10b981;">
                      {{ summaryData.studentPercent  }}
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
              </template> -->


            </a-table>

      </a-col>
    </a-row>
      </div>
                </Deferred>

          

      <PrintReportLayout
    :title="selectedFacultyName 
             ?  selectedFacultyName 
             : t('university_report_title')"
    :sub-title="[
      selectedAcademicYearName ? t('academic_year_prefix', { year: selectedAcademicYearName }) : '',
      selectedSemesterName ? `${selectedSemesterName}` : '' ].filter(Boolean).join(' | ')":faculty-name="selectedFacultyName" >




 


 <a-table
    :columns="printColumns"
    :data-source="rankedTeachers"
    row-key="id"
    bordered
    size="small"
    :pagination="false"
/>

  
              </PrintReportLayout>


</template>

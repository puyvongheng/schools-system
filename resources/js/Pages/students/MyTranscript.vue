<script setup>
import { ref, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { theme } from 'ant-design-vue'
import { router, Link } from '@inertiajs/vue3'
import dayjs from 'dayjs'

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

import {
  FilePdfOutlined,
  EyeOutlined,
  BookOutlined,
  CalendarOutlined,
  ExclamationCircleOutlined,
  HourglassOutlined,
  CheckCircleOutlined,
  LockOutlined,
  CheckOutlined,
  SafetyCertificateOutlined,
  UserOutlined,
  IdcardOutlined,
  BankOutlined,
  RocketOutlined,
  GlobalOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
  student: Object,
  academic_history: Array
})

const selectedMajor = ref(props.student.selected_major_id)

const handleMajorChange = (value) => {
  router.get(route('transcript.myTranscript'), { major_id: value }, { preserveState: true })
}

const downloadPdf = () => {
  window.open(route('educational.transcript.show.pdf', { id: props.student.id, major_id: props.student.selected_major_id }), '_blank')
}

const cumulativeStats = computed(() => {
  let totalPoints = 0
  let totalCredits = 0
  let totalSemesters = 0

  if (props.academic_history) {
    props.academic_history.forEach(year => {
      if (year.semesters) {
        year.semesters.forEach(sem => {
          if (sem.gpa !== null && sem.gpa !== undefined && !sem.needs_evaluation) {
            totalPoints += sem.gpa * sem.credits
            totalCredits += sem.credits
            totalSemesters++
          }
        })
      }
    })
  }

  return {
    cgpa: totalCredits > 0 ? (totalPoints / totalCredits).toFixed(2) : '0.00',
    totalCredits: totalCredits,
    totalSemesters: totalSemesters
  }
})

const courseColumns = computed(() => [
  { title: t('subject') || 'មុខវិជ្ជា', dataIndex: 'subject', key: 'subject' },
  { title: t('credits') || 'ក្រេឌីត', dataIndex: 'credits', key: 'credits', align: 'center', width: 80 },
  { title: t('score') || 'ពិន្ទុ', dataIndex: 'score', key: 'score', align: 'center', width: 80 },
  { title: t('grade') || 'និទ្ទេស', dataIndex: 'grade', key: 'grade', align: 'center', width: 80 },
  { title: t('detail') || 'លម្អិត', key: 'action', align: 'right', width: 80 }
])

const detailColumns = computed(() => [
  { title: t('type') || 'ប្រភេទពិន្ទុ', dataIndex: 'type', key: 'type' },
  { title: t('score') || 'ពិន្ទុ', dataIndex: 'score', key: 'score', align: 'right', width: 100 },
  { title: t('max') || 'ពិន្ទុអតិបរមា', dataIndex: 'max', key: 'max', align: 'right', width: 80 }
])

const isModalVisible = ref(false)
const selectedCourse = ref(null)

const openModal = course => {
  selectedCourse.value = course
  isModalVisible.value = true
}

const getGpaColor = (gpa) => {
  const score = parseFloat(gpa)
  if (score >= 3.5) return 'from-emerald-400 to-teal-600'
  if (score >= 3.0) return 'from-indigo-400 to-indigo-600'
  if (score >= 2.0) return 'from-amber-400 to-orange-500'
  return 'from-rose-400 to-red-600'
}
</script>

<template>
  <div class="transcript-page p-1 md:p-6 bg-slate-50/50 dark:bg-[#141414]/20 min-h-screen">
    <PageHeader :title="t('my_transcript') || ' Academic Summary'">
      <template #extra>
        <div class="flex items-center gap-3">
          <a-select
            v-if="student.enrolled_majors && student.enrolled_majors.length > 1"
            v-model:value="selectedMajor"
            class="w-64"
            @change="handleMajorChange"
            :placeholder="t('select_major') || 'ជ្រើសរើសជំនាញ'"
          >
            <a-select-option
              v-for="major in student.enrolled_majors"
              :key="major.id"
              :value="major.id"
            >
              {{ major.name }} ({{ major.degree }})
            </a-select-option>
          </a-select>
          <a-button 
            type="primary" 
            danger 
            class="!rounded-2xl !h-10 !px-5 !flex !items-center !gap-2 !font-bold hover:scale-[1.02] active:scale-[0.98] transition-transform duration-200 shadow-md shadow-red-500/20"
            @click="downloadPdf"
          >
            <template #icon><FilePdfOutlined /></template>
            {{ t('download_pdf') || 'ទាញយក PDF' }}
          </a-button>
        </div>
      </template>
    </PageHeader>

    <!-- Stats and Profile cards -->
    <div 
      class="grid gap-6 mb-8 mt-2"
      :class="cumulativeStats.totalSemesters > 0 ? 'grid-cols-1 md:grid-cols-2 lg:grid-cols-4' : 'grid-cols-1'"
    >
      <!-- CGPA Card -->
      <div 
        v-if="cumulativeStats.totalSemesters > 0"
        class="relative overflow-hidden rounded-3xl p-6 bg-gradient-to-br text-white shadow-xl hover:translate-y-[-4px] transition-transform duration-300"
        :class="getGpaColor(cumulativeStats.cgpa)"
      >
        <div class="absolute top-0 right-0 p-6 opacity-10">
          <SafetyCertificateOutlined class="text-8xl" />
        </div>
        <div class="text-[11px] font-bold tracking-wider opacity-80 uppercase mb-2">
          {{ t('cumulative_gpa') || 'មធ្យមភាគពិន្ទុរួម (CGPA)' }}
        </div>
        <div class="text-4xl font-extrabold mb-1 tracking-tight">
          {{ cumulativeStats.cgpa }}
        </div>
        <div class="text-[10px] opacity-90 font-medium">
          Scale: 4.00 (Excellent)
        </div>
      </div>

      <!-- Credits Card -->
      <div 
        v-if="cumulativeStats.totalSemesters > 0"
        class="relative overflow-hidden rounded-3xl p-6 bg-gradient-to-br from-indigo-500 to-purple-600 text-white shadow-xl hover:translate-y-[-4px] transition-transform duration-300"
      >
        <div class="absolute top-0 right-0 p-6 opacity-10">
          <BookOutlined class="text-8xl" />
        </div>
        <div class="text-[11px] font-bold tracking-wider opacity-80 uppercase mb-2">
          {{ t('total_credits') || 'ក្រេឌីតសរុប (Total Credits)' }}
        </div>
        <div class="text-4xl font-extrabold mb-1 tracking-tight">
          {{ cumulativeStats.totalCredits }}
        </div>
        <div class="text-[10px] opacity-90 font-medium">
          Earned over {{ cumulativeStats.totalSemesters }} semesters
        </div>
      </div>

      <!-- Semesters Card -->
      <div 
        v-if="cumulativeStats.totalSemesters > 0"
        class="relative overflow-hidden rounded-3xl p-6 bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-xl hover:translate-y-[-4px] transition-transform duration-300"
      >
        <div class="absolute top-0 right-0 p-6 opacity-10">
          <CalendarOutlined class="text-8xl" />
        </div>
        <div class="text-[11px] font-bold tracking-wider opacity-80 uppercase mb-2">
          {{ t('semesters') || 'ឆមាសសិក្សាសរុប' }}
        </div>
        <div class="text-4xl font-extrabold mb-1 tracking-tight">
          {{ cumulativeStats.totalSemesters }}
        </div>
        <div class="text-[10px] opacity-90 font-medium">
          Active academic periods
        </div>
      </div>

      <!-- Student Profile Info Card -->
      <div class="rounded-3xl p-6 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 shadow-xl flex flex-col justify-between hover:translate-y-[-4px] transition-transform duration-300">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-indigo-50 dark:bg-indigo-950/30 flex items-center justify-center shrink-0">
            <UserOutlined class="text-indigo-600 dark:text-indigo-400 text-lg" />
          </div>
          <div class="min-w-0">
            <div class="font-bold text-slate-800 dark:text-slate-200 line-clamp-1 leading-snug">
              {{ student.name }}
            </div>
            <div class="text-[10px] text-slate-400 font-medium">
              ID: {{ student.code }}
            </div>
          </div>
        </div>
        
        <div class="border-t border-slate-50 dark:border-slate-800 pt-3 mt-3 space-y-1.5">
          <div class="flex items-center justify-between text-[10px]">
            <span class="text-slate-400">ជំនាញ (Major):</span>
            <span class="font-semibold text-slate-700 dark:text-slate-300 truncate max-w-[140px]">{{ student.major }}</span>
          </div>
          <div class="flex items-center justify-between text-[10px]">
            <span class="text-slate-400">កម្រិត (Degree):</span>
            <span class="font-semibold text-slate-700 dark:text-slate-300">{{ student.degree }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Academic History Timeline -->
    <div class="space-y-8">
      <div 
        v-for="yearGroup in academic_history" 
        :key="yearGroup.year"
        class="space-y-4"
      >
        <div class="flex items-center gap-3">
          <div class="w-1.5 h-6 rounded-full bg-indigo-600"></div>
          <a-typography-title :level="4" class="!m-0 !text-slate-800 dark:!text-slate-200 !font-extrabold !text-lg">
            {{ t('academic_year_label') || 'ឆ្នាំសិក្សា' }} {{ yearGroup.year }}
          </a-typography-title>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
          <a-card 
            v-for="semester in yearGroup.semesters" 
            :key="semester.semester_name"
            class="!rounded-3xl !border-slate-100/80 dark:!border-slate-800/80 !shadow-lg dark:!bg-slate-900/60 overflow-hidden"
            :body-style="{ padding: '0px' }"
          >
            <!-- Card Header -->
            <div class="p-5 border-b border-slate-50 dark:border-slate-800 flex items-center justify-between bg-slate-50/50 dark:bg-slate-900/40">
              <div class="flex items-center gap-3">
                <span class="font-extrabold text-sm text-slate-800 dark:text-slate-200">
                  {{ semester.semester_name }}
                </span>
                <a-tag v-if="semester.needs_evaluation || semester.no_evaluation_form" color="warning" class="!rounded-full !px-3">
                  <template #icon><LockOutlined /></template>
                  {{ t('locked') || 'ជាប់សោ' }}
                </a-tag>
                <a-tag v-else color="success" class="!rounded-full !px-3">
                  <template #icon><CheckCircleOutlined /></template>
                  {{ t('unlocked') || 'បើកសោ' }}
                </a-tag>
              </div>

              <div class="text-right">
                <span class="text-[10px] text-slate-400 block font-medium">Semester GPA</span>
                <span class="font-extrabold text-sm text-indigo-600 dark:text-indigo-400">
                  {{ semester.gpa !== null ? semester.gpa : 'N/A' }}
                </span>
              </div>
            </div>

            <!-- Content Area -->
            <div class="relative">
              <!-- Evaluation Needed Overlay -->
              <div 
                v-if="semester.show_evaluation_button" 
                class="absolute inset-0 bg-white/95 dark:bg-slate-900/95 z-20 flex flex-col items-center justify-center p-6 text-center backdrop-blur-sm"
              >
                <div class="w-16 h-16 rounded-full bg-amber-50 dark:bg-amber-950/20 flex items-center justify-center text-3xl mb-4 text-amber-500 animate-pulse">
                  <LockOutlined />
                </div>
                <h4 class="text-base font-extrabold text-slate-800 dark:text-slate-200 mb-2">
                  {{ t('evaluation_required') || 'តម្រូវឱ្យបំពេញការវាយតម្លៃ' }}
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mb-6 leading-relaxed">
                  {{ t('evaluation_required_desc') || 'សូមចូលរួមវាយតម្លៃការបង្រៀនរបស់លោកគ្រូ-អ្នកគ្រូ ដើម្បីមើលពិន្ទុ និងលទ្ធផលសិក្សារបស់អ្នក។' }}
                </p>
                
                <Link :href="semester.evaluation_url">
                  <a-button 
                    type="primary" 
                    class="!rounded-2xl !h-12 !px-6 !font-bold !bg-gradient-to-r !from-indigo-600 !to-purple-600 !border-0 hover:scale-[1.03] transition-transform duration-200 shadow-lg shadow-indigo-500/20"
                  >
                    <template #icon><CheckOutlined /></template>
                    {{ t('go_to_evaluation') || 'ទៅកាន់ការវាយតម្លៃគ្រូ' }}
                  </a-button>
                </Link>
              </div>

              <!-- Courses Table -->
              <a-table 
                :dataSource="semester.courses" 
                :columns="courseColumns" 
                :pagination="false" 
                rowKey="subject" 
                size="middle"
                class="compact-table"
              >
                <template #bodyCell="{ column, record }">
                  <template v-if="column.key === 'subject'">
                    <div class="font-bold text-slate-800 dark:text-slate-200 text-xs leading-snug py-1">
                      {{ record.subject }}
                      <div v-if="record.teacher_name" class="text-[10px] text-slate-400 dark:text-slate-500 font-normal mt-0.5 flex items-center gap-1">
                        <UserOutlined class="text-[9px]" /> {{ t('teacher') || 'គ្រូបង្រៀន' }}: {{ record.teacher_name }}
                      </div>
                      <div v-if="record.last_input_date" class="text-[9px] text-slate-400 dark:text-slate-500 font-normal mt-0.5 flex items-center gap-1">
                        <CalendarOutlined class="text-[9px]" /> {{ t('last_score_input') || 'បញ្ចូលពិន្ទុចុងក្រោយ' }}: {{ record.last_input_date }}
                      </div>
                    </div>
                  </template>
                  <template v-else-if="column.key === 'credits'">
                    <span class="text-xs text-slate-600 dark:text-slate-400 font-semibold">
                      {{ record.credits }}
                    </span>
                  </template>
                  <template v-else-if="column.key === 'score'">
                    <a-tag v-if="record.hidden" :color="record.has_score ? 'success' : 'default'" class="!rounded-lg !text-[9px]">
                      {{ record.has_score ? 'មានពិន្ទុ' : 'Pending' }}
                    </a-tag>
                    <span v-else class="text-xs font-bold text-slate-700 dark:text-slate-300">
                      {{ record.score }}
                    </span>
                  </template>
                  <template v-else-if="column.key === 'grade'">
                    <span v-if="record.hidden" class="text-slate-400">-</span>
                    <a-tag 
                      v-else-if="record.grade" 
                      class="!rounded-full !px-3 !border-0 font-bold !text-[10px]"
                      :color="['A', 'A+'].includes(record.grade) ? 'success' : ['B', 'B+'].includes(record.grade) ? 'processing' : ['C', 'C+'].includes(record.grade) ? 'warning' : 'error'"
                    >
                      {{ record.grade }}
                    </a-tag>
                  </template>
                  <template v-else-if="column.key === 'action'">
                    <a-button 
                      v-if="!record.hidden" 
                      type="text" 
                      shape="circle"
                      class="hover:!bg-slate-100 dark:hover:!bg-slate-800"
                      @click="openModal(record)"
                    >
                      <template #icon><EyeOutlined class="text-slate-500 hover:text-indigo-600" /></template>
                    </a-button>
                  </template>
                </template>
              </a-table>
            </div>
          </a-card>
        </div>
      </div>
    </div>

    <!-- Score Breakdown Modal -->
    <a-modal 
      v-model:open="isModalVisible" 
      :footer="null" 
      width="600px" 
      centered 
      :title="null"
      :body-style="{ padding: '0px' }"
      wrap-class-name="clean-modal"
    >
      <div v-if="selectedCourse" class="overflow-hidden rounded-3xl bg-white dark:bg-slate-900">
        <!-- Modal Header -->
        <div class="p-6 bg-gradient-to-r from-indigo-500 to-indigo-700 text-white flex items-center gap-4">
          <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl">
            <BookOutlined />
          </div>
          <div>
            <h3 class="text-lg font-extrabold m-0 text-white leading-tight">
              {{ selectedCourse.subject }}
            </h3>
            <p class="text-[10px] text-white/80 m-0 mt-1 uppercase tracking-wider font-semibold">
              {{ t('score_breakdown') || 'ព័ត៌មានលម្អិតនៃពិន្ទុ' }}
            </p>
          </div>
        </div>

        <!-- Modal Body -->
        <div class="p-6">
          <a-table 
            :dataSource="selectedCourse.details" 
            :columns="detailColumns" 
            :pagination="false" 
            size="middle"
            class="compact-table"
          >
            <template #bodyCell="{ column, record }">
              <template v-if="column.key === 'score'">
                <span class="font-extrabold text-sm text-emerald-500">{{ record.score }}</span>
              </template>
              <template v-else-if="column.key === 'max'">
                <span class="text-xs text-slate-400 font-medium">/ {{ record.max }}</span>
              </template>
            </template>
            <template #summary>
              <a-table-summary-row>
                <a-table-summary-cell :index="0">
                  <div class="font-bold text-slate-800 dark:text-slate-200 py-2">{{ t('total_score') || 'ពិន្ទុសរុប' }}</div>
                </a-table-summary-cell>
                <a-table-summary-cell :index="1" class="text-right">
                  <span class="text-lg font-black text-indigo-600 dark:text-indigo-400">
                    {{ selectedCourse.score }}
                  </span>
                </a-table-summary-cell>
                <a-table-summary-cell :index="2" />
              </a-table-summary-row>
            </template>
          </a-table>
        </div>
      </div>
    </a-modal>
  </div>
</template>

<style scoped>
.transcript-page {
  font-family: 'Inter', 'Battambang', sans-serif;
}

:deep(.compact-table .ant-table) {
  background: transparent;
}

:deep(.compact-table .ant-table-thead > tr > th) {
  background: transparent;
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  color: #94a3b8;
  letter-spacing: 0.05em;
  border-bottom: 1px solid rgba(226, 232, 240, 0.4);
  padding: 10px 16px;
}

:deep(.compact-table .ant-table-tbody > tr > td) {
  border-bottom: 1px solid rgba(226, 232, 240, 0.3);
  padding: 12px 16px;
}

:deep(.compact-table .ant-table-summary) {
  background: transparent;
}

:deep(.clean-modal .ant-modal-content) {
  border-radius: 24px;
  overflow: hidden;
}
</style>

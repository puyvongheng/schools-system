<script setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { router, Link } from '@inertiajs/vue3'
import { Deferred } from '@inertiajs/vue3'
import PageHeader from '@/Pages/components/PageHeader.vue'
import StudentWelcomeCard from './components/StudentWelcomeCard.vue'
import { theme } from 'ant-design-vue'
import dayjs from 'dayjs'
import Btn from '@/Pages/components/buttons/Btn.vue'
import {
  BookOutlined,
  StarOutlined,
  TrophyOutlined,
  CheckCircleOutlined,
  ClockCircleOutlined,
  CalendarOutlined,
  UserOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  data: Object,
  options: Object,
  filters: Object
})

const selectedYearId = ref(props.filters.academic_year_id)
const selectedSemesterId = ref(props.filters.semester_id)

const availableYears = computed(() => {
  const years = props.options.history.map(h => ({
    id: h.academic_year_id,
    name: h.academic_year_name
  }))
  return Array.from(new Set(years.map(y => y.id))).map(id => years.find(y => y.id === id))
})

const availableSemesters = computed(() => {
  if (!selectedYearId.value) return []
  return props.options.history
    .filter(h => h.academic_year_id === selectedYearId.value)
    .map(h => ({ id: h.semester_id, name: h.semester_name, year_level: h.year_level }))
})

const handleYearChange = (val) => {
  selectedYearId.value = val
  selectedSemesterId.value = null
}

const handleSemesterChange = (val) => {
  selectedSemesterId.value = val
  const historyItem = props.options.history.find(h =>
    h.academic_year_id === selectedYearId.value && h.semester_id === val
  )
  if (historyItem) {
    router.get(route('dashboard.students'), {
      academic_year_id: selectedYearId.value,
      semester_id: val,
      year_level: historyItem.year_level
    }, { preserveState: true, preserveScroll: true })
  }
}

const student = computed(() => props.data?.student)

const getScoreColor = (score) => {
  if (score === null || score === undefined) return '#94a3b8'
  if (score >= 85) return '#10b981'
  if (score >= 70) return '#3b82f6'
  if (score >= 55) return '#f59e0b'
  return '#ef4444'
}

const getGradeTag = (color) => {
  if (color === 'success') return { text: 'ល្អ', bg: 'success' }
  if (color === 'error') return { text: 'ខ្សោយ', bg: 'error' }
  return { text: 'មធ្យម', bg: 'default' }
}
</script>

<template>
  <PageHeader :title="$t('dashboard')">
    <template #extra>
      <a-space :size="8">
        <a-select
          v-model:value="selectedYearId"
          style="min-width: 170px;"
          placeholder="ឆ្នាំសិក្សា"
          allow-clear
          @change="handleYearChange"
        >
          <a-select-option v-for="y in availableYears" :key="y.id" :value="y.id">
            {{ y.name }}
          </a-select-option>
        </a-select>

        <a-select
          v-model:value="selectedSemesterId"
          style="min-width: 140px;"
          placeholder="ឆមាស"
          :disabled="!selectedYearId"
          allow-clear
          @change="handleSemesterChange"
        >
          <a-select-option v-for="s in availableSemesters" :key="s.id" :value="s.id">
            {{ s.name }}
          </a-select-option>
        </a-select>
      </a-space>
    </template>
  </PageHeader>

  <Deferred data="data">
    <template #fallback>
      <div class="mt-6 space-y-4">
        <a-skeleton active :paragraph="{ rows: 6 }" />
        <a-skeleton active :paragraph="{ rows: 4 }" />
      </div>
    </template>

    <div class="space-y-12">
      <div
        v-for="(enr, index) in $props.data.enrollmentsData"
        :key="enr.enrollment.id"
        class="border-b border-slate-100 dark:border-slate-800 pb-12 last:border-0 last:pb-0"
      >
        <!-- Section title -->
        <div class="flex items-center gap-3 mb-6">
          <div class="h-1 w-6 rounded-full" style="background: linear-gradient(90deg, #6366f1, #8b5cf6)"></div>
          <a-typography-title :level="5" class="!m-0 !text-slate-600 dark:!text-slate-400 font-semibold text-xs uppercase tracking-wider">
            {{ enr.enrollment.curriculum?.major_degree_level?.major?.name || 'Unknown Major' }}
            — ឆ្នាំ {{ enr.enrollment.curriculum?.year_level }}
            ({{ enr.enrollment.curriculum?.study_shift?.name }})
          </a-typography-title>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <!-- Left Column: Profile Card -->
          <div class="lg:col-span-7 space-y-0">
            <StudentWelcomeCard
              :student="student"
              :latestEnrollment="enr.enrollment"
              :ranking="enr.ranking"
              :options="options"
            />

               <!-- <pre>
            {{ enr }}
          </pre> -->
          </div>

       

          <!-- Right Column: Subjects & Actions -->
          <div class="lg:col-span-5 space-y-6">


            <!-- Subjects Card -->
            <div class="bg-white dark:bg-slate-800/60 rounded-3xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
              <div class="px-6 pt-5 pb-3 flex items-center justify-between border-b border-slate-50 dark:border-slate-700">
                <div class="flex items-center gap-2">
                  <div class="w-8 h-8 rounded-xl flex items-center justify-center" style="background: rgba(99,102,241,0.1)">
                    <BookOutlined class="text-indigo-600" />
                  </div>
                  <span class="font-bold text-sm text-slate-800 dark:text-slate-100">មុខវិជ្ជា រៀន</span>
                </div>
                <a-badge
                  v-if="enr.all_subjects?.length"
                  :count="enr.all_subjects.length"
                  :number-style="{ backgroundColor: '#6366f1' }"
                />
              </div>

              <div v-if="!enr.all_subjects || enr.all_subjects.length === 0" class="py-10 text-center opacity-40">
                <a-empty description="គ្មានទិន្នន័យ" />
              </div>

              <div v-else class="px-4 py-3 space-y-1 max-h-[340px] overflow-y-auto">
                <div
                  v-for="sub in enr.all_subjects"
                  :key="sub.id"
                  class="flex items-center gap-4 px-3 py-3 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors cursor-default group"
                >
                  <!-- Circle Progress -->
                  <div class="shrink-0">
                    <a-progress
                      type="circle"
                      :percent="sub.score !== null ? sub.score : (sub.has_score ? 100 : 0)"
                      :size="46"
                      :stroke-color="sub.score !== null ? getScoreColor(sub.score) : (sub.has_score ? '#10b981' : '#cbd5e1')"
                      :stroke-width="8"
                      :format="() => sub.score !== null ? `${sub.score}` : (sub.has_score ? '✓' : '?')"
                    />
                  </div>
                  <div class="flex-1 min-w-0">
                    <div class="font-semibold text-[12px] text-slate-800 dark:text-slate-200 line-clamp-1 leading-tight">
                      {{ sub.name }}
                    </div>
                    <div v-if="sub.teacher_name" class="text-[10px] text-slate-400 dark:text-slate-500 font-normal mt-0.5 flex items-center gap-1">
                      <UserOutlined class="text-[9px]" />

                      





                      {{ sub.teacher_name }}
                    </div>
                    <div v-if="sub.last_input_date" class="text-[9px] text-slate-400 dark:text-slate-500 font-normal mt-0.5 flex items-center gap-1">
                      <CalendarOutlined class="text-[9px]" /> {{ $t('last_score_input') || 'បញ្ចូលពិន្ទុចុងក្រោយ' }}: {{ sub.last_input_date }}
                    </div>
                    <div class="flex items-center gap-1.5 mt-1">
                      <a-tag
                        v-if="sub.grade"
                        class="m-0 !px-2 !py-0 !rounded-lg !text-[9px] !border-0 font-black"
                        :color="sub.color === 'success' ? 'success' : (sub.color === 'error' ? 'error' : 'default')"
                      >
                        {{ sub.grade }}
                      </a-tag>
                      <span v-if="sub.score !== null" class="text-[10px] font-medium text-slate-400">{{ sub.score }}%</span>
                      <a-tag
                        v-else
                        :color="sub.has_score ? 'success' : 'default'"
                        class="m-0 !px-2 !py-0 !rounded-lg !text-[9px] !border-0 font-medium"
                      >
                        {{ sub.has_score ? 'មានពិន្ទុ' : 'Pending' }}
                      </a-tag>
                    </div>
                  </div>
                  <!-- Score bar mini -->
                  <div v-if="sub.score !== null" class="shrink-0 text-right">
                    <div class="font-black text-sm" :style="{ color: getScoreColor(sub.score) }">{{ sub.score }}</div>
                    <div class="text-[9px] text-slate-400 font-medium">/ 100</div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Evaluation Button -->
            <template v-if="enr.show_evaluation_button">
              <div v-if="enr.disable_evaluation_button" class="space-y-3">
                <a-alert
                  type="warning"
                  show-icon
                  class="!rounded-2xl !text-[11px] !border-0"
                >
                  <template #message>
                    <div class="space-y-1">
                   
                      <span class="text-[10px] text-gray-600 block">
                        ទទួលបានពិន្ទុ
                        <strong>{{ enr.scores_received }}</strong>
                        /
                        <strong>{{ enr.scores_total }}</strong>
                        មុខវិជ្ជា
                      </span>
                      <a-progress
                        :percent="enr.scores_total > 0 ? Math.round((enr.scores_received / enr.scores_total) * 100) : 0"
                        size="small"
                        :stroke-color="{ '0%': '#facc15', '100%': '#f97316' }"
                        :show-info="true"
                      />
                    </div>
                  </template>
                </a-alert>
         
              </div>


              <br>
              <Link :href="`/evaluation/f/${enr.evaluation_slug}`">
                <a-button
                  block
                  size="large"
                  type="primary"
                  class="!rounded-2xl !h-12 !font-bold !text-sm !border-0"
                  style="background: linear-gradient(135deg, #6366f1, #8b5cf6); box-shadow: 0 4px 20px rgba(99,102,241,0.4);"
                >
                 វាយតម្លៃគ្រូ
                </a-button>
              </Link>
              
            </template>
            <template v-else-if="!enr.no_evaluation_form">
              <a-button
                block
                disabled
                size="large"
                class="!rounded-2xl !h-12 !font-bold !text-sm !border-0 !bg-emerald-500 !text-white"
                style="cursor: not-allowed;"
              >
                វាយតម្លៃរួចរាល់
              </a-button>
            </template>
            <template v-else-if="enr.no_evaluation_form">
              <a-alert
                type="info"
                show-icon
                class="!rounded-2xl !text-[11px] !border-0"
              >
                <template #message>
                  <span class="font-medium">សូមរងចាំទម្រង់វាយតម្លៃគ្រូបង្រៀន</span>
                </template>
              </a-alert>
            </template>
          </div>
        </div>
      </div>

      <div v-if="!$props.data.enrollmentsData || $props.data.enrollmentsData.length === 0" class="py-20 text-center">
        <a-empty description="No enrollments found for this semester." />
      </div>
    </div>
  </Deferred>
</template>





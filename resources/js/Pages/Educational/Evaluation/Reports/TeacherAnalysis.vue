<script setup>
import { reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import dayjs from 'dayjs'

import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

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
  SafetyCertificateOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  teacher: Object,
  evaluations: Array,
  criteriaBreakdown: Array,
  classBreakdown: Array,
  subjectBreakdown: Array,
  academicYears: Array,
  semesters: Array,
  filters: Object
})

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null
})

// COMPUTED
const totalAvg = computed(() => {
  if (props.criteriaBreakdown.length === 0) return '0.00'
  const sum = props.criteriaBreakdown.reduce((acc, item) => acc + parseFloat(item.avg_score), 0)
  return (sum / props.criteriaBreakdown.length).toFixed(2)
})

const hasGoodPoints = computed(() => props.evaluations.some(e => e.good_points))
const hasImprovements = computed(() => props.evaluations.some(e => e.improvements))

// HANDLERS
const handleFilter = () => {
  router.get(route('evaluation.reports.teacher', props.teacher.id), filterData, {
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

const onYearChange = () => {
  filterData.semester_id = null
  handleFilter()
}
</script>

<template>
  <CollaborationOverlay page-key="evaluation-teacher-analysis" />



    <!-- Header -->
    <PageHeader
      :title="`ការវិភាគលម្អិត៖ ${teacher.name}`"
    >
    
            <template #extra>
              </template>


    </PageHeader>

    <!-- Filters -->
      <a-row :gutter="[24, 24]" align="bottom">
        <a-col :xs="24" :sm="12" :md="10">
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

        <a-col :xs="24" :sm="12" :md="10">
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

        <a-col :xs="24" :md="4">
          <a-button block @click="resetFilters">
            <template #icon><ReloadOutlined /></template>
            Reset
          </a-button>
        </a-col>
      </a-row>
      <br>

    <a-row :gutter="[24, 24]">
      <!-- Left Profile Column -->
      <a-col :xs="24" :lg="8">
        <div class="sticky top-8">
          <a-card :bordered="false" class="overflow-hidden !rounded-3xl shadow-sm" :body-style="{ padding: 0 }">
            <div class="h-[100px]" :style="{ background: `linear-gradient(135deg, ${token.colorPrimary}, ${token.colorPrimary}CC)` }"></div>
            <div class="px-8 pb-8 -mt-[50px] relative z-10">
              <div class="flex justify-center">
                <AvatarTable
                  :avatar="teacher.avatar"
                  :first-name="teacher.name"
                  :size="100"
                  class="border-4 border-white dark:border-slate-800 shadow-xl bg-white rounded-full"
                />
              </div>
              
              <div class="text-center mt-4 mb-8">
                <a-typography-title :level="4" class="m-0">{{ teacher.name }}</a-typography-title>
                <a-typography-text type="secondary" class="text-xs uppercase tracking-widest font-bold">
                  <IdcardOutlined class="mr-1" /> {{ teacher.code }}
                </a-typography-text>
              </div>

              <a-row :gutter="16">
                <a-col :span="12">
                  <div class="text-center p-6 bg-black/5 dark:bg-white/5 rounded-[20px] border border-black/5 dark:border-white/5">
                    <a-typography-text class="block text-[9px] uppercase font-black text-slate-400 tracking-widest mb-2">Responses</a-typography-text>
                    <div class="text-3xl font-black" :style="{ color: token.colorPrimary }">{{ evaluations.length }}</div>
                  </div>
                </a-col>
                <a-col :span="12">
                  <div class="text-center p-6 bg-black/5 dark:bg-white/5 rounded-[20px] border border-black/5 dark:border-white/5">
                    <a-typography-text class="block text-[9px] uppercase font-black text-slate-400 tracking-widest mb-2">Avg Quality</a-typography-text>
                    <div class="text-3xl font-black text-emerald-500">{{ totalAvg }}</div>
                  </div>
                </a-col>
              </a-row>

              <a-divider />

              <div class="flex items-center justify-center gap-2 text-xs opacity-50">
                <SafetyCertificateOutlined />
                Verified Teaching Analytics
              </div>
            </div>
          </a-card>
        </div>
      </a-col>

      <!-- Right Analysis Column -->
      <a-col :xs="24" :lg="16">
        <a-space direction="vertical" :size="24" class="w-full">
          
          <!-- Criteria Breakdown -->
          <a-card :bordered="false" title="ការវិភាគតាមលក្ខខណ្ឌនីមួយៗ (Criteria Breakdown)" class="!rounded-3xl shadow-sm">
            <template #extra><PieChartOutlined class="opacity-30" /></template>
            <div class="space-y-8">
              <div v-for="item in criteriaBreakdown" :key="item.id" class="relative">
                <div class="flex items-start justify-between mb-3">
                  <div class="flex gap-4">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center font-black text-[10px] shrink-0" :style="{ background: token.colorPrimary + '15', color: token.colorPrimary }">{{ item.code }}</div>
                    <a-typography-text strong class="text-sm leading-relaxed max-w-[450px]">
                      {{ item.question }}
                    </a-typography-text>
                  </div>
                  <div class="text-right">
                    <div class="text-lg font-black" :style="{ color: getScoreColor(item.avg_score) }">
                      {{ parseFloat(item.avg_score).toFixed(2) }}
                    </div>
                    <a-typography-text type="secondary" class="text-[10px] uppercase font-bold">{{ item.response_count }} Feedbacks</a-typography-text>
                  </div>
                </div>
                <a-progress
                  :percent="item.avg_score * 20"
                  size="small"
                  :stroke-color="getScoreColor(item.avg_score)"
                  :show-info="false"
                  stroke-width="10"
                />
              </div>
            </div>
          </a-card>

          <!-- Subject Performance Grid -->
          <a-card :bordered="false" title="លទ្ធផលតាមមុខវិជ្ជា (Performance by Subject)" class="!rounded-3xl shadow-sm">
            <template #extra><BarChartOutlined class="opacity-30" /></template>
            <a-row :gutter="[20, 20]">
              <a-col v-for="sub in subjectBreakdown" :key="sub.subject_id" :xs="24" :md="12">
                <div class="p-6 bg-black/5 dark:bg-white/5 rounded-[20px] border border-transparent transition-all duration-300 hover:bg-white dark:hover:bg-slate-800 hover:border-slate-200 dark:hover:border-slate-700 hover:shadow-lg">
                  <div class="flex justify-between items-start mb-4">
                    <div>
                      <a-typography-text strong class="block text-sm">{{ sub.subject_name }}</a-typography-text>
                      <a-typography-text type="secondary" class="text-[10px] uppercase font-bold tracking-wider">Code: {{ sub.subject_code }}</a-typography-text>
                    </div>
                    <div class="text-right">
                      <div class="text-xl font-black" :style="{ color: getScoreColor(sub.avg_score) }">{{ parseFloat(sub.avg_score).toFixed(2) }}</div>
                      <div class="text-[9px] opacity-40 uppercase font-black">{{ sub.response_count }} Resp.</div>
                    </div>
                  </div>
                  <a-progress
                    :percent="sub.avg_score * 20"
                    size="small"
                    :stroke-color="getScoreColor(sub.avg_score)"
                    :show-info="false"
                    stroke-width="6"
                  />
                </div>
              </a-col>
            </a-row>
            <a-empty v-if="subjectBreakdown?.length === 0" />
          </a-card>

          <!-- Class Performance Grid -->
          <a-card :bordered="false" title="លទ្ធផលតាមថ្នាក់នីមួយៗ (Performance by Class)" class="!rounded-3xl shadow-sm">
            <template #extra><RocketOutlined class="opacity-30" /></template>
            <a-row :gutter="[20, 20]">
              <a-col v-for="cls in classBreakdown" :key="cls.form_id" :xs="24" :md="12">
                <div class="p-6 bg-black/5 dark:bg-white/5 rounded-[20px] border border-transparent transition-all duration-300 hover:bg-white dark:hover:bg-slate-800 hover:border-slate-200 dark:hover:border-slate-700 hover:shadow-lg">
                  <div class="flex justify-between items-start mb-4">
                    <div>
                      <a-typography-text strong class="block text-sm">{{ cls.major_name }}</a-typography-text>
                      <a-typography-text type="secondary" class="text-[10px] uppercase font-bold tracking-wider">Year {{ cls.year_level }} • Semester {{ cls.semester_name }}</a-typography-text>
                    </div>
                    <div class="text-right">
                      <div class="text-xl font-black" :style="{ color: getScoreColor(cls.avg_score) }">{{ parseFloat(cls.avg_score).toFixed(2) }}</div>
                      <div class="text-[9px] opacity-40 uppercase font-black">{{ cls.response_count }} Resp.</div>
                    </div>
                  </div>
                  <a-progress
                    :percent="cls.avg_score * 20"
                    size="small"
                    :stroke-color="getScoreColor(cls.avg_score)"
                    :show-info="false"
                    stroke-width="6"
                  />
                </div>
              </a-col>
            </a-row>
            <a-empty v-if="classBreakdown.length === 0" />
          </a-card>

          <!-- Qualitative Feedback Tabs -->
          <a-card :bordered="false" class="!rounded-3xl shadow-sm">
            <a-tabs default-active-key="1" type="card">
              <a-tab-pane key="1">
                <template #tab>
                  <a-space>
                    <LikeOutlined />
                    <span>ចំណុចល្អ (Good Points)</span>
                  </a-space>
                </template>
                <div class="space-y-4 py-4">
                  <template v-for="evalItem in evaluations" :key="evalItem.id">
                    <div v-if="evalItem.good_points" class="p-6 rounded-3xl relative bg-green-50 dark:bg-emerald-900/20 border border-green-100 dark:border-emerald-800">
                      <div class="flex justify-between items-center mb-3">
                        <a-tag color="success" class="rounded-full text-[9px] font-black uppercase">
                          {{ evalItem.form?.academic_year?.name }} • S{{ evalItem.form?.semester?.name }}
                        </a-tag>
                        <a-typography-text type="secondary" class="text-[10px] italic">{{ formatDate(evalItem.created_at) }}</a-typography-text>
                      </div>
                      <p class="m-0 text-sm leading-relaxed">{{ evalItem.good_points }}</p>
                    </div>
                  </template>
                  <a-empty v-if="!hasGoodPoints" description="No positive feedback yet" />
                </div>
              </a-tab-pane>

              <a-tab-pane key="2">
                <template #tab>
                  <a-space>
                    <DislikeOutlined />
                    <span>ចំណុចត្រូវកែលម្អ (Improvements)</span>
                  </a-space>
                </template>
                <div class="space-y-4 py-4">
                  <template v-for="evalItem in evaluations" :key="evalItem.id">
                    <div v-if="evalItem.improvements" class="p-6 rounded-3xl relative bg-amber-50 dark:bg-amber-900/20 border border-amber-100 dark:border-amber-800">
                      <div class="flex justify-between items-center mb-3">
                        <a-tag color="warning" class="rounded-full text-[9px] font-black uppercase">
                          {{ evalItem.form?.academic_year?.name }} • S{{ evalItem.form?.semester?.name }}
                        </a-tag>
                        <a-typography-text type="secondary" class="text-[10px] italic">{{ formatDate(evalItem.created_at) }}</a-typography-text>
                      </div>
                      <p class="m-0 text-sm leading-relaxed">{{ evalItem.improvements }}</p>
                    </div>
                  </template>
                  <a-empty v-if="!hasImprovements" description="No improvement suggestions yet" />
                </div>
              </a-tab-pane>
            </a-tabs>
          </a-card>

        </a-space>
      </a-col>
    </a-row>
</template>
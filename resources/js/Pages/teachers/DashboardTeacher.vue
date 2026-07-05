<script setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { Link, router } from '@inertiajs/vue3'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { theme } from 'ant-design-vue'
import {
  StarFilled,
  TrophyOutlined,
  CheckCircleOutlined,
  ExclamationCircleOutlined,
  BulbOutlined,
  ArrowRightOutlined
} from '@ant-design/icons-vue'
import WelcomeSection from './components/WelcomeSection.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  data: Object,
  options: Object,
  filters: Object
})

const selectedYear = ref(props.filters.academic_year_id)
const selectedSemester = ref(props.filters.semester_id)

const handleFilterChange = () => {
  router.get(route('dashboard.teachers'), {
    academic_year_id: selectedYear.value,
    semester_id: selectedSemester.value
  }, { preserveState: true, preserveScroll: true })
}

const teacher = computed(() => props.data.teacher)

const getScoreColor = (avg) => {
  const v = parseFloat(avg)
  if (v >= 4.5) return '#10b981'
  if (v >= 4.0) return '#3b82f6'
  if (v >= 3.0) return '#f59e0b'
  return '#ef4444'
}

const getScoreGrade = (avg) => {
  const v = parseFloat(avg)
  if (v >= 4.5) return 'A (ល្អណាស់)'
  if (v >= 4.0) return 'B (ល្អ)'
  if (v >= 3.0) return 'C (មធ្យម)'
  return 'D (ខ្សោយ)'
}

const hoveredIndex = ref(null)

const evalSummary = computed(() => props.data.evaluationSummary || null)

const getGroupColor = (score) => {
  const v = parseFloat(score)
  if (v >= 4.5) return { bar: '#10b981', text: '#059669', darkText: '#34d399', tag: 'success' }
  if (v >= 4.0) return { bar: '#3b82f6', text: '#2563eb', darkText: '#60a5fa', tag: 'processing' }
  if (v >= 3.0) return { bar: '#f59e0b', text: '#d97706', darkText: '#fbbf24', tag: 'warning' }
  return { bar: '#ef4444', text: '#dc2626', darkText: '#f87171', tag: 'error' }
}
</script>

<template>
  <PageHeader :title="$t('dashboard')">
    <template #extra>
      <a-space :size="8">
        <a-select
        class="w-[200px]"
          v-model:value="selectedYear"
          placeholder="ឆ្នាំសិក្សា"
          allow-clear
          @change="() => { selectedSemester = null; handleFilterChange() }"
        >
          <a-select-option v-for="y in options.academicYears" :key="y.id" :value="y.id">
            {{ y.name }}
          </a-select-option>
        </a-select>

        <a-select
        class="w-[200px]"
          v-model:value="selectedSemester"
          placeholder="ឆមាស"

          allow-clear
          @change="handleFilterChange"
        >
          <a-select-option v-for="s in options.semesters" :key="s.id" :value="s.id">
            {{ s.name }}
          </a-select-option>
        </a-select>
      </a-space>
    </template>
  </PageHeader>

  <div class="grid  items-start">

    <!-- ══════════════════════════ LEFT COLUMN (8/12) ══════════════════════════ -->
    <div class="lg:col-span-8 space-y-6">

      <!-- Hero Welcome — gradient adapts in both modes -->
      <WelcomeSection :teacher="teacher" />


      <!-- Management Evaluation Banner -->
      <div
        v-if="$props.data.isManagement && $props.data.managementEvaluationForm"
        class="relative overflow-hidden rounded-3xl p-7 shadow-xl"
        style="background: linear-gradient(135deg, #1e40af 0%, #1d4ed8 50%, #2563eb 100%);"
      >
        <div class="absolute -top-8 -right-8 w-32 h-32 rounded-full pointer-events-none"
          style="background: radial-gradient(circle, rgba(147,197,253,0.15), transparent)"></div>
        <div class="flex items-center justify-between gap-4 flex-wrap">
          <div>
            <h3 class="text-xl font-black mb-1" style="color: #fff;">
              {{ 'ការវាយតម្លៃដោយថ្នាក់ដឹកនាំ' }}
            </h3>
            <p class="text-sm m-0" style="color: rgba(191,219,254,0.9);">
              {{ 'សូមចូលរួមវាយតម្លៃសាស្ត្រាចារ្យក្នុងមហាវិទ្យាល័យ' }}
            </p>
          </div>

          <Link v-if="$props.data.needsEvaluation" :href="`/evaluation/f/${$props.data.managementEvaluationForm.slug}`">
            <a-button size="large" class="!border-0 !font-bold !rounded-2xl !px-8"
              style="background: rgba(255,255,255,0.15); color: white; backdrop-filter: blur(8px);">
              វាយតម្លៃឥឡូវនេះ
            </a-button>
          </Link>
          <a-button v-else disabled size="large" class="!border-0 !font-bold !rounded-2xl !px-8 !bg-emerald-500 !text-white"
            style="cursor: not-allowed;">
            បានវាយតម្លៃរួចរាល់
          </a-button>
        </div>
      </div>


      <!-- ══════════ EVALUATION SUMMARY & RECOMMENDATIONS ══════════ -->
      <div
        v-if="evalSummary"
      >
        <!-- Section Header -->
        <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-4 bg-slate-50 dark:bg-slate-800/80">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl flex items-center justify-center flex-shrink-0"
              style="background: linear-gradient(135deg, #6366f1, #8b5cf6); box-shadow: 0 4px 12px rgba(99,102,241,0.25);">
              <TrophyOutlined class="text-white text-base" />
            </div>
            <div>
              <h3 class="text-base font-black m-0 text-slate-800 dark:text-white">លទ្ធផលវាយតម្លៃ &amp; អនុសាសន៍</h3>
            </div>
          </div>



          <!-- Overall avg badge -->
          <div v-if="evalSummary.has_data">



            <div class="text-2xl font-black" :style="{ color: getGroupColor(evalSummary.current_avg).bar }">
              {{ parseFloat(evalSummary.current_avg || 0).toFixed(2) }}
            </div>
          </div>
        </div>

        <!-- No data -->
        <div v-if="!evalSummary.has_data" class="py-16 text-center">
          <a-empty description="មិនទាន់មានទិន្នន័យវាយតម្លៃ" class="opacity-40" />
        </div>

        <div v-else class="p-6 space-y-8">

          <!-- 1. Criteria Group Progress Bars -->
          <div>
   <a-card 
  :bordered="false" 
  class="shadow-sm rounded-2xl border-l-4 border-indigo-500 mb-4" 
  style="background: rgba(99, 102, 241, 0.04)"
>
  <div class="flex items-center">
    <BulbOutlined class="text-indigo-500 dark:text-indigo-400 text-lg mr-2" />
    <h4 class="text-xs font-bold text-indigo-850 dark:text-indigo-300 m-0">ពិន្ទុតាមក្រុមលក្ខណៈ</h4>
  </div>
  
  </a-card>
          
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div
                v-for="group in evalSummary.groups"
                :key="group.group_id"
                class="rounded-2xl p-4 border border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 hover:shadow-sm transition-shadow"
              >
                <div class="flex justify-between items-center mb-2">
                  <span class="text-[12px] font-bold text-slate-700 dark:text-slate-200 flex-1 leading-snug pr-2">{{ group.name }}</span>
                  <div class="flex items-center gap-1.5 shrink-0">
                    <span class="font-black text-base" :style="{ color: getGroupColor(group.average_score).bar }">
                      {{ parseFloat(group.average_score).toFixed(2) }}
                    </span>
                    <span class="text-[10px] text-slate-400 dark:text-slate-500 font-medium">/5</span>
                  </div>
                </div>

                <a-progress
                  :percent="Math.round((group.average_score / 5) * 100)"
                  :show-info="false"
                  :stroke-color="getGroupColor(group.average_score).bar"
                  :stroke-width="7"
                />
              </div>

            </div>
          </div>

          <!-- 2. Strengths & Improvements side-by-side -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">




            
  <a-card 
  v-if="evalSummary.strengths?.length" 
  :bordered="false" 
  class="shadow-sm rounded-2xl border-l-4 border-emerald-500 mb-4" 
  style="background: rgba(16, 185, 129, 0.04)"
>
  <div class="flex items-center mb-3">
    <LikeOutlined class="text-emerald-600 text-lg mr-2" />
    <h4 class="text-xs font-bold text-emerald-850 dark:text-emerald-300 m-0">ចំណុចខ្លាំង</h4>
  </div>
  
  <div class="space-y-3">
    <div 
      v-for="s in evalSummary.strengths" 
      :key="s.group_id" 
      class="flex items-start text-xs text-emerald-950 dark:text-emerald-200 leading-relaxed"
    >
      <CheckCircleFilled class="text-emerald-500 mr-2 mt-0.5 shrink-0" />
      <div>
        <div class="font-bold text-emerald-800 dark:text-emerald-300">{{ s.name }}</div>
        <div class="text-emerald-600 dark:text-emerald-400 mt-0.5">{{ s.feedback }}</div>
      </div>
    </div>
  </div>
</a-card>

<a-card 
  v-else 
  :bordered="false" 
  class="shadow-sm rounded-2xl border-l-4 border-slate-300 mb-4" 
  style="background: rgba(148, 163, 184, 0.04)"
>
  <div class="text-xs text-slate-500 italic">
    មិនមានចំណុចលេចធ្លោពិន្ទុខ្ពស់ (>= 4.0) នៅឡើយទេ។
  </div>
</a-card>


<a-card 
  v-if="evalSummary.improvements?.length" 
  :bordered="false" 
  class="shadow-sm rounded-2xl border-l-4 border-amber-500" 
  style="background: rgba(245, 158, 11, 0.04)"
>
  <div class="flex items-center mb-3">
    <BulbOutlined class="text-amber-600 text-lg mr-2" />
    <h4 class="text-xs font-bold text-amber-850 dark:text-amber-300 m-0">ចំណុចត្រូវកែលម្អ</h4>
  </div>
  
  <div class="space-y-3">
    <div 
      v-for="imp in evalSummary.improvements" 
      :key="imp.group_id" 
      class="flex items-start text-xs text-amber-955 dark:text-amber-200 leading-relaxed"
    >
      <InfoCircleFilled class="text-amber-500 mr-2 mt-0.5 shrink-0" />
      <div>
        <div class="font-bold text-amber-800 dark:text-amber-300">{{ imp.name }}</div>
        <div class="text-amber-600 dark:text-amber-400 mt-0.5">{{ imp.feedback }}</div>
      </div>
    </div>
  </div>
</a-card>


<a-card 
  v-else 
  :bordered="false" 
  class="shadow-sm rounded-2xl border-l-4 border-emerald-500" 
  style="background: rgba(16, 185, 129, 0.04)"
>
  <div class="text-xs text-slate-500 italic">
    គ្រូទទួលបានពិន្ទុខ្ពស់គ្រប់ផ្នែកទាំងអស់! (រក្សាគុណភាពបង្រៀនឱ្យបានល្អបន្តទៀត)
  </div>
</a-card>













          </div>

          <!-- 3. Link to full report -->
          <div class="pt-2 border-t border-slate-100 dark:border-slate-700">
            <Link :href="route('dashboard.teachers.evaluation', { academic_year_id: filters.academic_year_id, semester_id: filters.semester_id })">
              <a-button
                block
                type="default"
                class="!rounded-2xl !font-bold !h-11 !text-[12px] !border-indigo-200 dark:!border-indigo-700 !text-indigo-600 dark:!text-indigo-400 hover:!border-indigo-400 dark:hover:!border-indigo-500 hover:!text-indigo-700 dark:hover:!text-indigo-300"
              >
                <ArrowRightOutlined class="mr-1" />
                មើលរបាយការណ៍ពេញលេញ
              </a-button>
            </Link>
          </div>

        </div>
      </div>

    </div>

    <!-- ══════════════════════════ RIGHT SIDEBAR (4/12) ══════════════════════════ -->
    <div class="lg:col-span-4 space-y-6">

 

    </div>
  </div>
</template>

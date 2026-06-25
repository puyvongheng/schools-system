<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { TeamOutlined } from '@ant-design/icons-vue'

const props = defineProps({
  teacher: {
    type: Object,
    required: true
  },
  scoreSummary: {
    type: Object,
    default: null
  },
  multiplication: {
    type: Object,
    default: null
  },
  // optional: emit events so parent can scroll to a section
  onSubjectClick: {
    type: Function,
    default: null
  },
  onClassClick: {
    type: Function,
    default: null
  }
})

const emit = defineEmits(['subject-click', 'class-click'])

const getScoreColor = (score) => {
  if (score >= 4.5) return '#10b981'
  if (score >= 4.0) return '#3b82f6'
  if (score >= 3.0) return '#f59e0b'
  return '#ef4444'
}

const overallPercent = computed(() => {
  const responded = (props.scoreSummary?.student_response_count || 0) +
    (props.scoreSummary?.management_response_count || 0)
  const total = (props.scoreSummary?.student_limit || 0) +
    (props.scoreSummary?.management_limit || 0)
  if (!total) return 0
  return Number(((responded / total) * 100).toFixed(2))
})

const studentPercent = computed(() => {
  const r = props.scoreSummary?.student_response_count || 0
  const t = props.scoreSummary?.student_limit || 0
  if (!t) return 0
  return Math.round((r / t) * 100)
})

const managementPercent = computed(() => {
  const r = props.scoreSummary?.management_response_count || 0
  const t = props.scoreSummary?.management_limit || 0
  if (!t) return 0
  return Math.round((r / t) * 100)
})

const handleSubjectClick = () => {
  if (props.onSubjectClick) {
    props.onSubjectClick()
  } else {
    emit('subject-click')
  }
}

const handleClassClick = () => {
  if (props.onClassClick) {
    props.onClassClick()
  } else {
    emit('class-click')
  }
}
</script>

<template>
  <div>
    <!-- Teacher Identity -->
    <div class="flex items-center gap-4">
      <div class="flex-shrink-0">
        <a-progress type="dashboard" :percent="overallPercent" :size="100">
          <template #format>
            <AvatarTable :avatar="teacher.avatar" shape="circle" :first-name="teacher.name" :size="70" />
          </template>
        </a-progress>
      </div>

      <div
        class="text-left cursor-pointer hover:opacity-80 transition-opacity"
        @click="router.get(`/teachers/${teacher.id}`)"
      >
        <a-typography-title :level="4" class="m-0 hover:text-blue-600 transition-colors">
          {{ teacher.name }}
        </a-typography-title>
        <div class="text-gray-500 text-sm mt-1">
          {{ teacher.code }}
        </div>
      </div>
    </div>

    <!-- Body: only render if scoreSummary is present -->
    <template v-if="scoreSummary">

      <!-- Participation Table -->
      <a-card size="small" class="mt-4">
        <div class="overflow-x-auto">
          <table class="w-full text-center border-collapse">
            <thead>
              <tr class="border-b border-slate-200">
                <th class="p-2">ប្រភេទ</th>
                <th class="p-2">អ្នកចូលរួម</th>
                <th class="p-2">សរុប</th>
                <th class="p-2">%</th>
              </tr>
            </thead>
            <tbody>
              <!-- Student -->
              <tr>
                <td class="p-2 text-left">
                  <TeamOutlined style="color:#10b981" />
                  និស្សិត
                </td>
                <td class="p-2">{{ scoreSummary.student_response_count || 0 }}</td>
                <td class="p-2">{{ scoreSummary.student_limit || 0 }}</td>
                <td class="p-2">
                  <a-progress type="dashboard" :percent="studentPercent" :size="25" />
                </td>
              </tr>

              <!-- Management -->
              <tr>
                <td class="p-2 text-left">
                  <TeamOutlined style="color:#f59e0b" />
                  ថ្នាក់ដឹកនាំ
                </td>
                <td class="p-2">{{ scoreSummary.management_response_count || 0 }}</td>
                <td class="p-2">{{ scoreSummary.management_limit || 0 }}</td>
                <td class="p-2">
                  <a-progress type="dashboard" :percent="managementPercent" :size="25" />
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </a-card>

      <!-- Score Breakdown -->
      <a-card size="small" class="mt-4">
        <a-row :gutter="12">

          <!-- Student Avg -->
          <a-col :span="8">
            <div class="text-center">
              <a-typography-text type="secondary">និស្សិត</a-typography-text>
              <a-tooltip
                :title="scoreSummary.student_avg > 0 && multiplication
             ? `និស្សិត ${multiplication.student_multiplication} = ${(scoreSummary.student_avg * multiplication.student_multiplication).toFixed(2)}`
                  : 'មិនមានទិន្នន័យ'"
              >
                <a-statistic
                  :value="scoreSummary.student_avg || 0"
                  :precision="2"
                  :value-style="{ color: getScoreColor(scoreSummary.student_avg), fontSize: '20px' }"
                />
              </a-tooltip>
            </div>
          </a-col>

          <!-- Management Avg -->
          <a-col :span="8">
            <div class="text-center">
              <a-typography-text type="secondary">ថ្នាក់ដឹកនាំ</a-typography-text>
              <a-tooltip
                :title="scoreSummary.management_avg > 0 && multiplication
                  ? `ថ្នាក់ដឹកនាំ ×${multiplication.management_multiplication} = ${(scoreSummary.management_avg * multiplication.management_multiplication).toFixed(2)}`
                  : 'មិនមានទិន្នន័យ'"
              >
                <a-statistic
                  :value="scoreSummary.management_avg || 0"
                  :precision="2"
                  :value-style="{ color: getScoreColor(scoreSummary.management_avg), fontSize: '20px' }"
                />
              </a-tooltip>
            </div>
          </a-col>

          <!-- Combined Avg -->
          <a-col :span="8">
            <div class="text-center">
              <a-typography-text type="secondary">មធ្យមរួម</a-typography-text>
              <a-tooltip
                v-if="scoreSummary.student_avg > 0 && scoreSummary.management_avg > 0 && multiplication"
                :title="`(${scoreSummary.student_avg.toFixed(2)}×${multiplication.student_multiplication} + ${scoreSummary.management_avg.toFixed(2)}×${multiplication.management_multiplication}) ÷ ${multiplication.student_multiplication + multiplication.management_multiplication} = ${scoreSummary.combined_avg.toFixed(2)}`"
              >
                <a-statistic
                  :value="scoreSummary.combined_avg"
                  :precision="2"
                  :value-style="{
                    color: getScoreColor(scoreSummary.combined_avg),
                    fontSize: '24px',
                    fontWeight: 700
                  }"
                />
              </a-tooltip>
              <a-statistic
                v-else
                :value="scoreSummary.combined_avg || 0"
                :precision="2"
                :value-style="{
                  color: getScoreColor(scoreSummary.combined_avg || 0),
                  fontSize: '24px',
                  fontWeight: 700
                }"
              />
            </div>
          </a-col>
        </a-row>
      </a-card>

      <!-- Stats Grid -->
      <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-4 text-center">

        <div class="p-3 bg-black/5 dark:bg-white/5 rounded-lg">
          អ្នកចូលរួមសរុប
          <div class="text-xl font-black text-blue-500">
            {{ (scoreSummary.student_response_count || 0) + (scoreSummary.management_response_count || 0) }}
          </div>
        </div>

        <div class="p-3 bg-black/5 dark:bg-white/5 rounded-lg">
          ចំនួនសរុប
          <div class="text-xl font-black text-slate-700 dark:text-white">
            {{ (scoreSummary.student_limit || 0) + (scoreSummary.management_limit || 0) }}
          </div>
        </div>

        <div
          class="p-3 bg-black/5 dark:bg-white/5 rounded-lg cursor-pointer hover:bg-black/10 transition-colors"
          @click="handleSubjectClick"
        >
          មុខវិជ្ជាបង្រៀន
          <div class="text-xl font-black text-emerald-500">
            {{ scoreSummary?.total_subjects || 0 }}
          </div>
        </div>

        <div
          class="p-3 bg-black/5 dark:bg-white/5 rounded-lg cursor-pointer hover:bg-black/10 transition-colors"
          @click="handleClassClick"
        >
          ថ្នាក់បង្រៀន
          <div class="text-xl font-black text-emerald-500">
            {{ scoreSummary?.total_classes || 0 }}
          </div>
        </div>

      </div>

    </template>
  </div>
</template>

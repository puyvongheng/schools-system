<script setup>
import { ref, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { theme } from 'ant-design-vue'
import { router } from '@inertiajs/vue3'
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

const downloadPdf = () => {
  window.open(route('educational.transcript.show.pdf', props.student.id), '_blank')
}

const courseColumns = computed(() => [
  { title: t('subject'), dataIndex: 'subject', key: 'subject' },
  { title: t('score'), dataIndex: 'score', key: 'score', align: 'center', width: 80 },
  { title: t('grade'), dataIndex: 'grade', key: 'grade', align: 'center', width: 80 },
  { title: t('detail'), key: 'action', align: 'right', width: 80 }
])

const detailColumns = computed(() => [
  { title: t('type'), dataIndex: 'type', key: 'type' },
  { title: t('score'), dataIndex: 'score', key: 'score', align: 'right', width: 100 },
  { title: t('max'), dataIndex: 'max', key: 'max', align: 'right', width: 80 }
])

const isModalVisible = ref(false)
const selectedCourse = ref(null)

const openModal = course => {
  selectedCourse.value = course
  isModalVisible.value = true
}

const goToEvaluation = semester => {
  localStorage.setItem(
    'evaluation_context',
    JSON.stringify({
      academic_year_id: semester.academic_year_id,
      semester_id: semester.semester_id,
      major_degree_level_id: semester.major_degree_level_id,
      study_shift_id: semester.study_shift_id,
      year_level: semester.year_level
    })
  )
  router.visit(route('evaluation.custom', { slug: semester.evaluation_slug }))
}
</script>

<template>
  <AuthenticatedLayout
    :header-title="t('my_transcript')"
  >
    <a-space
      direction="vertical"
      :size="24"
      class="w-full"
    >

      <!-- Header -->
      <PageHeader
        :title="
          t('academic_operation_summary_kh') ||
          'Academic Summary'
        "
      >
        <template #title>
          <a-space align="center">
            <a-avatar
              :size="48"
              shape="square"
            >
              <template #icon>
                <SafetyCertificateOutlined />
              </template>
            </a-avatar>
            <a-typography-title
              :level="4"
              class="m-0"
            >
              {{ t('my_transcript') }}
            </a-typography-title>
          </a-space>
        </template>

        <template #extra>
          <Btn
            @click="downloadPdf"
            gradient="success"
            :icon-name="FilePdfOutlined"
            :text="t('download_pdf')"
          />
        </template>
      </PageHeader>

      <!-- Student Profile Card -->
      <a-card :bordered="false">
        <a-row :gutter="[24, 24]">
          <a-col :xs="24" :md="12" :lg="6">
            <a-statistic
              :title="t('student_name')"
              :value="student.name"
            >
              <template #prefix>
                <UserOutlined class="text-xs opacity-50 mr-2" />
              </template>
            </a-statistic>
          </a-col>
          <a-col :xs="24" :md="12" :lg="6">
            <a-statistic
              :title="t('student_id')"
              :value="student.code"
            >
              <template #prefix>
                <IdcardOutlined class="text-xs opacity-50 mr-2" />
              </template>
            </a-statistic>
          </a-col>
          <a-col :xs="24" :md="12" :lg="6">
            <a-statistic
              :title="t('major')"
              :value="student.major"
            >
              <template #prefix>
                <RocketOutlined class="text-xs opacity-50 mr-2" />
              </template>
            </a-statistic>
          </a-col>
          <a-col :xs="24" :md="12" :lg="6">
            <a-statistic
              :title="t('faculty')"
              :value="student.faculty"
            >
              <template #prefix>
                <BankOutlined class="text-xs opacity-50 mr-2" />
              </template>
            </a-statistic>
          </a-col>
        </a-row>
      </a-card>

      <a-row :gutter="[24, 24]">
        <!-- Academic History Timeline -->
        <a-col :xs="24" :lg="16">
          <a-space
            direction="vertical"
            :size="24"
            class="w-full"
          >
            <div
              v-for="yearGroup in academic_history"
              :key="yearGroup.year"
              class="year-section"
            >
              <div class="flex items-center gap-3 mb-6">
                <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
                <a-typography-title :level="4" class="m-0">
                  {{ t('academic_year_label') }} {{ yearGroup.year }}
                </a-typography-title>
              </div>

              <a-space direction="vertical" class="w-full" :size="20">
                <a-card
                  v-for="semester in yearGroup.semesters"
                  :key="semester.semester_name"
                  :bordered="false"
                  hoverable
                  class="semester-card"
                >
                  <template #title>
                    <div class="flex items-center justify-between flex-wrap gap-4">
                      <a-space>
                        <a-tag color="processing">{{ semester.semester_name }}</a-tag>
                        <a-tag v-if="semester.needs_evaluation || semester.no_evaluation_form" color="warning">
                          <template #icon><LockOutlined /></template>
                          {{ t('locked') }}
                        </a-tag>
                        <a-tag v-else color="success">
                          <template #icon><CheckCircleOutlined /></template>
                          {{ t('unlocked') }}
                        </a-tag>
                      </a-space>

                      <a-space :size="24">
                        <a-statistic
                          title="GPA"
                          :value="semester.gpa"
                          :value-style="{ color: '#10b981', fontSize: '1.25rem', fontWeight: 'bold' }"
                        />
                        <a-statistic
                          :title="t('credits')"
                          :value="semester.credits"
                          :value-style="{ color: token.colorPrimary, fontSize: '1.25rem', fontWeight: 'bold' }"
                        />
                      </a-space>
                    </div>
                  </template>

                  <!-- Content -->
                  <div v-if="semester.no_evaluation_form" class="empty-state-container">
                    <a-empty
                      :image="false"
                      description="សាលាមិនទាន់បានដាក់ឱ្យវាយតម្លៃគ្រូបង្រៀនសម្រាប់ឆមាសនេះនៅឡើយទេ។"
                    >
                      <template #image>
                        <HourglassOutlined style="font-size: 40px; color: #d1d5db" />
                      </template>
                    </a-empty>
                  </div>

                  <div v-else-if="semester.needs_evaluation" class="evaluation-required-container">
                    <a-space direction="vertical" align="center" class="w-full" :size="16">
                      <a-avatar :size="64" class="bg-warning-light">
                        <template #icon><ExclamationCircleOutlined class="text-warning" /></template>
                      </a-avatar>
                      <div class="text-center">
                        <a-typography-title :level="5">{{ t('evaluation_required') }}</a-typography-title>
                        <a-typography-text type="secondary">
                          {{ t('evaluation_required_desc') || 'Please evaluate all your teachers to unlock your academic results.' }}
                        </a-typography-text>
                      </div>
                      <Btn
                        @click="goToEvaluation(semester)"
                        gradient="primary"
                        :icon-name="CheckOutlined"
                        :text="t('go_to_evaluation')"
                      />
                    </a-space>
                  </div>

                  <a-table
                    v-else
                    :dataSource="semester.courses"
                    :columns="courseColumns"
                    :pagination="false"
                    rowKey="subject"
                    size="middle"
                  >
                    <template #bodyCell="{ column, record }">
                      <template v-if="column.key === 'subject'">
                        <a-typography-text strong>{{ record.subject }}</a-typography-text>
                      </template>
                      <template v-else-if="column.key === 'grade'">
                        <a-tag
                          :color="['A', 'A+'].includes(record.grade) ? 'success' : ['B', 'B+'].includes(record.grade) ? 'processing' : ['C', 'C+'].includes(record.grade) ? 'warning' : 'error'"
                        >
                          {{ record.grade }}
                        </a-tag>
                      </template>
                      <template v-else-if="column.key === 'action'">
                        <a-button
                          type="text"
                          @click="openModal(record)"
                        >
                          <template #icon><EyeOutlined /></template>
                        </a-button>
                      </template>
                    </template>
                  </a-table>
                </a-card>
              </a-space>
            </div>
          </a-space>
        </a-col>

        <!-- Sidebar Summary -->
        <a-col :xs="24" :lg="8">
          <a-space direction="vertical" :size="24" class="w-full sticky-sidebar">
            <div class="flex items-center gap-3 px-2">
              <div class="w-1.5 h-6 rounded-full bg-primary" :style="{ background: token.colorPrimary }"></div>
              <a-typography-title :level="5" class="m-0">{{ t('annual_summary') }}</a-typography-title>
            </div>

            <a-card
              v-for="year in academic_history"
              :key="'summary-' + year.year"
              :bordered="false"
              class="summary-card"
            >
              <div class="flex justify-between items-center mb-6">
                <a-typography-text strong>AY {{ year.year }}</a-typography-text>
                <a-tag color="default">{{ t('completed_semesters', { n: year.semester_count }) }}</a-tag>
              </div>

              <a-row :gutter="16">
                <a-col :span="12">
                  <div class="gpa-box">
                    <a-typography-text type="secondary" class="text-xs">{{ t('annual_gpa') }}</a-typography-text>
                    <a-typography-title :level="3" class="m-0 text-success">{{ year.annual_gpa }}</a-typography-title>
                  </div>
                </a-col>
                <a-col :span="12">
                  <div class="credit-box">
                    <a-typography-text type="secondary" class="text-xs">{{ t('total_credits') }}</a-typography-text>
                    <a-typography-title :level="3" class="m-0 text-primary" :style="{ color: token.colorPrimary }">{{ year.total_credits }}</a-typography-title>
                  </div>
                </a-col>
              </a-row>

              <a-divider />
              <div class="flex items-center justify-center gap-2 text-xs opacity-50">
                <CheckCircleOutlined class="text-success" />
                Academic Progress Complete
              </div>
            </a-card>
          </a-space>
        </a-col>
      </a-row>

      <!-- Score Breakdown Modal -->
      <a-modal
        v-model:open="isModalVisible"
        :footer="null"
        width="650px"
        centered
        :title="null"
      >
        <div v-if="selectedCourse" class="modal-content-wrapper">
          <div class="modal-header">
            <a-avatar :size="64" shape="square" class="bg-primary-light">
              <template #icon><BookOutlined class="text-primary" /></template>
            </a-avatar>
            <div>
              <a-typography-title :level="4" class="m-0">{{ selectedCourse.subject }}</a-typography-title>
              <a-typography-text type="secondary">Score Breakdown & Analysis</a-typography-text>
            </div>
          </div>

          <a-table
            :dataSource="selectedCourse.details"
            :columns="detailColumns"
            :pagination="false"
            size="middle"
          >
            <template #bodyCell="{ column, record }">
              <template v-if="column.key === 'score'">
                <a-typography-text strong class="text-success">{{ record.score }}</a-typography-text>
              </template>
            </template>
            <template #summary>
              <a-table-summary-row>
                <a-table-summary-cell :index="0" class="text-right">
                  <a-typography-text strong>{{ t('total_score') }}</a-typography-text>
                </a-table-summary-cell>
                <a-table-summary-cell :index="1" class="text-right">
                  <a-typography-text strong class="text-xl text-primary" :style="{ color: token.colorPrimary }">
                    {{ selectedCourse.score }}
                  </a-typography-text>
                </a-table-summary-cell>
                <a-table-summary-cell :index="2" />
              </a-table-summary-row>
            </template>
          </a-table>
        </div>
      </a-modal>

    </a-space>
  </AuthenticatedLayout>
</template>

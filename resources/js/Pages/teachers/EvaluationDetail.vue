<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'

import {
  LeftOutlined,
  TrophyOutlined,
  StarOutlined,
  BarChartOutlined,
  LineChartOutlined,
  UserOutlined,
  CalendarOutlined,
  FileTextOutlined
} from '@ant-design/icons-vue'

import VueApexCharts from 'vue3-apexcharts'

const props = defineProps({
  teacher: Object,
  criteriaBreakdown: Array,
  historyWithRanking: Array,
  filters: Object,
  options: Object
})

const selectedYear = ref(props.filters.academic_year_id)
const selectedSemester = ref(props.filters.semester_id)

const handleFilterChange = () => {
  router.get(
    route('dashboard.teachers.evaluation'),
    {
      academic_year_id: selectedYear.value,
      semester_id: selectedSemester.value
    },
    {
      preserveState: true,
      preserveScroll: true
    }
  )
}

const currentRanking = computed(() => {
  return props.historyWithRanking.find(
    h =>
      h.academic_year_id === props.filters.academic_year_id &&
      h.semester_id === props.filters.semester_id
  )
})

const filteredSemesters = computed(() => {
  if (!selectedYear.value) return []
  return props.options.semesters.filter(
    s => s.academic_year_id === selectedYear.value
  )
})

/* -------------------------------------------------------------------------- */
/*                                    Radar                                   */
/* -------------------------------------------------------------------------- */

const radarOptions = computed(() => ({
  chart: {
    type: 'radar',
    toolbar: {
      show: false
    }
  },

  labels: props.criteriaBreakdown.map(c => c.code),

  stroke: {
    width: 2
  },

  markers: {
    size: 4
  },

  yaxis: {
    min: 0,
    max: 5,
    tickAmount: 5
  },

  tooltip: {
    y: {
      formatter: val => `${val} / 5`
    }
  }
}))

const radarSeries = computed(() => [
  {
    name: 'Average Score',
    data: props.criteriaBreakdown.map(c =>
      parseFloat(c.avg_score)
    )
  }
])

/* -------------------------------------------------------------------------- */
/*                                   History                                  */
/* -------------------------------------------------------------------------- */

const historyOptions = computed(() => ({
  chart: {
    type: 'area',
    toolbar: {
      show: false
    }
  },

  stroke: {
    curve: 'smooth',
    width: 3
  },

  dataLabels: {
    enabled: true
  },

  xaxis: {
    categories: props.historyWithRanking.map(
      h => `${h.academic_year} ${h.semester}`
    )
  },

  yaxis: {
    min: 0,
    max: 5
  },

  fill: {
    type: 'gradient',
    gradient: {
      opacityFrom: 0.4,
      opacityTo: 0.1
    }
  }
}))

const historySeries = computed(() => [
  {
    name: 'Score',
    data: props.historyWithRanking.map(h => h.avg_score)
  }
])
</script>

<template>
  <AuthenticatedLayout
    :header-title="$t('evaluation_details')"
  >
    <a-space
      direction="vertical"
      :size="24"
      class="w-full pb-12"
    >

      <!-- Header -->
      <PageHeader
        :title="
          $t('performance_analytics') ||
          'Performance Analytics'
        "
        :sub-title="teacher.user_information?.full_name"
      >
        <template #extra>

          <a-space wrap>

            <!-- Back -->
            <Btn
              routeName="dashboard.teachers"
              :icon-name="LeftOutlined"
              :text="$t('back')"
              size="large"
            />

            <!-- Academic Year -->
            <a-select
              v-model:value="selectedYear"
              placeholder="Academic Year"
              style="width: 180px"
              @change="
                () => {
                  selectedSemester = null
                  handleFilterChange()
                }
              "
            >
              <a-select-option
                v-for="y in options.academicYears"
                :key="y.id"
                :value="y.id"
              >
                {{ y.name }}
              </a-select-option>
            </a-select>

            <!-- Semester -->
            <a-select
              v-model:value="selectedSemester"
              placeholder="Semester"
              style="width: 160px"
              @change="handleFilterChange"
              :disabled="!selectedYear"
            >
              <a-select-option
                v-for="s in filteredSemesters"
                :key="s.id"
                :value="s.id"
              >
                {{ s.name }}
              </a-select-option>
            </a-select>

          </a-space>
        </template>
      </PageHeader>

      <!-- Statistics -->
      <a-row :gutter="[24, 24]">

        <a-col :xs="24" :md="12" :xl="6">
          <a-card :bordered="false">
            <a-statistic
              title="Global Rank"
              :value="currentRanking?.rank || 'N/A'"
              prefix="#"
            >
              <template #prefix>
                <StarOutlined />
              </template>
            </a-statistic>
          </a-card>
        </a-col>

        <a-col :xs="24" :md="12" :xl="6">
          <a-card :bordered="false">
            <a-statistic
              title="Total Respondents"
              :value="
                currentRanking?.total_teachers || 0
              "
              suffix="Teachers"
            >
              <template #prefix>
                <TrophyOutlined />
              </template>
            </a-statistic>
          </a-card>
        </a-col>

        <a-col :xs="24" :md="12" :xl="6">
          <a-card :bordered="false">
            <a-statistic
              title="Average Score"
              :value="
                currentRanking?.avg_score || 0
              "
              suffix="/ 5"
            >
              <template #prefix>
                <BarChartOutlined />
              </template>
            </a-statistic>
          </a-card>
        </a-col>

        <a-col :xs="24" :md="12" :xl="6">
          <a-card :bordered="false">
            <a-statistic
              title="Teacher ID"
              :value="teacher.code"
            >
              <template #prefix>
                <UserOutlined />
              </template>
            </a-statistic>
          </a-card>
        </a-col>

      </a-row>

      <!-- Main Content -->
      <a-row :gutter="[24, 24]">

        <!-- Charts -->
        <a-col :xs="24" :xl="16">

          <a-space
            direction="vertical"
            :size="24"
            class="w-full"
          >

            <!-- Radar -->
            <a-card
              :bordered="false"
              title="Criteria Breakdown"
            >
              <a-row
                :gutter="[24, 24]"
                align="middle"
              >

                <!-- Chart -->
                <a-col :xs="24" :lg="16">
                  <VueApexCharts
                    type="radar"
                    height="380"
                    :options="radarOptions"
                    :series="radarSeries"
                  />
                </a-col>

                <!-- Summary -->
                <a-col :xs="24" :lg="8">

                  <a-list
                    :data-source="
                      criteriaBreakdown.slice(0, 5)
                    "
                    size="small"
                  >
                    <template #renderItem="{ item }">
                      <a-list-item>

                        <a-list-item-meta
                          :title="item.code"
                          :description="item.question"
                        />

                        <a-tag color="processing">
                          {{ item.avg_score }}
                        </a-tag>

                      </a-list-item>
                    </template>
                  </a-list>

                  <div
                    v-if="
                      criteriaBreakdown.length > 5
                    "
                    class="mt-3"
                  >
                    <a-typography-text
                      type="secondary"
                    >
                      And
                      {{
                        criteriaBreakdown.length - 5
                      }}
                      more criteria...
                    </a-typography-text>
                  </div>

                </a-col>

              </a-row>
            </a-card>

            <!-- History -->
            <a-card
              :bordered="false"
              title="Semester Trends"
            >
              <VueApexCharts
                type="area"
                height="350"
                :options="historyOptions"
                :series="historySeries"
              />
            </a-card>

          </a-space>

        </a-col>

        <!-- Sidebar -->
        <a-col :xs="24" :xl="8">

          <a-card
            :bordered="false"
            title="Ranking History"
          >

            <a-list
              :data-source="historyWithRanking"
              item-layout="horizontal"
            >
              <template #renderItem="{ item }">

                <a-list-item>

                  <a-list-item-meta
                    :title="
                      `${item.academic_year} - ${item.semester}`
                    "
                    :description="
                      `Rank #${item.rank}`
                    "
                  />

                  <a-space>

                    <span
                      v-if="item.rank <= 3"
                    >
                      🏆
                    </span>

                    <a-tag
                      :color="
                        item.avg_score >= 4
                          ? 'success'
                          : 'processing'
                      "
                    >
                      {{ item.avg_score }}/5
                    </a-tag>

                  </a-space>

                </a-list-item>

              </template>
            </a-list>

          </a-card>

        </a-col>

      </a-row>

    </a-space>
  </AuthenticatedLayout>
</template>

<style scoped>
:deep(.ant-card) {
  border-radius: 20px;
}

:deep(.ant-card-head-title) {
  font-weight: 700;
}

:deep(.apexcharts-tooltip) {
  border-radius: 12px;
}
</style>
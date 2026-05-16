<script setup>
import { reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import apexchart from 'vue3-apexcharts'

import PageHeader from '@/Pages/components/PageHeader.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

import {
  TrophyOutlined,
  BarChartOutlined,
  StarOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  FilePdfOutlined,
  ArrowLeftOutlined,
  ReloadOutlined,
  CalendarOutlined,
  SolutionOutlined,
  GlobalOutlined,
  PieChartOutlined,
  SafetyCertificateOutlined,
  DeploymentUnitOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  comparisonData: Array,
  trends: Array,
  academicYears: Array,
  semesters: Array,
  filters: Object
})

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null
})

// CHART DATA
const radarSeries = [{
  name: 'Average Score',
  data: props.comparisonData.map(item => parseFloat(item.avg_score).toFixed(2))
}]

const radarOptions = {
  chart: {
    toolbar: { show: false },
    dropShadow: { enabled: true, blur: 1, left: 1, top: 1 }
  },
  xaxis: {
    categories: props.comparisonData.map(item => item.name),
    labels: {
      style: { colors: '#94a3b8', fontSize: '10px' }
    }
  },
  colors: [token.value.colorPrimary],
  markers: { size: 4, strokeWidth: 2, hover: { size: 7 } },
  fill: { opacity: 0.15 },
  stroke: { width: 3 },
  plotOptions: {
    radar: {
      polygons: {
        strokeColors: '#e2e8f0',
        connectorColors: '#e2e8f0'
      }
    }
  }
}

const trendSeries = [{
  name: 'Global Avg',
  data: props.trends.map(t => parseFloat(t.avg_score).toFixed(2))
}]

const trendOptions = {
  chart: {
    toolbar: { show: false },
    zoom: { enabled: false },
    dropShadow: { enabled: true, color: '#000', top: 18, left: 7, blur: 10, opacity: 0.2 }
  },
  stroke: { curve: 'smooth', width: 4 },
  colors: ['#10b981'],
  xaxis: {
    categories: props.trends.map(t => t.year_name),
    labels: { style: { colors: '#94a3b8' } }
  },
  yaxis: {
    min: 0,
    max: 5,
    labels: { style: { colors: '#94a3b8' } }
  },
  markers: { size: 6, strokeWidth: 3, hover: { size: 9 } },
  grid: {
    borderColor: '#f1f5f9',
    row: { opacity: 0.5 }
  }
}

// COMPUTED
const globalTotalResponses = computed(() => {
  return props.comparisonData.reduce((sum, item) => sum + item.response_count, 0)
})

const globalAvgScore = computed(() => {
  if (props.comparisonData.length === 0) return '0.00'
  const sum = props.comparisonData.reduce((acc, item) => acc + parseFloat(item.avg_score), 0)
  return (sum / props.comparisonData.length).toFixed(2)
})

// HANDLERS
const handleFilter = () => {
  router.get(route('evaluation.reports.comparison'), filterData, {
    preserveState: true,
    replace: true
  })
}

const handleExport = format => {
  window.open(route('evaluation.reports.exportComparison', { ...filterData, format }), '_blank')
}

const resetFilters = () => {
  filterData.academic_year_id = null
  filterData.semester_id = null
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

const onYearChange = () => {
  filterData.semester_id = null
  handleFilter()
}
</script>

<template>
  <CollaborationOverlay page-key="evaluation-comparison" />

  <a-space
    direction="vertical"
    :size="24"
    class="w-full"
  >

    <!-- Header -->
    <PageHeader
      title="ការប្រៀបធៀបតាមមហាវិទ្យាល័យ (Faculty Comparison)"
    >
      <template #title>
        <a-space align="center">
          <a-avatar
            :size="48"
            shape="square"
          >
            <template #icon>
              <DeploymentUnitOutlined />
            </template>
          </a-avatar>
          <a-typography-title
            :level="4"
            class="m-0"
          >
            ការប្រៀបធៀបតាមមហាវិទ្យាល័យ
          </a-typography-title>
        </a-space>
      </template>

      <template #extra>
        <a-space wrap>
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
    <a-card :bordered="false">
      <a-row :gutter="[24, 24]" align="bottom">
        <a-col :xs="24" :sm="12" :md="10">
          <a-space direction="vertical" class="w-full" size="small">
            <a-typography-text type="secondary" class="text-xs">ឆ្នាំសិក្សា (Academic Year)</a-typography-text>
            <a-select
              v-model:value="filterData.academic_year_id"
              class="w-full"
              allow-clear
              @change="onYearChange"
              placeholder="Select Academic Year"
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
    </a-card>

    <!-- Visual Benchmarks -->
    <a-row :gutter="[24, 24]">
      <a-col :xs="24" :lg="12">
        <a-card :bordered="false" class="chart-card" title="Faculty Quality Benchmark">
          <template #extra>
            <PieChartOutlined class="opacity-30" />
          </template>
          <apexchart
            type="radar"
            height="350"
            :options="radarOptions"
            :series="radarSeries"
          />
        </a-card>
      </a-col>

      <a-col :xs="24" :lg="12">
        <a-card :bordered="false" class="chart-card" title="Institutional Quality Trend">
          <template #extra>
            <GlobalOutlined class="opacity-30" />
          </template>
          <apexchart
            type="line"
            height="350"
            :options="trendOptions"
            :series="trendSeries"
          />
        </a-card>
      </a-col>
    </a-row>

    <a-row :gutter="[24, 24]">
      <!-- Faculty Ranking List -->
      <a-col :xs="24" :lg="15">
        <a-card :bordered="false" title="Faculty Rankings">
          <div class="space-y-8">
            <div
              v-for="(item, index) in comparisonData"
              :key="item.id"
              class="faculty-item group"
            >
              <div class="flex items-center gap-6">
                <!-- Rank -->
                <div
                  class="rank-number"
                  :class="{
                    'gold': index === 0,
                    'silver': index === 1,
                    'bronze': index === 2
                  }"
                >
                  {{ index + 1 }}
                </div>

                <div class="flex-1">
                  <div class="flex items-center justify-between mb-2">
                    <a-typography-text strong class="text-base">{{ item.name }}</a-typography-text>
                    <div class="text-right">
                      <a-typography-text strong class="text-xl" :style="{ color: getScoreColor(item.avg_score) }">
                        {{ parseFloat(item.avg_score).toFixed(2) }}
                      </a-typography-text>
                      <a-typography-text type="secondary" class="text-[10px] ml-1">/ 5.00</a-typography-text>
                    </div>
                  </div>

                  <a-progress
                    :percent="item.avg_score * 20"
                    size="small"
                    :stroke-color="getScoreColor(item.avg_score)"
                    :show-info="false"
                    stroke-width="12"
                  />

                  <div class="flex items-center gap-4 mt-3">
                    <a-space :size="4">
                      <TeamOutlined class="text-[10px] opacity-40" />
                      <a-typography-text type="secondary" class="text-[10px] uppercase font-bold">{{ item.response_count }} Feedbacks</a-typography-text>
                    </a-space>
                    <a-divider type="vertical" />
                    <a-space :size="4">
                      <SafetyCertificateOutlined class="text-[10px] opacity-40" />
                      <a-typography-text type="secondary" class="text-[10px] uppercase font-bold">{{ item.total_points }} Points Earned</a-typography-text>
                    </a-space>
                  </div>
                </div>
              </div>
            </div>

            <a-empty v-if="comparisonData.length === 0" description="No comparison data available for this period" />
          </div>
        </a-card>
      </a-col>

      <!-- Best Performing Sidebar -->
      <a-col :xs="24" :lg="9">
        <a-space direction="vertical" :size="24" class="w-full">
          <!-- Top Faculty Card -->
          <a-card :bordered="false" class="best-performer-card">
            <div class="card-content">
              <a-typography-text class="label">Best Performing Faculty</a-typography-text>
              <a-typography-title :level="2" class="faculty-name">
                {{ comparisonData[0]?.name || 'N/A' }}
              </a-typography-title>
              
              <div class="stat-row">
                <div class="stat-item">
                  <TrophyOutlined class="stat-icon" />
                  <div>
                    <div class="stat-label">Avg Quality</div>
                    <div class="stat-value">{{ comparisonData[0] ? parseFloat(comparisonData[0].avg_score).toFixed(2) : '0.00' }}</div>
                  </div>
                </div>
              </div>
            </div>
            <TrophyOutlined class="floating-icon" />
          </a-card>

          <!-- Global Statistics -->
          <a-card :bordered="false" title="Global Insights">
            <a-space direction="vertical" class="w-full" :size="20">
              <div class="insight-box blue">
                <a-space align="start" :size="16">
                  <div class="icon-circle"><BarChartOutlined /></div>
                  <div>
                    <a-typography-text type="secondary" class="text-[10px] uppercase font-black tracking-widest block mb-1">Institution Participation</a-typography-text>
                    <div class="text-2xl font-black">{{ globalTotalResponses }}</div>
                    <a-typography-text type="secondary" class="text-xs">Evaluations Processed</a-typography-text>
                  </div>
                </a-space>
              </div>

              <div class="insight-box green">
                <a-space align="start" :size="16">
                  <div class="icon-circle"><StarOutlined /></div>
                  <div>
                    <a-typography-text type="secondary" class="text-[10px] uppercase font-black tracking-widest block mb-1">Global Quality Index</a-typography-text>
                    <div class="text-2xl font-black text-success">{{ globalAvgScore }}</div>
                    <a-typography-text type="secondary" class="text-xs">Out of 5.00 Total Score</a-typography-text>
                  </div>
                </a-space>
              </div>
            </a-space>
          </a-card>
        </a-space>
      </a-col>
    </a-row>

  </a-space>
</template>

<script>
export default {
  name: 'FacultyComparison'
}
</script>

<style scoped>
:deep(.ant-card) {
  border-radius: 24px;
}

.chart-card {
  height: 100%;
}

.faculty-item {
  padding: 1.5rem;
  border-radius: 24px;
  background: rgba(0, 0, 0, 0.02);
  transition: all 0.3s ease;
}

.faculty-item:hover {
  background: rgba(0, 0, 0, 0.04);
  transform: translateX(4px);
}

.rank-number {
  width: 3rem;
  height: 3rem;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 900;
  font-size: 1.25rem;
  background: #f1f5f9;
  color: #94a3b8;
  box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
}

.rank-number.gold { background: linear-gradient(135deg, #f59e0b, #fbbf24); color: white; }
.rank-number.silver { background: linear-gradient(135deg, #94a3b8, #cbd5e1); color: white; }
.rank-number.bronze { background: linear-gradient(135deg, #d97706, #f59e0b); color: white; }

.best-performer-card {
  background: linear-gradient(135deg, #4f46e5, #3b82f6);
  color: white;
  overflow: hidden;
  position: relative;
}

.best-performer-card .card-content {
  position: relative;
  z-index: 2;
  padding: 1.5rem;
}

.best-performer-card .label {
  color: rgba(255, 255, 255, 0.7);
  font-size: 10px;
  text-transform: uppercase;
  font-weight: 900;
  letter-spacing: 0.1em;
}

.best-performer-card .faculty-name {
  color: white !important;
  margin: 0.5rem 0 1.5rem 0 !important;
  font-weight: 900 !important;
  font-style: italic;
}

.best-performer-card .stat-item {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.best-performer-card .stat-icon {
  font-size: 2rem;
  background: rgba(255, 255, 255, 0.2);
  padding: 0.75rem;
  border-radius: 16px;
}

.best-performer-card .stat-label {
  font-size: 10px;
  opacity: 0.7;
}

.best-performer-card .stat-value {
  font-size: 1.75rem;
  font-weight: 900;
}

.best-performer-card .floating-icon {
  position: absolute;
  right: -1rem;
  bottom: -1rem;
  font-size: 10rem;
  color: rgba(255, 255, 255, 0.05);
  transform: rotate(-15deg);
}

.insight-box {
  padding: 1.5rem;
  border-radius: 24px;
  border: 1px solid transparent;
}

.insight-box.blue {
  background: #f0f7ff;
  border-color: #e0f2fe;
}

.insight-box.green {
  background: #f0fdf4;
  border-color: #dcfce7;
}

.insight-box .icon-circle {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
}

.insight-box.blue .icon-circle { background: #3b82f6; }
.insight-box.green .icon-circle { background: #10b981; }

.text-success { color: #10b981; }

:deep(.ant-progress-inner) {
  background-color: rgba(0,0,0,0.05) !important;
}

.dark .faculty-item { background: rgba(255, 255, 255, 0.03); }
.dark .faculty-item:hover { background: rgba(255, 255, 255, 0.06); }
.dark .rank-number { background: #1e293b; color: #475569; }
.dark .insight-box.blue { background: rgba(59, 130, 246, 0.05); border-color: rgba(59, 130, 246, 0.1); }
.dark .insight-box.green { background: rgba(16, 185, 129, 0.05); border-color: rgba(16, 185, 129, 0.1); }
.dark :deep(.ant-progress-inner) { background-color: rgba(255, 255, 255, 0.05) !important; }
</style>

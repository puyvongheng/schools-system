<script setup>
import { reactive, computed, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Deferred } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import apexchart from 'vue3-apexcharts'
import { isDarkMode } from '@/theme/store/theme'

import PageHeader from '@/Pages/components/PageHeader.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'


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
  DeploymentUnitOutlined,
  PrinterOutlined
} from '@ant-design/icons-vue'
import PrintReportLayout from './components/PrintReportLayout.vue'

const { t } = useI18n()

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
const barSeries = computed(() => [
  {
    name: 'ពិន្ទុមធ្យម (Avg Score)',
    data: (props.comparisonData || []).map(item => parseFloat(item.avg_score).toFixed(2))
  },
  {
    name: 'និស្សិតចូលរួម % (Student Participation %)',
    data: (props.comparisonData || []).map(item => item.student_limit > 0 ? Math.round((item.student_response_count / item.student_limit) * 100) : 0)
  },
  {
    name: 'ថ្នាក់ដឹកនាំចូលរួម % (Mgt Participation %)',
    data: (props.comparisonData || []).map(item => item.management_limit > 0 ? Math.round((item.management_response_count / item.management_limit) * 100) : 0)
  }
])

const barOptions = computed(() => {
  const isDark = isDarkMode.value
  const textColor = isDark ? '#e2e8f0' : '#64748b'
  const gridColor = isDark ? '#334155' : '#f1f5f9'
  const axisColor = isDark ? '#94a3b8' : '#64748b'
  const tooltipBg = isDark ? '#1e293b' : '#fff'
  const tooltipText = isDark ? '#e2e8f0' : '#000'
  
  return {
    chart: {
      type: 'bar',
      stacked: false,
      background: isDark ? '#0f172a' : '#fff',




      toolbar: { 
        show: true,
        tools: {
          download: true,
          selection: false,
          zoom: false,
          zoomin: false,
          zoomout: false,
          pan: false,
          reset: false
        },
        export: {
          csv: {
            columnDelimiter: ',',
            headerCategory: 'category',
            headerValue: 'value',
            dateFormatter(timestamp) {
              return new Date(timestamp).toDateString()
            }
          },
          svg: {
            filename: 'chart.svg',
          },
          png: {
            filename: 'chart.png',
          }
        }
      },
      animations: {
        enabled: true,
        easing: 'easeinout',
        speed: 800,
        animateGradually: {
          enabled: true,
          delay: 150
        }
      }
    },
    colors: ['#4f46e5', '#10b981', '#f59e0b'],
    plotOptions: {
      bar: {
        horizontal: false,
        columnWidth: '65%',

        borderRadius: 0,
        dataLabels: {
          position: 'top'
        },
        distributed: false
      }
    },

       // ថែម Title នៅត្រង់នេះ
  title: {
    text: 'Faculty Quality Benchmark', // ឈ្មោះ Title
    align: 'left', // អាចដូរជា 'center' ឬ 'right'
    offsetX: 0,
    offsetY: 0,
    floating: false,
    style: {
      fontSize: '18px',
      fontWeight: 'bold',
      fontFamily: 'Kantumruy Pro, sans-serif', // ប្រើ Font ខ្មែរឱ្យសមរម្យ
      color: '#263238'
    },
  },

    dataLabels: {
      enabled: true,
      offsetY: -25,
      style: {
        fontSize: '11px',
        fontWeight: 600,
        colors: isDark ? ['#93c5fd', '#86efac', '#fcd34d'] : ['#4f46e5', '#10b981', '#f59e0b']
      },
      formatter: function(val, { seriesIndex }) {
        if (seriesIndex === 0) {
          return val.toFixed(2);
        } else {
          return val + '%';
        }
      }
    },
    stroke: {
      show: true,
      width: 1,
      colors: isDark ? ['#1e293b'] : ['#fff']
    },
    xaxis: {
      categories: (props.comparisonData || []).map(item => item.name),
      labels: {
        style: { colors: textColor, fontSize: '12px', fontWeight: 600 }
      },
      axisBorder: { color: isDark ? '#334155' : '#e2e8f0' },
      axisTicks: { color: isDark ? '#334155' : '#e2e8f0' },
    },
    yaxis: {
      min: 0,
      max: 100,
      title: {
        text: 'តម្លៃ (Value)',
        style: { color: axisColor, fontWeight: 700 }
      },
      labels: { style: { colors: textColor, fontWeight: 600 } }
    },
    grid: {
      borderColor: gridColor,
      strokeDashArray: 4,
      xaxis: { lines: { show: false } },
      yaxis: { lines: { show: true } }
    },
    legend: {
      position: 'top',
      horizontalAlign: 'right',
      offsetY: -10,
      itemMargin: { horizontal: 10, vertical: 0 },
      markers: { radius: 6 },
      labels: { colors: textColor }
    },
    fill: {
      opacity: 0.85,
      type: 'solid'
    },
    tooltip: {
      shared: true,
      intersect: false,
      theme: isDark ? 'dark' : 'light',
      style: { fontSize: '12px' },
      y: {
        formatter: function (y, { seriesIndex }) {
          if (typeof y !== "undefined") {
            if (seriesIndex === 0) {
              return y.toFixed(2) + " ពិន្ទុ/5";
            } else {
              return y.toFixed(0) + "%";
            }
          }
          return y;
        }
      }
    },
    states: {
      hover: {
        filter: {
          type: 'darken',
          value: isDark ? 0.15 : 0.15
        }
      },
      active: {
        filter: {
          type: 'darken',
          value: isDark ? 0.25 : 0.25
        }
      }
    }
  }
})



// COMPUTED
const globalTotalResponses = computed(() => {
  return (props.comparisonData || []).reduce((sum, item) => sum + item.response_count, 0)
})

const globalAvgScore = computed(() => {
  const data = props.comparisonData || [];
  if (data.length === 0) return '0.00'
  const sum = data.reduce((acc, item) => acc + parseFloat(item.avg_score), 0)
  return (sum / data.length).toFixed(2)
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

const selectedAcademicYearName = computed(() => {
  const item = props.academicYears?.find(y => Number(y.id) === Number(filterData.academic_year_id));
  return item ? item.name : '';
});

const selectedSemesterName = computed(() => {
  const item = props.semesters?.find(s => Number(s.id) === Number(filterData.semester_id));
  return item ? t('semester_num', { num: item.name }) : '';
});

const getGrade = (score) => {
  const s = parseFloat(score);
  if (s >= 4.5) return t('grade_a');
  if (s >= 4.0) return t('grade_b');
  if (s >= 3.0) return t('grade_c');
  if (s >= 2.0) return t('grade_d');
  return t('grade_f');
};

const handlePrint = () => {
  window.print();
};
</script>

<template>
    <CollaborationOverlay page-key="evaluation-comparison" />


      <!-- Header -->
      <PageHeader
        :title="t('faculty_comparison_title')" >
        <template #extra>
            <a-space>
              <PdfExporter 
                :pdf-url="route('evaluation.reports.exportComparison', { ...filterData, format: 'xlsx' })" 
                :show-drawer="false"
              >
                <template #button-label>Export Excel</template>
              </PdfExporter>

              <PdfExporter 
                :pdf-url="route('evaluation.reports.exportComparison', { ...filterData, format: 'pdf' })" 
                :show-drawer="true"
              >
                <template #button-label>Export PDF</template>
              </PdfExporter>
            </a-space>

      

     
        </template>
      </PageHeader>

      <Deferred :data="['comparisonData']">
        <template #fallback>
          <div class="p-8 space-y-4">
            <a-skeleton active :paragraph="{ rows: 8 }" />
          </div>
        </template>
    <!-- Filters -->
      <a-row :gutter="[24, 24]" align="bottom">
        <a-col :xs="24" :sm="12" :md="10">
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
                {{ y.name }} 
              </a-select-option>
            </a-select>
          </a-space>
        </a-col>
        <a-col :xs="24" :sm="12" :md="10">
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
              <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
            </a-select>
          </a-space>
        </a-col>

        <a-col :xs="24" :md="4">
          <a-button block @click="resetFilters">
            <template #icon><ReloadOutlined /></template>
            {{ t('reset') }}
          </a-button>
        </a-col>
      </a-row>
      <br>

    <!-- Visual Benchmarks -->
    <a-row :gutter="[24, 24]">
      <a-col :xs="24" :lg="24">
       
          <apexchart
            type="bar"
            height="400"
            :options="barOptions"
            :series="barSeries"
          />
      </a-col>
    </a-row>

      <!-- Faculty Ranking List -->
        <a-card :bordered="false" :title="t('faculty_comparison_title')">
          <div class="space-y-8">
            <div
              v-for="(item, index) in (comparisonData || [])"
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

                  <div class="flex flex-col gap-3 mt-3">
                    <!-- Students -->
                    <div class="flex items-center gap-4">
                      <a-space :size="4">
                        <TeamOutlined class="text-[10px] opacity-40" style="color: #10b981;" />
                        <a-tooltip :title="`ភាគរយចូលរួម: ${item.student_limit > 0 ? ((item.student_response_count / item.student_limit) * 100).toFixed(1) : 0}%`">
                          <a-typography-text type="secondary" class="text-[10px] uppercase font-bold cursor-help">និស្សិតចូលរួម: {{ item.student_response_count }} / {{ item.student_limit || 0 }}</a-typography-text>
                        </a-tooltip>
                      </a-space>
                      <a-progress v-if="item.student_limit > 0" :percent="Math.round((item.student_response_count / item.student_limit) * 100)" size="small" style="width: 80px; margin-bottom: 0;" :show-info="false" stroke-color="#10b981" />
                      <a-divider type="vertical" />
                      <template v-if="item.student_limit > 0">
                        <a-tag :color="(item.student_response_count / item.student_limit) >= 0.5 ? 'success' : ((item.student_response_count / item.student_limit) >= 0.3 ? 'warning' : 'error')" class="!m-0 text-[10px]">
                          {{ (item.student_response_count / item.student_limit) >= 0.5 ? 'គួរឲ្យទុកចិត្ត' : ((item.student_response_count / item.student_limit) >= 0.3 ? 'អាចប្រើបាន' : 'មិនគ្រប់គ្រាន់') }}
                        </a-tag>
                      </template>
                      <template v-else>
                        <a-tag color="default" class="!m-0 text-[10px]">N/A</a-tag>
                      </template>
                    </div>

                    <!-- Management -->
                    <div class="flex items-center gap-4">
                      <a-space :size="4">
                        <TeamOutlined class="text-[10px] opacity-40" style="color: #f59e0b;" />
                        <a-tooltip :title="`ភាគរយចូលរួម: ${item.management_limit > 0 ? ((item.management_response_count / item.management_limit) * 100).toFixed(1) : 0}%`">
                          <a-typography-text type="secondary" class="text-[10px] uppercase font-bold cursor-help">ថ្នាក់ដឹកនាំចូលរួម: {{ item.management_response_count }} / {{ item.management_limit || 0 }}</a-typography-text>
                        </a-tooltip>
                      </a-space>
                      <a-progress v-if="item.management_limit > 0" :percent="Math.round((item.management_response_count / item.management_limit) * 100)" size="small" style="width: 80px; margin-bottom: 0;" :show-info="false" stroke-color="#f59e0b" />
                      <a-divider type="vertical" />
                      <template v-if="item.management_limit > 0">
                        <a-tag :color="(item.management_response_count / item.management_limit) >= 0.5 ? 'success' : ((item.management_response_count / item.management_limit) >= 0.3 ? 'warning' : 'error')" class="!m-0 text-[10px]">
                          {{ (item.management_response_count / item.management_limit) >= 0.5 ? 'គួរឲ្យទុកចិត្ត' : ((item.management_response_count / item.management_limit) >= 0.3 ? 'អាចប្រើបាន' : 'មិនគ្រប់គ្រាន់') }}
                        </a-tag>
                      </template>
                      <template v-else>
                        <a-tag color="default" class="!m-0 text-[10px]">N/A</a-tag>
                      </template>
                      
                      <a-divider type="vertical" />
                      <a-space :size="4">
                        <SafetyCertificateOutlined class="text-[10px] opacity-40" />
                        <a-typography-text type="secondary" class="text-[10px] uppercase font-bold">{{ t('points_earned') }}: {{ item.total_points }}</a-typography-text>
                      </a-space>
                    </div>
                  </div>


                </div>
              </div>
            </div>

            <a-empty v-if="comparisonData?.length === 0" :description="t('no_ranking_data')" />
          </div>
        </a-card>

      </Deferred>
  <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
  <Deferred :data="['comparisonData']">
    <template #fallback>
      <div class="hidden"></div>
    </template>
  <PrintReportLayout
    :title="t('comparison_print_title')"
    :sub-title="[
      selectedAcademicYearName ? t('academic_year_prefix', { year: selectedAcademicYearName }) : '',
      selectedSemesterName ? `${selectedSemesterName}` : ''
    ].filter(Boolean).join(' | ')"
    :faculty-name="''"
  >
    <!-- Summary Section -->
    <div class="print-section mb-6">
      <h3 class="section-title mb-4">I. {{ t('comparison_summary_title') }}</h3>
      <table class="print-table w-full">
        <thead>
          <tr>
            <th>{{ t('global_quality_index') }}</th>
            <th>{{ t('evaluations_count') }}</th>
            <th>{{ t('best_faculty') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td class="text-center font-bold" style="font-size: 14px; color: #10b981;">
              {{ globalAvgScore }} / 5.00
            </td>
            <td class="text-center font-bold" style="font-size: 14px;">
              {{ globalTotalResponses }}
            </td>
            <td class="text-center font-bold" style="font-size: 13px; color: #3b82f6;">
              {{ comparisonData?.[0]?.name || 'N/A' }} ({{ comparisonData?.[0] ? parseFloat(comparisonData[0].avg_score).toFixed(2) : '0.00' }} / 5.00)
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Comparative Table -->
    <div class="print-section mb-12">
      <h3 class="section-title mb-4">II. {{ t('faculty_comparison_title') }}</h3>
      <table class="print-table w-full">
        <thead>
          <tr>
            <th style="width: 80px;">{{ t('rank_label') }}</th>
            <th>{{ t('faculty') }}</th>
            <th style="width: 130px;">និស្សិតចូលរួម</th>
            <th style="width: 100px;">ស្ថានភាព</th>
            <th style="width: 130px;">ថ្នាក់ដឹកនាំចូលរួម</th>
            <th style="width: 100px;">ស្ថានភាព</th>
            <th style="width: 150px;">{{ t('points_earned') }}</th>
            <th style="width: 150px;">{{ t('average_label') }}</th>
            <th style="width: 150px;">{{ t('grade_label') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in (comparisonData || [])" :key="item.id">
            <td class="text-center font-bold">
              {{ index === 0 ? '🏆 ' + t('rank_num_prefix', { num: 1 }) : index === 1 ? '🥈 ' + t('rank_num_prefix', { num: 2 }) : index === 2 ? '🥉 ' + t('rank_num_prefix', { num: 3 }) : t('rank_num_prefix', { num: index + 1 }) }}
            </td>
            <td class="font-bold">{{ item.name }}</td>
            <td class="text-center" style="font-size: 11px;">{{ item.student_response_count }} / {{ item.student_limit || 0 }}</td>
            <td class="text-center">
              <span v-if="item.student_limit > 0" :class="['print-badge', (item.student_response_count / item.student_limit) >= 0.5 ? 'gold-badge' : 'red-badge']" style="font-size: 10px;">
                 {{ (item.student_response_count / item.student_limit) >= 0.5 ? 'គួរឲ្យទុកចិត្ត' : ((item.student_response_count / item.student_limit) >= 0.3 ? 'អាចប្រើបាន' : 'មិនគ្រប់គ្រាន់') }}
              </span>
              <span v-else class="print-badge" style="background:#f1f5f9; color:#94a3b8; font-size: 10px;">N/A</span>
            </td>
            <td class="text-center" style="font-size: 11px;">{{ item.management_response_count }} / {{ item.management_limit || 0 }}</td>
            <td class="text-center">
              <span v-if="item.management_limit > 0" :class="['print-badge', (item.management_response_count / item.management_limit) >= 0.5 ? 'gold-badge' : 'red-badge']" style="font-size: 10px;">
                 {{ (item.management_response_count / item.management_limit) >= 0.5 ? 'គួរឲ្យទុកចិត្ត' : ((item.management_response_count / item.management_limit) >= 0.3 ? 'អាចប្រើបាន' : 'មិនគ្រប់គ្រាន់') }}
              </span>
              <span v-else class="print-badge" style="background:#f1f5f9; color:#94a3b8; font-size: 10px;">N/A</span>
            </td>
            <td class="text-center">{{ item.total_points }}</td>
            <td class="text-center font-bold" style="color: #2563eb;">{{ parseFloat(item.avg_score).toFixed(2) }} / 5.00</td>
            <td class="text-center">
              <span :class="['print-badge', parseFloat(item.avg_score) >= 4.0 ? 'gold-badge' : 'red-badge']">
                {{ getGrade(item.avg_score) }}
              </span>
            </td>
          </tr>
          <tr v-if="comparisonData?.length === 0">
            <td colspan="6" class="text-center py-4 text-slate-400">{{ t('no_data') }}</td>
          </tr>
          <tr v-if="summaryData" style="background-color: #f8fafc; border-top: 2px solid #cbd5e1;">
            <td colspan="2" class="text-right font-bold" style="padding-right: 16px;">
              សរុប (មហាវិទ្យាល័យ: {{ summaryData.totalFaculties }})
            </td>
            <td class="text-center font-bold" style="font-size: 11px;">
              {{ summaryData.studentResponse }} / {{ summaryData.studentLimit }}
            </td>
            <td class="text-center font-bold" style="color: #10b981; font-size: 11px;">
              {{ summaryData.studentPercent }}
            </td>
            <td class="text-center font-bold" style="font-size: 11px;">
              {{ summaryData.managementResponse }} / {{ summaryData.managementLimit }}
            </td>
            <td class="text-center font-bold" style="color: #10b981; font-size: 11px;">
              {{ summaryData.managementPercent }}
            </td>
            <td class="text-center font-bold">
              {{ summaryData.totalPoints }}
            </td>
            <td class="text-center font-bold" style="color: #2563eb;">
              {{ summaryData.avgScore }} / 5.00
            </td>
            <td class="text-center font-bold">
              <span :class="['print-badge', parseFloat(summaryData.avgScore) >= 4.0 ? 'gold-badge' : 'red-badge']">
                {{ summaryData.grade }}
              </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </PrintReportLayout>
  </Deferred>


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

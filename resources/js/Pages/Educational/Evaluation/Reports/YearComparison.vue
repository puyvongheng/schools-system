<script setup>
import { reactive, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Deferred } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import apexchart from 'vue3-apexcharts'
import { isDarkMode } from '@/theme/store/theme'

import PageHeader from '@/Pages/components/PageHeader.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'

import {
  CalendarOutlined,
  SolutionOutlined,
  ReloadOutlined
} from '@ant-design/icons-vue'
import PrintReportLayout from './components/PrintReportLayout.vue'
import { usePermission } from '@/Pages/Permissions/usePermission'

const { t } = useI18n()
const { hasPermission } = usePermission()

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
  academic_year_id: props.filters?.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters?.semester_id ? parseInt(props.filters.semester_id) : null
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
  }
])

const barOptions = computed(() => {
  const isDark = isDarkMode.value
  const textColor = isDark ? '#e2e8f0' : '#64748b'
  const gridColor = isDark ? '#334155' : '#f1f5f9'
  const axisColor = isDark ? '#94a3b8' : '#64748b'
  
  return {
    chart: {
      type: 'bar',
      stacked: false,
      background: isDark ? '##0f172a' : '#fbfdfe',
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
        }
      },
    },
    colors: ['#4f46e5', '#10b981'],
    plotOptions: {
      bar: {
        horizontal: false,
        columnWidth: '50%',
        borderRadius: 0,
        dataLabels: {
          position: 'top'
        }
      }
    },
    title: {
      text: 'ការប្រៀបធៀបតាមឆ្នាំសិក្សា (Yearly Benchmark)',
      align: 'left',
      style: {
        fontSize: '18px',
        fontWeight: 'bold',
        fontFamily: 'Kantumruy Pro, sans-serif',
        color: '#263238'
      },
    },
    dataLabels: {
      enabled: true,
      offsetY: -25,
      style: {
        fontSize: '11px',
        fontWeight: 600,
        colors: isDark ? ['#93c5fd', '#86efac'] : ['#4f46e5', '#10b981']
      },
      formatter: function(val, { seriesIndex }) {
        if (seriesIndex === 0) {
          return val.toFixed(2);
        } else {
          return val + '%';
        }
      }
    },
    xaxis: {
      categories: (props.comparisonData || []).map(item => item.name),
      labels: {
        style: { colors: textColor, fontSize: '12px', fontWeight: 600 }
      }
    },
    yaxis: [
      {
        min: 0,
        max: 5,
        tickAmount: 5,
        title: {
          text: 'ពិន្ទុមធ្យម (Avg Score / 5)',
          style: { color: isDark ? '#93c5fd' : '#4f46e5', fontWeight: 700 }
        },
        labels: { style: { colors: textColor, fontWeight: 600 } }
      },
      {
        min: 0,
        max: 100,
        opposite: true,
        title: {
          text: 'ភាគរយចូលរួម (%)',
          style: { color: axisColor, fontWeight: 700 }
        },
        labels: { style: { colors: textColor, fontWeight: 600 } }
      }
    ],
    grid: {
      borderColor: gridColor,
      strokeDashArray: 4,
    },
    legend: {
      position: 'top',
      horizontalAlign: 'right',
      offsetY: -10
    },
    tooltip: {
      shared: true,
      intersect: false,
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
    }
  }
})

// COMPUTED
const globalTotalResponses = computed(() => {
  return (props.comparisonData || []).reduce((sum, item) => sum + item.student_response_count, 0)
})

const globalAvgScore = computed(() => {
  const data = props.comparisonData || [];
  if (data.length === 0) return '0.00'
  const sum = data.reduce((acc, item) => acc + parseFloat(item.avg_score), 0)
  return (sum / data.length).toFixed(2)
})

// HANDLERS
const handleFilter = () => {
  router.get(route('evaluation.reports.yearComparison'), filterData, {
    preserveState: true,
    replace: true
  })
}

const resetFilters = () => {
  filterData.academic_year_id = null
  filterData.semester_id = null
  handleFilter()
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
</script>

<template>
    <CollaborationOverlay page-key="evaluation-year-comparison" />

      <!-- Header -->
      <PageHeader title="របាយការណ៍ប្រៀបធៀបតាមឆ្នាំសិក្សា">
        <template #extra>
            <!-- Exports to be implemented later -->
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

      </Deferred>

  <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
  <Deferred :data="['comparisonData']">
    <template #fallback>
      <div class="hidden"></div>
    </template>
  <PrintReportLayout
    title="របាយការណ៍ប្រៀបធៀបតាមឆ្នាំសិក្សា"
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
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Comparative Table -->
    <div class="print-section mb-12">
      <h3 class="section-title mb-4">II. ការប្រៀបធៀបតាមឆ្នាំសិក្សា</h3>
      <table class="print-table w-full">
        <thead>
          <tr>
            <th style="width: 80px;">{{ t('rank_label') }}</th>
            <th>ឆ្នាំសិក្សា</th>
            <th style="width: 130px;">និស្សិតចូលរួម</th>
            <th style="width: 100px;">ស្ថានភាព</th>
            <th style="width: 150px;">{{ t('points_earned') }}</th>
            <th style="width: 150px;">{{ t('average_label') }}</th>
            <th style="width: 150px;">{{ t('grade_label') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in (comparisonData || [])" :key="item.id">
            <td class="text-center font-bold">
              {{ index + 1 }}
            </td>
            <td class="font-bold">{{ item.name }}</td>
            <td class="text-center" style="font-size: 11px;">{{ item.student_response_count }} / {{ item.student_limit || 0 }}</td>
            <td class="text-center">
              <span v-if="item.student_limit > 0" :class="['print-badge', (item.student_response_count / item.student_limit) >= 0.5 ? 'gold-badge' : 'red-badge']" style="font-size: 10px;">
                 {{ (item.student_response_count / item.student_limit) >= 0.5 ? 'គួរឲ្យទុកចិត្ត' : ((item.student_response_count / item.student_limit) >= 0.3 ? 'អាចប្រើបាន' : 'មិនគ្រប់គ្រាន់') }}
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
        </tbody>
      </table>
    </div>
  </PrintReportLayout>
  </Deferred>

</template>

<script>
export default {
  name: 'YearComparison'
}
</script>

<style scoped>
:deep(.ant-card) {
  border-radius: 24px;
}
.print-badge {
  padding: 4px 8px;
  border-radius: 12px;
  display: inline-block;
  font-weight: 600;
}
.gold-badge {
  background-color: #fef3c7;
  color: #d97706;
}
.red-badge {
  background-color: #fee2e2;
  color: #ef4444;
}
</style>

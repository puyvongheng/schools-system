<script setup>
import { reactive, computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import dayjs from 'dayjs'
import apexchart from "vue3-apexcharts"

import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

import {
  CalendarOutlined,
  SolutionOutlined,
  ReloadOutlined,
  BarChartOutlined,
  QuestionCircleOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  academicYears: Array,
  semesters: Array,
  criteriaList: Array,
  filters: Object,
  chartData: Object,
  teacherData: Array,
})

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
  criteria_id: props.filters.criteria_id ? parseInt(props.filters.criteria_id) : null
})

const filteredSemesters = computed(() => {
  if (!filterData.academic_year_id) return []
  return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id))
})

const handleFilter = () => {
  router.get(route('evaluation.reports.criteria'), filterData, {
    preserveState: true,
    replace: true
  })
}

const onYearChange = () => {
  filterData.semester_id = null
  handleFilter()
}

const resetFilters = () => {
  filterData.academic_year_id = null
  filterData.semester_id = null
  filterData.criteria_id = null
  handleFilter()
}

const columns = [
  {
    title: 'ល.រ',
    key: 'index',
    width: 60,
    align: 'center',
  },
  {
    title: 'គ្រូបង្រៀន (Teacher)',
    dataIndex: 'name',
    key: 'name',
  },
  {
    title: 'ចំនួនវាយតម្លៃ (Responses)',
    dataIndex: 'response_count',
    key: 'response_count',
    align: 'center',
  },
  {
    title: 'ពិន្ទុមធ្យម (Avg Score)',
    dataIndex: 'avg_score',
    key: 'avg_score',
    align: 'center',
  },
  {
    title: 'និទ្ទេស (Grade)',
    dataIndex: 'grade',
    key: 'grade',
    align: 'center',
  }
];

// CHART OPTIONS
const barOptions = computed(() => {
  const dark = isDarkMode.value;
  const text = dark ? '#e2e8f0' : '#64748b';
  const grid = dark ? '#334155' : '#f1f5f9';
  
  return {
    chart: {
      type: 'bar',
      background: 'transparent',
      toolbar: { show: false },
      animations: { enabled: true, easing: 'easeinout', speed: 700 }
    },
    colors: ['#3b82f6'],
    plotOptions: {
      bar: { 
        borderRadius: 4, 
        columnWidth: '45%', 
        distributed: true, 
        dataLabels: { position: 'top' } 
      }
    },
    dataLabels: {
      enabled: true,
      offsetY: -20,
      style: { fontSize: '12px', fontWeight: 700, colors: [dark ? '#e2e8f0' : '#64748b'] },
      formatter: val => val + ' នាក់'
    },
    stroke: { show: true, width: 1, colors: ['transparent'] },
    xaxis: {
      categories: props.chartData?.categories || [],
      labels: { style: { fontSize: '12px', fontWeight: 600, colors: text } },
      axisBorder: { color: grid }, 
      axisTicks: { color: grid }
    },
    yaxis: {
      title: { text: 'ចំនួនគ្រូ (Teacher Count)', style: { color: text } },
      labels: { 
        style: { colors: text, fontWeight: 600 },
        formatter: val => Math.round(val)
      }
    },
    grid: { borderColor: grid, strokeDashArray: 4, yaxis: { lines: { show: true } } },
    legend: { show: false },
    tooltip: { 
      theme: dark ? 'dark' : 'light', 
      y: { formatter: val => val + ' នាក់' } 
    }
  };
});

const getScoreColor = score => {
  if (score >= 4.5) return '#10b981'
  if (score >= 4.0) return '#3b82f6'
  if (score >= 3.0) return '#f59e0b'
  return '#ef4444'
}
</script>

<template>
  <PageHeader title="របាយការណ៍តាមលក្ខខណ្ឌវិនិច្ឆ័យ (Criteria Performance Report)" />

  <!-- Filters -->
  <a-row :gutter="[24, 24]" align="bottom" class="mb-6">
    <a-col :xs="24" :sm="8" :md="6">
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

    <a-col :xs="24" :sm="8" :md="6">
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

    <a-col :xs="24" :sm="16" :md="8">
      <a-space direction="vertical" class="w-full" size="small">
        <a-typography-text type="secondary" class="text-xs">លក្ខខណ្ឌវិនិច្ឆ័យ (Criteria)</a-typography-text>
        <a-select
          v-model:value="filterData.criteria_id"
          class="w-full"
          allow-clear
          show-search
          :filter-option="(input, option) => (option?.label ?? '').toLowerCase().includes(input.toLowerCase())"
          @change="handleFilter"
          placeholder="Select Criteria"
        >
          <template #prefix><QuestionCircleOutlined class="opacity-50" /></template>
          <a-select-option v-for="c in criteriaList" :key="c.id" :value="c.id" :label="`${c.code} - ${c.question}`">
            <strong>{{ c.code }}</strong> - {{ c.question }}
          </a-select-option>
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

  <!-- Empty State if no criteria selected -->
  <a-card v-if="!filterData.criteria_id" class="!rounded-3xl shadow-sm h-[400px] flex items-center justify-center">
    <a-empty description="សូមជ្រើសរើសលក្ខខណ្ឌវិនិច្ឆ័យ (Please select a criteria first)" />
  </a-card>

  <template v-else>
    <a-row :gutter="[24, 24]">
      <!-- Chart Column -->
      <a-col :xs="24" :lg="8">
        <a-card :bordered="false" title="របាយការណ៍ចំនួនគ្រូតាមពិន្ទុ" class="!rounded-3xl shadow-sm h-full">
          <template #extra><BarChartOutlined class="opacity-30" /></template>
          <div class="h-[350px]">
            <apexchart 
              v-if="chartData && chartData.series[0].data.some(val => val > 0)" 
              type="bar" 
              height="100%" 
              :options="barOptions" 
              :series="chartData.series" 
            />
            <div v-else class="h-full flex items-center justify-center">
              <a-empty description="គ្មានទិន្នន័យ (No Data)" />
            </div>
          </div>
        </a-card>
      </a-col>

      <!-- Table Column -->
      <a-col :xs="24" :lg="16">
        <a-card :bordered="false" title="បញ្ជីគ្រូបង្រៀន (Teacher List)" class="!rounded-3xl shadow-sm h-full">
          <a-table 
            :columns="columns" 
            :data-source="teacherData" 
            :row-key="record => record.id"
            :pagination="{ pageSize: 10 }"
            size="middle"
          >
            <template #bodyCell="{ column, record, index }">
              <!-- Index -->
              <template v-if="column.key === 'index'">
                <span class="text-slate-400">{{ index + 1 }}</span>
              </template>

              <!-- Teacher Name -->
              <template v-if="column.key === 'name'">
                <AvatarTable
                  :avatar="record.avatar"
                  :first-name="record.name"
                  :size="32"
                />
                <div class="text-xs text-slate-500 mt-1">{{ record.code }}</div>
              </template>

              <!-- Average Score -->
              <template v-if="column.key === 'avg_score'">
                <a-statistic
                  :value="record.avg_score"
                  :precision="2"
                  :value-style="{
                    color: getScoreColor(record.avg_score),
                    fontSize: '16px',
                    fontWeight: 700
                  }"
                />
              </template>

              <!-- Grade -->
              <template v-if="column.key === 'grade'">
                <a-tag :color="record.grade_color" class="m-0 border-0 font-bold px-3 py-1">
                  {{ record.grade }}
                </a-tag>
              </template>
            </template>
          </a-table>
        </a-card>
      </a-col>
    </a-row>
  </template>
</template>

<script setup>
import { reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import dayjs from 'dayjs'
import apexchart from "vue3-apexcharts"

import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'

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
  SafetyCertificateOutlined,
  TeamOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  teacher: Object,
  evaluations: Array,
  criteriaBreakdown: Array,
  classBreakdown: Array,
  subjectBreakdown: Array,
  scoreSummary: Object,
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
  if (!props.scoreSummary) return '0.00'
  return props.scoreSummary.combined_avg.toFixed(2)
})

const getScoreColor = score => {
  if (score >= 4.5) return '#10b981'
  if (score >= 4.0) return '#3b82f6'
  if (score >= 3.0) return '#f59e0b'
  return '#ef4444'
}

const hasGoodPoints = computed(() => props.evaluations.some(e => e.good_points))
const hasImprovements = computed(() => props.evaluations.some(e => e.improvements))


// MATRIX COMPUTED PROPERTIES

const buildMatrixGroups = (evalsArray) => {
  const groups = {};
  
  evalsArray.forEach(ev => {
    let subjectName = 'N/A';
    if (ev.form && ev.form.teachers) {
      const pivot = ev.form.teachers.find(t => Number(t.id) === Number(props.teacher.id))?.pivot;
      if (pivot && props.subjectBreakdown) {
        const subj = props.subjectBreakdown.find(s => Number(s.subject_id) === Number(pivot.subject_id));
        if (subj) subjectName = subj.subject_name;
      }
    }
    
    let title = 'មុខវិជ្ជា៖ ' + subjectName;
    if (ev.form && ev.form.evaluator_type === 'student') {
        let yearSem = '';
        if (ev.form.major_degree_level?.major) {
            yearSem += ev.form.major_degree_level.major.name + ' ';
        }
        if (ev.form.year_level) yearSem += 'Year ' + ev.form.year_level + ' ';
        if (ev.form.study_shift) yearSem += 'Shift ' + ev.form.study_shift.name;
        title = title + (yearSem ? ' (' + yearSem.trim() + ')' : '');
    }

    if (!groups[title]) {
      groups[title] = { title, evaluations: [] };
    }
    groups[title].evaluations.push(ev);
  });

  return Object.values(groups).map(grp => {
    // Collect unique questions (criteria)
    const qMap = {};
    grp.evaluations.forEach(ev => {
      ev.scores.forEach(s => {
        if (s.criteria) {
          qMap[s.criteria.id] = s.criteria;
        }
      });
    });
    
    // Sort questions by code/id
    const questions = Object.values(qMap).sort((a, b) => {
        const numA = parseInt(a.code.replace(/[^0-9]/g, '')) || a.id;
        const numB = parseInt(b.code.replace(/[^0-9]/g, '')) || b.id;
        return numA - numB;
    });

    questions.forEach((q, i) => {
        q.indexStr = (i + 1).toString().padStart(2, '0');
    });

    // Build rows
    const rows = grp.evaluations.map(ev => {
      const scores = {};
      let total = 0;
      let count = 0;
      ev.scores.forEach(s => {
        scores[s.criteria_id] = s.score;
        total += Number(s.score);
        count++;
      });
      return {
        id: ev.id,
        scores,
        average: count > 0 ? total / count : 0
      };
    });

    // Calculate column stats (counts and averages)
    const colStats = {};
    questions.forEach(q => {
      let sum = 0;
      let total = 0;
      let counts = { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 };
      
      rows.forEach(r => {
        const score = Number(r.scores[q.id]);
        if (!isNaN(score) && score > 0) {
          sum += score;
          total++;
          const roundedScore = Math.round(score);
          if (counts[roundedScore] !== undefined) {
              counts[roundedScore]++;
          }
        }
      });
      colStats[q.id] = {
          sum,
          total,
          counts,
          average: total > 0 ? sum / total : 0
      };
    });

    // Overall Average for the group
    let grandTotal = 0;
    let grandCount = 0;
    rows.forEach(r => {
        if (r.average > 0) {
            grandTotal += r.average;
            grandCount++;
        }
    });
    const overallAverage = grandCount > 0 ? grandTotal / grandCount : 0;

    return {
      title: grp.title,
      questions,
      rows,
      colStats,
      overallAverage
    };
  });
};

const studentMatrixGroups = computed(() => {
  const studentEvals = props.evaluations.filter(e => !e.form || e.form.evaluator_type === 'student' || !e.form.evaluator_type);
  return buildMatrixGroups(studentEvals);
});

const managementMatrixGroups = computed(() => {
  const managementEvals = props.evaluations.filter(e => e.form && e.form.evaluator_type === 'management');
  return buildMatrixGroups(managementEvals);
});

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

const studentCriteria = computed(() => Object.values(props.criteriaBreakdown || []).filter(item => item.evaluator_type === 'student'));
const managementCriteria = computed(() => Object.values(props.criteriaBreakdown || []).filter(item => item.evaluator_type === 'management'));

const studentRadarSeries = computed(() => [{
  name: 'ពិន្ទុមធ្យម (Avg Score)',
  data: studentCriteria.value.map(item => parseFloat(item.avg_score).toFixed(2))
}]);

const studentRadarOptions = computed(() => ({
  chart: { 
    type: 'radar', 
    toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } },
    dropShadow: { enabled: true, color: '#000', top: 5, left: 0, blur: 5, opacity: 0.1 }
  },
  xaxis: {
    categories: studentCriteria.value.map(item => item.code),
    labels: { style: { fontSize: '11px', fontWeight: 600, colors: studentCriteria.value.map(() => '#10b981') } }
  },
  yaxis: { min: 0, max: 5, show: false },
  stroke: { width: 3, colors: ['#10b981'] },
  fill: { opacity: 0.3, colors: ['#10b981'] },
  markers: { size: 5, colors: ['#fff'], strokeColors: ['#10b981'], strokeWidth: 3, hover: { size: 8 } }
}));

const managementRadarSeries = computed(() => [{
  name: 'ពិន្ទុមធ្យម (Avg Score)',
  data: managementCriteria.value.map(item => parseFloat(item.avg_score).toFixed(2))
}]);

const managementRadarOptions = computed(() => ({
  chart: { 
    type: 'radar', 
    toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } },
    dropShadow: { enabled: true, color: '#000', top: 5, left: 0, blur: 5, opacity: 0.1 }
  },
  xaxis: {
    categories: managementCriteria.value.map(item => item.code),
    labels: { style: { fontSize: '11px', fontWeight: 600, colors: managementCriteria.value.map(() => '#f59e0b') } }
  },
  yaxis: { min: 0, max: 5, show: false },
  stroke: { width: 3, colors: ['#f59e0b'] },
  fill: { opacity: 0.3, colors: ['#f59e0b'] },
  markers: { size: 5, colors: ['#fff'], strokeColors: ['#f59e0b'], strokeWidth: 3, hover: { size: 8 } }
}));

const subjectBarSeries = computed(() => [{
  name: 'Average Score',
  type: 'area',
  data: Object.values(props.subjectBreakdown || []).map(item => parseFloat(item.avg_score).toFixed(2))
}]);

const subjectBarOptions = computed(() => ({
  chart: { 
    type: 'area', 
    toolbar: { 
      show: true,
      tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false }
    },
    dropShadow: { enabled: true, color: '#000', top: 10, left: 0, blur: 8, opacity: 0.05 }
  },
  xaxis: {
    categories: Object.values(props.subjectBreakdown || []).map(item => item.subject_code),
    labels: { style: { fontSize: '11px', fontWeight: 600, colors: '#64748b' } },
    axisBorder: { show: false },
    axisTicks: { show: false },
  },
  yaxis: { 
    min: 0, max: 5,
    labels: { style: { colors: '#3b82f6', fontWeight: 600 } }
  },
  colors: ['#3b82f6'],
  stroke: { width: 4, curve: 'smooth' },
  fill: {
    type: 'gradient',
    gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.0, stops: [0, 90, 100] }
  },
  markers: { size: 5, colors: ['#fff'], strokeColors: ['#3b82f6'], strokeWidth: 3, hover: { size: 8 } },
  grid: { borderColor: '#f1f5f9', strokeDashArray: 4 }
}));

const scoreBarSeries = computed(() => [{
  name: 'Average Score',
  data: [
    props.scoreSummary?.student_avg ? parseFloat(props.scoreSummary.student_avg).toFixed(2) : 0,
    props.scoreSummary?.management_avg ? parseFloat(props.scoreSummary.management_avg).toFixed(2) : 0,
    props.scoreSummary?.combined_avg ? parseFloat(props.scoreSummary.combined_avg).toFixed(2) : 0
  ]
}]);

const scoreBarOptions = computed(() => ({
  chart: { 
    type: 'bar', 
    toolbar: { 
      show: true,
      tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false }
    },
    dropShadow: { enabled: true, color: '#000', top: 5, left: 0, blur: 5, opacity: 0.05 }
  },
  xaxis: {
    categories: ['និស្សិត (Students)', 'ថ្នាក់ដឹកនាំ (Management)', 'មធ្យមរួម (Overall)'],
    labels: { style: { fontSize: '11px', fontWeight: 600, colors: '#64748b' } },
    axisBorder: { show: false },
    axisTicks: { show: false }
  },
  yaxis: { 
    min: 0, max: 5,
    labels: { style: { colors: '#64748b', fontWeight: 600 } }
  },
  colors: ['#10b981', '#f59e0b', '#3b82f6'],
  plotOptions: {
    bar: { 
      borderRadius: 6, 
      columnWidth: '45%', 
      distributed: true,
      dataLabels: { position: 'top' }
    }
  },
  dataLabels: {
    enabled: true,
    formatter: function (val) {
      return Number(val).toFixed(2);
    },
    offsetY: -20,
    style: {
      fontSize: '12px',
      colors: ["#64748b"]
    }
  },
  grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
  legend: { show: false }
}));

// Donut Charts for Criteria

const studentDonutSeries = computed(() => studentCriteria.value.map(item => parseFloat(item.avg_score)));
const studentDonutOptions = computed(() => ({
  labels: studentCriteria.value.map(item => item.code),
  chart: { 
    fontFamily: 'inherit',
    toolbar: { 
      show: true, 
      tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false }
    }
  },
  plotOptions: { pie: { donut: { size: '72%', labels: { show: true, name: { show: true, fontSize: '10px', color: '#64748b' }, value: { show: true, fontSize: '16px', fontWeight: 'bold', formatter: (val) => Number(val).toFixed(2) } } } } },
  stroke: { width: 0 },
  dataLabels: { enabled: false },
  legend: { position: 'bottom', fontSize: '11px', fontWeight: 600 },
  tooltip: {
    y: {
      formatter: function (val, { dataPointIndex }) {
        const item = studentCriteria.value[dataPointIndex];
        return val.toFixed(2) + " (" + item.question + ")";
      }
    }
  }
}));

const managementDonutSeries = computed(() => managementCriteria.value.map(item => parseFloat(item.avg_score)));
const managementDonutOptions = computed(() => ({
  labels: managementCriteria.value.map(item => item.code),
  chart: { 
    fontFamily: 'inherit',
    toolbar: { 
      show: true, 
      tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false }
    }
  },
  plotOptions: { pie: { donut: { size: '72%', labels: { show: true, name: { show: true, fontSize: '10px', color: '#64748b' }, value: { show: true, fontSize: '16px', fontWeight: 'bold', formatter: (val) => Number(val).toFixed(2) } } } } },
  stroke: { width: 0 },
  dataLabels: { enabled: false },
  legend: { position: 'bottom', fontSize: '11px', fontWeight: 600 },
  tooltip: {
    y: {
      formatter: function (val, { dataPointIndex }) {
        const item = managementCriteria.value[dataPointIndex];
        return val.toFixed(2) + " (" + item.question + ")";
      }
    }
  }
}));

const classBarSeries = computed(() => [{
  name: 'Average Score',
  type: 'area',
  data: Object.values(props.classBreakdown || []).map(item => parseFloat(item.avg_score).toFixed(2))
}]);

const classBarOptions = computed(() => ({
  chart: { 
    type: 'area', 
    toolbar: { 
      show: true,
      tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false }
    },
    dropShadow: { enabled: true, color: '#000', top: 10, left: 0, blur: 8, opacity: 0.05 }
  },
  xaxis: {
    categories: Object.values(props.classBreakdown || []).map(item => item.form_title),
    labels: { style: { fontSize: '10px', fontWeight: 600, colors: '#64748b' } },
    axisBorder: { show: false },
    axisTicks: { show: false },
  },
  yaxis: { 
    min: 0, max: 5,
    labels: { style: { colors: '#10b981', fontWeight: 600 } }
  },
  colors: ['#10b981'],
  stroke: { width: 4, curve: 'smooth' },
  fill: {
    type: 'gradient',
    gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.0, stops: [0, 90, 100] }
  },
  markers: { size: 5, colors: ['#fff'], strokeColors: ['#10b981'], strokeWidth: 3, hover: { size: 8 } },
  grid: { borderColor: '#f1f5f9', strokeDashArray: 4 }
}));
const filteredSemesters = computed(() => {
  if (!filterData.academic_year_id) return []
  return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id))
})

const onYearChange = () => {
  filterData.semester_id = null
  handleFilter()
}

const getExportUrl = (format) => {
  let url = route('evaluation.reports.teacher.export', props.teacher.id) + '?format=' + format;
  if (filterData.academic_year_id) url += '&academic_year_id=' + filterData.academic_year_id;
  if (filterData.semester_id) url += '&semester_id=' + filterData.semester_id;
  return url;
}
</script>

<template>
  <CollaborationOverlay page-key="evaluation-teacher-analysis" />



    <PageHeader
      :title="`តារាងក្រាហ្វិក៖ ${teacher.name}`"
    >
      <template #extra>
        <PdfExporter 
          :pdf-url="getExportUrl('pdf')" 
          :show-drawer="true" 
        />
        
        <PdfExporter 
          :pdf-url="getExportUrl('xlsx')" 
          :show-drawer="false" 
        />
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
          <a-card  :body-style="{ padding: 0 }">
            <div class="h-[100px]" :style="{ background: `linear-gradient(135deg, ${token.colorPrimary}, ${token.colorPrimary}CC)` }"></div>
            <div class="px-8 pb-8 -mt-[50px] relative z-10">
                <AvatarTable
                  :avatar="teacher.avatar"
                  :first-name="teacher.name"
                  :size="100"
                />
              
              <div class="text-center mt-4 mb-8 cursor-pointer hover:opacity-80 transition-opacity" @click="router.get(`/teachers/${teacher.id}`)">
                <a-typography-title :level="4" class="m-0 hover:text-blue-600 transition-colors">{{ teacher.name }}</a-typography-title>
                <a-typography-text type="secondary" class="text-xs uppercase tracking-widest font-bold hover:text-blue-500 transition-colors">
                  <IdcardOutlined class="mr-1" /> {{ teacher.code }}
                </a-typography-text>
              </div>

                    <a-row :gutter="16">
                <a-col :span="12">
                    <a-card size="small">
                        <a-statistic
                            title="Responses"
                            :value="evaluations.length"
                            :value-style="{
                                color: token.colorPrimary
                            }"
                        />
                    </a-card>
                </a-col>

                <a-col :span="12">
                    <a-card size="small">
                        <a-statistic
                            title="Combined Avg"
                            :value="scoreSummary?.combined_avg || 0"
                            :precision="2"
                            :value-style="{
                                color: getScoreColor(scoreSummary?.combined_avg || 0)
                            }"
                        />
                    </a-card>
                </a-col>
            </a-row>


              <!-- Participation Section -->
          

                <div v-if="scoreSummary">

    <!-- Title -->


    <!-- TABLE -->
    <div class="overflow-x-auto">
        <table class="w-full  text-center border-collapse">

            <thead>
                <tr class="border-b border-slate-200 dark:border-slate-600">
                    <th class="p-2">ប្រភេទ</th>
                    <th class="p-2 ">អ្នកចូលរួម</th>
                    <th class="p-2 ">សរុប</th>
                    <th class="p-2 ">%</th>
                    <th class="p-2 ">វឌ្ឍនភាព</th>
                </tr>
            </thead>

            <tbody>

                <!-- Student -->
                <tr class="border-b border-slate-100 dark:border-slate-800 hover:bg-black/5 dark:hover:bg-white/5 transition">
                    <td class="p-2 text-left">
                        <span class="inline-flex items-center gap-2">
                            <TeamOutlined style="color:#10b981" />
                            និស្សិត
                        </span>
                    </td>

                    <td class="p-2">
                        <span class="px-2 py-1 rounded bg-blue-500/10 text-blue-500 font-bold">
                            {{ scoreSummary.student_response_count }}
                        </span>
                    </td>

                    <td class="p-2">
                        <span class="px-2 py-1 rounded bg-gray-500/10">
                            {{ scoreSummary.student_limit || 0 }}
                        </span>
                    </td>

                    <td class="p-2 font-bold">
                        {{
                            scoreSummary.student_limit
                            ? Math.round(
                                scoreSummary.student_response_count /
                                scoreSummary.student_limit * 100
                            )
                            : 0
                        }}%
                    </td>

                    <td class="p-2">
                        <div class="w-full bg-gray-200 dark:bg-gray-700 h-2 overflow-hidden">
                            <div
                                class="h-2 bg-emerald-500 transition-all"
                                :style="{
                                    width: (scoreSummary.student_limit
                                        ? (scoreSummary.student_response_count /
                                           scoreSummary.student_limit) * 100
                                        : 0) + '%'
                                }"
                            ></div>
                        </div>
                    </td>
                </tr>

                <!-- Management -->
                <tr class="hover:bg-black/5 dark:hover:bg-white/5 transition">
                    <td class="p-2 text-left">
                        <span class="inline-flex items-center gap-2">
                            <TeamOutlined style="color:#f59e0b" />
                            ថ្នាក់ដឹកនាំ
                        </span>
                    </td>

                    <td class="p-2">
                        <span class="px-2 py-1 rounded bg-blue-500/10 text-blue-500 font-bold">
                            {{ scoreSummary.management_response_count }}
                        </span>
                    </td>

                    <td class="p-2">
                        <span class="px-2 py-1 rounded bg-gray-500/10">
                            {{ scoreSummary.management_limit || 0 }}
                        </span>
                    </td>

                    <td class="p-2 font-bold">
                        {{
                            scoreSummary.management_limit
                            ? Math.round(
                                scoreSummary.management_response_count /
                                scoreSummary.management_limit * 100
                            )
                            : 0
                        }}%
                    </td>

                    <td class="p-2">
                        <div class="w-full bg-gray-200 dark:bg-gray-700  h-2 overflow-hidden">
                            <div
                                class="h-2 bg-amber-500 transition-all"
                                :style="{
                                    width: (scoreSummary.management_limit
                                        ? (scoreSummary.management_response_count /
                                           scoreSummary.management_limit) * 100
                                        : 0) + '%'
                                }"
                            ></div>
                        </div>
                    </td>
                </tr>

            </tbody>
        </table>
    </div>

    <!-- TOTAL -->
    <div class="mt-4 grid grid-cols-2 gap-4 text-center">

        <div class="p-3 bg-black/5 dark:bg-white/5">
            <div class="text-[10px]  text-slate-400 font-bold">
                អ្នកចូលរួមសរុប
            </div>
            <div class="text-xl font-black text-blue-500">
                {{
                    (scoreSummary.student_response_count || 0) +
                    (scoreSummary.management_response_count || 0)
                }}
            </div>
        </div>

        <div class="p-3  bg-black/5 dark:bg-white/5">
            <div class="text-[10px] uppercase text-slate-400 font-bold">
                ចំនួនសរុប
            </div>
            <div class="text-xl font-black text-slate-700 dark:text-white">
                {{
                    (scoreSummary.student_limit || 0) +
                    (scoreSummary.management_limit || 0)
                }}
            </div>
        </div>

    </div>

</div>



              <!-- Score Breakdown -->
           <a-card
    v-if="scoreSummary"
    size="small"
    class="mt-4"
>
    <template #title>
        <span>ពិន្ទុទទួលបាន (Score Breakdown)</span>
    </template>

    <a-row :gutter="12">
        <!-- Student -->
        <a-col :span="8">
            <div class="text-center">
                <a-typography-text type="secondary">
                    និស្សិត
                </a-typography-text>

                <a-tooltip
                    :title="
                        scoreSummary.student_avg > 0
                            ? `និស្សិត ×3 = ${(scoreSummary.student_avg * 3).toFixed(2)}`
                            : 'មិនមានទិន្នន័យ'
                    "
                >
                    <a-statistic
                        :value="scoreSummary.student_avg || 0"
                        :precision="2"
                        :value-style="{
                            color: getScoreColor(scoreSummary.student_avg),
                            fontSize: '20px'
                        }"
                    />
                </a-tooltip>

            
            </div>
        </a-col>

        <!-- Management -->
        <a-col :span="8">
            <div class="text-center">
                <a-typography-text type="secondary">
                    ថ្នាក់ដឹកនាំ
                </a-typography-text>

                <a-tooltip
                    :title="
                        scoreSummary.management_avg > 0
                            ? `ថ្នាក់ដឹកនាំ ×5 = ${(scoreSummary.management_avg * 5).toFixed(2)}`
                            : 'មិនមានទិន្នន័យ'
                    "
                >
                    <a-statistic
                        :value="scoreSummary.management_avg || 0"
                        :precision="2"
                        :value-style="{
                            color: getScoreColor(scoreSummary.management_avg),
                            fontSize: '20px'
                        }"
                    />
                </a-tooltip>

            </div>
        </a-col>

        <!-- Combined -->
        <a-col :span="8">
            <div class="text-center">
                <a-typography-text type="secondary">
                    មធ្យមរួម
                </a-typography-text>

                <a-tooltip
                    v-if="
                        scoreSummary.student_avg > 0 &&
                        scoreSummary.management_avg > 0
                    "
                    :title="`(${scoreSummary.student_avg.toFixed(2)}×3 + ${scoreSummary.management_avg.toFixed(2)}×5) ÷ 8 = ${scoreSummary.combined_avg.toFixed(2)}`"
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

            </div>
        </a-col>

 
    </a-row>
</a-card>

      
            </div>
          </a-card>
        </div>
      </a-col>


      <!-- Right Analysis Column -->
      <a-col :xs="24" :lg="16">
        <a-space direction="vertical" :size="24" class="w-full">
          
          <!-- Criteria Radar Charts -->
          <a-row :gutter="[24, 24]" class="mb-6">
            <a-col :xs="24" :md="12">
              <a-card :bordered="false" title="ក្រាហ្វិកតាមលក្ខខណ្ឌ (និស្សិត)" class="!rounded-3xl shadow-sm h-full">
                <template #extra><PieChartOutlined class="opacity-30" /></template>
                <div class="h-[350px]">
                  <apexchart v-if="studentRadarSeries[0].data.length" type="radar" height="100%" :options="studentRadarOptions" :series="studentRadarSeries" />
                  <div v-else class="h-full flex items-center justify-center"><a-empty description="គ្មានទិន្នន័យ (No Data)" /></div>
                </div>
              </a-card>
            </a-col>
            <a-col :xs="24" :md="12">
              <a-card :bordered="false" title="ក្រាហ្វិកតាមលក្ខខណ្ឌ (ថ្នាក់ដឹកនាំ)" class="!rounded-3xl shadow-sm h-full">
                <template #extra><PieChartOutlined class="opacity-30" /></template>
                <div class="h-[350px]">
                  <apexchart v-if="managementRadarSeries[0].data.length" type="radar" height="100%" :options="managementRadarOptions" :series="managementRadarSeries" />
                  <div v-else class="h-full flex items-center justify-center"><a-empty description="គ្មានទិន្នន័យ (No Data)" /></div>
                </div>
              </a-card>
            </a-col>
          </a-row>

          <!-- Criteria Donut Charts -->
          <a-row :gutter="[24, 24]" class="mb-6">
            <a-col :xs="24" :md="12">
              <a-card :bordered="false" title="លក្ខខណ្ឌនិស្សិត (Student Questions)" class="!rounded-3xl shadow-sm h-full">
                <template #extra><PieChartOutlined class="opacity-30" /></template>
                <div class="h-[320px] flex items-center justify-center">
                  <apexchart v-if="studentDonutSeries.length" type="donut" width="100%" height="320" :options="studentDonutOptions" :series="studentDonutSeries" />
                  <a-empty v-else description="គ្មានទិន្នន័យ (No Data)" />
                </div>
              </a-card>
            </a-col>
            <a-col :xs="24" :md="12">
              <a-card :bordered="false" title="លក្ខខណ្ឌថ្នាក់ដឹកនាំ (Management Questions)" class="!rounded-3xl shadow-sm h-full">
                <template #extra><PieChartOutlined class="opacity-30" /></template>
                <div class="h-[320px] flex items-center justify-center">
                  <apexchart v-if="managementDonutSeries.length" type="donut" width="100%" height="320" :options="managementDonutOptions" :series="managementDonutSeries" />
                  <a-empty v-else description="គ្មានទិន្នន័យ (No Data)" />
                </div>
              </a-card>
            </a-col>
          </a-row>

          <!-- Score Breakdown Chart -->
          <a-card :bordered="false" title="ពិន្ទុទទួលបាន (Score Breakdown)" class="!rounded-3xl shadow-sm mb-6">
            <template #extra><BarChartOutlined class="opacity-30" /></template>
            <div class="h-[350px]">
              <apexchart type="bar" height="100%" :options="scoreBarOptions" :series="scoreBarSeries" />
            </div>
          </a-card>

          <!-- Subject Bar Chart -->
          <a-card :bordered="false" title="ក្រាហ្វិកតាមមុខវិជ្ជា (Subject Performance Chart)" class="!rounded-3xl shadow-sm">
            <template #extra><BarChartOutlined class="opacity-30" /></template>
            <div class="h-[350px]">
              <apexchart type="area" height="100%" :options="subjectBarOptions" :series="subjectBarSeries" />
            </div>
          </a-card>

          <!-- Class Bar Chart -->
          <a-card :bordered="false" title="ក្រាហ្វិកតាមថ្នាក់ (Class Performance Chart)" class="!rounded-3xl shadow-sm">
            <template #extra><RocketOutlined class="opacity-30" /></template>
            <div class="h-[350px]">
              <apexchart type="area" height="100%" :options="classBarOptions" :series="classBarSeries" />
            </div>
          </a-card>

        </a-space>
      </a-col>
    </a-row>
</template>
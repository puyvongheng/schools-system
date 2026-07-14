<script setup>
import { reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import dayjs from 'dayjs'
import apexchart from "vue3-apexcharts"

import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
    import TeacherEvaluationCard from '@/Pages/Educational/Evaluation/components/TeacherEvaluationCard.vue'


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

import { usePermission } from '@/Pages/Permissions/usePermission'

const { useToken } = theme
const { token } = useToken()
const { hasPermission } = usePermission()

const props = defineProps({
  teacher: Object,
  evaluations: Array,
  criteriaBreakdown: Array,
  classBreakdown: Array,
  subjectBreakdown: Array,
  scoreSummary: Object,
  academicYears: Array,
  semesters: Array,
  filters: Object,
  multiplication: Object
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

const buildBarOptions = (color, categories, maxScore = 5) => computed(() => {
  const dark = isDarkMode.value;
  const text = dark ? '#e2e8f0' : '#64748b';
  const grid = dark ? '#334155' : '#f1f5f9';
  return {
    chart: {
      type: 'bar',
      stacked: false,
      background: dark ? '##0f172a' : '#fbfdfe',

      toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } },
      animations: { enabled: true, easing: 'easeinout', speed: 700 }
    },
    colors: [color],
    plotOptions: {
      bar: { horizontal: false, columnWidth: '55%', 
      borderRadius: 0, 
      dataLabels: { 
          orientation: 'vertical',

        position: 'top' }, distributed: false }
        
    },

 

    dataLabels: {
enabled: false,
      offsetY: -20,
      style: { fontSize: '11px', fontWeight: 700, colors: [dark ? '#e2e8f0' : '#334155'] },
      formatter: val => Number(val).toFixed(2)
    },
    stroke: { show: true, width: 1, colors: [dark ? '#1e293b' : '#fff'] },
    xaxis: {
      categories: categories.value,
      labels: { 
        rotate: -90,          // បង្ខំឱ្យបង្វិល -90 ដឺក្រេ ដើម្បីឱ្យអក្សរឈរត្រង់ស្អាត
    rotateAlways: true,   // បើកទោះបីជាបង្គោលតិច ឬច្រើន ក៏ត្រូវតែឈរដែរ
    minHeight: 120,       // ផ្ដល់កម្ពស់ផ្នែកខាងក្រោមឱ្យវែងបន្តិច កុំឱ្យដាច់ឈ្មោះគ្រូដែលវែងៗ
    maxHeight: 180,       // កម្រិតកម្ពស់អតិបរមាសម្រាប់ឈ្មោះ

    
        style: { fontSize: '11px', fontWeight: 600, colors: text } },
      axisBorder: { color: grid }, axisTicks: { color: grid }
    },
    yaxis: {
      min: 0, max: maxScore,
      title: { text: `ពិន្ទុ / ${maxScore}`, style: { color: text } },
      labels: { style: { colors: text, fontWeight: 600 } }
    },
    grid: { borderColor: grid, strokeDashArray: 4, yaxis: { lines: { show: true } }, xaxis: { lines: { show: false } } },
    legend: { show: false },
    tooltip: {
      theme: dark ? 'dark' : 'light',
      y: { formatter: val => Number(val).toFixed(2) + ` /${maxScore}` }
    }
  };
});

const studentRadarSeries = computed(() => [{
  name: t('avg_score'),
  data: studentCriteria.value.map(item => parseFloat(item.avg_score).toFixed(2))
}]);
const studentCriteriaCategories = computed(() => studentCriteria.value.map(item => item.code));
const studentRadarOptions = buildBarOptions('#10b981', studentCriteriaCategories);

const managementRadarSeries = computed(() => [{
  name: t('avg_score'),
  data: managementCriteria.value.map(item => parseFloat(item.avg_score).toFixed(2))
}]);
const managementCriteriaCategories = computed(() => managementCriteria.value.map(item => item.code));
const managementRadarOptions = buildBarOptions('#f59e0b', managementCriteriaCategories);

const subjectBarSeries = computed(() => [{
  name: t('avg_score'),
  data: Object.values(props.subjectBreakdown || []).map(item => parseFloat(item.avg_score).toFixed(2))
}]);
const subjectCategories = computed(() => Object.values(props.subjectBreakdown || []).map(item => item.subject_code));
const subjectBarOptions = buildBarOptions('#3b82f6', subjectCategories);

const scoreBarSeries = computed(() => [{
  name: t('avg_score'),
  data: [
    props.scoreSummary?.student_avg ? parseFloat(props.scoreSummary.student_avg).toFixed(2) : 0,
    props.scoreSummary?.management_avg ? parseFloat(props.scoreSummary.management_avg).toFixed(2) : 0,
    props.scoreSummary?.combined_avg ? parseFloat(props.scoreSummary.combined_avg).toFixed(2) : 0
  ]
}]);

const scoreBarOptions = computed(() => {
  const dark = isDarkMode.value;
  const text = dark ? '#e2e8f0' : '#64748b';
  const grid = dark ? '#334155' : '#f1f5f9';
  return {
    chart: {
      type: 'bar',
      background: dark ? '##0f172a' : '#fbfdfe',
      toolbar: { show: true, tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false } },
      animations: { enabled: true, easing: 'easeinout', speed: 700 }
    },
    colors: ['#10b981', '#f59e0b', '#3b82f6'],
    plotOptions: {
      bar: { borderRadius: 0, columnWidth: '45%', distributed: true, dataLabels: { position: 'top' } }
    },

           // ថែម Title នៅត្រង់នេះ
  title: {
    text: t('score_breakdown'), // ឈ្មោះ Title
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
      offsetY: -20,
      style: { fontSize: '12px', fontWeight: 700, colors: [dark ? '#e2e8f0' : '#64748b'] },
      formatter: val => Number(val).toFixed(2)
    },
    stroke: { show: true, width: 1, colors: [dark ? '#1e293b' : '#fff'] },
    xaxis: {
      categories: [t('student') || 'និស្សិត', t('management') || 'ថ្នាក់ដឹកនាំ', t('overall') || 'មធ្យមរួម'],
      labels: { style: { fontSize: '11px', fontWeight: 600, colors: text } },
      axisBorder: { color: grid }, axisTicks: { color: grid }
    },
    yaxis: {
      min: 0, max: 5,
      title: { text: 'ពិន្ទុ / ៥', style: { color: text } },
      labels: { style: { colors: text, fontWeight: 600 } }
    },
    grid: { borderColor: grid, strokeDashArray: 4, yaxis: { lines: { show: true } } },
    legend: { show: false },
    tooltip: { theme: dark ? 'dark' : 'light', y: { formatter: val => Number(val).toFixed(2) + ' /៥' } }
  };
});

// Criteria Bar Charts (replacing donuts)

const studentDonutSeries = computed(() => [{
  name: t('avg_score'),
  data: studentCriteria.value.map(item => parseFloat(item.avg_score).toFixed(2))
}]);
const studentDonutCategories = computed(() => studentCriteria.value.map(item => item.code));
const studentDonutOptions = buildBarOptions('#10b981', studentDonutCategories);

const managementDonutSeries = computed(() => [{
  name: t('avg_score'),
  data: managementCriteria.value.map(item => parseFloat(item.avg_score).toFixed(2))
}]);
const managementDonutCategories = computed(() => managementCriteria.value.map(item => item.code));
const managementDonutOptions = buildBarOptions('#f59e0b', managementDonutCategories);

const classBarSeries = computed(() => [{
  name: t('avg_score'),
  data: Object.values(props.classBreakdown || []).map(item => parseFloat(item.avg_score).toFixed(2))
}]);
const classCategories = computed(() => Object.values(props.classBreakdown || []).map(item => item.form_title));
const classBarOptions = buildBarOptions('#10b981', classCategories);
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
        <a-space v-if="hasPermission('evaluations.evaluationreports.export')">
          <PdfExporter 
            :pdf-url="getExportUrl('pdf')" 
            :show-drawer="true" 
          />
          
          <PdfExporter 
            :pdf-url="getExportUrl('xlsx')" 
            :show-drawer="false" 
          />
        </a-space>
      </template>
    </PageHeader>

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
                {{ y.name }} {{ y.generations ? `(${t('generation_gen')} ${y.generations})` : '' }}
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
              <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">{{ t('semester_num', { num: s.name }) }}</a-select-option>
            </a-select>
          </a-space>
        </a-col>

        <a-col :xs="24" :md="4">
          <a-button block @click="resetFilters">
            <template #icon><ReloadOutlined /></template>
            {{ t('reset_filters') || 'Reset' }}
          </a-button>
        </a-col>
      </a-row>
      <br>

    <a-row :gutter="[24, 24]">
      <!-- Left Profile Column -->
    <a-col :xs="24" :lg="8">
          <TeacherEvaluationCard
              :teacher="teacher"
              :scoreSummary="scoreSummary"
              :multiplication="multiplication"
              @subject-click="scrollToElement('subjects-section')"
              @class-click="scrollToElement('classes-section')"
            />

    </a-col>


      <!-- Right Analysis Column -->
      <a-col :xs="24" :lg="16">
        <a-space direction="vertical" :size="24" class="w-full">
          
          <!-- Criteria Radar Charts -->
          <a-row :gutter="[24, 24]" class="mb-6">
            <a-col :xs="24" :md="12">
              <a-card :bordered="false" title="ក្រាហ្វិកតាមលក្ខខណ្ឌ (និស្សិត)" class="!rounded-3xl shadow-sm h-full">
                <template #extra><BarChartOutlined class="opacity-30" /></template>
                <div class="h-[350px]">
                  <apexchart v-if="studentRadarSeries[0].data.length" type="bar" height="100%" :options="studentRadarOptions" :series="studentRadarSeries" />
                  <div v-else class="h-full flex items-center justify-center"><a-empty description="គ្មានទិន្នន័យ (No Data)" /></div>
                </div>
              </a-card>
            </a-col>
            <a-col :xs="24" :md="12">
              <a-card :bordered="false" title="ក្រាហ្វិកតាមលក្ខខណ្ឌ (ថ្នាក់ដឹកនាំ)" class="!rounded-3xl shadow-sm h-full">
                <template #extra><BarChartOutlined class="opacity-30" /></template>
                <div class="h-[350px]">
                  <apexchart v-if="managementRadarSeries[0].data.length" type="bar" height="100%" :options="managementRadarOptions" :series="managementRadarSeries" />
                  <div v-else class="h-full flex items-center justify-center"><a-empty description="គ្មានទិន្នន័យ (No Data)" /></div>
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
              <apexchart type="bar" height="100%" :options="subjectBarOptions" :series="subjectBarSeries" />
            </div>
          </a-card>

          <!-- Class Bar Chart -->
          <a-card :bordered="false" title="ក្រាហ្វិកតាមថ្នាក់ (Class Performance Chart)" class="!rounded-3xl shadow-sm">
            <template #extra><BarChartOutlined class="opacity-30" /></template>
            <div class="h-[350px]">
              <apexchart type="bar" height="100%" :options="classBarOptions" :series="classBarSeries" />
            </div>
          </a-card>

        </a-space>
      </a-col>
    </a-row>
</template>
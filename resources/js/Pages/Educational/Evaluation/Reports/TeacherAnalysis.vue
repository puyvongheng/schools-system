    <script setup>
    import { reactive, computed } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { theme } from 'ant-design-vue'
    import dayjs from 'dayjs'

    import PageHeader from '@/Pages/components/PageHeader.vue'
    import AvatarTable from '@/Pages/components/AvatarTable.vue'
    import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue'
    import Btn from '@/Pages/components/buttons/Btn.vue'
    import AiSummary from '@/Pages/Educational/Evaluation/Ai/AiSummary.vue'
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
      TeamOutlined,
      FilePdfOutlined,
      FileExcelOutlined
    } from '@ant-design/icons-vue'

    import { usePermission } from '@/Pages/Permissions/usePermission'
    const { useToken } = theme
    const { token } = useToken()
    const { hasPermission } = usePermission()

    const props = defineProps({
      teacher: Object,
      evaluations: Array,
      pagination: Object,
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

    const studentCriteria = computed(() => Object.values(props.criteriaBreakdown || []).filter(item => item.evaluator_type === 'student'))
    const managementCriteria = computed(() => Object.values(props.criteriaBreakdown || []).filter(item => item.evaluator_type === 'management'))

    const hasGoodPoints = computed(() => props.evaluations.some(e => e.good_points))
    const hasImprovements = computed(() => props.evaluations.some(e => e.improvements))


    // MATRIX COMPUTED PROPERTIES

    const buildMatrixGroups = (evalsArray) => {
      const groups = {};
      
      evalsArray.forEach(ev => {
        // Collect ALL subjects this teacher teaches in this form (not just the first one)
        let subjectNames = [];
        if (ev.form && ev.form.teachers) {
          const pivots = ev.form.teachers
            .filter(t => Number(t.id) === Number(props.teacher.id))
            .map(t => t.pivot)
            .filter(Boolean);

          pivots.forEach(pivot => {
            if (pivot.subject_id && props.subjectBreakdown) {
              const subj = props.subjectBreakdown.find(s => Number(s.subject_id) === Number(pivot.subject_id));
              if (subj && !subjectNames.includes(subj.subject_name)) {
                subjectNames.push(subj.subject_name);
              }
            }
          });
        }
        const subjectLabel = subjectNames.length > 0 ? subjectNames.join(', ') : 'N/A';
        
        let title = 'មុខវិជ្ជា៖ ' + subjectLabel;
        if (ev.form && ev.form.evaluator_type === 'student') {
            let yearSem = '';
            if (ev.form.major_degree_level?.major) {
                yearSem += ev.form.major_degree_level.major.name + ' ';
            }
            if (ev.form.year_level) yearSem += 'Year ' + ev.form.year_level + ' ';
            if (ev.form.study_shift) yearSem += 'Shift ' + ev.form.study_shift.name;
            title = title + (yearSem ? ' (' + yearSem.trim() + ')' : '');
        }

        // Group by form_id ONLY so each form (class) gets one group regardless of number of subjects
        const formId = ev.form ? ev.form.id : 'no_form';

        if (!groups[formId]) {
          groups[formId] = { title, formId, evaluations: [] };
        }
        groups[formId].evaluations.push(ev);
      });

      // If duplicate display titles exist (2 forms with same subject+class info), disambiguate
      const titleCount = {};
      Object.values(groups).forEach(grp => {
        titleCount[grp.title] = (titleCount[grp.title] || 0) + 1;
      });
      const titleSeen = {};
      Object.values(groups).forEach(grp => {
        if (titleCount[grp.title] > 1) {
          titleSeen[grp.title] = (titleSeen[grp.title] || 0) + 1;
          grp.title = grp.title + ' [ថ្នាក់ ' + titleSeen[grp.title] + ']';
        }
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

    // PAGINATION FOR MATRIX TABLES
    const handleMatrixPageChange = (page) => {
      router.get(route('evaluation.reports.teacher', props.teacher.id), { 
        ...filterData,
        page 
      }, {
        preserveState: true,
        replace: true
      })
    }

    const scrollToElement = (id) => {
      const el = document.getElementById(id);
      if (el) el.scrollIntoView({ behavior: 'smooth' });
    }
    </script>

    <template>
      <CollaborationOverlay page-key="evaluation-teacher-analysis" />
        <PageHeader :title="`ការវិភាគលម្អិត៖ ${teacher.name}`" >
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

                  <a-button type="primary" @click="router.get(route('evaluation.reports.teacherChart', teacher.id), filterData)">
                    <template #icon><BarChartOutlined /></template>
                    មើលតារាងក្រាហ្វិក (View Chart)
                  </a-button>
                </template>
        </PageHeader>

        <!-- Filters -->

        <a-form layout="vertical">
          <a-row :gutter="[24, 24]" align="bottom">
            <a-col :xs="24" :sm="12" :md="10">
              <a-form-item :label="t('academic_year')">
        
                <a-select
                  v-model:value="filterData.academic_year_id"
                  class="w-full"
                  allow-clear
                  @change="onYearChange"
                  placeholder="Select Year"
                >
                  <template #prefix><CalendarOutlined class="opacity-50" /></template>
                  <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                    {{ y.name  }}
                  </a-select-option>
                </a-select>
                </a-form-item>

            </a-col>

            <a-col :xs="24" :sm="12" :md="10">
              <a-form-item :label="t('semester')">

      
          <a-select
                  v-model:value="filterData.semester_id"
                  class="w-full"
                  allow-clear
                  @change="handleFilter"
                  placeholder="Select Semester"
                  :disabled="!filterData.academic_year_id"
                >
                  <template #prefix><SolutionOutlined class="opacity-50" /></template>
                  <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id"> {{ s.name }}</a-select-option>
                </a-select>
                </a-form-item>

            </a-col>

            <a-col :xs="24" :md="4">
              <a-form-item :label="t('Reset')">

              <a-button block @click="resetFilters">
                <template #icon><ReloadOutlined /></template>
                Reset
              </a-button>
              </a-form-item>
            </a-col>
          </a-row>

          </a-form>


          <br>

        <a-row :gutter="[24, 24]">
          <!-- Left Profile Column -->
          <a-col :xs="24" :lg="8">
            <TeacherEvaluationCard
              :teacher="teacher"
              :scoreSummary="scoreSummary"
              @subject-click="scrollToElement('subjects-section')"
              @class-click="scrollToElement('classes-section')"
            />
          </a-col>
         
       
          <!-- Right Analysis Column -->
          <a-col :xs="24" :lg="16">
            <a-space direction="vertical" :size="24" class="w-full">
              
              <!-- Criteria Breakdown -->
                
                <a-row :gutter="[24, 24]">
                  <!-- Student Questions -->
                  <a-col :xs="24" :md="12">
                    <a-typography-title :level="5" class="!mb-6 text-emerald-600 dark:text-emerald-500">លក្ខណៈវិនិច្ឆ័យនិស្សិត </a-typography-title>
                    <div class="space-y-6">
                      <div v-for="item in studentCriteria" :key="item.id" class="relative">
                        <div class="flex items-start justify-between mb-2">
                          <div class="flex gap-3">
                                  
      
    <!-- 
                            <div class="w-7 h-7 rounded-lg flex items-center justify-center font-black text-[9px] shrink-0" :style="{ background: '#10b98115', color: '#10b981' }">
                              
                              {{ item.code }}</div> -->
                            <a-typography-text  >
                              <a-avatar
                shape="square"
                size="small"
              >
                {{ item.code }}
              </a-avatar>
              
              {{ item.question }}
                            </a-typography-text>
                          </div>
                          <div class="text-right shrink-0 ml-2">
                            <div class="text-base font-black" :style="{ color: getScoreColor(item.avg_score) }">
                              {{ parseFloat(item.avg_score).toFixed(2) }}
                            </div>
                           {{ item.response_count }}
                          </div>
                        </div>
                        <a-progress
                          :percent="item.avg_score * 20"
                          size="small"
                          :stroke-color="getScoreColor(item.avg_score)"
                          :show-info="false"
                          stroke-width="6"
                        />
                      </div>
                      <a-empty v-if="!studentCriteria.length" description="គ្មានទិន្នន័យ (No Data)" />
                    </div>
                  </a-col>

                  <!-- Management Questions -->
                  <a-col :xs="24" :md="12">
                    <a-typography-title :level="5" class="!mb-6 text-amber-600 dark:text-amber-500">លក្ខណៈវិនិច្ឆ័យថ្នាក់ដឹកនាំ </a-typography-title>
                    <div class="space-y-6">
                      <div v-for="item in managementCriteria" :key="item.id" class="relative">
                        <div class="flex items-start justify-between mb-2">
                          <div class="flex gap-3">
                           
                            <a-typography-text >
                                          <a-avatar
                shape="square"
                size="small"
              >
                {{ item.code }}
              </a-avatar>
                  {{ item.question }}
                            </a-typography-text>
                          </div>
                          <div class="text-right shrink-0 ml-2">
                            <div class="text-base font-black" :style="{ color: getScoreColor(item.avg_score) }">
                              {{ parseFloat(item.avg_score).toFixed(2) }}
                            </div>
{{ item.response_count }} 
                          </div>
                        </div>
                        <a-progress
                          :percent="item.avg_score * 20"
                          size="small"
                          :stroke-color="getScoreColor(item.avg_score)"
                          :show-info="false"
                          stroke-width="6"
                        />
                      </div>
                      <a-empty v-if="!managementCriteria.length" description="គ្មានទិន្នន័យ (No Data)" />
                    </div>
                  </a-col>
                </a-row>

              <!-- Subject Performance Grid -->
           
                    <a-typography-title id="subjects-section" :level="5" class="!mb-6 text-emerald-600  dark:text-emerald-500">
                      លទ្ធផលតាមមុខវិជ្ជា 
              </a-typography-title>

                  <a-empty
                      v-if="!subjectBreakdown?.length"
                      description="មិនមានទិន្នន័យ"
                  />

                  <a-row v-else :gutter="[20, 20]">
                      <a-col
                          v-for="sub in subjectBreakdown"
                          :key="sub.subject_id"
                          :xs="24"
                          :md="12"
                      >
                          <a-card
                              size="small"
                          >
                              <div class="flex justify-between items-start mb-4">
                                  <div>
                                      <a-typography-title
                                          :level="5"
                                          class="!mb-0"
                                      >
                                          {{ sub.subject_name }}
                                      </a-typography-title>

                                      <a-tag color="cyan">
                                          {{ sub.subject_code }}
                                      </a-tag>
                                  </div>

                                  <a-space
                                      direction="vertical"
                                      size="small"
                                      align="end"
                                  >
                                      <a-statistic
                                          :value="parseFloat(sub.avg_score).toFixed(2)"
                                          :value-style="{
                                              color: getScoreColor(sub.avg_score),
                                              fontSize: '22px',
                                              fontWeight: 800
                                          }"
                                      />

                                      <a-tag color="blue">
                                          {{ sub.response_count }} /
                                          {{ sub.limit || 0 }} នាក់
                                      </a-tag>
                                  </a-space>
                              </div>

                              <a-progress
                                  :percent="sub.avg_score * 20"
                                  :stroke-color="getScoreColor(sub.avg_score)"
                                  :show-info="false"
                                  stroke-width="8"
                              />

                              <div class="mt-3 flex justify-between">
                                  <a-typography-text type="secondary">
                                      ពិន្ទុមធ្យម
                                  </a-typography-text>

                                  <a-tag
                                      :color="
                                          sub.avg_score >= 4.5
                                              ? 'success'
                                              : sub.avg_score >= 3.5
                                              ? 'processing'
                                              : sub.avg_score >= 2.5
                                              ? 'warning'
                                              : 'error'
                                      "
                                  >
                                      {{
                                          sub.avg_score >= 4.5
                                              ? 'ល្អណាស់'
                                              : sub.avg_score >= 3.5
                                              ? 'ល្អ'
                                              : sub.avg_score >= 2.5
                                              ? 'មធ្យម'
                                              : 'ខ្សោយ'
                                      }}
                                  </a-tag>
                              </div>
                          </a-card>
                      </a-col>
                  </a-row>

              <!-- Class Performance Grid -->
               
                    <a-typography-title id="classes-section" :level="5" class="!mb-6 text-emerald-600  dark:text-emerald-500">
                លទ្ធផលតាមថ្នាក់នីមួយៗ              </a-typography-title>

                    <a-empty
                        v-if="!classBreakdown?.length"
                        description="មិនមានទិន្នន័យ"
                    />

                    <a-row v-else :gutter="[20, 20]">
                        <a-col
                            v-for="cls in classBreakdown"
                            :key="cls.form_id"
                            :xs="24"
                            :md="12"
                        >
                            <a-card
                                size="small"
                            >
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <a-typography-title
                                            :level="5"
                                            class="!mb-0"
                                        >
                                            {{ cls.major_name }}
                                        </a-typography-title>

                                        <a-typography-text type="secondary">
                                            Year {{ cls.year_level }}
                                            • Semester {{ cls.semester_name }}
                                        </a-typography-text>
                                    </div>

                                    <a-space direction="vertical" size="small" align="end">
                                        <a-statistic
                                            :value="parseFloat(cls.avg_score).toFixed(2)"
                                            :value-style="{
                                                color: getScoreColor(cls.avg_score),
                                                fontSize: '22px',
                                                fontWeight: 800
                                            }"
                                        />

                                        <a-tag color="blue">
                                            {{ cls.response_count }} / {{ cls.limit || 0 }}
                                            នាក់
                                        </a-tag>
                                    </a-space>
                                </div>

                                <a-progress
                                    :percent="cls.avg_score * 20"
                                    :stroke-color="getScoreColor(cls.avg_score)"
                                    :show-info="false"
                                    stroke-width="8"
                                />
                            </a-card>
                        </a-col>
                    </a-row>


              
              

              <!-- Detailed Data Matrices -->
              <a-card :bordered="false" title="តារាងពិន្ទុលម្អិត (Detailed Evaluation Matrices)" class="!rounded-3xl shadow-sm mt-6">
                <!-- Pagination Info -->
                <div v-if="pagination" class="mb-4 flex justify-between items-center bg-blue-50 dark:bg-blue-900/20 p-3 rounded">
                  <a-typography-text type="secondary" class="text-xs">
                    Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }} records
                  </a-typography-text>
                  <a-space size="small">
                    <a-button 
                      size="small"
                      :disabled="pagination.current_page === 1"
                      @click="handleMatrixPageChange(1)"
                    >
                      ← First
                    </a-button>
                    <a-button 
                      size="small"
                      :disabled="pagination.current_page === 1"
                      @click="handleMatrixPageChange(pagination.current_page - 1)"
                    >
                      ← Prev
                    </a-button>
                    <a-button type="primary" disabled size="small">
                      Page {{ pagination.current_page }} / {{ pagination.last_page }}
                    </a-button>
                    <a-button 
                      size="small"
                      :disabled="pagination.current_page === pagination.last_page"
                      @click="handleMatrixPageChange(pagination.current_page + 1)"
                    >
                      Next →
                    </a-button>
                    <a-button 
                      size="small"
                      :disabled="pagination.current_page === pagination.last_page"
                      @click="handleMatrixPageChange(pagination.last_page)"
                    >
                      Last →
                    </a-button>
                  </a-space>
                </div>

                <a-tabs default-active-key="student">
                  <a-tab-pane key="student" tab="ការវាយតម្លៃពីនិស្សិត (Student Evaluations)">
                    <div v-for="grp in studentMatrixGroups" :key="grp.title" class="mb-8">
                      
                      <a-typography-title :level="5" class="mb-4 text-center">{{ grp.title }}</a-typography-title>
                      <div class="overflow-x-auto">
                        
                        <table class="w-full text-sm border-collapse border border-slate-200 dark:border-slate-700">
                          <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800">
                              <th class="border border-slate-200 dark:border-slate-700 p-2 text-center w-12">ល.រ</th>
                              <th v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-2 text-center w-10">

                                <a-tooltip  >
                                      <template #title>
            <div>
                                          <!-- {{ q.indexStr }} -->

                                      

              code:  {{ q.code }}
                <br>
              order:{{  q.sort_order }}

                <br>
            question:  {{ q.question }}
            </div>

        </template>


                      {{ q.code }}

          </a-tooltip>

                              </th>
                              <th class="border border-slate-200 dark:border-slate-700 p-2 text-center w-16 font-bold bg-green-50 dark:bg-green-900/20">ពិន្ទុ</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr v-for="(row, idx) in grp.rows" :key="idx" class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                              <td class="border border-slate-200 dark:border-slate-700 p-2 text-center text-slate-500">{{ idx + 1 }}</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-2 text-center">
                                {{ row.scores[q.id] || '' }}
                              </td>
                              <td class="border border-slate-200 dark:border-slate-700 p-2 text-center font-bold" :style="{ color: getScoreColor(row.average) }">
                                {{ row.average.toFixed(2) }}
                              </td>
                            </tr>
                            <!-- Point Distribution Footer -->
                            <tr class="bg-yellow-50 dark:bg-yellow-900/20 text-xs">
                              <td class="border border-slate-200 dark:border-slate-700 p-1 text-right">១ពិន្ទុ</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-1 text-center">{{ grp.colStats[q.id]?.counts[1] || 0 }}</td>
                              <td class="border border-slate-200 dark:border-slate-700 p-1 bg-yellow-100 dark:bg-yellow-900/40"></td>
                            </tr>
                            <tr class="bg-yellow-50 dark:bg-yellow-900/20 text-xs">
                              <td class="border border-slate-200 dark:border-slate-700 p-1 text-right">២ពិន្ទុ</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-1 text-center">{{ grp.colStats[q.id]?.counts[2] || 0 }}</td>
                              <td class="border border-slate-200 dark:border-slate-700 p-1 bg-yellow-100 dark:bg-yellow-900/40"></td>
                            </tr>
                            <tr class="bg-yellow-50 dark:bg-yellow-900/20 text-xs">
                              <td class="border border-slate-200 dark:border-slate-700 p-1 text-right">៣ពិន្ទុ</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-1 text-center">{{ grp.colStats[q.id]?.counts[3] || 0 }}</td>
                              <td class="border border-slate-200 dark:border-slate-700 p-1 bg-yellow-100 dark:bg-yellow-900/40"></td>
                            </tr>
                            <tr class="bg-yellow-50 dark:bg-yellow-900/20 text-xs">
                              <td class="border border-slate-200 dark:border-slate-700 p-1 text-right">៤ពិន្ទុ</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-1 text-center">{{ grp.colStats[q.id]?.counts[4] || 0 }}</td>
                              <td class="border border-slate-200 dark:border-slate-700 p-1 bg-yellow-100 dark:bg-yellow-900/40"></td>
                            </tr>
                            <tr class="bg-yellow-50 dark:bg-yellow-900/20 text-xs">
                              <td class="border border-slate-200 dark:border-slate-700 p-1 text-right">៥ពិន្ទុ</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-1 text-center">{{ grp.colStats[q.id]?.counts[5] || 0 }}</td>
                              <td class="border border-slate-200 dark:border-slate-700 p-1 bg-yellow-100 dark:bg-yellow-900/40"></td>
                            </tr>
                            <tr class="bg-orange-50 dark:bg-orange-900/20 font-bold text-xs">
                              <td class="border border-slate-200 dark:border-slate-700 p-1 text-right">សរុបអ្នកវាយតម្លៃ</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-1 text-center">{{ grp.colStats[q.id]?.total || 0 }}</td>
                              <td class="border border-slate-200 dark:border-slate-700 p-1 text-center bg-orange-100 dark:bg-orange-900/40">{{ grp.rows.length }}</td>
                            </tr>

                            <!-- Average Footer -->
                            <tr class="bg-amber-50 dark:bg-amber-900/20 font-bold">
                              <td class="border border-slate-200 dark:border-slate-700 p-2 text-right">មធ្យមភាគ</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-2 text-center text-amber-600 dark:text-amber-500">
                                {{ grp.colStats[q.id]?.average ? grp.colStats[q.id].average.toFixed(2) : '' }}
                              </td>
                              <td class="border border-slate-200 dark:border-slate-700 p-2 text-center text-green-600 dark:text-green-500 bg-green-100 dark:bg-green-900/40">
                                {{ grp.overallAverage.toFixed(2) }}
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>
                    <a-empty v-if="studentMatrixGroups.length === 0" description="មិនមានទិន្នន័យ" />
                  </a-tab-pane>
                  
                  <a-tab-pane key="management" tab="ការវាយតម្លៃពីថ្នាក់គ្រប់គ្រង (Management Evaluations)">
                    <div v-for="grp in managementMatrixGroups" :key="grp.title" class="mb-8">
                      <a-typography-title :level="5" class="mb-4 text-center">{{ grp.title }}</a-typography-title>
                      <div class="overflow-x-auto">
                        <table class="w-full text-sm border-collapse border border-slate-200 dark:border-slate-700">
                          <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800">
                              <th class="border border-slate-200 dark:border-slate-700 p-2 text-center w-12">ល.រ</th>
                              <th v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-2 text-center w-10">

                                                          <a-tooltip  >
                                      <template #title>
                                          <div>
                                                                        {{ q.indexStr }}

                                                                        
                                              <strong>{{ q.code }}</strong>
                                              <br>
                                              <span>{{ q.question }}</span>
                                          </div>
                                      </template>


                                                    {{ q.code }}

                                        </a-tooltip>



                              </th>
                              <th class="border border-slate-200 dark:border-slate-700 p-2 text-center w-16 font-bold bg-green-50 dark:bg-green-900/20">ពិន្ទុ</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr v-for="(row, idx) in grp.rows" :key="idx" class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                              <td class="border border-slate-200 dark:border-slate-700 p-2 text-center text-slate-500">{{ idx + 1 }}</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-2 text-center">
                                {{ row.scores[q.id] || '' }}
                              </td>
                              <td class="border border-slate-200 dark:border-slate-700 p-2 text-center font-bold" :style="{ color: getScoreColor(row.average) }">
                                {{ row.average.toFixed(2) }}
                              </td>
                            </tr>
                            <!-- Average Footer -->
                            <tr class="bg-amber-50 dark:bg-amber-900/20 font-bold">
                              <td class="border border-slate-200 dark:border-slate-700 p-2 text-right">មធ្យមភាគ</td>
                              <td v-for="q in grp.questions" :key="q.id" class="border border-slate-200 dark:border-slate-700 p-2 text-center text-amber-600 dark:text-amber-500">
                                {{ grp.colStats[q.id]?.average ? grp.colStats[q.id].average.toFixed(2) : '' }}
                              </td>
                              <td class="border border-slate-200 dark:border-slate-700 p-2 text-center text-green-600 dark:text-green-500 bg-green-100 dark:bg-green-900/40">
                                {{ grp.overallAverage.toFixed(2) }}
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </div>
                    </div>
                    <a-empty v-if="managementMatrixGroups.length === 0" description="មិនមានទិន្នន័យ" />
                  </a-tab-pane>
                </a-tabs>

                <!-- Pagination Footer -->
                <div v-if="pagination" class="mt-4 flex justify-between items-center bg-blue-50 dark:bg-blue-900/20 p-3 rounded">
                  <a-typography-text type="secondary" class="text-xs">
                    Showing {{ pagination.from }} to {{ pagination.to }} of {{ pagination.total }} records
                  </a-typography-text>
                  <a-space size="small">
                    <a-button 
                      size="small"
                      :disabled="pagination.current_page === 1"
                      @click="handleMatrixPageChange(1)"
                    >
                      ← First
                    </a-button>
                    <a-button 
                      size="small"
                      :disabled="pagination.current_page === 1"
                      @click="handleMatrixPageChange(pagination.current_page - 1)"
                    >
                      ← Prev
                    </a-button>
                    <a-button type="primary" disabled size="small">
                      Page {{ pagination.current_page }} / {{ pagination.last_page }}
                    </a-button>
                    <a-button 
                      size="small"
                      :disabled="pagination.current_page === pagination.last_page"
                      @click="handleMatrixPageChange(pagination.current_page + 1)"
                    >
                      Next →
                    </a-button>
                    <a-button 
                      size="small"
                      :disabled="pagination.current_page === pagination.last_page"
                      @click="handleMatrixPageChange(pagination.last_page)"
                    >
                      Last →
                    </a-button>
                  </a-space>
                </div>
              </a-card>

              <!-- AI Summary Component -->
              <AiSummary 
                :teacher-name="teacher.name || teacher.code"
                :evaluations="evaluations"
                :score-summary="scoreSummary"
                :criteria-breakdown="criteriaBreakdown"
              />

              <!-- Qualitative Feedback Tabs -->
                <a-tabs default-active-key="1" type="card">
                  <a-tab-pane key="1">
                    <template #tab>
                      <a-space>
                        <LikeOutlined />
                        <span>ចំណុចល្អ (Good Points)</span>
                      </a-space>
                    </template>
                    <div class="space-y-4 py-4">
                      <template v-for="evalItem in evaluations" :key="evalItem.id">
                        <div v-if="evalItem.good_points" class="p-6 relative bg-green-50 dark:bg-emerald-900/20 border border-green-100 dark:border-emerald-800">
                          <div class="flex justify-between items-center mb-3">
                            <a-tag color="success" class="rounded-full text-[9px] font-black uppercase">
                              {{ evalItem.form?.academic_year?.name }} • S{{ evalItem.form?.semester?.name }}
                            </a-tag>
                            <a-typography-text type="secondary" class="text-[10px] italic">{{ formatDate(evalItem.created_at) }}</a-typography-text>
                          </div>
                          <p class="m-0 text-sm leading-relaxed">{{ evalItem.good_points }}</p>
                        </div>
                      </template>
                      <a-empty v-if="!hasGoodPoints" description="No positive feedback yet" />
                    </div>
                  </a-tab-pane>

                  <a-tab-pane key="2">
                    <template #tab>
                      <a-space>
                        <DislikeOutlined />
                        <span>ចំណុចត្រូវកែលម្អ (Improvements)</span>
                      </a-space>
                    </template>
                    <div class="space-y-4 py-4">
                      <template v-for="evalItem in evaluations" :key="evalItem.id">
                        <div v-if="evalItem.improvements" class="p-6 relative bg-amber-50 dark:bg-amber-900/20 border border-amber-100 dark:border-amber-800">
                          <div class="flex justify-between items-center mb-3">
                            <a-tag color="warning" class="rounded-full text-[9px] font-black uppercase">
                              {{ evalItem.form?.academic_year?.name }} • S{{ evalItem.form?.semester?.name }}
                            </a-tag>
                            <a-typography-text type="secondary" class="text-[10px] italic">{{ formatDate(evalItem.created_at) }}</a-typography-text>
                          </div>
                          <p class="m-0 text-sm leading-relaxed">{{ evalItem.improvements }}</p>
                        </div>
                      </template>
                      <a-empty v-if="!hasImprovements" description="No improvement suggestions yet" />
                    </div>
                  </a-tab-pane>
                </a-tabs>

            </a-space>
          </a-col>

        </a-row>
    </template>
const fs = require('fs');
const path = require('path');

const file = path.join('E:', 'laravel', 'laravel _vue', 'New folder', 'myapp', 'resources', 'js', 'Pages', 'Educational', 'Evaluation', 'Reports', 'TeacherAnalysis.vue');
let content = fs.readFileSync(file, 'utf8');

const matrixComponent = `
          <!-- Detailed Data Matrices -->
          <a-card :bordered="false" title="តារាងពិន្ទុលម្អិត (Detailed Evaluation Matrices)" class="!rounded-3xl shadow-sm mt-6">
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
                            {{ q.indexStr }}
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
                            {{ grp.colAverages[q.id] ? grp.colAverages[q.id].toFixed(2) : '' }}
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
                            {{ q.indexStr }}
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
                            {{ grp.colAverages[q.id] ? grp.colAverages[q.id].toFixed(2) : '' }}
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
          </a-card>
`;

content = content.replace('<!-- Qualitative Feedback Tabs -->', matrixComponent + '\n          <!-- Qualitative Feedback Tabs -->');

const computedJS = `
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

    // Calculate column averages
    const colAverages = {};
    questions.forEach(q => {
      let sum = 0;
      let count = 0;
      rows.forEach(r => {
        if (r.scores[q.id] !== undefined) {
          sum += Number(r.scores[q.id]);
          count++;
        }
      });
      colAverages[q.id] = count > 0 ? sum / count : 0;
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
      colAverages,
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
`;

content = content.replace('// HANDLERS', computedJS + '\n// HANDLERS');

fs.writeFileSync(file, content);
console.log('TeacherAnalysis.vue updated successfully!');

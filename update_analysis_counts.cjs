const fs = require('fs');
const path = require('path');

const file = path.join('E:', 'laravel', 'laravel _vue', 'New folder', 'myapp', 'resources', 'js', 'Pages', 'Educational', 'Evaluation', 'Reports', 'TeacherAnalysis.vue');
let content = fs.readFileSync(file, 'utf8');

// We need to update the computed properties to calculate counts of 1,2,3,4,5
// And update the template to show these rows.

const newMatrixComponent = `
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
          </a-card>
`;

// Extract everything from `// MATRIX COMPUTED PROPERTIES` to the end of the script tag
const fullScriptContent = content.match(/<script setup>([\s\S]*?)<\/script>/)[1];

const buildMatrixGroupsFunction = `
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
`;

let newContent = content.replace(/<!-- Detailed Data Matrices -->[\s\S]*?<!-- Qualitative Feedback Tabs -->/, newMatrixComponent + '\n          <!-- Qualitative Feedback Tabs -->');

newContent = newContent.replace(/const buildMatrixGroups = \([\s\S]*?const studentMatrixGroups = computed/m, buildMatrixGroupsFunction + '\nconst studentMatrixGroups = computed');

fs.writeFileSync(file, newContent);
console.log('TeacherAnalysis.vue updated successfully with score counts!');

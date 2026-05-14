<template>
  <PageHeader>
    <template #title>
      <span>{{ form ? 'កែប្រែទម្រង់' : 'បង្កើតទម្រង់វាយតម្លៃថ្មី' }}</span>
    </template>
    <template #extra>
      <BtnBack route-name="evaluation.forms.index" :text="'ត្រឡប់ក្រោយ'" />
    </template>
  </PageHeader>

    <a-form layout="vertical" @submit.prevent="submit">
      <a-row :gutter="[24, 24]">
        <!-- Left Column -->
        <a-col :xs="24" :lg="16" class="space-y-6">
          <!-- Card 1: Academic Context -->
          <a-card class="shadow-sm !rounded-3xl dark:!bg-antdark dark:!border-slate-800" :bordered="false">
            <template #title><span class="text-primary font-bold"><InfoCircleOutlined /> ព័ត៌មាន និងកម្រិតសិក្សា (Form & Academic Context)</span></template>
            <a-row :gutter="[24, 24]">
              <a-col :xs="24" :md="24" :lg="24">
                <a-form-item label="ចំណងជើងទម្រង់ (Form Title)" required :validate-status="formData.errors.title ? 'error' : ''" :help="formData.errors.title">
                  <a-input v-model:value="formData.title" placeholder="ឧទាហរណ៍: ការវាយតម្លៃឆមាសទី១ ២០២៥" size="large" />
                </a-form-item>
              </a-col>
              
              <a-col :xs="24" :md="12" :lg="6">
                <a-form-item label="ឆ្នាំសិក្សា (Academic Year)">
                  <a-select v-model:value="formData.academic_year_id" allowClear size="large">
                    <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                      {{ y.name }} {{ y.generations ? `(ជំានន់ទី ${y.generations})` : '' }}
                    </a-select-option>
                  </a-select>
                </a-form-item>
              </a-col>
              <a-col :xs="24" :md="12" :lg="6">
                <a-form-item label="ជំានន់ (Generation)">
                  <a-select v-model:value="formData.generations_id" allowClear size="large" placeholder="ជ្រើសរើសជំានន់">
                    <a-select-option v-for="g in generations" :key="g" :value="g">ជំានន់ទី {{ g }}</a-select-option>
                  </a-select>
                </a-form-item>
              </a-col>
              <a-col :xs="24" :md="12" :lg="6">
                <a-form-item label="ឆមាស (Semester)">
                  <a-select v-model:value="formData.semester_id" allowClear size="large" :disabled="!formData.academic_year_id" :placeholder="!formData.academic_year_id ? 'សូមជ្រើសរើសឆ្នាំសិក្សាមុន' : 'ជ្រើសរើសឆមាស'">
                    <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">ឆមាសទី {{ s.name }}</a-select-option>
                  </a-select>
                </a-form-item>
              </a-col>
              <a-col :xs="24" :md="12" :lg="6">
                <a-form-item label="ឆ្នាំទី (Year Level)">
                  <a-select v-model:value="formData.year_level" allowClear placeholder="ជ្រើសរើសឆ្នាំទី" size="large">
                    <a-select-option v-for="n in 4" :key="n" :value="n">ឆ្នាំទី {{ n }}</a-select-option>
                  </a-select>
                </a-form-item>
              </a-col>

              <a-col :xs="24" :md="12" :lg="12">
                <a-form-item label="ជំនាញ/កម្រិត (Major/Degree)">
                  <a-select v-model:value="formData.major_degree_level_id" allowClear size="large">
                    <a-select-option v-for="m in majorDegreeLevels" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                  </a-select>
                </a-form-item>
              </a-col>
              <a-col :xs="24" :md="12" :lg="12">
                <a-form-item label="វេនសិក្សា (Study Shift)">
                  <a-select v-model:value="formData.study_shift_id" allowClear size="large">
                    <a-select-option v-for="sh in shifts" :key="sh.id" :value="sh.id">{{ sh.name }}</a-select-option>
                  </a-select>
                </a-form-item>
              </a-col>
              
              <a-col :xs="24" :md="24" :lg="24">
                <a-form-item label="មុខវិជ្ជា (Subject - Based on Curriculum)">
                  <a-select 
                    v-model:value="formData.subject_ids" 
                    mode="multiple"
                    placeholder="ជ្រើសរើសមុខវិជ្ជាពីកម្មវិធីសិក្សា" 
                    size="large" 
                    allowClear
                    :loading="loadingSubjects"
                    @change="handleSubjectChange"
                  >
                    <a-select-option v-for="s in curriculumSubjects" :key="s.id" :value="s.id">
                      {{ s.name }} ({{ s.teacher_name || 'No Teacher' }})
                    </a-select-option>
                  </a-select>
                  <div class="mt-1 text-[10px] text-blue-500 font-bold" v-if="curriculumSubjects.length > 0">
                    <CheckCircleOutlined /> រកឃើញ {{ curriculumSubjects.length }} មុខវិជ្ជាក្នុងកម្មវិធីសិក្សានេះ
                  </div>
                </a-form-item>
              </a-col>

              <a-col :span="24">
                <a-form-item label="កំណត់គ្រូបង្រៀន (Select Teachers - Multi Select)">
                  <a-select v-model:value="formData.teacher_ids" mode="multiple" placeholder="ជ្រើសរើសគ្រូបង្រៀន" size="large" @change="handleTeacherIdsChange">
                    <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                      <div class="flex items-center justify-between">
                        <span>{{ t.name }}</span>
                        <a-tag v-if="isTeacherInCurriculum(t.id)" color="processing" class="m-0 !text-[9px] rounded-full border-0">
                          {{ t('teaching_in_this_curriculum') || 'Teaching in this Curriculum' }}
                        </a-tag>
                      </div>
                    </a-select-option>
                  </a-select>
                  
                  <!-- Show teacher-subject mapping -->
                  <div v-if="formData.teacher_subject_pairs.length > 0" class="mt-4 space-y-2">
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">សេចក្តីលម្អិតគ្រូ និងមុខវិជ្ជា (Teacher & Subject Details)</div>
                    <div v-for="pair in formData.teacher_subject_pairs" :key="pair.teacher_id" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-100 dark:border-white/10">
                       <div class="flex flex-col">
                          <span class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ getTeacherName(pair.teacher_id) }}</span>
                          <span class="text-[10px] text-primary font-bold">{{ getSubjectName(pair.subject_id) }}</span>
                       </div>
                       <a-button type="text" danger size="small" @click="removeTeacher(pair.teacher_id)">
                          <template #icon><DeleteOutlined /></template>
                       </a-button>
                    </div>
                  </div>
                </a-form-item>
              </a-col>
            </a-row>
          </a-card>

          <!-- Card 2: Settings & Rating -->
          <a-card class="shadow-sm border-blue-100 !rounded-3xl dark:!bg-antdark dark:!border-slate-800 overflow-hidden" :bordered="false" :head-style="{ background: isDarkMode ? 'rgba(255,255,255,0.03)' : '#f0f7ff', borderBottom: '1px solid ' + (isDarkMode ? '#1e293b' : '#e0f2fe') }">
            <template #title><span class="text-blue-600 font-bold"><ControlOutlined /> ការកំណត់ និងការដាក់ពិន្ទុ (Settings & Rating)</span></template>
            
            <a-row :gutter="[24, 24]">
              <a-col :xs="24" :md="12" :lg="8">
                <a-form-item label="ថ្ងៃផុតកំណត់ (Expiry Date)">
                  <a-date-picker v-model:value="formData.expires_at" show-time placeholder="ជ្រើសរើសថ្ងៃផុតកំណត់" class="w-full" value-format="YYYY-MM-DD HH:mm:ss" size="large" />
                </a-form-item>
              </a-col>
              <a-col :xs="24" :md="6" :lg="4">
                <a-form-item label="តម្រូវឱ្យចូលប្រើ (Login)">
                  <a-switch v-model:checked="formData.requires_login" checked-children="Yes" un-checked-children="No" />
                </a-form-item>
              </a-col>
              <a-col :xs="24" :md="6" :lg="6">
                <a-form-item label="កំណត់ចំនួនមតិ (Limit)">
                  <a-input-number v-model:value="formData.response_limit" :min="1" placeholder="Unlimited" class="w-full" size="large" />
                </a-form-item>
              </a-col>

              <a-col :span="24">
                <a-form-item label="ការពិពណ៌នា (Description)">
                  <a-textarea v-model:value="formData.description" placeholder="បញ្ចូលការពិពណ៌នាខ្លីៗ..." :rows="2" />
                </a-form-item>
              </a-col>

              <a-col :span="24">
                <div class="p-4 rounded-2xl bg-blue-50/50 dark:bg-white/5 border border-blue-100 dark:border-slate-800">
                  <div class="flex items-center gap-3">
                    <div class="w-2 h-8 rounded-full bg-blue-500"></div>
                    <div>
                      <div class="text-xs font-black text-slate-400 uppercase tracking-widest">ការកំណត់ពិន្ទុ (Rating Standard)</div>
                      <div class="text-[11px] text-blue-600 font-bold mt-1">ប្រើប្រាស់ពិន្ទុស្តង់ដា ១-៥ (Standard Scale 1-5)</div>
                    </div>
                  </div>
                </div>
              </a-col>
            </a-row>
          </a-card>
        </a-col>

        <!-- Right Column -->
        <a-col :xs="24" :lg="8">
          <div class="sticky top-6">
            <a-card class="shadow-sm border-purple-100 !rounded-3xl dark:!bg-antdark dark:!border-slate-800 overflow-hidden" :bordered="false" :head-style="{ background: isDarkMode ? 'rgba(255,255,255,0.03)' : '#faf5ff', borderBottom: '1px solid ' + (isDarkMode ? '#1e293b' : '#f3e8ff') }">
              <template #title><span class="text-purple-600 font-bold"><UnorderedListOutlined /> ជ្រើសរើសពុម្ពគំរូ (Select Template)</span></template>
              <a-form-item required :validate-status="formData.errors.category_id ? 'error' : ''" :help="formData.errors.category_id" class="mb-0">
                <div class="p-4">
                  <div class="text-xs font-black text-slate-400 uppercase tracking-widest mb-4">
                    ជ្រើសរើសស្តង់ដា/ពុម្ពគំរូ (Select Standards Template)
                  </div>
                  <a-select 
                    v-model:value="formData.category_id" 
                    placeholder="ជ្រើសរើសពុម្ពគំរូ (Select Template)"
                    size="large"
                    style="width: 100%"
                    class="premium-select"
                  >
                    <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                      {{ cat.name }}
                    </a-select-option>
                  </a-select>

                  <div v-if="selectedCategory" class="mt-6 p-4 rounded-2xl bg-purple-50 dark:bg-purple-900/10 border border-purple-100 dark:border-purple-800/30">
                    <div class="flex items-center gap-2 mb-3">
                      <div class="w-1.5 h-3 rounded-full bg-purple-500"></div>
                      <span class="text-[10px] font-black text-purple-400 uppercase tracking-widest">រាប់បញ្ចូលសំណួរចំនួន (Includes {{ selectedCategory.criteria?.length || 0 }} Criteria)</span>
                    </div>
                    <div class="max-h-[300px] overflow-y-auto pr-2 custom-scrollbar">
                      <div v-for="c in selectedCategory.criteria" :key="c.id" class="flex gap-2 mb-2 last:mb-0">
                         <span class="font-black text-purple-600 text-[10px] min-w-[25px]">{{ c.code }}</span>
                         <span class="text-[10px] text-slate-500 font-bold leading-relaxed">{{ c.question }}</span>
                      </div>
                    </div>
                  </div>
                </div>
              </a-form-item>
            </a-card>

            <div class="mt-6 flex justify-end">
              <a-space size="middle">
                <BtnCancel @click="router.get(route('evaluation.forms.index'))" size="large" :text="'បោះបង់'" />
                <BtnSave v-if="hasPermission('academic.evaluationforms.create') || hasPermission('academic.evaluationforms.edit')" @click="submit" :loading="formData.processing" size="large" :text="'រក្សាទុកទម្រង់ (Save Form)'" />
              </a-space>
            </div>
          </div>
        </a-col>
      </a-row>
    </a-form>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { isDarkMode } from '@/theme/store/theme';
import { 
  UnorderedListOutlined,
  SaveOutlined,
  CheckCircleOutlined,
  DeleteOutlined
} from '@ant-design/icons-vue';
import axios from 'axios';
import { message } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnBack from '@/Pages/components/buttons/BtnBack.vue';
import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();

const props = defineProps({
  form: Object,
  criteria: Array,
  categories: Array,
  teachers: Array,
  shifts: Array,
  majorDegreeLevels: Array,
  academicYears: Array,
  generations: Array,
  semesters: Array,
});

const formData = useForm({
  title: props.form?.title || '',
  description: props.form?.description || '',
  academic_year_id: props.form?.academic_year_id || null,
  generations_id: props.form?.generations_id || null,
  semester_id: props.form?.semester_id || null,
  major_degree_level_id: props.form?.major_degree_level_id || null,
  study_shift_id: props.form?.study_shift_id || null,
  year_level: props.form?.year_level || null,
  expires_at: props.form?.expires_at || null,
  requires_login: props.form ? !!props.form.requires_login : false,
  response_limit: props.form?.response_limit || null,
  rating_type: props.form?.settings?.rating_type || 'numeric',
  max_score: props.form?.settings?.max_score || 5,
  score_labels: props.form?.settings?.score_labels || {
    1: 'Poor',
    2: 'Fair',
    3: 'Average',
    4: 'Good',
    5: 'Excellent'
  },
  teacher_ids: props.form?.teachers?.map(t => t.id) || [],
  teacher_subject_pairs: props.form?.teachers?.map(t => ({
    teacher_id: t.id,
    subject_id: t.pivot?.subject_id
  })) || [],
  category_id: props.form?.category_id || null,
  subject_ids: props.form?.subject_id ? [props.form.subject_id] : []
});

/* SEMESTER FILTERING */
const filteredSemesters = computed(() => {
  if (!formData.academic_year_id) return [];
  return props.semesters.filter(s => Number(s.academic_year_id) === Number(formData.academic_year_id));
});

// Watch academic year to reset semester
watch(() => formData.academic_year_id, () => {
  formData.semester_id = null;
});

/* CURRICULUM DATA */
const curriculumSubjects = ref([]);
const loadingSubjects = ref(false);

const fetchCurriculumData = async () => {
  if (formData.academic_year_id && formData.semester_id && formData.major_degree_level_id && formData.year_level) {
    loadingSubjects.value = true;
    try {
      const response = await axios.get(route('evaluation.forms.curriculum-data'), {
        params: {
          academic_year_id: formData.academic_year_id,
          semester_id: formData.semester_id,
          major_degree_level_id: formData.major_degree_level_id,
          year_level: formData.year_level,
        }
      });
      curriculumSubjects.value = response.data;
      
      // Auto-select teachers and subjects from curriculum
      if (curriculumSubjects.value.length > 0) {
        curriculumSubjects.value.forEach(s => {
          if (s.teacher_id) {
            // Add teacher if not already in list
            if (!formData.teacher_ids.includes(s.teacher_id)) {
              formData.teacher_ids.push(s.teacher_id);
            }
            
            // Add/Update teacher-subject pair
            const pairIdx = formData.teacher_subject_pairs.findIndex(p => p.teacher_id === s.teacher_id);
            if (pairIdx > -1) {
               // Update subject if it was empty or different
               if (!formData.teacher_subject_pairs[pairIdx].subject_id) {
                  formData.teacher_subject_pairs[pairIdx].subject_id = s.id;
               }
            } else {
              formData.teacher_subject_pairs.push({
                teacher_id: s.teacher_id,
                subject_id: s.id
              });
            }
          }
        });
      }
    } catch (error) {
      console.error('Error fetching curriculum data:', error);
    } finally {
      loadingSubjects.value = false;
    }
  } else {
    curriculumSubjects.value = [];
  }
};

// Watch for changes in curriculum filters
watch([
  () => formData.academic_year_id,
  () => formData.semester_id,
  () => formData.major_degree_level_id,
  () => formData.year_level
], () => {
  fetchCurriculumData();
});

const handleSubjectChange = (ids) => {
  if (!Array.isArray(ids)) return;
  
  ids.forEach(id => {
    const subject = curriculumSubjects.value.find(s => s.id === id);
    if (subject && subject.teacher_id) {
      // Add to teacher_ids if not already in list
      if (!formData.teacher_ids.includes(subject.teacher_id)) {
        formData.teacher_ids = [...formData.teacher_ids, subject.teacher_id];
      }
      
      // Add to teacher_subject_pairs
      const pairIdx = formData.teacher_subject_pairs.findIndex(p => p.teacher_id === subject.teacher_id);
      if (pairIdx > -1) {
        formData.teacher_subject_pairs[pairIdx].subject_id = subject.id;
      } else {
        formData.teacher_subject_pairs.push({
          teacher_id: subject.teacher_id,
          subject_id: subject.id
        });
      }
      
      // Auto generate title if empty
      if (!formData.title) {
        formData.title = `ការវាយតម្លៃ៖ ${subject.name}`;
      }
    }
  });

  // Sync pairs: if a subject was removed from subject_ids, we might want to keep the teacher but it's complex.
  // Usually, multiple subject selection here is a quick way to add teachers.
};

const handleTeacherIdsChange = (ids) => {
  // Sync pairs with ids
  formData.teacher_subject_pairs = formData.teacher_subject_pairs.filter(p => ids.includes(p.teacher_id));
  
  // Add new ids without subjects if any
  ids.forEach(id => {
    if (!formData.teacher_subject_pairs.find(p => p.teacher_id === id)) {
      formData.teacher_subject_pairs.push({
        teacher_id: id,
        subject_id: formData.subject_id // fallback to current general subject if available
      });
    }
  });
};

const removeTeacher = (teacherId) => {
  formData.teacher_ids = formData.teacher_ids.filter(id => id !== teacherId);
  formData.teacher_subject_pairs = formData.teacher_subject_pairs.filter(p => p.teacher_id !== teacherId);
};

const getTeacherName = (id) => props.teachers.find(t => t.id === id)?.name || 'Unknown Teacher';
const getSubjectName = (id) => {
  const cs = curriculumSubjects.value.find(s => s.id === id);
  if (cs) return cs.name;
  return 'General Evaluation';
};

const isTeacherInCurriculum = (teacherId) => {
  return curriculumSubjects.value.some(s => s.teacher_id === teacherId);
};

/* CATEGORY HELPERS */
const selectedCategory = computed(() => {
  return props.categories.find(c => c.id === formData.category_id);
});

const submit = () => {
  if (props.form) {
    formData.put(route('evaluation.forms.update', props.form.id), {
      onSuccess: () => message.success('បានរក្សាទុកដោយជោគជ័យ')
    });
  } else {
    formData.post(route('evaluation.forms.store'), {
      onSuccess: () => message.success('បានបង្កើតដោយជោគជ័យ')
    });
  }
};
</script>







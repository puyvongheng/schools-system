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
              
              <a-col :xs="24" :md="12" :lg="8">
                <a-form-item label="ឆ្នាំសិក្សា (Academic Year)">
                  <a-select v-model:value="formData.academic_year_id" allowClear size="large">
                    <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                  </a-select>
                </a-form-item>
              </a-col>
              <a-col :xs="24" :md="12" :lg="8">
                <a-form-item label="ឆមាស (Semester)">
                  <a-select v-model:value="formData.semester_id" allowClear size="large">
                    <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">ឆមាសទី {{ s.name }}</a-select-option>
                  </a-select>
                </a-form-item>
              </a-col>
              <a-col :xs="24" :md="12" :lg="8">
                <a-form-item label="ឆ្នាំទី (Year Level)">
                  <a-select v-model:value="formData.year_level" allowClear placeholder="ជ្រើសរើសឆ្នាំទី" size="large">
                    <a-select-option v-for="n in 5" :key="n" :value="n">ឆ្នាំទី {{ n }}</a-select-option>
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
              
              <a-col :span="24">
                <a-form-item label="កំណត់គ្រូបង្រៀន (Select Teachers - Multi Select)">
                  <a-select v-model:value="formData.teacher_ids" mode="multiple" placeholder="ជ្រើសរើសគ្រូបង្រៀន (ទុកទំនេរដើម្បីបង្ហាញទាំងអស់)" size="large">
                    <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</a-select-option>
                  </a-select>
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
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                  <div class="flex items-center gap-2 mb-4">
                    <div class="w-2 h-4 rounded-full bg-blue-500"></div>
                    <span class="text-xs font-black text-slate-400 uppercase tracking-widest">ការកំណត់ពិន្ទុ (Rating Configuration)</span>
                  </div>
                  
                  <a-row :gutter="[24, 24]">
                    <a-col :xs="24" :md="12">
                      <a-form-item label="ប្រភេទនៃការដាក់ពិន្ទុ (Rating Type)">
                        <a-radio-group v-model:value="formData.rating_type" button-style="solid" class="w-full flex">
                          <a-radio-button value="numeric" class="flex-1 text-center">លេខ (Numeric)</a-radio-button>
                          <a-radio-button value="star" class="flex-1 text-center">ផ្កាយ (Star)</a-radio-button>
                          <a-radio-button value="option" class="flex-1 text-center">ជម្រើស (Option Labels)</a-radio-button>
                        </a-radio-group>
                      </a-form-item>
                    </a-col>
                    
                    <a-col :span="24">
                      <a-divider dashed content-position="left">កំណត់ចំណងជើងពិន្ទុ (Custom Rating Labels)</a-divider>
                      <a-row :gutter="[12, 12]">
                        <a-col v-for="n in formData.max_score" :key="n" :xs="12" :sm="8" :md="6" :lg="4">
                          <div class="text-xs font-bold text-gray-400 mb-1">ពិន្ទុ {{ n }}</div>
                          <a-input v-model:value="formData.score_labels[n]" :placeholder="'Level ' + n" />
                        </a-col>
                      </a-row>
                    </a-col>
                  </a-row>
                </div>
              </a-col>
            </a-row>
          </a-card>
        </a-col>

        <!-- Right Column -->
        <a-col :xs="24" :lg="8">
          <div class="sticky top-6">
            <a-card class="shadow-sm border-purple-100 !rounded-3xl dark:!bg-antdark dark:!border-slate-800 overflow-hidden" :bordered="false" :head-style="{ background: isDarkMode ? 'rgba(255,255,255,0.03)' : '#faf5ff', borderBottom: '1px solid ' + (isDarkMode ? '#1e293b' : '#f3e8ff') }">
              <template #title><span class="text-purple-600 font-bold"><UnorderedListOutlined /> ជ្រើសរើសសំណួរ (Select Criteria)</span></template>
              <a-form-item required :validate-status="formData.errors.criteria_ids ? 'error' : ''" :help="formData.errors.criteria_ids" class="mb-0">
                <div class="max-h-[calc(100vh-300px)] overflow-y-auto pr-2 custom-scrollbar">
                  <a-checkbox-group v-model:value="formData.criteria_ids" class="w-full">
                    <a-row :gutter="[0, 12]">
                      <a-col v-for="c in criteria" :key="c.id" :span="24">
                        <div class="bg-white dark:bg-slate-800/50 border dark:border-slate-800 p-4 rounded-2xl hover:border-purple-400 dark:hover:border-purple-500 transition-all shadow-sm group">
                          <a-checkbox :value="c.id" class="dark:text-slate-300 !flex items-start">
                            <div class="flex flex-col">
                              <span class="font-black text-purple-600 dark:text-purple-400 group-hover:scale-105 transition-transform inline-block mb-1">{{ c.code }}</span> 
                              <span class="font-bold text-xs leading-relaxed">{{ c.question }}</span>
                            </div>
                          </a-checkbox>
                        </div>
                      </a-col>
                    </a-row>
                  </a-checkbox-group>
                </div>
              </a-form-item>
            </a-card>

            <div class="mt-6 flex justify-end">
              <a-space size="middle">
                <BtnCancel @click="router.get(route('evaluation.forms.index'))" size="large" :text="'បោះបង់'" />
                <BtnSave @click="submit" :loading="formData.processing" size="large" :text="'រក្សាទុកទម្រង់ (Save Form)'" />
              </a-space>
            </div>
          </div>
        </a-col>
      </a-row>
    </a-form>
</template>

<script setup>
import { useForm, router } from '@inertiajs/vue3';
import { isDarkMode } from '@/theme/store/theme';
import { 
  ArrowLeftOutlined, 
  EditOutlined, 
  ControlOutlined, 
  InfoCircleOutlined, 
  EnvironmentOutlined, 
  UnorderedListOutlined,
  SaveOutlined
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnBack from '@/Pages/components/buttons/BtnBack.vue';
import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';

const props = defineProps({
  form: Object,
  criteria: Array,
  teachers: Array,
  shifts: Array,
  majorDegreeLevels: Array,
  academicYears: Array,
  semesters: Array,
});

const formData = useForm({
  title: props.form?.title || '',
  description: props.form?.description || '',
  academic_year_id: props.form?.academic_year_id || null,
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
  criteria_ids: props.form?.criteria?.map(c => c.id) || []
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







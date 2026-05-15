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
              
              <a-col :span="24" class="mb-2">
                <div class="flex items-center gap-4">
                  <div class="text-xs font-black text-slate-400 uppercase tracking-widest">របៀបជ្រើសរើស (Selection Mode)</div>
                  <a-radio-group v-model:value="selectionMode" size="small" button-style="solid">
                    <a-radio-button value="curriculum">តាមកម្មវិធីសិក្សា (Curriculum)</a-radio-button>
                    <a-radio-button value="custom">កំណត់ដោយខ្លួនឯង (Custom)</a-radio-button>
                  </a-radio-group>
                </div>
              </a-col>

              <a-col :span="24">
                <div class="p-6 rounded-[2.5rem] bg-slate-50/50 dark:bg-white/5 border border-slate-100 dark:border-white/10">
                   <div class="flex items-center justify-between mb-6">
                      <div class="flex flex-col">
                        <span class="text-xs font-black text-slate-400 uppercase tracking-widest mb-1">ការចាត់តាំង (Assignment)</span>
                        <span class="text-lg font-bold text-slate-700 dark:text-slate-200">សេចក្តីលម្អិតគ្រូ និងមុខវិជ្ជា (Teacher & Subject Details)</span>
                      </div>
                      <a-button type="primary" shape="round" size="large" @click="openAssignmentModal" v-if="selectionMode === 'custom'">
                        <template #icon><PlusOutlined /></template>
                        បន្ថែមគ្រូ និងមុខវិជ្ជា
                      </a-button>
                   </div>

                   <!-- Curriculum Sync Info -->
                   <div v-if="selectionMode === 'curriculum'" class="mb-4 flex flex-col gap-2">
                      <div class="p-4 rounded-2xl bg-blue-50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-800/20 flex items-center justify-between">
                         <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-blue-500 flex items-center justify-center text-white shadow-lg shadow-blue-500/20">
                               <CheckCircleOutlined />
                            </div>
                            <div>
                               <div class="text-[11px] font-black text-blue-400 uppercase tracking-widest">រកឃើញទិន្នន័យ (Curriculum Data Found)</div>
                               <div class="text-sm font-bold text-blue-700 dark:text-blue-300">
                                  {{ uniqueTeachersInCurriculum.length }} គ្រូបង្រៀន និង {{ curriculumSubjects.length }} មុខវិជ្ជា
                               </div>
                            </div>
                         </div>
                         <a-button 
                            type="primary" 
                            size="small" 
                            ghost 
                            class="!rounded-full !text-[10px] font-bold border-blue-200 hover:border-blue-500" 
                            @click="fetchCurriculumData"
                            :loading="loadingSubjects"
                         >
                            <template #icon><SyncOutlined /></template>
                            ទិន្នន័យស្វ័យប្រវត្តិ (Automatic Sync)
                         </a-button>
                      </div>
                   </div>

                   <!-- Empty State -->
                   <div v-if="formData.teacher_subject_pairs.length === 0" class="py-12 flex flex-col items-center justify-center text-slate-300">
                      <div class="text-4xl mb-4 opacity-20"><UsergroupAddOutlined /></div>
                      <div class="text-sm font-bold">មិនទាន់មានការចាត់តាំងនៅឡើយទេ</div>
                      <div class="text-[10px] uppercase tracking-widest mt-1 opacity-50">No assignments yet</div>
                   </div>

                   <!-- Grid of pairs -->
                   <a-row :gutter="[12, 12]">
                      <a-col v-for="(pair, index) in formData.teacher_subject_pairs" :key="index" :xs="24" :md="12">
                         <div class="group relative p-4 rounded-3xl bg-white dark:bg-white/5 border border-slate-100 dark:border-white/10 hover:border-primary-200 dark:hover:border-primary-800 transition-all duration-300 shadow-sm hover:shadow-xl hover:shadow-primary-500/5">
                            <div class="flex items-center gap-4">
                               <AvatarTable 
                                 :size="48" 
                                 :avatar="getTeacherAvatar(pair.teacher_id)" 
                                 :name="getTeacherName(pair.teacher_id)"
                                 shape="square"
                                 borderRadius="1rem"
                               />
                                <div class="flex flex-col flex-1 min-w-0">
                                   <div class="text-sm font-black text-slate-700 dark:text-slate-200 truncate">{{ getTeacherName(pair.teacher_id) }}</div>
                                   <div class="flex items-center gap-2 mt-1">
                                      <div class="w-1.5 h-1.5 rounded-full" :class="pair.subject_id ? 'bg-primary-400' : 'bg-amber-400'"></div>
                                      <div class="text-[11px] font-bold truncate" :class="pair.subject_id ? 'text-primary' : 'text-amber-600'">
                                         {{ pair.subject_id ? getSubjectName(pair.subject_id) : 'មិនបានកំណត់' }}
                                      </div>
                                   </div>
                                </div>
                                <a-button v-if="selectionMode === 'custom'" type="text" danger shape="circle" class="opacity-0 group-hover:opacity-100 transition-opacity" @click="removeTeacher(pair.teacher_id)">
                                   <template #icon><DeleteOutlined /></template>
                                </a-button>
                            </div>
                         </div>
                      </a-col>
                   </a-row>
                </div>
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
                  <a-tooltip title="ចំនួនមតិត្រូវបានកំណត់ស្វ័យប្រវត្តិពីចំនួននិស្សិតតាមកម្មវិធីសិក្សា (Limit is automatically synced from curriculum student count)" placement="topRight">
                    <a-input-number v-model:value="formData.response_limit" :min="1" placeholder="Unlimited" class="w-full" size="large">
                      <template #addonAfter v-if="loadingSubjects && selectionMode === 'curriculum'">
                        <SyncOutlined spin class="text-primary" />
                      </template>
                      <template #addonAfter v-else-if="selectionMode === 'curriculum'">
                         <InfoCircleOutlined class="text-blue-400" />
                      </template>
                    </a-input-number>
                  </a-tooltip>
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

    <!-- Unified Assignment Modal -->
    <a-modal
      v-model:open="assignmentModalVisible"
      title="ចាត់តាំងគ្រូ និងមុខវិជ្ជា (Teacher & Subject Assignment)"
      width="1000px"
      @ok="assignmentModalVisible = false"
      :bodyStyle="{ padding: '0px' }"
      class="premium-modal"
    >
      <div class="flex h-[600px]">
        <!-- Left: Teacher List -->
        <div class="w-1/2 border-r border-slate-100 dark:border-white/10 flex flex-col">
          <div class="p-4 bg-slate-50/50 dark:bg-white/5 border-b border-slate-100 dark:border-white/10">
            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">១. ជ្រើសរើសគ្រូបង្រៀន (Select Teachers)</div>
            <a-input-search v-model:value="assignmentSearchText" placeholder="ស្វែងរកឈ្មោះគ្រូ..." allow-clear />
          </div>
          <div class="flex-1 overflow-y-auto p-2">
            <div v-for="t in filteredTeachersForAssignment" :key="t.id" 
                 class="flex items-center gap-3 p-3 rounded-2xl mb-1 cursor-pointer transition-all"
                 :class="formData.teacher_ids.includes(t.id) ? 'bg-primary-50 dark:bg-primary-900/20 border-primary-100' : 'hover:bg-slate-50 dark:hover:bg-white/5'"
                 @click="toggleTeacherAssignment(t.id)">
              <a-checkbox :checked="formData.teacher_ids.includes(t.id)" @click.stop="toggleTeacherAssignment(t.id)" />
              <AvatarTable 
                :size="32" 
                :avatar="t.avatar" 
                :name="t.name"
                shape="square"
                borderRadius="0.75rem"
              />
              <div class="flex flex-col min-w-0">
                <span class="text-xs font-bold text-slate-700 dark:text-slate-200 truncate">{{ t.name }}</span>
                <span v-if="isTeacherInCurriculum(t.id)" class="text-[8px] text-blue-500 font-bold uppercase">In Curriculum</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Right: Subject Assignment -->
        <div class="w-1/2 flex flex-col bg-slate-50/30 dark:bg-black/10">
          <div class="p-4 bg-slate-50/50 dark:bg-white/5 border-b border-slate-100 dark:border-white/10">
            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">២. ចាត់តាំងមុខវិជ្ជា (Assign Subjects)</div>
          </div>
             <a-table
                v-if="formData.teacher_ids.length > 0"
                :columns="assignmentTableColumns"
                :data-source="assignmentTableData"
                :pagination="{ pageSize: 5, size: 'small', showLessItems: true }"
                size="small"
                :scroll="{ y: 480 }"
                class="premium-table"
             >
                <template #bodyCell="{ column, record }">
                   <template v-if="column.key === 'teacher'">
                      <div class="flex items-center gap-3">
                         <AvatarTable 
                           :size="32" 
                           :avatar="record.teacher.avatar" 
                           :name="record.teacher.name"
                           shape="square"
                           borderRadius="0.5rem"
                         />
                         <div class="text-[11px] font-bold text-slate-700 dark:text-slate-200 truncate">{{ record.teacher.name }}</div>
                      </div>
                   </template>
                   <template v-else-if="column.key === 'subject'">
                      <div class="flex items-center justify-between gap-2">
                         <div class="flex flex-col min-w-0">
                            <span v-if="record.subject_id" class="text-[10px] font-bold text-primary truncate">{{ getSubjectName(record.subject_id) }}</span>
                            <span v-else class="text-[10px] text-slate-400 italic">មិនទាន់កំណត់ (Not Assigned)</span>
                         </div>
                         <a-button type="primary" size="small" ghost class="rounded-lg !text-[10px] h-7" @click="openSubjectSelector(record.id)">
                            {{ record.subject_id ? 'ផ្លាស់ប្តូរ' : 'ជ្រើសរើស' }}
                         </a-button>
                      </div>
                   </template>
                   <template v-else-if="column.key === 'action'">
                      <a-button type="text" danger size="small" @click="toggleTeacherAssignment(record.id)">
                         <template #icon><DeleteOutlined /></template>
                      </a-button>
                   </template>
                </template>
             </a-table>
        </div>
      </div>
      
      <template #footer>
        <div class="flex items-center justify-between p-2">
          <div class="text-xs text-slate-400 px-2">
             កំពុងចាត់តាំង <span class="font-bold text-primary">{{ formData.teacher_subject_pairs.length }}</span> គ្រូ/មុខវិជ្ជា
          </div>
          <a-button type="primary" size="large" class="rounded-xl px-12 shadow-lg shadow-primary-500/20" @click="assignmentModalVisible = false">រក្សាទុកការចាត់តាំង (Save Assignment)</a-button>
        </div>
      </template>
    </a-modal>

    <!-- Subject Selection Modal -->
    <a-modal
      v-model:open="subjectModalVisible"
      title="ជ្រើសរើសមុខវិជ្ជា (Select Subject)"
      width="600px"
      :footer="null"
      centered
      class="premium-modal"
    >
      <div class="p-4">
        <div class="mb-4">
           <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">គ្រូបង្រៀន៖ {{ getTeacherName(currentTeacherForSubject) }}</div>
           <a-input-search 
             v-model:value="subjectSearchText" 
             placeholder="ស្វែងរកឈ្មោះមុខវិជ្ជា..." 
             allow-clear 
             class="premium-search"
           />
        </div>
        
        <a-table
          :columns="[
            { title: 'ឈ្មោះមុខវិជ្ជា (Subject Name)', dataIndex: 'name', key: 'name' },
            { title: '', key: 'action', width: '80px', align: 'center' }
          ]"
          :data-source="filteredSubjectsForAssignment"
          :pagination="{ pageSize: 8, size: 'small' }"
          size="small"
          class="compact-table"
        >
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'name'">
               <div class="flex flex-col">
                  <span class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ record.name }}</span>
                  <span v-if="isSubjectInCurriculum(record.id)" class="text-[8px] text-blue-500 font-bold uppercase">In Curriculum</span>
               </div>
            </template>
            <template v-else-if="column.key === 'action'">
               <a-button 
                 :type="getSubjectForTeacher(currentTeacherForSubject) === record.id ? 'primary' : 'default'"
                 size="small"
                 class="rounded-lg text-[10px]"
                 @click="selectSubjectForTeacher(record.id)"
               >
                 {{ getSubjectForTeacher(currentTeacherForSubject) === record.id ? 'ជ្រើសរើសរួច' : 'ជ្រើសរើស' }}
               </a-button>
            </template>
          </template>
        </a-table>
      </div>
    </a-modal>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { isDarkMode } from '@/theme/store/theme';
import { 
  UnorderedListOutlined,
  SaveOutlined,
  CheckCircleOutlined,
  DeleteOutlined,
  SearchOutlined,
  InfoCircleOutlined,
  ControlOutlined,
  PlusOutlined,
  UsergroupAddOutlined,
  ArrowLeftOutlined,
  SyncOutlined
} from '@ant-design/icons-vue';
import axios from 'axios';
import { message } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnBack from '@/Pages/components/buttons/BtnBack.vue';
import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
import { usePermission } from '@/Pages/Permissions/usePermission';
import AvatarTable from '@/Pages/components/AvatarTable.vue';

const { hasPermission } = usePermission();
const selectionMode = ref('curriculum');

// Unified Assignment Modal States
const assignmentModalVisible = ref(false);
const assignmentSearchText = ref('');

// Subject Selection Modal States
const subjectModalVisible = ref(false);
const currentTeacherForSubject = ref(null);
const subjectSearchText = ref('');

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
  subjects: Array,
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
      curriculumSubjects.value = response.data.subjects || [];
      
      // Auto-set response limit based on student count (Only for new forms)
      if (!props.form && response.data.student_count > 0) {
         formData.response_limit = response.data.student_count;
      }
      
      // Auto-select teachers and subjects from curriculum
      if (curriculumSubjects.value.length > 0) {
        curriculumSubjects.value.forEach(s => {
          if (s.teacher_id) {
            // Add teacher if not already in list
            if (!formData.teacher_ids.includes(s.teacher_id)) {
              formData.teacher_ids = [...formData.teacher_ids, s.teacher_id];
            }
            
            // Add/Update teacher-subject pair
            const pairIdx = formData.teacher_subject_pairs.findIndex(p => p.teacher_id === s.teacher_id);
            if (pairIdx > -1) {
               // Update subject if it was empty or different
               if (!formData.teacher_subject_pairs[pairIdx].subject_id) {
                  const newPairs = [...formData.teacher_subject_pairs];
                  newPairs[pairIdx].subject_id = s.id;
                  formData.teacher_subject_pairs = newPairs;
               }
            } else {
              formData.teacher_subject_pairs = [
                ...formData.teacher_subject_pairs,
                { teacher_id: s.teacher_id, subject_id: s.id }
              ];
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
}, { immediate: true });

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
  syncSubjectIds();
};

const getTeacherName = (id) => props.teachers.find(t => t.id === id)?.name || 'Unknown Teacher';
const getTeacherAvatar = (id) => props.teachers.find(t => t.id === id)?.avatar;

const getSubjectName = (id) => {
  if (!id) return 'មិនបានកំណត់';
  
  const cs = curriculumSubjects.value.find(s => s.id === id);
  if (cs) return cs.name;
  
  // Fallback to the full subjects list if not in current curriculum
  const s = props.subjects?.find(sub => sub.id === id);
  if (s) return s.name;
  
  return 'មិនបានកំណត់';
};

const isTeacherInCurriculum = (teacherId) => {
  return curriculumSubjects.value.some(s => s.teacher_id === teacherId);
};

const uniqueTeachersInCurriculum = computed(() => {
  const teacherIds = curriculumSubjects.value
    .filter(s => s.teacher_id)
    .map(s => s.teacher_id);
  return [...new Set(teacherIds)];
});

const displayedSubjects = computed(() => {
  return selectionMode.value === 'curriculum' ? curriculumSubjects.value : props.subjects;
});

const displayedTeachers = computed(() => {
  if (selectionMode.value === 'curriculum' && curriculumSubjects.value.length > 0) {
    const curriculumTeacherIds = curriculumSubjects.value.map(s => s.teacher_id).filter(id => id);
    return props.teachers.filter(t => curriculumTeacherIds.includes(t.id));
  }
  return props.teachers;
});

/* CATEGORY HELPERS */
const selectedCategory = computed(() => {
  return props.categories.find(c => c.id === formData.category_id);
});

/* UNIFIED ASSIGNMENT HELPERS */
const openAssignmentModal = () => {
  assignmentModalVisible.value = true;
};

const filteredTeachersForAssignment = computed(() => {
  let list = props.teachers || [];
  if (assignmentSearchText.value) {
    const search = assignmentSearchText.value.toLowerCase();
    list = list.filter(t => t.name.toLowerCase().includes(search));
  }
  return list;
});

const toggleTeacherAssignment = (id) => {
  const isSelected = formData.teacher_ids.includes(id);
  
  if (isSelected) {
    // Unselect: Remove from both lists
    formData.teacher_ids = formData.teacher_ids.filter(tId => tId !== id);
    formData.teacher_subject_pairs = formData.teacher_subject_pairs.filter(p => p.teacher_id !== id);
    syncSubjectIds();
  } else {
    // Select: Add to teacher_ids
    formData.teacher_ids = [...formData.teacher_ids, id];
    
    // Always ensure a pair exists for this teacher
    if (!formData.teacher_subject_pairs.find(p => p.teacher_id === id)) {
      let initialSubjectId = null;
      
      // Try auto-assigning subject if teacher is in curriculum
      const curS = curriculumSubjects.value.find(s => s.teacher_id === id);
      if (curS) {
         initialSubjectId = curS.id;
      }
      
      // Update pairs via spread for reactivity
      formData.teacher_subject_pairs = [
        ...formData.teacher_subject_pairs,
        { teacher_id: id, subject_id: initialSubjectId }
      ];
      
      if (initialSubjectId && !formData.subject_ids.includes(initialSubjectId)) {
        formData.subject_ids = [...formData.subject_ids, initialSubjectId];
      }
    }
  }
};

const getSubjectForTeacher = (teacherId) => {
  const pair = formData.teacher_subject_pairs.find(p => p.teacher_id === teacherId);
  return pair ? pair.subject_id : null;
};

const assignSubjectToTeacher = (teacherId, subjectId) => {
  const pairIdx = formData.teacher_subject_pairs.findIndex(p => p.teacher_id === teacherId);
  
  if (pairIdx > -1) {
    // Clone and update for reactivity
    const newPairs = [...formData.teacher_subject_pairs];
    newPairs[pairIdx].subject_id = subjectId || null;
    formData.teacher_subject_pairs = newPairs;
  } else {
    // Add new pair if missing
    formData.teacher_subject_pairs = [
      ...formData.teacher_subject_pairs,
      { teacher_id: teacherId, subject_id: subjectId || null }
    ];
  }
  
  syncSubjectIds();
};

const assignmentTableColumns = [
  { title: 'គ្រូបង្រៀន (Teacher)', dataIndex: 'teacher', key: 'teacher', width: '45%' },
  { title: 'មុខវិជ្ជា (Subject)', dataIndex: 'subject', key: 'subject', width: '45%' },
  { title: '', key: 'action', width: '10%', align: 'center' },
];

const assignmentTableData = computed(() => {
  return formData.teacher_ids.map(id => ({
    id: id,
    teacher: {
      id: id,
      name: getTeacherName(id),
      avatar: getTeacherAvatar(id)
    },
    subject_id: getSubjectForTeacher(id)
  }));
});

const filteredSubjectsForAssignment = computed(() => {
  let list = props.subjects || [];
  if (subjectSearchText.value) {
    const q = subjectSearchText.value.toLowerCase();
    list = list.filter(s => s.name?.toLowerCase().includes(q));
  }
  return list;
});

const openSubjectSelector = (teacherId) => {
  currentTeacherForSubject.value = teacherId;
  subjectSearchText.value = '';
  subjectModalVisible.value = true;
};

const selectSubjectForTeacher = (subjectId) => {
  if (currentTeacherForSubject.value) {
    assignSubjectToTeacher(currentTeacherForSubject.value, subjectId);
    subjectModalVisible.value = false;
  }
};


const isSubjectInCurriculum = (id) => {
  return (curriculumSubjects.value || []).some(cs => cs.id === id);
};

const syncSubjectIds = () => {
  const usedSubjectIds = [...new Set(formData.teacher_subject_pairs.map(p => p.subject_id).filter(id => id))];
  formData.subject_ids = usedSubjectIds;
};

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







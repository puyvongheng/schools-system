<template>
  <div class="min-h-screen bg-[#f8fafc] dark:bg-[#0f172a] p-4 lg:p-8">
    <div class="max-w-[1600px] mx-auto">
      <!-- Header Section -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8">
        <div class="flex items-center gap-4">
          <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-primary to-primary-600 flex items-center justify-center text-white shadow-xl shadow-primary/20">
            <template v-if="form">
              <EditOutlined class="text-2xl" />
            </template>
            <template v-else>
              <PlusOutlined class="text-2xl" />
            </template>
          </div>
          <div>
            <h1 class="text-2xl md:text-3xl font-black text-slate-800 dark:text-white mb-1">
              {{ form ? 'កែប្រែទម្រង់' : 'បង្កើតទម្រង់វាយតម្លៃថ្មី' }}
            </h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm font-medium flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
              {{ form ? 'Update existing evaluation form' : 'Create a new evaluation template for academic assessment' }}
            </p>
          </div>
        </div>
        <div class="flex items-center gap-3">
          <BtnBack route-name="evaluation.forms.index" class="!rounded-2xl !px-6 shadow-sm" />
          <a-button 
            type="primary" 
            class="!h-12 !px-8 !rounded-2xl !text-sm font-bold shadow-xl shadow-primary/30 flex items-center gap-2"
            @click="submit"
            :loading="formData.processing"
          >
            <template #icon><SaveOutlined /></template>
            រក្សាទុកទម្រង់ (Save Form)
          </a-button>
        </div>
      </div>

      <a-form layout="vertical" @submit.prevent="submit">
        <a-row :gutter="[32, 32]">
          <!-- Left Column: Core Settings -->
          <a-col :xs="24" :lg="16" class="space-y-8">
            <!-- Academic Context Card -->
            <a-card class="premium-card !rounded-[2.5rem] overflow-hidden" :bordered="false">
              <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-primary via-primary-400 to-primary-600"></div>
              <div class="p-2">
                <div class="flex items-center gap-3 mb-8">
                  <div class="w-10 h-10 rounded-xl bg-primary/10 flex items-center justify-center text-primary">
                    <InfoCircleOutlined class="text-lg" />
                  </div>
                  <h3 class="text-lg font-black text-slate-800 dark:text-white m-0 uppercase tracking-tight">
                    ព័ត៌មាន និងកម្រិតសិក្សា <span class="text-slate-400 font-medium lowercase">(Form & Academic Context)</span>
                  </h3>
                </div>

                <a-row :gutter="[24, 24]">
                  <a-col :span="24">
                    <a-form-item label="ចំណងជើងទម្រង់ (Form Title)" required :validate-status="formData.errors.title ? 'error' : ''" :help="formData.errors.title">
                      <a-input 
                        v-model:value="formData.title" 
                        placeholder="ឧទាហរណ៍: ការវាយតម្លៃឆមាសទី១ ២០២៥" 
                        class="premium-input !rounded-2xl"
                        size="large" 
                      />
                    </a-form-item>
                  </a-col>
                  
                  <a-col :xs="24" :md="12" :lg="6">
                    <a-form-item label="ឆ្នាំសិក្សា (Academic Year)">
                      <a-select v-model:value="formData.academic_year_id" allowClear size="large" class="premium-select">
                        <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                          {{ y.name }} {{ y.generations ? `(ជំានន់ទី ${y.generations})` : '' }}
                        </a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="12" :lg="6">
                    <a-form-item label="ជំានន់ (Generation)">
                      <a-select v-model:value="formData.generations_id" allowClear size="large" class="premium-select" placeholder="ជ្រើសរើសជំានន់">
                        <a-select-option v-for="g in generations" :key="g" :value="g">ជំានន់ទី {{ g }}</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="12" :lg="6">
                    <a-form-item label="ឆមាស (Semester)">
                      <a-select 
                        v-model:value="formData.semester_id" 
                        allowClear 
                        size="large" 
                        class="premium-select"
                        :disabled="!formData.academic_year_id" 
                        :placeholder="!formData.academic_year_id ? 'សូមជ្រើសរើសឆ្នាំសិក្សាមុន' : 'ជ្រើសរើសឆមាស'"
                      >
                        <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id">ឆមាសទី {{ s.name }}</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="12" :lg="6">
                    <a-form-item label="ឆ្នាំទី (Year Level)">
                      <a-select v-model:value="formData.year_level" allowClear placeholder="ជ្រើសរើសឆ្នាំទី" size="large" class="premium-select">
                        <a-select-option v-for="n in 4" :key="n" :value="n">ឆ្នាំទី {{ n }}</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>

                  <a-col :xs="24" :md="12">
                    <a-form-item label="ជំនាញ/កម្រិត (Major/Degree)">
                      <a-select v-model:value="formData.major_degree_level_id" allowClear size="large" class="premium-select">
                        <a-select-option v-for="m in majorDegreeLevels" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="12">
                    <a-form-item label="វេនសិក្សា (Study Shift)">
                      <a-select v-model:value="formData.study_shift_id" allowClear size="large" class="premium-select">
                        <a-select-option v-for="sh in shifts" :key="sh.id" :value="sh.id">{{ sh.name }}</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                </a-row>
              </div>
            </a-card>

            <!-- Assignment Card -->
            <a-card class="premium-card !rounded-[2.5rem] overflow-hidden" :bordered="false">
              <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-blue-500 via-blue-400 to-cyan-500"></div>
              <div class="p-2">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8">
                  <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-500/10 flex items-center justify-center text-blue-600">
                      <UsergroupAddOutlined class="text-lg" />
                    </div>
                    <div>
                      <h3 class="text-lg font-black text-slate-800 dark:text-white m-0 uppercase tracking-tight">
                        ការចាត់តាំងគ្រូ និងមុខវិជ្ជា <span class="text-slate-400 font-medium lowercase">(Teacher & Subject Assignment)</span>
                      </h3>
                    </div>
                  </div>
                  
                  <div class="flex items-center bg-slate-100 dark:bg-white/5 p-1 rounded-2xl">
                    <a-radio-group v-model:value="selectionMode" size="small" button-style="solid" class="premium-radio-group">
                      <a-radio-button value="curriculum" class="!rounded-xl">តាមកម្មវិធីសិក្សា</a-radio-button>
                      <a-radio-button value="custom" class="!rounded-xl">កំណត់ដោយខ្លួនឯង</a-radio-button>
                    </a-radio-group>
                  </div>
                </div>

                <div class="space-y-6">
                  <!-- Curriculum Info Bar -->
                  <div v-if="selectionMode === 'curriculum'" class="relative overflow-hidden p-6 rounded-[2rem] bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/10 dark:to-indigo-900/10 border border-blue-100 dark:border-blue-800/20">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                      <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-white dark:bg-white/10 flex items-center justify-center text-blue-600 shadow-sm">
                          <SyncOutlined :spin="loadingSubjects" class="text-xl" />
                        </div>
                        <div>
                          <div class="text-[10px] font-black text-blue-400 uppercase tracking-widest mb-1">ស្វ័យប្រវត្តិកម្មកម្មវិធីសិក្សា</div>
                          <div class="text-sm font-bold text-slate-700 dark:text-slate-200">
                            {{ uniqueTeachersInCurriculum.length }} គ្រូបង្រៀន និង {{ curriculumSubjects.length }} មុខវិជ្ជាត្រូវបានរកឃើញ
                          </div>
                        </div>
                      </div>
                      <a-button 
                        type="primary" 
                        shape="round"
                        class="!bg-blue-600 !h-10 !px-6 border-none shadow-lg shadow-blue-600/20 font-bold"
                        @click="fetchCurriculumData"
                        :loading="loadingSubjects"
                      >
                        <template #icon><SyncOutlined /></template>
                        ធ្វើបច្ចុប្បន្នភាពទិន្នន័យ
                      </a-button>
                    </div>
                    <div class="absolute -right-8 -bottom-8 opacity-5">
                      <ControlOutlined class="text-[120px]" />
                    </div>
                  </div>

                  <!-- Assignment Container -->
                  <div class="p-6 rounded-[2.5rem] bg-slate-50/50 dark:bg-white/5 border border-slate-100 dark:border-white/10">
                    <div class="flex items-center justify-between mb-8">
                       <span class="text-sm font-black text-slate-400 uppercase tracking-widest">បញ្ជីការចាត់តាំង (Assignment List)</span>
                       <a-button 
                        v-if="selectionMode === 'custom'" 
                        type="primary" 
                        shape="round" 
                        ghost
                        class="!h-10 font-bold"
                        @click="openAssignmentModal"
                      >
                         <template #icon><PlusOutlined /></template>
                         បន្ថែមការចាត់តាំងថ្មី
                       </a-button>
                    </div>

                    <!-- Empty State -->
                    <div v-if="formData.teacher_subject_pairs.length === 0" class="py-20 flex flex-col items-center justify-center text-center">
                       <div class="w-20 h-20 rounded-[2rem] bg-slate-100 dark:bg-white/5 flex items-center justify-center text-slate-300 dark:text-slate-700 mb-6">
                         <UsergroupAddOutlined class="text-4xl" />
                       </div>
                       <h4 class="text-lg font-black text-slate-400 m-0">មិនទាន់មានការចាត់តាំងនៅឡើយទេ</h4>
                       <p class="text-slate-300 dark:text-slate-600 text-xs font-medium uppercase tracking-widest mt-2">No assignments currently active</p>
                    </div>

                    <!-- Grid of Pairs -->
                    <a-row :gutter="[20, 20]">
                       <a-col v-for="(pair, index) in formData.teacher_subject_pairs" :key="index" :xs="24" :md="12">
                          <div class="group relative p-5 rounded-[2rem] bg-white dark:bg-white/5 border border-slate-100 dark:border-white/10 hover:border-primary-200 dark:hover:border-primary-800 transition-all duration-300 shadow-sm hover:shadow-xl hover:shadow-primary-500/5">
                             <div class="flex items-center gap-4">
                                <AvatarTable 
                                  :size="56" 
                                  :avatar="getTeacherAvatar(pair.teacher_id)" 
                                  :name="getTeacherName(pair.teacher_id)"
                                  shape="square"
                                  borderRadius="1.25rem"
                                  class="shadow-sm"
                                />
                                <div class="flex flex-col flex-1 min-w-0">
                                   <div class="text-[15px] font-black text-slate-800 dark:text-white truncate mb-1">
                                      {{ getTeacherName(pair.teacher_id) }}
                                   </div>
                                   <div class="flex items-center gap-2">
                                      <div class="px-3 py-1 rounded-lg bg-slate-100 dark:bg-white/5 text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                                         <BookOutlined class="text-[10px]" />
                                         {{ pair.subject_id ? getSubjectName(pair.subject_id) : 'មិនបានកំណត់មុខវិជ្ជា' }}
                                      </div>
                                   </div>
                                </div>
                                <a-button 
                                  v-if="selectionMode === 'custom'" 
                                  type="text" 
                                  danger 
                                  shape="circle" 
                                  class="!w-10 !h-10 opacity-0 group-hover:opacity-100 transition-all hover:bg-red-50 dark:hover:bg-red-500/10" 
                                  @click="removeTeacher(pair.teacher_id)"
                                >
                                   <template #icon><DeleteOutlined /></template>
                                </a-button>
                             </div>
                          </div>
                       </a-col>
                    </a-row>
                  </div>
                </div>
              </div>
            </a-card>

            <!-- Additional Settings Card -->
            <a-card class="premium-card !rounded-[2.5rem] overflow-hidden" :bordered="false">
              <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-amber-500 via-amber-400 to-orange-500"></div>
              <div class="p-2">
                <div class="flex items-center gap-3 mb-8">
                  <div class="w-10 h-10 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600">
                    <ControlOutlined class="text-lg" />
                  </div>
                  <h3 class="text-lg font-black text-slate-800 dark:text-white m-0 uppercase tracking-tight">
                    ការកំណត់បន្ថែម <span class="text-slate-400 font-medium lowercase">(Additional Settings)</span>
                  </h3>
                </div>

                <a-row :gutter="[24, 24]">
                  <a-col :xs="24" :md="12" :lg="8">
                    <a-form-item label="ថ្ងៃផុតកំណត់ (Expiry Date)">
                      <a-date-picker 
                        v-model:value="formData.expires_at" 
                        show-time 
                        placeholder="ជ្រើសរើសថ្ងៃផុតកំណត់" 
                        class="premium-input !w-full" 
                        value-format="YYYY-MM-DD HH:mm:ss" 
                        size="large" 
                      />
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="6" :lg="8">
                    <a-form-item label="តម្រូវឱ្យចូលប្រើ (Requires Login)">
                      <div class="flex items-center gap-3 h-12 px-4 rounded-2xl bg-slate-50 dark:bg-white/5 border border-slate-100 dark:border-white/10">
                        <a-switch v-model:checked="formData.requires_login" checked-children="បាទ" un-checked-children="ទេ" />
                        <span class="text-xs font-bold text-slate-500">{{ formData.requires_login ? 'តម្រូវឱ្យចូល' : 'មិនតម្រូវ' }}</span>
                      </div>
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="6" :lg="8">
                    <a-form-item label="កំណត់ចំនួនមតិ (Response Limit)">
                      <a-input-number 
                        v-model:value="formData.response_limit" 
                        :min="1" 
                        placeholder="Unlimited" 
                        class="premium-input !w-full" 
                        size="large"
                      >
                        <template #addonAfter>
                           <InfoCircleOutlined class="text-slate-400" />
                        </template>
                      </a-input-number>
                    </a-form-item>
                  </a-col>

                  <a-col :span="24">
                    <a-form-item label="ការពិពណ៌នា (Form Description)">
                      <a-textarea 
                        v-model:value="formData.description" 
                        placeholder="បញ្ចូលការពិពណ៌នាខ្លីៗអំពីគោលបំណងនៃទម្រង់នេះ..." 
                        :rows="3" 
                        class="premium-input !rounded-2xl"
                      />
                    </a-form-item>
                  </a-col>
                </a-row>
              </div>
            </a-card>
          </a-col>

          <!-- Right Column: Sidebar -->
          <a-col :xs="24" :lg="8">
            <div class="sticky top-8 space-y-8">
              <!-- Template Card -->
              <a-card class="premium-card !rounded-[2.5rem] overflow-hidden" :bordered="false">
                <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-purple-500 via-purple-400 to-pink-500"></div>
                <div class="p-2">
                  <div class="flex items-center gap-3 mb-8">
                    <div class="w-10 h-10 rounded-xl bg-purple-500/10 flex items-center justify-center text-purple-600">
                      <UnorderedListOutlined class="text-lg" />
                    </div>
                    <h3 class="text-lg font-black text-slate-800 dark:text-white m-0 uppercase tracking-tight">
                      ជ្រើសរើសពុម្ពគំរូ <span class="text-slate-400 font-medium lowercase">(Template)</span>
                    </h3>
                  </div>

                  <a-form-item required :validate-status="formData.errors.category_id ? 'error' : ''" :help="formData.errors.category_id">
                    <a-select 
                      v-model:value="formData.category_id" 
                      placeholder="ជ្រើសរើសពុម្ពគំរូស្ដង់ដា"
                      size="large"
                      class="premium-select"
                    >
                      <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                        {{ cat.name }}
                      </a-select-option>
                    </a-select>
                  </a-form-item>

                  <div v-if="selectedCategory" class="mt-8 p-6 rounded-[2rem] bg-gradient-to-br from-purple-50 to-pink-50 dark:from-purple-900/10 dark:to-pink-900/10 border border-purple-100 dark:border-purple-800/30">
                    <div class="flex items-center justify-between mb-4">
                      <div class="flex items-center gap-2">
                        <div class="w-2 h-4 rounded-full bg-purple-500"></div>
                        <span class="text-[11px] font-black text-purple-600 uppercase tracking-widest">លក្ខណៈវិនិច្ឆ័យ ({{ selectedCategory.criteria?.length || 0 }} Criteria)</span>
                      </div>
                    </div>
                    <div class="max-h-[350px] overflow-y-auto pr-2 custom-scrollbar space-y-3">
                      <div v-for="c in selectedCategory.criteria" :key="c.id" class="flex gap-3 items-start group">
                         <div class="w-8 h-8 rounded-lg bg-white dark:bg-white/10 flex items-center justify-center text-[10px] font-black text-purple-600 shadow-sm border border-purple-100/50 dark:border-white/5 shrink-0 group-hover:bg-purple-500 group-hover:text-white transition-all duration-300">
                            {{ c.code }}
                         </div>
                         <p class="text-[11px] text-slate-600 dark:text-slate-400 font-bold leading-relaxed m-0 pt-1 group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors">
                            {{ c.question }}
                         </p>
                      </div>
                    </div>
                  </div>
                </div>
              </a-card>

              <!-- Quick Summary Card -->
              <a-card class="premium-card !rounded-[2.5rem] bg-slate-900 border-none shadow-2xl shadow-slate-900/40" :bordered="false">
                <div class="p-2">
                  <div class="flex items-center gap-3 mb-8">
                    <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white">
                      <CheckCircleOutlined class="text-lg" />
                    </div>
                    <h3 class="text-lg font-black text-white m-0 uppercase tracking-tight">សង្ខេបទម្រង់ <span class="text-slate-400 font-medium lowercase">(Summary)</span></h3>
                  </div>

                  <div class="space-y-4">
                    <div class="flex items-center justify-between p-4 rounded-2xl bg-white/5 border border-white/5">
                      <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">សរុបគ្រូបង្រៀន</span>
                      <span class="text-xl font-black text-white">{{ formData.teacher_ids.length }}</span>
                    </div>
                    <div class="flex items-center justify-between p-4 rounded-2xl bg-white/5 border border-white/5">
                      <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">សរុបមុខវិជ្ជា</span>
                      <span class="text-xl font-black text-white">{{ formData.subject_ids.length }}</span>
                    </div>
                    <div class="flex items-center justify-between p-4 rounded-2xl bg-white/5 border border-white/5">
                      <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">កម្រិតពិន្ទុ</span>
                      <span class="text-xl font-black text-white">1 - 5</span>
                    </div>
                  </div>

                  <div class="mt-8 pt-6 border-t border-white/10 flex flex-col gap-3">
                    <BtnSave 
                      v-if="hasPermission('evaluations.evaluationforms.create') || hasPermission('evaluations.evaluationforms.edit')" 
                      @click="submit" 
                      :loading="formData.processing" 
                      class="!w-full !h-14 !rounded-2xl !text-base shadow-xl shadow-primary/20"
                      :text="form ? 'ធ្វើបច្ចុប្បន្នភាព' : 'រក្សាទុកទម្រង់'" 
                    />
                    <a-button 
                      block 
                      size="large" 
                      class="!h-12 !rounded-2xl !bg-transparent !text-slate-400 !border-white/10 hover:!text-white hover:!border-white/20"
                      @click="router.get(route('evaluation.forms.index'))"
                    >
                      បោះបង់ (Cancel)
                    </a-button>
                  </div>
                </div>
              </a-card>
            </div>
          </a-col>
        </a-row>
      </a-form>
    </div>

    <!-- Assignments Modal -->
    <a-modal
      v-model:open="assignmentModalVisible"
      title="ចាត់តាំងគ្រូ និងមុខវិជ្ជា (Assignment Manager)"
      width="1100px"
      @ok="assignmentModalVisible = false"
      :bodyStyle="{ padding: '0px' }"
      class="premium-modal"
    >
      <div class="flex h-[650px] overflow-hidden">
        <!-- Sidebar: Teacher Selection -->
        <div class="w-[40%] border-r border-slate-100 dark:border-white/10 flex flex-col bg-slate-50/50 dark:bg-white/5">
          <div class="p-6 border-b border-slate-100 dark:border-white/10">
            <h4 class="text-sm font-black text-slate-800 dark:text-white uppercase tracking-wider mb-4 flex items-center gap-2">
              <span class="w-6 h-6 rounded-lg bg-primary/10 text-primary flex items-center justify-center text-[10px]">1</span>
              ជ្រើសរើសគ្រូបង្រៀន
            </h4>
            <a-input-search 
              v-model:value="assignmentSearchText" 
              placeholder="ស្វែងរកឈ្មោះគ្រូ..." 
              allow-clear 
              size="large"
              class="premium-input-search"
            />
          </div>
          <div class="flex-1 overflow-y-auto p-4 space-y-2 custom-scrollbar">
            <div v-for="t in filteredTeachersForAssignment" :key="t.id" 
                 class="group flex items-center gap-4 p-4 rounded-3xl cursor-pointer transition-all border border-transparent"
                 :class="formData.teacher_ids.includes(t.id) ? 'bg-white dark:bg-white/10 shadow-lg shadow-primary/5 border-primary/20' : 'hover:bg-white dark:hover:bg-white/5'"
                 @click="toggleTeacherAssignment(t.id)">
              <div class="relative">
                <AvatarTable 
                  :size="48" 
                  :avatar="t.avatar" 
                  :name="t.name"
                  shape="square"
                  borderRadius="1rem"
                />
                <div v-if="formData.teacher_ids.includes(t.id)" class="absolute -top-1 -right-1 w-5 h-5 bg-primary rounded-full flex items-center justify-center text-white border-2 border-white dark:border-slate-800 scale-110">
                   <CheckOutlined class="text-[8px] font-black" />
                </div>
              </div>
              <div class="flex flex-col min-w-0 flex-1">
                <span class="text-sm font-bold text-slate-700 dark:text-slate-200 truncate">{{ t.name }}</span>
                <span v-if="isTeacherInCurriculum(t.id)" class="text-[9px] text-blue-500 font-black uppercase tracking-tighter mt-0.5">Found in Curriculum</span>
              </div>
              <a-checkbox :checked="formData.teacher_ids.includes(t.id)" @click.stop="toggleTeacherAssignment(t.id)" class="opacity-0 group-hover:opacity-100" />
            </div>
          </div>
        </div>

        <!-- Main Content: Subject Linkage -->
        <div class="w-[60%] flex flex-col bg-white dark:bg-[#0f172a]">
          <div class="p-6 border-b border-slate-100 dark:border-white/10 bg-slate-50/30 dark:bg-black/10">
            <h4 class="text-sm font-black text-slate-800 dark:text-white uppercase tracking-wider mb-0 flex items-center gap-2">
              <span class="w-6 h-6 rounded-lg bg-blue-500/10 text-blue-600 flex items-center justify-center text-[10px]">2</span>
              ភ្ជាប់មុខវិជ្ជាទៅគ្រូ
            </h4>
          </div>
          <div class="flex-1 overflow-hidden p-6">
             <div v-if="formData.teacher_ids.length === 0" class="h-full flex flex-col items-center justify-center text-center opacity-40">
                <div class="w-20 h-20 rounded-3xl bg-slate-100 dark:bg-white/5 flex items-center justify-center mb-6">
                   <SwapOutlined class="text-4xl" />
                </div>
                <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">សូមជ្រើសរើសគ្រូបង្រៀនពីផ្នែកខាងឆ្វេង</p>
             </div>
             <a-table
                v-else
                :columns="assignmentTableColumns"
                :data-source="assignmentTableData"
                :pagination="{ pageSize: 10, size: 'small' }"
                size="middle"
                class="premium-table"
             >
                <template #bodyCell="{ column, record }">
                   <template v-if="column.key === 'teacher'">
                      <div class="flex items-center gap-3">
                         <AvatarTable 
                           :size="40" 
                           :avatar="record.teacher.avatar" 
                           :name="record.teacher.name"
                           shape="square"
                           borderRadius="0.75rem"
                         />
                         <div class="text-[13px] font-black text-slate-700 dark:text-slate-200 truncate">{{ record.teacher.name }}</div>
                      </div>
                   </template>
                   <template v-else-if="column.key === 'subject'">
                      <div class="flex items-center justify-between bg-slate-50 dark:bg-white/5 p-2 px-3 rounded-xl border border-slate-100 dark:border-white/10 group">
                         <div class="flex flex-col min-w-0">
                            <span v-if="record.subject_id" class="text-[11px] font-bold text-primary truncate">{{ getSubjectName(record.subject_id) }}</span>
                            <span v-else class="text-[11px] text-slate-400 font-medium italic">មិនទាន់កំណត់</span>
                         </div>
                         <a-button type="primary" size="small" ghost class="!rounded-lg !text-[10px] !h-7 !px-3 font-bold" @click="openSubjectSelector(record.id)">
                            ជ្រើសរើស
                         </a-button>
                      </div>
                   </template>
                   <template v-else-if="column.key === 'action'">
                      <a-button type="text" danger shape="circle" class="hover:bg-red-50 dark:hover:bg-red-500/10" @click="toggleTeacherAssignment(record.id)">
                         <template #icon><DeleteOutlined /></template>
                      </a-button>
                   </template>
                </template>
             </a-table>
          </div>
        </div>
      </div>
      
      <template #footer>
        <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-white/5 border-t border-slate-100 dark:border-white/10">
          <div class="flex items-center gap-4">
             <div class="px-4 py-2 rounded-xl bg-white dark:bg-white/5 border border-slate-100 dark:border-white/10 flex items-center gap-3">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">គ្រូសរុប</div>
                <div class="text-lg font-black text-primary">{{ formData.teacher_ids.length }}</div>
             </div>
          </div>
          <a-button 
            type="primary" 
            size="large" 
            class="!h-12 !px-12 !rounded-2xl font-black shadow-xl shadow-primary/20" 
            @click="assignmentModalVisible = false"
          >
            រួចរាល់ (Finish Setup)
          </a-button>
        </div>
      </template>
    </a-modal>

    <!-- Subject Picker Modal -->
    <a-modal
      v-model:open="subjectModalVisible"
      title="ជ្រើសរើសមុខវិជ្ជា (Subject Picker)"
      width="600px"
      :footer="null"
      centered
      class="premium-modal"
    >
      <div class="p-6">
        <div class="flex items-center gap-4 mb-8">
           <div class="w-12 h-12 rounded-2xl bg-primary/10 flex items-center justify-center text-primary">
              <BookOutlined class="text-xl" />
           </div>
           <div>
              <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">កំពុងចាត់តាំងមុខវិជ្ជាជូន</div>
              <div class="text-base font-black text-slate-800 dark:text-white">{{ getTeacherName(currentTeacherForSubject) }}</div>
           </div>
        </div>

        <div class="mb-6">
           <a-input-search 
             v-model:value="subjectSearchText" 
             placeholder="ស្វែងរកតាមឈ្មោះមុខវិជ្ជា..." 
             allow-clear 
             size="large"
             class="premium-input-search"
           />
        </div>
        
        <div class="max-h-[400px] overflow-y-auto custom-scrollbar pr-2">
           <div v-for="s in filteredSubjectsForAssignment" :key="s.id" 
                class="flex items-center justify-between p-4 rounded-2xl mb-2 cursor-pointer transition-all border border-slate-100 dark:border-white/10 hover:border-primary-300 hover:bg-primary-50/30 dark:hover:bg-primary-900/10"
                @click="selectSubjectForTeacher(s.id)">
              <div class="flex flex-col min-w-0">
                 <span class="text-sm font-bold text-slate-700 dark:text-slate-200 truncate">{{ s.name }}</span>
                 <span v-if="isSubjectInCurriculum(s.id)" class="text-[9px] text-blue-500 font-black uppercase tracking-tight mt-0.5">Recommended from Curriculum</span>
              </div>
              <div v-if="getSubjectForTeacher(currentTeacherForSubject) === s.id" class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center shadow-lg shadow-primary/20">
                 <CheckOutlined class="text-xs" />
              </div>
              <a-button v-else type="text" shape="circle" class="text-slate-300 group-hover:text-primary transition-colors">
                 <RightOutlined />
              </a-button>
           </div>
        </div>
      </div>
    </a-modal>
  </div>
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
  SyncOutlined,
  EditOutlined,
  BookOutlined,
  SwapOutlined,
  CheckOutlined,
  RightOutlined
} from '@ant-design/icons-vue';
import axios from 'axios';
import { message } from 'ant-design-vue';
import BtnBack from '@/Pages/components/buttons/BtnBack.vue';
import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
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
  return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(formData.academic_year_id));
});

// Watch academic year to reset semester and fetch new ones from server
watch(() => formData.academic_year_id, (newVal) => {
  formData.semester_id = null;
  if (newVal) {
    router.reload({
      data: { academic_year_id: newVal },
      only: ['semesters'],
      preserveState: true,
      preserveScroll: true
    });
  }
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







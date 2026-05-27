<template>
      <!-- Header Section using PageHeader -->
      <PageHeader 
        :title="form ? 'កែប្រែទម្រង់' : 'បង្កើតទម្រង់វាយតម្លៃថ្មី'"
        :sub-title="form ? 'Update existing evaluation form' : 'Create a new evaluation template for academic assessment'"
      >
        <template #extra>
          <a-button 
            type="primary" 
            @click="submit"
            :loading="formData.processing"
          >
            <template #icon><SaveOutlined /></template>
            រក្សាទុកទម្រង់ (Save Form)
          </a-button>
        </template>
      </PageHeader>

      <a-form layout="vertical" @submit.prevent="submit">
        <a-row :gutter="[32, 32]">
          <!-- Left Column: Core Settings -->
          <a-col :xs="24" :lg="16" class="space-y-8">
            <!-- Academic Context Card -->
            <a-card >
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
                        size="large" 
                      />
                    </a-form-item>
                  </a-col>

                  <a-col :xs="24" :md="12" :lg="6">
                    <a-form-item label="ប្រភេទអ្នកវាយតម្លៃ (Evaluator Type)" required :validate-status="formData.errors.evaluator_type ? 'error' : ''" :help="formData.errors.evaluator_type">
                      <a-select v-model:value="formData.evaluator_type" size="large" class="premium-select">
                        <a-select-option value="student">និស្សិតវាយតម្លៃ (Student)</a-select-option>
                        <a-select-option value="management">ថ្នាក់ដឹកនាំវាយតម្លៃ (Management)</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                  
                  <a-col :xs="24" :md="12" :lg="6">
                    <a-form-item label="ឆ្នាំសិក្សា (Academic Year)" required :validate-status="formData.errors.academic_year_id ? 'error' : ''" :help="formData.errors.academic_year_id">
                      <a-select v-model:value="formData.academic_year_id" allowClear size="large" class="premium-select">
                        <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                          {{ y.name }} {{ y.generations ? `(ជំានន់ទី ${y.generations})` : '' }}
                        </a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="12" :lg="6" v-if="formData.evaluator_type === 'student'">
                    <a-form-item label="ជំានន់ (Generation)" required :validate-status="formData.errors.generations_id ? 'error' : ''" :help="formData.errors.generations_id">
                      <a-select v-model:value="formData.generations_id" allowClear size="large" class="premium-select" placeholder="ជ្រើសរើសជំានន់">
                        <template v-for="y in academicYears" :key="y.id">
                          <a-select-option v-if="y.generations" :value="y.id">ជំានន់ទី {{ y.generations }}</a-select-option>
                        </template>
                      </a-select>
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="12" :lg="6">
                    <a-form-item label="ឆមាស (Semester)" required :validate-status="formData.errors.semester_id ? 'error' : ''" :help="formData.errors.semester_id">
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
                  <a-col :xs="24" :md="12" :lg="6" v-if="formData.evaluator_type === 'student'">
                    <a-form-item label="ឆ្នាំទី (Year Level)" required :validate-status="formData.errors.year_level ? 'error' : ''" :help="formData.errors.year_level">
                      <a-select v-model:value="formData.year_level" allowClear placeholder="ជ្រើសរើសឆ្នាំទី" size="large" class="premium-select">
                        <a-select-option v-for="n in 4" :key="n" :value="n">ឆ្នាំទី {{ n }}</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>

                  <a-col :xs="24" :md="12" v-if="formData.evaluator_type === 'student'">
                    <a-form-item label="ជំនាញ/កម្រិត (Major/Degree)" required :validate-status="formData.errors.major_degree_level_id ? 'error' : ''" :help="formData.errors.major_degree_level_id">
                      <a-select v-model:value="formData.major_degree_level_id" allowClear size="large" class="premium-select">
                        <a-select-option v-for="m in majorDegreeLevels" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                  <a-col :xs="24" :md="12" v-if="formData.evaluator_type === 'student'">
                    <a-form-item label="វេនសិក្សា (Study Shift)" required :validate-status="formData.errors.study_shift_id ? 'error' : ''" :help="formData.errors.study_shift_id">
                      <a-select v-model:value="formData.study_shift_id" allowClear size="large" class="premium-select">
                        <a-select-option v-for="sh in shifts" :key="sh.id" :value="sh.id">{{ sh.name }}</a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                </a-row>
              </div>
            </a-card>

            <!-- Assignment Card -->
            <a-card >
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
                  
                    <a-radio-group v-model:value="selectionMode" size="small" >
                      <a-radio-button value="curriculum" v-if="formData.evaluator_type === 'student'">តាមកម្មវិធីសិក្សា</a-radio-button>
                      <a-radio-button value="custom" >កំណត់ដោយខ្លួនឯង</a-radio-button>
                    </a-radio-group>
                </div>

                <div class="space-y-6">
                  <!-- Curriculum Info Bar -->
            <!-- Curriculum Info Bar -->
<a-alert
  v-if="selectionMode === 'curriculum'"
  type="info"
  show-icon
  banner
  class="mb-6"
>
  <template #icon>
    <SyncOutlined :spin="loadingSubjects" />
  </template>

  <template #message>
    <a-row
      justify="space-between"
      align="middle"
      :gutter="[16, 16]"
    >
      <!-- Left Info -->
      <a-col flex="auto">
        <a-space align="start">
          <a-avatar
            :size="48"
            shape="square"
          >
            <template #icon>
              <ControlOutlined />
            </template>
          </a-avatar>

          <a-space direction="vertical" size="small">
            <a-typography-text type="secondary">
              ស្វ័យប្រវត្តិកម្មកម្មវិធីសិក្សា
            </a-typography-text>

            <a-typography-text strong>
              {{ uniqueTeachersInCurriculum.length }}
              គ្រូបង្រៀន និង
              {{ curriculumSubjects.length }}
              មុខវិជ្ជាត្រូវបានរកឃើញ
            </a-typography-text>
          </a-space>
        </a-space>
      </a-col>

      <!-- Action -->
      <a-col>
        <a-button
          type="primary"
          :loading="loadingSubjects"
          @click="fetchCurriculumData"
        >
          <template #icon>
            <SyncOutlined />
          </template>

          ធ្វើបច្ចុប្បន្នភាពទិន្នន័យ
        </a-button>
      </a-col>
    </a-row>
  </template>
</a-alert>


             <!-- Assignment Container -->


<a-card
>
  <!-- Header -->
  <a-row justify="space-between" align="middle" class="mb-6">
    <a-col>
      <a-typography-text strong type="secondary">
        បញ្ជីការចាត់តាំង (Assignment List)
      </a-typography-text>
    </a-col>

    <a-col>
      <a-button
        v-if="selectionMode === 'custom'"
        type="primary"
        @click="openAssignmentModal"
      >
        <template #icon>
          <PlusOutlined />
        </template>

        បន្ថែមការចាត់តាំងថ្មី
      </a-button>
    </a-col>
  </a-row>

  <!-- Empty State -->
  <div
    v-if="formData.teacher_subject_pairs.length === 0"
    style="padding: 80px 0"
  >
    <a-empty>
      <template #image>
        <UsergroupAddOutlined style="font-size: 60px; color: #bfbfbf" />
      </template>

      <template #description>
        <div>
          <a-typography-title :level="5">
            មិនទាន់មានការចាត់តាំងនៅឡើយទេ
          </a-typography-title>

          <a-typography-text type="secondary">
            No assignments currently active
          </a-typography-text>
        </div>
      </template>
    </a-empty>
  </div>




  <!-- Assignment Grid -->
  <a-row
    v-else
    :gutter="[16, 16]"
  >
    <a-col
      v-for="(pair, index) in formData.teacher_subject_pairs"
      :key="index"
      :xs="24"
      :sm="24"
      :md="12"
      :lg="12"
      :xl="8"
    >
      <a-card
        hoverable
        :bordered="true"
      >
        <a-row
          align="middle"
          :gutter="16"
        >
          <!-- Avatar -->
          <a-col flex="56px">
            <AvatarTable
              :size="56"
              :avatar="getTeacherAvatar(pair.teacher_id)"
              :name="getTeacherName(pair.teacher_id)"
              shape="square"
            />
          </a-col>

          <!-- Info -->
          <a-col flex="auto">
            <a-space direction="vertical" size="small">
              <a-typography-text strong>
                {{ getTeacherName(pair.teacher_id) }}
              </a-typography-text>

              <a-tag color="blue">
                <template #icon>
                  <BookOutlined />
                </template>

                {{
                  pair.subject_id
                    ? getSubjectName(pair.subject_id)
                    : 'មិនបានកំណត់មុខវិជ្ជា'
                }}
              </a-tag>
            </a-space>
          </a-col>

          <!-- Delete -->
          <a-col v-if="selectionMode === 'custom'">
            <a-popconfirm
              title="លុបការចាត់តាំងនេះ?"
              ok-text="យល់ព្រម"
              cancel-text="បោះបង់"
              @confirm="removeTeacher(pair.teacher_id)"
            >
          
              <BtnDelete />
            </a-popconfirm>
          </a-col>
        </a-row>
      </a-card>
    </a-col>
  </a-row>
</a-card>


                </div>
              </div>
            </a-card>

            <!-- Additional Settings Card -->
            <a-card >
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
    
    <a-card size="small">
      <a-row align="middle" justify="space-between">
        
        <!-- Switch -->
        <a-col>
          <a-switch
            v-model:checked="formData.requires_login"
            checked-children="បាទ"
            un-checked-children="ទេ"
          />
        </a-col>

        <!-- Status -->
        <a-col>
          <a-tag :color="formData.requires_login ? 'blue' : 'default'">
            {{
              formData.requires_login
                ? 'តម្រូវឱ្យចូល'
                : 'មិនតម្រូវ'
            }}
          </a-tag>
        </a-col>

      </a-row>
    </a-card>

  </a-form-item>
</a-col>


                  <a-col :xs="24" :md="6" :lg="8">
                    <a-form-item label="កំណត់ចំនួនមតិ (Response Limit)">
                      <a-input-number 
                        v-model:value="formData.response_limit" 
                        :min="1" 
                        placeholder="Unlimited" 
                        size="large"
                      >
                        <template #addonAfter>
                           <InfoCircleOutlined class="text-slate-400" />
                        </template>
                      </a-input-number>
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
              <a-card >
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

          <a-card
  v-if="selectedCategory"
  size="small"
  class="mt-6"
>
  <!-- Header -->
  <a-row
    justify="space-between"
    align="middle"
    class="mb-4"
  >
    <a-col>
      <a-space align="center">
        
        <a-badge status="processing" color="purple" />

        <a-typography-text strong>
          លក្ខណៈវិនិច្ឆ័យ
          ({{ selectedCategory.criteria?.length || 0 }} Criteria)
        </a-typography-text>

      </a-space>
    </a-col>
  </a-row>

  <!-- Criteria List -->
  <a-list
    :data-source="selectedCategory.criteria"
    :split="false"
    size="small"
    style="max-height: 350px; overflow-y: auto"
  >
    <template #renderItem="{ item }">
      <a-list-item>
        
        <a-space align="start">
          
          <!-- Code -->
          <a-avatar
            shape="square"
            size="small"
          >
            {{ item.code }}
          </a-avatar>

          <!-- Question -->
          <a-typography-text>
            {{ item.question }}
          </a-typography-text>

        </a-space>

      </a-list-item>
    </template>
  </a-list>
</a-card>


                </div>
              </a-card>



              <!-- Quick Summary Card -->
           <a-card>
  <!-- Header -->
  <a-space
    align="center"
    class="mb-6"
  >
    <a-avatar
      :size="40"
      shape="square"
    >
      <template #icon>
        <CheckCircleOutlined />
      </template>
    </a-avatar>

    <a-typography-title
      :level="4"
      style="margin: 0"
    >
      សង្ខេបទម្រង់
      <a-typography-text type="secondary">
        (Summary)
      </a-typography-text>
    </a-typography-title>
  </a-space>

  <!-- Summary Stats -->
  <a-space
    direction="vertical"
    style="width: 100%"
    size="middle"
  >
    <!-- Teachers -->
    <a-card size="small">
      <a-row justify="space-between" align="middle">
        <a-col>
          <a-typography-text type="secondary">
            សរុបគ្រូបង្រៀន
          </a-typography-text>
        </a-col>

        <a-col>
          <a-statistic
            :value="formData.teacher_ids.length"
            :value-style="{ fontSize: '20px' }"
          />
        </a-col>
      </a-row>
    </a-card>

    <!-- Subjects -->
    <a-card size="small">
      <a-row justify="space-between" align="middle">
        <a-col>
          <a-typography-text type="secondary">
            សរុបមុខវិជ្ជា
          </a-typography-text>
        </a-col>

        <a-col>
          <a-statistic
            :value="formData.subject_ids.length"
            :value-style="{ fontSize: '20px' }"
          />
        </a-col>
      </a-row>
    </a-card>

    <!-- Score -->
    <a-card size="small">
      <a-row justify="space-between" align="middle">
        <a-col>
          <a-typography-text type="secondary">
            កម្រិតពិន្ទុ
          </a-typography-text>
        </a-col>

        <a-col>
          <a-typography-text strong>
            1 - 5
          </a-typography-text>
        </a-col>
      </a-row>
    </a-card>
  </a-space>

  <!-- Actions -->
  <a-divider />

  <a-space
    direction="vertical"
    style="width: 100%"
    size="middle"
  >
    <BtnSave
      v-if="
        hasPermission('evaluations.evaluationforms.create') ||
        hasPermission('evaluations.evaluationforms.edit')
      "
      block
      size="large"
      @click="submit"
      :loading="formData.processing"
      :text="form ? 'ធ្វើបច្ចុប្បន្នភាព' : 'រក្សាទុកទម្រង់'"
    />

    <a-button
      block
      size="large"
      @click="router.get(route('evaluation.forms.index'))"
    >
      បោះបង់ (Cancel)
    </a-button>
  </a-space>
</a-card>

            </div>
          </a-col>
        </a-row>
      </a-form>

<!-- Assignment Modal -->
<a-modal
  v-model:open="assignmentModalVisible"
  title="ចាត់តាំងគ្រូ និងមុខវិជ្ជា (Assignment Manager)"
  width="1100px"
  :footer="null"
>

  <a-row :gutter="0">

    <!-- LEFT: Teacher Selection -->
    <a-col :xs="24" :md="10">

      <a-card
        :bordered="false"
        style="height: 650px"
      >

        <!-- Header -->
        <a-space
          direction="vertical"
          style="width: 100%"
          size="middle"
        >
          <a-space align="center">

            <a-avatar
              size="small"
              style="background: #1677ff"
            >
              1
            </a-avatar>

            <a-typography-text strong>
              ជ្រើសរើសគ្រូបង្រៀន
            </a-typography-text>

          </a-space>

          <a-input-search
            v-model:value="assignmentSearchText"
            placeholder="ស្វែងរកឈ្មោះគ្រូ..."
            allow-clear
          />
        </a-space>

        <a-divider />

        <!-- Teacher List -->
        <a-list
          :data-source="filteredTeachersForAssignment"
          item-layout="horizontal"
          style="overflow-y: auto; max-height: 500px"
        >
          <template #renderItem="{ item }">

            <a-list-item
              @click="toggleTeacherAssignment(item.id)"
              style="cursor: pointer"
            >

              <a-list-item-meta>

                <template #avatar>
                  <a-badge
                    :dot="formData.teacher_ids.includes(item.id)"
                    color="blue"
                  >
                    <AvatarTable
                      :size="48"
                      :avatar="item.avatar"
                      :name="item.name"
                      shape="square"
                    />
                  </a-badge>
                </template>

                <template #title>
                  <a-space>

                    <span>
                      {{ item.name }}
                    </span>

                    <a-tag
                      v-if="isTeacherInCurriculum(item.id)"
                      color="blue"
                    >
                      Curriculum
                    </a-tag>

                  </a-space>
                </template>

              </a-list-item-meta>

              <template #actions>
                <a-checkbox
                  :checked="formData.teacher_ids.includes(item.id)"
                  @click.stop="toggleTeacherAssignment(item.id)"
                />
              </template>

            </a-list-item>

          </template>
        </a-list>

      </a-card>
    </a-col>

    <!-- RIGHT: Subject Assignment -->
    <a-col :xs="24" :md="14">

      <a-card
        :bordered="false"
        style="height: 650px"
      >

        <!-- Header -->
        <a-space align="center" class="mb-4">

          <a-avatar
            size="small"
            style="background: #52c41a"
          >
            2
          </a-avatar>

          <a-typography-text strong>
            ភ្ជាប់មុខវិជ្ជាទៅគ្រូ
          </a-typography-text>

        </a-space>

        <!-- Empty -->
        <a-empty
          v-if="formData.teacher_ids.length === 0"
          description="សូមជ្រើសរើសគ្រូបង្រៀនពីផ្នែកខាងឆ្វេង"
        />

        <!-- Table -->
        <a-table
          v-else
          :columns="assignmentTableColumns"
          :data-source="assignmentTableData"
          :pagination="{ pageSize: 10, size: 'small' }"
          row-key="id"
        >

          <template #bodyCell="{ column, record }">

            <!-- Teacher -->
            <template v-if="column.key === 'teacher'">

              <a-space>

                <AvatarTable
                  :size="40"
                  :avatar="record.teacher.avatar"
                  :name="record.teacher.name"
                  shape="square"
                />

                <a-typography-text strong>
                  {{ record.teacher.name }}
                </a-typography-text>

              </a-space>

            </template>

            <!-- Subject -->
            <template v-else-if="column.key === 'subject'">

              <a-space>

                <a-tag
                  v-if="record.subject_id"
                  color="processing"
                >
                  {{ getSubjectName(record.subject_id) }}
                </a-tag>

                <a-typography-text v-else type="secondary">
                  មិនទាន់កំណត់
                </a-typography-text>

                <a-button
                  type="link"
                  @click="openSubjectSelector(record.id)"
                >
                  ជ្រើសរើស
                </a-button>

              </a-space>

            </template>

            <!-- Action -->
            <template v-else-if="column.key === 'action'">

              <a-popconfirm
                title="លុបគ្រូនេះ?"
                ok-text="យល់ព្រម"
                cancel-text="បោះបង់"
                @confirm="toggleTeacherAssignment(record.id)"
              >
                <BtnDelete />
              </a-popconfirm>

            </template>

          </template>

        </a-table>

      </a-card>
    </a-col>

  </a-row>

  <!-- Footer -->
  <a-divider />

  <a-row
    justify="space-between"
    align="middle"
  >

    <a-col>
      <a-statistic
        title="គ្រូសរុប"
        :value="formData.teacher_ids.length"
      />
    </a-col>

    <a-col>
      <a-button
        type="primary"
        size="large"
        @click="assignmentModalVisible = false"
      >
        រួចរាល់ (Finish Setup)
      </a-button>
    </a-col>

  </a-row>

</a-modal>
    <!-- Subject Picker Modal  class="max-w-[1600px] mx-auto" -->
  <!-- Subject Picker Modal -->
<a-modal
  v-model:open="subjectModalVisible"
  title="ជ្រើសរើសមុខវិជ្ជា (Subject Picker)"
  width="600px"
  :footer="null"
  centered
>

  <a-space
    direction="vertical"
    style="width: 100%"
    size="large"
  >

    <!-- Teacher Info -->
    <a-card size="small">

      <a-space align="center">

        <a-avatar
          :size="48"
          shape="square"
        >
          <template #icon>
            <BookOutlined />
          </template>
        </a-avatar>

        <a-space direction="vertical" size="small">

          <a-typography-text type="secondary">
            កំពុងចាត់តាំងមុខវិជ្ជាជូន
          </a-typography-text>

          <a-typography-text strong>
            {{ getTeacherName(currentTeacherForSubject) }}
          </a-typography-text>

        </a-space>

      </a-space>

    </a-card>

    <!-- Search -->
    <a-input-search
      v-model:value="subjectSearchText"
      placeholder="ស្វែងរកតាមឈ្មោះមុខវិជ្ជា..."
      allow-clear
    />

    <!-- Subject List -->
    <a-list
      :data-source="filteredSubjectsForAssignment"
      item-layout="horizontal"
      bordered
      style="max-height: 400px; overflow-y: auto"
    >

      <template #renderItem="{ item }">

        <a-list-item
          @click="selectSubjectForTeacher(item.id)"
          style="cursor: pointer"
        >

          <!-- Subject Info -->
          <a-list-item-meta>

            <template #title>

              <a-space>

                <span>
                  {{ item.name }}
                </span>

                <a-tag
                  v-if="isSubjectInCurriculum(item.id)"
                  color="blue"
                >
                  Recommended
                </a-tag>

              </a-space>

            </template>

          </a-list-item-meta>

          <!-- Action -->
          <template #actions>

            <a-button
              v-if="getSubjectForTeacher(currentTeacherForSubject) === item.id"
              type="primary"
              shape="circle"
            >
              <template #icon>
                <CheckOutlined />
              </template>
            </a-button>

            <a-button
              v-else
              type="text"
              shape="circle"
            >
              <template #icon>
                <RightOutlined />
              </template>
            </a-button>

          </template>

        </a-list-item>

      </template>

    </a-list>

  </a-space>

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
import PageHeader from '@/Pages/components/PageHeader.vue';
import { usePermission } from '@/Pages/Permissions/usePermission';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';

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
  evaluator_type: props.form?.evaluator_type || 'student',
  subject_ids: props.form?.subject_id ? [props.form.subject_id] : []
});
/* AUTO-SELECT CATEGORY BASED ON EVALUATOR TYPE */
watch(() => formData.evaluator_type, (newType) => {
  if (!props.categories) return;
  
  if (newType === 'management') {
     selectionMode.value = 'custom';
     formData.year_level = null;
     formData.major_degree_level_id = null;
     formData.study_shift_id = null;
     formData.generations_id = null;
     
     const mgmtCat = props.categories.find(c => c.name.includes('អង្គភាព') || c.name.includes('Management') || c.name.includes('ថ្នាក់ដឹកនាំ'));
     if (mgmtCat) formData.category_id = mgmtCat.id;
  } else if (newType === 'student') {
     const stdCat = props.categories.find(c => c.name.includes('ស្តង់ដារ') || c.name.includes('Standard') || c.name.includes('និស្សិត'));
     if (stdCat) formData.category_id = stdCat.id;
  }
}, { immediate: true });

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







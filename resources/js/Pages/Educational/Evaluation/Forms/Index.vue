<template>
  <div class="no-print">
    <CollaborationOverlay page-key="evaluation-forms-index" />

    <PageHeader :title="t('evaluation_forms_management')">
      <template #extra>

        <a-segmented
    v-model:value="viewMode"
    :options="[
        {
            label: 'Table',
            value: 'table'
        },
        {
            label: 'Card',
            value: 'card'
        }
    ]"
/>
        
                  <BtnCreate v-if="hasPermission('evaluations.evaluationforms.create')" @click="router.get(route('evaluation.forms.create'))" />

      
            <Btn 
            v-if="hasPermission('evaluations.evaluationforms.create')"
            gradient="success"
            @click="showAutoCreateModal = true" 
            :icon-name="SyncOutlined"
            :text="t('បង្កើតស្វ័យប្រវត្តិសម្រាប់និស្សិត')"
          />

          <Btn 
            v-if="hasPermission('evaluations.evaluationforms.create')"
            gradient="purple"
            @click="showAutoCreateManagementModal = true" 
            :icon-name="SyncOutlined"
            text="បង្កើតស្វ័យប្រវត្តិសម្រាប់ថ្នាក់ដឹកនាំ"
          />


          <!-- ── Delete All Forms by Academic Year ── -->
          <a-popconfirm
            v-if="hasPermission('evaluations.evaluationforms.delete')"
            :title="filterData.academic_year_id
              ? t('delete_all_forms_for', { year: selectedAcademicYearName })
              : t('delete_all_forms_confirm')"
            :description="filterData.academic_year_id
              ? t('delete_all_forms_desc')
              : t('select_academic_year_to_delete')"
            :ok-text="t('delete_all')"
            :cancel-text="t('cancel')"
            @confirm="handleDeleteByYear"
            :disabled="!filterData.academic_year_id"
          >
            <a-button
              type="primary"
              danger
              :loading="deleteByYearLoading"
              :disabled="!filterData.academic_year_id"
            >
              <template #icon><DeleteOutlined /></template>
              {{ t('delete_by_academic_year') }}
            </a-button>
          </a-popconfirm>


    
        </template>
    </PageHeader>

      <a-form layout="vertical">
        <a-row :gutter="[16, 16]" align="bottom">
    
  
          <a-col :xs="24" :sm="12" :md="6" :lg="3">
            <a-form-item :label="t('academic_year')" class="mb-0">
              <a-select v-model:value="filterData.academic_year_id" class="w-full" :placeholder="t('academic_year')" allowClear @change="handleYearChange">
                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="6" :lg="2">
            <a-form-item :label="t('semester')" class="mb-0">
              <a-select v-model:value="filterData.semester_id" class="w-full" :placeholder="t('semester')" allowClear @change="handleFilter">
                <a-select-option v-for="s in filteredSemesters" :key="s.id" :value="s.id"> {{ s.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>

          <a-col :xs="24" :sm="12" :md="6" :lg="2">
            <a-form-item :label="t('generation_gen')" class="mb-0">
              <a-select v-model:value="filterData.generations_id" class="w-full" :placeholder="t('generation_gen')" allowClear @change="handleFilter">
                <a-select-option v-for="g in generations" :key="g" :value="g"> {{ g }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>

          <a-col :xs="24" :sm="12" :md="6" :lg="2">
            <a-form-item :label="t('year_level')" class="mb-0">
              <a-select v-model:value="filterData.year_level" class="w-full" :placeholder="t('year_level')" allowClear @change="handleFilter">
                <a-select-option v-for="n in 4" :key="n" :value="n"> {{ n }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="12" :lg="5">
            <a-form-item :label="t('faculty')" class="mb-0">
           

              <a-select v-model:value="filterData.faculty_id" class="w-full" :placeholder="t('select_faculty')" allowClear show-search option-filter-prop="label" @change="handleFacultyChange" :disabled="faculties.length === 1">
                <a-select-option v-for="f in faculties" :key="f.id" :value="f.id" :label="f.name">{{ f.name }}</a-select-option>
              </a-select>
         
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="12" :lg="5">
            <a-form-item :label="t('major_degree')" class="mb-0">
              <a-select v-model:value="filterData.major_degree_level_id" class="w-full" :placeholder="t('select_major')" allowClear show-search option-filter-prop="label" @change="handleFilter">
                <a-select-option v-for="m in modalFilteredMajorDegreeLevels" :key="m.id" :value="m.id" :label="m.name">{{ m.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="6" :lg="3">
            <a-form-item :label="t('study_shift')" class="mb-0">
              <a-select v-model:value="filterData.study_shift_id" class="w-full" :placeholder="t('study_shift')" allowClear @change="handleFilter">
                <a-select-option v-for="shift in shifts" :key="shift.id" :value="shift.id">{{ shift.name }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :xs="24" :sm="12" :md="6" :lg="2">
            <a-form-item label="ប្រភេទអ្នកវាយតម្លៃ" class="mb-0">
              <a-select v-model:value="filterData.evaluator_type" class="w-full" placeholder="ជ្រើសរើសប្រភេទ" allowClear @change="handleFilter">
                <a-select-option value="student">និស្សិត</a-select-option>
                <a-select-option value="management">ថ្នាក់ដឹកនាំ </a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          
          <a-col>
            <BtnReset @click="resetFilters" :text="t('reset_filter')" />
          </a-col>
        </a-row>
      </a-form>
      <br>

      <Collapse title="ជម្រើសបង្ហាញ (Column Options)">
        <a-space size="middle" class="flex flex-wrap py-2 px-1">
          <a-checkbox v-model:checked="showSettingsCol">
            <a-space size="small">
              <SettingOutlined />
              ការកំណត់
            </a-space>
          </a-checkbox>
          <a-checkbox v-model:checked="showExpiryCol">
            <a-space size="small">
              <ClockCircleOutlined />
              ផុតកំណត់
            </a-space>
          </a-checkbox>
          <a-checkbox v-model:checked="showLimitCol">
            <a-space size="small">
              <DashboardOutlined />
              កំណត់ចំនួនមតិ (Limit)
            </a-space>
          </a-checkbox>
          <a-checkbox v-model:checked="showStatusCol">
            <a-space size="small">
              <SolutionOutlined />
              ស្ថានភាព
            </a-space>
          </a-checkbox>
          <a-checkbox v-model:checked="showAcademicYearCol">
            <a-space size="small">
              <CalendarOutlined />
              ឆ្នាំសិក្សា
            </a-space>
          </a-checkbox>
          <a-checkbox v-model:checked="showSemesterCol">
            <a-space size="small">
              <BookOutlined />
              ឆមាស
            </a-space>
          </a-checkbox>
          <a-checkbox v-model:checked="showTitleCol">
            <a-space size="small">
              <ProfileOutlined />
              ទម្រង់វាយតម្លៃ
            </a-space>
          </a-checkbox>
        </a-space>
      </Collapse>
      <br>

      <div v-if="viewMode === 'table'">

      <a-table :columns="columns" :data-source="forms" row-key="id"             :scroll="{ x: 'max-content' }"
 @change="handleTableChange">
        <template #bodyCell="{ column, record }">

          <template v-if="column.key ==='title'" >
            <!-- <a  class=""     @click="router.get(route('evaluation.forms.results', record.id))" 
>  -->
            {{ record.title ?? '' }}

<!-- </a> -->


            
          </template>

          <template v-if="column.key === 'teachers'">
            <a-flex align="center" :gap="8" v-if="record.teachers_count > 0">
              <a-flex align="center" style="margin-left: 8px">
                <template v-for="(teacher, index) in (record.teachers || []).slice(0, 5)" :key="teacher.id">
                  <a-tooltip :title="teacher.user_information?.full_name || teacher.userInformation?.full_name || teacher.code">
                    <AvatarTable 
                      :avatar="teacher.user_information?.avatar || teacher.userInformation?.avatar" 
                      :first-name="teacher.user_information?.full_name || teacher.userInformation?.full_name || teacher.code" 
                      :size="32"
                    />
                  </a-tooltip>
                </template>

                
              </a-flex>
              <a-tag v-if="record.teachers_count > 5" color="blue" class="!m-0">
                +{{ record.teachers_count - 5 }}
              </a-tag>
            </a-flex>
            <a-typography-text type="secondary" italic v-else>{{ t('general_no_teacher') }}</a-typography-text>
          </template>
          <template v-if="column.key === 'academic_year'">
            <div v-if="record.academic_year">
              <a-typography-text class="!block">{{ record.academic_year.name }}</a-typography-text>
            </div>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>

          <template v-if="column.key === 'evaluator_type'">
            <a-tag :color="record.evaluator_type === 'management' ? 'purple' : 'blue'">
              {{ record.evaluator_type === 'management' ? 'ថ្នាក់ដឹកនាំ' : 'និស្សិត' }}
            </a-tag>
          </template>


          <template v-if="column.key === 'generations'">
            <div v-if="record.generation">
            {{ record.generation.generations }}
            </div>
  
          </template>
          <template v-if="column.key === 'semester'">
      {{ record.semester.name ?? '' }}
          </template>

          <template v-if="column.key === 'year_level'">
            {{ record.year_level?? '' }}
          
          </template>

          
          <template v-if="column.key === 'study_shift'">
            <span v-if="record.study_shift">{{ record.study_shift.name }}</span>
          </template>

          <template v-if="column.key === 'major'">
            <div v-if="record.major_degree_level">
              <div class="font-bold text-[12px] text-blue-600">{{ record.major_degree_level.major?.department?.faculty?.name }}</div>
              <div class="font-bold text-[11px]">{{ record.major_degree_level.major?.name }}</div>
              <div class="text-[10px] text-slate-400 italic">{{ record.major_degree_level.degree_level?.name }}</div>
            </div>
            <div v-else-if="record.evaluator_type === 'management' && record.teachers && record.teachers.length > 0">
              <div class="font-bold text-[12px] text-purple-600">{{ record.teachers[0]?.department?.faculty?.name || record.teachers[0]?.department?.faculty?.name || '-' }}</div>
            </div>
            <a-typography-text type="secondary" v-else>-</a-typography-text>
          </template>


          <template v-if="column.key === 'settings_info'">
            <a-space direction="horizontal" :size="8">
              <a-switch 
                :disabled="!hasPermission('evaluations.evaluationforms.edit')"
                :checked="record.requires_login" 
                                size="small"

                @change="toggleLogin(record)" 
              >
                <template #checkedChildren>
                  <LockOutlined />
                </template>
                <template #unCheckedChildren><UnlockOutlined /></template>
              </a-switch>
              <!-- <span class="text-[11px] font-medium" :class="record.requires_login ? 'text-orange-500' : 'text-blue-500'">
                {{ record.requires_login ? t('requires_login_tag') : t('public_tag') }}
              </span> -->
            </a-space>
          </template>

          <template v-if="column.key === 'expiry_info'">
            <div v-if="record.expires_at">

              <div v-if="!isExpired(record.expires_at)">
                <a-statistic-countdown
                  :value="dayjs(record.expires_at).valueOf()"
                  format="D [ថ្ងៃ] HH:mm:ss"
                  :value-style="{ fontSize: '12px', fontWeight: 'bold' }"
                >
                </a-statistic-countdown>
              </div>
              <div v-else>
                <a-typography-text type="danger">
                  <ClockCircleOutlined /> {{ formatDate(record.expires_at) }}
                </a-typography-text>
                <a-tag color="error" class="mt-1 block text-[9px] w-fit">{{ t('expired_tag') }}</a-tag>
              </div>
            </div>
          </template>


          <template v-if="column.key === 'evaluations_count'">
             <a-flex vertical align="center" :gap="2" class="w-full">
           
                   <div>
    <a-progress
      type="circle"
      trail-color="#e6f4ff"
                   :percent="record.students_enrolled_count > 0 ? Number(Math.min((record.unique_evaluations_count / record.students_enrolled_count) * 100, 100).toFixed(1)) : 0" 
      :stroke-width="20"
      :size="12"
      :format="number => `进行中，已完成${number}%`"
    />
    <span :style="{ marginLeft: 8 }">

       <div class="text-sm font-bold">
                   {{ record.unique_evaluations_count }}
                   <span class="text-slate-300 mx-0.5">/</span>
                   <span class="text-slate-500">{{ record.students_enrolled_count || 0 }}</span>
                </div>
    </span>
  </div>


             </a-flex>
          </template>

           <template v-if="column.key === 'limit_info'">

              <div class="flex items-center gap-2 cursor-pointer  p-1 rounded transition-colors"   @click="router.get(route('evaluation.forms.results', record.id))">
   
          
            

              <a-flex vertical align="center" :gap="2" class="w-full">
            
                   <div>

                       <a-tooltip :title="ds">
                
          


                <a-progress 
                   
                    type="dashboard" 
                :percent="Number(Math.min((record.unique_evaluations_count / record.response_limit) * 100, 100).toFixed(1))"                    :size="25" 
                    :stroke-color="'#10b981'" 
                >
                    <template #format>


                    </template>

             
                </a-progress>
                <br>

              (

                <span
                  :class="record.response_limit && record.unique_evaluations_count < record.response_limit ? 'text-orange-500' : 'text-green-600'">
                  {{ record.unique_evaluations_count }}
                </span>
                <span class="text-slate-300 mx-1">/</span>
                <span class="text-slate-500">{{ record.response_limit || '∞' }}</span>

                )
    
        </a-tooltip>


  
  </div>


               
              </a-flex>

                      </div>

           </template>

          <template v-if="column.key === 'is_active'">
            <a-switch 
              :disabled="!hasPermission('evaluations.evaluationforms.edit')"
              :checked="record.is_active" 
                              size="small"

              @change="toggleStatus(record)" 
            >
              <template #checkedChildren><CheckOutlined /></template>
              <template #unCheckedChildren><CloseOutlined /></template>
            </a-switch>
          </template>

          <template v-if="column.key === 'action'">
            <a-space>
              <!--
               v-if="record.evaluator_type === 'management' || !record.requires_login" <BtnView @click="router.get(route('evaluation.forms.results', record.id))" :tooltip="t('view_results')" /> -->
              

              <Btn 
                :icon-name="LinkOutlined" 
                @click="copyLink(record)"
                size="small"
                gradient="primary"
                :tooltip="t('copy_link')"
              />
                

              <!-- <a-popconfirm
                v-if="record.evaluator_type !== 'management'"
                :title="t('confirm_notify_students') || 'Are you sure you want to notify students?'"
                @confirm="notifyStudents(record)">
                <Btn 
                  v-if="hasPermission('evaluations.evaluationforms.create')"
                  :icon-name="SendOutlined"
                  gradient="success"
                                  size="small"

                  :tooltip="t('notify_students') || 'Notify Students'"
                  :loading="notifyingId === record.id"
                />
              </a-popconfirm> -->
              
              <BtnEdit v-if="hasPermission('evaluations.evaluationforms.edit')" editRoute="evaluation.forms.edit" :id="record.id" :tooltip="t('edit')" />
              <BtnDelete v-if="hasPermission('evaluations.evaluationforms.delete')" deleteRoute="evaluation.forms.destroy" :id="record.id" :tooltip="t('delete')" />
            </a-space>
          </template>
        </template>
      </a-table>
      </div>

      <div v-else>
<a-row :gutter="[16,16]">
  <a-col
    v-for="record in forms"
    :key="record.id"
    :xs="24"
    :sm="12"
    :md="12"
    :lg="8"
    :xl="6"
  >
    <a-card hoverable class="h-full">

      <!-- Header -->
      <template #title>
        <div class="flex justify-between items-center">
          <span class="font-bold">
            #{{ record.id }}
          </span>


                 {{ record.academic_year?.name || '-' }}
 :

                    {{ record.semester?.name || '-' }}


          <a-tag
            :color="
              record.evaluator_type === 'management'
                ? 'purple'
                : 'blue'
            "
          >
            {{
              record.evaluator_type === 'management'
                ? 'Management'
                : 'Student'
            }}
          </a-tag>
        </div>
      </template>

      <!-- Title -->
      <div class="mb-4">
        <div class="font-semibold text-base">
          {{ record.title }}
        </div>
      </div>

      <!-- Teachers -->
      <div class="mb-4">
       

<div class="flex items-center gap-1 flex-wrap">
                  <a-tooltip v-for="(teacher, index) in (record.teachers || []).slice(0, 5)" :key="teacher.id" :title="teacher.user_information?.full_name || teacher.userInformation?.full_name || teacher.code">
                    <AvatarTable 
                      :avatar="teacher.user_information?.avatar || teacher.userInformation?.avatar" 
                      :first-name="teacher.user_information?.full_name || teacher.userInformation?.full_name || teacher.code" 
                      :size="32"
                    />
                 </a-tooltip>
        </div>


    

      </div>

   

          <span v-if=" record.generation?.generations">    ជនាន់​  : {{
                record.generation?.generations ?? ''  }}
          </span>


          <span v-if=" record.year_level">
            ឆ្នាំទី​ :
                    {{ record.year_level || '' }}

          </span>

           <span v-if="record.major_degree_level">
           ជំនាញ : {{ record.major_degree_level.major?.name }}
          </span>

      <!-- Information -->
      <!-- <a-descriptions
        :column="1"
        size="small"
        bordered
      >

        <a-descriptions-item label="Academic Year">
          {{ record.academic_year?.name || '-' }}
        </a-descriptions-item>

        <a-descriptions-item label="Semester">
          {{ record.semester?.name || '-' }}
        </a-descriptions-item>

        <a-descriptions-item label="Generation">
          {{
            record.generation?.generations ||
            record.generations?.generations ||
            '-'
          }}
        </a-descriptions-item>

        <a-descriptions-item label="Year Level">
          {{ record.year_level || '-' }}
        </a-descriptions-item>

        <a-descriptions-item label="Major">
          <template v-if="record.major_degree_level">
            {{ record.major_degree_level.major?.name }}
          </template>
          <template v-else>
            -
          </template>
        </a-descriptions-item>

      </a-descriptions> -->

 

      <!-- Expiry -->
      <!-- <div class="mt-4">
        <div class="text-slate-500 text-xs mb-1">
          Expiry
        </div>

        <div v-if="record.expires_at">
          <a-statistic-countdown
            v-if="!isExpired(record.expires_at)"
            :value="dayjs(record.expires_at).valueOf()"
            format="D [days] HH:mm:ss"
            :value-style="{
              fontSize: '14px'
            }"
          />

          <a-tag
            v-else
            color="red"
          >
            Expired
          </a-tag>
        </div>

        <div v-else>
          -
        </div>
      </div> -->

      <!-- Response Limit -->
      <div class="mt-4">



        <a-progress
          :percent="
            record.response_limit
              ? Number(
                  Math.min(
                    (
                      record.unique_evaluations_count /
                      record.response_limit
                    ) * 100,
                    100
                  ).toFixed(1)
                )
              : 0
          "
        />

        <!-- <div class="text-center mt-1">
          {{ record.unique_evaluations_count }}
          /
          {{ record.response_limit || '∞' }}
        </div> -->

      </div>

      <!-- Status -->
      <div class="mt-4 flex justify-between items-center">


          <a-switch 
                :disabled="!hasPermission('evaluations.evaluationforms.edit')"
                :checked="record.requires_login" 
                @change="toggleLogin(record)" 
              >
                <template #checkedChildren><LockOutlined /></template>
                <template #unCheckedChildren><UnlockOutlined /></template>
              </a-switch>
       

  <div v-if="!isExpired(record.expires_at) && record.expires_at">
                <a-statistic-countdown
                  :value="dayjs(record.expires_at).valueOf()"
                  format="D [ថ្ងៃ] HH:mm:ss"
                  :value-style="{ fontSize: '12px', color: '#1890ff', fontWeight: 'bold' }"
                >
                  <!-- <template #title>
                    <a-typography-text type="secondary" class="text-[10px]"><ClockCircleOutlined /> {{ t('expires_in_countdown') }}</a-typography-text>
                  </template> -->
                </a-statistic-countdown>
              </div>


        <a-switch
          :checked="record.is_active"
          @change="toggleStatus(record)"
        />

      </div>

      <!-- Actions -->
      <template #actions>

        <EyeOutlined
          @click="
            router.get(
              route(
                'evaluation.forms.results',
                record.id
              )
            )
          "
        />

        <LinkOutlined
          @click="copyLink(record)"
        />

        <EditOutlined
          @click="
            router.get(
              route(
                'evaluation.forms.edit',
                record.id
              )
            )
          "
        />

        <DeleteOutlined
          @click="
            router.delete(
              route(
                'evaluation.forms.destroy',
                record.id
              )
            )
          "
        />

      </template>

    </a-card>
  </a-col>
</a-row>
</div>

    <!-- AUTO CREATE MODAL -->
    <a-modal
      v-model:visible="showAutoCreateModal"
      @ok="handleAutoCreate"
      :confirmLoading="autoCreating"
      :okText="t('start_creation')"
      :cancelText="t('cancel')"
      :okButtonProps="{ disabled: !selectedTemplateId }"
      centered
    >
     <a-form layout="vertical" :model="autoCreateData" class="auto-create-form">
        <!-- Header -->
         <br>
       <a-card :bordered="false" class="mb-5">
          <a-card-meta>
            <template #avatar>
              <a-avatar :size="40" class="bg-green-500/10 text-green-600">
                <SyncOutlined />
              </a-avatar>
            </template>

            <template #title>
              {{ t('select_template') }}
            </template>

            <template #description>
              {{ t('auto_create_modal_desc') }}
            </template>
          </a-card-meta>
        </a-card>

        <!-- Template -->
        <a-form-item :label="t('template_label')" name="template_id">
          <a-select v-model:value="selectedTemplateId" :placeholder="t('select_template_placeholder')" size="large">
            <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.name }}
              ({{ cat.criteria_count || 0 }} Criteria)
            </a-select-option>
          </a-select>
        </a-form-item>

        <!-- Academic Year & Semester -->
        <a-row :gutter="16">
          <a-col :span="12">
            <a-form-item :label="t('academic_year')" name="academic_year_id">
              <a-select v-model:value="autoCreateData.academic_year_id" :placeholder="t('select_academic_year')"
                size="large" allowClear @change="autoCreateData.semester_id = null">
                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                  {{ y.name }}
                 
                </a-select-option>
              </a-select>
            </a-form-item>
          </a-col>

          <a-col :span="12">
            <a-form-item :label="t('semester')" name="semester_id">
              <a-select v-model:value="autoCreateData.semester_id" :placeholder="t('select_semester')" size="large"
                allowClear>
                <a-select-option v-for="s in modalFilteredSemesters" :key="s.id" :value="s.id">
                  {{ s.name }}
                </a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
        </a-row>

        <!-- Custom Settings -->
        <a-row :gutter="16">
          <a-col :span="12">
            <a-form-item :label="t('expires_at') || 'Expiry Date'" name="expires_at">
              <a-date-picker v-model:value="autoCreateData.expires_at" :placeholder="t('select_expiry')" show-time class="w-full" valueFormat="YYYY-MM-DD HH:mm:ss" />
            </a-form-item>
          </a-col>
          <a-col :span="12">
            <a-form-item :label="t('response_limit') || 'Response Limit'" name="response_limit">
              <a-input-number v-model:value="autoCreateData.response_limit" :placeholder="t('limit')" class="w-full" :min="1" />
            </a-form-item>
          </a-col>
        </a-row>

        <!-- Checkbox -->
        <a-form-item name="ignore_student_count">
          <a-checkbox v-model:checked="autoCreateData.ignore_student_count">
            {{ t('create_with_no_student_count') ||
              'បង្កើតទោះបីគ្មានសិស្សចុះឈ្មោះ' }}
          </a-checkbox>
        </a-form-item>

        <!-- Info Box -->
        <a-alert v-if="selectedTemplateId" type="info" show-icon class="rounded-xl">
          <template #message>
            {{ t('new_forms_will_include_all_questions') }}
          </template>
        </a-alert>
      </a-form>
    </a-modal>
    <a-modal
      v-model:visible="showAutoCreateManagementModal"
      @ok="handleAutoCreateManagement"
      :confirmLoading="autoCreatingManagement"
      :okText="t('start_creation')"
      :cancelText="t('cancel')"
      :okButtonProps="{ disabled: !selectedManagementTemplateId }"
      centered
    >
     <a-form layout="vertical" :model="autoCreateManagementData" class="auto-create-form">
        <!-- Header -->
         <br>
       <a-card :bordered="false" class="mb-5">
          <a-card-meta>
            <template #avatar>
              <a-avatar :size="40" class="bg-purple-500/10 text-purple-600">
                <SyncOutlined />
              </a-avatar>
            </template>

            <template #title>
              ជ្រើសរើសទម្រង់សម្រាប់ថ្នាក់ដឹកនាំ (Management)
            </template>

            <template #description>
              ទម្រង់នឹងត្រូវបានបង្កើតដោយស្វ័យប្រវត្តិសម្រាប់ថ្នាក់ដឹកនាំតាមមហាវិទ្យាល័យ។
            </template>
          </a-card-meta>
        </a-card>

        <!-- Template -->
        <a-form-item :label="t('template_label')" name="template_id">
          <a-select v-model:value="selectedManagementTemplateId" :placeholder="t('select_template_placeholder')" size="large">
            <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.name }}
              ({{ cat.criteria_count || 0 }} Criteria)
            </a-select-option>
          </a-select>
        </a-form-item>

        <!-- Academic Year & Semester -->
        <a-row :gutter="16">
          <a-col :span="12">
            <a-form-item :label="t('academic_year')" name="academic_year_id">
              <a-select v-model:value="autoCreateManagementData.academic_year_id" :placeholder="t('select_academic_year')"
                size="large" allowClear @change="autoCreateManagementData.semester_id = null">
                <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                  {{ y.name }}
                 
                </a-select-option>
              </a-select>
            </a-form-item>
          </a-col>

          <a-col :span="12">
            <a-form-item :label="t('semester')" name="semester_id">
              <a-select v-model:value="autoCreateManagementData.semester_id" :placeholder="t('select_semester')" size="large"
                allowClear>
                <a-select-option v-for="s in modalManagementFilteredSemesters" :key="s.id" :value="s.id">
                  {{ s.name }}
                </a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
        </a-row>

        <a-row :gutter="16">
          <a-col :span="12">
            <a-form-item :label="t('expires_at') || 'Expiry Date'" name="expires_at">
              <a-date-picker v-model:value="autoCreateManagementData.expires_at" :placeholder="t('select_expiry')" show-time class="w-full" valueFormat="YYYY-MM-DD HH:mm:ss" />
            </a-form-item>
          </a-col>
          <a-col :span="12">
            <a-form-item :label="t('response_limit') || 'Response Limit'" name="response_limit">
              <a-input-number v-model:value="autoCreateManagementData.response_limit" :placeholder="t('limit')" class="w-full" :min="1" />
            </a-form-item>
          </a-col>
        </a-row>

        <!-- Info Box -->
        <a-alert v-if="selectedManagementTemplateId" type="info" show-icon class="rounded-xl">
          <template #message>
            {{ t('new_forms_will_include_all_questions') }}
          </template>
        </a-alert>
      </a-form>
    </a-modal>
  </div>

</template>

<script setup>
import { ref, reactive, computed, watch, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';
import { 
  EditOutlined, 
  LinkOutlined, 
  LockOutlined,
  ClockCircleOutlined,
  SyncOutlined,
  EyeOutlined,
  DeleteOutlined,
  SendOutlined,
  UnlockOutlined,
  CheckOutlined,
  CloseOutlined,
  SettingOutlined,
  DashboardOutlined,
  SolutionOutlined,
  CalendarOutlined,
  BookOutlined,
  ProfileOutlined
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import { message } from 'ant-design-vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();
import { useI18n } from 'vue-i18n';
const { t } = useI18n();
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';
import BtnReset from '@/Pages/components/buttons/BtnReset.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import PrintReportLayout from '../Reports/components/PrintReportLayout.vue';
import Collapse from '@/Pages/components/Collapse.vue';

const props = defineProps({
  forms: Array,
  filters: Object,
  academicYears: Array,
  generations: Array,
  semesters: Array,
  categories: Array,
  faculties: Array,
  majorDegreeLevels: Array,
  shifts: Array
});

onMounted(() => {
  if (props.faculties && props.faculties.length === 1 && !filterData.faculty_id) {
    filterData.faculty_id = props.faculties[0].id;
    handleFilter();
  }
});

const viewMode = ref('table'); // table | card

const showSettingsCol = ref(true);
const showExpiryCol = ref(true);
const showLimitCol = ref(true);
const showStatusCol = ref(true);
const showAcademicYearCol = ref(true);
const showSemesterCol = ref(true);
const showTitleCol = ref(true);

const autoCreating = ref(false);
const showAutoCreateModal = ref(false);
const selectedTemplateId = ref(null);
const autoCreateData = reactive({
    academic_year_id: null,
    generations_id: null,
    semester_id: null,
    ignore_student_count: false,
    expires_at: null,
    response_limit: null,
});

const modalFilteredSemesters = computed(() => {
    if (!autoCreateData.academic_year_id) return [];
    return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(autoCreateData.academic_year_id));
});

const autoCreatingManagement = ref(false);
const showAutoCreateManagementModal = ref(false);
const selectedManagementTemplateId = ref(null);
const autoCreateManagementData = reactive({
    academic_year_id: null,
    generations_id: null,
    semester_id: null,
    expires_at: null,
    response_limit: null,
});

const modalManagementFilteredSemesters = computed(() => {
    if (!autoCreateManagementData.academic_year_id) return [];
    return (props.semesters || []).filter(s => Number(s.academic_year_id) === Number(autoCreateManagementData.academic_year_id));
});

// Watch academic year in modal to fetch new ones from server
watch(() => autoCreateData.academic_year_id, (newVal) => {
  autoCreateData.semester_id = null;
  if (newVal) {
    router.reload({
      data: { academic_year_id: newVal },
      only: ['semesters'],
      preserveState: true,
      preserveScroll: true
    });
  }
});

const handleAutoCreate = () => {
    if (!selectedTemplateId.value) return;
    autoCreating.value = true;
    router.post(route('evaluation.forms.auto-create'), {
        category_id: selectedTemplateId.value,
        academic_year_id: autoCreateData.academic_year_id,
        semester_id: autoCreateData.semester_id,
        ignore_student_count: autoCreateData.ignore_student_count,
        expires_at: autoCreateData.expires_at,
        response_limit: autoCreateData.response_limit,
    }, {
        onSuccess: (page) => {
            autoCreating.value = false;
            // Check if the server returned an error via flash (back()->with('error'))
            // Inertia treats any redirect (including back()->with('error')) as onSuccess
            const flash = page.props?.flash || {};
            if (flash.error) {
                message.error(flash.error);
                // Do NOT close the modal so user can fix the template first
                return;
            }
            if (flash.warning) {
                message.warning(flash.warning);
                return;
            }
            // Genuine success
            showAutoCreateModal.value = false;
            selectedTemplateId.value = null;
            autoCreateData.academic_year_id = null;
            autoCreateData.semester_id = null;
            autoCreateData.expires_at = null;
            autoCreateData.response_limit = null;
            message.success(flash.success || t('auto_create_success_msg'));
        },
        onError: (errors) => {
            autoCreating.value = false;
            const firstError = Object.values(errors)[0];
            message.error(firstError || t('operation_error_msg'));
        }
    });
};

const handleAutoCreateManagement = () => {
    if (!selectedManagementTemplateId.value) return;
    
    autoCreatingManagement.value = true;
    router.post(route('evaluation.forms.auto-create-management'), {
        category_id: selectedManagementTemplateId.value,
        academic_year_id: autoCreateManagementData.academic_year_id,
        semester_id: autoCreateManagementData.semester_id,
        expires_at: autoCreateManagementData.expires_at,
        response_limit: autoCreateManagementData.response_limit,
    }, {
        onSuccess: (page) => {
            autoCreatingManagement.value = false;
            const flash = page.props?.flash || {};
            if (flash.error) {
                message.error(flash.error);
                return;
            }
            if (flash.warning) {
                message.warning(flash.warning);
                return;
            }
            showAutoCreateManagementModal.value = false;
            selectedManagementTemplateId.value = null;
            autoCreateManagementData.academic_year_id = null;
            autoCreateManagementData.semester_id = null;
            autoCreateManagementData.expires_at = null;
            autoCreateManagementData.response_limit = null;
            message.success(flash.success || t('auto_create_success_msg'));
        },
        onError: (errors) => {
            autoCreatingManagement.value = false;
            const firstError = Object.values(errors)[0];
            message.error(firstError || t('operation_error_msg'));
        }
    });
};

const filterData = reactive({
  academic_year_id: props.filters.academic_year_id ? parseInt(props.filters.academic_year_id) : null,
  generations_id: props.filters.generations_id ? parseInt(props.filters.generations_id) : null,
  semester_id: props.filters.semester_id ? parseInt(props.filters.semester_id) : null,
  year_level: props.filters.year_level ? parseInt(props.filters.year_level) : null,
  faculty_id: props.filters.faculty_id ? parseInt(props.filters.faculty_id) : null,
  major_degree_level_id: props.filters.major_degree_level_id ? parseInt(props.filters.major_degree_level_id) : null,
  study_shift_id: props.filters.study_shift_id ? parseInt(props.filters.study_shift_id) : null,
  evaluator_type: props.filters.evaluator_type || null,
});

const sortData = reactive({
  sort_field: props.filters.sort_field || 'created_at',
  sort_order: props.filters.sort_order || 'descend',
});

const filteredSemesters = computed(() => {
  if (!filterData.academic_year_id) return props.semesters;
  return props.semesters.filter(s => Number(s.academic_year_id) === Number(filterData.academic_year_id));
});

const modalFilteredMajorDegreeLevels = computed(() => {
    if (!filterData.faculty_id) return props.majorDegreeLevels;
    return props.majorDegreeLevels.filter(m => Number(m.faculty_id) === Number(filterData.faculty_id));
});

const handleYearChange = () => {
    filterData.semester_id = null;
    handleFilter();
};

const handleFacultyChange = () => {
    filterData.major_degree_level_id = null;
    handleFilter();
};

const handleTableChange = (pagination, filters, sorter) => {
  sortData.sort_field = sorter.field;
  sortData.sort_order = sorter.order;
  handleFilter();
};

const handleFilter = () => {
  router.get(route('evaluation.forms.index'), { ...filterData, ...sortData }, {
    preserveState: true,
    replace: true
  });
};

const resetFilters = () => {
  filterData.academic_year_id = null;
  filterData.generations_id = null;
  filterData.semester_id = null;
  filterData.year_level = null;
  filterData.faculty_id = null;
  filterData.major_degree_level_id = null;
  filterData.study_shift_id = null;
  filterData.evaluator_type = null;
  handleFilter();
};

const columns = computed(() => {
    // 1. បង្កើត Array នៃ Columns ទាំងអស់សិន
    const allColumns = [
      { title: t('id'), dataIndex: 'id', key: 'id', width: 60, sorter: true },
      ...(showTitleCol.value ? [{ title: t('evaluationforms'), width: 100, dataIndex: 'title', key: 'title', sorter: true }] : []),
      { title: 'Type', key: 'evaluator_type', align: 'center' },
      { title: t('teachers'), key: 'teachers' },
      ...(showAcademicYearCol.value ? [{ title: t('academic_year'), key: 'academic_year' }] : []),
      ...(showSemesterCol.value ? [{ title: t('semester'), key: 'semester' }] : []),
      { title: t('generation_gen'), key: 'generations', align: 'center' },
      { title: t('year_level'), key: 'year_level' }, // ថ្នាក់ឆ្នាំ
      { title: t('study_shift'), key: 'study_shift' },  // វេនសិក្សា
      { title: t('major_degree'), key: 'major' },      // ជំនាញ
      ...(showSettingsCol.value ? [{ title: t('settings_info'), key: 'settings_info' }] : []),
      ...(showExpiryCol.value ? [{ title: t('expiry_info'), key: 'expiry_info' }] : []),
      ...(showLimitCol.value ? [{ title: t('limit_responses'), key: 'limit_info', dataIndex: 'response_limit', align: 'center', sorter: true }] : []),
      ...(showStatusCol.value ? [{ title: t('status'), key: 'is_active', dataIndex: 'is_active', align: 'center' }] : []),
      { title: t('action'), key: 'action', align: 'center' },
    ];
    let filteredColumns = allColumns;

  
 // លក្ខខណ្ឌទី១៖ បើជា management ត្រូវលាក់ ជំនាន់ ឆ្នាំទី និងវេនសិក្សា
  if (filterData.evaluator_type === 'management') {
    filteredColumns = filteredColumns.filter(col =>
      !['generations', 'year_level', 'study_shift'].includes(col.key)
    ); 
  }

/*
  if (filterData.academic_year_id) {
    filteredColumns = filteredColumns.filter(col =>
      !['academic_year'].includes(col.key)
    );
  }

  if (filterData.semester_id) {
    filteredColumns = filteredColumns.filter(col =>
      !['semester'].includes(col.key)
    );
  }
*/
  return filteredColumns;
});


// const handleExport = (format) => {
//   window.open(route('evaluation.forms.export', { ...filterData, format }), '_blank');
// };

const copyLink = (record) => {
  // Using Base64 encoded ID as requested for "sharing link"
  const encodedId = btoa(record.id.toString());
  const url = window.location.origin + '/evaluation/f/' + encodedId;
  navigator.clipboard.writeText(url);
  message.success(t('copied_link_success'));
};





const deleteForm = (id) => {
  router.delete(route('evaluation.forms.destroy', id), {
    onSuccess: () => message.success(t('msg_deleted'))
  });
};


const toggleStatus = (record) => {
  router.patch(route('evaluation.forms.toggle-status', record.id), {}, {
    preserveScroll: true,
    // onSuccess: () => message.success(t('msg_status_updated'))
  });
};

const toggleLogin = (record) => {
  router.patch(route('evaluation.forms.toggle-login', record.id), {}, {
    preserveScroll: true,
    // onSuccess: () => message.success(t('msg_status_updated') || 'Updated successfully')
  });
};

const notifyingId = ref(null);
const notifyStudents = (record) => {
  notifyingId.value = record.id;
  router.post(route('evaluation.forms.notify', record.id), {}, {
    preserveScroll: true,
    onSuccess: (page) => {
      notifyingId.value = null;
      const flash = page.props?.flash || {};
      if (flash.success) message.success(flash.success);
      if (flash.error) message.error(flash.error);
    },
    onError: () => {
      notifyingId.value = null;
      message.error(t('operation_error_msg') || 'Operation failed');
    }
  });
};

const formatDate = (date) => {
  return dayjs(date).format('DD-MM-YYYY HH:mm');
};

const isExpired = (date) => {
  if (!date) return false;
  return dayjs().isAfter(dayjs(date));
};


const selectedAcademicYearName = computed(() => {
  const item = props.academicYears?.find(y => Number(y.id) === Number(filterData.academic_year_id));
  return item ? item.name : '';
});

// const selectedSemesterName = computed(() => {
//   const item = props.semesters?.find(s => Number(s.id) === Number(filterData.semester_id));
//   return item ? item.name : '';
// });

// const selectedFacultyName = computed(() => {
//   const item = props.faculties?.find(f => Number(f.id) === Number(filterData.faculty_id));
//   return item ? item.name : '';
// });

const handlePrint = () => {
  window.print();
};

// ── Delete all forms by academic year ──
const deleteByYearLoading = ref(false);

const handleDeleteByYear = () => {
  if (!filterData.academic_year_id) {
    message.warning(t('select_academic_year_to_delete'));
    return;
  }
  router.delete(route('evaluation.forms.delete-by-year', filterData.academic_year_id), {
    onStart: () => { deleteByYearLoading.value = true; },
    onFinish: () => { deleteByYearLoading.value = false; },
    onSuccess: () => { message.success(t('msg_deleted')); },
    onError: () => { message.error(t('operation_error_msg')); },
  });
};
</script>







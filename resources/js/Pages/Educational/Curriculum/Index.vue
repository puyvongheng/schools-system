


<!-- 


update fillter    មហាវិទ្យាល័យ

ដេប៉ាតេម៉ង់

ជំនាញ / កម្រិតសញ្ញាបត្រ




​ update ui fixbile can swict to card for table defull table  
and  


update code to poermant can used used 2k  user in one time  smooth not slow or down server 

  -->


<template>

        <a-row :gutter="[24, 24]">
            <!-- ── Main Content ─────────────────────────────────────── -->
            <a-col :span="24">
                    <PageHeader
                        :title="t('curriculum_for')"
                        :subTitle="trashedFilter ? t('trash') : (selectedMajor ? selectedMajor.name : t('all_curriculums'))"
                    >

                    
                        <template #subTitle v-if="!trashedFilter && !selectedMajor">
                            <a-tag color="cyan">{{ t('all') }} ({{ curriculums.total || 0 }} {{ t('block') }})</a-tag>
                        </template>

                                     <template #extra>
                                <a-space wrap>
                                    <a-segmented
                                        v-model:value="viewMode"
                                        :options="[
                                            { label: 'Table', value: 'table' },
                                            { label: 'Card', value: 'card' }
                                        ]"
                                    />

                              
                                    <a-button
                                        v-if="hasPermission('academic.curriculums.view')"
                                        :href="exportUrl('export-data')"

                                        target="_blank"
                                    >
                                        <template #icon><DownloadOutlined /></template>
                                        Export Excel
                                    </a-button>

                                    <a-button type="primary"  @click="showImportModal = true" v-if="hasPermission('academic.curriculums.create')" >
                                        <template #icon><UploadOutlined /></template>
                                        Import Excel
                                    </a-button>


                                    <a-popconfirm
                                        v-if="selectedRowKeys.length > 0 && hasPermission('academic.curriculums.delete')"
                                        :title="t('delete_multiple_confirm')"
                                        @confirm="deleteMultiple"
                                    >
                                        <a-button type="primary" danger>
                                            <template #icon><DeleteOutlined /></template>
                                            {{ t('delete_selected') }} ({{ selectedRowKeys.length }})
                                        </a-button>
                                    </a-popconfirm>

                                    <BtnCreate v-if="hasPermission('academic.curriculums.create')" @click="showCurriculumModal()" ></BtnCreate>
                                </a-space>

                                <!-- <a-button v-if="hasPermission('academic.curriculums.create')" @click="batchEnrollmentVisible = true">
                                    <template #icon><TeamOutlined /></template>
                                    {{ t('batch_enrollment') }}
                                </a-button> -->


                            <A_log :activities="activities" />
                                                     
                            
                            </template>


                    </PageHeader>

                    <!-- Filters -->
                    <a-form layout="vertical">
                        <a-row :gutter="[12, 0]">


                            
        <a-col :xs="24" :sm="12" :md="8" :lg="5">
                                <a-form-item :label="t('academic_year')">
                                    <a-select v-model:value="filterForm.academic_year_id" :placeholder="t('select')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }} -{{ ay.generations }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>

        <a-col :xs="24" :sm="12" :md="8" :lg="5">
                                <a-form-item :label="t('semester')">
                                    <a-select v-model:value="filterForm.semester_id" :placeholder="t('select')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">{{ sem.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>


        <a-col :xs="24" :sm="12" :md="8" :lg="7">

            <a-form-item :label="t('faculty') || 'Faculty'">
                                    <a-select v-model:value="filterForm.faculty_id" :placeholder="t('select')" allow-clear @change="handleFacultyChange" style="width:100%">
                                        <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">{{ f.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>

        <a-col :xs="24" :sm="12" :md="8" :lg="7">
                                <a-form-item :label="t('department') || 'Department'">
                                    <a-select v-model:value="filterForm.department_id" :placeholder="t('select')" allow-clear @change="handleDepartmentChange" style="width:100%">
                                        <a-select-option v-for="d in filteredDepartments" :key="d.id" :value="d.id">{{ d.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>

        <a-col :xs="24" :sm="12" :md="8" :lg="7">
                                <a-form-item :label="t('major')">
                                    <a-select :value="selectedMajorId" :placeholder="t('select')" allow-clear @change="val => selectMajor(val || null)" style="width:100%">
                                        <a-select-option v-for="m in filteredMajorsList" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>

        <a-col :xs="24" :sm="12" :md="8" :lg="7">
                                <a-form-item :label="t('major_degree_level')">
                                    <a-select v-model:value="filterForm.major_degree_level_id" :placeholder="t('select')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option
                                            v-for="mdl in (selectedMajorId
                                                ? majorDegreeLevels.filter(m => m.major_id === selectedMajorId)
                                                : majorDegreeLevels)"
                                            :key="mdl.id" :value="mdl.id"
                                        >
                                             {{ mdl.major?.name }} - {{ mdl.degree_level?.name }}
                                        </a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>

                    

                            <a-col :xs="12" :sm="12" :md="6" :lg="2">
                                <a-form-item :label="t('generation')">
                                    <a-select v-model:value="filterForm.generation_id" :placeholder="t('select')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.generations }}</a-select-option>
                                    </a-select>
                                </a-form-item>

                            </a-col>

                              <a-col :xs="6" :sm="6" :md="6" :lg="2">
                                <a-form-item :label="t('year')">
                                    <a-select v-model:value="filterForm.year_level" :placeholder="t('year')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option :value="1">{{ t('1') }}</a-select-option>
                                        <a-select-option :value="2">{{ t('2') }}</a-select-option>
                                        <a-select-option :value="3">{{ t('3') }}</a-select-option>
                                        <a-select-option :value="4">{{ t('4') }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>

                       
                            <a-col :xs="12" :sm="12" :md="6" :lg="3">
                                <a-form-item :label="t('study_shift')">
                                    <a-select v-model:value="filterForm.shift_id" :placeholder="t('select')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="sh in studyShifts" :key="sh.id" :value="sh.id">{{ sh.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
              
                            <a-col :xs="12" :sm="12" :md="4" :lg="2">
                                <a-form-item label=" ">
                                    <a-button @click="resetFilters">
                                        <template #icon><CloseCircleOutlined /></template> {{ t('reset') }}
                                    </a-button>
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-form>
                      

                    <!-- Settings Collapse -->
                    <Collapse >
                     <a-space direction="vertical" :size="16" style="width: 100%">

    <a-form layout="vertical">
        <a-form-item style="margin-bottom: 0;">

            <div class="d-flex flex-wrap gap-3">

                <a-checkbox
                    :checked="filterForm.subjects_show_details === 1"
                    @change="e => { filterForm.subjects_show_details = e.target.checked ? 1 : 0; applyFilters() }"
                >
                    {{ t('show_subjects') }}
                </a-checkbox>

                <a-checkbox
                    :checked="filterForm.tuition_fees_show_details === 1"
                    @change="e => { filterForm.tuition_fees_show_details = e.target.checked ? 1 : 0; applyFilters() }"
                >
                    បង្ហាញតម្លៃសិក្សា
                </a-checkbox>

                <a-checkbox
                    :checked="filterForm.enrollment_show_details === 1"
                    @change="e => { filterForm.enrollment_show_details = e.target.checked ? 1 : 0; applyFilters() }"
                >
                    {{ t('total_student') }}
                </a-checkbox>

                <a-checkbox
                    :checked="filterForm.timetable_show_details === 1"
                    @change="e => { filterForm.timetable_show_details = e.target.checked ? 1 : 0; applyFilters() }"
                >
                    {{ t('timetable') }}
                </a-checkbox>

            </div>

        </a-form-item>




        <!-- <a-form-item :label="t('trash')" style="margin-bottom: 0;">
            <a-switch
                v-model:checked="trashedFilter"
                :checked-children="t('trash')"
                :un-checked-children="t('no_trash')"
                @change="handleTrashToggle"
            />
        </a-form-item>

        <PdfExporter :pdfUrl="exportUrl('pdf')">
                                <template #button-label><span>{{ t('pdf') }}</span></template>
                            </PdfExporter>  -->


    </a-form>

</a-space>

                    </Collapse>
                    <!-- Curriculum Table -->
                    <div v-if="viewMode === 'table'">
                    <!-- Curriculum Table -->
                    <a-table
                        :data-source="sortedCurriculums"
                        :pagination="paginationConfig"
                        :row-key="record => record.id"
                        :loading="loadingTable"
                        bordered
                        :scroll="{ x: 'max-content' }"
                        :row-selection="rowSelection"
                        @change="handleTableChange"
                    >
                        <!-- 1. ឆ្នាំសិក្សា -->
                        <a-table-column key="academic_year" :title="t('academic_year')"
                           >
                            <template #default="{ record }">
                               {{ record.academic_year?.name || 'N/A' }}
                            </template>
                        </a-table-column>

                        
                        <!-- 6. ឆមាស -->
                        <a-table-column key="semester" :title="t('semester')"
                           >
                            <template #default="{ record }">
                              {{ record.semester?.name || 'N/A' }}
                            </template>
                        </a-table-column>
                        <!-- 2. ជំនាន់ -->
                        <a-table-column key="generation" :title="t('generation')"
                           >
                            <template #default="{ record }">
                          {{ record.generation?.generations || 'N/A' }}
                            </template>
                        </a-table-column>

                        <!-- 3. ឆ្នាំ -->
                        <a-table-column key="year_level" :title="t('year')" 
                           >
                            <template #default="{ record }">
                                <a-space direction="vertical" :size="2">
                                 {{record.year_level}}
                                     <div v-if="filterForm.tuition_fees_show_details === 1 && record.tuition_fee_amount !== null">
                                      
                                        <Link :href="route('educational.structure.tuition-fees.index', { academic_year_id: record.academic_year_id, major_id: record.major_degree_level?.major?.id, year_level: record.year_level })">
                                            <a-tag color="green" class="cursor-pointer hover:opacity-80 m-0">
                                                <a-typography-text class="!text-[10px] !text-green-600">${{ Number(record.tuition_fee_amount).toFixed(2) }}</a-typography-text>
                                            </a-tag>
                                        </Link>
                                    </div>
                                </a-space>
                            </template>
                        </a-table-column>

                        <!-- 4. ជំនាញ -->
                        <a-table-column key="major" :title="t('major')">
                            <template #default="{ record }">
                                <div class="flex flex-col gap-1">
                                    <a-typography-text class="!text-xs font-semibold">
                                        {{ record.major_degree_level?.major?.name || record.name || 'N/A' }}
                                    </a-typography-text>
                                    
                                    <div class="flex flex-wrap gap-1 mt-0.5">
                                        <!-- Foundation Year Tag -->
                                        <a-tag v-if="record.year_level === 1" color="processing" class="!text-[10px] !px-1.5 !py-0 !m-0 rounded border-0">
                                            ថ្នាក់មូលដ្ឋាន
                                        </a-tag>
                                        
                                        <!-- Study Together Tag -->
                                        <a-tooltip v-if="record.year_level > 1 && record.shared_majors && record.shared_majors.length > 0">
                                            <template #title>
                                                <div class="text-[11px] p-1">
                                                    <div class="font-bold mb-1 text-slate-100">រៀនជាមួយគ្នា៖</div>
                                                    <ul class="list-disc pl-4 space-y-0.5 text-slate-200">
                                                        <li v-for="(m, idx) in record.shared_majors" :key="idx">{{ m }}</li>
                                                    </ul>
                                                </div>
                                            </template>
                                            <a-tag color="success" class="!text-[10px] !px-1.5 !py-0 !m-0 rounded border-0 cursor-help">
                                                រៀនជាមួយគ្នា ({{ record.shared_majors.length }})
                                            </a-tag>
                                        </a-tooltip>
                                    </div>
                                </div>
                            </template>
                        </a-table-column>

                        <!-- 5. កម្រិតជំនាញ -->
                        <a-table-column key="degree_level" :title="t('major_degree_level')"
                         >
                            <template #default="{ record }">
                                    {{ record.major_degree_level?.degree_level?.name || 'N/A' }}
                            </template>
                        </a-table-column>


                        <a-table-column v-if="trashedFilter" key="expiry" :title="t('expires_in')">
                            <template #default="{ record }">
                                    {{ 30 - dayjs().diff(dayjs(record.deleted_at), 'day') }} {{ t('days_left') }}
                            </template>
                        </a-table-column>


                        <!-- 7. វេន -->
                        <a-table-column key="study_shift" :title="t('shift')"
                           >
                            <template #default="{ record }">
                        {{ record.study_shift?.name || 'N/A' }}
                            </template>
                        </a-table-column>


                        <!-- 9. អតិបរមា -->
                        <a-table-column key="details" :title="t('max_students_label')">
                             <template #default="{ record }">
                              {{ record.max_students || 'N/A' }}
                            </template>
                        </a-table-column>

                        <!-- Total Student -->
                        <a-table-column v-if="filterForm.enrollment_show_details === 1" key="total_student" :title="t('total_student')" align="center">
                             <template #default="{ record }">
                                    {{ record.enrollments_count ?? 0 }}
                            </template>
                        </a-table-column>

                        <!-- Total Scholarship -->
                        <a-table-column v-if="filterForm.scholarship_show_details === 1" key="scholarship" :title="t('scholarship')" align="center">
                             <template #default="{ record }">
                                <a-tag v-if="(record.scholarship_students_count ?? 0) > 0" color="orange">
                                    {{ record.scholarship_students_count }}
                                </a-tag>
                                <span v-else class="text-gray-300">-</span>
                            </template>
                        </a-table-column>

                        <!-- Subjects column -->
                        <a-table-column v-if="filterForm.subjects_show_details === 1" key="subjects" :title="t('subject')" >
                            <template #default="{ record }">
                                <a-list size="small" :data-source="record.subjects || []" bordered>
                                    <template #renderItem="{ item }">
                                        <a-list-item style="padding: 4px 8px;">
                                            <div style="width: 100%;">
                                                 <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                                     <a-typography-text>{{ item.name }}</a-typography-text>

                                                </div>
                                                
                                                  <a-flex align="center" justify="space-between">
                                                  
                                                    <div v-if="item.pivot?.teacher" style="display: flex; align-items: center; gap: 4px;">
                                                        <UserOutlined class="!text-[10px] !text-slate-400" />
                                                        <a-typography-text type="secondary" class="!text-[10px]">{{ item.pivot.teacher.user_information?.first_name }}</a-typography-text>
                                                    </div>
                                                </a-flex>
                                            </div>
                                            <template #actions>
                                                <a-button type="text" size="small" @click="editSubjectPivot(record, item)" style="padding: 0; height: auto;">
                                                    <template #icon><EditOutlined /></template>
                                                </a-button>
                                                <a-button type="text" danger size="small" @click="handleRemoveSubject(record, item)" style="padding: 0; height: auto;">
                                                    ✕
                                                </a-button>
                                            </template>
                                        </a-list-item>
                                    </template>
                                </a-list>

                                
                                    <a-button v-if="hasPermission('academic.curriculums.edit')" type="text" size="small" block style="text-align: left;" @click="handleOpenAddSubject(null, record)">
                                                <template #icon><PlusOutlined /></template> {{ t('add_subject') }}
                                            </a-button>
                                            
                              
                            </template>
                        </a-table-column>

                        <!-- Timetable Status -->
                        <a-table-column v-if="filterForm.timetable_show_details === 1" key="timetable" :title="t('timetable')" align="center">
                            <template #default="{ record }">
                                <a-tag v-if="record.has_timetable" color="success">
                                    <template #icon><CalendarOutlined /></template>
                                    មាន
                                </a-tag>
                                <a-tag v-else color="warning">
                                    មិនទាន់មាន
                                </a-tag>
                            </template>
                        </a-table-column>

                        <!-- Status -->
                        <a-table-column key="is_active" :title="t('status')" :width="'80px'">
                            <template #default="{ record }">
                                <a-switch :disabled="!hasPermission('academic.curriculums.edit')" :checked="record.is_active" @change="toggleCurriculumStatus(record)" />
                            </template>
                        </a-table-column>

                        <!-- Actions -->
                        <a-table-column key="action" title="" :width="'60px'" fixed="right" align="center">
                            <template #default="{ record }">
                                <a-popover trigger="click" placement="bottomRight">
                                    <template #content>
                                        <div style="display:flex; flex-direction:column; gap:4px; min-width: 160px;">
                                            <Link :href="route('educational.curriculums.show', record.id)">
                                                <a-button type="text" size="small" block style="text-align: left;">
                                                    <template #icon><EyeOutlined /></template> {{ t('view') }}
                                                </a-button>
                                            </Link>

                                            <Link v-if="hasPermission('timetables.timetables.view')" :href="`/timetables?academic_years_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&major_degree_level_id=${record.major_degree_level_id}&shift_id=${record.shift_id}&year_level=${record.year_level}&show_all_time_slots=false&show_details=false&show_shared=false`">
                                                <a-button type="text" size="small" block style="text-align: left;">
                                                    <template #icon>
                                                        <BarChartOutlined /></template> 
                                                        {{ t('timetables') }}
                                                </a-button>
                                            </Link>

                                            <Link v-if="hasPermission('academic.students.view')" :href="`/students?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semesters_id=${record.semester_id}&major_degree_level_id=${record.major_degree_level_id}&shifts_id=${record.shift_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">
                                                    <template #icon><TeamOutlined /></template> {{ t('student') }}
                                                </a-button>
                                            </Link>
                                 
                                            <Link :href="`/educational/scores?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&shift_id=${record.shift_id}&major_degree_level_id=${record.major_degree_level_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">
                                                    <template #icon><TrophyOutlined /></template> {{ t('score') }}
                                                </a-button>
                                            </Link>

                                            <a-divider style="margin: 4px 0;" />

                                            <a-button v-if="hasPermission('academic.curriculums.edit')" type="text" size="small" block style="text-align: left;" @click="handleOpenAddSubject(null, record)">
                                                <template #icon><PlusOutlined /></template> {{ t('add_subject') }}
                                            </a-button>


                                            <template v-if="record.deleted_at">
                                                <a-button type="text" size="small" block style="text-align: left; color: #1890ff;" @click="restore(record.id)" :loading="restoreLoadingId === record.id">
                                                    <template #icon><UndoOutlined /></template> {{ t('restore') }}
                                                </a-button>
                                                <a-popconfirm
                                                    :title="t('delete_permanent_msg')"
                                                    @confirm="handleDeleteCurriculum(record)"
                                                >
                                                    <a-button type="text" danger size="small" block style="text-align: left;">
                                                        <template #icon><DeleteOutlined /></template> {{ t('delete_permanent') }}
                                                    </a-button>
                                                </a-popconfirm>
                                            </template>
                                            <template v-else>
                                                <a-button v-if="hasPermission('academic.curriculums.create')" type="text" size="small" block style="text-align: left;" @click="openCloneModal(record)">
                                                    <template #icon><CopyOutlined /></template> {{ t('clone') }}
                                                </a-button>
                                                <a-button v-if="hasPermission('academic.curriculums.edit')" type="text" size="small" block style="text-align: left; color:#1890ff;" @click="showCurriculumModal(record)">
                                                    <template #icon><EditOutlined /></template> {{ t('edit') }}
                                                </a-button>
                                                <a-button v-if="hasPermission('academic.curriculums.delete')" type="text" danger size="small" block style="text-align: left;" @click="handleDeleteCurriculum(record)">
                                                    <template #icon><DeleteOutlined /></template> {{ t('delete') }}
                                                </a-button>
                                            </template>
                                        </div>
                                    </template>
                                    <a-button type="text" shape="circle" class="text-gray-500 hover:text-blue-500">
                                        <UnorderedListOutlined />
                                    </a-button>
                                </a-popover>
                            </template>
                        </a-table-column>
                    </a-table>
                    </div>


                    <div v-else class="mt-4">
                        <a-row :gutter="[16, 16]">
                            <a-col v-for="record in sortedCurriculums" :key="record.id" :xs="24" :sm="12" :md="8" :lg="6">
                                <a-card hoverable>
                                    <template #title>
                                        <div class="flex justify-between items-center">
                                            <a-typography-text strong class="text-indigo-600">
                                                {{ record.academic_year?.name || 'N/A' }}
                                            </a-typography-text>
                                            <a-tag color="volcano" class="m-0 border-0 rounded">
                                                {{ record.major_degree_level?.degree_level?.name || 'N/A' }}
                                            </a-tag>
                                        </div>
                                    </template>
                                    
                                    <div class="flex flex-col gap-3 min-h-[160px]">
                                        <div>
                                            <div class="font-bold line-clamp-1 mb-1">
                                                {{ record.major_degree_level?.major?.name || record.name }}
                                            </div>
                                            <div class="flex flex-wrap gap-1 mb-2">
                                                <a-tag v-if="record.year_level === 1" color="processing" class="!text-[10px] !px-1.5 !py-0 !m-0 rounded border-0">
                                                    ថ្នាក់មូលដ្ឋាន
                                                </a-tag>
                                                <a-tag v-if="record.study_shift?.name" color="geekblue" class="!text-[10px] !px-1.5 !py-0 !m-0 rounded border-0">
                                                    {{ record.study_shift?.name }}
                                                </a-tag>
                                                <a-tag v-if="record.semester?.name" color="cyan" class="!text-[10px] !px-1.5 !py-0 !m-0 rounded border-0">
                                                    {{ record.semester?.name }}
                                                </a-tag>
                                                <a-tag v-if="record.generation?.generations" color="purple" class="!text-[10px] !px-1.5 !py-0 !m-0 rounded border-0">
                                                    G{{ record.generation?.generations }}
                                                </a-tag>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-2 gap-2 text-xs border-t border-b border-slate-100 py-2">
                                            <div>
                                                <span class="text-slate-400 block">{{ t('year') || 'Year' }}:</span>
                                                <span class="font-semibold text-slate-700">{{ record.year_level }}</span>
                                            </div>
                                         
                                            <div>
                                                <span class="text-slate-400 block">{{ t('max_students_label') || 'Max Students' }}:</span>
                                                <span class="font-semibold text-slate-700">{{ record.max_students || 'N/A' }}</span>
                                            </div>
                                            <div v-if="filterForm.enrollment_show_details === 1">
                                                <span class="text-slate-400 block">{{ t('total_student') || 'Students' }}:</span>
                                                <span class="font-semibold text-slate-700">{{ record.enrollments_count ?? 0 }}</span>
                                            </div>
                                        </div>


                                        <!-- Subjects count/list -->
                                        <div v-if="filterForm.subjects_show_details === 1" class="text-xs">
                                            <div class=" mb-1 flex justify-between">
                                                <span>{{ t('subject') || 'Subjects' }} ({{ record.subjects?.length || 0 }})</span>
                                                <a-button v-if="hasPermission('academic.curriculums.edit')" type="text" size="small" class="!h-auto !p-0" @click="handleOpenAddSubject(null, record)">
                                                    + {{ t('add') }}
                                                </a-button>
                                            </div>
                                            <div class="max-h-[100px] overflow-y-auto space-y-1 pr-1">
                                                <div v-for="subj in record.subjects" :key="subj.id" class="flex justify-between items-center p-1.5 rounded text-[11px]">
                                                    <span class="truncate max-w-[130px]">{{ subj.name }}</span>
                                                    <div class="flex gap-1.5">
                                                        <a @click="editSubjectPivot(record, subj)" class="text-blue-500 hover:text-blue-700">Edit</a>
                                                        <a @click="handleRemoveSubject(record, subj)" class="text-red-500 hover:text-red-700">✕</a>
                                                    </div>
                                                </div>
                                            </div>


                                        </div>
                                    </div>



                                    <div class="mt-4 pt-3 border-t border-slate-100 flex justify-between items-center">
                                        <a-switch :disabled="!hasPermission('academic.curriculums.edit')" :checked="record.is_active" @change="toggleCurriculumStatus(record)" size="small" />
                                        
                                        
                                        <a-space :size="8">
                                            <Link :href="route('educational.curriculums.show', record.id)">
                                                <a-button size="small" type="primary" ghost>
                                                    <template #icon><EyeOutlined /></template>
                                                </a-button>
                                            </Link>

                                                  <a-popover trigger="click" placement="bottomRight">
                                    <template #content>
                                        <div style="display:flex; flex-direction:column; gap:4px; min-width: 160px;">
                                            <Link :href="route('educational.curriculums.show', record.id)">
                                                <a-button type="text" size="small" block style="text-align: left;">
                                                    <template #icon><EyeOutlined /></template> {{ t('view') }}
                                                </a-button>
                                            </Link>

                                            <Link v-if="hasPermission('timetables.timetables.view')" :href="`/timetables?academic_years_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&major_degree_level_id=${record.major_degree_level_id}&shift_id=${record.shift_id}&year_level=${record.year_level}&show_all_time_slots=false&show_details=false&show_shared=false`">
                                                <a-button type="text" size="small" block style="text-align: left;">
                                                    <template #icon>
                                                        <BarChartOutlined /></template> 
                                                        {{ t('timetables') }}
                                                </a-button>
                                            </Link>

                                            <Link v-if="hasPermission('academic.students.view')" :href="`/students?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semesters_id=${record.semester_id}&major_degree_level_id=${record.major_degree_level_id}&shifts_id=${record.shift_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">
                                                    <template #icon><TeamOutlined /></template> {{ t('student') }}
                                                </a-button>
                                            </Link>
                                 
                                            <Link :href="`/educational/scores?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&shift_id=${record.shift_id}&major_degree_level_id=${record.major_degree_level_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">
                                                    <template #icon><TrophyOutlined /></template> {{ t('score') }}
                                                </a-button>
                                            </Link>

                                            <a-divider style="margin: 4px 0;" />

                                            <a-button v-if="hasPermission('academic.curriculums.edit')" type="text" size="small" block style="text-align: left;" @click="handleOpenAddSubject(null, record)">
                                                <template #icon><PlusOutlined /></template> {{ t('add_subject') }}
                                            </a-button>


                                            <template v-if="record.deleted_at">
                                                <a-button type="text" size="small" block style="text-align: left; color: #1890ff;" @click="restore(record.id)" :loading="restoreLoadingId === record.id">
                                                    <template #icon><UndoOutlined /></template> {{ t('restore') }}
                                                </a-button>
                                                <a-popconfirm
                                                    :title="t('delete_permanent_msg')"
                                                    @confirm="handleDeleteCurriculum(record)"
                                                >
                                                    <a-button type="text" danger size="small" block style="text-align: left;">
                                                        <template #icon><DeleteOutlined /></template> {{ t('delete_permanent') }}
                                                    </a-button>
                                                </a-popconfirm>
                                            </template>
                                            <template v-else>
                                                <a-button v-if="hasPermission('academic.curriculums.create')" type="text" size="small" block style="text-align: left;" @click="openCloneModal(record)">
                                                    <template #icon><CopyOutlined /></template> {{ t('clone') }}
                                                </a-button>
                                                <a-button v-if="hasPermission('academic.curriculums.edit')" type="text" size="small" block style="text-align: left; color:#1890ff;" @click="showCurriculumModal(record)">
                                                    <template #icon><EditOutlined /></template> {{ t('edit') }}
                                                </a-button>
                                                <a-button v-if="hasPermission('academic.curriculums.delete')" type="text" danger size="small" block style="text-align: left;" @click="handleDeleteCurriculum(record)">
                                                    <template #icon><DeleteOutlined /></template> {{ t('delete') }}
                                                </a-button>
                                            </template>
                                        </div>
                                    </template>
                                    <a-button type="text" shape="circle" class="text-gray-500 hover:text-blue-500">
                                        <UnorderedListOutlined />
                                    </a-button>
                                </a-popover>

                                   
                                        </a-space>
                                    </div>
                                </a-card>
                            </a-col>
                        </a-row>
                        <div class="flex justify-end mt-4" v-if="viewMode === 'card'">
                            <a-pagination
                                v-model:current="curriculums.current_page"
                                :total="curriculums.total"
                                :pageSize="curriculums.per_page"
                                show-less-items
                                show-size-changer
                                :page-size-options="['10', '20', '50', '100']"
                                :show-total="(total, range) => `${range[0]}-${range[1]} / ${total}`"
                                @change="handlePageChangeOnly"
                                @showSizeChange="handleSizeChangeOnly"
                            />
                        </div>
                    </div>
            </a-col>
        </a-row>

        <!-- ─── Modals (each is its own isolated component) ─── -->
        <CurriculumFormModal
            :major-degree-levels="majorDegreeLevels"
            :academic-years="academicYears"
            :semesters="semesters"
            :study-shifts="studyShifts"
            :selected-major-id="selectedMajorId"
        />

        <AddSubjectsModal :subjects="subjects" :teachers="teachers" :timetable-entries="timetableEntries" :faculties="faculties" />


        <CloneModal
            :academic-years="academicYears"
            :semesters="semesters"
            :study-shifts="studyShifts"
        />





        <!-- ── MODAL: Batch Auto Enrollment ── -->
        <a-modal
            v-model:open="batchEnrollmentVisible"
            :title="null"
            :footer="null"
            width="800px"
            destroyOnClose
            centered
        >
            <BatchEnrollment :curriculums="curriculums" />
        </a-modal>

        <!-- Edit Subject Pivot Modal -->
        <a-modal
            v-model:open="editPivotModal.visible"
            :title="t('edit_subject_details')"
            @ok="handleUpdatePivot"
            :confirm-loading="updatingPivot"
        >
            <a-form layout="vertical">
                <a-form-item :label="t('subject')">
                    <a-input :value="editPivotModal.subject?.name" disabled />
                </a-form-item>
                <a-row :gutter="16">
                    <a-col :span="8">
                        <a-form-item :label="t('credits')">
                            <a-input-number v-model:value="editPivotModal.form.credit" style="width:100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('hours')">
                            <a-input-number v-model:value="editPivotModal.form.hours" style="width:100%" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item :label="t('sessions')">
                            <a-input-number v-model:value="editPivotModal.form.sessions" style="width:100%" />
                        </a-form-item>
                    </a-col>
                </a-row>
                <a-form-item :label="t('teacher')">
                    <a-select
                        v-model:value="editPivotModal.form.teacher_id"
                        show-search
                        option-filter-prop="label"
                        allow-clear
                        :placeholder="t('select_teacher')"
                    >
                        <a-select-option 
                            v-for="t in filteredTeachers(editPivotModal.subject?.id)" 
                            :key="t.id" 
                            :value="t.id" 
                            :label="t.user_information?.first_name + ' ' + t.user_information?.last_name"
                        >
                             <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span>{{ t.user_information?.first_name }} {{ t.user_information?.last_name }} ({{ t.code }})</span>
                                <a-tag v-if="isTeacherInTimetableForSub(editPivotModal.subject?.id, t.id)" color="blue" size="small">
                                    <a-typography-text class="!text-[10px] !text-blue-600">Scheduled</a-typography-text>
                                </a-tag>
                            </div>
                        </a-select-option>

                    </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

        <CurriculumImportModal
            v-model:open="showImportModal"
            :academic-years="academicYears"
            :major-degree-levels="majorDegreeLevels"
            :semesters="semesters"
            :study-shifts="studyShifts"
            :subjects="subjects"
            :teachers="teachers"
            :faculties="faculties"
            @success="router.reload({ preserveScroll: true })"
        />
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import { usePermission } from '@/Pages/Permissions/usePermission'
import A_log from '@/Pages/components/drawerActivity_log.vue'

const { hasPermission } = usePermission()

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import Collapse from '@/Pages/components/Collapse.vue'

import CurriculumFormModal from './partials/CurriculumFormModal.vue'
import AddSubjectsModal    from './partials/AddSubjectsModal.vue'
import CloneModal          from './partials/CloneModal.vue'
import BatchEnrollment     from './partials/BatchEnrollment.vue'
import CurriculumImportModal from './partials/CurriculumImportModal.vue'

import {
    
    PlusOutlined, 
     CloseCircleOutlined, UnorderedListOutlined,
    CopyOutlined, EyeOutlined,
    EditOutlined, DeleteOutlined, 
    TeamOutlined, UserOutlined, 
    TrophyOutlined,
    CalendarOutlined, UndoOutlined, DownloadOutlined, UploadOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()

// ─── Props from Inertia ───────────────────────────────────────
const props = defineProps({
    curriculums:       { type: Object,  default: () => ({}) },
    subjects:          { type: Array,  default: () => [] },
    majors:            { type: Array,  default: () => [] },
    academicYears:     { type: Array,  default: () => [] },
    semesters:         { type: Array,  default: () => [] },
    studyShifts:       { type: Array,  default: () => [] },
    majorDegreeLevels: { type: Array,  default: () => [] },
    selectedMajorId:   { type: Number, default: null },
    filters:           { type: Object, default: () => ({}) },
    headerTitle:       { type: String, default: 'Curriculum Management' },
    activities:        { type: Array,  default: () => [] },
    teachers:          { type: Array,  default: () => [] },
    timetableEntries:  { type: Array,  default: () => [] },
    faculties:         { type: Array,  default: () => [] },
    departments:       { type: Array,  default: () => [] },
    commonFilters:     { type: String, default: '' },
})

const activeSettingsKey = ref([]);
const restoreLoadingId = ref(null)
const trashedFilter = ref(props.filters?.trashed === 'true')
const batchEnrollmentVisible = ref(false)
const viewMode = ref(localStorage.getItem('curriculum_view_mode') || 'table')
const showImportModal = ref(false)

// Save view mode preference to localStorage when changed
watch(viewMode, (newVal) => {
    localStorage.setItem('curriculum_view_mode', newVal)
})

import {
    setProps,
    loadingTable,
    majorSearch,
    filterForm,
    initFilters,
    applyFilters,
    resetFilters,
    selectMajor,
    toggleCurriculumStatus,
    showCurriculumModal,
    handleDeleteCurriculum,
    handleRemoveSubject,
    handleOpenAddSubject,
    openCloneModal,
    selectedRowKeys,
    deleteMultiple,
} from './composables/useCurriculum.js'

const rowSelection = computed(() => ({
    selectedRowKeys: selectedRowKeys.value,
    onChange: (keys) => {
        selectedRowKeys.value = keys
    },
}))

// Share props with composable (needed for route calls inside composable)
setProps(props)

const filteredDepartments = computed(() => {
    if (!filterForm.faculty_id) return props.departments
    return props.departments.filter(d => d.faculty_id === filterForm.faculty_id)
})

const filteredMajorsList = computed(() => {
    let list = props.majors
    if (filterForm.faculty_id) {
        list = list.filter(m => m.department?.faculty_id === filterForm.faculty_id)
    }
    if (filterForm.department_id) {
        list = list.filter(m => m.department_id === filterForm.department_id)
    }
    return list
})

const handleFacultyChange = (val) => {
    filterForm.faculty_id = val || null
    filterForm.department_id = null
    selectMajor(null)
}

const handleDepartmentChange = (val) => {
    filterForm.department_id = val || null
    selectMajor(null)
}

// Initialise filter form from URL query params
onMounted(() => initFilters(props.filters, props.selectedMajorId, props.academicYears))

const handleTrashToggle = (checked) => {
    router.get(route('educational.curriculums.index'), {
        ...props.filters,
        trashed: checked
    }, {
        preserveState: true,
        preserveScroll: true
    })
}

const restore = (id) => {
    restoreLoadingId.value = id
    router.post(route('educational.curriculums.restore', id), {}, {
        onSuccess: () => message.success(t('msg_restore_success')),
        onError:   () => message.error(t('msg_restore_failed')),
        onFinish:  () => restoreLoadingId.value = null
    })
}

import dayjs from 'dayjs'

// ─── Sidebar search ───────────────────────────────────────────
const filteredMajors = computed(() => {
    const q = majorSearch.value.trim().toLowerCase()
    return q ? props.majors.filter(m => m.name.toLowerCase().includes(q)) : props.majors
})

const selectedMajor = computed(() => props.majors.find(m => m.id === props.selectedMajorId))

const activityDrawer  = ref(false)

const exportUrl = (type) => {
    const params = new URLSearchParams()
    if (props.selectedMajorId) params.append('major_id', props.selectedMajorId)
    Object.keys(filterForm).forEach(k => { 
        if (filterForm[k] !== null && filterForm[k] !== undefined && filterForm[k] !== '') {
            params.append(k, filterForm[k]) 
        }
    })
    return `/educational/curriculums/${type}?${params.toString()}`
}


// ─── Grouped table: sort + rowSpan ────────────────────────────
// The outer → inner hierarchy for cell merging
const GROUP_KEYS = ['academic_year_id', 'generation_id', 'year_level', 'major_degree_level_id', 'semester_id', 'shift_id']

// Sort curricula by the group keys so equal values are adjacent
const sortedCurriculums = computed(() => {
    const list = props.curriculums?.data || []
    return [...list].sort((a, b) => {
        for (const k of GROUP_KEYS) {
            const av = a[k] ?? 0
            const bv = b[k] ?? 0
            if (av !== bv) return av > bv ? 1 : -1
        }
        return 0
    })
})

const paginationConfig = computed(() => ({
    total:           props.curriculums?.total || 0,
    current:         props.curriculums?.current_page || 1,
    pageSize:        props.curriculums?.per_page || 20,
    showSizeChanger: true,
    pageSizeOptions: ['10', '20', '50', '100'],
    showTotal: (total, range) => `${range[0]}-${range[1]} / ${total}`,
}))

const handleTableChange = (pagination) => {
    filterForm.page = pagination.current
    filterForm.per_page = pagination.pageSize
    applyFilters()
}

const handlePageChangeOnly = (page, pageSize) => {
    filterForm.page = page
    filterForm.per_page = pageSize
    applyFilters()
}

const handleSizeChangeOnly = (current, size) => {
    filterForm.page = 1
    filterForm.per_page = size
    applyFilters()
}

/**
 * For each row index, compute rowSpan for every GROUP_KEY.
 * First occurrence of a group → span = group size.
 * Subsequent occurrences → span = 0  (cell is hidden).
 *
 * Grouping is NESTED: semester spans only within the same academic_year group, etc.
 */
const rowSpans = computed(() => {
    const data = sortedCurriculums.value
    const spans = data.map(() => ({}))

    for (let ki = 0; ki < GROUP_KEYS.length; ki++) {
        const key      = GROUP_KEYS[ki]
        const prevKeys = GROUP_KEYS.slice(0, ki)  // keys that form the parent group

        let i = 0
        while (i < data.length) {
            // Walk forward while parent keys AND current key all match row i
            let j = i + 1
            while (j < data.length) {
                const sameGroup = [...prevKeys, key].every(k => data[j][k] === data[i][k])
                if (sameGroup) j++
                else break
            }
            spans[i][key] = j - i          // first row of group gets full span
            for (let r = i + 1; r < j; r++) {
                spans[r][key] = 0          // subsequent rows get 0 → cell hidden
            }
            i = j
        }
    }
    return spans
})

// Returns a customCell handler for a given GROUP_KEY column
function cellProps(key) {
    return (_record, rowIndex) => ({ rowSpan: rowSpans.value[rowIndex]?.[key] ?? 1 })
}

/* ─── Edit Subject Pivot ─────────────────────────────────── */
const editPivotModal = reactive({
    visible: false,
    curriculumId: null,
    subject: null,
    form: {
        credit: 0,
        hours: 0,
        sessions: 0,
        teacher_id: null,
        is_required: true,
    }
})
const updatingPivot = ref(false)

const editSubjectPivot = (curriculum, subject) => {
    editPivotModal.curriculumId = curriculum.id
    editPivotModal.subject = subject
    editPivotModal.form = {
        credit: subject.pivot.credit,
        hours: subject.pivot.hours,
        sessions: subject.pivot.sessions,
        teacher_id: subject.pivot.teacher_id,
        is_required: subject.pivot.is_required,
    }
    editPivotModal.visible = true
}

const handleUpdatePivot = () => {
    updatingPivot.value = true
    router.put(route('educational.curriculums.update-subject', [editPivotModal.curriculumId, editPivotModal.subject.id]), editPivotModal.form, {
        onSuccess: () => {
            editPivotModal.visible = false
            updatingPivot.value = false
            message.success(t('updated_successfully'))
        },
        onError: () => {
            updatingPivot.value = false
            message.error(t('failed_to_update'))
        }
    })
}

const filteredTeachers = (subjectId) => {
    if (!subjectId) return props.teachers
    return props.teachers.filter(t => 
        t.subjects?.some(s => s.id === subjectId)
    )
}

const isTeacherInTimetableForSub = (subjectId, teacherId) => {
    const cur = (props.curriculums?.data || []).find(c => c.id === editPivotModal.curriculumId);
    if (!cur || !teacherId) return false;
    return props.timetableEntries.some(t => 
        t.academic_year_id === cur.academic_year_id &&
        t.semester_id === cur.semester_id &&
        t.shift_id === cur.shift_id &&
        t.major_degree_level_id === cur.major_degree_level_id &&
        t.year_level === cur.year_level &&
        t.subject_id === subjectId &&
        t.teacher_id === teacherId
    );
};
</script>








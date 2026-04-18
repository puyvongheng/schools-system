<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }

@media (max-width: 576px) {
    :deep(.ant-page-header-heading) {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
    }
    :deep(.ant-page-header-heading-extra) {
        margin: 0;
        width: 100%;
        display: flex;
        justify-content: flex-start;
    }
    :deep(.ant-space-item) {
        margin-bottom: 8px;
    }
    
    :deep(.ant-table-wrapper) {
        max-width: 100%;
        overflow-x: auto;
    }
}
</style>

<template>
    <AuthenticatedLayout :header-title="t('curriculum_management')">
        <Programs />

        <a-row :gutter="[24, 24]">
            <!-- ── Main Content ─────────────────────────────────────── -->
            <a-col :span="24">
                <a-card>
                    <!-- Page Header -->
                    <a-page-header
                        :title="t('curriculum_for')"
                        style="padding: 0 0 16px 0;"
                    >
                        <template #subTitle>
                            <span v-if="selectedMajor">{{ selectedMajor.name }}</span>
                            <a-tag v-else color="cyan">{{ t('all') }} ({{ curriculums.length }} {{ t('block') }})</a-tag>
                        </template>
                        <template #extra>
                            <a-space wrap style="justify-content: flex-end;">
                                <a-button type="dashed" @click="subjectsDrawerVisible = true" :disabled="!selectedMajorId">
                                    <template #icon><BookOutlined /></template> {{ t('subjects_pool') }}
                                </a-button>

                                <a-dropdown>
                                    <template #overlay>
                                        <a-menu>
                                            <a-menu-item key="pdf_current" @click="exportToPDF('current')">
                                                <FilePdfOutlined /> {{ t('current_report_pdf') }}
                                            </a-menu-item>
                                            <a-menu-item key="pdf_major" @click="exportToPDF('major')">
                                                <FilePdfOutlined /> {{ t('by_major_pdf') }}
                                            </a-menu-item>
                                            <a-menu-item key="pdf_year" @click="exportToPDF('year')">
                                                <FilePdfOutlined /> {{ t('by_academic_year_pdf') }}
                                            </a-menu-item>
                                            <a-menu-item key="pdf_analytics" @click="exportToPDF('analytics')">
                                                <PieChartOutlined /> {{ t('stats_analytics_pdf') }}
                                            </a-menu-item>
                                            <a-menu-item key="zip_years" @click="exportToZIP">
                                                <FileZipOutlined /> {{ t('zip_by_year_desc') }}
                                            </a-menu-item>
                                            <a-menu-item key="pdf_all_years" @click="exportToPDF('year')">
                                                <FilePdfOutlined /> {{ t('all_academic_years_pdf') }}
                                            </a-menu-item>
                                            <a-divider />
                                            <a-menu-item key="excel_current" @click="exportToExcel">
                                                <FileExcelOutlined /> {{ t('total_list_excel') }}
                                            </a-menu-item>
                                        </a-menu>
                                    </template>
                                    <a-button>
                                        <template #icon><PrinterOutlined /></template> {{ t('report') }} <DownOutlined />
                                    </a-button>
                                </a-dropdown>

                                <a-button @click="openBulkModal" :disabled="!selectedMajorId">
                                    <template #icon><AppstoreAddOutlined /></template> {{ t('bulk_insert') }}
                                </a-button>
                                <a-button type="primary" @click="showCurriculumModal()" :disabled="!selectedMajorId">
                                    <template #icon><PlusOutlined /></template> {{ t('add_block') }}
                                </a-button>
                                <a-button style="color: #1890ff; border-color: #1890ff;" @click="batchEnrollmentVisible = true">
                                    <template #icon><TeamOutlined /></template> Auto Enroll (Batch)
                                </a-button>

                                <!-- Activity Log button -->
                                <a-tooltip :title="t('activity_log')">
                                    <a-button type="default" @click="activityDrawer = true">
                                        <template #icon><HistoryOutlined /></template>
                                        {{ t('activity') }}
                                    </a-button>
                                </a-tooltip>
                            </a-space>
                        </template>
                    </a-page-header>

                    <!-- Filters -->
                    <a-form layout="vertical">
                        <a-row :gutter="[12, 0]">
                            <a-col :xs="12" :sm="12" :md="6" :lg="4">
                                <a-form-item :label="t('major')">
                                    <a-select :value="selectedMajorId" :placeholder="t('select')" allow-clear @change="val => selectMajor(val || null)" style="width:100%">
                                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="12" :sm="12" :md="6" :lg="4">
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
                            <a-col :xs="12" :sm="12" :md="6" :lg="4">
                                <a-form-item :label="t('academic_year')">
                                    <a-select v-model:value="filterForm.academic_year_id" :placeholder="t('select')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }} -{{ ay.generations }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>

                            <a-col :xs="12" :sm="12" :md="6" :lg="2">
                                <a-form-item :label="t('semester')">
                                    <a-select v-model:value="filterForm.semester_id" :placeholder="t('select')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">{{ sem.name }}</a-select-option>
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
                       
                            <a-col :xs="12" :sm="12" :md="6" :lg="3">
                                <a-form-item :label="t('study_shift')">
                                    <a-select v-model:value="filterForm.shift_id" :placeholder="t('select')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="sh in studyShifts" :key="sh.id" :value="sh.id">{{ sh.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="12" :sm="12" :md="4" :lg="2">
                                <a-form-item :label="t('year')">
                                    <a-select v-model:value="filterForm.year_level" :placeholder="t('year')" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option :value="1">{{ t('year_1') }}</a-select-option>
                                        <a-select-option :value="2">{{ t('year_2') }}</a-select-option>
                                        <a-select-option :value="3">{{ t('year_3') }}</a-select-option>
                                        <a-select-option :value="4">{{ t('year_4') }}</a-select-option>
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
                            <a-col :xs="12" :sm="12" :md="6" :lg="3">
                                <a-form-item :label="t('show_subjects')">
                                    <a-switch v-model:checked="filterForm.show_subjects" :checked-children="t('show')" :un-checked-children="t('hide')" @change="applyFilters" />
                                </a-form-item>
                            </a-col>
                            <a-col :xs="12" :sm="12" :md="6" :lg="3">
                                <a-form-item label="បង្ហាញតម្លៃសិក្សា">
                                    <a-switch v-model:checked="filterForm.show_tuition_fees" checked-children="បង្ហាញ" un-checked-children="លាក់" @change="applyFilters" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-form>

                    <!-- Curriculum Table -->
                    <a-table
                        :data-source="sortedCurriculums"
                        :pagination="{ pageSize: 20 }"
                        :row-key="record => record.id"
                        :loading="loadingTable"
                        size="small"
                        bordered
                        :scroll="{ x: 'max-content' }"
                    >
                        <!-- 1. ឆ្នាំសិក្សា -->
                        <a-table-column key="academic_year" :title="t('academic_year')"
                            :customCell="cellProps('academic_year_id')">
                            <template #default="{ record }">
                                <a-tag color="purple">{{ record.academic_year?.name || 'N/A' }}</a-tag>
                            </template>
                        </a-table-column>

                        <!-- 2. ជំនាន់ -->
                        <a-table-column key="generation" :title="t('generation')"
                            :customCell="cellProps('generation_id')">
                            <template #default="{ record }">
                                <a-tag color="orange">{{ record.generation?.generations || 'N/A' }}</a-tag>
                            </template>
                        </a-table-column>

                        <!-- 3. ឆ្នាំ -->
                        <a-table-column key="year_level" :title="t('year')" :width="'120px'"
                            :customCell="cellProps('year_level')">
                            <template #default="{ record }">
                                <a-space direction="vertical" :size="2">
                                    <a-tag color="blue">{{ t(`year_${record.year_level}`) }}</a-tag>
                                    <div v-if="filterForm.show_tuition_fees && record.tuition_fee_amount !== null">
                                        <Link :href="route('educational.structure.tuition-fees.index', { academic_year_id: record.academic_year_id, major_id: record.major_degree_level?.major?.id, year_level: record.year_level })">
                                            <a-tag color="green" class="cursor-pointer hover:opacity-80 m-0" style="font-size: 10px;">
                                                ${{ Number(record.tuition_fee_amount).toFixed(2) }}
                                            </a-tag>
                                        </Link>
                                    </div>
                                    <span v-else-if="filterForm.show_tuition_fees" class="text-gray-300 italic text-[10px]">គ្មានការកំណត់</span>
                                </a-space>
                            </template>
                        </a-table-column>

                        <!-- 4. ជំនាញ -->
                        <a-table-column key="major" :title="t('major')"
                            :customCell="cellProps('major_degree_level_id')">
                            <template #default="{ record }">
                                <div style="font-size:12px; font-weight:600;">
                                    {{ record.major_degree_level?.major?.name || record.name || 'N/A' }}
                                </div>
                            </template>
                        </a-table-column>

                        <!-- 5. កម្រិតជំនាញ -->
                        <a-table-column key="degree_level" :title="t('major_degree_level')"
                            :customCell="cellProps('major_degree_level_id')">
                            <template #default="{ record }">
                                <a-tag color="volcano">
                                    {{ record.major_degree_level?.degree_level?.name || 'N/A' }}
                                </a-tag>
                            </template>
                        </a-table-column>

                        <!-- 6. ឆមាស -->
                        <a-table-column key="semester" :title="t('semester')"
                            :customCell="cellProps('semester_id')">
                            <template #default="{ record }">
                                <a-tag color="cyan">{{ record.semester?.name || 'N/A' }}</a-tag>
                            </template>
                        </a-table-column>

                        <!-- 7. វេន -->
                        <a-table-column key="study_shift" :title="t('shift')"
                            :customCell="cellProps('shift_id')">
                            <template #default="{ record }">
                                <a-tag color="geekblue">{{ record.study_shift?.name || 'N/A' }}</a-tag>
                            </template>
                        </a-table-column>

                        <!-- 8. ក្រុម -->
                        <a-table-column key="group" :title="t('group')">
                            <template #default="{ record }">
                                <span>{{ record.group || 'N/A' }}</span>
                            </template>
                        </a-table-column>

                        <!-- 9. អតិបរមា -->
                        <a-table-column key="details" :title="t('max_students_label')">
                            <template #default="{ record }">
                                <div style="font-size: 11px;">
                                    <div>{{ t('max_students_label') }} <a-tag>{{ record.max_students || 'N/A' }}</a-tag></div>
                                </div>
                            </template>
                        </a-table-column>

                        <!-- Subjects column -->
                        <a-table-column v-if="filterForm.show_subjects" key="subjects" :title="t('subject')" :width="'38%'">
                            <template #default="{ record }">
                                <a-list size="small" :data-source="record.subjects || []" bordered>
                                    <template #renderItem="{ item }">
                                        <a-list-item style="padding: 4px 8px;">
                                            <div style="width: 100%;">
                                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                                    <span style="font-weight: 600;">{{ item.name }}</span>
                                                    <a-tag :color="item.pivot?.is_required ? 'blue' : 'default'" size="small" style="font-size: 10px; margin: 0;">
                                                        {{ item.pivot?.is_required ? t('required') : t('optional') }}
                                                    </a-tag>
                                                </div>
                                                
                                                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: #8c8c8c;">
                                                    <a-space :size="8">
                                                        <span><strong>CR:</strong> {{ item.pivot?.credit || 0 }}</span>
                                                        <a-divider type="vertical" />
                                                        <span><strong>Hrs:</strong> {{ item.pivot?.hours || 0 }}</span>
                                                        <a-divider type="vertical" />
                                                        <span><strong>Sess:</strong> {{ item.pivot?.sessions || 0 }}</span>
                                                    </a-space>
                                                    
                                                    <div v-if="item.pivot?.teacher" style="display: flex; align-items: center; gap: 4px;">
                                                        <UserOutlined style="font-size: 10px;" />
                                                        <span>{{ item.pivot.teacher.user_information?.first_name }}</span>
                                                    </div>
                                                </div>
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
                            </template>
                        </a-table-column>

                        <!-- Status -->
                        <a-table-column key="is_active" :title="t('status')" :width="'80px'">
                            <template #default="{ record }">
                                <a-switch :checked="record.is_active" @change="toggleCurriculumStatus(record)" />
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
                                                    <template #icon><EyeOutlined /></template> {{ t('view_details') }}
                                                </a-button>
                                            </Link>
                                            <Link :href="`/timetables?academic_years_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&major_degree_level_id=${record.major_degree_level_id}&shift_id=${record.shift_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">{{ t('analysis') }}</a-button>
                                            </Link>
                                            <Link :href="`/students?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semesters_id=${record.semester_id}&major_degree_level_id=${record.major_degree_level_id}&shifts_id=${record.shift_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">{{ t('student') }}</a-button>
                                            </Link>
                                            <Link :href="`/educational/attendance?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&shift_id=${record.shift_id}&major_degree_level_id=${record.major_degree_level_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">{{ t('attendance') }}</a-button>
                                            </Link>
                                            <Link :href="`/educational/scores?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&shift_id=${record.shift_id}&major_degree_level_id=${record.major_degree_level_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">{{ t('score') }}</a-button>
                                            </Link>

                                            <a-divider style="margin: 4px 0;" />

                                            <a-button type="text" size="small" block style="text-align: left;" @click="handleOpenAddSubject(null, record)">
                                                <template #icon><PlusOutlined /></template> {{ t('add_subject') }}
                                            </a-button>
                                            <a-button type="text" size="small" block style="text-align: left;" @click="openCloneModal(record)">
                                                <template #icon><CopyOutlined /></template> {{ t('clone') }}
                                            </a-button>
                                            <a-button type="text" size="small" block style="text-align: left; color:#1890ff;" @click="showCurriculumModal(record)">
                                                {{ t('edit') }}
                                            </a-button>
                                            <a-button type="text" danger size="small" block style="text-align: left;" @click="handleDeleteCurriculum(record)">
                                                {{ t('delete') }}
                                            </a-button>
                                        </div>
                                    </template>
                                    <a-button type="text" shape="circle" class="text-gray-500 hover:text-blue-500">
                                        <UnorderedListOutlined />
                                    </a-button>
                                </a-popover>
                            </template>
                        </a-table-column>
                    </a-table>
                </a-card>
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

        <AddSubjectsModal :subjects="subjects" :teachers="teachers" :timetable-entries="timetableEntries" />


        <CloneModal
            :academic-years="academicYears"
            :semesters="semesters"
            :study-shifts="studyShifts"
        />

        <BulkInsertModal
            :academic-years="academicYears"
            :semesters="semesters"
            :study-shifts="studyShifts"
            :major-degree-levels="majorDegreeLevels"
            :selected-major-id="selectedMajorId"
        />

        <!-- ── DRAWER: Subjects Pool ── -->
        <a-drawer
            :title="t('subject') + ' ' + (selectedMajorId ? `(${subjects.length})` : '')"
            placement="right"
            :width="350"
            v-model:open="subjectsDrawerVisible"
        >
            <div v-if="!selectedMajorId">
                <a-alert :message="t('please_select_major_first')" type="info" />
            </div>
            <div v-else-if="subjects.length === 0">
                <a-empty />
            </div>
            <div v-else>
                <a-list :data-source="subjects" :split="false" size="small">
                    <template #renderItem="{ item: sub }">
                        <a-list-item style="padding: 6px 0;">
                            <a-row style="width:100%" justify="space-between" align="middle">
                                <a-col>
                                    <div style="font-size:13px; font-weight:500;">{{ sub.name }}</div>
                                    <div style="font-size:11px; color:#999;">{{ sub.code }} · {{ sub.credit }} CR</div>
                                </a-col>
                                <a-col>
                                    <a-tooltip :title="t('add_this_subject')">
                                        <a-button type="text" size="small" @click="handleOpenAddSubject(sub)">
                                            <template #icon><PlusCircleOutlined /></template>
                                        </a-button>
                                    </a-tooltip>
                                </a-col>
                            </a-row>
                        </a-list-item>
                    </template>
                </a-list>
            </div>
        </a-drawer>

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            :title="t('activity_log_curriculums')"
            placement="right"
            :width="480"
            v-model:open="activityDrawer"
        >
            <a-empty v-if="!activities || activities.length === 0" :description="t('msg_no_activity_recorded')" />

            <a-timeline v-else>
                <a-timeline-item
                    v-for="act in activities"
                    :key="act.id"
                    :color="timelineColor(act.event)"
                >
                    <template #dot>
                        <component :is="eventIcon(act.event)" style="font-size: 14px;" />
                    </template>

                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <!-- Event badge -->
                            <a-tag :class="eventTagClass(act.event)" style="border-radius:4px; margin-bottom:4px; text-transform:capitalize;">
                                {{ act.event || 'action' }}
                            </a-tag>
                            <p style="margin:0; font-size:13px;">{{ act.description }}</p>
                            <p style="margin:2px 0 0; font-size:11px; color:#8c8c8c;">
                                by <strong>{{ act.causer_name }}</strong>
                            </p>

                            <!-- Changed properties -->
                            <div v-if="act.properties?.attributes || act.properties?.old" style="margin-top:6px;">
                                <a-descriptions size="small" bordered :column="1" style="font-size:11px;">
                                    <a-descriptions-item
                                        v-for="(val, key) in act.properties?.attributes"
                                        :key="key"
                                        :label="key"
                                    >
                                        <span style="color:#ff4d4f; text-decoration:line-through; margin-right:4px;">
                                            {{ act.properties?.old?.[key] ?? '—' }}
                                        </span>
                                        <span style="color:#52c41a;">{{ val }}</span>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                        </div>
                        <span style="font-size:11px; color:#8c8c8c; white-space:nowrap; margin-left:8px;">{{ act.created_at }}</span>
                    </div>
                </a-timeline-item>
            </a-timeline>
        </a-drawer>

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
                                <a-tag v-if="isTeacherInTimetableForSub(editPivotModal.subject?.id, t.id)" color="blue" size="small" style="font-size: 10px;">Scheduled</a-tag>
                            </div>
                        </a-select-option>

                    </a-select>
                </a-form-item>
                <a-form-item>
                    <a-checkbox v-model:checked="editPivotModal.form.is_required">
                        {{ t('required_subject') }}
                    </a-checkbox>
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
const { t } = useI18n()
import { Link } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import dayjs from 'dayjs'

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Programs from '@/Pages/Educational/components/programs.vue'

import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
import BtnEdit   from '@/Pages/components/buttons/BtnEdit.vue'

import CurriculumFormModal from './partials/CurriculumFormModal.vue'
import AddSubjectsModal    from './partials/AddSubjectsModal.vue'
import CloneModal          from './partials/CloneModal.vue'
import BulkInsertModal     from './partials/BulkInsertModal.vue'
import BatchEnrollment     from './BatchEnrollment.vue'

import {
    PlusOutlined, SearchOutlined, ApartmentOutlined, BookOutlined,
    PlusCircleOutlined, CloseCircleOutlined, UnorderedListOutlined,
    CopyOutlined, AppstoreAddOutlined, DownOutlined,
    FilePdfOutlined, FileExcelOutlined, EyeOutlined, PrinterOutlined,
    PieChartOutlined, FileZipOutlined,
    HistoryOutlined, EditOutlined, DeleteOutlined, RollbackOutlined, SwapOutlined,
    TeamOutlined,
} from '@ant-design/icons-vue'

const subjectsDrawerVisible = ref(false)
const batchEnrollmentVisible = ref(false)

const exportToZIP = () => {
    const params = new URLSearchParams({
        ...filterForm,
        major_id: props.selectedMajorId || '',
    }).toString()
    window.location.href = route('educational.curriculums.zip') + '?' + params
}

const exportToPDF = (type = 'current') => {
    const params = new URLSearchParams({
        ...filterForm,
        major_id: props.selectedMajorId || '',
        report_type: type,
    }).toString()
    window.open(route('educational.curriculums.pdf') + '?' + params, '_blank')
}

const exportToExcel = () => {
    const params = new URLSearchParams({
        ...filterForm,
        major_id: props.selectedMajorId || '',
    }).toString()
    window.location.href = route('educational.curriculums.excel') + '?' + params
}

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
    openBulkModal,
} from './composables/useCurriculum.js'

// ─── Props from Inertia ───────────────────────────────────────
const props = defineProps({
    curriculums:       { type: Array,  default: () => [] },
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
})


// Share props with composable (needed for route calls inside composable)
setProps(props)

// Initialise filter form from URL query params
onMounted(() => initFilters(props.filters, props.selectedMajorId, props.academicYears))

// ─── Sidebar search ───────────────────────────────────────────
const filteredMajors = computed(() => {
    const q = majorSearch.value.trim().toLowerCase()
    return q ? props.majors.filter(m => m.name.toLowerCase().includes(q)) : props.majors
})

const selectedMajor = computed(() => props.majors.find(m => m.id === props.selectedMajorId))

const activityDrawer  = ref(false)

// ── Activity Log helpers ───────────────────────────────────
const timelineColor = (event) => {
    const map = { created: 'green', updated: 'blue', deleted: 'red', restored: 'orange' }
    return map[event] ?? 'gray'
}

const eventIcon = (event) => {
    const map = {
        created:  PlusCircleOutlined,
        updated:  EditOutlined,
        deleted:  DeleteOutlined,
        restored: RollbackOutlined,
    }
    return map[event] ?? SwapOutlined
}

const eventTagClass = (event) => {
    const map = {
        created:  'activity-tag-created',
        updated:  'activity-tag-updated',
        deleted:  'activity-tag-deleted',
        restored: 'activity-tag-restored',
    }
    return map[event] ?? 'activity-tag-default'
}

// ─── Grouped table: sort + rowSpan ────────────────────────────
// The outer → inner hierarchy for cell merging
const GROUP_KEYS = ['academic_year_id', 'generation_id', 'year_level', 'major_degree_level_id', 'semester_id', 'shift_id']

// Sort curricula by the group keys so equal values are adjacent
const sortedCurriculums = computed(() => {
    return [...props.curriculums].sort((a, b) => {
        for (const k of GROUP_KEYS) {
            const av = a[k] ?? 0
            const bv = b[k] ?? 0
            if (av !== bv) return av > bv ? 1 : -1
        }
        return 0
    })
})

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
    const cur = props.curriculums.find(c => c.id === editPivotModal.curriculumId);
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


<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-restored { background: #fff7e6; color: #fa8c16; border-color: #ffd591; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }
</style>

<template>
    <AuthenticatedLayout :header-title="headerTitle">
        <Programs />

        <a-row :gutter="[24, 24]">
            <!-- ─── Sidebar: Major Selection ─────────────────────────── -->
            <a-col :xs="24" :lg="7" :xl="6">
                <a-flex vertical>
                    <!-- <a-card-meta title="ជំនាញសិក្សា">
                        <template #description>
                            <span>ជ្រើសរើសដើម្បីរៀបចំ</span>
                        </template>
                    </a-card-meta> -->

                    <a-input v-model:value="majorSearch" placeholder="ស្វែងរកជំនាញ..." size="large" class="my-2">
                        <template #prefix><SearchOutlined /></template>
                    </a-input>

                    <!-- "Show All" button -->
                    <a-card
                        :hoverable="true"
                        :style="{ border: !selectedMajorId ? '1px solid #4dc2ca' : '1px solid #f0f0f0' }"
                        @click="selectMajor(null)"
                    >
                        <a-card-meta>
                            <template #avatar><UnorderedListOutlined style="font-size:20px; color:#4dc2ca" /></template>
                            <template #title>ទាំអស់ — បង័កអក់កម្មវិធឲសិក្សា​ទាំអស់</template>
                            <template #description>
                                <a-badge :count="curriculums.length" :overflow-count="999"
                                    :number-style="{ backgroundColor: '#4dc2ca' }" />
                                <span style="margin-left:6px;">ប្លុកសរុប</span>
                            </template>
                        </a-card-meta>
                    </a-card>

                    <a-list :data-source="filteredMajors" :split="false">
                        <template #renderItem="{ item: major }">
                            <a-list-item @click="selectMajor(major.id)">
                                <a-card
                                    :hoverable="true"
                                    style="width:100%; cursor:pointer;"
                                    :style="{ border: selectedMajorId === major.id ? '1px solid #4dc2ca' : '1px solid #f0f0f0' }"
                                >
                                    <a-card-meta>
                                        <template #avatar><ApartmentOutlined class="ant-avatar ant-avatar-circle" /></template>
                                        <template #title>{{ major.name }}</template>
                                        <template #description>{{ major.department?.name || 'Academic Dept' }}</template>
                                    </a-card-meta>
                                </a-card>
                            </a-list-item>
                        </template>
                    </a-list>

                    <!-- Subjects pool for this major -->
                    <a-card v-if="subjects.length > 0" class="mt-3">
                        <a-card-meta>
                            <template #title>
                                <a-space>
                                    <a-badge status="processing" color="green" />
                                    <a-typography-title :level="5">មុខវិជ្ជា ({{ subjects.length }})</a-typography-title>
                                </a-space>
                            </template>
                        </a-card-meta>
                        <a-list :data-source="subjects" :split="false" size="small">
                            <template #renderItem="{ item: sub }">
                                <a-list-item style="padding: 6px 0;">
                                    <a-row style="width:100%" justify="space-between" align="middle">
                                        <a-col>
                                            <div style="font-size:13px; font-weight:500;">{{ sub.name }}</div>
                                            <div style="font-size:11px; color:#999;">{{ sub.code }} · {{ sub.credit }} CR</div>
                                        </a-col>
                                        <a-col>
                                            <a-tooltip title="បន្ថែមមុខវិជ្ជានេះ">
                                                <a-button type="text" size="small" @click="handleOpenAddSubject(sub)">
                                                    <template #icon><PlusCircleOutlined /></template>
                                                </a-button>
                                            </a-tooltip>
                                        </a-col>
                                    </a-row>
                                </a-list-item>
                            </template>
                        </a-list>
                    </a-card>
                </a-flex>
            </a-col>

            <!-- ── Main Content ─────────────────────────────────────── -->
            <a-col :xs="24" :lg="17" :xl="18">
                <a-card>
                    <!-- Page Header -->
                    <a-page-header
                        title="កម្មវិធីសិក្សាសម្រាប់:"
                        style="padding: 0 0 16px 0;"
                    >
                        <template #subTitle>
                            <span v-if="selectedMajor">{{ selectedMajor.name }}</span>
                            <a-tag v-else color="cyan">ទាំអស់ ({{ curriculums.length }} ប្លុក)</a-tag>
                        </template>
                        <template #extra>
                            <a-space>
                                <a-dropdown>
                                    <template #overlay>
                                        <a-menu>
                                            <a-menu-item key="pdf_current" @click="exportToPDF('current')">
                                                <FilePdfOutlined /> របាយការណ៍បច្ចុប្បន្ន (PDF)
                                            </a-menu-item>
                                            <a-menu-item key="pdf_major" @click="exportToPDF('major')">
                                                <FilePdfOutlined /> តាមជំនាញ (PDF)
                                            </a-menu-item>
                                            <a-menu-item key="pdf_year" @click="exportToPDF('year')">
                                                <FilePdfOutlined /> តាមឆ្នាំសិក្សា (PDF)
                                            </a-menu-item>
                                            <a-menu-item key="pdf_analytics" @click="exportToPDF('analytics')">
                                                <PieChartOutlined /> ស្ថិតិ និងការវិភាគ (PDF)
                                            </a-menu-item>
                                            <a-menu-item key="zip_years" @click="exportToZIP">
                                                <FileZipOutlined /> ចងក្រងជា ZIP តាមឆ្នាំ (តម្រូវការ Zip Ext)
                                            </a-menu-item>
                                            <a-menu-item key="pdf_all_years" @click="exportToPDF('year')">
                                                <FilePdfOutlined /> ឆ្នាំសិក្សាទាំងអស់ (PDF តែមួយ)
                                            </a-menu-item>
                                            <a-divider />
                                            <a-menu-item key="excel_current" @click="exportToExcel">
                                                <FileExcelOutlined /> បញ្ជីសរុប (Excel)
                                            </a-menu-item>
                                        </a-menu>
                                    </template>
                                    <a-button>
                                        <template #icon><PrinterOutlined /></template> របាយការណ៍ <DownOutlined />
                                    </a-button>
                                </a-dropdown>

                                <a-button @click="openBulkModal" :disabled="!selectedMajorId">
                                    <template #icon><AppstoreAddOutlined /></template> Bulk Insert
                                </a-button>
                                <a-button type="primary" @click="showCurriculumModal()" :disabled="!selectedMajorId">
                                    <template #icon><PlusOutlined /></template> បន្ថែមប្លុក
                                </a-button>

                                <!-- Activity Log button -->
                                <a-tooltip title="Activity Log">
                                    <a-button type="default" @click="activityDrawer = true">
                                        <template #icon><HistoryOutlined /></template>
                                        Activity
                                    </a-button>
                                </a-tooltip>
                            </a-space>
                        </template>
                    </a-page-header>

                    <!-- Filters -->
                    <a-form layout="vertical">
                        <a-row :gutter="[12, 0]">
                            <a-col :xs="24" :sm="12" :md="8" :lg="6">
                                <a-form-item label="កម្រិតជំនាញ">
                                    <a-select v-model:value="filterForm.major_degree_level_id" placeholder="ជ្រើរសើស" allow-clear @change="applyFilters" style="width:100%">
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
                            <a-col :xs="24" :sm="12" :md="6" :lg="4">
                                <a-form-item label="ឆ្នាំសិក្សា">
                                    <a-select v-model:value="filterForm.academic_year_id" placeholder="ជ្រើរសើស" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }} -{{ ay.generations }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>

                            <a-col :xs="24" :sm="12" :md="6" :lg="2">
                                <a-form-item label="ឆមាស">
                                    <a-select v-model:value="filterForm.semester_id" placeholder="ជ្រើរសើស" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">{{ sem.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>

                            <a-col :xs="24" :sm="12" :md="6" :lg="2">
                                <a-form-item label="ជំនាន់">
                                    <a-select v-model:value="filterForm.generation_id" placeholder="ជ្រើរសើស" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.generations }}</a-select-option>
                                    </a-select>
                                </a-form-item>

                            </a-col>
                       
                            <a-col :xs="24" :sm="12" :md="6" :lg="3">
                                <a-form-item label="វេនសិក្សា">
                                    <a-select v-model:value="filterForm.shift_id" placeholder="ជ្រើរសើស" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option v-for="sh in studyShifts" :key="sh.id" :value="sh.id">{{ sh.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="4" :lg="2">
                                <a-form-item label="ឆ្នាំ">
                                    <a-select v-model:value="filterForm.year_level" placeholder="ឆ្នាំ" allow-clear @change="applyFilters" style="width:100%">
                                        <a-select-option :value="1">ឆ្នាំ១</a-select-option>
                                        <a-select-option :value="2">ឆ្នាំ២</a-select-option>
                                        <a-select-option :value="3">ឆ្នាំ៣</a-select-option>
                                        <a-select-option :value="4">ឆ្នាំ៤</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="4" :lg="2">
                                <a-form-item label=" ">
                                    <a-button @click="resetFilters">
                                        <template #icon><CloseCircleOutlined /></template> Reset
                                    </a-button>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="6" :lg="3">
                                <a-form-item label="បង្ហាញមុខវិជ្ជា">
                                    <a-switch v-model:checked="showSubjects" checked-children="បង្ហាញ" un-checked-children="លាក់" />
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
                    >
                        <!-- 1. ឆ្នាំសិក្សា -->
                        <a-table-column key="academic_year" title="ឆ្នាំសិក្សា"
                            :customCell="cellProps('academic_year_id')">
                            <template #default="{ record }">
                                <a-tag color="purple">{{ record.academic_year?.name || 'N/A' }}</a-tag>
                            </template>
                        </a-table-column>

                        <!-- 1b. ជំនាន់ -->
                        <a-table-column key="generation" title="ជំនាន់"
                            :customCell="cellProps('generation_id')">
                            <template #default="{ record }">
                                <a-tag color="orange">{{ record.generation?.generations || 'N/A' }}</a-tag>
                            </template>
                        </a-table-column>

                        <!-- 2. ឆមាស -->
                        <a-table-column key="semester" title="ឆមាស"
                            :customCell="cellProps('semester_id')">
                            <template #default="{ record }">
                                <a-tag color="cyan">{{ record.semester?.name || 'N/A' }}</a-tag>
                            </template>
                        </a-table-column>

                        <!-- 3. ឆ្នាំ -->
                        <a-table-column key="year_level" title="ឆ្នាំ" :width="'70px'"
                            :customCell="cellProps('year_level')">
                            <template #default="{ record }">
                                <a-tag color="blue">ឆ្នាំ{{ record.year_level }}</a-tag>
                            </template>
                        </a-table-column>

                        <!-- 4. ជំនាញ -->
                        <a-table-column key="major" title="ជំនាញ"
                            :customCell="cellProps('major_degree_level_id')">
                            <template #default="{ record }">

                                <pre></pre>
                                <div style="font-size:12px; font-weight:600;">
                                    {{ record.major_degree_level?.major?.name || record.name || 'N/A' }}
                                </div>
                            </template>
                        </a-table-column>

                        <!-- 4b. កម្រិតជំនាញ -->
                        <a-table-column key="degree_level" title="កម្រិតជំនាញ"
                            :customCell="cellProps('major_degree_level_id')">
                            <template #default="{ record }">
                                <a-tag color="volcano">
                                    {{ record.major_degree_level?.degree_level?.name || 'N/A' }}
                                </a-tag>
                            </template>
                        </a-table-column>


                        <!-- 5. វេន -->
                        <a-table-column key="study_shift" title="វេន"
                            :customCell="cellProps('shift_id')">
                            <template #default="{ record }">
                                <a-tag color="geekblue">{{ record.study_shift?.name || 'N/A' }}</a-tag>
                            </template>
                        </a-table-column>

                        <!-- 6. ក្រុម -->
                        <a-table-column key="group" title="ក្រុម">
                            <template #default="{ record }">
                                <span>{{ record.group || 'N/A' }}</span>
                            </template>
                        </a-table-column>

                        <!-- 7. អតិបរមា និង តម្លៃ -->
                        <a-table-column key="details" title="អតិបរមា / តម្លៃ">
                            <template #default="{ record }">
                                <div style="font-size: 11px;">
                                    <div>អតិបរមា: <a-tag>{{ record.max_students || 'N/A' }}</a-tag></div>
                                    <div style="margin-top: 4px;">តម្លៃ: <a-tag color="gold">{{ record.price ? '$' + record.price : 'N/A' }}</a-tag></div>
                                </div>
                            </template>
                        </a-table-column>

                        <!-- Subjects column -->
                        <a-table-column v-if="showSubjects" key="subjects" title="មុខវិជ្ជា" :width="'38%'">
                            <template #default="{ record }">
                                <a-list size="small" :data-source="record.subjects || []" bordered>
                                    <template #renderItem="{ item }">
                                        <a-list-item>
                                            <a-row style="width:100%" justify="space-between" align="middle">
                                                <a-col>
                                                    <span>{{ item.name }}</span>
                                                    <a-typography-text type="secondary" style="margin-left:4px; font-size:11px">
                                                        ({{ item.pivot?.is_required ? 'Required' : 'Optional' }})
                                                    </a-typography-text>
                                                </a-col>
                                                <a-col>
                                                    <a-button type="text" danger size="small" @click="handleRemoveSubject(record, item)">
                                                        ✕
                                                    </a-button>
                                                </a-col>
                                            </a-row>
                                        </a-list-item>
                                    </template>
                                </a-list>
                            </template>
                        </a-table-column>

                        <!-- Status -->
                        <a-table-column key="is_active" title="ស្ថានភាព" :width="'80px'">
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
                                                    <template #icon><EyeOutlined /></template> មើលលម្អិត
                                                </a-button>
                                            </Link>
                                            <Link :href="`/timetables?academic_years_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&major_degree_level_id=${record.major_degree_level_id}&shift_id=${record.shift_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">ការវិភាគ</a-button>
                                            </Link>
                                            <Link :href="`/students?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semesters_id=${record.semester_id}&major_degree_level_id=${record.major_degree_level_id}&shifts_id=${record.shift_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">សិស្ស</a-button>
                                            </Link>
                                            <Link :href="`/educational/attendance?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&shift_id=${record.shift_id}&major_degree_level_id=${record.major_degree_level_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">អវត្តមាន</a-button>
                                            </Link>
                                            <Link :href="`/educational/scores?academic_year_id=${record.academic_year_id}&generation_id=${record.generation_id}&semester_id=${record.semester_id}&shift_id=${record.shift_id}&major_degree_level_id=${record.major_degree_level_id}&year_level=${record.year_level}`">
                                                <a-button type="text" size="small" block style="text-align: left;">ពិន្ទុ</a-button>
                                            </Link>

                                            <a-divider style="margin: 4px 0;" />

                                            <a-button type="text" size="small" block style="text-align: left;" @click="handleOpenAddSubject(null, record)">
                                                <template #icon><PlusOutlined /></template> បន្ថែមមុខវិជ្ជា
                                            </a-button>
                                            <a-button type="text" size="small" block style="text-align: left;" @click="openCloneModal(record)">
                                                <template #icon><CopyOutlined /></template> ចម្លង (Clone)
                                            </a-button>
                                            <a-button type="text" size="small" block style="text-align: left; color:#1890ff;" @click="showCurriculumModal(record)">
                                                កែប្រែ
                                            </a-button>
                                            <a-button type="text" danger size="small" block style="text-align: left;" @click="handleDeleteCurriculum(record)">
                                                លុបចោល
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

        <AddSubjectsModal :subjects="subjects" />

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

        <!-- ── DRAWER: Activity Log ── -->
        <a-drawer
            title="Activity Log — Curriculums"
            placement="right"
            :width="480"
            v-model:open="activityDrawer"
        >
            <a-empty v-if="!activities || activities.length === 0" description="No activity recorded yet." />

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
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
const showSubjects = ref(true)
import { Link } from '@inertiajs/vue3'
import { message } from 'ant-design-vue'
import dayjs from 'dayjs'

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import Programs from '@/Pages/Educational/components/programs.vue'

import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
import BtnEdit   from '@/Pages/components/buttons/BtnEdit.vue'

import CurriculumFormModal from './partials/CurriculumFormModal.vue'
import AddSubjectsModal    from './partials/AddSubjectsModal.vue'
import CloneModal          from './partials/CloneModal.vue'
import BulkInsertModal     from './partials/BulkInsertModal.vue'

import {
    PlusOutlined, SearchOutlined, ApartmentOutlined,
    PlusCircleOutlined, CloseCircleOutlined, UnorderedListOutlined,
    CopyOutlined, AppstoreAddOutlined, DownOutlined,
    FilePdfOutlined, FileExcelOutlined, EyeOutlined, PrinterOutlined,
    PieChartOutlined, FileZipOutlined,
    HistoryOutlined, EditOutlined, DeleteOutlined, RollbackOutlined, SwapOutlined,
} from '@ant-design/icons-vue'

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
// The 5 nesting keys in order: outer → inner
const GROUP_KEYS = ['academic_year_id', 'generation_id', 'semester_id', 'year_level', 'major_degree_level_id', 'shift_id']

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
</script>

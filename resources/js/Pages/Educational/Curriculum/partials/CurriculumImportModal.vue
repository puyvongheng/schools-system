<script setup>
import { ref, watch, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { useI18n } from 'vue-i18n'
import { InboxOutlined, DeleteOutlined, CloudUploadOutlined, TableOutlined, DownloadOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    open: Boolean,
    academicYears: { type: Array, default: () => [] },
    majorDegreeLevels: { type: Array, default: () => [] },
    semesters: { type: Array, default: () => [] },
    studyShifts: { type: Array, default: () => [] },
    subjects: { type: Array, default: () => [] },
    teachers: { type: Array, default: () => [] },
    faculties: { type: Array, default: () => [] },
})

const emit = defineEmits(['update:open', 'success'])
const { t } = useI18n()

const loading = ref(false)
const finalLoading = ref(false)
const checking = ref(false)
const fileList = ref([])
const previewData = ref({ curriculums: [], subjects: [] })
const showPreview = ref(false)
const hasImported = ref(false)
const activeTab = ref('curriculums')

const selectedCurriculumKeys = ref([])
const selectedSubjectKeys = ref([])

const curriculumSelection = computed(() => ({
    selectedRowKeys: selectedCurriculumKeys.value,
    onChange: (keys) => {
        selectedCurriculumKeys.value = keys
    }
}))

const subjectSelection = computed(() => ({
    selectedRowKeys: selectedSubjectKeys.value,
    onChange: (keys) => {
        selectedSubjectKeys.value = keys
    }
}))

const cleanString = (str) => {
    if (str === null || str === undefined) return ''
    return String(str).replace(/[\s\u200B\u200C\u200D\uFEFF]+/g, '').toLowerCase()
}

const bulkCurriculumFields = ref({
    academic_year_id: null,
    major_degree_level_id: null,
    semester_id: null,
    shift_id: null,
    year_level: null,
})

const bulkSubjectFields = ref({
    subject_id: null,
    teacher_id: null,
})

watch(() => props.open, (val) => {
    if (!val) {
        fileList.value = []
        previewData.value = { curriculums: [], subjects: [] }
        showPreview.value = false
        hasImported.value = false
        selectedCurriculumKeys.value = []
        selectedSubjectKeys.value = []
        activeTab.value = 'curriculums'
        bulkCurriculumFields.value = {
            academic_year_id: null,
            major_degree_level_id: null,
            semester_id: null,
            shift_id: null,
            year_level: null,
        }
        bulkSubjectFields.value = {
            subject_id: null,
            teacher_id: null,
        }
    }
})

const modalWidth = computed(() => (showPreview.value && (previewData.value.curriculums.length > 0 || previewData.value.subjects.length > 0)) ? '95%' : '600px')

const handleCancel = () => {
    emit('update:open', false)
}

const beforeUpload = (file) => {
    const isExcel = file.type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' || file.type === 'application/vnd.ms-excel'
    if (!isExcel) {
        message.error('You can only upload Excel files!')
    }
    const isLt10M = file.size / 1024 / 1024 < 10
    if (!isLt10M) {
        message.error('File must be smaller than 10MB!')
    }
    return false // Prevent automatic upload
}

const handleChange = (info) => {
    let resFileList = [...info.fileList]
    resFileList = resFileList.slice(-1)
    fileList.value = resFileList
}

const handleRemove = () => {
    fileList.value = []
}

// 1. Get Preview data from Excel
const handlePreview = async () => {
    if (fileList.value.length === 0) {
        message.warning('Please select a file first.')
        return
    }

    const formData = new FormData()
    formData.append('file', fileList.value[0].originFileObj)

    loading.value = true
    try {
        const res = await axios.post('/educational/curriculums/import-preview', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        })

        if (res.data.success) {
            previewData.value = normalizePreviewData(res.data.data)
            showPreview.value = true
            hasImported.value = false
            message.success(`Parsed ${previewData.value.curriculums.length} curriculum blocks and ${previewData.value.subjects.length} subjects! ✅`)
        } else {
            message.error(res.data.message || 'Failed to read Excel file.')
        }
    } catch (error) {
        console.error(error)
        message.error(error.response?.data?.message || 'An error occurred during file preview.')
    } finally {
        loading.value = false
    }
}

// Helper to normalize and align excel values with database dropdown options
const normalizePreviewData = (data) => {
    const ays = props.academicYears || []
    const mdls = props.majorDegreeLevels || []
    const sems = props.semesters || []
    const shifts = props.studyShifts || []
    const subjs = props.subjects || []
    const tchs = props.teachers || []

    const curriculums = (data.curriculums || []).map((row, index) => {
        row.temp_id = row.temp_id || `cur_${index}_${Math.random().toString(36).substr(2, 9)}`
        
        // Resolve Academic Year
        if (row.academic_year_id === undefined || row.academic_year_id === null) {
            const match = ays.find(y => cleanString(y.name) === cleanString(row.academic_year_name))
            row.academic_year_id = match ? match.id : null
        }

        // Resolve Major Degree Level
        if (row.major_degree_level_id === undefined || row.major_degree_level_id === null) {
            const match = mdls.find(m => cleanString(m.major?.name) === cleanString(row.major_name) && (!row.degree_level_name || cleanString(m.degree_level?.name) === cleanString(row.degree_level_name)))
            row.major_degree_level_id = match ? match.id : null
        }

        // Resolve Semester
        if (row.semester_id === undefined || row.semester_id === null) {
            const match = sems.find(s => cleanString(s.name) === cleanString(row.semester_name))
            row.semester_id = match ? match.id : null
        }

        // Resolve Shift
        if (row.shift_id === undefined || row.shift_id === null) {
            const match = shifts.find(s => cleanString(s.name) === cleanString(row.shift_name))
            row.shift_id = match ? match.id : null
        }

        // Resolve Generation
        if (row.generation_id === undefined || row.generation_id === null) {
            const match = ays.find(y => cleanString(y.name) === cleanString(row.generation_name) || cleanString(y.generations) === cleanString(row.generation_name))
            row.generation_id = match ? match.id : null
        }
        if (!row.generation_id && row.academic_year_id) {
            row.generation_id = row.academic_year_id
        }

        row.year_level = row.year_level ? parseInt(row.year_level) : 1
        row.max_students = row.max_students ? parseInt(row.max_students) : 50

        return row
    })

    const subjects = (data.subjects || []).map((row, index) => {
        row.temp_id = row.temp_id || `sub_${index}_${Math.random().toString(36).substr(2, 9)}`

        // Match curriculum temp_id
        if (!row.curriculum_temp_id && row.class_name) {
            const match = curriculums.find(c => cleanString(c.name) === cleanString(row.class_name))
            if (match) {
                row.curriculum_temp_id = match.temp_id
                row.curriculum_id = match.id
            }
        }

        // Resolve Subject
        if (!row.subject_id) {
            let match = null
            if (row.subject_code) {
                match = subjs.find(s => cleanString(s.code) === cleanString(row.subject_code))
            }
            if (!match && row.subject_name) {
                match = subjs.find(s => cleanString(s.name) === cleanString(row.subject_name))
            }
            row.subject_id = match ? match.id : null
        }

        // Resolve Teacher
        if (!row.teacher_id && row.teacher_code) {
            const match = tchs.find(t => cleanString(t.code) === cleanString(row.teacher_code))
            row.teacher_id = match ? match.id : null
        }

        row.credit = row.credit ? parseInt(row.credit) : 3
        row.hours = row.hours ? parseInt(row.hours) : 0
        row.sessions = row.sessions ? parseInt(row.sessions) : 0

        return row
    })

    return { curriculums, subjects }
}

// 2. Perform DB validation check on edited values
const handleCheckData = async () => {
    if (previewData.value.curriculums.length === 0 && previewData.value.subjects.length === 0) return
    
    checking.value = true
    try {
        const res = await axios.post('/educational/curriculums/import-check', {
            curriculums: previewData.value.curriculums,
            subjects: previewData.value.subjects
        })
        if (res.data.success) {
            previewData.value = normalizePreviewData(res.data.data)
            message.success('បានផ្ទៀងផ្ទាត់ និងធ្វើបច្ចុប្បន្នភាពស្ថានភាពទិន្នន័យរួចរាល់! 🔄')
        }
    } catch (error) {
        console.error(error)
        message.error('មានបញ្ហាក្នុងការផ្ទៀងផ្ទាត់ទិន្នន័យ។')
    } finally {
        checking.value = false
    }
}

// 3. Final Submit edited rows to DB
const handleFinalImport = async () => {
    if (previewData.value.curriculums.length === 0 && previewData.value.subjects.length === 0) {
        message.warning('No records to import.')
        return
    }

    finalLoading.value = true
    try {
        const res = await axios.post('/educational/curriculums/import-final', {
            curriculums: previewData.value.curriculums,
            subjects: previewData.value.subjects
        })

        if (res.data.success) {
            message.success(res.data.message || 'នាំចូលកម្មវិធីសិក្សារួចរាល់! 🎉')
            emit('success')
            emit('update:open', false)
        } else {
            message.error(res.data.message || 'Failed to save imported curriculums.')
        }
    } catch (error) {
        console.error(error)
        message.error(error.response?.data?.message || 'An error occurred during final import.')
    } finally {
        finalLoading.value = false
    }
}

const removeCurriculumRow = (index) => {
    previewData.value.curriculums.splice(index, 1)
}

const removeSubjectRow = (index) => {
    previewData.value.subjects.splice(index, 1)
}

const addNewCurriculumRow = () => {
    const newRow = {
        temp_id: `cur_new_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`,
        name: '',
        academic_year_id: null,
        major_degree_level_id: null,
        semester_id: null,
        shift_id: null,
        year_level: 1,
        generation_id: null,
        max_students: 50,
        is_active: true,
        status: 'កម្មវិធីសិក្សាថ្មី (បន្ថែមដោយដៃ)',
        status_color: 'success',
        status_code: 'new'
    }
    previewData.value.curriculums.unshift(newRow)
    message.success('បានបន្ថែមជួរដេកកម្មវិធីសិក្សាថ្មី! 📝')
}

const addNewSubjectRow = () => {
    const newRow = {
        temp_id: `sub_new_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`,
        curriculum_temp_id: null,
        curriculum_id: null,
        subject_id: null,
        credit: 3,
        teacher_id: null,
        hours: 0,
        sessions: 0,
        status: 'មុខវិជ្ជាថ្មី (បន្ថែមដោយដៃ)',
        status_color: 'success',
        status_code: 'new'
    }
    previewData.value.subjects.unshift(newRow)
    message.success('បានបន្ថែមជួរដេកមុខវិជ្ជាថ្មី! 📝')
}

const applyCurriculumBulkEdit = () => {
    if (selectedCurriculumKeys.value.length === 0) {
        message.warning('សូមជ្រើសរើសជួរដេកជាមុនសិន។')
        return
    }

    const targets = previewData.value.curriculums.filter(row => selectedCurriculumKeys.value.includes(row.temp_id))
    const hasValues = Object.values(bulkCurriculumFields.value).some(val => val !== null && val !== '')
    if (!hasValues) {
        message.warning('សូមជ្រើសរើសវាលណាមួយដើម្បីកែសម្រួល។')
        return
    }

    targets.forEach(row => {
        if (bulkCurriculumFields.value.academic_year_id) {
            row.academic_year_id = bulkCurriculumFields.value.academic_year_id
            const matched = props.academicYears.find(y => y.id === row.academic_year_id)
            if (matched) row.academic_year_name = matched.name
        }
        if (bulkCurriculumFields.value.major_degree_level_id) {
            row.major_degree_level_id = bulkCurriculumFields.value.major_degree_level_id
            const matched = props.majorDegreeLevels.find(m => m.id === row.major_degree_level_id)
            if (matched) {
                row.major_name = matched.major?.name
                row.degree_level_name = matched.degree_level?.name
            }
        }
        if (bulkCurriculumFields.value.semester_id) {
            row.semester_id = bulkCurriculumFields.value.semester_id
            const matched = props.semesters.find(s => s.id === row.semester_id)
            if (matched) row.semester_name = matched.name
        }
        if (bulkCurriculumFields.value.shift_id) {
            row.shift_id = bulkCurriculumFields.value.shift_id
            const matched = props.studyShifts.find(s => s.id === row.shift_id)
            if (matched) row.shift_name = matched.name
        }
        if (bulkCurriculumFields.value.year_level !== null && bulkCurriculumFields.value.year_level !== '') {
            row.year_level = parseInt(bulkCurriculumFields.value.year_level)
        }
    })

    bulkCurriculumFields.value = {
        academic_year_id: null,
        major_degree_level_id: null,
        semester_id: null,
        shift_id: null,
        year_level: null,
    }
    selectedCurriculumKeys.value = []
    message.success(`បានកែសម្រួលកម្មវិធីសិក្សាចំនួន ${targets.length} ជោគជ័យ! ✨`)
}

const applySubjectBulkEdit = () => {
    if (selectedSubjectKeys.value.length === 0) {
        message.warning('សូមជ្រើសរើសជួរដេកជាមុនសិន។')
        return
    }

    const targets = previewData.value.subjects.filter(row => selectedSubjectKeys.value.includes(row.temp_id))
    const hasValues = Object.values(bulkSubjectFields.value).some(val => val !== null && val !== '')
    if (!hasValues) {
        message.warning('សូមជ្រើសរើសវាលណាមួយដើម្បីកែសម្រួល។')
        return
    }

    targets.forEach(row => {
        if (bulkSubjectFields.value.subject_id) {
            row.subject_id = bulkSubjectFields.value.subject_id
            const matched = props.subjects.find(s => s.id === row.subject_id)
            if (matched) {
                row.subject_name = matched.name
                row.subject_code = matched.code
            }
        }
        if (bulkSubjectFields.value.teacher_id) {
            row.teacher_id = bulkSubjectFields.value.teacher_id
            const matched = props.teachers.find(t => t.id === row.teacher_id)
            if (matched && matched.user_information) {
                row.teacher_name = matched.user_information.first_name + ' ' + matched.user_information.last_name
                row.teacher_code = matched.code
            }
        }
    })

    bulkSubjectFields.value = {
        subject_id: null,
        teacher_id: null,
    }
    selectedSubjectKeys.value = []
    message.success(`បានកែសម្រួលមុខវិជ្ជាចំនួន ${targets.length} ជោគជ័យ! ✨`)
}

// Columns configurations
const curriculumColumns = computed(() => {
    const list = [
        { title: 'ឈ្មោះថ្នាក់/កម្មវិធីសិក្សា', key: 'name', width: 220 },
        { title: 'ឆ្នាំសិក្សា', key: 'academic_year_id', width: 180 },
        { title: 'ជំនាញ & កម្រិតសិក្សា', key: 'major_degree_level_id', width: 280 },
        { title: 'ឆមាស', key: 'semester_id', width: 140 },
        { title: 'វេនសិក្សា', key: 'shift_id', width: 140 },
        { title: 'ឆ្នាំសិក្សាទី', key: 'year_level', width: 100 },
        { title: 'ជំនាន់ទី', key: 'generation_id', width: 140 },
        { title: 'សិស្សអតិបរមា', key: 'max_students', width: 120 },
        { title: 'ស្ថានភាព', key: 'status', width: 180 }
    ]
    if (hasImported.value) {
        list.push({ title: 'លទ្ធផលនាំចូល', key: 'import_status', width: 180 })
    }
    list.push({ title: 'សកម្មភាព', key: 'action', width: 70, align: 'center' })
    return list
})

const subjectColumns = computed(() => {
    const list = [
        { title: 'ភ្ជាប់ទៅថ្នាក់/កម្មវិធីសិក្សា', key: 'curriculum_temp_id', width: 220 },
        { title: 'មុខវិជ្ជា', key: 'subject_id', width: 280 },
        { title: 'ក្រេឌីត', key: 'credit', width: 100 },
        { title: 'គ្រូបង្រៀន', key: 'teacher_id', width: 280 },
        { title: 'ម៉ោងសិក្សា', key: 'hours', width: 100 },
        { title: 'កិច្ចសន្យា/សប្ដាហ៍', key: 'sessions', width: 100 },
        { title: 'ស្ថានភាព', key: 'status', width: 180 }
    ]
    if (hasImported.value) {
        list.push({ title: 'លទ្ធផលនាំចូល', key: 'import_status', width: 180 })
    }
    list.push({ title: 'សកម្មភាព', key: 'action', width: 70, align: 'center' })
    return list
})
</script>

<template>
    <a-modal
        :open="open"
        :title="t('import_excel') || 'Import Curriculums via Excel'"
        @cancel="handleCancel"
        :width="modalWidth"
        :footer="null"
        centered
    >
        <div class="mb-4 text-center">
            <p class="text-slate-500 text-sm">សូមទាញយកទម្រង់គំរូ Excel ហើយបំពេញព័ត៌មានឱ្យត្រឹមត្រូវមុនពេលនាំចូលកម្មវិធីសិក្សា។</p>
            <a-button type="link" href="/educational/curriculums/export-template" target="_blank" class="font-bold">
                📥 ទាញយកទម្រង់គំរូ (Download Template)
            </a-button>
        </div>
        
        <!-- Drag & Drop Uploader -->
        <div v-show="!showPreview" class="transition-all duration-300">
            <a-upload-dragger
                v-model:fileList="fileList"
                name="file"
                :multiple="false"
                :before-upload="beforeUpload"
                @change="handleChange"
                @remove="handleRemove"
                accept=".xlsx,.xls"
            >
                <p class="ant-upload-text font-black text-gray-700">ចុច ឬ អូសឯកសារ Excel ចូលទីនេះដើម្បីបញ្ចូល</p>
                <p class="ant-upload-hint text-xs text-gray-400">គាំទ្រតែប្រភេទឯកសារ .xlsx និង .xls ទំហំតូចជាង 10MB ប៉ុណ្ណោះ។</p>
            </a-upload-dragger>
        </div>

        <!-- Preview Toggle -->
        <div v-if="previewData.curriculums.length > 0 || previewData.subjects.length > 0" class="flex justify-between items-center my-4 p-3 rounded-xl bg-slate-50">
            <div class="flex items-center gap-2">
                <span class="font-bold text-slate-700">បង្ហាញការពិនិត្យមើលទិន្នន័យ (Show Preview Tables)</span>
            </div>
            <a-switch v-model:checked="showPreview" checked-children="បើក" un-checked-children="បិទ" />
        </div>

        <!-- Preview Tables View with Tabs -->
        <div v-if="showPreview && (previewData.curriculums.length > 0 || previewData.subjects.length > 0)" class="mt-4 border border-slate-100 rounded-xl overflow-hidden shadow-sm transition-all duration-300">
            <a-tabs v-model:activeKey="activeTab" class="bg-white px-4 pt-2">
                <!-- Tab 1: Curriculums -->
                <a-tab-pane key="curriculums">
                    <template #tab>
                        <span>🏫 កម្មវិធីសិក្សា ({{ previewData.curriculums.length }} ថ្នាក់)</span>
                    </template>

                    <div class="pb-4">
                        <div class="flex justify-between items-center mb-3">
                            <span class="font-bold text-slate-800">តារាងពិនិត្យ និងកែសម្រួលទិន្នន័យថ្នាក់សិក្សា/កម្មវិធីសិក្សា</span>
                            <div class="flex gap-2">
                                <a-button 
                                    type="primary" 
                                    size="small" 
                                    @click="addNewCurriculumRow" 
                                    class="rounded font-bold bg-emerald-600 border-none hover:bg-emerald-500 text-white"
                                >
                                    ➕ បន្ថែមជួរដេក (Add Row)
                                </a-button>
                                <a-button 
                                    type="dashed" 
                                    size="small" 
                                    :loading="checking" 
                                    @click="handleCheckData" 
                                    class="rounded font-bold"
                                >
                                    ផ្ទៀងផ្ទាត់ទិន្នន័យឡើងវិញ (Re-verify Data)
                                </a-button>
                            </div>
                        </div>

                        <!-- Bulk Edit Panel for Curriculums -->
                        <div v-if="selectedCurriculumKeys.length > 0" class="bg-indigo-50 border border-indigo-100 p-3 rounded-lg mb-3 flex flex-wrap gap-2 items-center justify-between transition-all duration-300">
                            <span class="text-indigo-800 font-extrabold text-xs">
                                បានជ្រើសរើស៖ {{ selectedCurriculumKeys.length }} ថ្នាក់
                            </span>
                            <div class="flex flex-wrap items-center gap-2">
                                <!-- Academic Year -->
                                <a-select v-model:value="bulkCurriculumFields.academic_year_id" size="small" style="width: 150px" placeholder="ប្តូរឆ្នាំសិក្សា" allow-clear class="rounded">
                                    <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                                </a-select>
                                <!-- Major Degree Level -->
                                <a-select v-model:value="bulkCurriculumFields.major_degree_level_id" size="small" style="width: 220px" placeholder="ប្តូរជំនាញ/កម្រិត" allow-clear show-search option-filter-prop="label" class="rounded">
                                    <a-select-option v-for="m in majorDegreeLevels" :key="m.id" :value="m.id" :label="m.major?.name + ' ' + m.degree_level?.name">
                                        {{ m.major?.name }} - {{ m.degree_level?.name }}
                                    </a-select-option>
                                </a-select>
                                <!-- Semester -->
                                <a-select v-model:value="bulkCurriculumFields.semester_id" size="small" style="width: 120px" placeholder="ប្តូរឆមាស" allow-clear class="rounded">
                                    <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                </a-select>
                                <!-- Shift -->
                                <a-select v-model:value="bulkCurriculumFields.shift_id" size="small" style="width: 120px" placeholder="ប្តូរវេន" allow-clear class="rounded">
                                    <a-select-option v-for="s in studyShifts" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                </a-select>
                                <!-- Year Level -->
                                <a-select v-model:value="bulkCurriculumFields.year_level" size="small" style="width: 100px" placeholder="ប្តូរឆ្នាំ" allow-clear class="rounded">
                                    <a-select-option v-for="y in [1,2,3,4]" :key="y" :value="y">ឆ្នាំទី {{ y }}</a-select-option>
                                </a-select>
                                <a-button type="primary" size="small" @click="applyCurriculumBulkEdit" class="bg-indigo-600 border-none font-bold rounded">
                                    Apply
                                </a-button>
                            </div>
                        </div>

                        <!-- Table -->
                        <a-table 
                            :data-source="previewData.curriculums" 
                            :columns="curriculumColumns" 
                            :row-selection="curriculumSelection"
                            row-key="temp_id" 
                            :pagination="{ pageSize: 10, size: 'small' }"
                            :scroll="{ x: 1400 }"
                            size="small"
                            bordered
                        >
                            <template #bodyCell="{ column, record, index }">
                                <template v-if="column.key === 'name'">
                                    <a-input v-model:value="record.name" size="small" class="rounded font-bold" />
                                </template>
                                <template v-if="column.key === 'academic_year_id'">
                                    <a-select v-model:value="record.academic_year_id" size="small" style="width: 100%" class="rounded" @change="(val) => {
                                        const matched = academicYears.find(y => y.id === val)
                                        if (matched) record.academic_year_name = matched.name
                                    }">
                                        <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                                            {{ y.name }}
                                        </a-select-option>
                                    </a-select>
                                </template>
                                <template v-if="column.key === 'major_degree_level_id'">
                                    <a-select v-model:value="record.major_degree_level_id" size="small" style="width: 100%" show-search option-filter-prop="label" class="rounded" @change="(val) => {
                                        const matched = majorDegreeLevels.find(m => m.id === val)
                                        if (matched) {
                                            record.major_name = matched.major?.name
                                            record.degree_level_name = matched.degree_level?.name
                                        }
                                    }">
                                        <a-select-option v-for="m in majorDegreeLevels" :key="m.id" :value="m.id" :label="m.major?.name + ' ' + m.degree_level?.name">
                                            {{ m.major?.name }} - {{ m.degree_level?.name }}
                                        </a-select-option>
                                    </a-select>
                                </template>
                                <template v-if="column.key === 'semester_id'">
                                    <a-select v-model:value="record.semester_id" size="small" style="width: 100%" class="rounded" @change="(val) => {
                                        const matched = semesters.find(s => s.id === val)
                                        if (matched) record.semester_name = matched.name
                                    }">
                                        <a-select-option v-for="s in semesters" :key="s.id" :value="s.id">
                                            {{ s.name }}
                                        </a-select-option>
                                    </a-select>
                                </template>
                                <template v-if="column.key === 'shift_id'">
                                    <a-select v-model:value="record.shift_id" size="small" style="width: 100%" class="rounded" @change="(val) => {
                                        const matched = studyShifts.find(s => s.id === val)
                                        if (matched) record.shift_name = matched.name
                                    }">
                                        <a-select-option v-for="s in studyShifts" :key="s.id" :value="s.id">
                                            {{ s.name }}
                                        </a-select-option>
                                    </a-select>
                                </template>
                                <template v-if="column.key === 'year_level'">
                                    <a-select v-model:value="record.year_level" size="small" style="width: 100%" class="rounded">
                                        <a-select-option v-for="y in [1,2,3,4]" :key="y" :value="y">
                                            {{ y }}
                                        </a-select-option>
                                    </a-select>
                                </template>
                                <template v-if="column.key === 'generation_id'">
                                    <a-select v-model:value="record.generation_id" size="small" style="width: 100%" class="rounded" @change="(val) => {
                                        const matched = academicYears.find(y => y.id === val)
                                        if (matched) record.generation_name = matched.generations || matched.name
                                    }">
                                        <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                                            {{ y.generations || y.name }}
                                        </a-select-option>
                                    </a-select>
                                </template>
                                <template v-if="column.key === 'max_students'">
                                    <a-input-number v-model:value="record.max_students" size="small" :min="1" style="width:100%" class="rounded" />
                                </template>
                                <template v-if="column.key === 'status'">
                                    <a-tag :color="record.status_color || 'orange'" class="m-0 text-[11px] font-medium whitespace-normal break-all">
                                        {{ record.status }}
                                    </a-tag>
                                </template>
                                <template v-if="column.key === 'import_status'">
                                    <a-tag :color="record.import_status_code === 'success' ? 'success' : (record.import_status_code === 'skipped' ? 'warning' : 'error')" class="m-0 text-[11px] font-extrabold whitespace-normal break-all">
                                        {{ record.import_status || 'មិនទាន់នាំចូល' }}
                                    </a-tag>
                                </template>
                                <template v-if="column.key === 'action'">
                                    <a-button type="text" danger size="small" @click="removeCurriculumRow(index)">
                                        <DeleteOutlined />
                                    </a-button>
                                </template>
                            </template>
                        </a-table>
                    </div>
                </a-tab-pane>

                <!-- Tab 2: Subjects & Teachers -->
                <a-tab-pane key="subjects">
                    <template #tab>
                        <span>📚 មុខវិជ្ជា & គ្រូ ({{ previewData.subjects.length }} មុខវិជ្ជា)</span>
                    </template>

                    <div class="pb-4">
                        <div class="flex justify-between items-center mb-3">
                            <span class="font-bold text-slate-800">តារាងពិនិត្យ និងកែសម្រួលការបែងចែកមុខវិជ្ជា & គ្រូបង្រៀន</span>
                            <div class="flex gap-2">
                                <a-button 
                                    type="primary" 
                                    size="small" 
                                    @click="addNewSubjectRow" 
                                    class="rounded font-bold bg-emerald-600 border-none hover:bg-emerald-500 text-white"
                                >
                                    ➕ បន្ថែមជួរដេក (Add Row)
                                </a-button>
                                <a-button 
                                    type="dashed" 
                                    size="small" 
                                    :loading="checking" 
                                    @click="handleCheckData" 
                                    class="rounded font-bold"
                                >
                                    ផ្ទៀងផ្ទាត់ទិន្នន័យឡើងវិញ (Re-verify Data)
                                </a-button>
                            </div>
                        </div>

                        <!-- Bulk Edit Panel for Subjects -->
                        <div v-if="selectedSubjectKeys.length > 0" class="bg-indigo-50 border border-indigo-100 p-3 rounded-lg mb-3 flex flex-wrap gap-2 items-center justify-between transition-all duration-300">
                            <span class="text-indigo-800 font-extrabold text-xs">
                                បានជ្រើសរើស៖ {{ selectedSubjectKeys.length }} មុខវិជ្ជា
                            </span>
                            <div class="flex flex-wrap items-center gap-2">
                                <!-- Subject -->
                                <a-select v-model:value="bulkSubjectFields.subject_id" size="small" style="width: 250px" placeholder="ប្តូរមុខវិជ្ជា" allow-clear show-search option-filter-prop="label" class="rounded">
                                    <a-select-option v-for="s in subjects" :key="s.id" :value="s.id" :label="s.name">
                                        {{ s.name }} ({{ s.code }})
                                    </a-select-option>
                                </a-select>
                                <!-- Teacher -->
                                <a-select v-model:value="bulkSubjectFields.teacher_id" size="small" style="width: 250px" placeholder="ប្តូរគ្រូបង្រៀន" allow-clear show-search option-filter-prop="label" class="rounded">
                                    <a-select-option v-for="t in teachers" :key="t.id" :value="t.id" :label="t.user_information?.first_name + ' ' + t.user_information?.last_name">
                                        {{ t.user_information?.first_name }} {{ t.user_information?.last_name }} ({{ t.code }})
                                    </a-select-option>
                                </a-select>
                                <a-button type="primary" size="small" @click="applySubjectBulkEdit" class="bg-indigo-600 border-none font-bold rounded">
                                    Apply
                                </a-button>
                            </div>
                        </div>

                        <!-- Table -->
                        <a-table 
                            :data-source="previewData.subjects" 
                            :columns="subjectColumns" 
                            :row-selection="subjectSelection"
                            row-key="temp_id" 
                            :pagination="{ pageSize: 10, size: 'small' }"
                            :scroll="{ x: 1400 }"
                            size="small"
                            bordered
                        >
                            <template #bodyCell="{ column, record, index }">
                                <template v-if="column.key === 'curriculum_temp_id'">
                                    <a-select 
                                        v-model:value="record.curriculum_temp_id" 
                                        size="small" 
                                        style="width: 100%" 
                                        show-search
                                        placeholder="ជ្រើសរើសថ្នាក់សិក្សា"
                                        class="rounded"
                                        @change="(val) => {
                                            const matched = previewData.curriculums.find(c => c.temp_id === val)
                                            if (matched) {
                                                record.curriculum_id = matched.id
                                                record.class_name = matched.name
                                            }
                                        }"
                                    >
                                        <a-select-option v-for="c in previewData.curriculums" :key="c.temp_id" :value="c.temp_id">
                                            {{ c.name || 'ឈ្មោះថ្នាក់ទទេ' }}
                                        </a-select-option>
                                    </a-select>
                                </template>
                                <template v-if="column.key === 'subject_id'">
                                    <a-select 
                                        v-model:value="record.subject_id" 
                                        size="small" 
                                        style="width: 100%" 
                                        show-search
                                        option-filter-prop="label"
                                        placeholder="ជ្រើសរើសមុខវិជ្ជា"
                                        class="rounded"
                                        @change="(val) => {
                                            const matched = subjects.find(s => s.id === val)
                                            if (matched) {
                                                record.subject_name = matched.name
                                                record.subject_code = matched.code
                                                record.credit = matched.credit || 3
                                            }
                                        }"
                                    >
                                        <a-select-option v-for="s in subjects" :key="s.id" :value="s.id" :label="s.name + ' ' + s.code">
                                            {{ s.name }} ({{ s.code }})
                                        </a-select-option>
                                    </a-select>
                                </template>
                                <template v-if="column.key === 'credit'">
                                    <a-input-number v-model:value="record.credit" size="small" :min="1" :max="10" style="width:100%" class="rounded" />
                                </template>
                                <template v-if="column.key === 'teacher_id'">
                                    <a-select 
                                        v-model:value="record.teacher_id" 
                                        size="small" 
                                        style="width: 100%" 
                                        show-search
                                        option-filter-prop="label"
                                        placeholder="ជ្រើសរើសគ្រូបង្រៀន"
                                        allow-clear
                                        class="rounded"
                                        @change="(val) => {
                                            if (!val) {
                                                record.teacher_name = ''
                                                record.teacher_code = ''
                                                return
                                            }
                                            const matched = teachers.find(t => t.id === val)
                                            if (matched) {
                                                record.teacher_code = matched.code
                                                record.teacher_name = matched.user_information ? (matched.user_information.first_name + ' ' + matched.user_information.last_name) : ''
                                            }
                                        }"
                                    >
                                        <a-select-option v-for="t in teachers" :key="t.id" :value="t.id" :label="t.user_information?.first_name + ' ' + t.user_information?.last_name">
                                            {{ t.user_information?.first_name }} {{ t.user_information?.last_name }} ({{ t.code }})
                                        </a-select-option>
                                    </a-select>
                                </template>
                                <template v-if="column.key === 'hours'">
                                    <a-input-number v-model:value="record.hours" size="small" :min="0" style="width:100%" class="rounded" />
                                </template>
                                <template v-if="column.key === 'sessions'">
                                    <a-input-number v-model:value="record.sessions" size="small" :min="0" style="width:100%" class="rounded" />
                                </template>
                                <template v-if="column.key === 'status'">
                                    <a-tag :color="record.status_color || 'orange'" class="m-0 text-[11px] font-medium whitespace-normal break-all">
                                        {{ record.status }}
                                    </a-tag>
                                </template>
                                <template v-if="column.key === 'import_status'">
                                    <a-tag :color="record.import_status_code === 'success' ? 'success' : (record.import_status_code === 'skipped' ? 'warning' : 'error')" class="m-0 text-[11px] font-extrabold whitespace-normal break-all">
                                        {{ record.import_status || 'មិនទាន់នាំចូល' }}
                                    </a-tag>
                                </template>
                                <template v-if="column.key === 'action'">
                                    <a-button type="text" danger size="small" @click="removeSubjectRow(index)">
                                        <DeleteOutlined />
                                    </a-button>
                                </template>
                            </template>
                        </a-table>
                    </div>
                </a-tab-pane>
            </a-tabs>
        </div>

        <!-- Footer Actions -->
        <div class="flex justify-end gap-2 mt-6">
            <a-button @click="handleCancel" class="rounded-lg">{{ t('cancel') }}</a-button>
            
            <!-- Button to get Preview -->
            <a-button 
                v-if="previewData.curriculums.length === 0 && previewData.subjects.length === 0" 
                type="primary" 
                :loading="loading" 
                @click="handlePreview" 
                class="rounded-lg bg-indigo-600 border-none hover:bg-indigo-500"
            >
                👁️ ពិនិត្យទិន្នន័យជាមុន (Preview)
            </a-button>

            <!-- Button to Save/Import -->
            <a-button 
                v-else 
                type="primary" 
                :loading="finalLoading" 
                @click="handleFinalImport" 
                class="rounded-lg bg-green-600 border-none hover:bg-green-500"
            >
                <CloudUploadOutlined /> យល់ព្រមនាំចូល (Import Now)
            </a-button>
        </div>
    </a-modal>
</template>

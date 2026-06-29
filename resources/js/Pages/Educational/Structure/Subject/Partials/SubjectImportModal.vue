<script setup>
import { ref, watch, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { useI18n } from 'vue-i18n'
import { InboxOutlined, DeleteOutlined, CloudUploadOutlined, TableOutlined, CheckCircleOutlined, DownloadOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    open: Boolean,
    faculties: {
        type: Array,
        default: () => []
    }
})

const emit = defineEmits(['update:open', 'success'])
const { t } = useI18n()

const loading = ref(false)
const finalLoading = ref(false)
const checking = ref(false)
const fileList = ref([])
const previewData = ref([])
const showPreview = ref(false)
const hasImported = ref(false)

const selectedRowKeys = ref([])
const rowSelection = computed(() => ({
    selectedRowKeys: selectedRowKeys.value,
    onChange: (keys) => {
        selectedRowKeys.value = keys
    }
}))

const cleanString = (str) => {
    if (str === null || str === undefined) return ''
    return String(str).replace(/[\s\u200B\u200C\u200D\uFEFF]+/g, '').toLowerCase()
}

const bulkFields = ref({
    faculty_id: null,
    credit: null,
})

watch(() => props.open, (val) => {
    if (!val) {
        fileList.value = []
        previewData.value = []
        showPreview.value = false
        hasImported.value = false
        selectedRowKeys.value = []
        bulkFields.value = {
            faculty_id: null,
            credit: null,
        }
    }
})

const modalWidth = computed(() => (showPreview.value && previewData.value.length > 0) ? '90%' : '600px')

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
    resFileList = resFileList.slice(-1) // Keep only the last uploaded file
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
        const res = await axios.post('/educational/subjects/import-preview', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        })

        if (res.data.success) {
            previewData.value = normalizePreviewData(res.data.data)
            showPreview.value = true
            hasImported.value = false
            message.success(`Parsed ${previewData.value.length} subject records for preview! ✅`)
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
    const facs = props.faculties || []

    return data.map((row, index) => {
        // Unique temp_id for row key
        row.temp_id = row.temp_id || `row_${index}_${Math.random().toString(36).substr(2, 9)}`

        // Normalize Faculty
        if (row.faculty_id === undefined || row.faculty_id === null) {
            const matchedFaculty = facs.find(f => cleanString(f.name) === cleanString(row.faculty_name))
            row.faculty_id = matchedFaculty ? matchedFaculty.id : null
        }

        // Normalize Credit
        row.credit = (row.credit === undefined || row.credit === null || String(row.credit).trim() === '') ? 3 : parseInt(row.credit)

        return row
    })
}

// 2. Perform DB validation check on edited values
const handleCheckData = async () => {
    if (previewData.value.length === 0) return
    
    checking.value = true
    try {
        const res = await axios.post('/educational/subjects/import-check', {
            subjects: previewData.value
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
    if (previewData.value.length === 0) {
        message.warning('No subject records to import.')
        return
    }

    finalLoading.value = true
    try {
        const res = await axios.post('/educational/subjects/import-final', {
            subjects: previewData.value
        })

        if (res.data.success) {
            previewData.value = res.data.results
            hasImported.value = true
            
            const successCount = res.data.imported_count || 0
            const failedCount = res.data.failed_count || 0
            
            message.success(`នាំចូលទិន្នន័យរួចរាល់! ជោគជ័យ៖ ${successCount} មុខវិជ្ជា, បរាជ័យ៖ ${failedCount} មុខវិជ្ជា 🎉`)
            emit('success')
            
            if (failedCount === 0) {
                emit('update:open', false)
            }
        } else {
            message.error(res.data.message || 'Failed to save subjects.')
        }
    } catch (error) {
        console.error(error)
        message.error(error.response?.data?.message || 'An error occurred during import.')
    } finally {
        finalLoading.value = false
    }
}

const removeRow = (index) => {
    previewData.value.splice(index, 1)
}

// client-side CSV downloader for failed rows
const downloadCSV = (data, filename = 'failed_subjects.csv') => {
    if (!data || data.length === 0) return

    const headers = [
        'Code',
        'Subject Name',
        'Faculty Name',
        'Credit',
        'Database Check Status',
        'Import Error Reason'
    ]

    const csvRows = []
    csvRows.push('\uFEFF' + headers.map(h => `"${h.replace(/"/g, '""')}"`).join(','))

    for (const row of data) {
        const values = [
            row.code || '',
            row.name || '',
            row.faculty_name || '',
            row.credit || '',
            row.status || '',
            row.import_status || ''
        ]
        csvRows.push(values.map(v => `"${String(v).replace(/"/g, '""')}"`).join(','))
    }

    const csvString = csvRows.join('\n')
    const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' })
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.setAttribute('download', filename)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
}

const downloadFailedRows = () => {
    const failedRows = previewData.value.filter(r => r.import_status_code === 'failed')
    if (failedRows.length === 0) {
        message.info('គ្មានទិន្នន័យដែលបាននាំចូលបរាជ័យនោះទេ។')
        return
    }
    downloadCSV(failedRows, 'import_failed_subjects.csv')
}

const addNewRow = () => {
    const newRow = {
        temp_id: `row_new_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`,
        code: '',
        name: '',
        faculty_id: null,
        faculty_name: '',
        credit: 3,
        status: 'មុខវិជ្ជាថ្មី (បន្ថែមដោយដៃ)',
        status_color: 'success',
        status_code: 'new'
    }

    previewData.value.unshift(newRow)
    message.success('បានបន្ថែមជួរដេកថ្មី! 📝')
}

const applyBulkEdit = () => {
    if (selectedRowKeys.value.length === 0) {
        message.warning('សូមជ្រើសរើសមុខវិជ្ជាជាមុនសិន (Please select subjects first).')
        return
    }

    const targets = previewData.value.filter(row => selectedRowKeys.value.includes(row.temp_id))
    
    // Check if at least one field is selected
    const hasValues = Object.values(bulkFields.value).some(val => val !== null && val !== '')
    if (!hasValues) {
        message.warning('សូមជ្រើសរើសវាលណាមួយដើម្បីកែសម្រួល (Please select at least one field to change).')
        return
    }

    targets.forEach(row => {
        if (bulkFields.value.faculty_id) {
            row.faculty_id = bulkFields.value.faculty_id
            const matchedFaculty = props.faculties.find(f => f.id === bulkFields.value.faculty_id)
            if (matchedFaculty) {
                row.faculty_name = matchedFaculty.name
            }
        }
        if (bulkFields.value.credit !== null && bulkFields.value.credit !== '') {
            row.credit = parseInt(bulkFields.value.credit)
        }
    })

    // Reset bulk fields
    bulkFields.value = {
        faculty_id: null,
        credit: null,
    }

    // Clear selection
    selectedRowKeys.value = []

    message.success(`បានធ្វើបច្ចុប្បន្នភាពទិន្នន័យមុខវិជ្ជាចំនួន ${targets.length} មុខវិជ្ជា ដោយជោគជ័យ! ✨`)
}

// Columns configuration
const columns = computed(() => {
    const list = [
        { title: 'កូដមុខវិជ្ជា', key: 'code', width: 160 },
        { title: 'ឈ្មោះមុខវិជ្ជា', key: 'name', width: 350 },
        { title: 'មហាវិទ្យាល័យ', key: 'faculty_id', width: 350 },
        { title: 'ចំនួនក្រេឌីត', key: 'credit', width: 140 },
        { title: 'ស្ថានភាព', key: 'status', width: 260 }
    ]
    
    if (hasImported.value) {
        list.push({ title: 'លទ្ធផលនាំចូល', key: 'import_status', width: 260 })
    }
    list.push({ title: 'សកម្មភាព', key: 'action', width: 70, align: 'center' })
    return list
})
</script>

<template>
    <a-modal
        :open="open"
        :title="t('import_excel') || 'Import Subjects via Excel'"
        @cancel="handleCancel"
        :width="modalWidth"
        :footer="null"
        centered
    >
        <div class="mb-4 text-center">
            <p class="text-slate-500 text-sm">សូមទាញយកទម្រង់គំរូ Excel ហើយបំពេញព័ត៌មានឱ្យត្រឹមត្រូវមុនពេលនាំចូលមុខវិជ្ជា។</p>
            <a-button type="link" href="/educational/subjects/export-template" target="_blank" class="font-bold">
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
        <div v-if="previewData.length > 0" class="flex justify-between items-center my-4 p-3 rounded-xl">
            <div class="flex items-center gap-2">
                បង្ហាញការពិនិត្យមើលទិន្នន័យ (Show Preview Table)
            </div>
            <a-switch v-model:checked="showPreview" checked-children="បើក" un-checked-children="បិទ" />
        </div>

        <!-- Preview Table View -->
        <div v-if="showPreview && previewData.length > 0" class="mt-4 border border-slate-100 rounded-xl overflow-hidden shadow-sm transition-all duration-300">
            <div class="px-4 py-2 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <div class="flex items-center gap-2">
                    <table-outlined class="text-indigo-600" />
                    <span class="font-bold text-slate-800">តារាងពិនិត្យ និងកែសម្រួលទិន្នន័យមុខវិជ្ជា</span>
                    <a-tag color="processing">សរុប៖ {{ previewData.length }} មុខវិជ្ជា</a-tag>
                </div>
                <div class="flex gap-2">
                    <a-button 
                        type="primary" 
                        size="small" 
                        @click="addNewRow" 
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
                    <a-button 
                        v-if="hasImported" 
                        type="primary" 
                        danger 
                        size="small" 
                        @click="downloadFailedRows" 
                        class="rounded font-bold"
                    >
                        <DownloadOutlined /> ទាញយកទិន្នន័យដែលបរាជ័យ
                    </a-button>
                </div>
            </div>

            <!-- Bulk Edit Panel -->
            <div v-if="selectedRowKeys.length > 0" class="bg-indigo-50 border-b border-indigo-100 p-3 flex flex-wrap gap-2 items-center justify-between transition-all duration-300">
                <div class="flex items-center gap-2">
                    <span class="text-indigo-800 font-extrabold text-xs">
                        បានជ្រើសរើស៖ {{ selectedRowKeys.length }} មុខវិជ្ជា
                    </span>
                </div>
                
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Faculty -->
                    <a-select 
                        v-model:value="bulkFields.faculty_id" 
                        size="small" 
                        style="width: 250px" 
                        placeholder="ប្តូរមហាវិទ្យាល័យ"
                        allow-clear
                        show-search
                        option-filter-prop="label"
                        class="rounded"
                    >
                        <a-select-option v-for="f in faculties" :key="f.id" :value="f.id" :label="f.name">
                            {{ f.name }}
                        </a-select-option>
                    </a-select>

                    <!-- Credit -->
                    <a-select 
                        v-model:value="bulkFields.credit" 
                        size="small" 
                        style="width: 140px" 
                        placeholder="ប្តូរក្រេឌីត"
                        allow-clear
                        class="rounded"
                    >
                        <a-select-option v-for="c in [1,2,3,4,5]" :key="c" :value="c">
                            {{ c }} ក្រេឌីត
                        </a-select-option>
                    </a-select>

                    <!-- Apply Button -->
                    <a-button type="primary" size="small" @click="applyBulkEdit" class="bg-indigo-600 border-none font-bold rounded">
                        កែសម្រួលទាំងអស់ (Apply)
                    </a-button>
                </div>
            </div>

            <!-- Table -->
            <a-table 
                :data-source="previewData" 
                :columns="columns" 
                :row-selection="rowSelection"
                row-key="temp_id" 
                :pagination="{ pageSize: 10, size: 'small' }"
                :scroll="{ x: 1200 }"
                size="small"
                bordered
            >
                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'code'">
                        <a-input v-model:value="record.code" size="small" class="rounded font-mono" />
                    </template>
                    <template v-if="column.key === 'name'">
                        <a-input v-model:value="record.name" size="small" class="rounded font-bold" />
                    </template>
                    <template v-if="column.key === 'faculty_id'">
                        <a-select 
                            v-model:value="record.faculty_id" 
                            size="small" 
                            style="width: 100%" 
                            show-search
                            placeholder="ជ្រើសរើសមហាវិទ្យាល័យ"
                            class="rounded"
                            @change="(val) => {
                                const matched = faculties.find(f => f.id === val)
                                if (matched) record.faculty_name = matched.name
                            }"
                        >
                            <a-select-option v-for="f in faculties" :key="f.id" :value="f.id">
                                {{ f.name }}
                            </a-select-option>
                        </a-select>
                    </template>
                    <template v-if="column.key === 'credit'">
                        <a-select v-model:value="record.credit" size="small" style="width: 100%" class="rounded">
                            <a-select-option v-for="c in [1,2,3,4,5]" :key="c" :value="c">
                                {{ c }}
                            </a-select-option>
                        </a-select>
                    </template>
                    <template v-if="column.key === 'status'">
                        <a-tag :color="record.status_color || 'default'" class="m-0 font-medium text-xs break-all whitespace-normal">
                            {{ record.status || 'មិនទាន់ផ្ទៀងផ្ទាត់' }}
                        </a-tag>
                    </template>
                    <template v-if="column.key === 'import_status'">
                        <a-tag :color="record.import_status_code === 'success' ? 'success' : (record.import_status_code === 'skipped' ? 'warning' : 'error')" class="m-0 font-extrabold text-xs break-all whitespace-normal">
                            {{ record.import_status || 'មិនទាន់នាំចូល' }}
                        </a-tag>
                    </template>
                    <template v-if="column.key === 'action'">
                        <a-button type="text" danger size="small" @click="removeRow(index)">
                            <DeleteOutlined />
                        </a-button>
                    </template>
                </template>
            </a-table>
        </div>

        <!-- Footer actions -->
        <div class="flex justify-end gap-2 mt-6">
            <a-button @click="handleCancel" class="rounded-lg">{{ t('cancel') }}</a-button>
            
            <!-- Button to get Preview -->
            <a-button 
                v-if="previewData.length === 0" 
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

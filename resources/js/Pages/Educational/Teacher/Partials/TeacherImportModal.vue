<script setup>
import { ref, watch, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { useI18n } from 'vue-i18n'
import { InboxOutlined, DeleteOutlined, CloudUploadOutlined, TableOutlined, CheckCircleOutlined, DownloadOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    open: Boolean,
    departments: {
        type: Array,
        default: () => []
    },
    roles: {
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
    departments_id: null,
    position: null,
    role: null,
})

watch(() => props.open, (val) => {
    if (!val) {
        fileList.value = []
        previewData.value = []
        showPreview.value = false
        hasImported.value = false
        selectedRowKeys.value = []
        bulkFields.value = {
            departments_id: null,
            position: null,
            role: null,
        }
    }
})

const modalWidth = computed(() => (showPreview.value && previewData.value.length > 0) ? '95%' : '600px')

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
        const res = await axios.post('/teachers/import-preview', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        })

        if (res.data.success) {
            previewData.value = normalizePreviewData(res.data.data)
            showPreview.value = true
            hasImported.value = false
            message.success(`Parsed ${previewData.value.length} teacher records for preview! ✅`)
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
    const depts = props.departments || []
    const roleList = props.roles || []

    return data.map((row, index) => {
        // Unique temp_id for row key
        row.temp_id = row.temp_id || `row_${index}_${Math.random().toString(36).substr(2, 9)}`

        // Normalize Department
        if (row.departments_id === undefined || row.departments_id === null) {
            const matchedDept = depts.find(d => cleanString(d.name) === cleanString(row.department_name))
            row.departments_id = matchedDept ? matchedDept.id : null
        }

        // Normalize Role
        if (!row.role) {
            row.role = 'Teacher'
        } else {
            const matchedRole = roleList.find(r => cleanString(r.name) === cleanString(row.role))
            if (matchedRole) {
                row.role = matchedRole.name
            }
        }

        // Normalize Position
        let pos = String(row.position || 'teacher').toLowerCase().trim()
        if (!['teacher', 'rector', 'dean', 'head_of_department', 'vice_rector', 'principal', 'vice_principal'].includes(pos)) {
            pos = 'teacher'
        }
        if (pos === 'principal') pos = 'rector'
        if (pos === 'vice_principal') pos = 'vice_rector'
        row.position = pos

        return row
    })
}

// 2. Perform DB validation check on edited values
const handleCheckData = async () => {
    if (previewData.value.length === 0) return
    
    checking.value = true
    try {
        const res = await axios.post('/teachers/import-check', {
            teachers: previewData.value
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
        message.warning('No teacher records to import.')
        return
    }

    finalLoading.value = true
    try {
        const res = await axios.post('/teachers/import-final', {
            teachers: previewData.value
        })

        if (res.data.success) {
            previewData.value = res.data.results
            hasImported.value = true
            
            const successCount = res.data.imported_count || 0
            const failedCount = res.data.failed_count || 0
            
            message.success(`នាំចូលទិន្នន័យរួចរាល់! ជោគជ័យ៖ ${successCount} នាក់, បរាជ័យ៖ ${failedCount} នាក់ 🎉`)
            emit('success')
            
            if (failedCount === 0) {
                emit('update:open', false)
            }
        } else {
            message.error(res.data.message || 'Failed to save teachers.')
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
const downloadCSV = (data, filename = 'failed_teachers.csv') => {
    if (!data || data.length === 0) return

    const headers = [
        'Code',
        'First Name Khmer',
        'Last Name Khmer',
        'First Name Latin',
        'Last Name Latin',
        'Gender',
        'DOB',
        'Phone',
        'Email',
        'Position',
        'Department Name',
        'Role',
        'Database Check Status',
        'Import Error Reason'
    ]

    const csvRows = []
    csvRows.push('\uFEFF' + headers.map(h => `"${h.replace(/"/g, '""')}"`).join(','))

    for (const row of data) {
        const values = [
            row.code || '',
            row.first_name_khmer || '',
            row.last_name_khmer || '',
            row.first_name_latin || '',
            row.last_name_latin || '',
            row.gender || '',
            row.dob || '',
            row.phone || '',
            row.email || '',
            row.position || '',
            row.department_name || '',
            row.role || '',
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
    downloadCSV(failedRows, 'import_failed_teachers.csv')
}

const addNewRow = () => {
    const newRow = {
        temp_id: `row_new_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`,
        code: '',
        email: '',
        first_name_khmer: '',
        last_name_khmer: '',
        first_name_latin: '',
        last_name_latin: '',
        gender: 'male',
        dob: '',
        phone: '',
        departments_id: null,
        department_name: '',
        position: 'teacher',
        role: 'Teacher',
        status: 'គ្រូបង្រៀនថ្មី (បន្ថែមដោយដៃ)',
        status_color: 'success',
        status_code: 'new'
    }

    previewData.value.unshift(newRow)
    message.success('បានបន្ថែមជួរដេកថ្មី! 📝')
}

const applyBulkEdit = () => {
    if (selectedRowKeys.value.length === 0) {
        message.warning('សូមជ្រើសរើសគ្រូបង្រៀនជាមុនសិន (Please select teachers first).')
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
        if (bulkFields.value.departments_id) {
            row.departments_id = bulkFields.value.departments_id
            const matchedDept = props.departments.find(d => d.id === bulkFields.value.departments_id)
            if (matchedDept) {
                row.department_name = matchedDept.name
            }
        }
        if (bulkFields.value.position) {
            row.position = bulkFields.value.position
        }
        if (bulkFields.value.role) {
            row.role = bulkFields.value.role
        }
    })

    // Reset bulk fields
    bulkFields.value = {
        departments_id: null,
        position: null,
        role: null,
    }

    // Clear selection
    selectedRowKeys.value = []

    message.success(`បានធ្វើបច្ចុប្បន្នភាពទិន្នន័យគ្រូបង្រៀនចំនួន ${targets.length} នាក់ ដោយជោគជ័យ! ✨`)
}

// Columns configuration
const columns = computed(() => {
    const list = [
        { title: 'កូដគ្រូ', key: 'code', width: 140 },
        { title: 'គោត្តនាម-នាមខ្មែរ', key: 'name_kh', width: 240 },
        { title: 'គោត្តនាម-នាមឡាតាំង', key: 'name_en', width: 240 },
        { title: 'អ៊ីម៉ែល', key: 'email', width: 200 },
        { title: 'ភេទ', key: 'gender', width: 110, align: 'center' },
        { title: 'ថ្ងៃកំណើត', key: 'dob', width: 140 },
        { title: 'ទូរស័ព្ទ', key: 'phone', width: 140 },
        { title: 'តួនាទី', key: 'position', width: 180 },
        { title: 'ដេប៉ាតឺម៉ង់', key: 'department', width: 220 },
        { title: 'តួនាទីគណនី (Role)', key: 'role', width: 160 },
        { title: 'ស្ថានភាព', key: 'status', width: 240 }
    ]
    
    if (hasImported.value) {
        list.push({ title: 'លទ្ធផលនាំចូល', key: 'import_status', width: 240 })
    }
    list.push({ title: 'សកម្មភាព', key: 'action', width: 70, align: 'center' })
    return list
})
</script>

<template>
    <a-modal
        :open="open"
        :title="t('import_excel') || 'Import Teachers via Excel'"
        @cancel="handleCancel"
        :width="modalWidth"
        :footer="null"
        centered
    >
        <div class="mb-4 text-center">
            <p class="text-slate-500 text-sm">សូមទាញយកទម្រង់គំរូ Excel ហើយបំពេញព័ត៌មានឱ្យត្រឹមត្រូវមុនពេលនាំចូលគ្រូបង្រៀន។</p>
            <a-button type="link" href="/teachers/export-template" target="_blank" class="font-bold">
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
                    <span class="font-bold text-slate-800">តារាងពិនិត្យ និងកែសម្រួលទិន្នន័យគ្រូបង្រៀន</span>
                    <a-tag color="processing">សរុប៖ {{ previewData.length }} នាក់</a-tag>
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
                        បានជ្រើសរើស៖ {{ selectedRowKeys.length }} នាក់
                    </span>
                </div>
                
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Position -->
                    <a-select 
                        v-model:value="bulkFields.position" 
                        size="small" 
                        style="width: 150px" 
                        placeholder="ប្តូរតួនាទី"
                        allow-clear
                        class="rounded"
                    >
                        <a-select-option value="rector">សាកលវិទ្យាធិការ (Rector)</a-select-option>
                        <a-select-option value="vice_rector">សាកលវិទ្យាធិការរង (Vice Rector)</a-select-option>
                        <a-select-option value="dean">ព្រឹទ្ធបុរស (Dean)</a-select-option>
                        <a-select-option value="head_of_department">ប្រធានដេប៉ាតឺម៉ង់ (Head of Dept)</a-select-option>
                        <a-select-option value="teacher">គ្រូបង្រៀន (Teacher)</a-select-option>
                    </a-select>

                    <!-- Department -->
                    <a-select 
                        v-model:value="bulkFields.departments_id" 
                        size="small" 
                        style="width: 200px" 
                        placeholder="ប្តូរដេប៉ាតឺម៉ង់"
                        allow-clear
                        show-search
                        option-filter-prop="label"
                        class="rounded"
                    >
                        <a-select-option v-for="d in departments" :key="d.id" :value="d.id" :label="d.name">
                            {{ d.name }}
                        </a-select-option>
                    </a-select>

                    <!-- Role -->
                    <a-select 
                        v-model:value="bulkFields.role" 
                        size="small" 
                        style="width: 150px" 
                        placeholder="ប្តូរតួនាទីគណនី"
                        allow-clear
                        show-search
                        option-filter-prop="label"
                        class="rounded"
                    >
                        <a-select-option v-for="r in roles" :key="r.id" :value="r.name" :label="r.name">
                            {{ r.name }}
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
                :scroll="{ x: 2200 }"
                size="small"
                bordered
            >
                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'code'">
                        <a-input v-model:value="record.code" size="small" class="rounded font-mono" />
                    </template>
                    <template v-if="column.key === 'name_kh'">
                        <div class="flex gap-1">
                            <a-input v-model:value="record.last_name_khmer" size="small" placeholder="ត្រកូល" class="rounded" />
                            <a-input v-model:value="record.first_name_khmer" size="small" placeholder="ឈ្មោះ" class="rounded font-bold" />
                        </div>
                    </template>
                    <template v-if="column.key === 'name_en'">
                        <div class="flex gap-1">
                            <a-input v-model:value="record.latin_last_name" size="small" placeholder="Last" class="rounded" />
                            <a-input v-model:value="record.latin_first_name" size="small" placeholder="First" class="rounded font-bold uppercase" />
                        </div>
                    </template>
                    <template v-if="column.key === 'email'">
                        <a-input v-model:value="record.email" size="small" class="rounded" />
                    </template>
                    <template v-if="column.key === 'gender'">
                        <a-select v-model:value="record.gender" size="small" style="width: 100%" class="rounded">
                            <a-select-option value="male">ប្រុស (Male)</a-select-option>
                            <a-select-option value="female">ស្រី (Female)</a-select-option>
                        </a-select>
                    </template>
                    <template v-if="column.key === 'dob'">
                        <a-input v-model:value="record.dob" size="small" placeholder="YYYY-MM-DD" class="rounded" />
                    </template>
                    <template v-if="column.key === 'phone'">
                        <a-input v-model:value="record.phone" size="small" class="rounded" />
                    </template>
                    <template v-if="column.key === 'position'">
                        <a-select v-model:value="record.position" size="small" style="width: 100%" class="rounded">
                            <a-select-option value="rector">សាកលវិទ្យាធិការ (Rector)</a-select-option>
                            <a-select-option value="vice_rector">សាកលវិទ្យាធិការរង (Vice Rector)</a-select-option>
                            <a-select-option value="dean">ព្រឹទ្ធបុរស (Dean)</a-select-option>
                            <a-select-option value="head_of_department">ប្រធានដេប៉ាតឺម៉ង់ (Head of Dept)</a-select-option>
                            <a-select-option value="teacher">គ្រូបង្រៀន (Teacher)</a-select-option>
                        </a-select>
                    </template>
                    <template v-if="column.key === 'department'">
                        <a-select 
                            v-model:value="record.departments_id" 
                            size="small" 
                            style="width: 100%" 
                            show-search
                            placeholder="ជ្រើសរើសដេប៉ាតឺម៉ង់"
                            class="rounded font-bold"
                            @change="(val) => {
                                const dept = departments.find(d => d.id === val)
                                if (dept) record.department_name = dept.name
                            }"
                        >
                            <a-select-option v-for="d in departments" :key="d.id" :value="d.id">
                                {{ d.name }}
                            </a-select-option>
                        </a-select>
                    </template>
                    <template v-if="column.key === 'role'">
                        <a-select 
                            v-model:value="record.role" 
                            size="small" 
                            style="width: 100%" 
                            show-search
                            placeholder="តួនាទីគណនី"
                            class="rounded"
                        >
                            <a-select-option v-for="r in roles" :key="r.id" :value="r.name">
                                {{ r.name }}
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

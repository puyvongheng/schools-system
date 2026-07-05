<script setup>
import { ref, watch, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { useI18n } from 'vue-i18n'
import { InboxOutlined, CloudUploadOutlined, TableOutlined, CheckCircleOutlined, DownloadOutlined, CloseCircleOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    open: Boolean,
    filters: {
        type: Object,
        default: () => ({})
    },
    exportExcelUrl: String,
})

const emit = defineEmits(['update:open', 'success'])
const { t } = useI18n()

const loading = ref(false)
const finalLoading = ref(false)
const fileList = ref([])
const previewData = ref([])
const showPreview = ref(false)
const scoreHeaders = ref([])

watch(() => props.open, (val) => {
    if (!val) {
        fileList.value = []
        previewData.value = []
        showPreview.value = false
        scoreHeaders.value = []
    }
})

const modalWidth = computed(() => showPreview.value ? '95%' : '600px')

const handleCancel = () => {
    emit('update:open', false)
}

const beforeUpload = (file) => {
    const isExcel = file.type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' || file.type === 'application/vnd.ms-excel'
    if (!isExcel) {
        message.error(t('msg_upload_excel_only') || 'You can only upload Excel files!')
    }
    const isLt10M = file.size / 1024 / 1024 < 10
    if (!isLt10M) {
        message.error(t('msg_file_too_large_10mb') || 'File must be smaller than 10MB!')
    }
    return false // Prevent automatic upload
}

const handleChange = (info) => {
    let resFileList = [...info.fileList]
    resFileList = resFileList.slice(-1) // Keep only the last uploaded file
    fileList.value = resFileList
    if (resFileList.length > 0) {
        handlePreview()
    }
}

const handleRemove = () => {
    fileList.value = []
}

// 1. Get Preview data from Excel
const handlePreview = async () => {
    if (fileList.value.length === 0) {
        message.warning(t('ph_select_file') || 'Please select a file first.')
        return
    }

    const formData = new FormData()
    formData.append('file', fileList.value[0].originFileObj)
    formData.append('academic_year_id', props.filters.academic_year_id || '')
    formData.append('semester_id', props.filters.semester_id || '')
    formData.append('major_degree_level_id', props.filters.major_degree_level_id || '')
    formData.append('subject_id', props.filters.subject_id || '')
    if (props.filters.generation_id) formData.append('generation_id', props.filters.generation_id)
    if (props.filters.year_level) formData.append('year_level', props.filters.year_level)
    if (props.filters.shift_id) formData.append('shift_id', props.filters.shift_id)

    loading.value = true
    try {
        const res = await axios.post(route('educational.scores.import-preview'), formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        })

        if (res.data.success) {
            previewData.value = res.data.data.rows
            scoreHeaders.value = res.data.data.headers
            showPreview.value = true
            message.success(t('msg_excel_parsed_success') || `Parsed ${previewData.value.length} student records for preview! ✅`)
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

// 2. Final Submit edited rows to DB
const handleFinalImport = async () => {
    const validRows = previewData.value.filter(r => r.is_valid)
    if (validRows.length === 0) {
        message.warning(t('msg_no_valid_rows') || 'No valid student records to import.')
        return
    }

    finalLoading.value = true
    try {
        const res = await axios.post(route('educational.scores.import-final'), {
            subject_id: props.filters.subject_id,
            semester_id: props.filters.semester_id,
            rows: validRows
        })

        if (res.data.success) {
            message.success(res.data.message || 'Scores imported successfully!')
            emit('success')
            emit('update:open', false)
        } else {
            message.error(res.data.message || 'Failed to save scores.')
        }
    } catch (error) {
        console.error(error)
        message.error(error.response?.data?.message || 'An error occurred during final import.')
    } finally {
        finalLoading.value = false
    }
}

// Columns definition for the preview table
const columns = computed(() => {
    const cols = [
        { title: '#', key: 'index', align: 'center', width: 60 },
        { title: t('code') || 'Code', dataIndex: 'code', key: 'code', width: 120 },
        { title: t('name') || 'Name', key: 'name', width: 180 },
        { title: t('gender') || 'Gender', dataIndex: 'gender', key: 'gender', align: 'center', width: 80 }
    ]

    scoreHeaders.value.forEach(h => {
        cols.push({
            title: `${h.name} (${Math.round(h.max_score)})`,
            key: `type_${h.id}`,
            dataIndex: `type_${h.id}`,
            align: 'center',
            isScoreColumn: true,
            scoreTypeId: h.id
        })
    })

    cols.push({
        title: t('status') || 'Status',
        key: 'status',
        align: 'center',
        width: 120
    })

    return cols
})
</script>

<template>
    <a-modal
        :open="open"
        :title="t('import_scores_title') || 'នាំចូលពិន្ទុពី Excel'"
        @cancel="handleCancel"
        :footer="null"
        :width="modalWidth"
        centered
        destroyOnClose
    >
        <!-- Standard File Upload Container -->
        <div v-if="!showPreview" class="p-6">
            <div class="mb-4 text-center">
                <a-button type="dashed" :href="exportExcelUrl" target="_blank" class="w-full sm:w-auto">
                    <DownloadOutlined /> {{ t('download_import_template') || 'ទាញយកគំរូទិន្នន័យ (Excel Template)' }}
                </a-button>
                <div class="mt-2 text-xs text-gray-400">
                    * ប្រព័ន្ធនឹងទាញយកបញ្ជីឈ្មោះសិស្សនៃថ្នាក់ដែលបានជ្រើសរើសរួចជាស្រេច ដើម្បីឲ្យអ្នកងាយស្រួលបំពេញពិន្ទុ។
                </div>
            </div>

            <a-upload-dragger
                v-model:fileList="fileList"
                name="file"
                :before-upload="beforeUpload"
                @change="handleChange"
                @remove="handleRemove"
                :max-count="1"
            >
                <p class="ant-upload-drag-icon">
                    <InboxOutlined style="color: #1890ff;" />
                </p>
                <p class="ant-upload-text">ចុច ឬអូសឯកសារ Excel មកទីនេះដើម្បីបញ្ចូល</p>
                <p class="ant-upload-hint">គាំទ្រតែឯកសារ Excel (.xlsx, .xls) ទំហំតូចជាង 10MB ប៉ុណ្ណោះ</p>
            </a-upload-dragger>

            <div class="mt-6 flex justify-end gap-3">
                <a-button @click="handleCancel">{{ t('cancel') }}</a-button>
                <a-button 
                    type="primary" 
                    :loading="loading" 
                    :disabled="fileList.length === 0"
                    @click="handlePreview"
                >
                    <CloudUploadOutlined /> {{ t('preview_data') || 'ពិនិត្យទិន្នន័យ' }}
                </a-button>
            </div>
        </div>

        <!-- Preview Interactive Container -->
        <div v-else class="py-4">
            <div class="mb-4 flex justify-between items-center bg-blue-50 p-3 rounded border border-blue-100">
                <div class="text-sm text-blue-800">
                    <TableOutlined /> {{ t('review_import_changes') || 'ពិនិត្យ និងផ្ទៀងផ្ទាត់ទិន្នន័យពិន្ទុមុនពេលរក្សាទុក៖' }}
                </div>
                <div class="text-xs text-gray-500">
                    <span class="inline-block w-3 h-3 bg-green-500 rounded-full mr-1"></span> បៃតង = ពិន្ទុកើន (+) 
                    <span class="inline-block w-3 h-3 bg-red-500 rounded-full ml-2 mr-1"></span> ក្រហម = ពិន្ទុថយចុះ (-)
                </div>
            </div>

            <!-- Preview Data Table -->
            <a-table
                :columns="columns"
                :data-source="previewData"
                row-key="enrollment_id"
                bordered
                :pagination="{ pageSize: 10 }"
                :scroll="{ x: 'max-content', y: 400 }"
            >
                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'index'">
                        {{ index + 1 }}
                    </template>

                    <template v-if="column.key === 'name'">
                        <div class="flex flex-col">
                            <span class="font-bold text-xs">{{ record.name }}</span>
                            <span class="text-[10px] text-gray-400 italic">{{ record.latin_name }}</span>
                        </div>
                    </template>

                    <!-- Score Value with Positive/Negative tags -->
                    <template v-if="column.isScoreColumn">
                        <div v-if="record.scores[`type_${column.scoreTypeId}`]" class="flex flex-col items-center">
                            <!-- New score value -->
                            <span :class="['font-bold', record.scores[`type_${column.scoreTypeId}`].error ? 'text-red-500' : '']">
                                {{ record.scores[`type_${column.scoreTypeId}`].new !== null ? record.scores[`type_${column.scoreTypeId}`].new : '—' }}
                            </span>
                            
                            <!-- Difference tag -->
                            <template v-if="!record.scores[`type_${column.scoreTypeId}`].error && record.scores[`type_${column.scoreTypeId}`].new !== null">
                                <a-tag v-if="record.scores[`type_${column.scoreTypeId}`].old === null || record.scores[`type_${column.scoreTypeId}`].old === 0" color="success" class="!text-[9px] !px-1 mt-0.5">
                                    +{{ record.scores[`type_${column.scoreTypeId}`].new }}
                                </a-tag>
                                <a-tag v-else-if="record.scores[`type_${column.scoreTypeId}`].diff > 0" color="success" class="!text-[9px] !px-1 mt-0.5">
                                    +{{ record.scores[`type_${column.scoreTypeId}`].diff }}
                                </a-tag>
                                <a-tag v-else-if="record.scores[`type_${column.scoreTypeId}`].diff < 0" color="error" class="!text-[9px] !px-1 mt-0.5">
                                    {{ record.scores[`type_${column.scoreTypeId}`].diff }}
                                </a-tag>
                            </template>
                            
                            <!-- Error tag -->
                            <a-tag v-if="record.scores[`type_${column.scoreTypeId}`].error" color="error" class="!text-[9px] !px-1 mt-0.5">
                                {{ record.scores[`type_${column.scoreTypeId}`].error }}
                            </a-tag>
                        </div>
                        <span v-else>—</span>
                    </template>

                    <template v-if="column.key === 'status'">
                        <div class="flex items-center justify-center gap-1">
                            <template v-if="record.is_valid">
                                <CheckCircleOutlined class="text-green-500 text-base" />
                                <span class="text-xs text-green-600">ត្រឹមត្រូវ</span>
                            </template>
                            <template v-else>
                                <a-tooltip :title="record.errors.join(', ')">
                                    <CloseCircleOutlined class="text-red-500 text-base" />
                                    <span class="text-xs text-red-600 cursor-pointer underline">មានកំហុស</span>
                                </a-tooltip>
                            </template>
                        </div>
                    </template>
                </template>
            </a-table>

            <div class="mt-6 flex justify-end gap-3">
                <a-button @click="showPreview = false">{{ t('back') || 'ថយក្រោយ' }}</a-button>
                <a-button 
                    type="primary" 
                    :loading="finalLoading" 
                    :disabled="previewData.filter(r => r.is_valid).length === 0"
                    @click="handleFinalImport"
                >
                    <CheckCircleOutlined /> {{ t('confirm_import') || 'រក្សាទុកការនាំចូល' }}
                </a-button>
            </div>
        </div>
    </a-modal>
</template>

<style scoped>
:deep(.ant-upload-drag) {
    border-radius: 8px;
    background: #fafafa;
}
</style>

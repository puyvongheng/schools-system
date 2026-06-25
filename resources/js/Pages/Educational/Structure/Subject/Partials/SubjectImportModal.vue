<script setup>
import { ref, watch } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { useI18n } from 'vue-i18n'
import { InboxOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    open: Boolean,
})

const emit = defineEmits(['update:open', 'success'])
const { t } = useI18n()

const loading = ref(false)
const fileList = ref([])

watch(() => props.open, (val) => {
    if (!val) {
        fileList.value = []
    }
})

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

const handleUpload = async () => {
    if (fileList.value.length === 0) {
        message.warning('Please select a file first.')
        return
    }

    const formData = new FormData()
    formData.append('file', fileList.value[0].originFileObj)

    loading.value = true
    try {
        const res = await axios.post('/educational/subjects/import', formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        })

        if (res.data.success) {
            message.success(res.data.message || 'Subjects imported successfully!')
            emit('success')
            emit('update:open', false)
        } else {
            message.error(res.data.message || 'Failed to import subjects.')
        }
    } catch (error) {
        console.error(error)
        message.error(error.response?.data?.message || 'An error occurred during import.')
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <a-modal
        :open="open"
        :title="t('import_excel') || 'Import Subjects via Excel'"
        @cancel="handleCancel"
        :footer="null"
    >
        <div class="mb-4 text-center">
            <p>Please use the correct Excel template to import subjects.</p>
            <a-button type="link" href="/educational/subjects/export-template" target="_blank">
                Download Template
            </a-button>
        </div>
        
        <a-upload-dragger
            v-model:fileList="fileList"
            name="file"
            :multiple="false"
            :before-upload="beforeUpload"
            @change="handleChange"
            @remove="handleRemove"
            accept=".xlsx,.xls"
        >
            <p class="ant-upload-drag-icon">
                <inbox-outlined></inbox-outlined>
            </p>
            <p class="ant-upload-text">Click or drag file to this area to upload</p>
            <p class="ant-upload-hint">Support for a single upload. Only .xlsx and .xls files are allowed.</p>
        </a-upload-dragger>

        <div class="flex justify-end gap-2 mt-6">
            <a-button @click="handleCancel">{{ t('cancel') }}</a-button>
            <a-button type="primary" :loading="loading" @click="handleUpload" style="background-color: #52c41a;">
                {{ t('upload') || 'Upload & Import' }}
            </a-button>
        </div>
    </a-modal>
</template>

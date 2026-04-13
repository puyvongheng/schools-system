<template>
    <a-modal 
        :open="open" 
        @update:open="$emit('update:open', $event)"
        title="បង់ប្រាក់ (Make Payment)" 
        :footer="null"
        destroyOnClose
        centered
    >
        <div class="p-2" v-if="registration">
            <div class="mb-4 p-3 bg-green-50 rounded  ">
                <div class="flex justify-between items-center">
                    <span class="text-sm">កំពុងបង់សម្រាប់: <strong>{{ registration.academic_year?.name }}</strong></span>
                    <span class="text-sm">នៅសល់: <strong class="text-red-600">{{ formatNumber(registration.balance) }}</strong></span>
                </div>
            </div>

            <a-form layout="vertical">
                <a-row :gutter="12">
                    <a-col :span="12">
                        <a-form-item label="ចំនួនទឹកប្រាក់បង់">
                            <a-input-number v-model:value="form.amount_paid" :min="0" style="width: 100%" size="large" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="វិធីសាស្ត្របង់ប្រាក់">
                            <a-select v-model:value="form.payment_method" placeholder="ជ្រើសរើស" size="large">
                                <a-select-option v-for="pm in paymentMethods" :key="pm.id" :value="pm.name">
                                    {{ pm.name }} ({{ pm.account_info }})
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item label="លេខយោង ឬកូដប្រតិបត្តិការ (Reference)">
                    <a-input v-model:value="form.transaction_ref" placeholder="ឧទាហរណ៍: ABA-123456" size="large" />
                </a-form-item>

                <a-form-item label="រូបភាពវិក្កយបត្រ (Receipt Image)">
                    <a-upload
                        list-type="picture-card"
                        :file-list="fileList"
                        :before-upload="beforeUpload"
                        @change="handleFileChange"
                        :max-count="1"
                    >
                        <div v-if="fileList.length < 1">
                            <PlusOutlined />
                            <div style="margin-top: 8px">អាប់ឡូត</div>
                        </div>
                    </a-upload>
                </a-form-item>

                <a-form-item label="ចំណាំ (Remarks)">
                    <a-textarea v-model:value="form.remarks" :rows="2" placeholder="ព័ត៌មានបន្ថែម..." />
                </a-form-item>

                <div class="flex justify-end gap-2 mt-4">
                    <a-button @click="$emit('update:open', false)">បោះបង់</a-button>
                    <a-button type="primary" @click="$emit('submit')" :loading="loading" :disabled="!form.amount_paid">
                        <template #icon><DollarOutlined /></template>
                        បញ្ជាក់ការបង់ប្រាក់ (Confirm Pay)
                    </a-button>
                </div>
            </a-form>
        </div>
    </a-modal>
</template>

<script setup>
import { ref } from 'vue'
import { PlusOutlined, DollarOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    open: { type: Boolean, required: true },
    registration: { type: Object, default: null },
    form: { type: Object, required: true },
    paymentMethods: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false }
})

const emit = defineEmits(['update:open', 'submit', 'update:file'])

const fileList = ref([])

const handleFileChange = (info) => {
    fileList.value = info.fileList
    if(info.file.status === 'removed') {
        emit('update:file', null)
    }
}

const beforeUpload = (file) => {
    emit('update:file', file)
    return false // Prevent auto upload
}

const formatNumber = (num) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
    }).format(num || 0)
}
</script>

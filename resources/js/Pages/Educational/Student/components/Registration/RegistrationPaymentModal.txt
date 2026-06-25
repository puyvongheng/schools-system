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
                            <a-select v-model:value="form.payment_method_id" placeholder="ជ្រើសរើស" size="large">
                                <a-select-option v-for="pm in paymentMethods" :key="pm.id" :value="pm.id">
                                    {{ pm.name }} ({{ pm.account_info }})
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <!-- 👛 Wallet Balance Info -->
                <div v-if="paymentMethods.find(m => m.id === form.payment_method_id)?.slug?.toLowerCase().includes('wallet')" class="mb-4 animate-fade-in">
                    <div :class="['p-4 rounded-2xl border flex justify-between items-center', 
                                walletBalance >= form.amount_paid ? 'bg-blue-50 border-blue-100' : 'bg-red-50 border-red-100']">
                        <div class="flex items-center gap-3">
                            <div :class="['w-10 h-10 rounded-xl flex items-center justify-center', 
                                        walletBalance >= form.amount_paid ? 'bg-blue-100 text-blue-600' : 'bg-red-100 text-red-600']">
                                <WalletOutlined />
                            </div>
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider opacity-60">សមតុល្យក្នុងកាបូប (Wallet Balance)</div>
                                <div :class="['text-lg font-black', walletBalance >= form.amount_paid ? 'text-slate-800' : 'text-red-600']">
                                    {{ formatNumber(walletBalance) }}
                                </div>
                            </div>
                        </div>
                        <div v-if="walletBalance < form.amount_paid" class="text-right">
                            <div class="text-red-500 font-bold text-xs uppercase">សមតុល្យមិនគ្រប់គ្រាន់</div>
                            <div class="text-red-400 text-[10px]">Short by {{ formatNumber(form.amount_paid - walletBalance) }}</div>
                        </div>
                        <div v-else class="text-right">
                            <div class="text-blue-500 font-bold text-xs uppercase text-right">សមតុល្យគ្រប់គ្រាន់</div>
                            <div class="text-blue-400 text-[10px]">Fast payment enabled</div>
                        </div>
                    </div>
                </div>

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
import { PlusOutlined, DollarOutlined, WalletOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    open: { type: Boolean, required: true },
    registration: { type: Object, default: null },
    form: { type: Object, required: true },
    paymentMethods: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    walletBalance: { type: Number, default: 0 }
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







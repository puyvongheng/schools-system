<script setup>
import { ref, onMounted } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    BarcodeOutlined, 
    UserOutlined, 
    CheckCircleOutlined,
    HistoryOutlined,
    ScanOutlined,
    InfoCircleOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    users: Array
})

const barcodeInput = ref(null)
const history = ref([])

const form = useForm({
    user_id: undefined,
    barcode: ''
})

onMounted(() => {
    barcodeInput.value?.focus()
})

const submit = () => {
    if (!form.user_id) return message.warning(t('msg_select_student') || 'Please select a student')
    if (!form.barcode) return message.warning(t('msg_scan_barcode') || 'Please scan a book barcode')

    form.post(route('lms.borrows.store'), {
        onSuccess: () => {
            message.success(t('msg_checkout_success') || 'Check-out successful')
            
            const student = props.users.find(u => u.id === form.user_id)?.name
            history.value.unshift({ 
                title: `Book ${form.barcode} checked out`, 
                student, 
                time: new Date().toLocaleTimeString() 
            })
            
            form.barcode = ''
            barcodeInput.value?.focus()
        },
        onError: (err) => {
            const errorMsg = Object.values(err)[0]
            message.error(errorMsg || t('msg_checkout_failed') || 'Failed to check out')
        }
    })
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('admin_checkout') || 'Admin Checkout'">
        <PageHeader 
            :title="t('library_checkout') || 'Library Checkout'" 
            :sub-title="t('checkout_subtitle') || 'Process book loans for students and members'"
        />

        <div class="max-w-4xl mx-auto pt-4">
            <a-row :gutter="24">
                <!-- CHECKOUT FORM -->
                <a-col :xs="24" :lg="15">
                    <a-card class="border-0 shadow-sm rounded-4 mb-6" :body-style="{ padding: '32px' }">
                        <a-form layout="vertical" @finish="submit">
                            <div class="flex items-center gap-2 mb-6">
                                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                    <UserOutlined />
                                </div>
                                <span class="text-sm font-black text-gray-400 uppercase tracking-wider">{{ t('member_selection') || 'Member Selection' }}</span>
                            </div>

                            <a-form-item :label="t('select_student_member')" required>
                                <a-select
                                    v-model:value="form.user_id"
                                    show-search
                                    :placeholder="t('search_member_placeholder') || 'Search by name or email'"
                                    option-filter-prop="label"
                                    size="large"
                                    class="rounded-4 overflow-hidden"
                                >
                                    <a-select-option v-for="user in users" :key="user.id" :value="user.id" :label="user.name">
                                        <div class="flex justify-between items-center py-1">
                                            <span class="font-bold text-gray-800">{{ user.name }}</span>
                                            <span class="text-[10px] text-gray-400 font-black uppercase tracking-tight">{{ user.email }}</span>
                                        </div>
                                    </a-select-option>
                                </a-select>
                            </a-form-item>

                            <div class="h-px bg-gray-100 my-8"></div>

                            <div class="flex items-center gap-2 mb-6">
                                <div class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center">
                                    <BarcodeOutlined />
                                </div>
                                <span class="text-sm font-black text-gray-400 uppercase tracking-wider">{{ t('book_scanning') || 'Book Scanning' }}</span>
                            </div>

                            <a-form-item :label="t('scan_barcode')" required>
                                <div class="flex gap-2">
                                    <a-input 
                                        v-model:value="form.barcode" 
                                        :placeholder="t('barcode_placeholder') || 'Scan or type book barcode...'" 
                                        size="large" 
                                        class="rounded-4 flex-1 font-mono font-bold tracking-widest text-blue-600 border-2"
                                        ref="barcodeInput"
                                    >
                                        <template #prefix><ScanOutlined class="text-gray-300" /></template>
                                    </a-input>
                                    <a-button 
                                        type="primary" 
                                        size="large" 
                                        @click="submit" 
                                        :loading="form.processing"
                                        class="rounded-4 px-8 font-bold h-[45px] flex items-center gap-2"
                                    >
                                        <CheckCircleOutlined />
                                        {{ t('checkout') || 'Checkout' }}
                                    </a-button>
                                </div>
                            </a-form-item>

                            <div class="mt-4 p-4 bg-blue-50/50 rounded-4 border border-blue-100 flex items-start gap-3">
                                <InfoCircleOutlined class="text-blue-500 mt-0.5" />
                                <span class="text-[11px] text-blue-700 leading-normal">
                                    {{ t('checkout_tip') || 'Pro tip: You can keep the same student selected to scan multiple books for bulk checkout. The barcode field will auto-focus after each success.' }}
                                </span>
                            </div>
                        </a-form>
                    </a-card>
                </a-col>

                <!-- HISTORY SIDEBAR -->
                <a-col :xs="24" :lg="9">
                    <div class="text-[10px] text-gray-400 font-black uppercase tracking-widest px-1 mb-4 flex items-center gap-2">
                        <HistoryOutlined />
                        {{ t('recent_sessions') || 'Recent Sessions' }}
                    </div>
                    
                    <a-card class="border-0 shadow-sm rounded-4 overflow-hidden" :body-style="{ padding: 0 }">
                        <div v-if="!history.length" class="p-12 flex flex-col items-center justify-center text-gray-300 opacity-50">
                            <HistoryOutlined class="text-4xl mb-2" />
                            <span class="text-[10px] font-black uppercase">{{ t('no_activity_yet') }}</span>
                        </div>
                        
                        <a-list v-else size="middle" class="checkout-history">
                            <a-list-item v-for="(h, i) in history" :key="i" class="p-4 border-b border-gray-50 last:border-0 hover:bg-gray-50/50 transition-colors">
                                <a-list-item-meta>
                                    <template #title>
                                        <div class="text-[11px] font-black text-gray-800 leading-tight">{{ h.title }}</div>
                                    </template>
                                    <template #description>
                                        <div class="flex flex-col gap-0.5 mt-1">
                                            <span class="text-[10px] text-blue-600 font-bold uppercase">{{ h.student }}</span>
                                            <span class="text-[9px] text-gray-400">{{ h.time }}</span>
                                        </div>
                                    </template>
                                    <template #avatar>
                                        <div class="w-8 h-8 rounded-full bg-green-50 text-green-600 flex items-center justify-center text-xs">
                                            <CheckCircleOutlined />
                                        </div>
                                    </template>
                                </a-list-item-meta>
                            </a-list-item>
                        </a-list>
                    </a-card>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 12px; }
:deep(.ant-input-affix-wrapper-lg) { padding: 8px 16px; }
:deep(.ant-select-single.ant-select-lg .ant-select-selector) { border-radius: 12px !important; }
.checkout-history :deep(.ant-list-item-meta-avatar) { margin-right: 12px !important; }
</style>







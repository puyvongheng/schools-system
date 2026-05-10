<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    DollarOutlined, 
    CalendarOutlined, 
    PlusOutlined,
    EditOutlined,
    CheckCircleOutlined
} from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    academicYears: Array,
    prices: Array
})

const priceModal = reactive({ visible: false, edit: false })
const priceForm = reactive({
    academic_year_id: null,
    fee_name: 'Administration Fee',
    amount: 10
})

const showPriceModal = (price = null) => {
    if (price) {
        priceModal.edit = true
        priceForm.academic_year_id = price.academic_year_id
        priceForm.fee_name = price.fee_name
        priceForm.amount = price.amount
    } else {
        priceModal.edit = false
        priceForm.academic_year_id = null
        priceForm.fee_name = 'Administration Fee'
        priceForm.amount = 10
    }
    priceModal.visible = true
}

const handlePriceSubmit = () => {
    router.post(route('educational.dms.prices.store'), priceForm, {
        onSuccess: () => priceModal.visible = false
    })
}

const columns = [
    { title: t('academic_year'), key: 'ay' },
    { title: t('fee_name'), key: 'fee_name' },
    { title: t('amount'), key: 'amount', align: 'right' },
    { title: t('action'), key: 'action', align: 'center', width: 100 },
]
</script>

<template>
    <AuthenticatedLayout :header-title="t('dormitory_pricing') || 'Dormitory Pricing'">
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader :title="t('stay_prices_management_kh') || 'គ្រប់គ្រងតម្លៃស្នាក់នៅ (Prices Management)'">
                <template #extra>
                    <button @click="showPriceModal()"
                        class="flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary text-white font-black text-sm transition-all hover:scale-105 active:scale-95 shadow-lg shadow-primary/30"
                        :style="{ background: token.colorPrimary }">
                        <PlusOutlined />
                        {{ t('set_new_price') || 'Set New Price' }}
                    </button>
                </template>
            </PageHeader>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-stretch">
                <!-- Info Card -->
                <div class="md:col-span-4">
                    <div class="relative h-full p-10 rounded-[2.5rem] bg-primary overflow-hidden shadow-2xl shadow-primary/20 flex flex-col justify-center"
                        :style="{ background: token.colorPrimary }">
                        <div class="relative z-10 space-y-6">
                            <h4 class="text-2xl font-black text-white m-0">Pricing Rules</h4>
                            <p class="text-sm font-bold text-white/80 leading-loose">
                                Set administration fees for each academic year. These fees are automatically applied when a student checks in.
                            </p>
                            <div class="flex items-center gap-3 py-4 px-6 rounded-2xl bg-white/10 backdrop-blur-sm border border-white/10 w-fit">
                                <CheckCircleOutlined class="text-emerald-400" />
                                <span class="text-xs font-black text-white uppercase tracking-widest">Auto-applied on check-in</span>
                            </div>
                        </div>
                        <DollarOutlined class="absolute -bottom-10 -right-10 text-[180px] text-white opacity-10 rotate-12" />
                    </div>
                </div>

                <!-- Table -->
                <div class="md:col-span-8">
                    <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden h-full">
                        <a-table 
                            :dataSource="prices" 
                            :columns="columns" 
                            size="middle"
                            :pagination="false"
                            class="premium-table"
                        >
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'ay'">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-blue-500/10 text-blue-500 shadow-sm">
                                            <CalendarOutlined />
                                        </div>
                                        <span class="text-sm font-black text-slate-900 dark:text-white">{{ record.academic_year?.name }}</span>
                                    </div>
                                </template>
                                <template v-else-if="column.key === 'fee_name'">
                                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ record.fee_name }}</span>
                                </template>
                                <template v-else-if="column.key === 'amount'">
                                    <div class="flex items-center justify-end gap-1.5 px-4 py-1 rounded-2xl bg-primary/10 text-primary w-fit ml-auto"
                                        :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                        <span class="text-base font-black leading-none">${{ record.amount }}</span>
                                    </div>
                                </template>
                                <template v-else-if="column.key === 'action'">
                                    <button @click="showPriceModal(record)"
                                        class="w-10 h-10 rounded-xl flex items-center justify-center bg-slate-100 dark:bg-white/10 text-slate-400 hover:text-primary transition-all">
                                        <EditOutlined />
                                    </button>
                                </template>
                            </template>
                        </a-table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Price Modal -->
        <a-modal v-model:open="priceModal.visible" :title="priceModal.edit ? t('edit_price') : t('set_price')" @ok="handlePriceSubmit" centered class="premium-modal">
            <div class="py-6 space-y-8">
                <a-form layout="vertical" class="space-y-6">
                    <a-form-item :label="t('academic_year')" required>
                        <a-select v-model:value="priceForm.academic_year_id" :placeholder="t('select_year')" class="w-full">
                            <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                                {{ ay.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                    <a-form-item :label="t('fee_name')" required>
                        <a-input v-model:value="priceForm.fee_name" class="!rounded-xl" size="large" />
                    </a-form-item>
                    <a-form-item :label="t('amount_usd')" required>
                        <a-input-number v-model:value="priceForm.amount" :min="0" :step="0.01" class="w-full !rounded-xl" size="large" prefix="$" />
                    </a-form-item>
                </a-form>
            </div>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.ant-table-thead > tr > th) {
    @apply !bg-slate-50 dark:!bg-slate-800/50 !text-slate-400 !font-black !text-[10px] !uppercase !tracking-widest !border-b dark:!border-slate-800;
}
:deep(.ant-table-row) {
    @apply hover:!bg-slate-50/50 dark:hover:!bg-white/5;
}
:deep(.ant-table-cell) {
    @apply dark:!text-slate-300 dark:!border-slate-800 !py-6;
}

:deep(.ant-select-selector) {
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}

:deep(.ant-modal-content) {
    @apply !rounded-[3rem] !p-8 dark:!bg-antdark;
}
:deep(.ant-modal-header) {
    @apply !p-0 !mb-4 dark:!bg-antdark dark:!border-slate-800;
}
:deep(.ant-modal-title) {
    @apply !text-xl !font-black dark:!text-white;
}

:deep(.ant-form-item-label label) {
    @apply !text-[10px] !font-black !text-slate-400 !uppercase !tracking-widest;
}
</style>







<script setup>
import { ref, reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    DollarCircleOutlined,
    EditOutlined,
    FileTextOutlined,
    ThunderboltOutlined,
    CloudOutlined,
    CalendarOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    utilities: Array,
    billingRecords: Array,
    dormitories: Array
})

const utilityModal = reactive({ visible: false })
const utilityForm = reactive({ name: '', rate_per_unit: 0 })

const getRate = (name) => props.utilities.find(u => u.name === name)?.rate_per_unit || 0
const formatDate = (date) => date ? dayjs(date).format('DD MMM YYYY, HH:mm') : '-'

const showUtilityEdit = (name) => {
    utilityForm.name = name
    utilityForm.rate_per_unit = getRate(name)
    utilityModal.visible = true
}

const handleUtilitySubmit = () => {
    router.post(route('educational.dms.utilities.update'), utilityForm, { 
        onSuccess: () => {
            utilityModal.visible = false
            message.success(t('msg_rate_updated') || 'Rate updated successfully')
        }
    })
}

const columns = [
    { title: t('room'), key: 'room', fixed: 'left' },
    { title: t('month_year'), dataIndex: 'month_year', align: 'center' },
    { title: t('electricity_units'), dataIndex: 'electricity_units', align: 'center' },
    { title: t('water_units'), dataIndex: 'water_units', align: 'center' },
    { title: t('total_amount'), key: 'total_amount', align: 'right' },
    { title: t('generated_date'), key: 'generated_at', align: 'center' },
]
</script>

<template>
    <AuthenticatedLayout :header-title="t('dormitory_billing') || 'Dormitory Billing'">
        <div class="billing-page py-4 px-3" :style="{ backgroundColor: token.colorBgContainer === '#ffffff' ? '#f4f7fa' : 'transparent' }">
            <PageHeader :title="t('billing_management') || 'Billing Management'" />

            <!-- Main Content Area -->
            <div class="row g-4">
                <!-- Sidebar: Utility Rates -->
                <div class="col-xl-4 col-lg-5">
                    <div class="section-title mb-3 d-flex align-items-center gap-2 text-primary">
                        <ThunderboltOutlined class="fs-5" />
                        <span class="h6 mb-0 fw-bold text-uppercase tracking-wider">{{ t('utility_rates') || 'Utility Rates' }}</span>
                    </div>
                    
                    <div class="row g-3">
                        <!-- Electricity Card -->
                        <div class="col-12">
                            <div class="card border-0 shadow-sm premium-card electricity-gradient h-100">
                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-4">
                                        <div class="icon-box-modern bg-warning-subtle text-warning">
                                            <ThunderboltOutlined />
                                        </div>
                                        <a-button type="text" class="btn-edit-modern shadow-none" @click="showUtilityEdit('Electricity')">
                                            <EditOutlined /> {{ t('edit') }}
                                        </a-button>
                                    </div>
                                    <div class="text-muted small fw-black text-uppercase mb-1" style="letter-spacing: 1px;">{{ t('electricity') }}</div>
                                    <div class="d-flex align-items-baseline gap-2">
                                        <div class="h2 mb-0 fw-black text-dark">${{ getRate('Electricity') }}</div>
                                        <div class="text-secondary small">/ unit</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Water Card -->
                        <div class="col-12">
                            <div class="card border-0 shadow-sm premium-card water-gradient h-100">
                                <div class="card-body p-4 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-4">
                                        <div class="icon-box-modern bg-info-subtle text-info">
                                            <CloudOutlined />
                                        </div>
                                        <a-button type="text" class="btn-edit-modern shadow-none" @click="showUtilityEdit('Water')">
                                            <EditOutlined /> {{ t('edit') }}
                                        </a-button>
                                    </div>
                                    <div class="text-muted small fw-black text-uppercase mb-1" style="letter-spacing: 1px;">{{ t('water') }}</div>
                                    <div class="d-flex align-items-baseline gap-2">
                                        <div class="h2 mb-0 fw-black text-dark">${{ getRate('Water') }}</div>
                                        <div class="text-secondary small">/ unit</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Section: Billing History -->
                <div class="col-xl-8 col-lg-7">
                    <div class="section-title mb-3 d-flex align-items-center gap-2 text-primary">
                        <FileTextOutlined class="fs-5" />
                        <span class="h6 mb-0 fw-bold text-uppercase tracking-wider">{{ t('recent_billing_history') || 'Recent Billing History' }}</span>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden history-card">
                        <div class="card-body p-0">
                            <a-table 
                                :dataSource="billingRecords" 
                                :columns="columns" 
                                :pagination="{ pageSize: 12, showSizeChanger: false }"
                                size="middle"
                                class="modern-ant-table"
                                :row-class-name="() => 'row-hover-effect'"
                            >
                                <template #bodyCell="{ column, record }">
                                    <template v-if="column.key === 'room'">
                                        <div class="d-flex flex-column py-1">
                                            <span class="badge bg-primary-subtle text-primary mb-1 align-self-start rounded-pill px-2" style="font-size: 10px;">{{ record.room?.dormitory?.name }}</span>
                                            <span class="fw-bold text-dark fs-6">Room {{ record.room?.room_number }}</span>
                                        </div>
                                    </template>
                                    <template v-else-if="column.key === 'total_amount'">
                                        <div class="fw-black text-success fs-5 d-flex align-items-center gap-1">
                                            <DollarCircleOutlined style="font-size: 14px;" />
                                            <span>{{ record.total_amount }}</span>
                                        </div>
                                    </template>
                                    <template v-else-if="column.key === 'generated_at'">
                                        <div class="text-secondary small d-flex align-items-center gap-2">
                                            <CalendarOutlined class="text-muted" /> {{ formatDate(record.generated_at) }}
                                        </div>
                                    </template>
                                </template>
                            </a-table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- UTILITY MODAL -->
        <a-modal v-model:open="utilityModal.visible" :title="t('edit_utility_rate')" @ok="handleUtilitySubmit" centered class="premium-modal">
            <div class="mb-4 d-flex align-items-center gap-3 p-3 rounded-4 border" :class="utilityForm.name === 'Electricity' ? 'bg-warning-subtle border-warning' : 'bg-info-subtle border-info'">
                <div class="icon-box-modern shadow-sm" :class="utilityForm.name === 'Electricity' ? 'bg-warning text-white' : 'bg-info text-white'">
                    <ThunderboltOutlined v-if="utilityForm.name === 'Electricity'" />
                    <CloudOutlined v-else />
                </div>
                <div>
                    <div class="fw-bold fs-6" :class="utilityForm.name === 'Electricity' ? 'text-dark' : 'text-dark'">{{ utilityForm.name === 'Electricity' ? t('electricity_rate') : t('water_rate') }}</div>
                    <div class="text-uppercase fw-black small text-muted" style="font-size: 10px; letter-spacing: 0.5px;">{{ t('set_price_per_unit') }}</div>
                </div>
            </div>
            <a-form layout="vertical">
                <a-form-item :label="t('rate_per_unit_usd')" required class="mb-0">
                    <a-input-number v-model:value="utilityForm.rate_per_unit" :min="0" :step="0.01" class="w-100 rounded-3 shadow-none border-secondary-subtle" prefix="$" />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.billing-page {
    min-height: calc(100vh - 80px);
    border-radius: 20px;
    transition: background-color 0.3s ease;
}

.premium-card {
    border-radius: 24px;
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
}

.electricity-gradient {
    background: linear-gradient(145deg, #ffffff, #fffdf2);
    border-left: 5px solid #ffc107 !important;
}

.water-gradient {
    background: linear-gradient(145deg, #ffffff, #f4faff);
    border-left: 5px solid #0dcaf0 !important;
}

.premium-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.05) !important;
}

.history-card {
    background: #ffffff;
}

.icon-box-modern {
    width: 52px;
    height: 52px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.btn-edit-modern {
    color: #adb5bd;
    font-weight: 700;
    font-size: 13px;
}
.btn-edit-modern:hover {
    color: #1677ff;
    background: rgba(22, 119, 255, 0.05);
}

.fw-black { font-weight: 900; }
.tracking-wider { letter-spacing: 1.5px; }
.rounded-4 { border-radius: 20px; }

/* Ant Table Customization */
:deep(.modern-ant-table .ant-table) {
    background: transparent;
}
:deep(.modern-ant-table .ant-table-thead > tr > th) {
    background: #fcfcfc;
    color: #8c8c8c;
    font-weight: 800;
    text-transform: uppercase;
    font-size: 10px;
    letter-spacing: 1px;
    border-bottom: 1px solid #f0f0f0;
}
:deep(.modern-ant-table .ant-table-tbody > tr > td) {
    border-bottom: 1px solid #f9f9f9;
}
:deep(.row-hover-effect:hover td) {
    background: #f8fbff !important;
}

/* Modal styles */
:deep(.premium-modal .ant-modal-content) {
    border-radius: 24px;
    padding: 24px;
}
:deep(.premium-modal .ant-modal-header) {
    border-bottom: none;
    margin-bottom: 16px;
}
:deep(.premium-modal .ant-modal-title) {
    font-weight: 800;
    font-size: 20px;
}
</style>

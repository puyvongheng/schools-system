<template>
    <AuthenticatedLayout :header-title="$t('គ្រប់គ្រងអន្តេវាសិកដ្ឋាន (Dormitory Management)')">
        <a-page-header
            class="responsive-header"
            style="padding: 0 0 24px 0;"
        >
            <template #title>
                <div class="flex items-center gap-3">
                    <div class="dorm-icon-box" :style="{ background: token.colorPrimaryBg }">
                        <BankOutlined :style="{ color: token.colorPrimary, fontSize: '24px' }" />
                    </div>
                    <a-typography-title :level="4" class="font-moul m-0" :style="{ color: token.colorPrimary }">
                        ការគ្រប់គ្រងអន្តេវាសិកដ្ឋាន
                    </a-typography-title>
                </div>
            </template>
            <template #subTitle>
                (Dormitory Management)
            </template>
            <template #extra>
                <a-space wrap>
                    <a-button type="primary" shape="round" @click="showDormModal">
                        <template #icon><PlusOutlined /></template>
                        បង្កើតអគារថ្មី
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

        <a-layout style="background: transparent; padding: 0;">
            <a-card :bordered="false">

                <!-- Main Tabs Navigation -->
                <a-tabs v-model:activeKey="activeTab" size="large" :tab-bar-gutter="32">
                    <!-- OVERVIEW TAB -->
                    <a-tab-pane key="overview">
                        <template #tab>
                            <a-space><HomeOutlined /> ប្លង់អគារ</a-space>
                        </template>
                        
                        <div v-if="dormitories.length === 0" class="py-12">
                            <a-empty description="មិនទាន់មានអគារនៅឡើយទេ" />
                        </div>

                        <a-row :gutter="[24, 24]" class="mt-4">
                            <a-col v-for="dorm in dormitories" :key="dorm.id" :xs="24" :lg="12" :xl="8">
                                <a-card hoverable class="dorm-card-premium h-full" :body-style="{ padding: '0' }">
                                    <template #title>
                                        <a-space>
                                            <div class="dorm-icon-box" :style="{ background: token.colorPrimaryBg }">
                                                <BankOutlined :style="{ color: token.colorPrimary }" />
                                            </div>
                                            <a-typography-title :level="4" class="m-0">{{ dorm.name }}</a-typography-title>
                                        </a-space>
                                    </template>
                                    <template #extra>
                                        <a-space>
                                            <a-tooltip title="បន្ថែមបន្ទប់">
                                         

                                                <BtnCreate   @click="showRoomModal(dorm)"/>
                                            </a-tooltip>
                                            <a-popconfirm
                                                title="តើអ្នកប្រាកដថាចង់លុបអគារនេះមែនទេ?"
                                                ok-text="យល់ព្រម"
                                                cancel-text="បោះបង់"
                                                @confirm="confirmDeleteDorm(dorm)"
                                            >
                                            <BtnDelete/>
                                       
                                            </a-popconfirm>
                                        </a-space>
                                    </template>

                                    <div class="p-4">
                                        <a-typography-text type="secondary">
                                            <EnvironmentOutlined /> {{ dorm.location || 'គ្មានទីតាំង' }}
                                        </a-typography-text>

                                        <a-divider class="my-4" />

                                        <a-list :dataSource="dorm.rooms" class="room-list custom-scrollbar" style="max-height: 400px; overflow-y: auto;">
                                            <template #renderItem="{ item: room }">
                                                <a-list-item class="px-0">
                                                    <a-card size="small" :bordered="false" class="room-inner-card w-full" :style="{ background: token.colorFillAlter }">
                                                        <div class="flex justify-between items-center mb-4">
                                                            <a-typography-text strong>បន្ទប់: {{ room.room_number }}</a-typography-text>
                                                            <a-button type="link" size="small" @click="showBillModal(room)">
                                                                <template #icon><FileTextOutlined /></template> វិក្កយបត្រ
                                                            </a-button>
                                                        </div>

                                                        <a-space wrap :size="8">
                                                            <div v-for="bed in room.beds" :key="bed.id" class="bed-container">
                                                                <a-tooltip>
                                                                    <template #title v-if="bed.current_assignment">
                                                                        {{ bed.current_assignment.student?.userInformation?.full_name_kh }}
                                                                        <div class="text-xs opacity-80">{{ formatDate(bed.current_assignment.assigned_at) }}</div>
                                                                    </template>
                                                                    <a-badge :dot="bed.current_assignment" :offset="[-5, 5]">
                                                                        <a-avatar
                                                                            shape="square"
                                                                            :size="40"
                                                                            class="cursor-pointer transition-all hover:scale-110"
                                                                            :style="getBedAvatarStyle(bed)"
                                                                            @click="handleBedClick(bed, room)"
                                                                        >
                                                                            <template #icon>
                                                                                <UserOutlined v-if="bed.current_assignment" />
                                                                                <InsertRowAboveOutlined v-else />
                                                                            </template>
                                                                        </a-avatar>
                                                                    </a-badge>
                                                                </a-tooltip>
                                                            </div>
                                                        </a-space>
                                                    </a-card>
                                                </a-list-item>
                                            </template>
                                        </a-list>
                                    </div>
                                </a-card>
                            </a-col>
                        </a-row>
                    </a-tab-pane>

                    <!-- BILLING TAB -->
                    <a-tab-pane key="billing">
                        <template #tab>
                            <a-space><AccountBookOutlined /> វិក្កយបត្រ & សេវា</a-space>
                        </template>

                        <a-row :gutter="24">
                            <!-- Left: Rates -->
                            <a-col :xs="24" :lg="8">
                                <a-divider orientation="left">តម្លៃសេវាប្រើប្រាស់</a-divider>
                                <a-row :gutter="[16, 16]">
                                    <a-col v-for="u in ['Electricity', 'Water']" :key="u" :span="24">
                                        <a-card class="utility-card shadow-sm">
                                            <a-statistic :title="u === 'Electricity' ? 'អគ្គិសនី (Electricity)' : 'ទឹកស្អាត (Water)'" :value="getRate(u)" prefix="$" suffix="/ Unit" :value-style="{ color: token.colorPrimary, fontWeight: 700 }" />
                                            <div class="mt-4 flex justify-end">
                                                <a-button type="link" @click="showUtilityEdit(u)">កែប្រែតម្លៃ</a-button>
                                            </div>
                                        </a-card>
                                    </a-col>
                                </a-row>
                            </a-col>

                            <!-- Right: Table -->
                            <a-col :xs="24" :lg="16">
                                <a-divider orientation="left">ប្រវត្តិវិក្កយបត្របន្ទប់</a-divider>
                                <a-table 
                                    :dataSource="billingRecords" 
                                    :columns="billColumns" 
                                    size="small"
                                    :scroll="{ x: 'max-content' }"
                                    :pagination="{ pageSize: 10 }"
                                >
                                    <template #bodyCell="{ column, record }">
                                        <template v-if="column.key === 'room'">
                                            <a-typography-text strong>{{ record.room?.dormitory?.name }}</a-typography-text>
                                            <a-tag color="blue" class="ml-2">{{ record.room?.room_number }}</a-tag>
                                        </template>
                                        <template v-if="column.key === 'total_amount'">
                                            <a-typography-text type="success" strong>${{ record.total_amount }}</a-typography-text>
                                        </template>
                                        <template v-if="column.key === 'generated_at'">
                                            {{ formatDate(record.generated_at) }}
                                        </template>
                                    </template>
                                </a-table>
                            </a-col>
                        </a-row>
                    </a-tab-pane>

                    <!-- LOGS TAB -->
                    <a-tab-pane key="logs">
                        <template #tab>
                            <a-space><HistoryOutlined /> ប្រវត្តិចេញ-ចូល</a-space>
                        </template>

                        <a-table 
                            :dataSource="logs" 
                            :columns="logColumns" 
                            :pagination="{ pageSize: 15 }"
                            size="small"
:scroll="{ x: 'max-content' }"                        >
                            <template #headerCell="{ title }">
                             {{ title }}
                            </template>
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'student'">
                                    <a-space>
                                        <a-avatar :src="record.student?.userInformation?.profile_photo_url">
                                            <template #icon><UserOutlined /></template>
                                        </a-avatar>
                                        <a-typography-text strong>{{ record.student?.userInformation?.full_name_kh }}</a-typography-text>
                                    </a-space>
                                </template>
                                <template v-if="column.key === 'room'">
                                    {{ record.bed?.room?.dormitory?.name }} - {{ record.bed?.room?.room_number }}
                                    <a-tag color="orange" class="ml-2">គ្រែ: {{ record.bed?.bed_number }}</a-tag>
                                </template>
                                <template v-if="column.key === 'check_in'">
                                    <a-typography-text type="success">{{ formatDate(record.check_in) }}</a-typography-text>
                                </template>
                                <template v-if="column.key === 'check_out'">
                                    <a-tag v-if="record.check_out" color="error">{{ formatDate(record.check_out) }}</a-tag>
                                    <a-tag v-else color="processing">កំពុងស្នាក់នៅ</a-tag>
                                </template>
                            </template>
                        </a-table>
                    </a-tab-pane>
                </a-tabs>
            </a-card>
        </a-layout>

        <!-- MODALS (Data Entry Section) -->
        <a-modal v-model:open="dormModal.visible" title="បង្កើតអគារអន្តេវាសិកដ្ឋាន" @ok="handleDormSubmit" centered>
            <a-form layout="vertical" class="mt-4">
                <a-form-item label="ឈ្មោះអគារ" required>
                    <a-input v-model:value="dormForm.name" placeholder="ឧទាហរណ៍: អគារ ក" />
                </a-form-item>
                <a-form-item label="ទីតាំង">
                    <a-input v-model:value="dormForm.location" placeholder="បញ្ជាក់ពីទីតាំងអគារ" />
                </a-form-item>
            </a-form>
        </a-modal>

        <a-modal v-model:open="roomModal.visible" title="បន្ថែមបន្ទប់" @ok="handleRoomSubmit" centered>
            <a-form layout="vertical" class="mt-4">
                <a-form-item label="លេខបន្ទប់" required>
                    <a-input v-model:value="roomForm.room_number" placeholder="លេខបន្ទប់" />
                </a-form-item>
                <a-form-item label="សមត្ថភាពស្នាក់នៅ (នាក់)" required>
                    <a-input-number v-model:value="roomForm.capacity" :min="1" class="w-full" />
                </a-form-item>
            </a-form>
        </a-modal>

        <a-modal v-model:open="assignModal.visible" title="ចុះឈ្មោះសិស្សចូលស្នាក់នៅ" @ok="handleAssignSubmit" centered>
            <a-form layout="vertical" class="mt-4">
                <a-form-item label="ជ្រើសរើសសិស្ស" required>
                    <a-select 
                        v-model:value="assignForm.student_id" 
                        show-search 
                        placeholder="ស្វែងរកឈ្មោះសិស្ស..."
                        option-filter-prop="label"
                    >
                        <a-select-option v-for="s in students" :key="s.id" :value="s.id" :label="s.userInformation?.full_name_kh">
                            <a-space>
                                <a-avatar size="small" :src="s.userInformation?.profile_photo_url" />
                                {{ s.userInformation?.full_name_kh }} ({{ s.code }})
                            </a-space>
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

        <a-modal v-model:open="utilityModal.visible" :title="'កែប្រែថ្លៃ ' + (utilityForm.name === 'Electricity' ? 'អគ្គិសនី' : 'ទឹកស្អាត')" @ok="handleUtilitySubmit" centered>
            <a-form layout="vertical" class="mt-4">
                <a-form-item label="តម្លៃក្នុងមួយឯកតា ($)" required>
                    <a-input-number v-model:value="utilityForm.rate_per_unit" :min="0" :step="0.1" class="w-full" />
                </a-form-item>
            </a-form>
        </a-modal>

        <a-modal v-model:open="billModal.visible" title="បង្កើតវិក្កយបត្រប្រចាំខែ" @ok="handleBillSubmit" centered width="600px">
            <a-result v-if="billModal.room" :title="'របាយការណ៍បន្ទប់: ' + billModal.room.room_number" status="info" style="padding: 16px 0;">
                <template #extra>
                    <a-form layout="vertical">
                        <a-row :gutter="16">
                            <a-col :span="24">
                                <a-form-item label="សម្រាប់ខែ-ឆ្នាំ (YYYY-MM)" required>
                                    <a-date-picker v-model:value="billMonthYear" picker="month" value-format="YYYY-MM" class="w-full" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                        <a-row :gutter="16">
                            <a-col :span="12">
                                <a-form-item label="អគ្គិសនី (Units)" required>
                                    <a-input-number v-model:value="billForm.electricity_units" :min="0" class="w-full" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="12">
                                <a-form-item label="ទឹក (Units)" required>
                                    <a-input-number v-model:value="billForm.water_units" :min="0" class="w-full" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-form>
                </template>
            </a-result>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, onMounted, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    PlusOutlined, EnvironmentOutlined, DeleteOutlined, 
    HomeOutlined, AccountBookOutlined, HistoryOutlined,
    BankOutlined, PlusSquareOutlined, FileTextOutlined,
    UserOutlined, InsertRowAboveOutlined
} from '@ant-design/icons-vue'


    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    

import AOS from 'aos'
import 'aos/dist/aos.css'
import dayjs from 'dayjs'
import 'dayjs/locale/km'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    dormitories: Array,
    students: Array,
    utilities: Array,
    logs: Array,
    billingRecords: Array
})

const activeTab = ref('overview')

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})

const formatDate = (date) => date ? dayjs(date).format('DD-MMM-YYYY HH:mm') : '-'
const getRate = (name) => props.utilities.find(u => u.name === name)?.rate_per_unit || 0

// Bed Avatar Style logic
const getBedAvatarStyle = (bed) => {
    if (bed.current_assignment) {
        return {
            backgroundColor: token.value.colorSuccessBg,
            border: `2px solid ${token.value.colorSuccess}`,
            color: token.value.colorSuccess
        }
    }
    return {
        backgroundColor: token.value.colorFillSecondary,
        border: `2px dashed ${token.value.colorBorder}`,
        color: token.value.colorTextDescription
    }
}

// Data Entry logic
const dormModal = reactive({ visible: false })
const dormForm = reactive({ name: '', location: '' })
const showDormModal = () => { dormForm.name = ''; dormForm.location = ''; dormModal.visible = true; }
const handleDormSubmit = () => router.post(route('educational.dms.dormitories.store'), dormForm, { onSuccess: () => dormModal.visible = false })

const confirmDeleteDorm = (dorm) => router.delete(route('educational.dms.dormitories.destroy', dorm.id))

const roomModal = reactive({ visible: false, dormId: null })
const roomForm = reactive({ room_number: '', capacity: 2 })
const showRoomModal = (dorm) => { roomModal.dormId = dorm.id; roomForm.room_number = ''; roomModal.visible = true; }
const handleRoomSubmit = () => router.post(route('educational.dms.rooms.store', roomModal.dormId), roomForm, { onSuccess: () => roomModal.visible = false })

const assignModal = reactive({ visible: false, bed: null })
const assignForm = reactive({ student_id: null, bed_id: null })
const handleBedClick = (bed, room) => {
    if (bed.current_assignment) {
        // Use antd's direct Modal for assignments checkout to keep template clean
        import('ant-design-vue').then(({ Modal }) => {
            Modal.confirm({
                title: 'ការបញ្ឈប់ការស្នាក់នៅ',
                content: `តើអ្នកចង់ឱ្យសិស្សចាកចេញពីគ្រែលេខ ${bed.bed_number} មែនទេ?`,
                centered: true,
                onOk: () => router.post(route('educational.dms.assignments.checkout', bed.current_assignment.id))
            })
        })
    } else {
        assignModal.bed = bed
        assignForm.bed_id = bed.id
        assignForm.student_id = null
        assignModal.visible = true
    }
}
const handleAssignSubmit = () => router.post(route('educational.dms.assignments.store'), assignForm, { onSuccess: () => assignModal.visible = false })

const utilityModal = reactive({ visible: false })
const utilityForm = reactive({ name: '', rate_per_unit: 0 })
const showUtilityEdit = (name) => {
    utilityForm.name = name
    utilityForm.rate_per_unit = getRate(name)
    utilityModal.visible = true
}
const handleUtilitySubmit = () => router.post(route('educational.dms.utilities.update'), utilityForm, { onSuccess: () => utilityModal.visible = false })

const billModal = reactive({ visible: false, room: null })
const billMonthYear = ref(dayjs().format('YYYY-MM'))
const billForm = reactive({ room_id: null, month_year: '', electricity_units: 0, water_units: 0 })

watch(billMonthYear, (val) => billForm.month_year = val, { immediate: true })

const showBillModal = (room) => {
    billModal.room = room
    billForm.room_id = room.id
    billModal.visible = true
}
const handleBillSubmit = () => router.post(route('educational.dms.bills.store'), billForm, { onSuccess: () => billModal.visible = false })

// Column Definitions
const logColumns = [
    { title: 'សិស្ស (Student)', key: 'student' },
    { title: 'បន្ទប់ (Dorm/Room)', key: 'room' },
    { title: 'កាលបរិច្ឆេទចូល', key: 'check_in' },
    { title: 'ស្ថានភាព/កាលបរិច្ឆេទចេញ', key: 'check_out' },
]
const billColumns = [
    { title: 'បន្ទប់ (Room)', key: 'room' },
    { title: 'ខែ-ឆ្នាំ', dataIndex: 'month_year' },
    { title: 'អគ្គិសនី (Un.)', dataIndex: 'electricity_units', align: 'center' },
    { title: 'ទឹក (Un.)', dataIndex: 'water_units', align: 'center' },
    { title: 'សរុប (Total)', key: 'total_amount' },
    { title: 'កាលបរិច្ឆេទ', key: 'generated_at' },
]
</script>

<style scoped>
.font-moul { font-family: 'Moul', serif; }

.glass-card {
    background: rgba(255, 255, 255, 0.8) !important;
    backdrop-filter: blur(20px);
    border-radius: 20px;
}

:deep(.ant-tabs-nav) {
    margin-bottom: 24px !important;
}

.dorm-card-premium {
    border-radius: 16px;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.dorm-card-premium:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.1) !important;
}

.dorm-icon-box {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.room-inner-card {
    border-radius: 12px;
    margin-bottom: 8px;
}

.utility-card {
    border-radius: 15px;
}

.ant-table-premium :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
}

.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: v-bind('token.colorBorderSecondary');
    border-radius: 10px;
}

@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
@media (max-width: 640px) {
    .glass-card { padding: 12px !important; }
}
</style>
    

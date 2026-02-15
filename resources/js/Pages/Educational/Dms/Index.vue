<template>
    <AuthenticatedLayout :header-title="$t('គ្រប់គ្រងអន្តេវាសិកដ្ឋាន (Dormitory Management)')">
        <div class="dms-page" :style="{ background: token.colorBgLayout }">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>
            
            <div class="dms-container">
                <!-- Header with Tabs -->
                <div class="dms-main-header" data-aos="fade-down">
                    <div class="header-left">
                        <h1 class="main-title font-moul" :style="{ color: token.colorTextHeading }">ការគ្រប់គ្រងអន្តេវាសិកដ្ឋាន</h1>
                        <p class="main-subtitle" :style="{ color: token.colorTextSecondary }">គ្រប់គ្រងអគារ ការស្នាក់នៅ និងវិក្កយបត្រប្រើប្រាស់</p>
                    </div>
                    <div class="header-right">
                        <a-radio-group v-model:value="activeTab" button-style="solid" class="premium-tabs">
                            <a-radio-button value="overview">ប្លង់អគារ</a-radio-button>
                            <a-radio-button value="billing">វិក្កយបត្រ & សេវា</a-radio-button>
                            <a-radio-button value="logs">ប្រវត្តិចេញ-ចូល</a-radio-button>
                        </a-radio-group>
                    </div>
                </div>

                <!-- OVERVIEW TAB -->
                <div v-if="activeTab === 'overview'" class="tab-content" data-aos="fade-up">
                    <div class="section-actions">
                        <a-button type="primary" class="premium-btn" @click="showDormModal" shape="round" size="large">
                            <PlusOutlined /> បង្កើតអគារថ្មី
                        </a-button>
                    </div>

                    <div class="dorm-grid">
                        <div v-for="dorm in dormitories" :key="dorm.id" class="dorm-card glass-card">
                            <div class="dorm-header" :style="{ borderBottomColor: token.colorBorderSecondary }">
                                <div class="dorm-info">
                                    <h2 class="dorm-name" :style="{ color: token.colorTextHeading }">{{ dorm.name }}</h2>
                                    <span class="dorm-location" :style="{ color: token.colorTextDescription }"><EnvironmentOutlined /> {{ dorm.location || 'គ្មានទីតាំង' }}</span>
                                </div>
                                <div class="dorm-actions">
                                    <a-button type="primary" size="small" @click="showRoomModal(dorm)" ghost>បន្ថែមបន្ទប់</a-button>
                                    <a-button type="text" danger @click="confirmDeleteDorm(dorm)"><DeleteOutlined /></a-button>
                                </div>
                            </div>

                            <div class="rooms-container custom-scrollbar">
                                <div class="rooms-grid">
                                    <div v-for="room in dorm.rooms" :key="room.id" class="room-item" :style="{ background: token.colorFillQuaternary, borderColor: token.colorBorderSecondary }">
                                        <div class="room-top">
                                            <span class="room-number" :style="{ color: token.colorText }">បន្ទប់: {{ room.room_number }}</span>
                                            <a-button type="link" size="small" @click="showBillModal(room)">វិក្កយបត្រ</a-button>
                                        </div>
                                        <div class="beds-list">
                                            <div v-for="bed in room.beds" :key="bed.id" 
                                                 class="bed-pill" 
                                                 :class="{ 'occupied': bed.current_assignment }"
                                                 :style="getBedStyle(bed)"
                                                 @click="handleBedClick(bed, room)">
                                                <i class="fas" :class="bed.current_assignment ? 'fa-user' : 'fa-bed'"></i>
                                                <span class="bed-label">{{ bed.bed_number }}</span>
                                                <div class="bed-tooltip" v-if="bed.current_assignment">
                                                    {{ bed.current_assignment.student?.userInformation?.full_name_kh }}
                                                    <br/>
                                                    <small>តាំងពី: {{ formatDate(bed.current_assignment.assigned_at) }}</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BILLING TAB -->
                <div v-if="activeTab === 'billing'" class="tab-content" data-aos="fade-up">
                    <div class="billing-layout">
                        <!-- Utility Rates Sidebar -->
                        <div class="utility-sidebar">
                            <h3 class="section-title" :style="{ color: token.colorTextHeading }">តម្លៃសេវាប្រើប្រាស់</h3>
                            <div class="utility-cards">
                                <div v-for="u in ['Electricity', 'Water']" :key="u" class="u-card glass-card">
                                    <div class="u-header">
                                        <span class="u-name" :style="{ color: token.colorText }">{{ u === 'Electricity' ? 'អគ្គិសនី' : 'ទឹកស្អាត' }}</span>
                                        <a-button type="link" @click="showUtilityEdit(u)">កែប្រែ</a-button>
                                    </div>
                                    <div class="u-body">
                                        <span class="u-rate" :style="{ color: token.colorPrimary }">${{ getRate(u) }}</span>
                                        <span class="u-unit" :style="{ color: token.colorTextDescription }">/ ឯកតា</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Billing History -->
                        <div class="billing-main">
                            <h3 class="section-title" :style="{ color: token.colorTextHeading }">ប្រវត្តិវិក្កយបត្របន្ទប់</h3>
                            <a-table :dataSource="billingRecords" :columns="billColumns" size="small" class="premium-table">
                                <template #bodyCell="{ column, record }">
                                    <template v-if="column.key === 'room'">
                                        {{ record.room?.dormitory?.name }} - {{ record.room?.room_number }}
                                    </template>
                                    <template v-if="column.key === 'total_amount'">
                                        <span class="amount-tag" :style="{ background: token.colorPrimaryBg, color: token.colorPrimaryText }">${{ record.total_amount }}</span>
                                    </template>
                                    <template v-if="column.key === 'generated_at'">
                                        {{ formatDate(record.generated_at) }}
                                    </template>
                                </template>
                            </a-table>
                        </div>
                    </div>
                </div>

                <!-- LOGS TAB -->
                <div v-if="activeTab === 'logs'" class="tab-content" data-aos="fade-up">
                    <h3 class="section-title" :style="{ color: token.colorTextHeading }">ប្រវត្តិចេញ-ចូលសរុប</h3>
                    <a-table :dataSource="logs" :columns="logColumns" size="small" class="premium-table">
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'student'">
                                {{ record.student?.userInformation?.full_name_kh }}
                            </template>
                            <template v-if="column.key === 'room'">
                                {{ record.bed?.room?.dormitory?.name }} - {{ record.bed?.room?.room_number }} ({{ record.bed?.bed_number }})
                            </template>
                            <template v-if="column.key === 'check_in'">
                                <a-tag color="green">{{ formatDate(record.check_in) }}</a-tag>
                            </template>
                            <template v-if="column.key === 'check_out'">
                                <a-tag v-if="record.check_out" color="red">{{ formatDate(record.check_out) }}</a-tag>
                                <a-tag v-else color="blue">កំពុងស្នាក់នៅ</a-tag>
                            </template>
                        </template>
                    </a-table>
                </div>
            </div>

            <!-- MODALS -->
            <a-modal v-model:open="dormModal.visible" title="បង្កើតអគារអន្តេវាសិកដ្ឋាន" @ok="handleDormSubmit" class="modern-modal">
                <a-form layout="vertical">
                    <a-form-item label="ឈ្មោះអគារ" required><a-input v-model:value="dormForm.name" class="modern-input" /></a-form-item>
                    <a-form-item label="ទីតាំង"><a-input v-model:value="dormForm.location" class="modern-input" /></a-form-item>
                </a-form>
            </a-modal>

            <a-modal v-model:open="roomModal.visible" title="បន្ថែមបន្ទប់" @ok="handleRoomSubmit" class="modern-modal">
                <a-form layout="vertical">
                    <a-form-item label="លេខបន្ទប់" required><a-input v-model:value="roomForm.room_number" class="modern-input" /></a-form-item>
                    <a-form-item label="សមត្ថភាពស្នាក់នៅ (នាក់)" required><a-input-number v-model:value="roomForm.capacity" :min="1" class="w-full modern-input" /></a-form-item>
                </a-form>
            </a-modal>

            <a-modal v-model:open="assignModal.visible" title="ចុះឈ្មោះសិស្សចូលស្នាក់នៅ" @ok="handleAssignSubmit" class="modern-modal">
                <a-form layout="vertical">
                    <a-form-item label="ជ្រើសរើសសិស្ស" required>
                        <a-select v-model:value="assignForm.student_id" show-search class="modern-select">
                            <a-select-option v-for="s in students" :key="s.id" :value="s.id">
                                {{ s.userInformation?.full_name_kh }} ({{ s.code }})
                            </a-select-option>
                        </a-select>
                    </a-form-item>
                </a-form>
            </a-modal>

            <a-modal v-model:open="utilityModal.visible" :title="'កែប្រែថ្លៃ ' + utilityForm.name" @ok="handleUtilitySubmit" class="modern-modal">
                <a-form layout="vertical">
                    <a-form-item label="តម្លៃក្នុងមួយឯកតា ($)" required>
                        <a-input-number v-model:value="utilityForm.rate_per_unit" :min="0" class="w-full modern-input" />
                    </a-form-item>
                </a-form>
            </a-modal>

            <a-modal v-model:open="billModal.visible" title="បង្កើតវិក្កយបត្រប្រចាំខែ" @ok="handleBillSubmit" class="modern-modal">
                <div class="bill-room-info" :style="{ color: token.colorPrimary, fontWeight: 700 }">បន្ទប់៖ {{ billModal.room?.room_number }}</div>
                <a-form layout="vertical">
                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="សម្រាប់ខែ-ឆ្នាំ" required>
                                <a-input v-model:value="billForm.month_year" placeholder="YYYY-MM" class="modern-input" />
                            </a-form-item>
                        </a-col>
                    </a-row>
                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="ចំនួនអគ្គិសនី (Units)" required>
                                <a-input-number v-model:value="billForm.electricity_units" :min="0" class="w-full modern-input" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="ចំនួនទឹក (Units)" required>
                                <a-input-number v-model:value="billForm.water_units" :min="0" class="w-full modern-input" />
                            </a-form-item>
                        </a-col>
                    </a-row>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, Modal } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { PlusOutlined, EnvironmentOutlined, DeleteOutlined } from '@ant-design/icons-vue'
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

// Bed Styles
const getBedStyle = (bed) => {
    if (bed.current_assignment) {
        return {
            background: token.value.colorSuccessBg,
            borderColor: token.value.colorSuccessBorder,
            color: token.value.colorSuccessText
        }
    }
    return {
        background: token.value.colorBgContainer,
        borderColor: token.value.colorBorderSecondary,
        color: token.value.colorTextSecondary
    }
}

// Dorm
const dormModal = reactive({ visible: false })
const dormForm = reactive({ name: '', location: '' })
const showDormModal = () => { dormForm.name = ''; dormForm.location = ''; dormModal.visible = true; }
const handleDormSubmit = () => {
    router.post(route('educational.dms.dormitories.store'), dormForm, { onSuccess: () => dormModal.visible = false })
}
const confirmDeleteDorm = (dorm) => {
    Modal.confirm({
        title: 'លុបអគារ',
        content: `តើអ្នកប្រាកដទេ?`,
        onOk: () => router.delete(route('educational.dms.dormitories.destroy', dorm.id))
    })
}

// Room
const roomModal = reactive({ visible: false, dormId: null })
const roomForm = reactive({ room_number: '', capacity: 2 })
const showRoomModal = (dorm) => { roomModal.dormId = dorm.id; roomForm.room_number = ''; roomModal.visible = true; }
const handleRoomSubmit = () => {
    router.post(route('educational.dms.rooms.store', roomModal.dormId), roomForm, { onSuccess: () => roomModal.visible = false })
}

// Bed / Assign
const assignModal = reactive({ visible: false, bed: null })
const assignForm = reactive({ student_id: null, bed_id: null })
const handleBedClick = (bed, room) => {
    if (bed.current_assignment) {
        Modal.confirm({
            title: 'ការបញ្ឈប់ការស្នាក់នៅ',
            content: `តើអ្នកចង់ឱ្យសិស្សចាកចេញមែនទេ?`,
            onOk: () => router.post(route('educational.dms.assignments.checkout', bed.current_assignment.id))
        })
    } else {
        assignModal.bed = bed
        assignForm.bed_id = bed.id
        assignForm.student_id = null
        assignModal.visible = true
    }
}
const handleAssignSubmit = () => {
    router.post(route('educational.dms.assignments.store'), assignForm, { onSuccess: () => assignModal.visible = false })
}

// Utility
const utilityModal = reactive({ visible: false })
const utilityForm = reactive({ name: '', rate_per_unit: 0 })
const showUtilityEdit = (name) => {
    utilityForm.name = name
    utilityForm.rate_per_unit = getRate(name)
    utilityModal.visible = true
}
const handleUtilitySubmit = () => {
    router.post(route('educational.dms.utilities.update'), utilityForm, { onSuccess: () => utilityModal.visible = false })
}

// Bill
const billModal = reactive({ visible: false, room: null })
const billForm = reactive({ room_id: null, month_year: dayjs().format('YYYY-MM'), electricity_units: 0, water_units: 0 })
const showBillModal = (room) => {
    billModal.room = room
    billForm.room_id = room.id
    billModal.visible = true
}
const handleBillSubmit = () => {
    router.post(route('educational.dms.bills.store'), billForm, { onSuccess: () => billModal.visible = false })
}

// Table Columns
const logColumns = [
    { title: 'សិស្ស', key: 'student' },
    { title: 'បន្ទប់/គ្រែ', key: 'room' },
    { title: 'កាលបរិច្ឆេទចូល', key: 'check_in' },
    { title: 'កាលបរិច្ឆេទចេញ', key: 'check_out' },
]
const billColumns = [
    { title: 'បន្ទប់', key: 'room' },
    { title: 'ខែ-ឆ្នាំ', dataIndex: 'month_year' },
    { title: 'អគ្គិសនី', dataIndex: 'electricity_units' },
    { title: 'ទឹក', dataIndex: 'water_units' },
    { title: 'សរុប ($)', key: 'total_amount' },
    { title: 'បង្កើតនៅ', key: 'generated_at' },
]
</script>

<style scoped>
.dms-page { min-height: 100vh; padding: 40px; position: relative; overflow: hidden; }
.glow-orb { position: absolute; border-radius: 50%; filter: blur(120px); z-index: 0; opacity: 0.15; pointer-events: none; }
.orb-1 { width: 500px; height: 500px; background: v-bind('token.colorPrimary'); top: -100px; right: -100px; }
.orb-2 { width: 600px; height: 600px; background: v-bind('token.colorSuccess'); bottom: -150px; left: -150px; }

.dms-container { position: relative; z-index: 1; max-width: 1400px; margin: 0 auto; }
.dms-main-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
.main-title { font-size: 32px; margin: 0; }
.main-subtitle { font-size: 16px; margin: 5px 0 0; }

.premium-tabs :deep(.ant-radio-button-wrapper) { 
    height: 45px; 
    line-height: 45px; 
    padding: 0 30px; 
    font-weight: 600; 
    border-radius: 12px !important; 
    margin: 0 5px; 
    border: 1px solid v-bind('token.colorBorderSecondary'); 
    background: v-bind('token.colorBgContainer');
    color: v-bind('token.colorTextSecondary');
}
.premium-tabs :deep(.ant-radio-button-wrapper-checked) { 
    background: v-bind('token.colorPrimary') !important; 
    color: white !important; 
    border-color: v-bind('token.colorPrimary') !important;
}

.glass-card { 
    background: rgba(255, 255, 255, 0.7); 
    backdrop-filter: blur(20px); 
    border: 1px solid rgba(255, 255, 255, 0.3); 
    border-radius: 24px; 
    padding: 25px; 
    box-shadow: 0 10px 25px rgba(0,0,0,0.03); 
}
:deep(.dark-theme) .glass-card {
    background: rgba(30, 41, 59, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.dorm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(450px, 1fr)); gap: 30px; margin-top: 20px; }
.dorm-card { transition: transform 0.3s ease; }
.dorm-card:hover { transform: translateY(-5px); }
.dorm-header { display: flex; justify-content: space-between; border-bottom: 2px solid; padding-bottom: 15px; margin-bottom: 20px; }
.dorm-name { font-size: 20px; font-weight: 800; margin: 0; }
.dorm-location { font-size: 14px; display: block; margin-top: 5px; }

.room-item { border: 1px solid; border-radius: 16px; padding: 15px; margin-bottom: 15px; }
.room-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
.room-number { font-weight: 700; font-size: 15px; }

.beds-list { display: flex; flex-wrap: wrap; gap: 10px; }
.bed-pill { 
    display: flex; 
    align-items: center; 
    gap: 8px; 
    padding: 10px 15px; 
    border: 1px solid; 
    border-radius: 12px; 
    cursor: pointer; 
    transition: all 0.2s; 
    position: relative; 
}
.bed-pill:hover { transform: scale(1.05); }
.bed-tooltip { 
    position: absolute; 
    bottom: 110%; 
    left: 50%; 
    transform: translateX(-50%); 
    background: #1f2937; 
    color: white; 
    padding: 10px; 
    border-radius: 12px; 
    font-size: 12px; 
    white-space: nowrap; 
    opacity: 0; 
    pointer-events: none; 
    transition: 0.3s; 
    z-index: 10; 
    box-shadow: 0 10px 15px rgba(0,0,0,0.2);
}
.bed-pill:hover .bed-tooltip { opacity: 1; }

.billing-layout { display: grid; grid-template-columns: 350px 1fr; gap: 30px; }
.u-card { margin-bottom: 20px; }
.u-name { font-weight: 700; }
.u-rate { font-size: 28px; font-weight: 900; display: block; margin: 10px 0; }
.amount-tag { padding: 4px 12px; border-radius: 10px; font-weight: 700; }

.section-title { font-family: 'Moul', serif; font-size: 18px; margin-bottom: 25px; }
.premium-table { border-radius: 20px; overflow: hidden; }
.modern-input { height: 45px; border-radius: 12px; }
.font-moul { font-family: 'Moul', serif; }

@media (max-width: 1024px) {
    .billing-layout { grid-template-columns: 1fr; }
}
</style>
    

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, Modal } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    PlusOutlined, EnvironmentOutlined, 
    BankOutlined, FileTextOutlined,
    UserOutlined, InsertRowAboveOutlined
} from '@ant-design/icons-vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    dormitories: Array,
    students: Array
})

const dormModal = reactive({ visible: false })
const dormForm = reactive({ name: '', location: '' })
const roomModal = reactive({ visible: false, dormId: null })
const roomForm = reactive({ room_number: '', capacity: 2 })
const assignModal = reactive({ visible: false, bed: null })
const assignForm = reactive({ student_id: null, bed_id: null })
const billModal = reactive({ visible: false, room: null })
const billMonthYear = ref(dayjs().format('YYYY-MM'))
const billForm = reactive({ room_id: null, month_year: '', electricity_units: 0, water_units: 0 })

const formatDate = (date) => date ? dayjs(date).format('DD MMM YYYY, HH:mm') : '-'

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

const showDormModal = () => { dormForm.name = ''; dormForm.location = ''; dormModal.visible = true; }
const handleDormSubmit = () => router.post(route('educational.dms.dormitories.store'), dormForm, { onSuccess: () => dormModal.visible = false })

const confirmDeleteDorm = (dorm) => router.delete(route('educational.dms.dormitories.destroy', dorm.id))

const showRoomModal = (dorm) => { roomModal.dormId = dorm.id; roomForm.room_number = ''; roomModal.visible = true; }
const handleRoomSubmit = () => router.post(route('educational.dms.rooms.store', roomModal.dormId), roomForm, { onSuccess: () => roomModal.visible = false })

const handleBedClick = (bed, room) => {
    if (bed.current_assignment) {
        Modal.confirm({
            title: t('confirm_checkout') || 'Confirm Checkout',
            content: `${t('msg_confirm_checkout_student') || 'Do you want to checkout student from bed'} ${bed.bed_number}?`,
            centered: true,
            onOk: () => router.post(route('educational.dms.assignments.checkout', bed.current_assignment.id))
        })
    } else {
        assignModal.bed = bed
        assignForm.bed_id = bed.id
        assignForm.student_id = null
        assignModal.visible = true
    }
}
const handleAssignSubmit = () => router.post(route('educational.dms.assignments.store'), assignForm, { onSuccess: () => assignModal.visible = false })

const showBillModal = (room) => {
    billModal.room = room
    billForm.room_id = room.id
    billModal.visible = true
}
const handleBillSubmit = () => {
    billForm.month_year = billMonthYear.value
    router.post(route('educational.dms.bills.store'), billForm, { onSuccess: () => billModal.visible = false })
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('dormitory_management') || 'Dormitory Management'">
        <PageHeader :title="t('dormitory_overview') || 'Dormitory Overview'">
            <template #extra>
                <a-button type="primary" @click="showDormModal" class="flex items-center gap-1">
                    <PlusOutlined /> {{ t('create_dormitory') || 'Create Dormitory' }}
                </a-button>
            </template>
        </PageHeader>

        <div v-if="dormitories.length === 0" class="py-12 bg-white rounded-4 shadow-sm border border-gray-100 flex flex-col items-center">
            <a-empty :description="t('no_dormitories_yet') || 'No dormitories found'" />
            <a-button type="primary" @click="showDormModal" class="mt-4">
                <PlusOutlined /> {{ t('create_first_dormitory') || 'Create First Dormitory' }}
            </a-button>
        </div>

        <a-row :gutter="[24, 24]">
            <a-col v-for="dorm in dormitories" :key="dorm.id" :xs="24" :lg="12" :xl="8">
                <a-card hoverable class="dorm-card shadow-sm h-full" :body-style="{ padding: '0' }">
                    <template #title>
                        <div class="flex items-center gap-3">
                            <div class="dorm-icon" :style="{ background: token.colorPrimaryBg }">
                                <BankOutlined :style="{ color: token.colorPrimary }" />
                            </div>
                            <div class="flex flex-col">
                                <span class="font-bold text-gray-800">{{ dorm.name }}</span>
                                <small class="text-[10px] text-gray-400 font-medium uppercase flex items-center gap-1">
                                    <EnvironmentOutlined class="text-[9px]" /> {{ dorm.location || 'No Location' }}
                                </small>
                            </div>
                        </div>
                    </template>
                    <template #extra>
                        <div class="flex items-center gap-2">
                            <a-tooltip :title="t('add_room')">
                                <BtnCreate size="small" @click="showRoomModal(dorm)"/>
                            </a-tooltip>
                            <a-popconfirm
                                :title="t('confirm_delete_dormitory') || 'Delete this dormitory?'"
                                @confirm="confirmDeleteDorm(dorm)"
                            >
                                <BtnDelete size="small"/>
                            </a-popconfirm>
                        </div>
                    </template>

                    <div class="p-4 bg-gray-50/50">
                        <div v-if="!dorm.rooms?.length" class="text-center py-6">
                            <a-empty :description="t('no_rooms') || 'No rooms'" size="small" />
                        </div>
                        <div class="grid grid-cols-1 gap-3 custom-scrollbar" style="max-height: 500px; overflow-y: auto;">
                            <div v-for="room in dorm.rooms" :key="room.id" class="bg-white border border-gray-100 rounded-4 p-3 shadow-sm transition-all hover:border-blue-200">
                                <div class="flex justify-between items-center mb-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-black text-blue-600 bg-blue-50 px-2 py-0.5 rounded text-xs">ROOM {{ room.room_number }}</span>
                                    </div>
                                    <a-button type="link" size="small" @click="showBillModal(room)" class="text-[11px] p-0 h-auto flex items-center gap-1">
                                        <FileTextOutlined /> {{ t('generate_bill') || 'Bill' }}
                                    </a-button>
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    <div v-for="bed in room.beds" :key="bed.id" class="relative group">
                                        <a-tooltip placement="top">
                                            <template #title v-if="bed.current_assignment">
                                                <div class="text-[11px]">
                                                    <div class="font-bold">{{ bed.current_assignment.student?.user_information?.full_name_kh }}</div>
                                                    <div class="opacity-70">{{ formatDate(bed.current_assignment.assigned_at) }}</div>
                                                </div>
                                            </template>
                                            <a-badge :dot="!!bed.current_assignment" :offset="[-4, 4]" :color="token.colorSuccess">
                                                <a-avatar
                                                    shape="square"
                                                    :size="40"
                                                    class="cursor-pointer transition-all hover:scale-105 active:scale-95 shadow-sm"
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
                                        <div class="text-[9px] text-center mt-1 text-gray-400 group-hover:text-gray-600 transition-colors">#{{ bed.bed_number.split(' ').pop() }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a-card>
            </a-col>
        </a-row>

        <!-- MODALS -->
        <a-modal v-model:open="dormModal.visible" :title="t('create_dormitory')" @ok="handleDormSubmit" centered class="premium-modal">
            <a-form layout="vertical" class="pt-4">
                <a-form-item :label="t('dormitory_name')" required>
                    <a-input v-model:value="dormForm.name" :placeholder="t('dormitory_name_placeholder') || 'e.g. Building A'" class="rounded-4" />
                </a-form-item>
                <a-form-item :label="t('location')">
                    <a-input v-model:value="dormForm.location" :placeholder="t('location_placeholder') || 'Building location...'" class="rounded-4" />
                </a-form-item>
            </a-form>
        </a-modal>

        <a-modal v-model:open="roomModal.visible" :title="t('add_room')" @ok="handleRoomSubmit" centered class="premium-modal">
            <a-form layout="vertical" class="pt-4">
                <a-form-item :label="t('room_number')" required>
                    <a-input v-model:value="roomForm.room_number" :placeholder="t('room_number_placeholder') || 'e.g. 101'" class="rounded-4" />
                </a-form-item>
                <a-form-item :label="t('capacity_beds')" required>
                    <a-input-number v-model:value="roomForm.capacity" :min="1" class="w-full rounded-4" />
                </a-form-item>
            </a-form>
        </a-modal>

        <a-modal v-model:open="assignModal.visible" :title="t('assign_student')" @ok="handleAssignSubmit" centered class="premium-modal">
            <div v-if="assignModal.bed" class="mb-4 flex items-center gap-3 p-3 bg-blue-50 rounded-4 border border-blue-100">
                <div class="bg-blue-600 text-white w-10 h-10 rounded-4 flex items-center justify-center font-bold">
                    {{ assignModal.bed.bed_number.split(' ').pop() }}
                </div>
                <div>
                    <div class="font-bold text-blue-900">{{ t('bed_assignment') || 'Bed Assignment' }}</div>
                    <div class="text-[10px] text-blue-600 uppercase font-black">{{ assignModal.bed.bed_number }}</div>
                </div>
            </div>
            <a-form layout="vertical">
                <a-form-item :label="t('select_student')" required class="mb-0">
                    <a-select 
                        v-model:value="assignForm.student_id" 
                        show-search 
                        :placeholder="t('search_student_placeholder') || 'Search student name...'"
                        option-filter-prop="label"
                        class="rounded-4"
                    >
                        <a-select-option v-for="s in students" :key="s.id" :value="s.id" :label="s.user_information?.full_name">
                            <div class="flex items-center gap-2">
                                <a-avatar size="small" :src="s.user_information?.avatar ? `/storage/${s.user_information.avatar}` : null">
                                    <UserOutlined />
                                </a-avatar>
                                <span>{{ s.user_information?.full_name }} <small class="text-gray-400">({{ s.code }})</small></span>
                            </div>
                        </a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

        <a-modal v-model:open="billModal.visible" :title="t('generate_monthly_bill')" @ok="handleBillSubmit" centered width="500px" class="premium-modal">
            <div v-if="billModal.room" class="mb-6 p-4 bg-gray-50 rounded-4 border border-gray-100">
                <div class="text-[10px] text-gray-400 font-black uppercase mb-1">{{ t('room_info') || 'Room Info' }}</div>
                <div class="text-lg font-bold text-gray-800">{{ billModal.room.dormitory?.name }} - Room {{ billModal.room.room_number }}</div>
            </div>
            <a-form layout="vertical">
                <a-form-item :label="t('billing_month')" required>
                    <a-date-picker v-model:value="billMonthYear" picker="month" value-format="YYYY-MM" class="w-full rounded-4" />
                </a-form-item>
                <div class="grid grid-cols-2 gap-4">
                    <a-form-item :label="t('electricity_units')" required>
                        <a-input-number v-model:value="billForm.electricity_units" :min="0" class="w-full rounded-4" />
                    </a-form-item>
                    <a-form-item :label="t('water_units')" required>
                        <a-input-number v-model:value="billForm.water_units" :min="0" class="w-full rounded-4" />
                    </a-form-item>
                </div>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 12px; }
.dorm-card { border-radius: 16px; overflow: hidden; transition: all 0.3s ease; }
.dorm-card:hover { transform: translateY(-4px); }
.dorm-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e8e8e8; border-radius: 10px; }
</style>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, Modal } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    PlusOutlined, EnvironmentOutlined, 
    BankOutlined, FileTextOutlined,
    UserOutlined, InsertRowAboveOutlined,
    EditOutlined, DeleteOutlined,
    DollarOutlined, CalendarOutlined,
    LogoutOutlined,
    DollarCircleOutlined,
    CheckCircleOutlined,
    ClockCircleOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    dormitories: Array,
    students: Array,
    academicYears: Array,
    selectedAyId: Number,
    currentFee: Object,
    paymentMethods: Array
})

const filterAyId = ref(props.selectedAyId)

const handleFilterChange = () => {
    router.get(route('educational.dms.index'), { academic_year_id: filterAyId.value }, {
        preserveState: true,
        replace: true
    })
}

const dormModal = reactive({ visible: false, edit: false, id: null })
const dormForm = reactive({ name: '', location: '' })
const roomModal = reactive({ visible: false, edit: false, id: null, dormId: null })
const roomForm = reactive({ room_number: '', capacity: 2, bed_type: 'single' })
const assignModal = reactive({ visible: false, bed: null })
const assignForm = reactive({
    student_id: null,
    bed_id: null,
    payment_option: 'now',
    payment_method_id: null
})
const billModal = reactive({ visible: false, room: null })
const billForm = reactive({ room_id: null, total_amount: 0 })

const studentSearch = ref('')
const unassignedStudents = ref([])

onMounted(() => {
    refreshUnassigned()
})

const refreshUnassigned = () => {
    const assignedIds = new Set()
    props.dormitories.forEach(d => {
        d.rooms.forEach(r => {
            r.beds.forEach(b => {
                if (b.assignments?.length > 0) assignedIds.add(b.assignments[0].student_id)
            })
        })
    })
    unassignedStudents.value = props.students.filter(s => !assignedIds.has(s.id))
}

const onDragStart = (event, student) => {
    event.dataTransfer.setData('studentId', student.id)
    event.dataTransfer.effectAllowed = 'move'
}

const onDrop = (event, bedId) => {
    const studentId = event.dataTransfer.getData('studentId')
    if (studentId) {
        assignForm.bed_id = bedId
        assignForm.student_id = parseInt(studentId)
        handleAssignSubmit()
    }
}

const checkout = (assignmentId) => {
    router.post(route('educational.dms.assignments.checkout', assignmentId), {}, {
        onSuccess: () => refreshUnassigned()
    })
}

const showDormModal = (dorm = null) => { 
    if (dorm && dorm.id) {
        dormModal.edit = true
        dormModal.id = dorm.id
        dormForm.name = dorm.name
        dormForm.location = dorm.location
    } else {
        dormModal.edit = false
        dormModal.id = null
        dormForm.name = ''
        dormForm.location = ''
    }
    dormModal.visible = true
}

const handleDormSubmit = () => {
    if (dormModal.edit) {
        router.put(route('educational.dms.dormitories.update', dormModal.id), dormForm, { 
            onSuccess: () => dormModal.visible = false 
        })
    } else {
        router.post(route('educational.dms.dormitories.store'), dormForm, { 
            onSuccess: () => dormModal.visible = false 
        })
    }
}

const confirmDeleteDorm = (dorm) => router.delete(route('educational.dms.dormitories.destroy', dorm.id))

const showRoomModal = (dorm, room = null) => { 
    roomModal.dormId = dorm.id
    if (room && room.id) {
        roomModal.edit = true
        roomModal.id = room.id
        roomForm.room_number = room.room_number
        roomForm.capacity = room.capacity
        roomForm.bed_type = room.beds?.[0]?.type || 'single'
    } else {
        roomModal.edit = false
        roomModal.id = null
        roomForm.room_number = ''
        roomForm.capacity = 2
        roomForm.bed_type = 'single'
    }
    roomModal.visible = true 
}

const handleRoomSubmit = () => {
    if (roomModal.edit) {
        router.put(route('educational.dms.rooms.update', roomModal.id), roomForm, { 
            onSuccess: () => roomModal.visible = false 
        })
    } else {
        router.post(route('educational.dms.rooms.store', roomModal.dormId), roomForm, { 
            onSuccess: () => roomModal.visible = false 
        })
    }
}

const handleBedClick = (bed) => {
    if (bed.assignments?.length > 0) return
    assignModal.bed = bed
    assignForm.bed_id = bed.id
    assignForm.student_id = null
    assignModal.visible = true
}
const handleAssignSubmit = () => router.post(route('educational.dms.assignments.store'), assignForm, { 
    onSuccess: () => {
        assignModal.visible = false
        refreshUnassigned()
    } 
})

const showBillModal = (room) => {
    billModal.room = room
    billForm.room_id = room.id
    billModal.visible = true
}
const handleBillSubmit = () => {
    router.post(route('educational.dms.bills.store'), billForm, { onSuccess: () => billModal.visible = false })
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('dormitory_management') || 'Dormitory Management'">
        <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
            <PageHeader :title="t('dormitory_overview') || 'Dormitory Overview'">
                <template #extra>
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2 bg-white dark:bg-white/5 p-1.5 px-4 rounded-2xl border dark:border-slate-800 shadow-sm transition-all focus-within:ring-2"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }">
                            <CalendarOutlined class="text-slate-400" />
                            <a-select 
                                v-model:value="filterAyId" 
                                @change="handleFilterChange"
                                :bordered="false"
                                class="min-w-[150px] !font-bold text-xs"
                                size="small"
                            >
                                <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                                    {{ ay.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <button @click="router.get(route('educational.dms.prices'))" 
                            class="flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-white/5 text-slate-700 dark:text-slate-200 font-black text-xs transition-all active:scale-95">
                            <DollarOutlined /> {{ t('pricing') || 'Pricing' }}
                        </button>
                        
                        <button @click="showDormModal()"
                            class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-white font-black text-xs transition-all active:scale-95 shadow-lg shadow-primary/30"
                            :style="{ background: token.colorPrimary }">
                            <PlusOutlined /> {{ t('create_dormitory') || 'Create Dormitory' }}
                        </button>
                    </div>
                </template>
            </PageHeader>

            <!-- Stats Row -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white dark:bg-antdark rounded-[2rem] p-6 flex items-center gap-4 shadow-xl border dark:border-slate-800">
                    <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl bg-blue-500/10 text-blue-500 shadow-lg shadow-blue-500/5">
                        <BankOutlined />
                    </div>
                    <div>
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('total_dormitories') || 'Dormitories' }}</div>
                        <div class="text-2xl font-black text-slate-900 dark:text-white">{{ dormitories.length }}</div>
                    </div>
                </div>
                <div class="bg-white dark:bg-antdark rounded-[2rem] p-6 flex items-center gap-4 shadow-xl border dark:border-slate-800">
                    <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl bg-emerald-500/10 text-emerald-500 shadow-lg shadow-emerald-500/5">
                        <UserOutlined />
                    </div>
                    <div>
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('assigned_students') || 'Assigned' }}</div>
                        <div class="text-2xl font-black text-slate-900 dark:text-white">{{ students.length - unassignedStudents.length }}</div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-8 items-start">
                <!-- Main Grid -->
                <div class="xl:col-span-9">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div v-for="dorm in dormitories" :key="dorm.id" 
                            class="group bg-white dark:bg-antdark rounded-[2.5rem] overflow-hidden shadow-xl border dark:border-slate-800 transition-all duration-300 hover:-translate-y-1">
                            
                            <div class="p-8 border-b dark:border-slate-800 flex items-center justify-between bg-slate-50/50 dark:bg-white/5">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-xl bg-primary/10 text-primary"
                                        :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                        <BankOutlined />
                                    </div>
                                    <div>
                                        <h3 class="text-base font-black text-slate-900 dark:text-white m-0">{{ dorm.name }}</h3>
                                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-0.5">
                                            <EnvironmentOutlined /> {{ dorm.location || 'No Location' }}
                                        </div>
                                    </div>
                                </div>
                                
                                <a-dropdown :trigger="['click']">
                                    <button class="w-8 h-8 rounded-xl flex items-center justify-center text-slate-400 hover:bg-slate-100 dark:hover:bg-white/10 transition-all">
                                        <PlusOutlined />
                                    </button>
                                    <template #overlay>
                                        <a-menu class="!rounded-2xl !p-2">
                                            <a-menu-item @click="showDormModal(dorm)" class="!rounded-xl">
                                                <EditOutlined class="mr-2" /> {{ t('edit') }}
                                            </a-menu-item>
                                            <a-menu-item @click="showRoomModal(dorm)" class="!rounded-xl">
                                                <PlusOutlined class="mr-2" /> {{ t('add_room') }}
                                            </a-menu-item>
                                            <a-menu-divider />
                                            <a-menu-item @click="confirmDeleteDorm(dorm)" danger class="!rounded-xl">
                                                <DeleteOutlined class="mr-2" /> {{ t('delete') }}
                                            </a-menu-item>
                                        </a-menu>
                                    </template>
                                </a-dropdown>
                            </div>
                            
                            <div class="p-8 space-y-6 max-h-[600px] overflow-y-auto custom-scrollbar">
                                <div v-for="room in dorm.rooms" :key="room.id" 
                                    class="bg-slate-50 dark:bg-white/5 rounded-3xl p-6 border dark:border-slate-800 group/room transition-all hover:border-primary/30"
                                    :style="{ '--tw-border-opacity': '0.3' }">
                                    
                                    <div class="flex items-center justify-between mb-6">
                                        <div class="px-4 py-1.5 rounded-full bg-primary/10 text-primary text-[10px] font-black uppercase tracking-widest shadow-sm"
                                            :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                                            Room {{ room.room_number }}
                                        </div>
                                        <button @click="showBillModal(room)"
                                            class="text-[10px] font-black text-slate-400 uppercase tracking-widest hover:text-primary transition-colors">
                                            <FileTextOutlined class="mr-1" /> {{ t('bill') }}
                                        </button>
                                    </div>

                                    <div class="flex flex-wrap gap-4">
                                        <div v-for="bed in room.beds" :key="bed.id"
                                            class="relative w-14 h-14 rounded-2xl flex flex-col items-center justify-center border-2 border-dashed transition-all duration-300 cursor-pointer group/bed"
                                            :class="[
                                                bed.assignments?.length > 0 
                                                    ? 'bg-emerald-500/10 border-emerald-500 text-emerald-500' 
                                                    : 'bg-white dark:bg-antdark border-slate-200 dark:border-slate-800 text-slate-300 hover:border-primary hover:text-primary'
                                            ]"
                                            @click="handleBedClick(bed)"
                                            @dragover.prevent
                                            @drop="onDrop($event, bed.id)">
                                            
                                            <div v-if="bed.assignments?.length > 0" class="w-full h-full p-1.5 flex flex-col items-center justify-center">
                                                <a-avatar :size="32" :src="bed.assignments[0].student?.user_information?.avatar ? `/storage/${bed.assignments[0].student.user_information.avatar}` : null"
                                                    class="shadow-lg !rounded-xl ring-2 ring-emerald-500/20">
                                                    <UserOutlined />
                                                </a-avatar>
                                                <a-popconfirm :title="t('confirm_checkout')" @confirm="checkout(bed.assignments[0].id)" placement="top">
                                                    <div class="absolute -top-2 -right-2 w-6 h-6 rounded-lg bg-red-500 text-white flex items-center justify-center text-[10px] opacity-0 group-hover/bed:opacity-100 transition-opacity shadow-lg shadow-red-500/30">
                                                        <LogoutOutlined />
                                                    </div>
                                                </a-popconfirm>
                                            </div>
                                            <div v-else class="flex flex-col items-center gap-0.5">
                                                <InsertRowAboveOutlined class="text-lg" />
                                                <span class="text-[8px] font-black uppercase">{{ bed.bed_number.split(' ').pop() }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SIDEBAR: AVAILABLE STUDENTS -->
                <div class="xl:col-span-3">
                    <div class="bg-white dark:bg-antdark rounded-[2.5rem] shadow-xl border dark:border-slate-800 overflow-hidden sticky top-8 max-h-[calc(100vh-100px)] flex flex-col">
                        <div class="p-8 border-b dark:border-slate-800 flex items-center justify-between">
                            <span class="text-xs font-black uppercase tracking-[0.2em] text-primary" :style="{ color: token.colorPrimary }">
                                {{ t('available_students') || 'Available' }}
                            </span>
                            <span class="px-3 py-1 rounded-full bg-primary/10 text-primary text-[10px] font-black" :style="{ color: token.colorPrimary }">
                                {{ unassignedStudents.length }}
                            </span>
                        </div>
                        
                        <div class="p-6">
                            <div class="relative">
                                <SearchOutlined class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 z-10" />
                                <input v-model="studentSearch" 
                                    class="w-full pl-11 pr-4 py-3 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-4 outline-none transition-all"
                                    :style="{ '--tw-ring-color': token.colorPrimary + '20' }"
                                    :placeholder="t('search_student') || 'Search...'" />
                            </div>
                        </div>

                        <div class="flex-1 overflow-y-auto p-6 pt-0 space-y-3 custom-scrollbar">
                            <div v-for="s in unassignedStudents.filter(s => s.user_information?.full_name.toLowerCase().includes(studentSearch.toLowerCase()))" :key="s.id" 
                                class="p-4 rounded-3xl bg-white dark:bg-antdark border dark:border-slate-800 shadow-sm transition-all duration-300 hover:translate-x-1 hover:border-primary/30 cursor-move"
                                draggable="true"
                                @dragstart="onDragStart($event, s)">
                                <div class="flex items-center gap-4">
                                    <a-avatar :size="40" :src="s.user_information?.avatar ? `/storage/${s.user_information.avatar}` : null" 
                                        class="shadow-lg !rounded-2xl ring-4 ring-slate-50 dark:ring-white/5">
                                        <UserOutlined />
                                    </a-avatar>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-xs font-black text-slate-900 dark:text-white truncate">{{ s.user_information?.full_name }}</div>
                                        <div class="text-[9px] font-black text-slate-400 uppercase tracking-widest mt-1">{{ s.code }}</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="unassignedStudents.length === 0" class="py-20 text-center opacity-30">
                                <a-empty :description="t('all_assigned') || 'All Assigned'" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODALS -->
        <a-modal v-model:open="dormModal.visible" :title="dormModal.edit ? t('edit_dormitory') : t('create_dormitory')" @ok="handleDormSubmit" centered class="premium-modal">
            <div class="py-6 space-y-6">
                <a-form layout="vertical">
                    <a-form-item :label="t('dormitory_name')" required>
                        <a-input v-model:value="dormForm.name" :placeholder="t('dormitory_name_placeholder') || 'e.g. Building A'" class="!rounded-xl" size="large" />
                    </a-form-item>
                    <a-form-item :label="t('location')">
                        <a-input v-model:value="dormForm.location" :placeholder="t('location_placeholder') || 'Building location...'" class="!rounded-xl" size="large" />
                    </a-form-item>
                </a-form>
            </div>
        </a-modal>

        <a-modal v-model:open="roomModal.visible" :title="roomModal.edit ? t('edit_room') : t('add_room')" @ok="handleRoomSubmit" centered class="premium-modal">
            <div class="py-6 space-y-6">
                <a-form layout="vertical">
                    <a-form-item :label="t('room_number')" required>
                        <a-input v-model:value="roomForm.room_number" :placeholder="t('room_number_placeholder') || 'e.g. 101'" class="!rounded-xl" size="large" />
                    </a-form-item>
                    <div class="grid grid-cols-2 gap-4">
                        <a-form-item :label="t('capacity_beds')" required>
                            <a-input-number v-model:value="roomForm.capacity" :min="1" class="w-full !rounded-xl" size="large" />
                        </a-form-item>
                        <a-form-item :label="t('bed_type')" required>
                            <a-select v-model:value="roomForm.bed_type" class="w-full !rounded-xl" size="large">
                                <a-select-option value="single">{{ t('single_bed') || 'Single Bed' }}</a-select-option>
                                <a-select-option value="bunk">{{ t('bunk_bed_2_levels') || 'Bunk Bed (2 Levels)' }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>
                </a-form>
            </div>
        </a-modal>

        <a-modal v-model:open="assignModal.visible" :title="t('assign_student')" @ok="handleAssignSubmit" centered class="premium-modal">
            <div class="py-6 space-y-8">
                <div v-if="assignModal.bed" class="p-6 rounded-[2rem] bg-primary/5 dark:bg-primary/10 border border-primary/20 flex items-center gap-5">
                    <div class="w-14 h-14 rounded-2xl bg-primary text-white flex items-center justify-center text-xl font-black shadow-lg shadow-primary/30"
                        :style="{ background: token.colorPrimary }">
                        {{ assignModal.bed.bed_number.split(' ').pop() }}
                    </div>
                    <div>
                        <div class="text-sm font-black text-slate-900 dark:text-white">{{ t('bed_assignment') || 'Bed Assignment' }}</div>
                        <div class="text-[10px] text-primary uppercase font-black tracking-widest mt-1" :style="{ color: token.colorPrimary }">
                            {{ assignModal.bed.bed_number }}
                        </div>
                    </div>
                </div>

                <a-form layout="vertical" class="space-y-8">
                    <a-form-item :label="t('select_student')" required class="!mb-0">
                        <a-select 
                            v-model:value="assignForm.student_id" 
                            show-search 
                            :placeholder="t('search_student_placeholder') || 'Search student name...'"
                            option-filter-prop="label"
                            class="w-full"
                        >
                            <a-select-option v-for="s in students" :key="s.id" :value="s.id" :label="s.user_information?.full_name">
                                <div class="flex items-center gap-3">
                                    <a-avatar size="small" :src="s.user_information?.avatar ? `/storage/${s.user_information.avatar}` : null" class="!rounded-lg">
                                        <UserOutlined />
                                    </a-avatar>
                                    <span class="text-xs font-bold">{{ s.user_information?.full_name }} <small class="text-slate-400 opacity-60">({{ s.code }})</small></span>
                                </div>
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <div class="space-y-4">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('payment_selection') || 'Payment Selection' }}</div>
                        <a-radio-group v-model:value="assignForm.payment_option" class="w-full flex gap-3">
                            <a-radio-button value="now" class="flex-1 !h-auto !py-4 !rounded-2xl flex flex-col items-center justify-center text-xs font-black">
                                <CheckCircleOutlined class="text-lg mb-1" /> {{ t('pay_now') || 'Pay Now' }}
                            </a-radio-button>
                            <a-radio-button value="later" class="flex-1 !h-auto !py-4 !rounded-2xl flex flex-col items-center justify-center text-xs font-black">
                                <ClockCircleOutlined class="text-lg mb-1" /> {{ t('pay_later') || 'Pay Later' }}
                            </a-radio-button>
                        </a-radio-group>
                    </div>

                    <div v-if="assignForm.payment_option === 'now'" class="p-6 rounded-[2rem] bg-emerald-500/5 border border-emerald-500/20 space-y-4 animate-in fade-in slide-in-from-top-2 duration-300">
                        <a-form-item :label="t('payment_method')" class="!mb-0">
                            <a-select v-model:value="assignForm.payment_method_id" :placeholder="t('select_method')" class="w-full">
                                <a-select-option v-for="pm in paymentMethods" :key="pm.id" :value="pm.id">
                                    {{ pm.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>

                    <div class="space-y-4">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ t('price_summary') || 'Price Summary' }}</div>
                        <div class="p-6 rounded-[2rem] bg-slate-50 dark:bg-white/5 border-2 border-dashed dark:border-slate-800 space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-bold text-slate-500">{{ currentFee?.fee_name || 'Administration Fee' }}</span>
                                <span class="text-sm font-black text-slate-900 dark:text-white">${{ currentFee?.amount || '10.00' }}</span>
                            </div>
                            <div class="h-px bg-slate-200 dark:bg-slate-800"></div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-black text-slate-900 dark:text-white">{{ t('total_to_pay') || 'Total to Pay' }}</span>
                                <span class="text-2xl font-black" :class="assignForm.payment_option === 'now' ? 'text-primary' : 'text-slate-400'"
                                    :style="assignForm.payment_option === 'now' ? { color: token.colorPrimary } : {}">
                                    ${{ currentFee?.amount || '10.00' }}
                                </span>
                            </div>
                            <div v-if="assignForm.payment_option === 'later'" class="text-[10px] text-amber-500 font-bold italic flex items-center gap-2">
                                <ClockCircleOutlined /> {{ t('will_be_charged_to_student_account') || 'Will be charged to student account' }}
                            </div>
                        </div>
                    </div>
                </a-form>
            </div>
        </a-modal>

        <a-modal v-model:open="billModal.visible" :title="t('generate_monthly_bill')" @ok="handleBillSubmit" centered width="500px" class="premium-modal">
            <div class="py-6 space-y-8">
                <div v-if="billModal.room" class="p-6 rounded-[2rem] bg-slate-50 dark:bg-white/5 border dark:border-slate-800">
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">{{ t('room_info') || 'Room Info' }}</div>
                    <div class="text-base font-black text-slate-900 dark:text-white">{{ billModal.room.dormitory?.name }} — Room {{ billModal.room.room_number }}</div>
                </div>
                <a-form layout="vertical">
                    <a-form-item :label="t('total_amount_usd')" required class="!mb-0">
                        <a-input-number v-model:value="billForm.total_amount" :min="0" :step="0.01" class="w-full !rounded-xl" size="large" prefix="$" />
                    </a-form-item>
                </a-form>
            </div>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    @apply bg-slate-200 dark:bg-slate-800 rounded-full;
}

:deep(.ant-select-selector) {
    @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}

:deep(.ant-form-item-label label) {
    @apply !text-[10px] !font-black !text-slate-400 !uppercase !tracking-widest;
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

:deep(.ant-radio-button-wrapper) {
    @apply dark:!bg-white/5 dark:!border-slate-800 dark:!text-slate-400;
}

:deep(.ant-radio-button-wrapper-checked) {
    background-color: v-bind('token.colorPrimary + "1a"') !important;
    border-color: v-bind('token.colorPrimary') !important;
    color: v-bind('token.colorPrimary') !important;
}
:deep(.dark .ant-radio-button-wrapper-checked) {
    background-color: v-bind('token.colorPrimary + "33"') !important;
}
</style>







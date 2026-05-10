<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
    LeftOutlined,
    FilterOutlined,
    SyncOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    CalendarOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    stats: Array,
    filters: Object,
    options: Object
})

const selectedYear = ref(props.filters.year)
const selectedSemester = ref(props.filters.semester_id)
const selectedShift = ref(props.filters.shift_id)

const isRefreshing = ref(false)

const handleFilterChange = () => {
    isRefreshing.value = true
    router.get(route('dashboard.curriculum.timetable.distribution'), {
        year: selectedYear.value,
        semester_id: selectedSemester.value,
        shift_id: selectedShift.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isRefreshing.value = false)
    })
}

const columns = [
    { title: 'កម្មវិធីសិក្សា (Curriculum)', dataIndex: 'name', key: 'name' },
    { title: 'ព័ត៌មានលម្អិត (Details)', dataIndex: 'details', key: 'details' },
    { title: 'ស្ថានភាពកាលវិភាគ (Timetable Status)', dataIndex: 'has_timetable', key: 'has_timetable', align: 'center' }
]

const totalCount = computed(() => props.stats.length)
const countWithTimetable = computed(() => props.stats.filter(i => i.has_timetable).length)
const countWithoutTimetable = computed(() => props.stats.filter(i => !i.has_timetable).length)

</script>

<template>
    <AuthenticatedLayout title="ស្ថានភាពកាលវិភាគតាមកម្មវិធីសិក្សា">
        <div class="max-w-7xl mx-auto p-4 md:p-6 space-y-6 font-kantumruy">

            <!-- Header -->
            <div class="flex flex-col gap-6 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div class="flex items-center gap-3">
                        <Link :href="route('dashboard')">
                            <a-button shape="circle" class="shadow-sm">
                                <LeftOutlined />
                            </a-button>
                        </Link>
                        <div>
                            <h1 class="text-2xl font-bold mb-1 text-blue-900 font-moul leading-tight">ស្ថានភាពកាលវិភាគតាមកម្មវិធីសិក្សា</h1>
                            <p class="text-gray-500 m-0 text-sm">ត្រួតពិនិត្យកម្មវិធីសិក្សាណាដែលមាន ឬមិនទាន់មានកាលវិភាគសិក្សា</p>
                        </div>
                    </div>
                </div>

                <!-- Filters Row -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 bg-gray-50 p-4 rounded-xl border border-gray-200">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-bold text-gray-500 uppercase ml-1">ឆ្នាំសិក្សា (Academic Year)</label>
                        <a-select v-model:value="selectedYear" @change="handleFilterChange" :loading="isRefreshing" class="w-full">
                            <a-select-option v-for="y in [2024, 2025, 2026, 2027]" :key="y" :value="y">{{ y }}</a-select-option>
                        </a-select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-bold text-gray-500 uppercase ml-1">ឆមាស (Semester)</label>
                        <a-select v-model:value="selectedSemester" @change="handleFilterChange" :loading="isRefreshing" placeholder="ទាំងអស់" allow-clear class="w-full">
                            <a-select-option v-for="item in options.semesters" :key="item.id" :value="item.id">{{ item.name }}</a-select-option>
                        </a-select>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-bold text-gray-500 uppercase ml-1">វេនសិក្សា (Study Shift)</label>
                        <a-select v-model:value="selectedShift" @change="handleFilterChange" :loading="isRefreshing" placeholder="ទាំងអស់" allow-clear class="w-full">
                            <a-select-option v-for="item in options.shifts" :key="item.id" :value="item.id">{{ item.name }}</a-select-option>
                        </a-select>
                    </div>
                    
                    <div class="flex items-end">
                        <a-button type="primary" block @click="handleFilterChange" class="bg-blue-600 h-[32px]">
                            <SyncOutlined :spin="isRefreshing" /> អាប់ដេត
                        </a-button>
                    </div>
                </div>
            </div>

            <!-- Summaries -->
            <a-row :gutter="[24, 24]">
                <a-col :xs="24" :md="8">
                    <div class="bg-white border border-gray-100 p-6 rounded-2xl flex items-center justify-between shadow-sm">
                        <div>
                            <div class="text-gray-500 font-bold mb-1 uppercase text-xs">កម្មវិធីសិក្សាសរុប</div>
                            <div class="text-3xl font-black text-gray-800">{{ totalCount }}</div>
                        </div>
                        <div class="w-14 h-14 rounded-full bg-gray-50 flex items-center justify-center text-gray-400 text-2xl">
                             <CalendarOutlined />
                        </div>
                    </div>
                </a-col>
                <a-col :xs="24" :md="8">
                    <div class="bg-green-50 border border-green-100 p-6 rounded-2xl flex items-center justify-between shadow-sm">
                        <div>
                            <div class="text-green-600 font-bold mb-1 uppercase text-xs">មានកាលវិភាគរួចរាល់</div>
                            <div class="text-3xl font-black text-green-700">{{ countWithTimetable }}</div>
                        </div>
                        <div class="w-14 h-14 rounded-full bg-green-100 flex items-center justify-center text-green-600 text-2xl">
                             <CheckCircleOutlined />
                        </div>
                    </div>
                </a-col>
                <a-col :xs="24" :md="8">
                    <div class="bg-red-50 border border-red-100 p-6 rounded-2xl flex items-center justify-between shadow-sm">
                        <div>
                            <div class="text-red-500 font-bold mb-1 uppercase text-xs">មិនទាន់មានកាលវិភាគ</div>
                            <div class="text-3xl font-black text-red-600">{{ countWithoutTimetable }}</div>
                        </div>
                        <div class="w-14 h-14 rounded-full bg-red-100 flex items-center justify-center text-red-500 text-2xl">
                             <CloseCircleOutlined />
                        </div>
                    </div>
                </a-col>
            </a-row>

            <a-card class="rounded-2xl shadow-sm border-gray-100 overflow-hidden">
                <a-table 
                    :columns="columns" 
                    :data-source="stats" 
                    :pagination="{ pageSize: 15 }"
                    bordered
                    row-key="id"
                    size="middle"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'name'">
                            <span class="font-bold text-gray-700">{{ record.name }}</span>
                        </template>
                        <template v-if="column.key === 'details'">
                            <span class="text-gray-500 text-xs">{{ record.details }}</span>
                        </template>
                        <template v-else-if="column.key === 'has_timetable'">
                            <a-tag v-if="record.has_timetable" color="success" class="rounded-full px-3">
                                <template #icon><CheckCircleOutlined /></template> រៀបចំរួចរាល់
                            </a-tag>
                            <a-tag v-else color="error" class="rounded-full px-3">
                                <template #icon><CloseCircleOutlined /></template> មិនទាន់មាន
                            </a-tag>
                        </template>
                    </template>
                </a-table>
            </a-card>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-kantumruy { font-family: 'Kantumruy Pro', sans-serif; }
.font-moul { font-family: 'Moul', cursive; }
</style>







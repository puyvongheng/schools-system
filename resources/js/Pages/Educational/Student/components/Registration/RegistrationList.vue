<template>
    <a-layout style="min-height: 100vh">
        <a-layout-content style="padding: 24px">
            <div class="mb-6 flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Student Registrations (បញ្ជីកិច្ចសន្យា)</h1>
                    <p class="text-gray-500">Manage annual student registration contracts and financial status</p>
                </div>
                <div class="flex gap-3">
                    <a-button type="primary" class="bg-blue-600">
                        <template #icon><PlusOutlined /></template>
                        New Registration
                    </a-button>
                </div>
            </div>

            <a-card :bordered="false" class="shadow-sm rounded-xl">
                <div class="mb-4 flex flex-wrap gap-4">
                    <a-select v-model:value="filters.academic_year_id" placeholder="Academic Year" style="width: 200px" allow-clear @change="fetchData">
                        <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">{{ ay.name }}</a-select-option>
                    </a-select>
                    <a-select v-model:value="filters.major_id" placeholder="Major" style="width: 200px" allow-clear @change="fetchData">
                        <a-select-option v-for="mj in majors" :key="mj.id" :value="mj.id">{{ mj.name }}</a-select-option>
                    </a-select>
                    <a-input-search v-model:value="filters.search" placeholder="Search student name or code..." style="width: 300px" @search="fetchData" />
                </div>

                <a-table 
                    :columns="columns" 
                    :data-source="registrations" 
                    :loading="loading" 
                    :pagination="pagination"
                    @change="handleTableChange"
                    row-key="id"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="flex items-center gap-3">
                                <a-avatar :src="record.student?.user_information?.avatar" :size="32">
                                    {{ record.student?.user_information?.first_name?.charAt(0) }}
                                </a-avatar>
                                <div>
                                    <div class="font-bold">{{ record.student?.user_information?.first_name }} {{ record.student?.user_information?.last_name }}</div>
                                    <div class="text-xs text-gray-400">{{ record.student?.code }}</div>
                                </div>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'fee'">
                            <div>
                                <div class="font-bold text-blue-600">${{ record.final_fee }}</div>
                                <div class="text-xs text-gray-400">Bal: ${{ record.balance }}</div>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'status'">
                            <a-tag :color="getStatusColor(record.status)">
                                {{ record.status.toUpperCase() }}
                            </a-tag>
                        </template>
                        <template v-else-if="column.key === 'action'">
                            <a-space>
                                <a-button type="link" @click="viewStudent(record.student_id)">View Profile</a-button>
                                <a-button type="link" color="primary">Manage Payment</a-button>
                            </a-space>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </a-layout-content>
    </a-layout>
</template>

<script setup>
import { ref, onMounted, reactive } from 'vue'
import { PlusOutlined, SearchOutlined } from '@ant-design/icons-vue'
import axios from 'axios'
import { router } from '@inertiajs/vue3'

const registrations = ref([])
const academicYears = ref([])
const majors = ref([])
const loading = ref(false)

const filters = reactive({
    academic_year_id: null,
    major_id: null,
    search: ''
})

const pagination = reactive({
    current: 1,
    pageSize: 10,
    total: 0
})

const columns = [
    { title: 'Student', key: 'student', width: 250 },
    { title: 'Major / Year', dataIndex: 'major', key: 'major' },
    { title: 'Academic Year', dataIndex: ['academic_year', 'name'], key: 'ay' },
    { title: 'Fee Status', key: 'fee' },
    { title: 'Status', key: 'status' },
    { title: 'Action', key: 'action', fixed: 'right' }
]

const fetchData = async () => {
    loading.value = true
    try {
        const response = await axios.get('/educational/api/registrations', {
            params: {
                ...filters,
                page: pagination.current,
                per_page: pagination.pageSize
            }
        })
        registrations.value = response.data.data
        pagination.total = response.data.total
        
        // Populate filters if not already done
        if (academicYears.value.length === 0) {
            academicYears.value = response.data.filters.academic_years
            majors.value = response.data.filters.majors
        }
    } catch (error) {
        console.error('Error fetching registrations:', error)
    } finally {
        loading.value = false
    }
}

const handleTableChange = (pag) => {
    pagination.current = pag.current
    fetchData()
}

const getStatusColor = (status) => {
    switch (status) {
        case 'paid': return 'success'
        case 'pending': return 'warning'
        case 'partially_paid': return 'processing'
        default: return 'default'
    }
}

const viewStudent = (id) => {
    router.visit(`/students/${id}`)
}

onMounted(() => {
    fetchData()
})
</script>

<style scoped>
:deep(.ant-card) {
    border-radius: 12px;
}
</style>







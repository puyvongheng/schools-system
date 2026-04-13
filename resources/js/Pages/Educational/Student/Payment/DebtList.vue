<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
    SearchOutlined,
    DollarOutlined,
    WarningOutlined,
    PhoneOutlined,
    EyeOutlined,
    ClearOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    debts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) }
})

const searchParams = ref({
    search: props.filters.search || '',
})

const columns = [
    { title: 'និស្សិត', dataIndex: 'student', key: 'student' },
    { title: 'ព័ត៌មានទំនាក់ទំនង', dataIndex: 'contact', key: 'contact' },
    { title: 'ថ្នាក់សិក្សា', dataIndex: 'class_info', key: 'class_info' },
    { title: 'កាលបរិច្ឆេទដល់កំណត់', dataIndex: 'date_due', key: 'date_due' },
    { title: 'ចំនួនទឹកប្រាក់ដែលជំពាក់សរុប (Debt)', dataIndex: 'balance', key: 'balance', align: 'right' },
    { title: 'Action', key: 'action', align: 'center', width: '100px' }
]

const handleSearch = () => {
    router.get(route('studentpayments.debts'), searchParams.value, {
        preserveState: true,
        replace: true
    })
}

const clearSearch = () => {
    searchParams.value.search = ''
    handleSearch()
}

const onChangePage = (page) => {
    router.get(route('studentpayments.debts'), { ...searchParams.value, page: page.current }, {
        preserveState: true,
        preserveScroll: true
    })
}

const getAvatarUrl = (user) => {
    return user?.avatar ? `/storage/${user.avatar}` : null;
}

const formatCurrency = (val) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(val || 0)
</script>

<template>
    <AuthenticatedLayout title="បញ្ជីនិស្សិតជំពាក់ប្រាក់">
        <div class="max-w-7xl mx-auto p-6 space-y-6">
            
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold flex items-center gap-2 text-red-600">
                        <WarningOutlined />
                        បញ្ជីនិស្សិតជំពាក់ប្រាក់សរុប (Outstanding Debts)
                    </h1>
                    <p class="text-gray-500 text-sm">បញ្ជីរាយនាមនិស្សិតដែលមានសមតុល្យនៅជំពាក់ និងហួសកាលកំណត់បង់ប្រាក់</p>
                </div>
                
                <div class="flex gap-2">
                    <a-input-search 
                        v-model:value="searchParams.search" 
                        placeholder="ស្វែងរកតាម ឈ្មោះ , អត្តលេខ..." 
                        style="width: 300px" 
                        @search="handleSearch"
                        allow-clear
                    />
                    <a-button @click="clearSearch" v-if="searchParams.search"><ClearOutlined /></a-button>
                </div>
            </div>

            <!-- Stats/Summary Card -->
            <a-row :gutter="24">
                <a-col :span="8">
                    <a-card class="rounded-xl shadow-sm border-l-4 border-l-red-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <div class="text-gray-500 text-sm font-bold uppercase">ចំនួននិស្សិតជំពាក់សរុប</div>
                                <div class="text-3xl font-black mt-2">{{ debts.total || 0 }} នាក់</div>
                            </div>
                            <div class="w-12 h-12 bg-red-50 text-red-500 flex items-center justify-center rounded-full text-xl shadow-sm">
                                <i class="fa-solid fa-users"></i>
                            </div>
                        </div>
                    </a-card>
                </a-col>
                <!-- NOTE: To sum total debt overall requires a separate query in the backend. 
                For now we just show pagination total. -->
            </a-row>

            <!-- Table -->
            <a-card class="rounded-xl shadow-sm">
                <a-table 
                    :columns="columns" 
                    :data-source="debts.data" 
                    :pagination="{
                        total: debts.total,
                        current: debts.current_page,
                        pageSize: debts.per_page,
                        showSizeChanger: false
                    }"
                    @change="onChangePage"
                    row-key="id"
                    bordered
                >
                    <template #bodyCell="{ column, record }">
                        
                        <template v-if="column.key === 'student'">
                            <div class="flex items-center gap-3">
                                <a-avatar :src="getAvatarUrl(record.user_information)" size="large" class="bg-blue-100 text-blue-600">
                                    {{ record.user_information?.first_name?.charAt(0) || 'S' }}
                                </a-avatar>
                                <div>
                                    <div class="font-bold text-gray-800 text-base">
                                        {{ record.user_information?.first_name }} {{ record.user_information?.last_name }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <a-tag color="blue">ID: {{ record.code }}</a-tag>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'contact'">
                            <div class="flex flex-col text-sm text-gray-600 gap-1">
                                <div><PhoneOutlined class="mr-1 text-green-600" /> {{ record.phone || record.user_information?.phone || 'គ្មានលេខទូរស័ព្ទ' }}</div>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'class_info'">
                            <div class="text-sm">
                                <template v-if="record.latest_enrollment">
                                    <div class="font-bold text-gray-700">
                                        {{ record.latest_enrollment.curriculum?.major_degree_level?.major?.name }} 
                                        ({{ record.latest_enrollment.curriculum?.major_degree_level?.degree_level?.name }})
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{ record.latest_enrollment.curriculum?.academic_year?.name }}
                                    </div>
                                </template>
                                <template v-else>
                                    <span class="text-gray-400">មិនឃើញមានការចុះឈ្មោះថ្នាក់</span>
                                </template>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'date_due'">
                            <!-- <span :class="{'text-red-500 font-bold': new Date(record.date_due) < new Date(), 'text-orange-500': new Date(record.date_due) >= new Date()}">
                                {{ record.date_due ? new Date(record.date_due).toLocaleDateString() : 'N/A' }}
                            </span> -->
                            <a-tag color="red"><WarningOutlined /> ជំពាក់</a-tag>
                        </template>

                        <template v-else-if="column.key === 'balance'">
                            <div class="text-lg font-black text-red-600">
                                {{ formatCurrency(record.balance) }}
                            </div>
                            <div class="text-xs text-gray-400">
                                តម្លៃសរុប: {{ formatCurrency(record.amount_due) }}
                            </div>
                        </template>

                        <template v-else-if="column.key === 'action'">
                            <a-button type="primary" ghost class="flex items-center justify-center w-full" :href="`/my_register?student_id=${record.id}`">
                                <EyeOutlined /> លម្អិត
                            </a-button>
                        </template>
                        
                    </template>
                </a-table>
            </a-card>
            
        </div>
    </AuthenticatedLayout>
</template>

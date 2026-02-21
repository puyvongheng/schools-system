<template>
    <AuthenticatedLayout :header-title="$t('ស្ថិតិពិន្ទុសរុប និង GPA តាមជំនាញ (Major GPA Statistics)')">
        <a-layout style="background: transparent; padding: 24px;">
            <a-card :bordered="false" class="glass-card shadow-sm">
                <!-- Header Section -->
                <template #title>
                    <a-space direction="vertical" size="small">
                        <a-typography-title :level="2" class="font-moul m-0" :style="{ color: token.colorPrimary }">
                            ស្ថិតិពិន្ទុសរុប និង GPA តាមជំនាញ
                        </a-typography-title>
                        <a-typography-text type="secondary">
                            វិភាគលទ្ធផលសិក្សាមធ្យមភាគ និងកម្រិត GPA របស់សិស្សតាមជំនាន់ និងឆ្នាំសិក្សា
                        </a-typography-text>
                    </a-space>
                </template>

                <template #extra>
                    <a-button shape="round" @click="() => router.get(route('educational.scores.dashboard'))">
                        <template #icon><DashboardOutlined /></template>
                        មឺនុយមេ
                    </a-button>
                </template>

                <!-- Filter Card -->
                <a-card size="small" :bordered="false" class="mb-6" :style="{ background: token.colorFillAlter, borderRadius: '12px' }">
                    <a-form layout="vertical">
                        <a-row :gutter="[16, 16]" align="bottom">
                            <a-col :xs="24" :sm="12" :md="8">
                                <a-form-item label="ឆ្នាំសិក្សា (Year)" class="mb-0">
                                    <a-select v-model:value="filters.academic_year_id" class="w-full" @change="reload">
                                        <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="8">
                                <a-form-item label="ជំនាន់ (Generation)" class="mb-0">
                                    <a-input v-model:value="filters.generation_id" placeholder="ឧ. 16" allowClear @pressEnter="reload" />
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="8">
                                <a-form-item label="ជំនាញ (Major)" class="mb-0">
                                    <a-select v-model:value="filters.major_id" show-search class="w-full" @change="reload">
                                        <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-form>
                </a-card>

                <!-- Status Info -->
                <div v-if="localData.length === 0" class="py-20 text-center">
                    <a-empty description="សូមជ្រើសរើស ឆ្នាំសិក្សា និង ជំនាញ ដើម្បីបង្ហាញទិន្នន័យ" />
                </div>

                <!-- Main Analysis Table -->
                <a-table 
                    v-else 
                    :dataSource="localData" 
                    :columns="yearColumns" 
                    :loading="isLoading" 
                    rowKey="year_level" 
                    bordered
                    :pagination="false"
                    class="premium-table"
                >
                    <template #expandedRowRender="{ record }">
                        <div class="expanded-list p-4 rounded-xl" :style="{ background: token.colorFillAlter }">
                            <div class="mb-3 font-moul text-xs" :style="{ color: token.colorPrimary }">
                                <TeamOutlined /> បញ្ជីសិស្សឆ្នាំទី {{ record.year_level }}
                            </div>
                            <a-table 
                                :columns="studentColumns" 
                                :data-source="record.students" 
                                :pagination="false" 
                                size="small"
                                rowKey="code" 
                                bordered
                                class="bg-white rounded-lg shadow-sm overflow-hidden"
                            >
                                <template #bodyCell="{ column, record: student }">
                                    <template v-if="column.dataIndex === 'total'">
                                        <a-typography-text :type="student.total < 50 ? 'danger' : 'success'" strong>
                                            {{ student.total }}
                                        </a-typography-text>
                                    </template>
                                </template>
                            </a-table>
                        </div>
                    </template>

                    <template #bodyCell="{ column, record }">
                        <template v-if="column.dataIndex === 'year_level'">
                            <span class="font-moul text-blue-600">ឆ្នាំទី {{ record.year_level }}</span>
                        </template>

                        <template v-else-if="column.dataIndex === 'avg_score'">
                            <a-statistic :value="record.avg_score" :precision="2" suffix="%"
                                :value-style="{ color: token.colorPrimary, fontSize: '18px', fontWeight: '800' }" />
                        </template>

                        <template v-else-if="column.dataIndex === 'gpa'">
                            <a-tag :color="record.gpa >= 3 ? 'green' : (record.gpa >= 2 ? 'blue' : 'orange')"
                                class="px-4 py-1 text-sm font-bold border-0 rounded-md">
                                GPA: {{ record.gpa.toFixed(2) }}
                            </a-tag>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </a-layout>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import { TeamOutlined, DashboardOutlined } from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { theme } from 'ant-design-vue'
import AOS from 'aos'
import 'aos/dist/aos.css'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    dropdowns: Object,
    filters: Object,
})

const filters = ref({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : props.dropdowns.academicYears[0]?.id,
    generation_id: props.filters.generation_id ?? null,
    major_id: props.filters.major_id ? Number(props.filters.major_id) : null,
})

const localData = ref([...props.data])
const isLoading = ref(false)

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})

watch(() => props.data, v => (localData.value = [...v]))

const yearColumns = [
    { title: 'ឆ្នាំសិក្សា (Year Level)', dataIndex: 'year_level', width: 240 },
    { title: 'ពិន្ទុសរុបមធ្យម (Avg Score)', dataIndex: 'avg_score', align: 'center' },
    { title: 'GPA រួម', dataIndex: 'gpa', align: 'center', width: 180 },
]

const studentColumns = [
    { title: 'អត្តលេខ', dataIndex: 'code', width: 160 },
    { title: 'ឈ្មោះសិស្ស (Latin Name)', dataIndex: 'name' },
    { title: 'ពិន្ទុរួម Weighted', dataIndex: 'total', align: 'center', width: 160 },
]

const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.major-gpa.index'), filters.value, {
        preserveState: true,
        preserveScroll: true,
        only: ['data', 'dropdowns', 'filters'],
        onFinish: () => (isLoading.value = false),
    })
}
</script>

<style scoped>
.font-moul { font-family: 'Moul', serif; }
.w-full { width: 100%; }

.premium-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter') !important;
    font-family: 'Moul', serif;
    font-size: 11px;
}

:deep(.ant-table-expanded-row-cell) {
    background: v-bind('token.colorFillSecondary') !important;
    padding: 16px !important;
}

.expanded-list {
    box-shadow: inset 0 2px 8px rgba(0,0,0,0.05);
}
</style>
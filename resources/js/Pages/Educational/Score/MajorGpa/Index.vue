<template>
    <AuthenticatedLayout header-title="ស្ថិតិពិន្ទុសរុប និង GPA តាមជំនាញ">
        <a-card class="mb-4 shadow-sm" :bordered="false">
            <a-form layout="vertical">
                <a-row :gutter="[16, 0]">
                    <a-col :xs="24" :sm="12" :md="8">
                        <a-form-item label="ឆ្នាំសិក្សា" required>
                            <a-select v-model:value="filters.academic_year_id" class="w-full" @change="reload">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="8">
                        <a-form-item label="ជំនាន់ (Generation)">
                            <a-input v-model:value="filters.generation_id" placeholder="ឧ. 16" allowClear
                                @pressEnter="reload" />
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="8">
                        <a-form-item label="ជំនាញ (Major)" required>
                            <a-select v-model:value="filters.major_id" show-search class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-card>

        <div v-if="!filters.academic_year_id || !filters.major_id"
            class="py-20 text-center bg-white rounded-lg border-dashed border-2 border-gray-200">
            <a-empty description="សូមជ្រើសរើស ឆ្នាំសិក្សា និង ជំនាញ ដើម្បីបង្ហាញទិន្នន័យ" />
        </div>

        <a-table v-else :dataSource="localData" :columns="yearColumns" :loading="isLoading" rowKey="year_level" bordered
            :pagination="false">
            <template #expandedRowRender="{ record }">
                <div class="p-2 bg-gray-50 rounded shadow-inner">
                    <div class="mb-2 font-bold text-blue-700">
                        <TeamOutlined /> បញ្ជីសិស្សឆ្នាំទី {{ record.year_level }}
                    </div>
                    <a-table :columns="studentColumns" :data-source="record.students" :pagination="false" size="small"
                        rowKey="code" bordered>
                        <template #bodyCell="{ column, record: student }">
                            <template v-if="column.dataIndex === 'total'">
                                <span
                                    :class="student.total < 50 ? 'text-red-500 font-bold' : 'text-green-600 font-bold'">
                                    {{ student.total }}
                                </span>
                            </template>
                        </template>
                    </a-table>
                </div>
            </template>

            <template #bodyCell="{ column, record }">
                <template v-if="column.dataIndex === 'year_level'">
                    <span class="font-bold text-gray-800">ឆ្នាំទី {{ record.year_level }}</span>
                </template>

                <template v-else-if="column.dataIndex === 'avg_score'">
                    <a-statistic :value="record.avg_score" :precision="2" suffix="pt"
                        :value-style="{ color: '#1d4ed8', fontSize: '16px', fontWeight: 'bold' }" />
                </template>

                <template v-else-if="column.dataIndex === 'gpa'">
                    <a-tag :color="record.gpa >= 3 ? 'green' : (record.gpa >= 2 ? 'blue' : 'orange')"
                        class="px-3 py-1 text-sm font-bold">
                        GPA: {{ record.gpa.toFixed(2) }}
                    </a-tag>
                </template>
            </template>
        </a-table>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, watch, computed } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { TeamOutlined } from '@ant-design/icons-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    const props = defineProps({
        data: Array,
        dropdowns: Object,
        filters: Object,
    })

    /* =========================
     | FILTER STATE
     ========================= */
    const filters = ref({
        academic_year_id: props.filters.academic_year_id
            ? Number(props.filters.academic_year_id)
            : props.dropdowns.academicYears[0]?.id,

        generation_id: props.filters.generation_id ?? null,

        major_id: props.filters.major_id
            ? Number(props.filters.major_id)
            : null,
    })

    const localData = ref([...props.data])
    const isLoading = ref(false)

    // Update ទិន្នន័យពេល Props ប្តូរ
    watch(() => props.data, v => (localData.value = [...v]))

    /* =========================
     | COLUMNS CONFIG
     ========================= */
    const yearColumns = [
        { title: 'ឆ្នាំសិក្សា (Level)', dataIndex: 'year_level', width: 200 },
        { title: 'ពិន្ទុសរុបមធ្យម (Avg Score)', dataIndex: 'avg_score', align: 'center' },
        { title: 'GPA រួម', dataIndex: 'gpa', align: 'center', width: 150 },
    ]

    const studentColumns = [
        { title: 'អត្តលេខ', dataIndex: 'code', width: 150 },
        { title: 'ឈ្មោះសិស្ស (Latin Name)', dataIndex: 'name' },
        { title: 'ពិន្ទុរួម Weighted', dataIndex: 'total', align: 'center', width: 150 },
    ]

    /* =========================
     | ACTIONS
     ========================= */
    const reload = () => {
        isLoading.value = true
        router.get(
            route('educational.scores.major-gpa.index'),
            filters.value,
            {
                preserveState: true,
                preserveScroll: true,
                only: ['data', 'dropdowns', 'filters'],
                onFinish: () => (isLoading.value = false),
            }
        )
    }
</script>

<style scoped>
    .w-full {
        width: 100%;
    }

    :deep(.ant-table-expanded-row-cell) {
        background: #f9fafb !important;
    }
</style>
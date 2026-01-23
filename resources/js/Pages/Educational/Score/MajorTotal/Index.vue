<template>
    <AuthenticatedLayout header-title="បូកពិន្ទុសរុបតាមជំនាញ (Major Summary)">
        <!-- FILTER -->
        <a-card class="mb-4 shadow-sm" :bordered="false">
            <a-form layout="vertical">
                <a-row :gutter="[16, 0]">
                    <!-- Academic Year -->
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item label="ឆ្នាំសិក្សា" required>
                            <a-select v-model:value="filters.academic_year_id" class="w-full"
                                @change="handleYearChange">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Semester -->
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item label="ឆមាស" required>
                            <a-select v-model:value="filters.semester_id" class="w-full" placeholder="ជ្រើសឆមាស"
                                @change="reload">
                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Major -->
                    <a-col :xs="24" :sm="12" :md="5">
                        <a-form-item label="ជំនាញ (Major)" required>
                            <a-select v-model:value="filters.major_id" show-search class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Year Level -->
                    <a-col :xs="24" :sm="12" :md="5">
                        <a-form-item label="ឆ្នាំសិក្សា (Level)">
                            <a-radio-group v-model:value="filters.year_level" button-style="solid" class="w-full"
                                @change="reload">
                                <a-radio-button value="">All</a-radio-button>
                                <a-radio-button v-for="n in 4" :key="n" :value="String(n)">
                                    {{ n }}
                                </a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </a-col>

                    <!-- Shift -->
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item label="វេន (Shift)">
                            <a-select v-model:value="filters.shift_id" class="w-full" allowClear @change="reload">
                                <a-select-option v-for="s in dropdowns.shifts" :key="s.id" :value="s.id">
                                    {{ s.name_kh }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="6" class="text-right">
                        <a-form-item label=" ">
                            <a-button type="primary" danger
                                :disabled="!filters.academic_year_id || !filters.semester_id || !filters.major_id"
                                @click="downloadPdf">
                                <template #icon>
                                    <FilePdfOutlined />
                                </template>
                                នាំចេញជា PDF
                            </a-button>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-card>

        <!-- EMPTY -->
        <div v-if="!filters.academic_year_id || !filters.semester_id || !filters.major_id"
            class="py-20 text-center bg-white rounded-lg border-dashed border-2 border-gray-200">
            <a-empty description="សូមជ្រើសរើស ឆ្នាំសិក្សា ឆមាស និង ជំនាញ" />
        </div>

        <!-- TABLE -->
        <a-table v-else :dataSource="localData" :columns="columns" :loading="isLoading" rowKey="code" bordered
            :pagination="false">
            <template #bodyCell="{ column, record }">
                <template v-if="column.dataIndex === 'name'">
                    <div class="font-semibold">{{ record.name }}</div>
                    <div class="text-xs text-gray-400">{{ record.code }}</div>
                </template>

                <template v-else-if="column.dataIndex === 'total'">
                    <span class="text-blue-600 font-bold">
                        {{ record.total }}
                    </span>
                </template>

                <template v-else-if="column.dataIndex === 'rank'">
                    <a-tag color="purple">
                        {{ record.rank }}
                    </a-tag>
                </template>
            </template>
        </a-table>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, watch, computed } from 'vue'
    import { router } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { FilePdfOutlined } from '@ant-design/icons-vue'

    const props = defineProps({
        data: Array,
        dropdowns: Object,
        filters: Object,
    })

    const downloadPdf = () => {
        const params = new URLSearchParams(filters.value).toString()
        const url = route('educational.scores.major-total.pdf') + '?' + params
        window.open(url, '_blank')
    }
    
    const filters = ref({
        academic_year_id: props.filters.academic_year_id
            ? Number(props.filters.academic_year_id)
            : (props.dropdowns.academicYears[0]?.id || null),

        semester_id: props.filters.semester_id
            ? Number(props.filters.semester_id)
            : null,

        major_id: props.filters.major_id
            ? Number(props.filters.major_id)
            : null,

        generation_id: props.filters.generation_id
            ? Number(props.filters.generation_id)
            : null,

        shift_id: props.filters.shift_id
            ? Number(props.filters.shift_id)
            : null,

        // ចំពោះ year_level បើបងចង់ប្រើ String សម្រាប់ Radio Button ទុកដដែលក៏បាន
        year_level: props.filters.year_level !== undefined
            ? String(props.filters.year_level)
            : '',

        search: props.filters.search ?? '',
    })

    const localData = ref([...props.data])
    const isLoading = ref(false)

    watch(() => props.data, v => (localData.value = [...v]))

    const columns = computed(() => [
        {
            title: 'ឈ្មោះសិស្ស',
            dataIndex: 'name',
        },
        {
            title: 'ពិន្ទុសរុប',
            dataIndex: 'total',
            align: 'center',
            width: 140,
        },
        {
            title: 'ចំណាត់ថ្នាក់',
            dataIndex: 'rank',
            align: 'center',
            width: 120,
        },
    ])

    const reload = () => {
        isLoading.value = true
        router.get(
            route('educational.scores.major-total.index'),
            filters.value,
            {
                preserveState: true,
                preserveScroll: true,
                only: ['data', 'dropdowns', 'filters'],
                onFinish: () => (isLoading.value = false),
            }
        )
    }

    const handleYearChange = () => {
        filters.value.semester_id = null
        reload()
    }
</script>

<style scoped>
    .w-full {
        width: 100%;
    }
</style>

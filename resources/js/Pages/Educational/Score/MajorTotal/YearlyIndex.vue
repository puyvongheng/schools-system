<script setup>
import { ref, reactive, computed, watch, h } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Link } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import {
    DashboardOutlined,
    TableOutlined,
    FilePdfOutlined,
    ReloadOutlined,
    SearchOutlined,
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    subjects: Array,
    dropdowns: Object,
    filters: Object,
})

const localStudents = ref([...props.data])
const isLoading = ref(false)

const sortState = reactive({
    columnKey: 'total',
    order: 'descend',
})

watch(() => props.data, v => {
    localStudents.value = [...v]
    applyLocalSort()
})

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : props.dropdowns.academicYears[0]?.id,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
    year_level: props.filters.year_level !== undefined ? String(props.filters.year_level) : '',
    search: props.filters.search ?? '',
})

const isFilterComplete = computed(() => {
    return filters.academic_year_id &&
           filters.generation_id &&
           filters.major_degree_level_id &&
           filters.year_level
})

// ── Search Highlighting ───────────────────────────
const highlightSearch = (text) => {
    if (!filters.search) return text
    const search = filters.search.toString().toLowerCase()
    const content = text.toString()
    const parts = content.split(new RegExp(`(${search})`, 'gi'))
    return parts.map((part, i) =>
        part.toLowerCase() === search
            ? h('mark', { key: i, style: { backgroundColor: '#ffc069', padding: '0' } }, part)
            : part
    )
}

// ── Columns ───────────────────────────────────────
const columns = computed(() => {
    const cols = [
        { title: '#', key: 'rowNo', width: 50, align: 'center', fixed: 'left' },
        { title: t('avatar'), key: 'avatar', width: 60, align: 'center', fixed: 'left' },
        {
            title: t('code'),
            dataIndex: 'code',
            key: 'code',
            width: 100,
            fixed: 'left',
            sorter: true,
            customFilterDropdown: true
        },
        {
            title: t('student_name'),
            key: 'name',
            width: 200,
            fixed: 'left',
            sorter: true,
            customFilterDropdown: true
        },
    ]

    // Dynamic Subject Columns
    props.subjects.forEach(sub => {
        cols.push({
            title: sub.name,
            key: `sub_${sub.id}`,
            dataIndex: `sub_${sub.id}`,
            width: 110,
            align: 'center',
            sorter: true,
        })
    })

    cols.push(
        { title: t('total'), key: 'total', dataIndex: 'total', width: 90, align: 'center', sorter: true, fixed: 'right' },
        { title: t('average'), key: 'avg', dataIndex: 'avg', width: 80, align: 'center', sorter: true, fixed: 'right' },
        { title: t('grade'), key: 'grade', dataIndex: 'grade', width: 70, align: 'center', sorter: true, fixed: 'right' },
        { title: t('rank'), key: 'rank', dataIndex: 'rank', width: 70, align: 'center', sorter: true, fixed: 'right' },
    )

    return cols
})

const handleTableChange = (pagination, tableFilters, sorter) => {
    sortState.columnKey = sorter.columnKey
    sortState.order = sorter.order
    applyLocalSort()
}

const applyLocalSort = () => {
    if (!sortState.columnKey || !sortState.order) return
    const key = sortState.columnKey
    const isAsc = sortState.order === 'ascend'

    localStudents.value.sort((a, b) => {
        let vA = a[key], vB = b[key]
        if (key === 'name') { vA = a.khmer_name; vB = b.khmer_name }
        if (vA < vB) return isAsc ? -1 : 1
        if (vA > vB) return isAsc ? 1 : -1
        return 0
    })
}

const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.major-total.yearly'), filters, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isLoading.value = false),
    })
}

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams()
    Object.keys(filters).forEach(k => { if (filters[k]) params.append(k, filters[k]) })
    return `/educational/scores/major-total/yearly/pdf?${params.toString()}`
})

const getGradeColor = (grade) => {
    if (grade === 'A') return '#22c55e'
    if (grade === 'B') return '#3b82f6'
    if (grade === 'C') return '#eab308'
    if (grade === 'D') return '#f97316'
    return '#ef4444'
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('annual_major_summary')">
        <a-page-header
            :title="t('annual_major_summary')"
            style="padding: 0 0 16px 0"
        >
            <template #extra>
                <a-space wrap>
                    <Link :href="route('educational.scores.major-total.index', filters)">
                        <a-button><TableOutlined /> {{ t('semester_summary') }}</a-button>
                    </Link>
                    <PdfExporter :pdfUrl="exportPdfUrl" :disabled="!isFilterComplete">
                        <template #button-label><span>{{ t('export_pdf') }}</span></template>
                    </PdfExporter>
                </a-space>
            </template>
        </a-page-header>

        <!-- ── Filter Bar ── -->
        <a-card size="small" class="mb-4">
            <a-form layout="vertical">
                <a-row :gutter="[12, 0]">
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item :label="t('academic_year')">
                            <a-select v-model:value="filters.academic_year_id" class="w-full" @change="reload">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item :label="t('generation')">
                            <a-select v-model:value="filters.generation_id" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="g in dropdowns.generations" :key="g.id" :value="g.id">{{ g.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="6">
                        <a-form-item :label="t('major')">
                            <a-select v-model:value="filters.major_degree_level_id" show-search allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="3">
                        <a-form-item :label="t('year_level')">
                            <a-select v-model:value="filters.year_level" allow-clear class="w-full" @change="reload">
                                 <a-select-option v-for="n in 4" :key="n" :value="String(n)">{{ n }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

               
                </a-row>
            </a-form>
        </a-card>

            <div v-if="!isFilterComplete" class="p-20 text-center">
                <a-empty :description="t('msg_please_select_all_filters')" />
            </div>
            <a-table
                v-else
                :columns="columns"
                :data-source="localStudents"
                :loading="isLoading"
                :pagination="false"
                row-key="student_id"
                size="small"
                bordered
                :scroll="{ x: 'max-content', y: 'calc(100vh - 380px)' }"
                @change="handleTableChange"
            >
                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'rowNo'">
                        <span class="text-xs text-gray-400">{{ index + 1 }}</span>
                    </template>
                    <template v-if="column.key === 'avatar'">
                        <a-avatar :size="32" :src="record.avatar ? `/storage/${record.avatar}` : null" class="border border-gray-100 shadow-sm">
                            {{ record.khmer_name?.charAt(0) }}
                        </a-avatar>
                    </template>
                    <template v-if="column.key === 'code'">
                        <a-typography-text code class="text-xs">{{ record.code }}</a-typography-text>
                    </template>
                    <template v-if="column.key === 'name'">
                        <div class="flex flex-col leading-tight">
                            <small class="text-gray-400 uppercase text-[10px]">{{ record.latin_name }}</small>
                            <span class="font-bold text-sm">{{ highlightSearch(record.khmer_name) }}</span>
                        </div>
                    </template>
                    
                    <template v-if="column.key === 'grade'">
                        <a-tag :color="getGradeColor(record.grade)" class="m-0 font-bold border-none px-3" :style="{ color: 'white' }">
                            {{ record.grade }}
                        </a-tag>
                    </template>

                    <template v-if="column.key === 'rank'">
                        <a-tag :color="record.rank <= 3 ? 'gold' : 'blue'" class="m-0 font-black">
                            #{{ record.rank }}
                        </a-tag>
                    </template>

                    <template v-if="column.key === 'total'">
                        <span class="font-bold text-blue-600">{{ record.total }}</span>
                    </template>

                    <template v-if="column.key.startsWith('sub_')">
                        <span :class="record[column.key] < 50 ? 'text-red-500 font-bold' : 'text-gray-700'">
                            {{ record[column.key] }}
                        </span>
                    </template>
                </template>
            </a-table>
    </AuthenticatedLayout>
</template>


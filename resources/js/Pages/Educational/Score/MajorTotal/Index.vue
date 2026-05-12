<script setup>
import { ref, reactive, computed, watch, h } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Link } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import {
    ReloadOutlined,
    SearchOutlined,
    TrophyOutlined,
    TableOutlined,
    TeamOutlined,
    SafetyCertificateOutlined,
    FileZipOutlined,
    SaveOutlined,
    InfoCircleOutlined,
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    subjects: Array,
    dropdowns: Object,
    filters: Object,
    grade_settings: Array,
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
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
    year_level: props.filters.year_level !== undefined ? String(props.filters.year_level) : '',
    shift_id: props.filters.shift_id ? Number(props.filters.shift_id) : null,
    search: props.filters.search ?? '',
})

const isFilterComplete = computed(() => {
    return filters.academic_year_id &&
           filters.semester_id &&
           filters.generation_id &&
           filters.major_degree_level_id &&
           filters.shift_id &&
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
        { title: '#', key: 'rowNo', fixed: 'left' },
        { title: t('avatar'), key: 'avatar', },
        {
            title: t('code'),
            dataIndex: 'code',
            key: 'code',
            sorter: true,
            customFilterDropdown: true
        },
        {
            title: t('student_name'),
            key: 'name',
            sorter: true,
            customFilterDropdown: true
        },
        {
            title: t('gender') || 'Sex',
            dataIndex: 'gender',
            key: 'gender',
            align: 'center',
            sorter: true,
        },
        {
            title: t('dob') || 'DOB',
            dataIndex: 'dob',
            key: 'dob',
            align: 'center',
            sorter: true,
        },
    ]

    // Dynamic Subject Columns
    props.subjects.forEach(sub => {
        cols.push({
            title: sub.name,
            key: `sub_${sub.id}`,
            dataIndex: `sub_${sub.id}`,
            align: 'center',
            sorter: true,
        })
    })

    cols.push(
        { title: t('total'), key: 'total', dataIndex: 'total', sorter: true, },
        { title: t('average'), key: 'avg', dataIndex: 'avg', sorter: true, },
        { title: 'GPA', key: 'gpa', dataIndex: 'gpa', sorter: true, },
        { title: t('grade'), key: 'grade', dataIndex: 'grade', sorter: true,  },
        { title: t('rank'), key: 'rank', dataIndex: 'rank', sorter: true, },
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
    router.get(route('educational.scores.major-total.index'), filters, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isLoading.value = false),
    })
}

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams()
    Object.keys(filters).forEach(k => { if (filters[k]) params.append(k, filters[k]) })
    return `/educational/scores/major-total/pdf?${params.toString()}`
})

const resolveGradeInfo = (score) => {
    if (!props.grade_settings) return { grade: '—', is_passing: false }
    const s = Number(score)
    const g = props.grade_settings.find(gs => s >= Number(gs.min_score) && s <= Number(gs.max_score))
    return g || { grade: '—', is_passing: false }
}

const downloadZip = () => {
    const params = new URLSearchParams()
    Object.keys(filters).forEach(k => { if (filters[k]) params.append(k, filters[k]) })
    window.open(`/educational/scores/major-total/zip?${params.toString()}`, '_blank')
}

const isSaving = ref(false)
const saveToSummary = () => {
    isSaving.value = true
    router.post(route('educational.scores.major-total.save-summary'), filters, {
        preserveScroll: true,
        onFinish: () => (isSaving.value = false),
    })
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('major_total_score')">
        <a-page-header
            :title="t('major_total_score')"
            class="responsive-header"
            style="padding: 0 0 16px 0"
        >
            <template #extra>
                <a-space wrap>
                    <Link :href="route('educational.scores.major-total.by-class', filters)">
                        <a-button><TeamOutlined /> {{ t('class_summary') || 'Class Summary' }}</a-button>
                    </Link>
                 
            
                    
                    <Link :href="route('educational.scores.major-total.yearly', filters)">
                        <a-button >{{ t('annual_summary') }}</a-button>
                    </Link>

                    <Link :href="route('educational.scores.major-total.all-years', filters)">
                        <a-button ><SafetyCertificateOutlined /> {{ t('all_years_summary') || 'All Years' }}</a-button>
                    </Link>

                    <PdfExporter :pdfUrl="exportPdfUrl" :disabled="!isFilterComplete">
                        <template #button-label><span>{{ t('export_pdf') }}</span></template>
                    </PdfExporter>

                    <a-button 
                        v-if="filters.academic_year_id && filters.semester_id"
                        type="primary" 
                        class="bg-green-600"
                        @click="downloadZip"
                    >
                        <template #icon><FileZipOutlined /></template>
                        Download ZIP
                    </a-button>

                    <a-button 
                        v-if="isFilterComplete"
                        type="primary" 
                        danger
                        :loading="isSaving"
                        @click="saveToSummary"
                    >
                        <template #icon><SaveOutlined /></template>
                        {{ t('save_to_summary') || 'Save to Summary' }}
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

        <!-- ── Filter Bar ── -->
            <a-form layout="vertical">
                <a-row :gutter="[12, 0]">
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item :label="t('academic_year')">
                            <a-select v-model:value="filters.academic_year_id" class="w-full" @change="filters.semester_id = null; reload()">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    
                    <a-col :xs="24" :sm="12" :md="3">
                        <a-form-item :label="t('semester')">
                            <a-select v-model:value="filters.semester_id" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="3">
                        <a-form-item :label="t('generation')">
                            <a-select v-model:value="filters.generation_id" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="g in dropdowns.generations" :key="g.id" :value="g.id">{{ g.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="5">
                        <a-form-item :label="t('major')">
                            <a-select v-model:value="filters.major_degree_level_id" show-search allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="12" :md="2">
                        <a-form-item :label="t('shift')">
                            <a-select v-model:value="filters.shift_id" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="sh in dropdowns.shifts" :key="sh.id" :value="sh.id">{{ sh.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="12" :md="2">
                        <a-form-item :label="t('year_level')">
                            <a-select v-model:value="filters.year_level" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="n in 4" :key="n" :value="String(n)">{{ n }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                </a-row>
            </a-form>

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
                bordered
                :scroll="{ x: 'max-content' }"
                @change="handleTableChange"
            >
                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters }">
                    <div class="p-2 flex flex-col gap-2 shadow-lg bg-white rounded-md border border-gray-100">
                        <a-input
                            :value="selectedKeys[0]"
                            class="w-40"
                            @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                            @pressEnter="filters.search = selectedKeys[0]; reload(); confirm()"
                        />
                        <div class="flex justify-between">
                            <a-button type="primary" size="small" @click="filters.search = selectedKeys[0]; reload(); confirm()">{{ t('ok') }}</a-button>
                            <a-button size="small" @click="filters.search = ''; reload(); clearFilters(); confirm()">{{ t('reset') }}</a-button>
                        </div>
                    </div>
                </template>

                <template #bodyCell="{ column, record, index }">
                    <template v-if="column.key === 'rowNo'">
                        <span class="text-xs text-gray-400">{{ index + 1 }}</span>
                    </template>
                    <template v-if="column.key === 'avatar'">
                        <AvatarTable 
                            :avatar="record.avatar" 
                            :first-name="record.khmer_name"
                            fallback-char="S"
                            :size="32"
                        />
                    </template>
                    <template v-if="column.key === 'code'">
                        <a-typography-text code class="text-xs">{{ record.code }}</a-typography-text>
                    </template>
                     <template v-if="column.key === 'name'">
                        <div class="flex flex-col leading-tight">
                            <a-typography-text type="secondary" class="!text-[10px]">{{ record.latin_name }}</a-typography-text>
                            <a-typography-text class="!text-sm">{{ highlightSearch(record.khmer_name) }}</a-typography-text>
                        </div>
                    </template>
                    
                     <template v-if="column.key === 'gender'">
                        <a-tag :color="record.gender === 'ស្រី' || record.gender === 'Female' ? 'pink' : 'blue'" class="!m-0 !border-none">
                            {{ record.gender }}
                        </a-tag>
                    </template>

                     <template v-if="column.key === 'dob'">
                        <a-typography-text type="secondary" class="!text-xs">
                             {{ record.dob ? new Date(record.dob).toLocaleDateString('en-GB') : '—' }}
                        </a-typography-text>
                    </template>
                    
                     <template v-if="column.key === 'grade'">
                        <a-tag 
                            :color="resolveGradeInfo(record.avg).is_passing ? 'success' : 'error'" 
                            class="!m-0 !border-none !px-3"
                        >
                            {{ resolveGradeInfo(record.avg).grade }}
                        </a-tag>
                    </template>

                     <template v-if="column.key === 'rank'">
                        <a-tag :color="record.rank <= 3 ? 'gold' : 'blue'" class="!m-0 !border-none">
                            #{{ record.rank }}
                        </a-tag>
                    </template>

                    <template v-else-if="column.key === 'total'">
                        <a-typography-text strong class="!text-blue-600">{{ record.total }}</a-typography-text>
                    </template>

                    <template v-else>
                        <Link 
                            :href="route('educational.scores.index', { ...filters, subject_id: column.key.split('_')[1] })"
                            class="flex flex-col items-center hover:opacity-80 transition-opacity"
                        >
                            <a-typography-text :type="record[column.key] < 50 ? 'danger' : ''" class="!text-sm">
                                {{ record[column.key] }}
                            </a-typography-text>
                             <a-tag 
                                v-if="grade_settings?.length"
                                :color="resolveGradeInfo(record[column.key]).is_passing ? 'success' : 'error'" 
                                size="small" 
                                class="!text-[9px] !px-1 !h-3 !leading-3 !mt-1 !border-none"
                            >
                                {{ resolveGradeInfo(record[column.key]).grade }}
                            </a-tag>
                        </Link>
                    </template>
                </template>

                <template #footer v-if="grade_settings?.length">
                     <div class="p-3 border-t">
                        <div class="flex items-center gap-2 mb-2">
                             <InfoCircleOutlined class="text-primary" />
                             <a-typography-text type="secondary" class="!text-[11px]">
                                 ចំណាំ (Note) : Grade & Description
                             </a-typography-text>
                        </div>
                        <a-row :gutter="[16, 8]">
                            <a-col v-for="g in grade_settings" :key="g.id" :xs="12" :sm="8" :md="4">
                                 <div class="flex items-baseline gap-2">
                                    <a-typography-text 
                                        :type="g.is_passing ? 'primary' : 'danger'"
                                        class="!text-sm" 
                                        :style="{ color: g.is_passing ? token.colorPrimary : '#ff4d4f', minWidth: '25px' }"
                                    >
                                        {{ g.grade }}
                                    </a-typography-text>
                                     <div class="flex flex-col leading-tight">
                                        <a-typography-text class="!text-[11px]">
                                            {{ g.description }}
                                        </a-typography-text>
                                        <a-typography-text type="secondary" class="!text-[10px] !italic">
                                            ({{ Number(g.min_score) }}-{{ Number(g.max_score) }}%)
                                        </a-typography-text>
                                    </div>
                                </div>
                            </a-col>
                        </a-row>
                    </div>
                </template>
            </a-table>
    </AuthenticatedLayout>
</template>

<style scoped>
@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
</style>







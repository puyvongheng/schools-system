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
    SafetyCertificateOutlined,
    InfoCircleOutlined,
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    subjects: Array,
    dropdowns: Object,
    filters: Object,
    grade_settings: Array,
    subjects_by_semester: Array,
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
        { title: '#', key: 'rowNo', align: 'center', fixed: 'left' },
        { title: t('avatar'), key: 'avatar', align: 'center', fixed: 'left' },
        {
            title: t('code'),
            dataIndex: 'code',
            key: 'code',
            fixed: 'left',
            sorter: true,
            customFilterDropdown: true
        },
        {
            title: t('student_name'),
            key: 'name',
            fixed: 'left',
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

    // Dynamic Subject Columns grouped by Semester
    if (props.subjects_by_semester?.length) {
        props.subjects_by_semester.forEach(sem => {
            const semSubjects = sem.subjects.map(sub => ({
                title: sub.name,
                key: `sub_${sub.id}`,
                dataIndex: `sub_${sub.id}`,
                align: 'center',
                sorter: true,
                semester_id: sem.semester_id,
            }))

            // Add Semester Average column
            semSubjects.push({
                title: 'AVG',
                key: `sem_avg_${sem.semester_id}`,
                dataIndex: `sem_avg_${sem.semester_id}`,
                align: 'center',
                className: 'sem-avg-col'
            })

            cols.push({
                title: sem.semester_name,
                align: 'center',
                className: 'semester-group-header',
                children: semSubjects
            })
        })
    } else {
        // Fallback to flat subjects if no semester grouping available
        props.subjects.forEach(sub => {
            cols.push({
                title: sub.name,
                key: `sub_${sub.id}`,
                dataIndex: `sub_${sub.id}`,
                align: 'center',
                sorter: true,
            })
        })
    }

    cols.push(
        { title: t('total'), key: 'total', dataIndex: 'total', align: 'center', sorter: true, fixed: 'right' },
        { title: t('average'), key: 'avg', dataIndex: 'avg', align: 'center', sorter: true, fixed: 'right' },
        { title: 'GPA', key: 'gpa', dataIndex: 'gpa', align: 'center', sorter: true, fixed: 'right' },
        { title: t('grade'), key: 'grade', dataIndex: 'grade', align: 'center', sorter: true, fixed: 'right' },
        { title: t('rank'), key: 'rank', dataIndex: 'rank', align: 'center', sorter: true, fixed: 'right' },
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

const resolveGradeInfo = (score) => {
    if (!props.grade_settings) return { grade: '—', is_passing: false }
    const s = Number(score)
    const g = props.grade_settings.find(gs => s >= Number(gs.min_score) && s <= Number(gs.max_score))
    return g || { grade: '—', is_passing: false }
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('annual_major_summary')">
        <PageHeader :title="t('annual_major_summary')">
            <template #extra>
          
         
                <Link :href="route('educational.scores.major-total.index', filters)">
                    <a-button><TableOutlined /> {{ t('semester_summary') }}</a-button>
                </Link>
                <Link :href="route('educational.scores.major-total.all-years', filters)">
                    <a-button ><SafetyCertificateOutlined /> {{ t('all_years_summary') || 'All Years' }}</a-button>
                </Link>
                <PdfExporter :pdfUrl="exportPdfUrl" :disabled="!isFilterComplete"/>
            </template>
        </PageHeader>

        <!-- ── Filter Bar ── -->
            <a-form layout="vertical">
                <a-row :gutter="[12, 0]">
                    <a-col :xs="24" :sm="12" :md="5">
                        <a-form-item :label="t('academic_year')">
                            <a-select v-model:value="filters.academic_year_id" class="w-full" @change="reload">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="5">
                        <a-form-item :label="t('generation')">
                            <a-select v-model:value="filters.generation_id" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="g in dropdowns.generations" :key="g.id" :value="g.id">{{ g.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="10">
                        <a-form-item :label="t('major')">
                            <a-select v-model:value="filters.major_degree_level_id" show-search allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="4">
                        <a-form-item :label="t('year_level')">
                            <a-select v-model:value="filters.year_level" allow-clear class="w-full" @change="reload">
                                 <a-select-option v-for="n in 4" :key="n" :value="String(n)">{{ n }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>

        <div v-if="!isFilterComplete">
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
            :scroll="{ x: 'max-content', y: 'calc(100vh - 400px)' }"
            @change="handleTableChange"
        >
            <template #bodyCell="{ column, record, index }">
                <template v-if="column.key === 'rowNo'">
                    <span class="text-xs text-gray-400">{{ index + 1 }}</span>
                </template>
                <template v-if="column.key === 'avatar'">
                    <a-avatar :size="32" :src="record.avatar ? `/storage/${record.avatar}` : null" class="shadow-sm border border-gray-100">
                        {{ record.khmer_name?.charAt(0) }}
                    </a-avatar>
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
                     <a-tag :color="record.gender === 'ស្រី' || record.gender === 'Female' ? 'pink' : 'blue'" size="small" class="!m-0 !border-none">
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

                <template v-if="column.key === 'total'">
                     <a-typography-text strong class="!text-blue-600">{{ record.total }}</a-typography-text>
                </template>

                <template v-if="column.key.startsWith('sem_avg_')">
                    <a-typography-text strong class="text-blue-500">
                        {{ record[column.key] }}%
                    </a-typography-text>
                </template>

                <template v-if="column.key.startsWith('sub_')">
                    <Link 
                        :href="route('educational.scores.index', { 
                            ...filters, 
                            subject_id: column.key.split('_')[1],
                            semester_id: column.semester_id || filters.semester_id
                        })"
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








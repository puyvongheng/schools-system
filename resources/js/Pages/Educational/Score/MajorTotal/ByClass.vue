<script setup>
import { ref, reactive, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Link } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import {
    TableOutlined,
    TeamOutlined,
    BookOutlined,
    PercentageOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    RightOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    classes: Array,
    dropdowns: Object,
    filters: Object,
})

const isLoading = ref(false)

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : props.dropdowns.academicYears[0]?.id,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
})

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams()
    if (filters.academic_year_id) params.append('academic_year_id', filters.academic_year_id)
    if (filters.semester_id) params.append('semester_id', filters.semester_id)
    if (filters.major_degree_level_id) params.append('major_degree_level_id', filters.major_degree_level_id)
    return `/educational/scores/major-total/by-class/pdf?${params.toString()}`
})

const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.major-total.by-class'), filters, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isLoading.value = false),
    })
}

const columns = [
    { title: t('academic_year'), dataIndex: 'academic_year', key: 'academic_year' },
    { title: t('semester'), dataIndex: 'semester', key: 'semester' },
    { title: t('generation'), dataIndex: 'generation', key: 'generation' },
    { title: t('year_level'), dataIndex: 'year_level', key: 'year_level', align: 'center' },
    { title: t('major'), dataIndex: 'major', key: 'major' },
    { title: t('shift'), dataIndex: 'shift', key: 'shift' },
    { title: t('students'), dataIndex: 'student_count', key: 'student_count', align: 'center' },
    { title: t('subjects'), dataIndex: 'subject_count', key: 'subject_count', align: 'center' },
    { title: t('avg_score'), dataIndex: 'avg_score', key: 'avg_score', align: 'center' },
    { title: t('passing'), dataIndex: 'passing_count', key: 'passing_count', align: 'center' },
    { title: t('action'), key: 'action', align: 'center', fixed: 'right' },
]

const getStudentColumns = (record) => {
    const cols = [
        { title: '#', key: 'rowNo', align: 'center' },
        { title: t('student_name'), key: 'name' },
    ]

    // Dynamic subjects for THIS class
    if (record.subjects) {
        record.subjects.forEach(sub => {
            cols.push({
                title: sub.name,
                key: `sub_${sub.id}`,
                align: 'center'
            })
        })
    }

    cols.push(
        { title: t('average'), key: 'avg', align: 'center' }
    )

    return cols
}

</script>

<template>
    <AuthenticatedLayout :header-title="t('scores_grouped_by_class') || 'Scores by Class Group'">
        <PageHeader 
            :title="t('scores_grouped_by_class') || 'Summary by Class'"
        >
            <template #extra>
                <Link :href="route('educational.scores.major-total.index')">
                    <a-button><TableOutlined /> {{ t('detailed_view') || 'Detailed View' }}</a-button>
                </Link>
                <PdfExporter :pdfUrl="exportPdfUrl" :disabled="!filters.academic_year_id"/>
            </template>
        </PageHeader>

        <!-- Filter Bar -->
        <a-card class="mb-4 border-0 shadow-sm" :body-style="{ padding: '16px' }">
            <a-form layout="inline" @submit.prevent="reload">
                <a-form-item :label="t('academic_year')">
                    <a-select v-model:value="filters.academic_year_id" style="width: 180px" @change="filters.semester_id = null; reload()">
                        <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item :label="t('semester')">
                    <a-select v-model:value="filters.semester_id" allow-clear placeholder="All Semesters" style="width: 150px" @change="reload">
                        <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item :label="t('major')">
                    <a-select v-model:value="filters.major_degree_level_id" allow-clear show-search placeholder="All Majors" style="width: 250px" @change="reload">
                        <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                    </a-select>
                </a-form-item>
            </a-form>
        </a-card>

        <a-card size="small" :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm border-0 rounded-4">
            <a-table
                :columns="columns"
                :data-source="classes"
                :loading="isLoading"
                :pagination="false"
                row-key="id"
                size="middle"
                bordered
            >
                <template #expandColumnTitle>
                    <span style="padding-left: 8px">#</span>
                </template>

                <template #expandedRowRender="{ record }">
                    <div class="px-10 py-4 bg-gray-50 border-t border-b border-gray-100">
                        <div class="mb-3 flex items-center justify-between">
                             <div class="flex items-center gap-2">
                                <TeamOutlined class="text-blue-500" />
                                <a-typography-text class="!text-gray-700">Student List ({{ record.students?.length }})</a-typography-text>
                            </div>
                        </div>
                        
                        <a-table 
                            :columns="getStudentColumns(record)" 
                            :data-source="record.students" 
                            :pagination="false" 
                            size="small" 
                            bordered
                            class="bg-white shadow-sm rounded-4 overflow-hidden nested-table"
                            :scroll="{ x: 'max-content' }"
                        >
                            <template #bodyCell="{ column, record: st, index }">
                                <template v-if="column.key === 'rowNo'">
                                    <span class="text-gray-400 text-[11px]">{{ index + 1 }}</span>
                                </template>
                                <template v-if="column.key === 'name'">
                                    <div class="flex items-center gap-3">
                                        <a-avatar :size="24" :src="st.avatar ? `/storage/${st.avatar}` : null" class="border shadow-sm">
                                            {{ st.name?.charAt(0) }}
                                        </a-avatar>
                                         <div class="flex flex-col leading-tight">
                                            <a-typography-text class="!text-xs">{{ st.name }}</a-typography-text>
                                            <a-typography-text type="secondary" class="!text-[10px]">{{ st.latin_name }}</a-typography-text>
                                        </div>
                                    </div>
                                </template>

                                 <template v-if="column.key === 'avg'">
                                    <div class="flex flex-col items-center leading-none">
                                        <a-typography-text :type="st.is_passing ? 'primary' : 'danger'" class="!text-sm">{{ st.avg }}%</a-typography-text>
                                        <a-tag size="small" :color="st.is_passing ? 'success' : 'error'" class="!m-0 !text-[10px] !border-none !px-2 !h-4 !leading-4">
                                            {{ st.grade }}
                                        </a-tag>
                                    </div>
                                </template>

                                 <template v-if="column.key.startsWith('sub_')">
                                    <div class="flex flex-col items-center">
                                         <a-typography-text :type="st.scores[column.key].score < 50 ? 'danger' : ''" class="!text-xs">
                                            {{ st.scores[column.key].score }}
                                         </a-typography-text>
                                         <a-typography-text type="secondary" class="!text-[10px]">{{ st.scores[column.key].grade }}</a-typography-text>
                                    </div>
                                </template>
                            </template>
                        </a-table>
                    </div>
                </template>

                <template #bodyCell="{ column, record }">
                     <template v-if="column.key === 'year_level'">
                        <a-tag color="blue" class="!border-none">Year {{ record.year_level }}</a-tag>
                    </template>

                     <template v-if="column.key === 'student_count'">
                        <a-space>
                            <TeamOutlined class="text-gray-400" />
                            <a-typography-text strong class="!text-blue-600">{{ record.student_count }}</a-typography-text>
                        </a-space>
                    </template>

                     <template v-if="column.key === 'subject_count'">
                        <a-space>
                            <BookOutlined class="text-gray-400" />
                            <a-typography-text>{{ record.subject_count }}</a-typography-text>
                        </a-space>
                    </template>

                     <template v-if="column.key === 'avg_score'">
                        <div class="flex flex-col items-center">
                            <a-typography-text 
                                :type="record.avg_score >= 80 ? 'success' : (record.avg_score >= 50 ? 'primary' : 'danger')"
                                class="!text-base"
                            >
                                {{ record.avg_score }}%
                            </a-typography-text>
                            <a-progress 
                                :percent="record.avg_score" 
                                size="small" 
                                :show-info="false" 
                                :status="record.avg_score < 50 ? 'exception' : 'normal'"
                                style="width: 60px; margin: 0"
                                :stroke-color="record.avg_score >= 80 ? '#22c55e' : (record.avg_score >= 50 ? '#3b82f6' : '#ef4444')"
                            />
                        </div>
                    </template>

                     <template v-if="column.key === 'passing_count'">
                        <div class="flex flex-col items-center leading-tight">
                            <a-tooltip :title="`${record.passing_count} Passing / ${record.failing_count} Failing`">
                                <a-typography-text type="success" class="!text-base">
                                    {{ record.passing_count }}
                                </a-typography-text>
                                <span class="text-[10px] text-gray-400">
                                    ({{ Math.round((record.passing_count / record.student_count) * 100) }}%)
                                </span>
                            </a-tooltip>
                        </div>
                    </template>

                    <template v-if="column.key === 'action'">
                        <Link :href="route('educational.scores.major-total.index', record.filters)">
                            <a-button type="primary" shape="circle" size="small" class="shadow-sm">
                                <template #icon><RightOutlined /></template>
                            </a-button>
                        </Link>
                    </template>
                </template>

                 <template #summary>
                    <a-table-summary-row>
                        <a-table-summary-cell :index="0" :col-span="6" class="text-right bg-gray-50">
                            <a-typography-text strong>Total Aggregates:</a-typography-text>
                        </a-table-summary-cell>
                        <a-table-summary-cell :index="1" class="text-center bg-gray-50">
                            <a-typography-text strong>{{ classes.reduce((sum, c) => sum + c.student_count, 0) }}</a-typography-text>
                        </a-table-summary-cell>
                        <a-table-summary-cell :index="2" class="text-center bg-gray-50">—</a-table-summary-cell>
                        <a-table-summary-cell :index="3" class="text-center bg-gray-50">
                            <a-typography-text strong class="!text-blue-600">
                                {{ Math.round(classes.reduce((sum, c) => sum + (c.avg_score * c.student_count), 0) / (classes.reduce((sum, c) => sum + c.student_count, 0) || 1) * 100) / 100 }}%
                            </a-typography-text>
                        </a-table-summary-cell>
                        <a-table-summary-cell :index="4" class="text-center bg-gray-50">
                            <a-typography-text strong type="success">
                                {{ classes.reduce((sum, c) => sum + c.passing_count, 0) }}
                            </a-typography-text>
                        </a-table-summary-cell>
                        <a-table-summary-cell :index="5" class="bg-gray-50"></a-table-summary-cell>
                    </a-table-summary-row>
                </template>
            </a-table>
        </a-card>
    </AuthenticatedLayout>
</template>

<style scoped>
.nested-table :deep(.ant-table-thead > tr > th) {
    background-color: #f1f5f9 !important;
}
</style>







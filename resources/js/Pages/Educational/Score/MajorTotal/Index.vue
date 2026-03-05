<template>
    <AuthenticatedLayout :header-title="$t('បូកពិន្ទុសរុបតាមជំនាញ (Major Summary)')">
            <a-card :bordered="false" class="glass-card shadow-sm">
                <!-- Header Section -->
                <template #title>
                    <a-space direction="vertical" size="small">
                        <a-typography-title :level="2" class="font-moul m-0" :style="{ color: token.colorPrimary }">
                            បូកពិន្ទុសរុបតាមជំនាញ
                        </a-typography-title>
                        <a-typography-text type="secondary">
                            សេចក្តីសង្ខេបពិន្ទុសិស្ស និងការបូកសរុបលទ្ធផលសិក្សាតាមឆមាស
                        </a-typography-text>
                    </a-space>
                </template>

                <template #extra>
                    <a-space>
                        <a-button 
                            type="primary" 
                            danger 
                            :href="`/educational/scores/major-total/pdf?academic_year_id=${filters.academic_year_id || ''}&semester_id=${filters.semester_id || ''}&major_degree_level_id=${filters.major_degree_level_id || ''}&year_level=${filters.year_level || ''}&shift_id=${filters.shift_id || ''}&search=${filters.search || ''}`"
                        >
                            <template #icon><FilePdfOutlined /></template>
                            ទាញយក PDF
                        </a-button>
                        <Link :href="route('educational.scores.major-total.yearly', {
                            academic_year_id: filters.academic_year_id || '',
                            major_degree_level_id: filters.major_degree_level_id || '',
                            year_level: filters.year_level || '',
                        })">
                            <a-button type="default" size="small" style="border-color: #7c3aed; color: #7c3aed;">
                                <template #icon><CalendarOutlined /></template>
                                ពិន្ទុច្រៀងឆ្នាំ
                            </a-button>
                        </Link>
                        <Link :href="route('educational.scores.dashboard')">
                            <a-button type="primary" size="small">
                                <template #icon><DashboardOutlined /></template>
                                មឺនុយមេ
                            </a-button>
                        </Link>
                    </a-space>
                </template>


                <!-- Filter Card -->
                    <a-form layout="vertical">
                        <a-row :gutter="[16, 16]" align="bottom">
                            <a-col :xs="24" :sm="8" :md="5">
                                <a-form-item label="ឆ្នាំសិក្សា (Year)" class="mb-0">
                                    <a-select v-model:value="filters.academic_year_id" class="w-full" @change="handleYearChange">
                                        <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="8" :md="5">
                                <a-form-item label="ឆមាស (Semester)" class="mb-0">
                                    <a-select v-model:value="filters.semester_id" class="w-full" placeholder="ជ្រើសឆមាស" @change="reload">
                                        <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="8" :md="10">
                                <a-form-item label="ជំនាញ (Major)" class="mb-0">
                                    <a-select v-model:value="filters.major_degree_level_id" show-search class="w-full" @change="reload">
                                        <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-form>

                <!-- Summary Strip -->
                <div class="mb-3 mt-4 d-flex justify-content-between align-items-center">
                    <div>
                        <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆ្នាំសិក្សា: </span>
                        <span class="fw-bold">
                             {{
                                    dropdowns.academicYears.find(
                                    y => y.id === filters.academic_year_id
                                    )?.name || '............'
                                }}
                            
                        </span>
                        <a-divider type="vertical" />
                        <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ឆមាស: </span>
                        <span class="fw-bold">
                             {{
                                    dropdowns.semesters.find(
                                    y => y.id === filters.semester_id
                                    )?.name || '............'
                                }}
                            
                        </span>
                        <a-divider type="vertical" />
                        <span style="font-family: 'Moul', sans-serif; color: #1890ff;">ជំនាញ: </span>
                        <span class="fw-bold">
                             {{
                                    dropdowns.majors.find(
                                    y => y.id === filters.major_degree_level_id
                                    )?.name || '............'
                                }}
                            
                        </span>
                    </div>
                </div>

                <!-- Main Table -->
                <div v-if="!filters.academic_year_id || !filters.semester_id || !filters.major_degree_level_id" class="py-20 text-center">
                    <a-empty description="សូមជ្រើសរើស ឆ្នាំសិក្សា ឆមាស និង ជំនាញ ដើម្បីបង្ហាញទិន្នន័យ" />
                </div>

                <a-table 
                    v-else
                    :dataSource="localData" 
                    :columns="columns" 
                    :loading="isLoading" 
                    rowKey="enrollment_id" 
                    bordered
                    :pagination="false"
                    size="small"
                    :scroll="{ x: 'max-content', y: 'calc(100vh - 420px)' }"
                >
                    <template #headerCell="{ column }">
                        <template v-if="column.isSubject">
                            <Link :href="`/educational/scores?academic_year_id=${filters.academic_year_id}&semester_id=${filters.semester_id}&major_degree_level_id=${filters.major_degree_level_id}&subject_id=${column.subjectId}`" 
                                  class="block py-1 group">
                                <a-typography-text type="secondary" class="text-[10px] block uppercase mb-1">Subject</a-typography-text>
                                <a-typography-text strong class="block leading-tight group-hover:text-blue-600 transition-colors">
                                    {{ column.title }}
                                </a-typography-text>
                            </Link>
                        </template>
                        <template v-else>
                            <span class="font-moul text-[11px]">{{ column.title }}</span>
                        </template>
                    </template>

                    <template #bodyCell="{ column, record }">
                        <!-- Student Identity -->
                        <template v-if="column.dataIndex === 'name'">
                            <Link :href="`/students/${record.student_id}`" class="text-blue-600 hover:text-blue-800 transition-colors">
                                {{ record.name }}
                            </Link>
                        </template>

                        <!-- Subject Score (read-only) -->
                        <template v-else-if="column.isSubject">
                            <span 
                                class="text-center font-medium block"
                                :class="record[`sub_${column.subjectId}`] >= 50 ? 'text-blue-700' : 'text-red-500'"
                            >
                                {{ record[`sub_${column.subjectId}`] ?? '-' }}
                            </span>
                        </template>

                        <!-- Total -->
                        <template v-else-if="column.dataIndex === 'total'">
                            <span class="text-blue-700 font-black">{{ record.total }}</span>
                        </template>

                        <!-- AVG -->
                        <template v-else-if="column.dataIndex === 'avg'">
                            <a-tag :color="record.avg >= 50 ? 'blue' : 'red'" class="font-bold m-0 border-0 rounded-md">
                                {{ record.avg }}
                            </a-tag>
                        </template>

                        <!-- GPA -->
                        <template v-else-if="column.dataIndex === 'gpa'">
                            <a-tag :color="gpaColor(record.gpa)" class="font-bold m-0 rounded-md">
                                {{ record.gpa?.toFixed ? record.gpa.toFixed(2) : record.gpa }}
                            </a-tag>
                        </template>

                        <!-- Grade (ថ្នាក់) -->
                        <template v-else-if="column.dataIndex === 'grade'">
                            <a-badge 
                                :count="record.grade" 
                                :number-style="{ 
                                    backgroundColor: gradeColor(record.grade), 
                                    color: '#fff', 
                                    fontWeight: 800, 
                                    boxShadow: 'none',
                                    fontSize: '13px',
                                    padding: '0 8px'
                                }" 
                            />
                        </template>

                        <!-- Description (ការពិពណ៌នា) -->
                        <template v-else-if="column.dataIndex === 'description'">
                            <span class="font-moul text-[11px]" :class="record.is_passing ? 'text-green-700' : 'text-red-600'">
                                {{ record.description }}
                            </span>
                        </template>

                        <!-- Pass/Fail (ជាប់/ធ្លាក់) -->
                        <template v-else-if="column.dataIndex === 'is_passing'">
                            <a-tag 
                                :color="record.is_passing ? 'success' : 'error'" 
                                class="font-moul font-bold m-0 rounded-md"
                            >
                                {{ record.is_passing ? 'ជាប់' : 'ធ្លាក់' }}
                            </a-tag>
                        </template>

                        <!-- Rank -->
                        <template v-else-if="column.dataIndex === 'rank'">
                            <a-badge :count="record.rank" :number-style="{ backgroundColor: record.rank <= 3 ? '#fbbf24' : '#f3f4f6', color: record.rank <= 3 ? '#78350f' : '#374151', fontWeight: 800, boxShadow: 'none' }" />
                        </template>

                        <!-- Certificate -->
                        <template v-else-if="column.dataIndex === 'actions'">
                            <a-button type="link" size="small" @click="downloadCertificate(record)">
                                <template #icon><EyeOutlined /></template>
                                មើលប័ណ្ណ
                            </a-button>
                        </template>
                    </template>
                </a-table>
            </a-card>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    FilePdfOutlined, DashboardOutlined, EyeOutlined, CalendarOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    subjects: Array,
    dropdowns: Object,
    filters: Object,
})

const filters = ref({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : (props.dropdowns.academicYears[0]?.id || null),
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    year_level: props.filters.year_level !== undefined ? String(props.filters.year_level) : '',
    shift_id: props.filters.shift_id ? Number(props.filters.shift_id) : null,
    search: props.filters.search ?? '',
})

const localData = ref([...props.data])
const isLoading = ref(false)

watch(() => props.data, v => {
    localData.value = [...v]
})

/* ─── Grade helpers ─────────────────────────────── */
const gpaColor = (gpa) => {
    if (gpa >= 3.5) return 'green'
    if (gpa >= 3.0) return 'cyan'
    if (gpa >= 2.5) return 'blue'
    if (gpa >= 2.0) return 'geekblue'
    if (gpa >= 1.5) return 'orange'
    if (gpa >= 1.0) return 'volcano'
    return 'red'
}

const gradeColor = (grade) => {
    const map = {
        'A':  '#16a34a',
        'B+': '#0891b2',
        'B':  '#2563eb',
        'C+': '#7c3aed',
        'C':  '#9333ea',
        'D':  '#ea580c',
        'E':  '#dc2626',
        'F':  '#991b1b',
    }
    return map[grade] ?? '#6b7280'
}

/* ─── Columns ───────────────────────────────────── */
const columns = computed(() => {
    const cols = [
        { title: 'ល.រ', dataIndex: 'rank', align: 'center', width: 60, fixed: 'left' },
        { title: 'សិស្ស', dataIndex: 'name', fixed: 'left', width: 220 },
    ]

    props.subjects.forEach((sub, idx) => {
        cols.push({
            title: sub.name,
            isSubject: true,
            subjectId: sub.id,
            subjectColIndex: idx,
            align: 'center',
            width: 120,
        })
    })

    cols.push({ title: 'សរុប',        dataIndex: 'total',       align: 'center', width: 85,  fixed: 'right' })
    cols.push({ title: 'មធ្យម (AVG)',  dataIndex: 'avg',         align: 'center', width: 90,  fixed: 'right' })
    cols.push({ title: 'GPA',          dataIndex: 'gpa',         align: 'center', width: 75,  fixed: 'right' })
    cols.push({ title: 'ថ្នាក់',       dataIndex: 'grade',       align: 'center', width: 70,  fixed: 'right' })
    cols.push({ title: 'ការពិពណ៌នា',  dataIndex: 'description', align: 'center', width: 110, fixed: 'right' })
    cols.push({ title: 'ជាប់/ធ្លាក់', dataIndex: 'is_passing',  align: 'center', width: 100, fixed: 'right' })
    cols.push({ title: 'ប័ណ្ណសរសើរ',  dataIndex: 'actions',     align: 'center', width: 110, fixed: 'right' })

    return cols
})

/* ─── Actions ───────────────────────────────────── */
const downloadCertificate = (record) => {
    const url = route('educational.scores.certificate.pdf', {
        enrollment_id: record.enrollment_id,
        semester_id: filters.value.semester_id,
        rank: record.rank
    })
    window.open(url, '_blank')
}

const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.major-total.index'), filters.value, {
        preserveState: true,
        onFinish: () => (isLoading.value = false),
    })
}

const handleYearChange = () => {
    filters.value.semester_id = null
    reload()
}
</script>

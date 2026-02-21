<template>
    <AuthenticatedLayout :header-title="$t('បូកពិន្ទុសរុបតាមជំនាញ (Major Summary)')">
        <a-layout style="background: transparent; padding: 24px;">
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
                        <a-button type="primary" danger shape="round" @click="downloadPdf">
                            <template #icon><FilePdfOutlined /></template>
                            ទាញយក PDF
                        </a-button>
                        <a-button shape="round" @click="() => router.get(route('educational.scores.dashboard'))">
                            <template #icon><DashboardOutlined /></template>
                            មឺនុយមេ
                        </a-button>
                    </a-space>
                </template>

                <!-- Filter Card -->
                <a-card size="small" :bordered="false" class="mb-6" :style="{ background: token.colorFillAlter, borderRadius: '12px' }">
                    <a-form layout="vertical">
                        <a-row :gutter="[16, 16]" align="bottom">
                            <a-col :xs="24" :sm="8" :md="4">
                                <a-form-item label="ឆ្នាំសិក្សា (Year)" class="mb-0">
                                    <a-select v-model:value="filters.academic_year_id" class="w-full" @change="handleYearChange">
                                        <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="8" :md="4">
                                <a-form-item label="ឆមាស (Semester)" class="mb-0">
                                    <a-select v-model:value="filters.semester_id" class="w-full" placeholder="ជ្រើសឆមាស" @change="reload">
                                        <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="8" :md="8">
                                <a-form-item label="ជំនាញ (Major)" class="mb-0">
                                    <a-select v-model:value="filters.major_id" show-search class="w-full" @change="reload">
                                        <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :sm="12" :md="8">
                                <a-form-item label="ប្រភេទពិន្ទុដែលត្រូវបញ្ចូល (Entry Type)" class="mb-0">
                                    <a-select v-model:value="entryTypeId" class="w-full entry-selector">
                                        <a-select-option v-for="t in dropdowns.scoreTypes" :key="t.id" :value="t.id">
                                            {{ t.name }} (ទម្ងន់ {{ t.weight }}%)
                                        </a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-form>
                </a-card>


                

                                    
                     <div class="mb-3 d-flex justify-content-between align-items-center">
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
                                            y => y.id === filters.major_id
                                            )?.name || '............'
                                        }}
                                    
                                </span>
                                <a-divider type="vertical" />
                        



                      
                        

                            </div>
                            
                        </div>




                <!-- Selection Status Information -->
                <div v-if="localData.length > 0" class="selection-strip mb-6" 
                    :style="{ background: isDarkMode ? token.colorFillSecondary : '#eff6ff', borderColor: token.colorBorderSecondary }">
                    <a-space split>
                        <span class="font-medium"><BookOutlined class="text-blue-500" /> {{ selectedNames.major_name || 'N/A' }}</span>
                        <span class="font-medium text-orange-600"><EditOutlined /> កំពុងបញ្ចូល: {{ findNameById(dropdowns.scoreTypes, entryTypeId) }}</span>
                    </a-space>
                    <div class="text-[11px] text-gray-400">
                        <InfoCircleOutlined /> ប្រើប៊ូតុងព្រួញ (Arrow Keys) ដើម្បីផ្លាស់ទីចន្លោះប្រឡោះបញ្ចូលពិន្ទុ
                    </div>
                </div>

                <!-- Main Table -->
                <div v-if="!filters.academic_year_id || !filters.semester_id || !filters.major_id" class="py-20 text-center">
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
                    :scroll="{ x: 'max-content', y: 'calc(100vh - 420px)' }"
                    class="premium-summary-table"
                >
                    <template #headerCell="{ column }">
                        <template v-if="column.isSubject">
                            <div class="subject-header group" @click="goToSubjectScore(column.subjectId)">
                                <div class="text-[10px] text-gray-400 uppercase tracking-tighter mb-1">Subject</div>
                                <div class="font-bold leading-tight group-hover:text-blue-600 transition-colors">
                                    {{ column.title }}
                                </div>
                                <div class="text-[10px] text-blue-400 opacity-0 group-hover:opacity-100 transition-opacity mt-1">
                                    <EditOutlined /> Edit
                                </div>
                            </div>
                        </template>
                        <template v-else>
                            <span class="font-moul text-[11px]">{{ column.title }}</span>
                        </template>
                    </template>

                    <template #bodyCell="{ column, record, index: rowIndex }">
                        <!-- Student Identity -->
                        <template v-if="column.dataIndex === 'name'">
                            <div class="flex items-center gap-3">
                                <a-avatar :src="record.avatar ? `/storage/${record.avatar}` : undefined" :size="32" class="shadow-sm bg-blue-50">
                                    {{ record.name.charAt(0) }}
                                </a-avatar>
                                <div class="flex flex-col">
                                    <span class="font-bold text-gray-800 text-xs">{{ record.name }}</span>
                                    <span class="text-[10px] text-gray-400 font-mono tracking-wider">{{ record.code }}</span>
                                </div>
                            </div>
                        </template>

                        <!-- Editable Score Cell -->
                        <template v-else-if="column.isSubject">
                            <a-input-number
                                v-model:value="record[`sub_${column.subjectId}_type_${entryTypeId}`]"
                                class="w-full text-center score-input-premium"
                                :class="`input-row-${rowIndex} input-col-${column.subjectColIndex}`"
                                :controls="false"
                                :min="0"
                                :max="100"
                                placeholder="-"
                                @change="recalculateStudent(record)"
                                @blur="handleSave(record, column.subjectId)"
                                @keydown="e => handleKeyDown(e, rowIndex, column.subjectColIndex)"
                            />
                        </template>

                        <!-- Final Outcome Columns -->
                        <template v-else-if="column.dataIndex === 'total'">
                            <span class="text-blue-700 font-black">{{ record.total }}</span>
                        </template>

                        <template v-else-if="column.dataIndex === 'avg'">
                            <a-tag :color="record.avg >= 50 ? 'blue' : 'red'" class="font-bold m-0 border-0 rounded-md">
                                {{ record.avg }}
                            </a-tag>
                        </template>

                        <template v-else-if="column.dataIndex === 'rank'">
                            <a-badge :count="record.rank" :number-style="{ backgroundColor: record.rank <= 3 ? '#fbbf24' : '#f3f4f6', color: record.rank <= 3 ? '#78350f' : '#374151', fontWeight: 800, boxShadow: 'none' }" />
                        </template>

                        <template v-else-if="column.dataIndex === 'actions'">
                            <a-button type="link" size="small" @click="downloadCertificate(record)">
                                <template #icon><EyeOutlined /></template>
                                មើលប័ណ្ណ
                            </a-button>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </a-layout>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, watch, computed, nextTick, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'
import { message } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    FilePdfOutlined, DashboardOutlined, EditOutlined, 
    InfoCircleOutlined, EyeOutlined, BookOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import AOS from 'aos'
import 'aos/dist/aos.css'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    subjects: Array,
    dropdowns: Object,
    filters: Object,
})

const entryTypeId = ref(props.dropdowns.scoreTypes.find(t => t.id === 4)?.id || props.dropdowns.scoreTypes[0]?.id)
const filters = ref({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : (props.dropdowns.academicYears[0]?.id || null),
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_id: props.filters.major_id ? Number(props.filters.major_id) : null,
    year_level: props.filters.year_level !== undefined ? String(props.filters.year_level) : '',
    shift_id: props.filters.shift_id ? Number(props.filters.shift_id) : null,
    search: props.filters.search ?? '',
})

const localData = ref([...props.data])
const isLoading = ref(false)

onMounted(() => {
    AOS.init({ duration: 800, once: true })
})

watch(() => props.data, v => {
    localData.value = [...v]
    recalculateAllRanks()
})

const columns = computed(() => {
    const cols = [
        { title: 'សិស្ស', dataIndex: 'name', fixed: 'left', width: 220 },
    ]

    props.subjects.forEach((sub, idx) => {
        cols.push({
            title: sub.name,
            isSubject: true,
            subjectId: sub.id,
            subjectColIndex: idx,
            align: 'center',
            width: 130,
        })
    })

    cols.push({ title: 'សរុប', dataIndex: 'total', align: 'center', width: 90, fixed: 'right' })
    cols.push({ title: 'AVG', dataIndex: 'avg', align: 'center', width: 90, fixed: 'right' })
    cols.push({ title: 'Rank', dataIndex: 'rank', align: 'center', width: 80, fixed: 'right' })
    cols.push({ title: 'ប័ណ្ណសរសើរ', dataIndex: 'actions', align: 'center', width: 120, fixed: 'right' })

    return cols
})

const downloadCertificate = (record) => {
    const url = route('educational.scores.certificate.pdf', {
        enrollment_id: record.enrollment_id,
        semester_id: filters.value.semester_id,
        rank: record.rank
    })
    window.open(url, '_blank')
}

const recalculateStudent = (record) => {
    let grandTotal = 0
    const subjectCount = props.subjects.length
    const scoreTypes = props.dropdowns.scoreTypes

    props.subjects.forEach(sub => {
        let subTotal = 0
        scoreTypes.forEach(type => {
            const score = record[`sub_${sub.id}_type_${type.id}`] || 0
            subTotal += score * (type.weight / 100)
        })
        record[`sub_${sub.id}`] = Math.round(subTotal * 100) / 100
        grandTotal += subTotal
    })

    record.total = Math.round(grandTotal * 100) / 100
    record.avg = subjectCount > 0 ? Math.round((grandTotal / subjectCount) * 100) / 100 : 0
    recalculateAllRanks()
}

const recalculateAllRanks = () => {
    const sorted = [...localData.value].sort((a, b) => b.total - a.total)
    let rank = 1
    let lastTotal = -1
    const rankMap = {}
    sorted.forEach((s, i) => {
        if (s.total !== lastTotal) rank = i + 1
        rankMap[s.enrollment_id] = rank
        lastTotal = s.total
    })
    localData.value.forEach(s => {
        s.rank = rankMap[s.enrollment_id]
    })
}

const handleSave = async (record, subjectId) => {
    const score = record[`sub_${subjectId}_type_${entryTypeId.value}`]
    try {
        await axios.post(route('educational.scores.major-total.upsert'), {
            student_enrollment_id: record.enrollment_id,
            subject_id: subjectId,
            score_type_id: entryTypeId.value,
            semester_id: filters.value.semester_id,
            score: score,
        })
    } catch {
        message.error('រក្សាទុកមិនបានជោគជ័យ')
    }
}

const handleKeyDown = (e, rowIndex, colIndex) => {
    const totalRows = localData.value.length
    const totalCols = props.subjects.length

    if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Enter'].includes(e.key)) {
        let nextRow = rowIndex
        let nextCol = colIndex

        if (e.key === 'ArrowUp') nextRow--
        else if (e.key === 'ArrowDown' || e.key === 'Enter') nextRow++
        else if (e.key === 'ArrowLeft') nextCol--
        else if (e.key === 'ArrowRight') nextCol++

        if (nextRow >= 0 && nextRow < totalRows && nextCol >= 0 && nextCol < totalCols) {
            e.preventDefault()
            nextTick(() => {
                const selector = `.input-row-${nextRow}.input-col-${nextCol} input`
                const input = document.querySelector(selector)
                if (input) input.focus()
            })
        }
    }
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

const goToSubjectScore = (subjectId) => {
    router.get(route('educational.scores.index'), {
        ...filters.value,
        subject_id: subjectId
    })
}

const downloadPdf = () => {
    const params = new URLSearchParams(filters.value).toString()
    window.open(route('educational.scores.major-total.pdf') + '?' + params, '_blank')
}
    
const findNameById = (list, id, key = 'name') => {
    if (!id || !Array.isArray(list)) return null
    const item = list.find(i => i.id === Number(id))
    return item ? item[key] : null
}

const selectedNames = computed(() => ({
    major_name: findNameById(props.dropdowns?.majors, filters.value.major_id, 'name'),
}))
</script>

<style scoped>
.font-moul { font-family: 'Moul', serif; }
.w-full { width: 100%; }

.selection-strip {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 20px;
    border-radius: 12px;
    border: 1px solid transparent;
}

.entry-selector :deep(.ant-select-selector) {
    border: 2px solid v-bind('token.colorPrimary') !important;
    border-radius: 8px !important;
}

.subject-header {
    cursor: pointer;
    padding: 8px 4px;
    min-height: 60px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.premium-summary-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter') !important;
    padding: 8px 4px !important;
}

.score-input-premium :deep(input) {
    font-weight: 800;
    text-align: center;
    color: v-bind('token.colorPrimary');
    border-radius: 6px;
}

:deep(.ant-input-number-handler-wrap) { display: none; }

.premium-summary-table :deep(.ant-table-cell-fix-left),
.premium-summary-table :deep(.ant-table-cell-fix-right) {
    background: v-bind('token.colorBgContainer') !important;
}
</style>


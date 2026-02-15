<template>
    <AuthenticatedLayout header-title="បូកពិន្ទុសរុបតាមជំនាញ (Major Summary)">
        <!-- FILTER -->
        <a-card class="mb-4 shadow-sm border-blue-100">
            <a-form layout="vertical">
                <a-row :gutter="[16, 16]" align="bottom">
                    <!-- Academic Year -->
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item label="ឆ្នាំសិក្សា">
                            <a-select v-model:value="filters.academic_year_id" class="w-full" @change="handleYearChange">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Semester -->
                    <a-col :xs="24" :sm="12" :md="3">
                        <a-form-item label="ឆមាស">
                            <a-select v-model:value="filters.semester_id" class="w-full" placeholder="ជ្រើសឆមាស" @change="reload">
                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Major -->
                    <a-col :xs="24" :sm="12" :md="5">
                        <a-form-item label="ជំនាញ (Major)">
                            <a-select v-model:value="filters.major_id" show-search class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Score Type to Edit -->
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item label="ប្រភេទពិន្ទុដែលត្រូវបញ្ចូល (Entry Type)">
                            <a-select v-model:value="entryTypeId" class="w-full border-blue-500 border-2 rounded">
                                <a-select-option v-for="t in dropdowns.scoreTypes" :key="t.id" :value="t.id">
                                    {{ t.name }} ({{ t.weight }}%)
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="8" class="flex justify-end gap-2">
                        <a-button type="primary" danger @click="downloadPdf">
                            <template #icon><FilePdfOutlined /></template>
                            PDF
                        </a-button>
                        <a-button type="default" @click="() => router.get(route('educational.scores.dashboard'))">
                            <template #icon><DashboardOutlined /></template>
                            Dashboard
                        </a-button>
                    </a-col>
                </a-row>
            </a-form>
        </a-card>

        <!-- INFO BAR -->
        <div v-if="localData.length > 0" class="filters-info mb-4 p-3 bg-blue-50 border border-blue-100 rounded-lg flex flex-wrap gap-4 items-center">
            <div class="flex items-center gap-1">
                <span class="font-moul text-[10px] text-blue-800">ជំនាញ:</span>
                <a-tag color="blue">{{ selectedNames.major_name || 'N/A' }}</a-tag>
            </div>
            <div class="flex items-center gap-1">
                <span class="font-moul text-[10px] text-blue-800">កំពុងបញ្ចូលពិន្ទុប្រភេទ:</span>
                <a-tag color="orange" class="font-bold">{{ findNameById(dropdowns.scoreTypes, entryTypeId) }}</a-tag>
            </div>
            <div class="ml-auto text-xs text-gray-500 italic">
                <InfoCircleOutlined /> ប្រើប៊ូតុងព្រួញ (Arrow Keys) ដើម្បីផ្លាស់ទីចន្លោះប្រឡោះបញ្ចូលពិន្ទុ
            </div>
        </div>

        <!-- TABLE -->
        <div v-if="!filters.academic_year_id || !filters.semester_id || !filters.major_id">
            <a-empty description="សូមជ្រើសរើស ឆ្នាំសិក្សា ឆមាស និង ជំនាញ" />
        </div>

        <div v-else class="summary-table-container">
            <a-table 
                :dataSource="localData" 
                :columns="columns" 
                :loading="isLoading" 
                rowKey="enrollment_id" 
                bordered
                :pagination="false"
                :scroll="{ x: 'max-content', y: 'calc(100vh - 380px)' }"
                size="middle"
            >
                <template #headerCell="{ column }">
                    <template v-if="column.isSubject">
                        <div class="header-subject group cursor-pointer" @click="goToSubjectScore(column.subjectId)">
                            <div class="text-[10px] font-normal text-gray-400">Subject</div>
                            <div class="font-bold whitespace-normal leading-tight group-hover:text-blue-600 transition-colors">
                                {{ column.title }}
                            </div>
                            <div class="text-[9px] text-blue-400 opacity-0 group-hover:opacity-100 transition-opacity">
                                <EditOutlined /> Edit detail
                            </div>
                        </div>
                    </template>
                    <template v-else>
                        <span class="font-bold text-gray-700">{{ column.title }}</span>
                    </template>
                </template>

                <template #bodyCell="{ column, record, index: rowIndex }">
                    <!-- Name -->
                    <template v-if="column.dataIndex === 'name'">
                        <div class="flex items-center gap-2">
                            <a-avatar :src="record.avatar ? `/storage/${record.avatar}` : undefined" :size="28" />
                            <div class="leading-tight">
                                <div class="font-bold text-gray-800 text-xs">{{ record.name }}</div>
                                <div class="text-[10px] text-gray-400 font-mono">{{ record.code }}</div>
                            </div>
                        </div>
                    </template>

                    <!-- Editable Subject Scores -->
                    <template v-else-if="column.isSubject">
                        <a-input-number
                            v-model:value="record[`sub_${column.subjectId}_type_${entryTypeId}`]"
                            class="w-full text-center score-input"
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

                    <!-- Automated Columns -->
                    <template v-else-if="column.dataIndex === 'total'">
                        <span class="text-blue-600 font-black">{{ record.total }}</span>
                    </template>

                    <template v-else-if="column.dataIndex === 'avg'">
                        <a-tag :color="record.avg >= 50 ? 'success' : 'error'" class="font-bold m-0 border-0">
                            {{ record.avg }}
                        </a-tag>
                    </template>

                    <template v-else-if="column.dataIndex === 'rank'">
                        <div class="flex items-center justify-center gap-1">
                            <span class="text-purple-700 font-bold">#{{ record.rank }}</span>
                        </div>
                    </template>

                    <!-- Actions -->
                    <template v-else-if="column.dataIndex === 'actions'">
                        <div class="flex justify-center">
                            <a-tooltip title="មើលប័ណ្ណសរសើរ">
                                <a-button type="text" size="small" class="text-blue-500" @click="downloadCertificate(record)">
                                    <template #icon><EyeOutlined /></template>
                                </a-button>
                            </a-tooltip>
                        </div>
                    </template>
                </template>
            </a-table>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, watch, computed, nextTick } from 'vue'
    import { router } from '@inertiajs/vue3'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { 
        FilePdfOutlined, 
        DashboardOutlined, 
        EditOutlined, 
        InfoCircleOutlined,
        EyeOutlined
    } from '@ant-design/icons-vue'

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

    watch(() => props.data, v => {
        localData.value = [...v]
        recalculateAllRanks()
    })

    const columns = computed(() => {
        const cols = [
            { title: 'អត្តលេខ / ឈ្មោះសិស្ស', dataIndex: 'name', fixed: 'left', width: 220 },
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
        cols.push({ title: 'Rank', dataIndex: 'rank', align: 'center', width: 70, fixed: 'right' })
        cols.push({ title: 'ប័ណ្ណសរសើរ', dataIndex: 'actions', align: 'center', width: 80, fixed: 'right' })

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
        // Sort a copy and assign ranks
        const sorted = [...localData.value].sort((a, b) => b.total - a.total)
        let rank = 1
        let lastTotal = -1
        
        const rankMap = {}
        sorted.forEach((s, i) => {
            if (s.total !== lastTotal) {
                rank = i + 1
            }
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
            // Silence Success for faster entry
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
    .w-full { width: 100%; }
    .font-moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }

    .summary-table-container :deep(.ant-table-thead > tr > th) {
        background: #f8fafc;
        padding: 10px 4px;
        vertical-align: middle;
    }

    .header-subject {
        min-height: 48px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .score-input :deep(input) {
        font-weight: bold;
        color: #1e3a8a;
    }

    .score-input:focus-within {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
    }

    /* Remove Spinners */
    :deep(.ant-input-number-handler-wrap) { display: none; }
</style>


<style scoped>
    .w-full { width: 100%; }
    .font-moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }

    .summary-table-container :deep(.ant-table-thead > tr > th) {
        background: #f8fafc;
        padding: 8px 4px;
    }

    .summary-table-container :deep(.ant-table-tbody > tr > td) {
        padding: 6px 8px;
    }

    .summary-table-container :deep(.ant-table-cell-fix-left),
    .summary-table-container :deep(.ant-table-cell-fix-right) {
        background: #fff !important;
        z-index: 2;
    }
</style>


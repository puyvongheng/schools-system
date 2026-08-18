<script setup>
import { ref, reactive, computed, watch, nextTick, h } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Link } from '@inertiajs/vue3'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import {
    TableOutlined,
    InfoCircleOutlined,
    PrinterOutlined,
    FileExcelOutlined,
    CloudUploadOutlined,
    LinkOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import A_log from '@/Pages/components/drawerActivity_log.vue'

import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue'
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue'
import PrintReportLayout from '../Evaluation/Reports/components/PrintReportLayout.vue'
import { usePermission } from '@/Pages/Permissions/usePermission'
import ScoreImportModal from './components/ScoreImportModal.vue'
const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    dropdowns: Object,
    filters: Object,
    score_types: Array,
    grade_settings: Array,
    activities: { type: Array, default: () => [] },
    curriculum_id: [Number, String]
})

const localStudents = ref([...props.data])
const isLoading = ref(false)
const activityVisible = ref(false)
const importVisible = ref(false)
const { hasPermission } = usePermission()

// Use a separate ref for table sorting state to avoid re-triggering server requests unnecessarily 
// if we want to sort locally, but let's stick to consistent table behavior.
const sortState = reactive({
    columnKey: null,
    order: null, // 'ascend' | 'descend'
})

const applyLocalSort = () => {
    if (!sortState.columnKey || !sortState.order) return

    const key = sortState.columnKey
    const isAsc = sortState.order === 'ascend'

    localStudents.value.sort((a, b) => {
        let vA, vB

        if (key === 'name') {
            vA = a.khmer_name || ''
            vB = b.khmer_name || ''
        } else if (key === 'code') {
            vA = a.code || ''
            vB = b.code || ''
        } else if (key === 'total') {
            vA = a.total || 0
            vB = b.total || 0
        } else if (key.startsWith('type_')) {
            vA = a[key]?.value || 0
            vB = b[key]?.value || 0
        } else {
            vA = a[key]
            vB = b[key]
        }

        if (vA < vB) return isAsc ? -1 : 1
        if (vA > vB) return isAsc ? 1 : -1
        return 0
    })
}

watch(() => props.data, v => {
    localStudents.value = [...v]
    applyLocalSort()
})

const filters = reactive({
    academic_year_id: props.filters.academic_year_id ? Number(props.filters.academic_year_id) : props.dropdowns.academicYears[0]?.id,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    subject_id: props.filters.subject_id ? Number(props.filters.subject_id) : null,
    shift_id: props.filters.shift_id ? Number(props.filters.shift_id) : null,
    generation_id: props.filters.generation_id ? Number(props.filters.generation_id) : null,
    year_level: props.filters.year_level !== undefined ? String(props.filters.year_level) : '',
    search: props.filters.search ?? '',
})

// ── Navigation ────────────────────────────────────
const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.index'), filters, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isLoading.value = false),
    })
}

// Watch subjects dropdown list to automatically select the first subject when subjects list changes
watch(() => props.dropdowns.subjects, (newSubjects) => {
    if (newSubjects && newSubjects.length > 0) {
        const hasActiveSubject = newSubjects.some(s => Number(s.id) === Number(filters.subject_id))
        if (!hasActiveSubject) {
            filters.subject_id = newSubjects[0].id
            reload()
        }
    } else {
        filters.subject_id = null
    }
}, { immediate: true })

const isFilterComplete = computed(() => {
    return filters.academic_year_id &&
           filters.semester_id &&
           filters.generation_id &&
           filters.major_degree_level_id &&
           filters.subject_id &&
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
        { title: '#', key: 'rowNo', align: 'center', fixed: 'left' },
        { title: t('avatar'), key: 'avatar', align: 'center',
         },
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

    // Dynamic Score Type Columns
    props.dropdowns.scoreTypes.forEach((st, idx) => {
        cols.push({
            title: `${st.name} (${Math.round(st.max_score)})`,
            key: `type_${st.id}`,
            dataIndex: `type_${st.id}`,
            isScore: true,
            typeId: st.id,
            maxScore: st.max_score,
            minScore: st.min_score,
            width: 120,
            align: 'center',
            sorter: true,
            colIdx: idx
        })
    })

    cols.push({
        title: t('total_rank'),
        key: 'total',
        dataIndex: 'total',
        sorter: true,
    })

    cols.push({
        title: t('grade') || 'Grade',
        key: 'grade',
    })

    return cols
})

// ── Local Sorting ─────────────────────────────────
const handleTableChange = (pagination, tableFilters, sorter) => {
    sortState.columnKey = sorter.columnKey
    sortState.order = sorter.order
    applyLocalSort()
}

const scoreColorClass = (val, maxScore, minScore) => {
    if (val == null || val === '' || val === 0) return 'sc-empty'
    if (minScore > 0 && val < minScore) return 'sc-fail'
    if (maxScore <= 0) return 'sc-good'
    const pct = (val / maxScore) * 100
    if (pct >= 90) return 'sc-high'
    if (pct >= 75) return 'sc-good'
    if (pct >= 50) return 'sc-warn'
    return 'sc-fail'
}

const resolveGradeInfo = (score) => {
    if (!props.grade_settings) return { grade: '—', is_passing: false }
    const s = Number(score)
    // Find the first grade range that matches the score
    const g = props.grade_settings.find(gs => s >= Number(gs.min_score) && s <= Number(gs.max_score))
    return g || { grade: '—', is_passing: false }
}


const recalc = (record) => {
    let total = 0
    props.dropdowns.scoreTypes.forEach(st => {
        const val = record[`type_${st.id}`]?.value ?? 0
        record[`type_${st.id}`].is_passing = val >= (st.min_score ?? 0)
        total += val
    })
    record.total = Math.round(total * 100) / 100
    // Recalc ranks locally
    const sorted = [...localStudents.value].sort((a, b) => b.total - a.total)
    let rank = 1, last = -1
    const rankMap = {}
    sorted.forEach((s, i) => {
        if (s.total !== last) rank = i + 1
        rankMap[s.enrollment_id] = rank
        last = s.total
    })
    localStudents.value.forEach(s => { s.rank = rankMap[s.enrollment_id] })
    applyLocalSort() // Maintain sort if entering data
}

const handleSave = async (record, typeId) => {
    try {
        await axios.post(route('educational.scores.upsert'), {
            student_enrollment_id: record.enrollment_id,
            subject_id: filters.subject_id,
            semester_id: filters.semester_id,
            score_type_id: typeId,
            score: record[`type_${typeId}`].value,
        })
        message.success({ content: t('msg_save_success'), duration: 0.8 })
    } catch (err) {
        const errorMsg = err.response?.data?.message || t('msg_error_saving')
        message.error(errorMsg)
    }
}

// ── Navigation ────────────────────────────────────
const labelOf = (list, id) => list?.find(i => i.id === id)?.name ?? '—'

// ── PDF Export ────────────────────────────────────
const exportPdfUrl = computed(() => {
    const params = new URLSearchParams()
    Object.keys(filters).forEach(k => {
        if (filters[k]) params.append(k, filters[k])
    })
    return `/educational/scores/pdf?${params.toString()}`
})

const exportExcelUrl = computed(() => {
    const params = new URLSearchParams()
    Object.keys(filters).forEach(k => {
        if (filters[k]) params.append(k, filters[k])
    })
    return `/educational/scores/excel?${params.toString()}`
})

const navKey = (e, row, col) => {
    const totalRows = localStudents.value.length
    const totalCols = props.dropdowns.scoreTypes.length
    if (!['ArrowUp','ArrowDown','ArrowLeft','ArrowRight','Enter'].includes(e.key)) return
    let r = row, c = col
    if (e.key === 'ArrowUp') r--
    else if (e.key === 'ArrowDown' || e.key === 'Enter') r++
    else if (e.key === 'ArrowLeft') c--
    else if (e.key === 'ArrowRight') c++
    if (r >= 0 && r < totalRows && c >= 0 && c < totalCols) {
        e.preventDefault()
        nextTick(() => {
            const el = document.querySelector(`.r${r}.c${c} input`)
            if (el) el.focus()
        })
    }
}

const selectedAcademicYearName = computed(() => {
  const item = props.dropdowns.academicYears?.find(y => Number(y.id) === Number(filters.academic_year_id));
  return item ? item.name : '';
});

const selectedSemesterName = computed(() => {
  const item = props.dropdowns.semesters?.find(s => Number(s.id) === Number(filters.semester_id));
  return item ? item.name : '';
});

const selectedMajorName = computed(() => {
  const item = props.dropdowns.majors?.find(m => Number(m.id) === Number(filters.major_degree_level_id));
  return item ? item.name : '';
});

const selectedShiftName = computed(() => {
  const item = props.dropdowns.shifts?.find(sh => Number(sh.id) === Number(filters.shift_id));
  return item ? item.name : '';
});

const selectedSubjectName = computed(() => {
  const item = props.dropdowns.subjects?.find(s => Number(s.id) === Number(filters.subject_id));
  return item ? item.name : '';
});

const handlePrint = () => {
  window.print();
};
</script>

<template>
        <div class="no-print">
            <PageHeader :title="t('student_grading')">
                <template #subTitle>
                    <a-tag v-if="filters.subject_id" color="blue">
                        {{ labelOf(props.dropdowns.subjects, filters.subject_id) }}
                    </a-tag>
                </template>
                <template #extra>
                 


                 <PdfExporter :pdfUrl="exportExcelUrl" :disabled="!isFilterComplete" :showDrawer="false" />

                 <a-button 
                     v-if="hasPermission('scores.scores.create') && isFilterComplete"
                     type="dashed" 
                     @click="importVisible = true"
                 >
                     <CloudUploadOutlined /> {{ t('import') || 'នាំចូលពិន្ទុ (Import)' }}
                 </a-button>

                    
                    <PdfExporter :pdfUrl="exportPdfUrl" :disabled="!isFilterComplete"/>
                    
                  

                    <Link
                        v-if="isFilterComplete"
                        :href="route('educational.scores.major-total.index', filters)"
                    >
                        <a-button type="primary"><TableOutlined /> {{ t('total_score') }}</a-button>
                    </Link>
                    <BtnActivity @click="activityVisible = true" />
                </template>
            </PageHeader>

        <!-- ── Filter Bar ── -->
            <a-form layout="vertical">
                <a-row :gutter="[12, 0]">
                    <a-col :xs="24" :sm="12" :md="4">
                        <a-form-item :label="t('academic_year')">
                            <a-select v-model:value="filters.academic_year_id" :placeholder="t('academic_year')" class="w-full" @change="filters.semester_id = null; reload()">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">{{ y.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    
                    <a-col :xs="24" :sm="12" :md="3">
                        <a-form-item :label="t('semester')">
                            <a-select v-model:value="filters.semester_id" :placeholder="t('semester')" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="12" :md="3">
                        <a-form-item :label="t('generation')">
                            <a-select v-model:value="filters.generation_id" :placeholder="t('generation')" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="g in dropdowns.generations" :key="g.id" :value="g.id">{{ g.generations }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>


                    <a-col :xs="24" :md="8">
                        <a-form-item :label="t('major')">
                            <a-select v-model:value="filters.major_degree_level_id" show-search :placeholder="t('major')" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

           
                    
                    <a-col :xs="12" :md="3">
                        <a-form-item :label="t('shift')">
                            <a-select v-model:value="filters.shift_id" :placeholder="t('shift')" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="sh in dropdowns.shifts" :key="sh.id" :value="sh.id">{{ sh.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="12" :md="3">
                        <a-form-item :label="t('year_level')">
                            <a-select v-model:value="filters.year_level" :placeholder="t('year_level')" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="n in 4" :key="n" :value="String(n)">{{ n }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>

            <!-- ── Subject Tabs ── -->
            <div class="mb-4  p-3 rounded-lg border border-slate-100 shadow-sm" v-if="props.curriculum_id">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-xs text-slate-400 font-medium">មុខវិជ្ជាថ្នាក់សិក្សា</span>
                    <Link 
                        :href="route('educational.curriculums.show', props.curriculum_id)"
                        class="text-xs text-blue-500 hover:text-blue-700 font-medium flex items-center gap-1 transition-all"
                    >
                        <LinkOutlined /> កម្មវិធីសិក្សា #{{ props.curriculum_id }}
                    </Link>
                </div>
                <a-tabs 
                    v-if="dropdowns.subjects && dropdowns.subjects.length > 0"
                    v-model:activeKey="filters.subject_id" 
                    type="card" 
                    class="w-full"
                    @change="reload"
                >
                    <a-tab-pane 
                        v-for="s in dropdowns.subjects" 
                        :key="s.id" 
                        :tab="s.name"
                    />
                </a-tabs>
                <div v-else class="text-center py-4">
                    <a-typography-text type="secondary" class="text-xs block">
                        គ្មានមុខវិជ្ជាត្រូវបានកំណត់នៅក្នុងកម្មវិធីសិក្សានេះទេ (No subjects defined in this curriculum)
                    </a-typography-text>
                </div>
            </div>

        <!-- ── Data Table ── -->
            <div v-if="!isFilterComplete" class="d-flex justify-content-center align-items-center" >
                <a-empty :description="t('msg_please_select_all_filters')" />
            </div>
            <a-table
                v-else
                :columns="columns"
                :data-source="localStudents"
                :loading="isLoading"
                :pagination="false"
                row-key="enrollment_id"
                bordered
                :scroll="{ x: 'max-content' }"
                @change="handleTableChange"
            >
                <template #headerCell="{ column }">
                    <template v-if="column.isScore">
                        <a-tooltip :title="`Max: ${column.maxScore}`">
                             <div class="flex flex-col items-center leading-tight">
                                <a-typography-text class="!text-[11px]">{{ column.title }}</a-typography-text>
                            </div>
                        </a-tooltip>
                    </template>
                </template>

                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                    <div class="p-2 flex flex-col gap-2 shadow-lg bg-white rounded-md border border-gray-100">
                        <a-input
                            :placeholder="t('search')"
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
                       {{ record.code }}
                    </template>

                     <template v-if="column.key === 'name'">
                        <div class="flex flex-col leading-tight">
                            <a-typography-text class="!text-sm">{{ highlightSearch(record.khmer_name) }}</a-typography-text>
                           <a-typography-text type="secondary" class="!text-[10px]">{{ record.latin_name
                                }}</a-typography-text>
                        </div>
                    </template>
                     <template v-if="column.key === 'gender'">
                            {{ record.gender }}
                    </template>

                     <template v-if="column.key === 'dob'">
                             {{ record.dob ? new Date(record.dob).toLocaleDateString('en-GB') : '—' }}
                    </template>
                    <template v-if="column.isScore">
                        <div
                            :class="scoreColorClass(record[`type_${column.typeId}`]?.value, column.maxScore, column.minScore)"
                        >
                            <a-input-number
                                v-model:value="record[`type_${column.typeId}`].value"
                                :min="0"
                                :max="column.maxScore"
                                :controls="false"
                                :class="`r${index} c${column.colIdx}`"
                                @change="recalc(record)"
                                @blur="handleSave(record, column.typeId)"
                                @keydown="e => navKey(e, index, column.colIdx)"
                            />
                        </div>
                    </template>

                     <template v-if="column.key === 'total'">
                    
                          

                            <a-tag :color="record.rank <= 3 ? 'gold' : 'blue'" >
                               #{{ record.rank }}
                            </a-tag>
                    </template>

                     <template v-if="column.key === 'grade'">
                        <a-typography-text class="!text-lg !mt-1 items-center"
                            :style="{ color: record.total >= 50 ? token.colorPrimary : '#ff4d4f' }">
                            {{ record.total }}

                            <a-tag :color="resolveGradeInfo(record.total).is_passing ? 'success' : 'error'"
                                class="!text-sm !px-3 !border-none">
                                {{ resolveGradeInfo(record.total).grade }}
                            </a-tag>

                        </a-typography-text>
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
                                            {{ Number(g.min_score) }}-{{ Number(g.max_score) }}
                                        </a-typography-text>
                                    </div>
                                </div>
                            </a-col>
                        </a-row>
                    </div>
                </template>
            </a-table>

        <!-- Activity Log Drawer -->
        <a-drawer
            v-model:open="activityVisible"
            :title="t('activity_log')"
            placement="right"
            :width="750"
        >
            <ActivityTimeline :activities="activities" />
        </a-drawer>

        <!-- Score Import Modal -->
        <ScoreImportModal
            v-model:open="importVisible"
            :filters="filters"
            :exportExcelUrl="exportExcelUrl"
            @success="reload"
        />
    </div>

    <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
    <PrintReportLayout
      v-if="isFilterComplete"
      title="កំរងពិន្ទុវាយតម្លៃលទ្ធផលការសិក្សា (Student Class Scores Sheet)"
      :sub-title="[
        selectedSubjectName ? `មុខវិជ្ជា៖ ${selectedSubjectName}` : '',
        selectedAcademicYearName ? `ឆ្នាំសិក្សា៖ ${selectedAcademicYearName}` : '',
        selectedSemesterName ? `ឆមាស៖ ឆមាសទី ${selectedSemesterName}` : '',
        selectedMajorName ? `ជំនាញ៖ ${selectedMajorName}` : '',
        selectedShiftName ? `វេន៖ ${selectedShiftName}` : '',
        filters.year_level ? `ឆ្នាំទី ${filters.year_level}` : ''
      ].filter(Boolean).join(' | ')"
      :faculty-name="''"
      landscape
    >
      <div class="print-section mb-12">
        <table class="print-table w-full">
          <thead>
            <tr>
              <th style="width: 50px;">ល.រ</th>
              <th style="width: 100px;">អត្តលេខ</th>
              <th>គោត្តនាម-នាមខ្លួន</th>
              <th>ឈ្មោះឡាតាំង</th>
              <th style="width: 60px;">ភេទ</th>
              <th style="width: 100px;">ថ្ងៃខែឆ្នាំកំណើត</th>
              <!-- Dynamic Score Types Header -->
              <th v-for="st in dropdowns.scoreTypes" :key="st.id" style="width: 100px;">
                {{ st.name }} ({{ Math.round(st.max_score) }})
              </th>
              <th style="width: 90px;">សរុប</th>
              <th style="width: 80px;">ចំណាត់ថ្នាក់</th>
              <th style="width: 80px;">និទ្ទេស</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(student, index) in localStudents" :key="student.enrollment_id">
              <td class="text-center">{{ index + 1 }}</td>
              <td class="text-center font-bold">{{ student.code }}</td>
              <td class="font-bold">{{ student.khmer_name }}</td>
              <td class="italic" style="text-align: left; font-size: 11px;">{{ student.latin_name }}</td>
              <td class="text-center">{{ student.gender }}</td>
              <td class="text-center">
                {{ student.dob ? new Date(student.dob).toLocaleDateString('en-GB') : '—' }}
              </td>
              <!-- Dynamic Score Types Body -->
              <td v-for="st in dropdowns.scoreTypes" :key="st.id" class="text-center font-bold">
                {{ student[`type_${st.id}`]?.value !== undefined && student[`type_${st.id}`]?.value !== '' ? student[`type_${st.id}`].value : '—' }}
              </td>
              <td class="text-center font-bold" style="color: #2563eb;">{{ student.total }}</td>
              <td class="text-center font-bold">#{{ student.rank }}</td>
              <td class="text-center">
                <span :class="['print-badge', resolveGradeInfo(student.total).is_passing ? 'gold-badge' : 'red-badge']">
                  {{ resolveGradeInfo(student.total).grade }}
                </span>
              </td>
            </tr>
            <tr v-if="localStudents.length === 0">
              <td :colspan="10 + dropdowns.scoreTypes.length" class="text-center py-4 text-slate-400">គ្មានទិន្នន័យ</td>
            </tr>
          </tbody>
        </table>
      </div>
    </PrintReportLayout>
</template>

<style scoped>



/* Colors based on tiers */
.sc-full :deep(input) { color: #15803d; }
.sc-high :deep(input) { color: #0d9488; }
.sc-good :deep(input) { color: #1d4ed8; }
.sc-warn :deep(input) { color: #b45309; }
.sc-fail :deep(input) { color: #dc2626; }
.sc-empty { background: transparent; }


</style>







<template>
    <AuthenticatedLayout :header-title="$t('បញ្ចូលពិន្ទុសិស្ស (Student Grading)')">
        <a-card :bordered="false" class="score-card">

            <!-- ── Header ─────────────────────────────────── -->
            <template #title>
                <a-space direction="vertical" size="2">
                    <a-typography-title :level="3" class="font-moul m-0" :style="{ color: token.colorPrimary }">
                        ការបញ្ចូលពិន្ទុសិស្ស
                    </a-typography-title>
                    <a-typography-text type="secondary" class="text-sm">
                        គ្រប់គ្រងការបញ្ចូលពិន្ទុ កែប្រែ និងពិនិត្យលទ្ធផលសិក្សាតាមមុខវិជ្ជា
                    </a-typography-text>
                </a-space>
            </template>

            <template #extra>
                <a-space wrap>
                    <!-- Settings -->
                    <Link href="/educational/scores/settings">
                        <a-button size="small">
                            <template #icon><SettingOutlined /></template>
                            ការកំណត់
                        </a-button>
                    </Link>

                    <!-- Download PDF -->
                    <a-button
                        type="primary" danger size="small"
                        :href="`/educational/scores/pdf?academic_year_id=${filters.academic_year_id || ''}&semester_id=${filters.semester_id || ''}&major_degree_level_id=${filters.major_degree_level_id || ''}&subject_id=${filters.subject_id || ''}&year_level=${filters.year_level || ''}&shift_id=${filters.shift_id || ''}&search=${filters.search || ''}`"
                        target="_blank"
                        :disabled="!filters.subject_id"
                    >
                        <template #icon><FilePdfOutlined /></template>
                        ទាញ PDF
                    </a-button>

                    <!-- Total Score -->
                    <Link
                        v-if="filters.academic_year_id && filters.semester_id && filters.major_degree_level_id"
                        :href="route('educational.scores.major-total.index', filters)"
                    >
                        <a-button type="default" size="small">
                            <template #icon><TableOutlined /></template>
                            ពិន្ទុសរុប
                        </a-button>
                    </Link>
                    <a-tooltip v-else title="សូមជ្រើស ឆ្នាំ, ឆមាស, ជំនាញ មុន">
                        <a-button type="default" size="small" disabled>
                            <template #icon><TableOutlined /></template>
                            ពិន្ទុសរុប
                        </a-button>
                    </a-tooltip>

                    <!-- Major GPA -->
                    <Link :href="route('educational.scores.major-gpa.index')">
                        <a-button type="default" size="small">
                            <template #icon><LineChartOutlined /></template>
                            Major GPA
                        </a-button>
                    </Link>

                    <!-- Dashboard -->
                    <Link :href="route('educational.scores.dashboard')">
                        <a-button type="primary" size="small">
                            <template #icon><DashboardOutlined /></template>
                            Dashboard
                        </a-button>
                    </Link>
                </a-space>
            </template>

            <!-- ── Tabs ───────────────────────────────────── -->
            <a-tabs v-model:activeKey="activeTab" size="large">

                <!-- ══ GRADING TAB ══════════════════════════════════ -->
                <a-tab-pane key="grading">
                    <template #tab>
                        <a-space><EditOutlined /> បញ្ចូលពិន្ទុ</a-space>
                    </template>

                    <!-- Filter Row -->
                    <div class="filter-grid mb-4">
                        <!-- Academic Year -->
                        <div class="filter-item">
                            <label class="filter-label">ឆ្នាំសិក្សា <span class="required">*</span></label>
                            <a-select v-model:value="filters.academic_year_id" class="w-full" @change="handleYearChange">
                                <a-select-option v-for="y in dropdowns.academicYears" :key="y.id" :value="y.id">
                                    {{ y.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <!-- Semester -->
                        <div class="filter-item">
                            <label class="filter-label">ឆមាស <span class="required">*</span></label>
                            <a-select v-model:value="filters.semester_id" class="w-full" placeholder="ជ្រើស..." @change="reload">
                                <a-select-option v-for="s in dropdowns.semesters" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <!-- Major -->
                        <div class="filter-item filter-item--wide">
                            <label class="filter-label">ជំនាញ (Major) <span class="required">*</span></label>
                            <a-select v-model:value="filters.major_degree_level_id" show-search class="w-full" placeholder="ជ្រើស..." @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <!-- Subject -->
                        <div class="filter-item filter-item--wide">
                            <label class="filter-label">មុខវិជ្ជា (Subject) <span class="required">*</span></label>
                            <a-select v-model:value="filters.subject_id" show-search class="w-full" placeholder="ជ្រើស..." @change="reload">
                                <a-select-option v-for="s in dropdowns.subjects" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <!-- Shift -->
                        <div class="filter-item">
                            <label class="filter-label">វេន (Shift)</label>
                            <a-select v-model:value="filters.shift_id" class="w-full" allow-clear placeholder="ទាំងអស់" @change="reload">
                                <a-select-option v-for="s in dropdowns.shifts" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </div>

                        <!-- Year Level -->
                        <div class="filter-item">
                            <label class="filter-label">ឆ្នាំទី</label>
                            <a-radio-group v-model:value="filters.year_level" button-style="solid" class="w-full" @change="reload">
                                <a-radio-button value="">ទាំង</a-radio-button>
                                <a-radio-button v-for="n in 4" :key="n" :value="String(n)">{{ n }}</a-radio-button>
                            </a-radio-group>
                        </div>
                    </div>

                    <!-- Context bar -->
                    <div v-if="filters.academic_year_id && filters.semester_id && filters.major_degree_level_id && filters.subject_id"
                         class="context-bar mb-3">
                        <div class="context-bar__left">
                            <span class="ctx-label">ឆ្នាំ:</span>
                            <span class="ctx-value">{{ labelOf(dropdowns.academicYears, filters.academic_year_id) }}</span>
                            <a-divider type="vertical" />
                            <span class="ctx-label">ឆមាស:</span>
                            <span class="ctx-value">{{ labelOf(dropdowns.semesters, filters.semester_id) }}</span>
                            <a-divider type="vertical" />
                            <span class="ctx-label">ជំនាញ:</span>
                            <span class="ctx-value">{{ labelOf(dropdowns.majors, filters.major_degree_level_id) }}</span>
                            <a-divider type="vertical" />
                            <span class="ctx-label">មុខវិជ្ជា:</span>
                            <span class="ctx-value text-primary">{{ labelOf(dropdowns.subjects, filters.subject_id) }}</span>
                        </div>
                        <a-tag v-if="localStudents.length" color="blue">{{ localStudents.length }} នាក់</a-tag>
                    </div>

                    <!-- Empty state -->
                    <div v-if="!filters.academic_year_id || !filters.major_degree_level_id || !filters.subject_id || !filters.semester_id"
                         class="py-20 text-center">
                        <a-empty description="សូមជ្រើសរើស ឆ្នាំ, ឆមាស, ជំនាញ, មុខវិជ្ជា ដើម្បីបង្ហាញបញ្ជីសិស្ស" />
                    </div>

                    <!-- Score Table -->
                    <a-table
                        v-else
                        :dataSource="localStudents"
                        :columns="columns"
                        :loading="isLoading"
                        rowKey="enrollment_id"
                        bordered
                        :pagination="false"
                        size="small"
                        :scroll="{ x: 'max-content', y: 'calc(100vh - 460px)' }"
                    >
                        <template #headerCell="{ column }">
                            <template v-if="column.dataIndex === 'name'">
                                <a-space direction="vertical" class="w-full" size="small">
                                    <span class="font-moul text-[11px]">អត្តលេខ / ឈ្មោះ</span>
                                    <a-input
                                        v-model:value="filters.search"
                                        placeholder="ស្វែងរក..."
                                        size="small"
                                        allow-clear
                                        @press-enter="reload"
                                    >
                                        <template #prefix><SearchOutlined /></template>
                                    </a-input>
                                </a-space>
                            </template>
                            <template v-else-if="column.isScore">
                                <a-tooltip :title="`ពិន្ទុអតិបរមា: ${column.maxScore} | ទម្ងន់: ${column.weight}%`">
                                    <div class="score-header">
                                        <span class="score-header__name">{{ column.title }}</span>
                                        <a-tag color="blue" class="score-header__tag">{{ column.weight }}%</a-tag>
                                    </div>
                                </a-tooltip>
                            </template>
                            <template v-else>
                                <span class="font-moul text-[11px]">{{ column.title }}</span>
                            </template>
                        </template>

                        <template #bodyCell="{ column, record, index: rowIdx }">
                            <!-- Row # -->
                            <template v-if="column.dataIndex === 'rowNo'">
                                <span class="text-gray-400 text-xs">{{ rowIdx + 1 }}</span>
                            </template>

                            <!-- Name -->
                            <template v-else-if="column.dataIndex === 'name'">
                                <Link :href="`/students/${record.id}`" class="student-cell text-inherit hover:text-blue-600 transition-colors group">
                                    <a-avatar
                                        v-if="record.avatar"
                                        :src="`/storage/${record.avatar}`"
                                        :size="28"
                                    />
                                    <a-avatar v-else :size="28" :style="{ background: token.colorPrimary }">
                                        {{ record.name?.charAt(0) }}
                                    </a-avatar>
                                    <div class="student-cell__info">
                                        <span class="student-cell__name group-hover:underline">{{ record.name }}</span>
                                        <span class="student-cell__code text-gray-400 text-xs">{{ record.code }}</span>
                                    </div>
                                </Link>
                            </template>

                            <!-- Score input -->
                            <template v-else-if="column.isScore">
                                <div
                                    class="score-cell"
                                    :class="scoreColorClass(record[`type_${column.typeId}`]?.value, column.maxScore)"
                                >
                                    <a-input-number
                                        v-model:value="record[`type_${column.typeId}`].value"
                                        :min="0"
                                        :max="column.maxScore"
                                        :controls="false"
                                        placeholder="—"
                                        class="score-input"
                                        :class="`r${rowIdx} c${column.colIdx}`"
                                        @change="recalc(record)"
                                        @blur="handleSave(record, column.typeId)"
                                        @keydown="e => navKey(e, rowIdx, column.colIdx)"
                                    />
                                    <!-- Weighted contribution label -->
                                    <div class="score-contrib" :class="scoreColorClass(record[`type_${column.typeId}`]?.value, column.maxScore)">
                                        <template v-if="record[`type_${column.typeId}`]?.value > 0">
                                            +{{ weightedContrib(record[`type_${column.typeId}`]?.value, column.weight) }} pts
                                            <span class="score-contrib__max">/ {{ column.weight }}</span>
                                        </template>
                                        <template v-else>
                                            <span class="score-contrib__empty">{{ column.maxScore }} max</span>
                                        </template>
                                    </div>
                                </div>
                            </template>


                            <!-- Total + Rank -->
                            <template v-else-if="column.dataIndex === 'total'">
                                <div class="total-cell">
                                    <span
                                        class="total-cell__score"
                                        :style="{ color: totalColor(record.total) }"
                                    >
                                        {{ record.total }}
                                    </span>
                                    <div class="total-cell__bar">
                                        <div
                                            class="total-cell__fill"
                                            :style="{
                                                width: Math.min(record.total, 100) + '%',
                                                background: totalColor(record.total)
                                            }"
                                        />
                                    </div>
                                    <a-badge
                                        :count="`#${record.rank}`"
                                        :number-style="{
                                            backgroundColor: record.rank <= 3 ? '#fbbf24' : token.colorFillSecondary,
                                            color: record.rank <= 3 ? '#78350f' : token.colorTextSecondary,
                                            fontWeight: 800, boxShadow: 'none', fontSize: '11px'
                                        }"
                                    />
                                </div>
                            </template>
                        </template>
                    </a-table>
                </a-tab-pane>

                <!-- ══ CONFIG TAB ════════════════════════════════════ -->
                <a-tab-pane key="config">
                    <template #tab>
                        <a-space><SettingOutlined /> ប្រភេទពិន្ទុ</a-space>
                    </template>

                    <a-row justify="center" class="mt-6">
                        <a-col :xs="24" :lg="18" :xl="14">
                            <a-card class="shadow-sm rounded-2xl">
                                <template #title>
                                    <a-typography-title :level="4" class="m-0 font-moul">
                                        ប្រភេទពិន្ទុ (Score Types)
                                    </a-typography-title>
                                </template>
                                <template #extra>
                                    <a-button type="primary" @click="showScoreTypeModal()">
                                        <template #icon><PlusOutlined /></template>
                                        បង្កើតប្រភេទថ្មី
                                    </a-button>
                                </template>

                                <a-table
                                    :dataSource="score_types"
                                    :columns="scoreTypeColumns"
                                    rowKey="id"
                                    :pagination="false"
                                    size="small"
                                >
                                    <template #bodyCell="{ column, record }">
                                        <template v-if="column.dataIndex === 'weight'">
                                            <a-tag color="blue">{{ record.weight }}%</a-tag>
                                        </template>
                                        <template v-if="column.key === 'action'">
                                            <a-space>
                                                <a-button type="link" shape="circle" @click="showScoreTypeModal(record)">
                                                    <template #icon><EditOutlined /></template>
                                                </a-button>
                                                <a-popconfirm
                                                    title="តើអ្នកប្រាកដចង់លុបប្រភេទពិន្ទុនេះ?"
                                                    ok-text="លុប" cancel-text="បោះបង់"
                                                    @confirm="deleteScoreType(record.id)"
                                                >
                                                    <a-button type="link" danger shape="circle">
                                                        <template #icon><DeleteOutlined /></template>
                                                    </a-button>
                                                </a-popconfirm>
                                            </a-space>
                                        </template>
                                    </template>
                                </a-table>
                            </a-card>
                        </a-col>
                    </a-row>
                </a-tab-pane>
            </a-tabs>
        </a-card>

        <!-- ── Score Type Modal ──────────────────────────── -->
        <a-modal
            v-model:open="scoreTypeModal.visible"
            :title="scoreTypeModal.isEdit ? 'កែប្រែប្រភេទពិន្ទុ' : 'បង្កើតប្រភេទពិន្ទុថ្មី'"
            @ok="submitScoreType"
            centered
        >
            <a-form layout="vertical" class="mt-4">
                <a-form-item label="ឈ្មោះប្រភេទ (Score Type Name)" required>
                    <a-input v-model:value="scoreTypeModal.form.name" placeholder="ឧ. Final Exam, Midterm..." />
                </a-form-item>
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="ពិន្ទុអតិបរមា (Max)" required>
                            <a-input-number v-model:value="scoreTypeModal.form.max_score" :min="1" class="w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="ទម្ងន់ % (Weight)" required>
                            <a-input-number v-model:value="scoreTypeModal.form.weight" :min="1" :max="100" class="w-full" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed, watch, nextTick } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import axios from 'axios'
import { message } from 'ant-design-vue'
import {
    SearchOutlined, FilePdfOutlined, DashboardOutlined,
    PlusOutlined, EditOutlined, DeleteOutlined, SettingOutlined,
    TableOutlined, LineChartOutlined,
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data:        Array,
    dropdowns:   Object,
    filters:     Object,
    score_types: Array,
})

const activeTab = ref('grading')

/* ── Filters ─────────────────────────────────────── */
const filters = ref({
    academic_year_id: props.filters.academic_year_id
        ? Number(props.filters.academic_year_id)
        : props.dropdowns.academicYears[0]?.id,
    semester_id: props.filters.semester_id ? Number(props.filters.semester_id) : null,
    major_degree_level_id: props.filters.major_degree_level_id ? Number(props.filters.major_degree_level_id) : null,
    subject_id:  props.filters.subject_id  ? Number(props.filters.subject_id)  : null,
    year_level:  props.filters.year_level !== undefined ? String(props.filters.year_level) : '',
    shift_id:    props.filters.shift_id    ? Number(props.filters.shift_id)    : null,
    search:      props.filters.search ?? '',
})

/* ── Local data ──────────────────────────────────── */
const localStudents = ref([...props.data])
const isLoading     = ref(false)

watch(() => props.data, v => (localStudents.value = [...v]))

/* ── Helpers ─────────────────────────────────────── */
const labelOf = (list, id) =>
    list?.find(i => i.id === id)?.name ?? '—'

/**
 * Returns a CSS class name based on score % of maxScore.
 * Full score  (100%)     → sc-full    (bright green)
 * Near full   (90–99%)   → sc-high    (green)
 * Good        (75–89%)   → sc-good    (cyan-blue)
 * Average     (60–74%)   → sc-avg     (blue)
 * Below avg   (50–59%)   → sc-warn    (orange)
 * Failing     (1–49%)    → sc-fail    (red)
 * Empty / 0              → sc-empty   (neutral gray)
 */
const scoreColorClass = (val, maxScore) => {
    if (val == null || val === '' || val === 0 || maxScore <= 0) return 'sc-empty'
    const pct = (val / maxScore) * 100
    if (pct >= 100) return 'sc-full'
    if (pct >= 90)  return 'sc-high'
    if (pct >= 75)  return 'sc-good'
    if (pct >= 60)  return 'sc-avg'
    if (pct >= 50)  return 'sc-warn'
    return 'sc-fail'
}

/**
 * Weighted contribution: how many points this score adds to the final total.
 * e.g. score=50, weight=35 → 50 × (35/100) = 17.50 pts
 */
const weightedContrib = (val, weight) => {
    if (!val || !weight) return '0.00'
    return (val * (weight / 100)).toFixed(2)
}

/**
 * Color for the weighted total score (out of 100).
 */
const totalColor = (total) => {
    if (total == null) return '#6b7280'
    if (total >= 90)  return '#16a34a'   // green
    if (total >= 75)  return '#0891b2'   // cyan
    if (total >= 60)  return '#2563eb'   // blue
    if (total >= 50)  return '#ea580c'   // orange
    return '#dc2626'                      // red
}

/* ── Columns ─────────────────────────────────────── */
const columns = computed(() => {
    const cols = [
        { title: 'ល.រ',   dataIndex: 'rowNo', width: 46,  align: 'center', fixed: 'left' },
        { title: 'អត្តលេខ / ឈ្មោះ', dataIndex: 'name', width: 260, fixed: 'left' },
    ]
    props.dropdowns.scoreTypes.forEach((t, idx) => {
        cols.push({
            title:    t.name,
            isScore:  true,
            typeId:   t.id,
            colIdx:   idx,
            maxScore: t.max_score,
            weight:   t.weight,
            width:    130,
            align:    'center',
        })
    })
    cols.push({
        title:     'សរុប / Rank',
        dataIndex: 'total',
        width:     130,
        fixed:     'right',
        align:     'center',
    })
    return cols
})

/* ── Score recalc ────────────────────────────────── */
const recalc = (record) => {
    let total = 0
    props.dropdowns.scoreTypes.forEach(t => {
        total += (record[`type_${t.id}`]?.value ?? 0) * (t.weight / 100)
    })
    record.total = Math.round(total * 100) / 100
    recalcAllRanks()
}

const recalcAllRanks = () => {
    const sorted = [...localStudents.value].sort((a, b) => b.total - a.total)
    let rank = 1, last = -1
    const map = {}
    sorted.forEach((s, i) => {
        if (s.total !== last) rank = i + 1
        map[s.enrollment_id] = rank
        last = s.total
    })
    localStudents.value.forEach(s => { s.rank = map[s.enrollment_id] })
}

/* ── Arrow-key navigation ────────────────────────── */
const navKey = (e, row, col) => {
    const totalRows = localStudents.value.length
    const totalCols = props.dropdowns.scoreTypes.length

    if (!['ArrowUp','ArrowDown','ArrowLeft','ArrowRight','Enter'].includes(e.key)) return

    let r = row, c = col
    if      (e.key === 'ArrowUp')                r--
    else if (e.key === 'ArrowDown' || e.key === 'Enter') r++
    else if (e.key === 'ArrowLeft')              c--
    else if (e.key === 'ArrowRight')             c++

    if (r >= 0 && r < totalRows && c >= 0 && c < totalCols) {
        e.preventDefault()
        nextTick(() => {
            const el = document.querySelector(`.r${r}.c${c} input`)
            if (el) el.focus()
        })
    }
}

/* ── Navigation ──────────────────────────────────── */
const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.index'), filters.value, {
        preserveState:  true,
        preserveScroll: true,
        only:           ['data', 'dropdowns', 'filters'],
        onFinish:       () => (isLoading.value = false),
    })
}

const handleYearChange = () => {
    filters.value.semester_id = null
    reload()
}

/* ── Save ────────────────────────────────────────── */
const handleSave = async (record, typeId) => {
    try {
        await axios.post(route('educational.scores.upsert'), {
            student_enrollment_id: record.enrollment_id,
            subject_id:    filters.value.subject_id,
            semester_id:   filters.value.semester_id,
            score_type_id: typeId,
            score:         record[`type_${typeId}`].value,
        })
        message.success({ content: 'រក្សាទុកជោគជ័យ', duration: 0.8 })
    } catch {
        message.error('មានបញ្ហាក្នុងការរក្សាទុក')
    }
}

/* ── Score Type Management ───────────────────────── */
const scoreTypeModal = reactive({
    visible: false, isEdit: false, id: null,
    form:    { name: '', max_score: 100, weight: 10 },
})

const scoreTypeColumns = [
    { title: 'ឈ្មោះប្រភេទ', dataIndex: 'name',      key: 'name' },
    { title: 'ពិន្ទុអតិបរមា', dataIndex: 'max_score', key: 'max_score', align: 'center', width: 120 },
    { title: 'ទម្ងន់ %',       dataIndex: 'weight',    key: 'weight',   align: 'center', width: 100 },
    { title: 'សកម្មភាព',       key: 'action',                           align: 'center', width: 100 },
]

const showScoreTypeModal = (record = null) => {
    scoreTypeModal.isEdit = !!record
    scoreTypeModal.id     = record?.id || null
    scoreTypeModal.form   = { name: record?.name || '', max_score: record?.max_score || 100, weight: record?.weight || 10 }
    scoreTypeModal.visible = true
}

const submitScoreType = () => {
    const url    = scoreTypeModal.isEdit ? route('educational.score-types.update', scoreTypeModal.id) : route('educational.score-types.store')
    const method = scoreTypeModal.isEdit ? 'put' : 'post'
    router[method](url, scoreTypeModal.form, {
        onSuccess: () => {
            scoreTypeModal.visible = false
            message.success(scoreTypeModal.isEdit ? 'កែប្រែបានជោគជ័យ' : 'បង្កើតបានជោគជ័យ')
        },
    })
}

const deleteScoreType = (id) => {
    router.delete(route('educational.score-types.destroy', id), {
        onSuccess: () => message.success('លុបបានជោគជ័យ'),
    })
}
</script>

<style scoped>
/* ── Card ─────────────────────────────────────────── */
.score-card {
    border-radius: 20px;
    backdrop-filter: blur(20px);
}

/* ── Filter grid ──────────────────────────────────── */
.filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 12px 16px;
    align-items: end;
}
.filter-item--wide { grid-column: span 2; }
.filter-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 4px;
    color: v-bind('token.colorTextSecondary');
}
.required { color: #ef4444; }

/* ── Context bar ──────────────────────────────────── */
.context-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid v-bind('token.colorBorderSecondary');
    background: v-bind('token.colorFillAlter');
    gap: 8px;
    font-size: 13px;
    flex-wrap: wrap;
}
.context-bar__left { display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
.ctx-label { font-family: 'Moul', sans-serif; font-size: 11px; color: v-bind('token.colorPrimary'); }
.ctx-value  { font-weight: 600; }
.text-primary { color: v-bind('token.colorPrimary'); }

/* ── Score header ─────────────────────────────────── */
.score-header { display: flex; flex-direction: column; align-items: center; gap: 2px; }
.score-header__name { font-family: 'Battambang', sans-serif; font-size: 11px; font-weight: 700; }
.score-header__tag  { margin: 0; font-size: 10px; }

/* ── Student cell ─────────────────────────────────── */
.student-cell { display: flex; align-items: center; gap: 8px; }
.student-cell__info { display: flex; flex-direction: column; line-height: 1.3; }
.student-cell__name { font-weight: 600; font-size: 13px; }

/* ── Score input ──────────────────────────────────── */
.score-input { width: 100%; text-align: center; }
:deep(.score-input .ant-input-number-input) {
    text-align: center;
    font-weight: 700;
    font-size: 14px;
}

/* ── Score cell color tiers ───────────────────────── */
.score-cell {
    width: 100%;
    border-radius: 6px;
    transition: background 0.2s;
    padding: 1px 2px;
}

/* empty / 0 — neutral, no fill */
.score-cell.sc-empty :deep(.ant-input-number-input) {
    color: #9ca3af;
}

/* 100% — bright emerald */
.score-cell.sc-full {
    background: rgba(22, 163, 74, 0.12);
}
.score-cell.sc-full :deep(.ant-input-number-input) {
    color: #15803d;
    font-weight: 900;
}

/* 90-99% — green */
.score-cell.sc-high {
    background: rgba(34, 197, 94, 0.10);
}
.score-cell.sc-high :deep(.ant-input-number-input) {
    color: #16a34a;
    font-weight: 800;
}

/* 75-89% — cyan */
.score-cell.sc-good {
    background: rgba(8, 145, 178, 0.09);
}
.score-cell.sc-good :deep(.ant-input-number-input) {
    color: #0e7490;
    font-weight: 700;
}

/* 60-74% — blue */
.score-cell.sc-avg {
    background: rgba(37, 99, 235, 0.09);
}
.score-cell.sc-avg :deep(.ant-input-number-input) {
    color: #1d4ed8;
    font-weight: 700;
}

/* 50-59% — amber/orange */
.score-cell.sc-warn {
    background: rgba(234, 88, 12, 0.09);
}
.score-cell.sc-warn :deep(.ant-input-number-input) {
    color: #c2410c;
    font-weight: 700;
}

/* < 50% — red */
.score-cell.sc-fail {
    background: rgba(220, 38, 38, 0.09);
}
.score-cell.sc-fail :deep(.ant-input-number-input) {
    color: #dc2626;
    font-weight: 700;
}

/* ── Total cell ───────────────────────────────────── */
.total-cell { display: flex; flex-direction: column; align-items: center; gap: 4px; }
.total-cell__score { font-size: 20px; font-weight: 900; line-height: 1; }

/* mini progress bar under total */
.total-cell__bar {
    width: 80%;
    height: 4px;
    background: rgba(0,0,0,0.08);
    border-radius: 99px;
    overflow: hidden;
}
.total-cell__fill {
    height: 100%;
    border-radius: 99px;
    transition: width 0.4s ease;
}

/* ── Weighted contribution label ──────────────────── */
.score-contrib {
    font-size: 10px;
    font-weight: 600;
    text-align: center;
    padding: 1px 0 2px;
    letter-spacing: 0.3px;
    line-height: 1.2;
}
.score-contrib__max  { opacity: 0.55; font-weight: 400; }
.score-contrib__empty { opacity: 0.35; font-weight: 400; font-size: 9px; }

/* inherit text color from parent sc-* tier */
.score-contrib.sc-full  { color: #15803d; }
.score-contrib.sc-high  { color: #16a34a; }
.score-contrib.sc-good  { color: #0e7490; }
.score-contrib.sc-avg   { color: #1d4ed8; }
.score-contrib.sc-warn  { color: #c2410c; }
.score-contrib.sc-fail  { color: #dc2626; }
.score-contrib.sc-empty { color: #9ca3af; }

/* ── Util ─────────────────────────────────────────── */
.w-full { width: 100%; }
</style>



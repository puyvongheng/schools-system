<script setup>
import { ref, reactive, computed, watch, nextTick, h } from 'vue'
import { useI18n } from 'vue-i18n'
import { router, Link } from '@inertiajs/vue3'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import {
    SearchOutlined,
    PlusOutlined,
    SettingOutlined,
    TableOutlined,
    ReloadOutlined,
    FilePdfOutlined,
    UserOutlined,
    NumberOutlined,
    FilterOutlined,
    TrophyOutlined,
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data: Array,
    dropdowns: Object,
    filters: Object,
    score_types: Array,
    grade_settings: Array,
})

const localStudents = ref([...props.data])
const isLoading = ref(false)

// Use a separate ref for table sorting state to avoid re-triggering server requests unnecessarily 
// if we want to sort locally, but let's stick to consistent table behavior.
const sortState = reactive({
    columnKey: null,
    order: null, // 'ascend' | 'descend'
})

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
            width: 220,
            fixed: 'left',
            sorter: true,
            customFilterDropdown: true
        },
        {
            title: t('gender') || 'Sex',
            dataIndex: 'gender',
            key: 'gender',
            width: 80,
            align: 'center',
            sorter: true,
        },
        {
            title: t('dob') || 'DOB',
            dataIndex: 'dob',
            key: 'dob',
            width: 120,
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
        width: 130,
        align: 'center',
        sorter: true,
        fixed: 'right'
    })

    cols.push({
        title: t('grade') || 'Grade',
        key: 'grade',
        width: 100,
        align: 'center',
        fixed: 'right'
    })

    return cols
})

// ── Local Sorting ─────────────────────────────────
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
    } catch {
        message.error(t('msg_error_saving'))
    }
}

// ── Navigation ────────────────────────────────────
const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.index'), filters, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (isLoading.value = false),
    })
}

const labelOf = (list, id) => list?.find(i => i.id === id)?.name ?? '—'

// ── PDF Export ────────────────────────────────────
const exportPdfUrl = computed(() => {
    const params = new URLSearchParams()
    Object.keys(filters).forEach(k => {
        if (filters[k]) params.append(k, filters[k])
    })
    return `/educational/scores/pdf?${params.toString()}`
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
</script>

<template>
    <AuthenticatedLayout :header-title="t('student_grading')">
        <a-page-header
            :title="t('student_grading')"
            class="responsive-header"
            style="padding: 0 0 16px 0"
        >
            <template #subTitle>
                <a-tag v-if="filters.subject_id" color="blue">
                    {{ labelOf(props.dropdowns.subjects, filters.subject_id) }}
                </a-tag>
            </template>
            <template #extra>
                <a-space wrap>
                    <Link href="/educational/scores/settings/Grade Settings">
                        <a-button><TrophyOutlined /> {{ t('grade_settings') }}</a-button>
                    </Link>
                    <a-dropdown :trigger="['click']">
                        <a-button><SettingOutlined /> {{ t('settings') }}</a-button>
                        <template #overlay>
                            <a-menu>
                                <a-menu-item>
                                    <Link href="/educational/score/score-types">{{ t('score_type') }}</Link>
                                </a-menu-item>
                                <a-menu-item>
                                    <Link href="/educational/scores/settings/Academic Rules">{{ t('academic_rules') }}</Link>
                                </a-menu-item>
                                <a-menu-item>
                                    <Link href="/educational/transcript">{{ t('score_transcript') }}</Link>
                                </a-menu-item>
                            </a-menu>
                        </template>
                    </a-dropdown>
                    <PdfExporter :pdfUrl="exportPdfUrl" :disabled="!isFilterComplete">
                        <template #button-label><span>{{ t('export_pdf') }}</span></template>
                    </PdfExporter>
                    <Link
                        v-if="isFilterComplete"
                        :href="route('educational.scores.major-total.index', filters)"
                    >
                        <a-button type="primary"><TableOutlined /> {{ t('total_score') }}</a-button>
                    </Link>
                </a-space>
            </template>
        </a-page-header>

        <!-- ── Filter Bar ── -->
        <a-card size="small" class="mb-4">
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


                    <a-col :xs="24" :md="4">
                        <a-form-item :label="t('major')">
                            <a-select v-model:value="filters.major_degree_level_id" show-search :placeholder="t('major')" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="m in dropdowns.majors" :key="m.id" :value="m.id">{{ m.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :md="4">
                        <a-form-item :label="t('subject')">
                            <a-select v-model:value="filters.subject_id" show-search :placeholder="t('subject')" allow-clear class="w-full" @change="reload">
                                <a-select-option v-for="s in dropdowns.subjects" :key="s.id" :value="s.id">{{ s.name }}</a-select-option>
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
        </a-card>

        <!-- ── Data Table ── -->
            <div v-if="!isFilterComplete" class="p-20 text-center">
                <a-empty :description="t('msg_please_select_all_filters')" />
            </div>
            <a-table
                v-else
                :columns="columns"
                :data-source="localStudents"
                :loading="isLoading"
                :pagination="false"
                row-key="enrollment_id"
                size="small"
                bordered
                :scroll="{ x: 'max-content' }"
                @change="handleTableChange"
            >
                <template #headerCell="{ column }">
                    <template v-if="column.isScore">
                        <a-tooltip :title="`Max: ${column.maxScore}`">
                            <div class="flex flex-col items-center leading-tight">
                                <span class="text-[11px] font-bold">{{ column.title }}</span>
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
                        <a-avatar
                            :size="32"
                            :src="record.avatar ? `/storage/${record.avatar}` : null"
                            class="shadow-sm border border-gray-100"
                        >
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
                    <template v-if="column.key === 'gender'">
                        <a-tag :color="record.gender === 'ស្រី' || record.gender === 'Female' ? 'pink' : 'blue'" class="m-0 border-none font-bold">
                            {{ record.gender }}
                        </a-tag>
                    </template>

                    <template v-if="column.key === 'dob'">
                        <span class="text-xs font-medium text-gray-600">
                             {{ record.dob ? new Date(record.dob).toLocaleDateString('en-GB') : '—' }}
                        </span>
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
                                size="small"
                                :class="`r${index} c${column.colIdx}`"
                                @change="recalc(record)"
                                @blur="handleSave(record, column.typeId)"
                                @keydown="e => navKey(e, index, column.colIdx)"
                            />
                            <div class="text-[9px] text-gray-400 mt-[-2px]">min: {{ Math.round(column.minScore) }}</div>
                        </div>
                    </template>

                    <template v-if="column.key === 'total'">
                        <div class="flex flex-col items-center">
                            <a-tag :color="record.rank <= 3 ? 'gold' : 'blue'" class="m-0 text-xs font-black">
                                Rank #{{ record.rank }}
                            </a-tag>
                            <span class="text-lg font-black mt-1" :style="{ color: record.total >= 50 ? token.colorPrimary : '#ff4d4f' }">
                                {{ record.total }}
                            </span>
                        </div>
                    </template>

                    <template v-if="column.key === 'grade'">
                        <div class="flex flex-col items-center">
                            <a-tag 
                                :color="resolveGradeInfo(record.total).is_passing ? 'success' : 'error'"
                                class="font-bold text-sm px-3"
                            >
                                {{ resolveGradeInfo(record.total).grade }}
                            </a-tag>
                        </div>
                    </template>
                </template>

                <template #footer v-if="grade_settings?.length">
                    <div class="flex items-center gap-4 py-1">
                        <span class="text-xs font-bold text-gray-500 uppercase">{{ t('grade_settings') }}:</span>
                        <div class="flex flex-wrap gap-2">
                            <a-tag v-for="g in grade_settings" :key="g.id" :color="g.is_passing ? 'blue' : 'red'">
                                <span class="font-bold">{{ g.grade }}:</span>
                                {{ Number(g.min_score) }}-{{ Number(g.max_score) }}%
                            </a-tag>
                        </div>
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

/* Colors based on tiers */
.sc-full :deep(input) { color: #15803d; }
.sc-high :deep(input) { color: #0d9488; }
.sc-good :deep(input) { color: #1d4ed8; }
.sc-warn :deep(input) { color: #b45309; }
.sc-fail :deep(input) { color: #dc2626; }
.sc-empty { background: transparent; }


</style>

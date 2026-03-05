<template>
    <AuthenticatedLayout :header-title="$t('ពិន្ទុសរុបប្រចាំឆ្នាំ (Annual Score Summary)')">
        <a-card :bordered="false" class="glass-card shadow-sm">

            <!-- ── Header ─────────────────────────────────────────── -->
            <template #title>
                <a-space direction="vertical" size="small">
                    <a-typography-title :level="2" class="font-moul m-0" :style="{ color: token.colorPrimary }">
                        ពិន្ទុសរុបប្រចាំឆ្នាំ
                    </a-typography-title>
                    <a-typography-text type="secondary">
                        សង្ខេបពិន្ទុសិស្សសរុបរៀងរាល់ឆ្នាំ — GPA, ថ្នាក់, ការពិពណ៌នា, ជាប់/ធ្លាក់
                    </a-typography-text>
                </a-space>
            </template>

            <template #extra>
                <a-space>
                    <!-- Back to semester view -->
                    <Link :href="route('educational.scores.major-total.index')">
                        <a-button size="small">
                            <template #icon><OrderedListOutlined /></template>
                            ពិន្ទុតាមឆមាស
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

            <!-- ── Filters ─────────────────────────────────────────── -->
            <a-form layout="vertical">
                <a-row :gutter="[16, 16]" align="bottom">
                    <!-- Academic Year -->
                    <a-col :xs="24" :sm="8" :md="6">
                        <a-form-item label="ឆ្នាំសិក្សា (Year)" class="mb-0">
                            <a-select
                                v-model:value="filters.academic_year_id"
                                class="w-full"
                                placeholder="ជ្រើសឆ្នាំសិក្សា"
                                @change="reload"
                            >
                                <a-select-option
                                    v-for="y in dropdowns.academicYears"
                                    :key="y.id"
                                    :value="y.id"
                                >{{ y.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Year Level -->
                    <a-col :xs="24" :sm="8" :md="5">
                        <a-form-item label="ឆ្នាំទី (Year Level)" class="mb-0">
                            <a-select
                                v-model:value="filters.year_level"
                                class="w-full"
                                placeholder="គ្រប់ឆ្នាំ"
                                allow-clear
                                @change="reload"
                            >
                                <a-select-option value="1">ឆ្នាំទី ១</a-select-option>
                                <a-select-option value="2">ឆ្នាំទី ២</a-select-option>
                                <a-select-option value="3">ឆ្នាំទី ៣</a-select-option>
                                <a-select-option value="4">ឆ្នាំទី ៤</a-select-option>
                                <a-select-option value="5">ឆ្នាំទី ៥</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <!-- Major -->
                    <a-col :xs="24" :sm="8" :md="10">
                        <a-form-item label="ជំនាញ (Major)" class="mb-0">
                            <a-select
                                v-model:value="filters.major_degree_level_id"
                                show-search
                                class="w-full"
                                placeholder="ជ្រើសជំនាញ"
                                @change="reload"
                            >
                                <a-select-option
                                    v-for="m in dropdowns.majors"
                                    :key="m.id"
                                    :value="m.id"
                                >{{ m.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>

            <!-- ── Info strip ──────────────────────────────────────── -->
            <div v-if="localData.length > 0" class="my-4 px-3 py-2 rounded-lg flex items-center gap-4"
                :style="{ background: isDarkMode ? token.colorFillSecondary : '#eff6ff', border: `1px solid ${token.colorBorderSecondary}` }">
                <span class="font-moul text-sm" :style="{ color: token.colorPrimary }">
                    {{ selectedAcademicYearName }}
                </span>
                <a-divider type="vertical" />
                <span class="text-sm font-medium">
                    ជំនាញ: <strong>{{ selectedMajorName }}</strong>
                </span>
                <a-divider type="vertical" v-if="filters.year_level" />
                <span v-if="filters.year_level" class="text-sm">ឆ្នាំទី: <strong>{{ filters.year_level }}</strong></span>
                <a-divider type="vertical" />
                <a-tag color="blue">សិស្សសរុប: {{ localData.length }} នាក់</a-tag>
                <a-tag color="green">ជាប់: {{ passingCount }} នាក់</a-tag>
                <a-tag color="red">ធ្លាក់: {{ failingCount }} នាក់</a-tag>
            </div>

            <!-- ── Empty / Table ───────────────────────────────────── -->
            <div v-if="!filters.academic_year_id || !filters.major_degree_level_id" class="py-24 text-center">
                <a-empty description="សូមជ្រើសរើស ឆ្នាំសិក្សា និង ជំនាញ ដើម្បីបង្ហាញទិន្នន័យ" />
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
                :scroll="{ x: 'max-content', y: 'calc(100vh - 440px)' }"
                :row-class-name="(record) => record.is_passing ? '' : 'row-fail'"
            >
                <!-- ── Header slots ── -->
                <template #headerCell="{ column }">
                    <template v-if="column.isSubject">
                        <a-typography-text type="secondary" class="text-[10px] block uppercase mb-1">មុខវិជ្ជា</a-typography-text>
                        <a-typography-text strong class="block leading-tight text-[11px]">
                            {{ column.title }}
                        </a-typography-text>
                    </template>
                    <template v-else>
                        <span class="font-moul text-[11px]">{{ column.title }}</span>
                    </template>
                </template>

                <!-- ── Body slots ── -->
                <template #bodyCell="{ column, record }">
                    <!-- Rank -->
                    <template v-if="column.dataIndex === 'rank'">
                        <a-badge
                            :count="record.rank"
                            :number-style="{
                                backgroundColor: record.rank <= 3 ? '#fbbf24' : '#e5e7eb',
                                color: record.rank <= 3 ? '#78350f' : '#374151',
                                fontWeight: 800,
                                boxShadow: 'none',
                            }"
                        />
                    </template>

                    <!-- Student name -->
                    <template v-else-if="column.dataIndex === 'name'">
                        <Link :href="`/students/${record.student_id}`" class="flex items-center gap-2 text-blue-600 hover:text-blue-800 transition-colors">
                            <a-avatar
                                v-if="record.avatar"
                                :src="`/storage/${record.avatar}`"
                                :size="28"
                            />
                            <a-avatar v-else :size="28" style="background:#1677ff">
                                {{ record.name?.charAt(0) }}
                            </a-avatar>
                            <span class="font-medium hover:underline">{{ record.name }}</span>
                        </Link>
                    </template>

                    <!-- Subject score -->
                    <template v-else-if="column.isSubject">
                        <span
                            class="font-medium text-center block"
                            :class="(record[`sub_${column.subjectId}`] ?? 0) >= 50 ? 'text-blue-700' : 'text-red-500'"
                        >
                            {{ record[`sub_${column.subjectId}`] ?? '-' }}
                        </span>
                    </template>

                    <!-- Total -->
                    <template v-else-if="column.dataIndex === 'total'">
                        <span class="text-blue-700 font-black text-sm">{{ record.total }}</span>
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
                            {{ typeof record.gpa === 'number' ? record.gpa.toFixed(2) : record.gpa }}
                        </a-tag>
                    </template>

                    <!-- Grade (ថ្នាក់) -->
                    <template v-else-if="column.dataIndex === 'grade'">
                        <span
                            class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-xs font-black text-white"
                            :style="{ backgroundColor: gradeColor(record.grade) }"
                        >
                            {{ record.grade }}
                        </span>
                    </template>

                    <!-- Description -->
                    <template v-else-if="column.dataIndex === 'description'">
                        <span
                            class="font-moul text-[11px]"
                            :class="record.is_passing ? 'text-green-700' : 'text-red-600'"
                        >
                            {{ record.description }}
                        </span>
                    </template>

                    <!-- Pass / Fail -->
                    <template v-else-if="column.dataIndex === 'is_passing'">
                        <a-tag
                            :color="record.is_passing ? 'success' : 'error'"
                            class="font-moul font-bold m-0 rounded-md"
                        >
                            {{ record.is_passing ? 'ជាប់' : 'ធ្លាក់' }}
                        </a-tag>
                    </template>
                </template>
            </a-table>
        </a-card>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { DashboardOutlined, OrderedListOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    data:      Array,
    subjects:  Array,
    dropdowns: Object,
    filters:   Object,
})

/* ── Reactive filters ─────────────────────────────── */
const filters = ref({
    academic_year_id: props.filters.academic_year_id
        ? Number(props.filters.academic_year_id)
        : (props.dropdowns.academicYears[0]?.id ?? null),
    major_degree_level_id:   props.filters.major_degree_level_id   ? Number(props.filters.major_degree_level_id)   : null,
    year_level: props.filters.year_level ? String(props.filters.year_level) : null,
})

const localData  = ref([...props.data])
const isLoading  = ref(false)

watch(() => props.data, v => { localData.value = [...v] })

/* ── Computed helpers ─────────────────────────────── */
const passingCount = computed(() => localData.value.filter(r => r.is_passing).length)
const failingCount = computed(() => localData.value.filter(r => !r.is_passing).length)

const selectedAcademicYearName = computed(() =>
    props.dropdowns.academicYears.find(y => y.id === filters.value.academic_year_id)?.name ?? '—'
)
const selectedMajorName = computed(() =>
    props.dropdowns.majors.find(m => m.id === filters.value.major_degree_level_id)?.name ?? '—'
)

/* ── Grade helpers ────────────────────────────────── */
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

/* ── Columns ──────────────────────────────────────── */
const columns = computed(() => {
    const cols = [
        { title: 'ល.រ',   dataIndex: 'rank', align: 'center', width: 60,  fixed: 'left' },
        { title: 'សិស្ស', dataIndex: 'name', fixed: 'left',   width: 230 },
    ]

    props.subjects.forEach((sub, idx) => {
        cols.push({
            title:          sub.name,
            isSubject:      true,
            subjectId:      sub.id,
            subjectColIndex: idx,
            align:          'center',
            width:          120,
        })
    })

    cols.push({ title: 'សរុប',        dataIndex: 'total',       align: 'center', width: 85,  fixed: 'right' })
    cols.push({ title: 'មធ្យម (AVG)', dataIndex: 'avg',         align: 'center', width: 95,  fixed: 'right' })
    cols.push({ title: 'GPA',          dataIndex: 'gpa',         align: 'center', width: 80,  fixed: 'right' })
    cols.push({ title: 'ថ្នាក់',       dataIndex: 'grade',       align: 'center', width: 70,  fixed: 'right' })
    cols.push({ title: 'ការពិពណ៌នា',  dataIndex: 'description', align: 'center', width: 115, fixed: 'right' })
    cols.push({ title: 'ជាប់/ធ្លាក់', dataIndex: 'is_passing',  align: 'center', width: 100, fixed: 'right' })

    return cols
})

/* ── Navigation ───────────────────────────────────── */
const reload = () => {
    isLoading.value = true
    router.get(route('educational.scores.major-total.yearly'), filters.value, {
        preserveState: true,
        onFinish: () => (isLoading.value = false),
    })
}
</script>

<style scoped>
:deep(.row-fail td) {
    background-color: rgba(254, 226, 226, 0.35) !important;
}
</style>

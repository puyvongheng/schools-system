<script setup>
import { ref, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
    PlusOutlined, EditOutlined, DeleteOutlined,
    SafetyOutlined, TrophyOutlined, ThunderboltOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    rules:         Array,
    gradeSettings: Array,
    academicYears: Array,
})

// ────────────────────────────── Grade Colors ──────────────────────────────
const gradeColor = (g) => {
    const map = { A:'#16a34a', 'B+':'#22c55e', B:'#84cc16', 'C+':'#eab308',
                  C:'#f59e0b', D:'#f97316', E:'#ef4444', F:'#dc2626' }
    return map[g] || '#6b7280'
}

// ─────────────────────── Academic Year Filter (Grade Table) ───────────────────────
const selectedYear = ref(props.academicYears?.[0]?.id ?? null)

const filteredGrades = computed(() =>
    props.gradeSettings.filter(g => g.academic_year_id === selectedYear.value)
        .sort((a, b) => b.min_score - a.min_score)
)

// ────────────────────────────── RULE Modal ──────────────────────────────
const ruleModal  = ref(false)
const ruleIsEdit = ref(false)
const ruleEditId = ref(null)

const ruleForm = useForm({
    min_passing_score:   50,
    max_absence_percent: 25,
})

const openCreateRule = () => {
    ruleIsEdit.value = false; ruleEditId.value = null
    ruleForm.reset(); ruleModal.value = true
}
const openEditRule = (r) => {
    ruleIsEdit.value = true; ruleEditId.value = r.id
    ruleForm.min_passing_score   = r.min_passing_score
    ruleForm.max_absence_percent = r.max_absence_percent
    ruleModal.value = true
}
const submitRule = () => {
    const url = ruleIsEdit.value
        ? `/educational/scores/settings/rules/${ruleEditId.value}`
        : '/educational/scores/settings/rules'
    const method = ruleIsEdit.value ? 'put' : 'post'
    ruleForm[method](url, { onSuccess: () => ruleModal.value = false })
}
const destroyRule = (id) => router.delete(`/educational/scores/settings/rules/${id}`, { preserveScroll: true })

// ────────────────────────────── GRADE Modal ──────────────────────────────
const gradeModal  = ref(false)
const gradeIsEdit = ref(false)
const gradeEditId = ref(null)

const gradeForm = useForm({
    grade:            '',
    min_score:        0,
    max_score:        100,
    grade_point:      0,
    description:      '',
    is_passing:       true,
    academic_year_id: null,
})

const openCreateGrade = () => {
    gradeIsEdit.value = false; gradeEditId.value = null
    gradeForm.reset()
    gradeForm.academic_year_id = selectedYear.value
    gradeModal.value = true
}
const openEditGrade = (g) => {
    gradeIsEdit.value = true; gradeEditId.value = g.id
    Object.assign(gradeForm, {
        grade: g.grade, min_score: g.min_score, max_score: g.max_score,
        grade_point: g.grade_point, description: g.description,
        is_passing: g.is_passing, academic_year_id: g.academic_year_id,
    })
    gradeModal.value = true
}
const submitGrade = () => {
    const url = gradeIsEdit.value
        ? `/educational/scores/settings/grades/${gradeEditId.value}`
        : '/educational/scores/settings/grades'
    const method = gradeIsEdit.value ? 'put' : 'post'
    gradeForm[method](url, { onSuccess: () => gradeModal.value = false })
}
const destroyGrade = (id) => router.delete(`/educational/scores/settings/grades/${id}`, { preserveScroll: true })

// ── Seed Defaults ──────────────────────────────────────────────────────────
const seeding = ref(false)
const seedDefaults = () => {
    if (!selectedYear.value) return
    seeding.value = true
    router.post('/educational/scores/settings/grades/seed-defaults',
        { academic_year_id: selectedYear.value },
        { onFinish: () => seeding.value = false, preserveScroll: true }
    )
}

// Rule table columns
const ruleCols = [
    { title: 'ពិន្ទុអប្បបរមាដើម្បីជាប់', dataIndex: 'min_passing_score', align: 'center' },
    { title: 'អវត្តមានអតិបរមា (%)',         dataIndex: 'max_absence_percent', align: 'center' },
    { title: 'សកម្មភាព',                    dataIndex: 'actions', align: 'center', width: 120 },
]
// Grade table columns
const gradeCols = [
    { title: 'ថ្នាក់',       dataIndex: 'grade',       align: 'center', width: 80 },
    { title: 'ពិន្ទុទាប',   dataIndex: 'min_score',   align: 'center' },
    { title: 'ពិន្ទុខ្ពស់', dataIndex: 'max_score',   align: 'center' },
    { title: 'GPA',          dataIndex: 'grade_point', align: 'center' },
    { title: 'ការពិពណ៌នា',  dataIndex: 'description' },
    { title: 'ជាប់/ធ្លាក់',  dataIndex: 'is_passing',  align: 'center', width: 110 },
    { title: 'សកម្មភាព',     dataIndex: 'actions',     align: 'center', width: 100 },
]
</script>

<template>
    <AuthenticatedLayout header-title="ការកំណត់ពិន្ទុ (Score Settings)">
        <a-layout style="background: transparent; padding: 24px;">

            <!-- ══════════════════════ SECTION 1 — Academic Rules ══════════════════════ -->
            <a-card :bordered="false" class="glass-card mb-6">
                <template #title>
                    <a-space>
                        <SafetyOutlined class="text-indigo-500 text-xl" />
                        <a-typography-title :level="3" class="m-0 font-moul">ច្បាប់ក្ដីត្រួតពិនិត្យ</a-typography-title>
                    </a-space>
                    <div class="text-xs text-gray-400 mt-1">ពិន្ទុអប្បបរមាជាប់ · ភាគរយអវត្តមានអតិបរមា</div>
                </template>
                <template #extra>
                    <a-button type="primary" shape="round" @click="openCreateRule"
                        style="background:linear-gradient(135deg,#6366f1,#8b5cf6);border:none">
                        <PlusOutlined /> បង្កើតថ្មី
                    </a-button>
                </template>

                <a-table :data-source="rules" :columns="ruleCols" row-key="id"
                    bordered class="premium-table" :pagination="{ pageSize: 5 }">
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.dataIndex === 'min_passing_score'">
                            <a-tag color="blue" class="text-base font-bold">{{ record.min_passing_score }}%</a-tag>
                        </template>
                        <template v-else-if="column.dataIndex === 'max_absence_percent'">
                            <a-tag color="orange" class="text-base font-bold">{{ record.max_absence_percent }}%</a-tag>
                        </template>
                        <template v-else-if="column.dataIndex === 'actions'">
                            <a-space>
                                <a-button type="text" @click="openEditRule(record)">
                                    <EditOutlined :style="{ color: token.colorPrimary }" />
                                </a-button>
                                <a-popconfirm title="លុប​ច្បាប់នេះ?" ok-text="លុប" cancel-text="មិន" ok-type="danger"
                                    @confirm="destroyRule(record.id)">
                                    <a-button type="text" danger><DeleteOutlined /></a-button>
                                </a-popconfirm>
                            </a-space>
                        </template>
                    </template>
                </a-table>
            </a-card>

            <!-- ══════════════════════ SECTION 2 — Grade Settings ══════════════════════ -->
            <a-card :bordered="false" class="glass-card">
                <template #title>
                    <a-space>
                        <TrophyOutlined class="text-amber-500 text-xl" />
                        <a-typography-title :level="3" class="m-0 font-moul">ការកំណត់ថ្នាក់ពិន្ទុ</a-typography-title>
                    </a-space>
                    <div class="text-xs text-gray-400 mt-1">A, B+, B, C+, C, D, E, F · GPA · ជាប់/ធ្លាក់</div>
                </template>
                <template #extra>
                    <a-space>
                        <a-select v-model:value="selectedYear" style="width:180px" placeholder="ជ្រើសរើសឆ្នាំ">
                            <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                                {{ y.name }}
                            </a-select-option>
                        </a-select>
                        <a-button :loading="seeding" @click="seedDefaults" ghost type="warning">
                            <ThunderboltOutlined /> ស្វ័យប្រវត្តិ A–F
                        </a-button>
                        <a-button type="primary" shape="round" @click="openCreateGrade"
                            style="background:linear-gradient(135deg,#f59e0b,#d97706);border:none">
                            <PlusOutlined /> បង្កើតថ្នាក់
                        </a-button>
                    </a-space>
                </template>

                <!-- Grade Visual Cards -->
                <div class="grade-cards mb-4" v-if="filteredGrades.length">
                    <div v-for="g in filteredGrades" :key="g.id" class="grade-chip"
                         :style="{ borderColor: gradeColor(g.grade), background: gradeColor(g.grade) + '18' }">
                        <span class="grade-letter" :style="{ color: gradeColor(g.grade) }">{{ g.grade }}</span>
                        <span class="grade-range">{{ g.min_score }}–{{ g.max_score }}</span>
                        <span class="grade-gpa">GPA {{ g.grade_point }}</span>
                    </div>
                </div>
                <a-empty v-else-if="selectedYear" description="គ្មានថ្នាក់ — ចុច 'ស្វ័យប្រវត្តិ A–F' ដើម្បីបង្កើត" />

                <a-table :data-source="filteredGrades" :columns="gradeCols" row-key="id"
                    bordered class="premium-table" :pagination="{ pageSize: 10 }">
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.dataIndex === 'grade'">
                            <a-tag :color="gradeColor(record.grade)"
                                style="font-weight:800; font-size:15px; padding:2px 12px">
                                {{ record.grade }}
                            </a-tag>
                        </template>
                        <template v-else-if="column.dataIndex === 'is_passing'">
                            <a-tag :color="record.is_passing ? 'success' : 'error'">
                                {{ record.is_passing ? '✓ ជាប់' : '✗ ធ្លាក់' }}
                            </a-tag>
                        </template>
                        <template v-else-if="column.dataIndex === 'actions'">
                            <a-space>
                                <a-button type="text" @click="openEditGrade(record)">
                                    <EditOutlined :style="{ color: token.colorPrimary }" />
                                </a-button>
                                <a-popconfirm title="លុបថ្នាក់នេះ?" ok-text="លុប" cancel-text="មិន" ok-type="danger"
                                    @confirm="destroyGrade(record.id)">
                                    <a-button type="text" danger><DeleteOutlined /></a-button>
                                </a-popconfirm>
                            </a-space>
                        </template>
                    </template>
                </a-table>
            </a-card>

        </a-layout>

        <!-- ══════════════ MODAL — Academic Rule ══════════════ -->
        <a-modal v-model:open="ruleModal"
            :title="ruleIsEdit ? 'កែប្រែច្បាប់ក្ដី' : 'បង្កើតច្បាប់ក្ដីថ្មី'"
            @ok="submitRule" ok-text="រក្សាទុក" cancel-text="បោះបង់" centered>
            <a-form layout="vertical" class="mt-4">
                <a-form-item label="ពិន្ទុអប្បបរមាដើម្បីជាប់ (%) *">
                    <a-input-number v-model:value="ruleForm.min_passing_score"
                        :min="0" :max="100" class="w-full" size="large"
                        :formatter="v => `${v}%`" :parser="v => v.replace('%','')" />
                </a-form-item>
                <a-form-item label="ភាគរយអវត្តមានអតិបរមា (%) *">
                    <a-input-number v-model:value="ruleForm.max_absence_percent"
                        :min="0" :max="100" class="w-full" size="large"
                        :formatter="v => `${v}%`" :parser="v => v.replace('%','')" />
                </a-form-item>
                <a-alert type="info" show-icon
                    :message="`សិស្សត្រូវមានពិន្ទុ ≥ ${ruleForm.min_passing_score}% និងអវត្តមាន ≤ ${ruleForm.max_absence_percent}% ទើបជាប់`" />
            </a-form>
        </a-modal>

        <!-- ══════════════ MODAL — Grade Setting ══════════════ -->
        <a-modal v-model:open="gradeModal"
            :title="gradeIsEdit ? 'កែប្រែថ្នាក់ពិន្ទុ' : 'បង្កើតថ្នាក់ពិន្ទុថ្មី'"
            @ok="submitGrade" ok-text="រក្សាទុក" cancel-text="បោះបង់" centered width="520px">
            <a-form layout="vertical" class="mt-4">
                <a-row :gutter="16">
                    <a-col :span="8">
                        <a-form-item label="ថ្នាក់ (Grade) *">
                            <a-input v-model:value="gradeForm.grade"
                                placeholder="A, B+, B, C..." size="large"
                                style="font-weight:800; font-size:18px; text-align:center" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item label="GPA *">
                            <a-input-number v-model:value="gradeForm.grade_point"
                                :min="0" :max="4" :step="0.5" :precision="2"
                                class="w-full" size="large" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item label="ជាប់?">
                            <a-switch v-model:checked="gradeForm.is_passing"
                                checked-children="ជាប់" un-checked-children="ធ្លាក់" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="ពិន្ទុទាបបំផុត *">
                            <a-input-number v-model:value="gradeForm.min_score"
                                :min="0" :max="100" class="w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="ពិន្ទុខ្ពស់បំផុត *">
                            <a-input-number v-model:value="gradeForm.max_score"
                                :min="0" :max="100" class="w-full" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item label="ឆ្នាំសិក្សា *">
                    <a-select v-model:value="gradeForm.academic_year_id" class="w-full">
                        <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                            {{ y.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item label="ការពិពណ៌នា">
                    <a-input v-model:value="gradeForm.description" placeholder="ឧ. ល្អណាស់, ល្អ, មធ្យម..." />
                </a-form-item>

                <!-- Preview chip -->
                <div class="grade-preview" :style="{ borderColor: gradeColor(gradeForm.grade) }">
                    <span class="gp-letter" :style="{ color: gradeColor(gradeForm.grade) }">
                        {{ gradeForm.grade || '?' }}
                    </span>
                    <div class="gp-info">
                        <div>{{ gradeForm.min_score }} – {{ gradeForm.max_score }}%</div>
                        <div>GPA {{ gradeForm.grade_point }}</div>
                        <a-tag size="small" :color="gradeForm.is_passing ? 'success' : 'error'">
                            {{ gradeForm.is_passing ? 'ជាប់' : 'ធ្លាក់' }}
                        </a-tag>
                    </div>
                </div>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<style scoped>
.font-moul { font-family: 'Moul', serif; }
.w-full    { width: 100%; }

.glass-card {
    backdrop-filter: blur(20px);
    border-radius: 20px;
}
.premium-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter') !important;
    font-family: 'Moul', serif; font-size: 12px;
}

/* Grade visual chips */
.grade-cards {
    display: flex; flex-wrap: wrap; gap: 10px; padding: 12px 0;
}
.grade-chip {
    display: flex; flex-direction: column; align-items: center;
    border: 2px solid; border-radius: 14px; padding: 10px 18px;
    min-width: 80px; cursor: default; transition: transform .2s;
}
.grade-chip:hover { transform: translateY(-3px); }
.grade-letter { font-size: 22px; font-weight: 900; line-height: 1; }
.grade-range  { font-size: 10px; color: #6b7280; margin-top: 2px; }
.grade-gpa    { font-size: 10px; color: #9ca3af; }

/* Grade preview in modal */
.grade-preview {
    display: flex; align-items: center; gap: 16px;
    border: 2px solid; border-radius: 14px; padding: 14px 20px;
    margin-top: 4px; background: #fafafa;
}
.gp-letter { font-size: 40px; font-weight: 900; min-width: 50px; text-align: center; }
.gp-info   { font-size: 13px; color: #4b5563; display: flex; flex-direction: column; gap: 4px; }
</style>

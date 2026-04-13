<script setup>
import { ref, computed } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { router, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
    TrophyOutlined, 
    ThunderboltOutlined,
    HistoryOutlined,
    PlusCircleOutlined,
    EditOutlined,
    DeleteOutlined,
    SwapOutlined,
} from '@ant-design/icons-vue'

import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

const props = defineProps({
    gradeSettings: Array,
    academicYears: Array,
    activities: { type: Array, default: () => [] },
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

// ────────────────────────────── GRADE Modal ──────────────────────────────
const gradeModal  = ref(false)
const gradeIsEdit = ref(false)
const activityDrawer = ref(false)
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

// Grade table columns
const gradeCols = computed(() => [
    { title: t('grade'),       dataIndex: 'grade',       align: 'center', width: 80 },
    { title: t('min_score'),   dataIndex: 'min_score',   align: 'center' },
    { title: t('max_score'), dataIndex: 'max_score',   align: 'center' },
    { title: t('gpa'),          dataIndex: 'grade_point', align: 'center' },
    { title: t('description'),  dataIndex: 'description' },
    { title: t('pass_fail'),  dataIndex: 'is_passing',  align: 'center', width: 110 },
    { title: t('action'),     dataIndex: 'actions',     align: 'center', width: 100 },
])

// ── Activity Log helpers ───────────────────────────────────
const timelineColor = (event) => {
    const map = { created: 'green', updated: 'blue', deleted: 'red' }
    return map[event] ?? 'gray'
}

const eventIcon = (event) => {
    const map = {
        created: PlusCircleOutlined,
        updated: EditOutlined,
        deleted: DeleteOutlined,
    }
    return map[event] ?? SwapOutlined
}

const eventTagClass = (event) => {
    const map = {
        created: 'activity-tag-created',
        updated: 'activity-tag-updated',
        deleted: 'activity-tag-deleted',
    }
    return map[event] ?? 'activity-tag-default'
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('grade_settings')">
        <a-card :bordered="false" class="glass-card">
            <template #title>
                <div class="flex flex-col lg:flex-row justify-between lg:items-center gap-4 w-full">
                    <div>
                        <div class="flex items-center gap-2">
                            <TrophyOutlined class="text-amber-500 text-xl" />
                            <a-typography-title :level="3" class="m-0 font-moul" style="font-size: 1.25rem;">{{ t('grade_settings') }}</a-typography-title>
                        </div>
                        <div class="text-xs text-gray-400 mt-1 whitespace-normal leading-tight">{{ t('grade_settings_subtitle') }}</div>
                    </div>
                    <div class="flex flex-col sm:flex-row flex-wrap gap-3 items-stretch sm:items-center w-full lg:w-auto mt-2 lg:mt-0">
                        <a-select v-model:value="selectedYear" class="w-full sm:w-auto min-w-[150px]" :placeholder="t('select_year')">
                            <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                                {{ y.name }}
                            </a-select-option>
                        </a-select>
                        <a-button :loading="seeding" @click="seedDefaults" type="primary" shape="round" class="w-full sm:w-auto transition-transform hover:-translate-y-0.5 text-white" style="background:linear-gradient(135deg,#f59e0b,#d97706);border:none;box-shadow:0 4px 6px -1px rgba(245,158,11,.3);">
                            <ThunderboltOutlined /> {{ t('auto_seed_grades') }}
                        </a-button>
                        <BtnCreate @click="openCreateGrade" class="w-full sm:w-auto" />
                        <a-button @click="activityDrawer = true">
                            <template #icon><HistoryOutlined /></template>
                            {{ t('activity') }}
                        </a-button>
                    </div>
                </div>
            </template>
                    </a-card>

            <!-- Grade Visual Cards -->
            <div class="grade-cards mb-4" v-if="filteredGrades.length">
                <div v-for="g in filteredGrades" :key="g.id" class="grade-chip"
                     :style="{ borderColor: gradeColor(g.grade), background: gradeColor(g.grade) + '18' }">
                    <span class="grade-letter" :style="{ color: gradeColor(g.grade) }">{{ g.grade }}</span>
                    <span class="grade-range">{{ g.min_score }}–{{ g.max_score }}</span>
                    <span class="grade-gpa">GPA {{ g.grade_point }}</span>
                </div>
            </div>

            <a-empty v-else-if="selectedYear" :description="t('msg_no_grades_auto_seed_hint')" />

            <a-table :data-source="filteredGrades" :columns="gradeCols" row-key="id"
                bordered class="premium-table" :pagination="{ pageSize: 10 }" :scroll="{ x: 'max-content' }">
                <template #bodyCell="{ column, record }">
                    <template v-if="column.dataIndex === 'grade'">
                        <a-tag :color="gradeColor(record.grade)"
                            style="font-weight:800; font-size:15px; padding:2px 12px">
                            {{ record.grade }}
                        </a-tag>
                    </template>
                    <template v-else-if="column.dataIndex === 'is_passing'">
                        <a-tag :color="record.is_passing ? 'success' : 'error'">
                            {{ record.is_passing ? t('passed_check') : t('failed_cross') }}
                        </a-tag>
                    </template>
                    <template v-else-if="column.dataIndex === 'actions'">
                        <a-space>
                            <BtnEdit @click="openEditGrade(record)" />
                            <a-popconfirm :title="t('msg_confirm_delete_grade')" :ok-text="t('delete')" :cancel-text="t('cancel')" ok-type="danger"
                                @confirm="destroyGrade(record.id)">
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>

        <!-- ══════════════ MODAL — Grade Setting ══════════════ -->
        <a-modal v-model:open="gradeModal"
            :title="gradeIsEdit ? t('edit_grade') : t('create_grade')"
            @ok="submitGrade" :ok-text="t('save')" :cancel-text="t('cancel')" centered width="520px">
            <a-form layout="vertical" class="mt-4">
                <a-row :gutter="16">
                    <a-col :xs="24" :sm="8">
                        <a-form-item :label="t('grade_label')">
                            <a-input v-model:value="gradeForm.grade"
                                placeholder="A, B+, B, C..." size="large"
                                style="font-weight:800; font-size:18px; text-align:center" />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="8">
                        <a-form-item :label="t('gpa_label')">
                            <a-input-number v-model:value="gradeForm.grade_point"
                                :min="0" :max="4" :step="0.5" :precision="2"
                                class="w-full" size="large" />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="8">
                        <a-form-item :label="t('is_passing_label')">
                            <a-switch v-model:checked="gradeForm.is_passing"
                                :checked-children="t('passed')" :un-checked-children="t('failed')" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-row :gutter="16">
                    <a-col :xs="24" :sm="12">
                        <a-form-item :label="t('min_score_label')">
                            <a-input-number v-model:value="gradeForm.min_score"
                                :min="0" :max="100" class="w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :xs="24" :sm="12">
                        <a-form-item :label="t('max_score_label')">
                            <a-input-number v-model:value="gradeForm.max_score"
                                :min="0" :max="100" class="w-full" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item :label="t('academic_year_required')">
                    <a-select v-model:value="gradeForm.academic_year_id" class="w-full">
                        <a-select-option v-for="y in academicYears" :key="y.id" :value="y.id">
                            {{ y.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-form-item :label="t('description')">
                    <a-input v-model:value="gradeForm.description" :placeholder="t('ph_grade_description_example')" />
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
                            {{ gradeForm.is_passing ? t('passed') : t('failed') }}
                        </a-tag>
                    </div>
                </div>
            </a-form>
        </a-modal>

        <!-- ACTIVITY LOG DRAWER -->
        <a-drawer
            :title="t('activity_log')"
            placement="right"
            width="min(100vw, 600px)"
            v-model:open="activityDrawer"
        >
            <a-empty v-if="!activities || activities.length === 0" :description="t('no_activity')" />

            <a-timeline v-else>
                <a-timeline-item
                    v-for="act in activities"
                    :key="act.id"
                    :color="timelineColor(act.event)"
                >
                    <template #dot>
                        <component :is="eventIcon(act.event)" style="font-size: 14px;" />
                    </template>

                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <a-tag :class="eventTagClass(act.event)" style="border-radius:4px; margin-bottom:4px; text-transform:capitalize;">
                                {{ act.event || 'action' }}
                            </a-tag>
                            <p style="margin:0; font-size:13px;">{{ act.description }}</p>
                            <p style="margin:2px 0 0; font-size:11px; color:#8c8c8c;">
                                {{ t('by') }} <strong>{{ act.causer_name }}</strong>
                            </p>

                            <!-- Changed properties -->
                            <div v-if="act.properties?.attributes || act.properties?.old" style="margin-top:6px;">
                                <a-descriptions size="small" bordered :column="1" style="font-size:11px;">
                                    <a-descriptions-item
                                        v-for="(val, key) in act.properties?.attributes"
                                        :key="key"
                                        :label="key"
                                    >
                                        <span style="color:#ff4d4f; text-decoration:line-through; margin-right:4px;">
                                            {{ act.properties?.old?.[key] ?? '—' }}
                                        </span>
                                        <span style="color:#52c41a;">{{ val }}</span>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                        </div>
                        <span style="font-size:11px; color:#8c8c8c; white-space:nowrap; margin-left:8px;">{{ act.created_at }}</span>
                    </div>
                </a-timeline-item>
            </a-timeline>
        </a-drawer>
    </AuthenticatedLayout>
</template>

<style scoped>
.glass-card {
    backdrop-filter: blur(20px);
    border-radius: 20px;
}

/* Activity Tags */
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }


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
    display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 16px;
    border: 2px solid; border-radius: 14px; padding: 14px 20px;
    margin-top: 4px; background: #fafafa;
}
.gp-letter { font-size: 40px; font-weight: 900; min-width: 50px; text-align: center; }
.gp-info   { font-size: 13px; color: #4b5563; display: flex; flex-direction: column; gap: 4px; }
</style>

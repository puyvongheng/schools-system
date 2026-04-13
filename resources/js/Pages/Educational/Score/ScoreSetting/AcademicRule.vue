<script setup>
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { router, useForm } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import {
    SafetyOutlined,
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
    rules: Array,
    activities: { type: Array, default: () => [] },
})

// ────────────────────────────── RULE Modal ──────────────────────────────
const ruleModal  = ref(false)
const ruleIsEdit = ref(false)
const activityDrawer = ref(false)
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

// Rule table columns
const ruleCols = computed(() => [
    { title: t('min_passing_score'), dataIndex: 'min_passing_score', align: 'center' },
    { title: t('max_absence_percent'),         dataIndex: 'max_absence_percent', align: 'center' },
    { title: t('action'),                    dataIndex: 'actions', align: 'center', width: 120 },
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
    <AuthenticatedLayout :header-title="t('academic_rules')">
        <a-card :bordered="false" class="glass-card mb-6">
            <template #title>
                <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 w-full">
                    <div>
                        <div class="flex items-center gap-2">
                            <SafetyOutlined class="text-indigo-500 text-xl" />
                            <a-typography-title :level="3" class="m-0 font-moul" style="font-size: 1.25rem;">{{ t('academic_rules') }}</a-typography-title>
                        </div>
                        <div class="text-xs text-gray-400 mt-1 whitespace-normal leading-tight">{{ t('academic_rules_subtitle') }}</div>
                    </div>
                    <div class="flex items-center gap-2 mt-2 sm:mt-0">
                        <BtnCreate @click="openCreateRule" class="w-full sm:w-auto" />
                        <a-button @click="activityDrawer = true">
                            <template #icon><HistoryOutlined /></template>
                            {{ t('activity') }}
                        </a-button>
                    </div>
                </div>
            </template>
        </a-card>

            <a-table :data-source="rules" :columns="ruleCols" row-key="id"
                bordered class="premium-table" :pagination="{ pageSize: 5 }" :scroll="{ x: 'max-content' }">
                <template #bodyCell="{ column, record }">
                    <template v-if="column.dataIndex === 'min_passing_score'">
                        <a-tag color="blue" class="text-base font-bold">{{ record.min_passing_score }}%</a-tag>
                    </template>
                    <template v-else-if="column.dataIndex === 'max_absence_percent'">
                        <a-tag color="orange" class="text-base font-bold">{{ record.max_absence_percent }}%</a-tag>
                    </template>
                    <template v-else-if="column.dataIndex === 'actions'">
                        <a-space>
                            <BtnEdit @click="openEditRule(record)" />

                            <a-popconfirm :title="t('msg_confirm_delete_rule')" :ok-text="t('delete')" :cancel-text="t('cancel')" ok-type="danger"
                                @confirm="destroyRule(record.id)">
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>

        <!-- ══════════════ MODAL — Academic Rule ══════════════ -->
        <a-modal v-model:open="ruleModal"
            :title="ruleIsEdit ? t('edit_academic_rule') : t('create_academic_rule')"
            @ok="submitRule" :ok-text="t('save')" :cancel-text="t('cancel')" centered>
            <a-form layout="vertical" class="mt-4">
                <a-form-item :label="t('min_passing_score_label')">
                    <a-input-number v-model:value="ruleForm.min_passing_score"
                        :min="0" :max="100" class="w-full" size="large"
                        :formatter="v => `${v}%`" :parser="v => v.replace('%','')" />
                </a-form-item>
                <a-form-item :label="t('max_absence_percent_label')">
                    <a-input-number v-model:value="ruleForm.max_absence_percent"
                        :min="0" :max="100" class="w-full" size="large"
                        :formatter="v => `${v}%`" :parser="v => v.replace('%','')" />
                </a-form-item>
                <a-alert type="info" show-icon
                    :message="t('msg_rule_hint', { score: ruleForm.min_passing_score, absence: ruleForm.max_absence_percent })" />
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
</style>

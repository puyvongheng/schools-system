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
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();

const props = defineProps({
    rules: Array,
    activities: { type: Array, default: () => [] },
})

const exportPdfUrl = computed(() => route('educational.scores.settings.academic-rules.pdf'))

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
    ...(hasPermission(['edit_scoressettings', 'delete_scoressettings']) ? [{
        title: t('action'),
        dataIndex: 'actions',
        align: 'center',
        width: 120
    }] : []),
])


</script>

<template>
    <AuthenticatedLayout>
        <a-page-header
            :title="t('academic_rules')"
            class="responsive-header"
            style="padding: 0 0 16px 0"
        >
            <template #extra>
                <a-space wrap>
                    <BtnCreate @click="openCreateRule" v-if="hasPermission('create_scoressettings')" />
                    <PdfExporter :pdfUrl="exportPdfUrl">
                        <template #button-label><span>{{ t('pdf') }}</span></template>
                    </PdfExporter>
                    <BtnActivity @click="activityDrawer = true" v-if="hasPermission('view_activitylog')" />
                </a-space>
            </template>
        </a-page-header>

            <a-table :data-source="rules" :columns="ruleCols" row-key="id"
                bordered class="premium-table" :pagination="{ pageSize: 5 }" :scroll="{ x: 'max-content' }">
                <template #bodyCell="{ column, record }">
                    <template v-if="column.dataIndex === 'min_passing_score'">
                        <a-tag color="blue" class="text-base font-bold">{{ record.min_passing_score }}%</a-tag>
                    </template>
                    <template v-else-if="column.dataIndex === 'max_absence_percent'">
                        <a-tag color="orange" class="text-base font-bold">{{ record.max_absence_percent }}%</a-tag>
                    </template>
                    <template v-if="column.dataIndex === 'actions'">
                        <a-space v-if="hasPermission(['edit_scoressettings', 'delete_scoressettings'])">
                            <BtnEdit v-if="hasPermission('edit_scoressettings')" @click="openEditRule(record)" />

                            <a-popconfirm v-if="hasPermission('delete_scoressettings')" :title="t('msg_confirm_delete_rule')" :ok-text="t('delete')" :cancel-text="t('cancel')" ok-type="danger"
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
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>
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
.glass-card {
    backdrop-filter: blur(20px);
    border-radius: 20px;
}

</style>







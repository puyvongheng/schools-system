<template>
    <AuthenticatedLayout>
        <a-page-header
            :title="t('score_types_settings_title')"
            class="responsive-header"
            style="padding: 0 0 16px 0"
        >
            <template #extra>
                <a-space wrap>
                    <BtnCreate @click="openCreate" />
                    <a-button @click="activityDrawer = true">
                        <template #icon><HistoryOutlined /></template>
                        {{ t('activity') }}
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

                <!-- Data Table -->
                <a-table 
                    :dataSource="score_types" 
                    :columns="columns" 
                    bordered 
                    size="small"
                    rowKey="id"
                    :pagination="{ pageSize: 10 }"
                >
                    <template #headerCell="{ title }">
                        <span class="font-moul text-[11px]">{{ title }}</span>
                    </template>

                    <template #bodyCell="{ column, record }">
                        <template v-if="column.dataIndex === 'min_score'">
                            <a-tag color="warning">{{ record.min_score }}</a-tag>
                        </template>

                        <!-- Action Buttons -->
                        <template v-if="column.dataIndex === 'actions'">
                           <a-space>
                                <BtnEdit @click="openEdit(record)" />

                                <a-popconfirm :title="t('msg_confirm_delete_score_type')" :ok-text="t('ok')" :cancel-text="t('cancel')"
                                    @confirm="destroy(record.id)">
                                 
                                     <BtnDelete />

                                </a-popconfirm>
                            </a-space>
                        </template>
                    </template>
                    <template #summary>
                        <a-table-summary-row class="bg-gray-50">
                            <a-table-summary-cell :index="0" :col-span="2" class="text-right">
                                <span class="font-moul text-[11px]">{{ t('total') }}</span>
                            </a-table-summary-cell>
                            <a-table-summary-cell :index="2" align="center">
                                <a-typography-text strong class="text-blue-600">{{ totalMaxScore }}</a-typography-text>
                            </a-table-summary-cell>
                            <a-table-summary-cell :index="3" align="center">
                                <span class="font-moul text-[11px]">—</span>
                            </a-table-summary-cell>
                            <a-table-summary-cell :index="4" />
                        </a-table-summary-row>
                    </template>
                </a-table>

            <!-- Modal -->
            <a-modal v-model:open="modalOpen" :title="isEdit ? t('edit_score_type') : t('create_score_type')" @ok="submit"
                @cancel="closeModal" centered>
                <a-form layout="vertical" class="mt-4">
                    <a-form-item :label="t('score_type_name_desc')" required>
                        <a-input v-model:value="form.name" :placeholder="t('ph_score_type_example')" />
                    </a-form-item>
                    
                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item :label="t('max_score_desc')" required>
                                <a-input-number v-model:value="form.max_score" class="w-full" :min="0" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item :label="t('min_score') || 'Min Score'" required>
                                <a-input-number v-model:value="form.min_score" class="w-full" :min="0" />
                            </a-form-item>
                        </a-col>
                    </a-row>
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

<script setup>
import { ref, onMounted, computed } from "vue";
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { useForm, router } from "@inertiajs/vue3";
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { 
    PlusOutlined, 
    EditOutlined, 
    DeleteOutlined,
    HistoryOutlined,
    PlusCircleOutlined,
    SwapOutlined,
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

   import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';


const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    score_types: Array,
    schools: Array,
    activities: { type: Array, default: () => [] },
});

onMounted(() => {
})

// Table columns
const columns = computed(() => [
    { title: 'ID', dataIndex: "id", width: 70, align: 'center' },
    { title: t('name'), dataIndex: "name" },
    { title: t('max_score'), dataIndex: "max_score", align: 'center' },
    { title: t('min_score') || 'Min Score', dataIndex: "min_score", align: 'center' },
    { title: t('action'), dataIndex: "actions", align: 'center' },
]);

// Computed Totals
const totalMaxScore = computed(() => {
    return props.score_types.reduce((sum, item) => sum + Number(item.max_score || 0), 0)
})


// Modal states
const modalOpen = ref(false);
const isEdit = ref(false);
const activityDrawer = ref(false);
const editingId = ref(null);

// Form state
const form = useForm({
    name: "",
    max_score: 100,
    min_score: 50,
    school_id: null,
});

function openCreate() {
    isEdit.value = false;
    editingId.value = null;
    form.reset();
    modalOpen.value = true;
}

function openEdit(record) {
    isEdit.value = true;
    editingId.value = record.id;
    form.name = record.name;
    form.max_score = record.max_score;
    form.min_score = record.min_score;
    form.school_id = record.school_id;
    modalOpen.value = true;
}

function closeModal() {
    modalOpen.value = false;
}

function submit() {
    if (isEdit.value) {
        form.put(`/educational/score/score-types/${editingId.value}`, {
            onSuccess: () => modalOpen.value = false,
        });
    } else {
        form.post(`/educational/score/score-types`, {
            onSuccess: () => modalOpen.value = false,
        });
    }
}

function destroy(id) {
    router.delete(`/educational/score/score-types/${id}`);
}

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

<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }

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
</style>


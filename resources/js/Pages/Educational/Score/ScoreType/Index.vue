<template>
    <AuthenticatedLayout>
        <PageHeader
            :title="t('score_types_settings_title')"
        >
            <template #extra>
          
                <BtnCreate @click="openCreate" v-if="hasPermission('create_scoressettings')" />
                      <PdfExporter :pdfUrl="exportPdfUrl">
                    <template #button-label><span>{{ t('pdf') }}</span></template>
                </PdfExporter>
                <BtnActivity @click="activityDrawer = true" v-if="hasPermission('view_activitylog')" />
            </template>
        </PageHeader>

                <!-- Data Table -->
                <a-table 
                    :dataSource="score_types" 
                    :columns="columns" 
                    bordered 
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
                           <a-space v-if="hasPermission(['edit_scoressettings', 'delete_scoressettings'])">
                                <BtnEdit v-if="hasPermission('edit_scoressettings')" @click="openEdit(record)" />

                                <a-popconfirm v-if="hasPermission('delete_scoressettings')" :title="t('msg_confirm_delete_score_type')" :ok-text="t('ok')" :cancel-text="t('cancel')"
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
                    <a-form-item :label="t('score_type_name_desc')" required v-bind="validate('name')">
                        <a-input v-model:value="form.name" :placeholder="t('ph_score_type_example')" />
                    </a-form-item>
                    
                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item :label="t('max_score_desc')" required v-bind="validate('max_score')">
                                <a-input-number v-model:value="form.max_score" class="w-full" :min="0" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item :label="t('min_score') || 'Min Score'" required v-bind="validate('min_score')">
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
                <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
            </a-drawer>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, onMounted, computed } from "vue";
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
import { useForm, router } from "@inertiajs/vue3";
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { 
    PlusOutlined, 
    EditOutlined, 
    DeleteOutlined,
    PlusCircleOutlined,
    SwapOutlined,
} from '@ant-design/icons-vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnView from '@/Pages/components/buttons/BtnView.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();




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
    ...(hasPermission(['edit_scoressettings', 'delete_scoressettings']) ? [{
        title: t('action'),
        dataIndex: "actions",
        align: 'center'
    }] : []),
]);

const totalMaxScore = computed(() => {
    return props.score_types.reduce((sum, item) => sum + Number(item.max_score || 0), 0)
})

const exportPdfUrl = computed(() => {
    return route('educational.score-types.pdf');
});


// Modal states
const modalOpen = ref(false);
const isEdit = ref(false);
const activityDrawer = ref(false);
const editingId = ref(null);

// Form state
const form = useForm({
    name: "",
    max_score: 10,
    min_score: 5,
    school_id: null,
});

function openCreate() {
    isEdit.value = false;
    editingId.value = null;
    form.reset();
    form.max_score = 10;
    form.min_score = 5;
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
    form.clearErrors();
    modalOpen.value = false;
}

const validate = (field) => form.errors[field] ? { validateStatus: 'error', help: form.errors[field] } : {};

const validateBeforeSubmit = () => {
    form.clearErrors();
    const errors = {};
    const requiredMsg = t('msg_required');

    if (!form.name) errors.name = requiredMsg;
    if (form.max_score === null || form.max_score === undefined) errors.max_score = requiredMsg;
    if (form.min_score === null || form.min_score === undefined) errors.min_score = requiredMsg;

    if (form.max_score !== null && form.min_score !== null) {
        if (form.max_score < form.min_score) {
            errors.max_score = t('msg_max_score_greater_than_min') || 'Max score must be greater than min score';
        }
        
        // Check total max score sum
        const otherTotal = props.score_types
            .filter(i => i.id !== editingId.value)
            .reduce((sum, i) => sum + Number(i.max_score || 0), 0);
        
        if ((otherTotal + form.max_score) > 100) {
            errors.max_score = t('total_max_score_exceeded', { total: otherTotal });
        }
    }

    if (Object.keys(errors).length > 0) {
        form.setError(errors);
        return false;
    }
    return true;
};

function submit() {
    if (!validateBeforeSubmit()) return;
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


</script>

<style scoped>
</style>








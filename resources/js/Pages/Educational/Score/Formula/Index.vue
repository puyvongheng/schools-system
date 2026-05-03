<script setup>
import { ref, h } from 'vue';
import { useForm, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    PlusOutlined, 
    EditOutlined, 
    DeleteOutlined, 
    CalculatorOutlined,
    InfoCircleOutlined,
    FunctionOutlined
} from '@ant-design/icons-vue';
import { message, Modal } from 'ant-design-vue';

const props = defineProps({
    formulas: Array
});

const isModalVisible = ref(false);
const editingFormula = ref(null);

const form = useForm({
    name: '',
    formula: '',
    description: ''
});

const showModal = (formula = null) => {
    editingFormula.value = formula;
    if (formula) {
        form.name = formula.name;
        form.formula = formula.formula;
        form.description = formula.description;
    } else {
        form.reset();
    }
    isModalVisible.value = true;
};

const handleOk = () => {
    if (editingFormula.value) {
        form.put(route('educational.scores.formulas.update', editingFormula.value.id), {
            onSuccess: () => {
                isModalVisible.value = false;
                message.success('Formula updated successfully');
            }
        });
    } else {
        form.post(route('educational.scores.formulas.store'), {
            onSuccess: () => {
                isModalVisible.value = false;
                message.success('Formula created successfully');
            }
        });
    }
};

const deleteFormula = (id) => {
    Modal.confirm({
        title: 'Are you sure you want to delete this formula?',
        icon: h(DeleteOutlined, { style: { color: '#ff4d4f' } }),
        content: 'This action cannot be undone and may affect academic calculations.',
        okText: 'Yes, Delete',
        okType: 'danger',
        cancelText: 'Cancel',
        onOk() {
            form.delete(route('educational.scores.formulas.destroy', id), {
                onSuccess: () => message.success('Formula deleted successfully')
            });
        }
    });
};

const columns = [
    { title: 'Formula Name', dataIndex: 'name', key: 'name' },
    { title: 'Expression', dataIndex: 'formula', key: 'formula' },
    { title: 'Description', dataIndex: 'description', key: 'description' },
    { title: 'Actions', key: 'actions', width: 120 }
];
</script>

<template>
    <Head title="Grading Formulas" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    <CalculatorOutlined class="mr-2 text-yellow-500" />
                    Grading Formulas
                </h2>
                <a-button type="primary" @click="showModal()" class="flex items-center rounded-4 bg-yellow-500 border-yellow-500 hover:bg-yellow-600">
                    <PlusOutlined class="mr-1" /> Add New Formula
                </a-button>
            </div>
        </template>

                
                <!-- Introduction Alert -->
                <a-alert
                    message="Formula Configuration Guide"
                    description="Formulas are used to calculate total scores. Use variable names like 'attendance', 'quiz', 'midterm', 'final' as defined in your Score Types. Example: attendance*0.1 + midterm*0.3 + final*0.6"
                    type="info"
                    show-icon
                    class="mb-6 rounded-4 border-yellow-200 bg-yellow-50"
                >
                    <template #icon><InfoCircleOutlined class="text-yellow-500" /></template>
                </a-alert>

                <a-table 
                    :columns="columns" 
                    :data-source="formulas" 
                    :row-key="record => record.id"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'formula'">
                            <a-tag color="blue" class="font-mono px-3 py-1 rounded-4">
                                <FunctionOutlined class="mr-1" /> {{ record.formula }}
                            </a-tag>
                        </template>
                        <template v-else-if="column.key === 'actions'">
                            <div class="flex gap-2">
                                <a-button type="text" @click="showModal(record)" class="text-blue-500 hover:bg-blue-50">
                                    <EditOutlined />
                                </a-button>
                                <a-button type="text" danger @click="deleteFormula(record.id)" class="hover:bg-red-50">
                                    <DeleteOutlined />
                                </a-button>
                            </div>
                        </template>
                    </template>
                </a-table>

        <!-- Create/Edit Modal -->
        <a-modal 
            v-model:open="isModalVisible" 
            :title="editingFormula ? 'Edit Grading Formula' : 'Create Grading Formula'"
            @ok="handleOk"
            ok-text="Save Formula"
            class="premium-modal"
            :confirm-loading="form.processing"
        >
            <a-form layout="vertical" class="mt-4">
                <a-form-item label="Formula Name" required :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                    <a-input v-model:value="form.name" placeholder="e.g. Standard High School Calculation" class="rounded-4" />
                </a-form-item>

                <a-form-item label="Expression (Formula)" required :validate-status="form.errors.formula ? 'error' : ''" :help="form.errors.formula">
                    <a-textarea 
                        v-model:value="form.formula" 
                        placeholder="e.g. quiz*0.2 + midterm*0.3 + final*0.5" 
                        :rows="3"
                        class="rounded-4 font-mono"
                    />
                    <div class="text-gray-400 text-xs mt-1">
                        Use lowercase score type names. Support operators: +, -, *, /, ( )
                    </div>
                </a-form-item>

                <a-form-item label="Description">
                    <a-textarea v-model:value="form.description" placeholder="Explain how this formula works..." :rows="2" class="rounded-4" />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>



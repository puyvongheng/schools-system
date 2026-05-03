<script setup>
import { ref, h } from 'vue';
import { useForm, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    PlusOutlined, 
    EditOutlined, 
    DeleteOutlined, 
    CalendarOutlined,
    ClockCircleOutlined,
    FilterOutlined
} from '@ant-design/icons-vue';
import { message, Modal } from 'ant-design-vue';
import dayjs from 'dayjs';

const props = defineProps({
    periods: Array,
    academicYears: Array
});

const isModalVisible = ref(false);
const editingPeriod = ref(null);

const form = useForm({
    name: '',
    type: 'semester',
    start_date: '',
    end_date: '',
    academic_year_id: null
});

const showModal = (period = null) => {
    editingPeriod.value = period;
    if (period) {
        form.name = period.name;
        form.type = period.type;
        form.start_date = period.start_date;
        form.end_date = period.end_date;
        form.academic_year_id = period.academic_year_id;
    } else {
        form.reset();
    }
    isModalVisible.value = true;
};

const handleOk = () => {
    if (editingPeriod.value) {
        form.put(route('educational.scores.settings.periods.update', editingPeriod.value.id), {
            onSuccess: () => {
                isModalVisible.value = false;
                message.success('Period updated successfully');
            }
        });
    } else {
        form.post(route('educational.scores.settings.periods.store'), {
            onSuccess: () => {
                isModalVisible.value = false;
                message.success('Period created successfully');
            }
        });
    }
};

const deletePeriod = (id) => {
    Modal.confirm({
        title: 'Are you sure you want to delete this period?',
        icon: h(DeleteOutlined, { style: { color: '#ff4d4f' } }),
        content: 'This will affect all scores associated with this period.',
        okText: 'Yes, Delete',
        okType: 'danger',
        cancelText: 'Cancel',
        onOk() {
            form.delete(route('educational.scores.settings.periods.destroy', id), {
                onSuccess: () => message.success('Period deleted successfully')
            });
        }
    });
};

const columns = [
    { title: 'Period Name', dataIndex: 'name', key: 'name' },
    { title: 'Type', dataIndex: 'type', key: 'type' },
    { title: 'Start Date', dataIndex: 'start_date', key: 'start_date' },
    { title: 'End Date', dataIndex: 'end_date', key: 'end_date' },
    { title: 'Academic Year', dataIndex: ['academic_year', 'name'], key: 'academic_year' },
    { title: 'Actions', key: 'actions', width: 120 }
];

const typeColors = {
    monthly: 'blue',
    semester: 'green',
    yearly: 'orange',
    other: 'default'
};
</script>

<template>
    <Head title="Scoring Periods" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    <CalendarOutlined class="mr-2 text-yellow-500" />
                    Scoring Periods
                </h2>
                <a-button type="primary" @click="showModal()" class="flex items-center rounded-4 bg-yellow-500 border-yellow-500 hover:bg-yellow-600">
                    <PlusOutlined class="mr-1" /> Add New Period
                </a-button>
            </div>
        </template>

    <a-table 
                    :columns="columns" 
                    :data-source="periods" 
                    :row-key="record => record.id"
                    class="premium-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'type'">
                            <a-tag :color="typeColors[record.type]" class="capitalize px-3 rounded-4">
                                {{ record.type }}
                            </a-tag>
                        </template>
                        <template v-else-if="column.key === 'start_date' || column.key === 'end_date'">
                            <span class="text-gray-600 font-medium">
                                <ClockCircleOutlined class="mr-1 text-gray-400" />
                                {{ dayjs(record[column.key]).format('DD MMM YYYY') }}
                            </span>
                        </template>
                        <template v-else-if="column.key === 'actions'">
                            <div class="flex gap-2">
                                <a-button type="text" @click="showModal(record)" class="text-blue-500 hover:bg-blue-50">
                                    <EditOutlined />
                                </a-button>
                                <a-button type="text" danger @click="deletePeriod(record.id)" class="hover:bg-red-50">
                                    <DeleteOutlined />
                                </a-button>
                            </div>
                        </template>
                    </template>
                </a-table>

        <!-- Create/Edit Modal -->
        <a-modal 
            v-model:open="isModalVisible" 
            :title="editingPeriod ? 'Edit Period' : 'Create New Period'"
            @ok="handleOk"
            ok-text="Save Period"
            class="premium-modal"
            :confirm-loading="form.processing"
        >
            <a-form layout="vertical" class="mt-4">
                <a-row :gutter="16">
                    <a-col :span="16">
                        <a-form-item label="Period Name" required>
                            <a-input v-model:value="form.name" placeholder="e.g. Semester 1, January, etc." class="rounded-4" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item label="Type" required>
                            <a-select v-model:value="form.type" class="rounded-4 w-full">
                                <a-select-option value="monthly">Monthly</a-select-option>
                                <a-select-option value="semester">Semester</a-select-option>
                                <a-select-option value="yearly">Yearly</a-select-option>
                                <a-select-option value="other">Other</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item label="Academic Year" required>
                    <a-select v-model:value="form.academic_year_id" placeholder="Select Year" class="rounded-4 w-full">
                        <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                            {{ year.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item label="Start Date" required>
                            <a-input type="date" v-model:value="form.start_date" class="rounded-4 w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="End Date" required>
                            <a-input type="date" v-model:value="form.end_date" class="rounded-4 w-full" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

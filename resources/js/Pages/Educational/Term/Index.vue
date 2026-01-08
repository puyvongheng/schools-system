<template>
    <AuthenticatedLayout title="Term Management">
        <div class="container mx-auto py-6">

            <!-- HEADER & ACTIONS -->
            <a-card class="shadow-sm mb-6" :bordered="false">
                <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">
                            <CalendarOutlined /> Term Management
                        </h1>
                        <p class="text-gray-500">Manage academic terms and schedules</p>
                    </div>

                    <div class="flex gap-2 w-full md:w-auto">
                        <!-- Search Bar (Server Side) -->
                        <a-input v-model:value="searchForm.search" placeholder="Search terms..." allow-clear
                            style="width: 250px">
                            <template #prefix>
                                <SearchOutlined />
                            </template>
                        </a-input>

                        <!-- Add Button -->
                        <a-button type="primary" @click="openCreateModal">
                            <template #icon>
                                <PlusOutlined />
                            </template>
                            Add New Term
                        </a-button>
                    </div>
                </div>
            </a-card>

            <!-- DATA TABLE -->
            <a-card :bordered="false" class="shadow-sm">
                <!-- Note: dataSource is now terms.data because of pagination -->
                <a-table :dataSource="terms.data" :columns="columns" :pagination="false" rowKey="id"
                    :loading="isLoading">
                    <template #bodyCell="{ column, record, index }">
                        <!-- Index: Calculate based on page number -->
                        <template v-if="column.key === 'index'">
                            <span class="font-semibold text-gray-500">
                                {{ (terms.current_page - 1) * terms.per_page + index + 1 }}
                            </span>
                        </template>

                        <template v-else-if="column.key === 'semester'">
                            <a-tag color="blue" v-if="record.semester">{{ record.semester.name }}</a-tag>
                            <a-tag color="red" v-else>N/A</a-tag>
                        </template>

                        <template v-else-if="['start_date', 'end_date'].includes(column.key)">
                            <span class="text-gray-600">
                                <CalendarOutlined class="mr-1" /> {{ record[column.key] }}
                            </span>
                        </template>

                        <template v-else-if="column.key === 'actions'">
                            <a-space>
                                <a-button type="primary" ghost size="small" @click="openEditModal(record)">
                                    <template #icon>
                                        <EditOutlined />
                                    </template>
                                </a-button>

                                <a-popconfirm title="Delete this term?" ok-text="Yes" cancel-text="No"
                                    @confirm="deleteTerm(record.id)">
                                    <a-button type="primary" danger size="small">
                                        <template #icon>
                                            <DeleteOutlined />
                                        </template>
                                    </a-button>
                                </a-popconfirm>
                            </a-space>
                        </template>
                    </template>
                </a-table>

                <!-- PAGINATION CONTROLS -->
                <div class="flex justify-end mt-4" v-if="terms.links.length > 3">
                    <a-pagination v-model:current="terms.current_page" :total="terms.total" :pageSize="terms.per_page"
                        show-less-items @change="handlePageChange" />
                </div>
            </a-card>

            <!-- MODAL FORM (Create & Edit) -->
            <a-modal v-model:open="modalVisible" :title="isEditing ? 'Edit Term' : 'Create New Term'" @ok="handleSubmit"
                :confirmLoading="form.processing" okText="Save">
                <a-form layout="vertical">
                    <a-form-item label="Term Name" required v-bind="validate('name')">
                        <a-input v-model:value="form.name" placeholder="e.g. Term 1" />
                    </a-form-item>

                    <a-form-item label="Semester" required v-bind="validate('semester_id')">
                        <a-select v-model:value="form.semester_id" placeholder="Select Semester">
                            <a-select-option v-for="sem in semesters" :key="sem.id" :value="sem.id">
                                {{ sem.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="Start Date" required v-bind="validate('start_date')">
                                <a-date-picker v-model:value="form.start_date" class="w-full"
                                    value-format="YYYY-MM-DD" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="End Date" required v-bind="validate('end_date')">
                                <a-date-picker v-model:value="form.end_date" class="w-full" value-format="YYYY-MM-DD" />
                            </a-form-item>
                        </a-col>
                    </a-row>
                </a-form>
            </a-modal>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, watch } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { message } from 'ant-design-vue';
    import { debounce } from 'lodash'; // Make sure lodash is installed: npm install lodash
    import {
        PlusOutlined, EditOutlined, DeleteOutlined,
        SearchOutlined, CalendarOutlined
    } from '@ant-design/icons-vue';

    // --- Props ---
    const props = defineProps({
        terms: Object, // Changed from Array to Object (Paginator)
        semesters: Array,
        filters: Object
    });

    // --- State ---
    const modalVisible = ref(false);
    const isEditing = ref(false);
    const currentEditId = ref(null);
    const isLoading = ref(false);

    // Search Form
    const searchForm = ref({
        search: props.filters.search || ''
    });

    // Inertia Form
    const form = useForm({
        name: '',
        semester_id: null,
        start_date: null,
        end_date: null,
    });

    // --- Server Side Search Watcher ---
    // This waits 300ms after typing stops, then sends request to backend
    watch(() => searchForm.value.search, debounce((value) => {
        isLoading.value = true;
        router.get(route('terms.index'), { search: value }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        });
    }, 300));

    // --- Pagination Handler ---
    const handlePageChange = (page) => {
        isLoading.value = true;
        router.get(route('terms.index'), {
            page: page,
            search: searchForm.value.search
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        });
    };

    // --- Helper for Validation Status ---
    const validate = (field) => ({
        help: form.errors[field],
        validateStatus: form.errors[field] ? 'error' : ''
    });

    // --- Table Columns ---
    const columns = [
        { title: '#', key: 'index', width: 60, align: 'center' },
        { title: 'Name', dataIndex: 'name', key: 'name' },
        { title: 'Semester', key: 'semester' },
        { title: 'Start Date', dataIndex: 'start_date', key: 'start_date' },
        { title: 'End Date', dataIndex: 'end_date', key: 'end_date' },
        { title: 'Actions', key: 'actions', align: 'right' }
    ];

    // --- Actions ---
    const openCreateModal = () => {
        isEditing.value = false;
        currentEditId.value = null;
        form.reset();
        form.clearErrors();
        modalVisible.value = true;
    };

    const openEditModal = (record) => {
        isEditing.value = true;
        currentEditId.value = record.id;
        form.clearErrors();
        form.name = record.name;
        form.semester_id = record.semester_id;
        form.start_date = record.start_date;
        form.end_date = record.end_date;
        modalVisible.value = true;
    };

    const handleSubmit = () => {
        const options = {
            onSuccess: () => {
                modalVisible.value = false;
                form.reset();
                message.success(isEditing.value ? 'Term updated!' : 'Term created!');
            },
            onError: () => message.error('Please fix errors.')
        };

        if (isEditing.value) {
            form.put(route('terms.update', currentEditId.value), options);
        } else {
            form.post(route('terms.store'), options);
        }
    };

    const deleteTerm = (id) => {
        router.delete(route('terms.destroy', id), {
            onSuccess: () => message.success('Term deleted!'),
            onError: () => message.error('Failed to delete.')
        });
    };
</script>
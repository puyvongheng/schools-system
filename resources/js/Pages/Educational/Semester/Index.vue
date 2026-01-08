<template>
    <AuthenticatedLayout>
        <div class="container mx-auto py-6">

            <!-- HEADER & TOOLBAR -->
            <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Semesters</h1>
                    <p class="text-gray-500 text-sm">Manage academic terms and schedules</p>
                </div>

                <div class="flex items-center gap-2 w-full md:w-auto">
                    <!-- Search Input -->
                    <a-input v-model:value="searchForm.search" placeholder="Search..." allow-clear style="width: 250px">
                        <template #prefix><search-outlined /></template>
                    </a-input>

                    <!-- Add Button -->
                    <BtnCreate @click="openModal()" />
                </div>
            </div>

            <!-- TABLE -->
            <a-card :bordered="false" class="shadow-sm">
                <a-table :dataSource="semesters.data" :columns="columns" :pagination="false" rowKey="id"
                    :loading="isLoading">
                    <!-- Body Customization -->
                    <template #bodyCell="{ column, record }">

                        <!-- Academic Year -->
                        <template v-if="column.key === 'academic_year'">
                            <a-tag color="blue" v-if="record.academic_year">{{ record.academic_year.name }}</a-tag>
                            <span v-else class="text-gray-400">-</span>
                        </template>

                        <!-- Actions -->
                        <template v-else-if="column.key === 'actions'">
                            <div class="flex gap-2">
                                <BtnEdit @click="openModal(record)" />

                                <a-popconfirm title="Delete this semester?" ok-text="Yes" cancel-text="No"
                                    @confirm="deleteSemester(record.id)">
                                    <BtnDelete />
                                </a-popconfirm>
                            </div>
                        </template>

                    </template>
                </a-table>

                <!-- PAGINATION -->
                <div class="flex justify-end mt-4" v-if="semesters.links.length > 3">
                    <a-pagination v-model:current="semesters.current_page" :total="semesters.total"
                        :pageSize="semesters.per_page" show-less-items @change="handlePageChange" />
                </div>
            </a-card>

            <!-- ADD/EDIT MODAL -->
            <a-modal v-model:open="showModal" :title="isEditing ? 'Edit Semester' : 'Add Semester'" @ok="submitForm"
                :confirmLoading="form.processing" ok-text="Save" cancel-text="Cancel">
                <a-form layout="vertical">

                    <a-form-item label="Name" required v-bind="validate('name')">
                        <a-input v-model:value="form.name" placeholder="e.g. Semester 1" />
                    </a-form-item>

                    <a-form-item label="Academic Year" required v-bind="validate('academic_year_id')">
                        <a-select v-model:value="form.academic_year_id" placeholder="Select Academic Year">
                            <a-select-option v-for="year in academicYears" :key="year.id" :value="year.id">
                                {{ year.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="Start Date" v-bind="validate('start_date')">
                                <a-date-picker v-model:value="form.start_date" style="width: 100%"
                                    value-format="YYYY-MM-DD" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="End Date" v-bind="validate('end_date')">
                                <a-date-picker v-model:value="form.end_date" style="width: 100%"
                                    value-format="YYYY-MM-DD" />
                            </a-form-item>
                        </a-col>
                    </a-row>

                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, watch } from "vue";
    import { useForm, router } from "@inertiajs/vue3";
    import { message } from "ant-design-vue";
    import { SearchOutlined } from '@ant-design/icons-vue';
    import { debounce } from 'lodash';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

    // Import Custom Buttons
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    const props = defineProps({
        semesters: Object, // Paginator Object
        academicYears: Array,
        filters: Object
    });

    // State
    const showModal = ref(false);
    const isEditing = ref(false);
    const currentId = ref(null);
    const isLoading = ref(false);

    // Search State
    const searchForm = ref({ search: props.filters?.search || '' });

    // Form Definition
    const form = useForm({
        name: "",
        academic_year_id: null,
        start_date: null,
        end_date: null,
    });

    // Columns Definition
    const columns = [
        { title: 'Name', dataIndex: 'name', key: 'name' },
        { title: 'Academic Year', key: 'academic_year' },
        { title: 'Start Date', dataIndex: 'start_date', key: 'start_date' },
        { title: 'End Date', dataIndex: 'end_date', key: 'end_date' },
        { title: 'Actions', key: 'actions', width: 150, align: 'right' },
    ];

    // --- Watcher for Search (Debounced) ---
    watch(() => searchForm.value.search, debounce((val) => {
        isLoading.value = true;
        router.get(route('semesters.index'), { search: val }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        });
    }, 300));

    // --- Pagination ---
    const handlePageChange = (page) => {
        isLoading.value = true;
        router.get(route('semesters.index'), {
            page: page,
            search: searchForm.value.search
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        });
    };

    // --- Modal Logic ---
    function openModal(record = null) {
        form.clearErrors();

        if (record) {
            // Edit Mode
            isEditing.value = true;
            currentId.value = record.id;
            form.name = record.name;
            form.academic_year_id = record.academic_year_id;
            form.start_date = record.start_date;
            form.end_date = record.end_date;
        } else {
            // Create Mode
            isEditing.value = false;
            currentId.value = null;
            form.reset();
        }
        showModal.value = true;
    }

    // --- Submit Logic ---
    function submitForm() {
        const options = {
            onSuccess: () => {
                message.success(isEditing.value ? "Semester updated successfully" : "Semester created successfully");
                showModal.value = false;
                form.reset();
            },
            onError: () => message.error("Please check the form fields."),
        };

        if (isEditing.value) {
            form.put(route('semesters.update', currentId.value), options);
        } else {
            form.post(route('semesters.store'), options);
        }
    }

    // --- Delete Logic ---
    function deleteSemester(id) {
        router.delete(route('semesters.destroy', id), {
            onSuccess: () => message.success("Semester deleted successfully"),
            onError: () => message.error("Failed to delete semester"),
        });
    }

    // --- Validation Helper ---
    const validate = (field) => ({
        help: form.errors[field],
        validateStatus: form.errors[field] ? 'error' : ''
    });
</script>
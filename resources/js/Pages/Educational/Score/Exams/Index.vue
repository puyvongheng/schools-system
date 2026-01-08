<template>
    <AuthenticatedLayout>
        <div class="p-6">

            <!-- HEADER -->
            <div class="flex flex-col gap-4 mb-4">
                <div class="flex justify-between items-center">
                    <h1 class="text-xl font-bold">Exams Management</h1>
                    <a-button type="primary" @click="openCreate">
                        + Add Exam
                    </a-button>
                </div>

                <!-- FILTERS SECTION -->

                    <!-- Search Input -->
                    <a-input-search v-model:value="filters.search" placeholder="Search by Exam Name..."
                        style="width: 250px" allow-clear />

                    <!-- Major Filter -->
                    <a-select v-model:value="filters.major_id" placeholder="Filter by Major" style="width: 200px"
                        allow-clear show-search option-filter-prop="children">
                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                            {{ m.name }}
                        </a-select-option>
                    </a-select>

                    <!-- School Filter -->
                    <a-select v-model:value="filters.school_id" placeholder="Filter by School" style="width: 200px"
                        allow-clear show-search option-filter-prop="children">
                        <a-select-option v-for="s in schools" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </a-select-option>
                    </a-select>

                    <!-- Reset Button -->
                    <a-button @click="resetFilters" type="dashed">
                        Reset Filters
                    </a-button>
            </div>

            <!-- TABLE -->
            <a-table :dataSource="exams.data" :columns="columns" :pagination="paginationConfig"
                @change="handleTableChange" :loading="isLoading" bordered rowKey="id">
                <template #bodyCell="{ column, record }">

                    <!-- Custom Actions Column -->
                    <template v-if="column.dataIndex === 'actions'">
                        <div class="flex gap-2">
                            <a-button type="link" size="small" @click="openEdit(record)">
                                Edit
                            </a-button>

                            <a-popconfirm title="Are you sure you want to delete this exam?" ok-text="Yes"
                                cancel-text="No" @confirm="destroy(record.id)">
                                <a-button type="link" danger size="small">
                                    Delete
                                </a-button>
                            </a-popconfirm>
                        </div>
                    </template>

                    <!-- Custom Date Format -->
                    <template v-if="column.dataIndex === 'exam_date'">
                        <span v-if="record.exam_date">
                            {{ dayjs(record.exam_date).format('DD-MMM-YYYY') }}
                        </span>
                        <span v-else class="text-gray-400">-</span>
                    </template>

                </template>
            </a-table>

            <!-- MODAL FORM -->
            <a-modal v-model:open="modalOpen" :title="isEdit ? 'Edit Exam' : 'Create Exam'" @ok="submit"
                @cancel="closeModal" okText="Save" :confirmLoading="form.processing">
                <a-form layout="vertical">

                    <a-form-item label="Exam Name" required>
                        <a-input v-model:value="form.name" placeholder="Enter exam name" />
                        <div v-if="form.errors.name" class="text-red-500 text-xs">{{ form.errors.name }}</div>
                    </a-form-item>

                    <div class="grid grid-cols-2 gap-4">
                        <a-form-item label="School">
                            <a-select v-model:value="form.school_id" allowClear placeholder="Select School">
                                <a-select-option v-for="s in schools" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                        <a-form-item label="Term">
                            <a-select v-model:value="form.term_id" allowClear placeholder="Select Term">
                                <a-select-option v-for="t in terms" :key="t.id" :value="t.id">
                                    {{ t.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <a-form-item label="Major">
                            <a-select v-model:value="form.major_id" allowClear placeholder="Select Major">
                                <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                                    {{ m.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>

                        <a-form-item label="Subject">
                            <a-select v-model:value="form.subject_id" allowClear placeholder="Select Subject">
                                <a-select-option v-for="s in subjects" :key="s.id" :value="s.id">
                                    {{ s.name }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>

                    <a-form-item label="Teacher">
                        <a-select v-model:value="form.teacher_id" allowClear placeholder="Select Teacher">
                            <a-select-option v-for="t in teachers" :key="t.id" :value="t.id">
                                {{ t.full_name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item label="Exam Date">
                        <a-date-picker v-model:value="form.exam_date" class="w-full" format="YYYY-MM-DD" />
                    </a-form-item>

                    <div class="grid grid-cols-2 gap-4">
                        <a-form-item label="Start Time">
                            <a-time-picker v-model:value="form.start_time" class="w-full" format="HH:mm" />
                        </a-form-item>

                        <a-form-item label="End Time">
                            <a-time-picker v-model:value="form.end_time" class="w-full" format="HH:mm" />
                        </a-form-item>
                    </div>

                </a-form>
            </a-modal>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, reactive, watch, computed } from "vue";
    import { useForm, router } from "@inertiajs/vue3";
    import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
    import dayjs from "dayjs";
    import debounce from "lodash/debounce";

    // 1. Props Definition
    const props = defineProps({
        exams: Object, // Pagination Object
        majors: Array,
        subjects: Array,
        teachers: Array,
        terms: Array,
        schools: Array,
        filters: Object // Search filters
    });

    // 2. Table Configuration
    const columns = [
        { title: "Name", dataIndex: "name", width: '20%' },
        { title: "Major", dataIndex: ["major", "name"] },
        { title: "Subject", dataIndex: ["subject", "name"] },
        { title: "Teacher", dataIndex: ["teacher", "user_information", "last_name"] },
        { title: "Date", dataIndex: "exam_date" },
        { title: "Actions", dataIndex: "actions", width: '150px' },
    ];

    const isLoading = ref(false);

    const paginationConfig = computed(() => ({
        total: props.exams.total,
        current: props.exams.current_page,
        pageSize: props.exams.per_page,
        showSizeChanger: false,
        showTotal: (total) => `Total ${total} items`,
    }));

    // 3. Filter Logic
    const filters = reactive({
        search: props.filters?.search || '',
        major_id: props.filters?.major_id ? Number(props.filters.major_id) : undefined,
        school_id: props.filters?.school_id ? Number(props.filters.school_id) : undefined,
    });

    // Watch filters and reload data
    watch(
        filters,
        debounce(() => {
            isLoading.value = true;
            router.get('/educational/score/exams', filters, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => isLoading.value = false
            });
        }, 300),
        { deep: true }
    );

    function resetFilters() {
        filters.search = '';
        filters.major_id = undefined;
        filters.school_id = undefined;
    }

    // Handle Pagination clicks
    const handleTableChange = (pagination) => {
        router.get('/educational/score/exams', {
            ...filters,
            page: pagination.current
        }, { preserveState: true, preserveScroll: true });
    };

    // 4. Modal & Form Logic
    const modalOpen = ref(false);
    const isEdit = ref(false);
    const editingId = ref(null);

    const form = useForm({
        name: "",
        school_id: null,
        major_id: null,
        subject_id: null,
        teacher_id: null,
        term_id: null,
        exam_date: null,
        start_time: null,
        end_time: null,
    });

    function openCreate() {
        isEdit.value = false;
        editingId.value = null;
        form.reset();
        form.clearErrors();
        modalOpen.value = true;
    }

    function openEdit(exam) {
        isEdit.value = true;
        editingId.value = exam.id;
        form.clearErrors();

        // Fill form
        form.name = exam.name;
        form.school_id = exam.school_id;
        form.major_id = exam.major_id;
        form.subject_id = exam.subject_id;
        form.teacher_id = exam.teacher_id;
        form.term_id = exam.term_id;

        // Convert string dates to dayjs objects for Ant Design
        form.exam_date = exam.exam_date ? dayjs(exam.exam_date) : null;
        form.start_time = exam.start_time ? dayjs(exam.start_time, 'HH:mm:ss') : null;
        form.end_time = exam.end_time ? dayjs(exam.end_time, 'HH:mm:ss') : null;

        modalOpen.value = true;
    }

    function closeModal() {
        modalOpen.value = false;
        form.reset();
    }

    function submit() {
        // Transform Dayjs back to String for Backend
        const data = {
            ...form.data(),
            exam_date: form.exam_date ? dayjs(form.exam_date).format('YYYY-MM-DD') : null,
            start_time: form.start_time ? dayjs(form.start_time).format('HH:mm:ss') : null,
            end_time: form.end_time ? dayjs(form.end_time).format('HH:mm:ss') : null,
        };

        if (isEdit.value) {
            router.put(`/educational/score/exams/${editingId.value}`, data, {
                onSuccess: () => modalOpen.value = false,
            });
        } else {
            router.post(`/educational/score/exams`, data, {
                onSuccess: () => modalOpen.value = false,
            });
        }
    }

    function destroy(id) {
        router.delete(`/educational/score/exams/${id}`);
    }
</script>
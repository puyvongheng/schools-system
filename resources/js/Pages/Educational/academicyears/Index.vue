<template>
    <AuthenticatedLayout>

        <Head title="Academic Years" />

        <div class="container mx-auto py-6">

            <!-- HEADER & TOOLBAR -->
            <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Academic Years</h1>
                    <p class="text-gray-500 text-sm">Manage school years and sessions</p>
                </div>

                <div class="flex items-center gap-2 w-full md:w-auto">
                    <!-- Search Input -->
                    <a-input v-model:value="searchForm.search" placeholder="Search..." allow-clear style="width: 250px">
                        <template #prefix>
                            <SearchOutlined />
                        </template>
                    </a-input>

                    <!-- Add Button -->
                    <BtnCreate @click="openModal()" />
                </div>
            </div>

            <!-- TABLE -->
            <a-card :bordered="false" class="shadow-sm">
                <a-table :columns="columns" :dataSource="academicYears.data" :pagination="false" rowKey="id"
                    :loading="isLoading">
                    <!-- Body Customization -->
                    <template #bodyCell="{ column, record, index }">

                        <!-- Index -->
                        <template v-if="column.key === 'index'">
                            {{ (academicYears.current_page - 1) * academicYears.per_page + index + 1 }}
                        </template>

                        <!-- Education Level -->
                        <template v-else-if="column.key === 'education_level'">
                            <a-tag color="blue" v-if="record.education_level">{{ record.education_level.name }}</a-tag>
                            <span v-else>-</span>
                        </template>

                        <!-- Actions -->
                        <template v-else-if="column.key === 'actions'">
                            <a-space>
                                <BtnEdit @click="editAcademicYear(record)" />
                                <a-popconfirm title="Delete this academic year?" ok-text="Yes" cancel-text="No"
                                    @confirm="destroy(record.id)">
                                    <BtnDelete />
                                </a-popconfirm>
                            </a-space>
                        </template>

                    </template>
                </a-table>

                <!-- PAGINATION -->
                <div class="flex justify-end mt-4" v-if="academicYears.links.length > 3">
                    <a-pagination v-model:current="academicYears.current_page" :total="academicYears.total"
                        :pageSize="academicYears.per_page" show-less-items @change="handlePageChange" />
                </div>
            </a-card>

            <!-- ADD/EDIT MODAL -->
            <a-modal :title="isEditing ? 'Edit Academic Year' : 'Add Academic Year'" v-model:open="isModalVisible"
                @ok="submitForm" @cancel="closeModal" :confirmLoading="form.processing" okText="Save">
                <a-form layout="vertical">

                    <a-form-item label="Name" required v-bind="validate('name')">
                        <a-input v-model:value="form.name" placeholder="e.g. 2023-2024" />
                    </a-form-item>

                    <!-- ✅ បន្ថែមថ្មី: GENERATION INPUT -->
                    <a-form-item label="Generation" required v-bind="validate('generations')">
                        <a-input v-model:value="form.generations" placeholder="e.g. 16" />
                    </a-form-item>

                    <a-form-item label="Education Level" required v-bind="validate('education_level_id')">
                        <a-select v-model:value="form.education_level_id" placeholder="Select Level">
                            <a-select-option v-for="level in educationLevels" :key="level.id" :value="level.id">
                                {{ level.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="Start Date" required v-bind="validate('start_date')">
                                <a-date-picker v-model:value="form.start_date" style="width: 100%"
                                    value-format="YYYY-MM-DD" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="End Date" required v-bind="validate('end_date')">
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
    // Imports
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { Head, useForm, router } from '@inertiajs/vue3'
    import { ref, watch } from 'vue'
    import { message } from 'ant-design-vue'
    import { SearchOutlined } from '@ant-design/icons-vue'
    import { debounce } from 'lodash'

    // Custom Buttons
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    // Props
    const props = defineProps({
        academicYears: Object, // Paginator Object
        educationLevels: Array,
        filters: Object
    })

    // State
    const isModalVisible = ref(false)
    const isEditing = ref(false)
    const currentId = ref(null)
    const isLoading = ref(false)

    // Search
    const searchForm = ref({ search: props.filters?.search || '' })

    // Main Form (Removed is_active)
    const form = useForm({
        name: '',
        generations: '', // ✅ Init variable

        education_level_id: null,
        start_date: null,
        end_date: null,
    })

    // Columns (Removed Status)
    const columns = [
        { title: '#', key: 'index', width: 60 },
        { title: 'Name', dataIndex: 'name', key: 'name' },
        { title: 'Gen', dataIndex: 'generations', key: 'generations' }, // ✅ Show in Table

        { title: 'Level', key: 'education_level' },
        { title: 'Start Date', dataIndex: 'start_date', key: 'start_date' },
        { title: 'End Date', dataIndex: 'end_date', key: 'end_date' },
        { title: 'Actions', key: 'actions', align: 'right' },
    ]

    // --- Search Watcher ---
    watch(() => searchForm.value.search, debounce((val) => {
        isLoading.value = true
        router.get(route('academic-years.index'), { search: val }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        })
    }, 300))

    // --- Pagination ---
    const handlePageChange = (page) => {
        isLoading.value = true
        router.get(route('academic-years.index'), {
            page: page,
            search: searchForm.value.search
        }, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => isLoading.value = false
        })
    }

    // --- Modal Logic ---
    const openModal = () => {
        isEditing.value = false
        currentId.value = null
        form.reset()
        form.clearErrors()
        isModalVisible.value = true
    }

    const editAcademicYear = (record) => {
        isEditing.value = true
        currentId.value = record.id
        form.clearErrors()
        form.generations = record.generations // ✅ Load data

        form.name = record.name
        form.education_level_id = record.education_level_id
        form.start_date = record.start_date
        form.end_date = record.end_date

        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
        form.reset()
    }

    // --- Submit Logic ---
    const submitForm = () => {
        const options = {
            onSuccess: () => {
                message.success(isEditing.value ? 'Updated successfully' : 'Created successfully')
                closeModal()
            },
            onError: () => message.error('Please fix validation errors')
        }

        if (isEditing.value) {
            form.put(route('academic-years.update', currentId.value), options)
        } else {
            form.post(route('academic-years.store'), options)
        }
    }

    // --- Delete Logic ---
    const destroy = (id) => {
        router.delete(route('academic-years.destroy', id), {
            onSuccess: () => message.success('Deleted successfully'),
            onError: () => message.error('Failed to delete')
        })
    }

    // --- Validation Helper ---
    const validate = (field) => ({
        help: form.errors[field],
        validateStatus: form.errors[field] ? 'error' : ''
    })
</script>
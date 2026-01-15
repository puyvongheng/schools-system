<template>
   <AuthenticatedLayout header-title="Departments">

      <!-- Toolbar -->
        <a-form layout="vertical" class="mb-3">
            <a-select v-model:value="selectedFaculty" placeholder="Filter by Faculty" allow-clear style="width: 220px"
                @change="handleFilter">
                <a-select-option v-for="faculty in faculties" :key="faculty.id" :value="faculty.id">
                    {{ faculty.name }}
                </a-select-option>
            </a-select>

            <BtnCreate @click="openModal" />
       </a-form>
        <!-- Table -->
       <a-table :data-source="departments.data" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <!-- Index -->
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                   {{ (departments.current_page - 1) * departments.per_page + index + 1 }}
                </template>
            </a-table-column>

          <!-- Name (sortable) -->
            <a-table-column title="Name" dataIndex="name" key="name" :sorter="true"
                :sortOrder="filters?.sort_field === 'name' ? filters.sort_order : null" />

            <!-- Faculty (display only) -->
            <a-table-column title="Faculty">
                <template #default="{ record }">
                   {{ record.faculty?.name || '-' }}
                </template>
            </a-table-column>

          <!-- Actions -->
            <a-table-column title="Actions">
                <template #default="{ record }">
                   <a-space>
                       <BtnEdit @click="editDepartment(record)" />
                       <BtnDelete @click="deleteDepartment(record.id)" />
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="departments.links.length > 3">
            <a-pagination v-model:current="departments.current_page" :total="departments.total"
                :pageSize="departments.per_page" show-less-items @change="handlePageChange" />
        </div>
        <!-- Modal -->
        <a-modal :title="form.id ? 'Edit Department' : 'Add Department'" :open="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="loading" okText="Save">
            <a-form layout="vertical">
               <InputField label="Name" v-model="form.name" placeholder="Department name" />
                <SelectField label="Faculty" v-model="form.faculty_id" :data="faculties" placeholder="Select faculty" />
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, reactive } from 'vue'
    import { router } from '@inertiajs/vue3'
    import axios from 'axios'
    import { message, Modal } from 'ant-design-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import InputField from '@/Pages/components/form/InputField.vue'
    import SelectField from '@/Pages/components/form/SelectField.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        departments: Object, // paginator
        faculties: Array,
        filters: Object,
    })

    // Filter state
    const selectedFaculty = ref(props.filters?.faculty_id || null)

    // Modal & form
    const isModalVisible = ref(false)
    const loading = ref(false)
    const errors = reactive({})

    const form = reactive({
        id: null,
        name: '',
        faculty_id: null,
    })

    // -------------------- Table handlers --------------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('departments.index'),
            {
                faculty_id: selectedFaculty.value,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        )
    }

    const handleFilter = () => {
        router.get(
            route('departments.index'),
            {
                faculty_id: selectedFaculty.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('departments.index'),
            {
                page,
                faculty_id: selectedFaculty.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        )
    }

    // -------------------- Modal logic --------------------

    function openModal() {
        resetForm()
        isModalVisible.value = true
    }

    function editDepartment(record) {
        form.id = record.id
        form.name = record.name
        form.faculty_id = record.faculty_id
        isModalVisible.value = true
    }

    function closeModal() {
        resetForm()
        isModalVisible.value = false
    }

    function resetForm() {
        form.id = null
        form.name = ''
        form.faculty_id = null
        Object.keys(errors).forEach(k => (errors[k] = ''))
    }

    // -------------------- CRUD --------------------

    async function submitForm() {
        loading.value = true
        const payload = { name: form.name, faculty_id: form.faculty_id }

        try {
            if (form.id) {
                await axios.put(`/departments/${form.id}`, payload)
                message.success('Department updated successfully')
            } else {
                await axios.post('/departments', payload)
                message.success('Department created successfully')
            }
            closeModal()
            router.reload({ preserveScroll: true })
        } catch (err) {
            handleError(err)
        } finally {
            loading.value = false
        }
    }

    function deleteDepartment(id) {
        Modal.confirm({
            title: 'Are you sure you want to delete this department?',
            okType: 'danger',
            onOk: async () => {
                await axios.delete(`/departments/${id}`)
                message.success('Department deleted successfully')
                router.reload({ preserveScroll: true })
            },
        })
    }

    // -------------------- Error handling --------------------

    function handleError(err) {
        if (err.response?.data?.errors) {
            Object.assign(errors, err.response.data.errors)
            const first = Object.values(err.response.data.errors)[0][0]
            message.error(first)
        } else {
            message.error('Something went wrong')
        }
    }
</script>


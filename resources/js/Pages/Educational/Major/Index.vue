<template>
    <AuthenticatedLayout header-title="Majors">

      <!-- Toolbar -->
        <a-form layout="vertical" class="mb-3">


         <a-select v-model:value="selectedDepartment" placeholder="Filter by Department" allow-clear
                style="width: 220px" @change="handleFilter">
                <a-select-option v-for="dep in departments" :key="dep.id" :value="dep.id">
                    {{ dep.name }}
                </a-select-option>
            </a-select>
            <BtnCreate @click="openModal" />
       </a-form>

      <!-- Table -->
       <a-table :data-source="majors.data" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <!-- Index -->
            <a-table-column title="#" key="index">
               <template #default="{ index }">
                    {{ (majors.current_page - 1) * majors.per_page + index + 1 }}
                </template>
            </a-table-column>
            <!-- Name -->
            <a-table-column title="Name" dataIndex="name" key="name" :sorter="true"
                :sortOrder="filters?.sort_field === 'name' ? filters.sort_order : null">
                <template #default="{ record }">

                    {{ record.name }}
                    <br>
                    <a-tag color="pink"> {{ record.code }}
                    </a-tag>
                </template>

            </a-table-column>

          <!-- Department -->
            <a-table-column title="Department">
                <template #default="{ record }">
                    {{ record.department?.name || '-' }}

                </template>
            </a-table-column>
           <!-- Duration -->

          <!-- Actions -->
            <a-table-column title="Actions">
                <template #default="{ record }">
                    <a-space>
                       <BtnEdit @click="editMajor(record)" />
                        <BtnDelete @click="destroy(record.id)" />
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="majors.links.length > 3">
            <a-pagination v-model:current="majors.current_page" :total="majors.total" :pageSize="majors.per_page"
                show-less-items @change="handlePageChange" />
        </div>

        <!-- Modal -->
        <a-modal :title="form.id ? 'Edit Major' : 'Add Major'" :open="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="loading" okText="Save">
            <a-form layout="vertical">
               <a-form-item label="Name" required>
                    <a-input v-model:value="form.name" placeholder="Enter major name" />
                </a-form-item>

              <a-form-item label="Department" required>
                    <a-select v-model:value="form.department_id" placeholder="Select department">
                        <a-select-option v-for="dep in departments" :key="dep.id" :value="dep.id">
                            {{ dep.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
           </a-form>
        </a-modal>


    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, reactive } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { Inertia } from '@inertiajs/inertia'
    import { Modal, message } from 'ant-design-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        majors: Object,       // paginator
        departments: Array,
        filters: Object,
    })

    // Filter state
    const selectedDepartment = ref(props.filters?.department_id || null)

    // Modal state
    const isModalVisible = ref(false)
    const loading = ref(false)

    const form = reactive({
        id: null,
        name: '',
        department_id: null,
    })

    // -------------------- Table handlers --------------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('majors.index'),
            {
                department_id: selectedDepartment.value,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handleFilter = () => {
        router.get(
            route('majors.index'),
            {
                department_id: selectedDepartment.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('majors.index'),
            {
                page,
                department_id: selectedDepartment.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    // -------------------- Modal logic --------------------

    function openModal() {
        resetForm()
        isModalVisible.value = true
    }

    function editMajor(record) {
        form.id = record.id
        form.name = record.name
        form.department_id = record.department_id
        isModalVisible.value = true
    }

    function closeModal() {
        resetForm()
        isModalVisible.value = false
    }

    function resetForm() {
        form.id = null
        form.name = ''
        form.department_id = null
    }

    // -------------------- CRUD --------------------

    function submitForm() {
        loading.value = true
        const payload = {
            name: form.name,
            department_id: form.department_id,
        }

        if (form.id) {
            Inertia.put(`/majors/${form.id}`, payload, {
                onSuccess: () => {
                    message.success('Major updated successfully')
                    closeModal()
                    router.reload({ preserveScroll: true })
                },
                onFinish: () => (loading.value = false),
            })
        } else {
            Inertia.post('/majors', payload, {
                onSuccess: () => {
                    message.success('Major created successfully')
                    closeModal()
                    router.reload({ preserveScroll: true })
                },
                onFinish: () => (loading.value = false),
            })
        }
    }

    function destroy(id) {
        Modal.confirm({
            title: 'Are you sure you want to delete this major?',
            okType: 'danger',
            onOk() {
                Inertia.delete(`/majors/${id}`, {
                    onSuccess: () => {
                        message.success('Deleted successfully')
                        router.reload({ preserveScroll: true })
                    },
                })
            },
        })
    }
</script>

<template>
    <AuthenticatedLayout header-title="Majors">
 


            <a-card class="filter-bar mb-4">
                <BtnCreate @click="openModal" />
            </a-card>

            <!-- Table -->
            <a-table :data-source="majors" row-key="id">
                <a-table-column title="#" key="index">
                    <template #default="{ index }">{{ index + 1 }}</template>
                </a-table-column>

                <a-table-column title="Name" dataIndex="name" key="name" />
                <a-table-column title="Department" key="department">
                    <template #default="{ record }">{{ record.department?.name }}</template>
                </a-table-column>
                <a-table-column title="Duration (Years)" dataIndex="duration_years" key="duration_years" />

                <a-table-column title="Actions" key="actions">
                    <template #default="{ record }">
                        <a-space>

                            <BtnEdit @click="editMajor(record)" />
                            <BtnDelete @click="destroy(record.id)" />
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

            <!-- Add/Edit Modal -->
            <a-modal :title="form.id ? 'Edit Major' : 'Add Major'" :visible="isModalVisible" @ok="submitForm"
                @cancel="closeModal" :confirmLoading="loading" okText="Save">
                <a-form layout="vertical">
                    <a-form-item label="Name" required :validate-status="errors.name ? 'error' : ''"
                        :help="errors.name">
                        <a-input v-model:value="form.name" placeholder="Enter major name" />
                    </a-form-item>

                    <a-form-item label="Department" required :validate-status="errors.department_id ? 'error' : ''"
                        :help="errors.department_id">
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


    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';


    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { reactive, ref } from 'vue'
    import { Inertia } from '@inertiajs/inertia'
    import { Modal, message } from 'ant-design-vue'

    const props = defineProps({
        majors: Array,
        departments: {
            type: Array,
            default: () => []
        }
    })

    const isModalVisible = ref(false)
    const loading = ref(false)
    const errors = reactive({})

    const form = reactive({
        id: null,
        name: '',
        department_id: null,
    })

    // Open modal
    const openModal = () => {
        resetForm()
        isModalVisible.value = true
    }

    // Edit major
    const editMajor = (record) => {
        form.id = record.id
        form.name = record.name
        form.department_id = record.department_id
        isModalVisible.value = true
    }

    // Close modal
    const closeModal = () => {
        isModalVisible.value = false
        resetForm()
    }

    const resetForm = () => {
        form.id = null
        form.name = ''
        form.department_id = null
        Object.keys(errors).forEach(k => errors[k] = '')
    }

    // Submit form
    const submitForm = () => {
        loading.value = true
        const payload = {
            name: form.name,
            department_id: form.department_id,
        }

        if (form.id) {
            Inertia.put(`/majors/${form.id}`, payload, {
                onSuccess: () => { message.success('Major updated'); closeModal() },
                onError: (err) => { Object.assign(errors, err); message.error('Update failed') },
                onFinish: () => { loading.value = false }
            })
        } else {
            Inertia.post('/majors', payload, {
                onSuccess: () => { message.success('Major added'); closeModal() },
                onError: (err) => { Object.assign(errors, err); message.error('Add failed') },
                onFinish: () => { loading.value = false }
            })
        }
    }

    // Delete major
    const destroy = (id) => {
        Modal.confirm({
            title: 'Are you sure you want to delete this major?',
            onOk() {
                Inertia.delete(`/majors/${id}`, {
                    onSuccess: () => message.success('Deleted successfully'),
                    onError: () => message.error('Delete failed')
                })
            }
        })
    }
</script>

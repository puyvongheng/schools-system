<template>
    <AuthenticatedLayout header-title="Departments">
        <!-- Header -->


        <a-card class="filter-bar mb-4">
            <BtnCreate @click="openModal" />

        </a-card>


        <!-- Table -->
        <a-table :data-source="departments" row-key="id" bordered>
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ index + 1 }}
                </template>
            </a-table-column>

            <a-table-column title="Name" dataIndex="name" key="name" />
            <a-table-column title="Faculty" key="faculty">
                <template #default="{ record }">
                    {{ record.faculty?.name }}
                </template>
            </a-table-column>

            <a-table-column title="Actions" key="actions">
                <template #default="{ record }">
                    <a-space>

                        <BtnEdit @click="editDepartment(record)" />


                        <BtnDelete @click="deleteDepartment(record.id)" />

                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- Modal -->
        <a-modal :title="form.id ? 'Edit Department' : 'Add Department'" :open="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="loading" okText="Save">
            <a-form layout="vertical">
                <InputField label="Name" v-model="form.name" placeholder="PUYVONG" />
                <SelectField label="Faculty" v-model="form.faculty_id" :data="faculties" placeholder="Select faculty" />
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>

   
    import InputField from '@/Pages/components/form/InputField.vue'
    import SelectField from '@/Pages/components/form/SelectField.vue'


    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';


    import { ref, reactive } from 'vue'
    import axios from 'axios'
    import { message, Modal } from 'ant-design-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    const props = defineProps({
        departments: Array,
        faculties: Array,
    })

    // reactive state
    const departments = ref([...props.departments])
    const faculties = ref([...props.faculties])
    const isModalVisible = ref(false)
    const loading = ref(false)
    const errors = reactive({})

    const form = reactive({
        id: null,
        name: '',
        faculty_id: null,
    })

    // 🟢 Open Add Modal
    function openModal() {
        resetForm()
        isModalVisible.value = true
    }

    // 🟢 Edit Modal
    function editDepartment(record) {
        form.id = record.id
        form.name = record.name
        form.faculty_id = record.faculty_id
        isModalVisible.value = true
    }

    // 🟢 Close Modal
    function closeModal() {
        resetForm()
        isModalVisible.value = false
    }

    function resetForm() {
        form.id = null
        form.name = ''
        form.faculty_id = null
        Object.keys(errors).forEach((key) => (errors[key] = ''))
    }

    // 🟢 Submit (Create or Update)
    async function submitForm() {
        loading.value = true
        const payload = { name: form.name, faculty_id: form.faculty_id }

        try {
            if (form.id) {
                // Update existing
                const res = await axios.put(`/departments/${form.id}`, payload)
                message.success(res.data.message)
                updateDepartmentInList(res.data.data)
            } else {
                const res = await axios.post('/departments', payload)
                departments.value.push(res.data.data)
                message.success(res.data.message)

            }
            closeModal()
        } catch (err) {
            handleError(err)
        } finally {
            loading.value = false
        }
    }

    // 🟢 Delete
    function deleteDepartment(id) {
        Modal.confirm({
            title: 'Are you sure you want to delete this department?',
            onOk: async () => {
                try {
                    await axios.delete(`/departments/${id}`)
                    departments.value = departments.value.filter((d) => d.id !== id)
                    message.success('Department deleted successfully')
                } catch {
                    message.error('Failed to delete department')
                }
            },
        })
    }


    // 🟢 Update in List after editing
    function updateDepartmentInList(updated) {
        const idx = departments.value.findIndex((d) => d.id === updated.id)
        if (idx !== -1) departments.value[idx] = { ...departments.value[idx], ...updated }
    }

    // 🧠 Handle Validation Errors
    function handleError(err) {
        if (err.response?.data?.errors) {
            Object.assign(errors, err.response.data.errors)
            const firstError = Object.values(err.response.data.errors)[0][0]
            message.error(firstError)
        } else if (err.response?.data?.error) {
            message.error(err.response.data.error)
        } else {
            message.error('Something went wrong!')
        }
    }
</script>

<style scoped>
    .container {
        max-width: 900px;
    }
</style>

<template>
    <AuthenticatedLayout header-title="Faculties">

           
    <a-card class="filter-bar mb-4">
        <BtnCreate @click="openModal" />
    </a-card>
            <!-- Table -->
            <a-table :dataSource="faculties" rowKey="id">
                <a-table-column title="#" key="index">
                    <template #default="{ index }">{{ index + 1 }}</template>
                </a-table-column>
                <a-table-column title="Name" dataIndex="name" key="name" />

                <a-table-column title="Actions" key="actions">
                    <template #default="{ record }">
                        <a-space>

                            <BtnEdit @click="editFaculty(record)" />
                            <BtnDelete @click="destroy(record.id)" />
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

            <!-- Add/Edit Modal -->
            <a-modal :title="form.id ? 'Edit Faculty' : 'Add Faculty'" :visible="isModalVisible" @ok="submitForm"
                @cancel="closeModal" :confirmLoading="loading" okText="Save">
                <a-form layout="vertical">
                    <a-form-item label="Name" required :validate-status="errors.name ? 'error' : ''"
                        :help="errors.name">
                        <a-input v-model:value="form.name" placeholder="Enter faculty name" />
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

    
    import { reactive, ref } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { router, usePage } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'

    const props = defineProps({
        faculties: Array,
    })

    const page = usePage()

    const faculties = ref([...props.faculties])

    const isModalVisible = ref(false)
    const loading = ref(false)
    const errors = reactive({})

    const form = reactive({
        id: null,
        name: '',
    })

    const openModal = () => {
        resetForm()
        isModalVisible.value = true
    }

    const editFaculty = (record) => {
        form.id = record.id
        form.name = record.name
        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
        resetForm()
    }

    const resetForm = () => {
        form.id = null
        form.name = ''
        Object.keys(errors).forEach(k => (errors[k] = ''))
    }



    const submitForm = () => {
        loading.value = true
        const payload = {
            name: form.name,
        }

        if (form.id) {
            router.put(`/faculties/${form.id}`, payload, {
                onSuccess: (page) => {
                    const updated = page.props.faculties.find(f => f.id === form.id)
                    const index = faculties.value.findIndex(f => f.id === form.id)
                    if (index !== -1) faculties.value[index] = updated
                    message.success('Faculty updated successfully')
                    closeModal()
                },
                onError: (err) => Object.assign(errors, err),
                onFinish: () => (loading.value = false)
            })
        } else {
            router.post('/faculties', payload, {
                onSuccess: (page) => {
                    const newFaculty = page.props.faculties.slice(-1)[0]
                    faculties.value.push(newFaculty)
                    message.success('Faculty added successfully')
                    closeModal()
                },
                onError: (err) => Object.assign(errors, err),
                onFinish: () => (loading.value = false)
            })
        }
    }

    const destroy = (id) => {
        Modal.confirm({
            title: 'Are you sure you want to delete this faculty?',
            onOk() {
                router.delete(`/faculties/${id}`, {
                    onSuccess: (page) => {
                        faculties.value = faculties.value.filter(f => f.id !== id)
                        message.success('Faculty deleted successfully')
                    }
                })
            }
        })
    }
</script>

<style scoped>
    .container {
        max-width: 1200px;
    }
</style>

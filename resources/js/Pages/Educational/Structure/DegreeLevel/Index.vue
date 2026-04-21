<template>
    <AuthenticatedLayout header-title="Degree Levels">
        <PageHeader>
            <template #title>
                Degree Levels
            </template>
            <template #subTitle>
                All Academic Degree Levels
            </template>

            <template #breadcrumb>
                <a-breadcrumb>
                    <a-breadcrumb-item>
                        <Link :href="route('faculties.index')">Faculties</Link>
                    </a-breadcrumb-item>
                    <a-breadcrumb-item>Degree Levels</a-breadcrumb-item>
                </a-breadcrumb>
            </template>

            <template #extra>
                <BtnCreate @click="openModal" v-if="hasPermission('create_structure')" />
            </template>
        </PageHeader>

        <!-- Table -->
        <a-table :dataSource="levels" rowKey="id" bordered>
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ index + 1 }}
                </template>
            </a-table-column>

            <a-table-column title="Name" dataIndex="name" key="name" />

            <a-table-column title="Duration (Years)" key="duration_years">
                <template #default="{ record }">
                    {{ record.duration_years ?? '-' }}
                </template>
            </a-table-column>

            <a-table-column title="Actions" key="actions" width="140" v-if="hasPermission(['edit_structure', 'delete_structure'])">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="editLevel(record)" v-if="hasPermission('edit_structure')" />
                        <BtnDelete @click="destroy(record.id)" v-if="hasPermission('delete_structure')" />
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- Add / Edit Modal -->
        <a-modal v-model:open="isModalVisible" :title="form.id ? 'Edit Degree Level' : 'Add Degree Level'" @ok="submitForm"
            :confirmLoading="form.processing" okText="Save">
            <a-form layout="vertical">
                <a-form-item label="Name" required :validate-status="form.errors.name ? 'error' : ''" :help="form.errors.name">
                    <a-input v-model:value="form.name" placeholder="Enter degree level name" />
                </a-form-item>

                <a-form-item label="Duration (Years)" :validate-status="form.errors.duration_years ? 'error' : ''"
                    :help="form.errors.duration_years">
                    <a-input-number v-model:value="form.duration_years" :min="1" :max="10" class="w-full" />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref } from 'vue'
    import { router, useForm, Link } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'
    import { usePermission } from '@/Pages/Permissions/usePermission'

    const { hasPermission } = usePermission()

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'

    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        levels: Array,
    })

    const isModalVisible = ref(false)

    const form = useForm({
        id: null,
        name: '',
        duration_years: null,
    })

    const openModal = () => {
        form.reset()
        form.clearErrors()
        isModalVisible.value = true
    }

    const editLevel = (record) => {
        form.clearErrors()
        form.id = record.id
        form.name = record.name
        form.duration_years = record.duration_years
        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
        form.reset()
    }

    const submitForm = () => {
        if (form.id) {
            form.put(`/degree-levels/${form.id}`, {
                onSuccess: () => {
                    message.success('Degree Level updated successfully')
                    closeModal()
                },
                onError: (err) => {
                    console.error('Update Error:', err)
                    message.error('Failed to update degree level')
                }
            })
        } else {
            form.post('/degree-levels', {
                onSuccess: () => {
                    message.success('Degree Level added successfully')
                    closeModal()
                },
                onError: (err) => {
                    console.error('Create Error:', err)
                    message.error('Failed to create degree level')
                }
            })
        }
    }

    const destroy = (id) => {
        Modal.confirm({
            title: 'Are you sure you want to delete this degree level?',
            okType: 'danger',
            onOk() {
                router.delete(`/degree-levels/${id}`, {
                    onSuccess: () => {
                        message.success('Degree Level deleted successfully')
                    },
                    onError: (err) => {
                        console.error('Delete Error:', err)
                        message.error('Failed to delete degree level')
                    }
                })
            }
        })
    }
</script>

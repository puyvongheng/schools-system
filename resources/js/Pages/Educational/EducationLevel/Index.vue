<template>
    <AuthenticatedLayout>

        <Head title="Education Levels" />

        <div class="container mx-auto py-6">
            <div class="flex justify-between items-center mb-4">
                <h1 class="text-2xl font-bold">Education Levels</h1>
                <BtnCreate @click="openModal"/>
            </div>

            <a-table :dataSource="educationLevels" rowKey="id">
                <!-- Index -->
                <a-table-column title="#" key="index">
                    <template #default="{ index }">{{ index + 1 }}</template>
                </a-table-column>

                <!-- Name -->
                <a-table-column title="Name" dataIndex="name" key="name" />

                <!-- Code -->
                <a-table-column title="Code" dataIndex="code" key="code" />

                <!-- Description -->
                <a-table-column title="Description" dataIndex="description" key="description" />

                <!-- Actions -->
                <a-table-column title="Actions" key="actions">
                    <template #default="{ record }">
                        <a-space>
                      
                            <BtnEdit @click="editLevel(record)"/>
                            <BtnDelete @click="destroy(record.id)"/>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>

            <!-- Add/Edit Modal -->
            <a-modal :title="form.id ? 'Edit Education Level' : 'Add Education Level'" :visible="isModalVisible"
                @ok="submitForm" @cancel="closeModal" :confirmLoading="loading" okText="Save">
                <a-form layout="vertical">
                    <a-form-item label="Name" required :validate-status="errors.name ? 'error' : ''"
                        :help="errors.name">
                        <a-input v-model:value="form.name" placeholder="Enter level name" />
                    </a-form-item>

                    <a-form-item label="Code" :validate-status="errors.code ? 'error' : ''" :help="errors.code">
                        <a-input v-model:value="form.code" placeholder="Enter code" />
                    </a-form-item>

                    <a-form-item label="Description" :validate-status="errors.description ? 'error' : ''"
                        :help="errors.description">
                        <a-textarea v-model:value="form.description" rows="3" placeholder="Enter description" />
                    </a-form-item>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';




    import { reactive, ref, watch } from 'vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { Head } from '@inertiajs/vue3'
    import { router, usePage } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'

    const props = defineProps({ educationLevels: Array })
    const page = usePage()

    const isModalVisible = ref(false)
    const loading = ref(false)
    const errors = reactive({})

    const form = reactive({
        id: null,
        name: '',
        code: '',
        description: ''
    })

    // Watch flash messages from Inertia
    watch(
        () => page.props.flash?.success,
        (val) => {
            if (val) message.success(val)
        }
    )

    // Open modal
    const openModal = () => {
        resetForm()
        isModalVisible.value = true
    }

    // Edit existing record
    const editLevel = (record) => {
        form.id = record.id
        form.name = record.name
        form.code = record.code
        form.description = record.description
        isModalVisible.value = true
    }

    // Close modal
    const closeModal = () => {
        isModalVisible.value = false
        resetForm()
    }

    // Reset form
    const resetForm = () => {
        form.id = null
        form.name = ''
        form.code = ''
        form.description = ''
        Object.keys(errors).forEach((k) => (errors[k] = ''))
    }

    // Submit form (create or update)
    const submitForm = () => {
        loading.value = true
        const payload = {
            name: form.name,
            code: form.code,
            description: form.description
        }

        if (form.id) {
            router.put(`/education-levels/${form.id}`, payload, {
                onFinish: () => (loading.value = false)
            })
        } else {
            router.post('/education-levels', payload, {
                onFinish: () => (loading.value = false)
            })
        }
        closeModal()
    }

    // Delete record
    const destroy = (id) => {
        Modal.confirm({
            title: 'Are you sure you want to delete this education level?',
            onOk() {
                router.delete(`/education-levels/${id}`)
            }
        })
    }
</script>

<style scoped>
    .container {
        max-width: 1200px;
    }
</style>

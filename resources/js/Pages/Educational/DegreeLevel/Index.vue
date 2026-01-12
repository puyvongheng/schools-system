<template>
    <AuthenticatedLayout header-title="Degree Levels">

        <!-- Top Bar -->
        <a-card class="filter-bar mb-4">
            <BtnCreate @click="openModal" />
        </a-card>

        <!-- Table -->
        <a-table :dataSource="levels" rowKey="id">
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

            <a-table-column title="Actions" key="actions">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="editLevel(record)" />
                        <BtnDelete @click="destroy(record.id)" />
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- Add / Edit Modal -->
        <a-modal :title="form.id ? 'Edit Degree Level' : 'Add Degree Level'" :visible="isModalVisible" @ok="submitForm"
            @cancel="closeModal" :confirmLoading="loading" okText="Save">
            <a-form layout="vertical">
                <a-form-item label="Name" required :validate-status="errors.name ? 'error' : ''" :help="errors.name">
                    <a-input v-model:value="form.name" placeholder="Enter degree level name" />
                </a-form-item>

                <a-form-item label="Duration (Years)" :validate-status="errors.duration_years ? 'error' : ''"
                    :help="errors.duration_years">
                    <a-input-number v-model:value="form.duration_years" :min="1" :max="10" class="w-full" />
                </a-form-item>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, reactive } from 'vue'
    import { router, usePage } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        levels: Array,
    })

    const page = usePage()

    const levels = ref([...props.levels])

    const isModalVisible = ref(false)
    const loading = ref(false)
    const errors = reactive({})

    const form = reactive({
        id: null,
        name: '',
        duration_years: null,
    })

    const openModal = () => {
        resetForm()
        isModalVisible.value = true
    }

    const editLevel = (record) => {
        form.id = record.id
        form.name = record.name
        form.duration_years = record.duration_years
        isModalVisible.value = true
    }

    const closeModal = () => {
        isModalVisible.value = false
        resetForm()
    }

    const resetForm = () => {
        form.id = null
        form.name = ''
        form.duration_years = null
        Object.keys(errors).forEach(k => (errors[k] = ''))
    }

    const submitForm = () => {
        loading.value = true

        const payload = {
            name: form.name,
            duration_years: form.duration_years,
        }

        if (form.id) {
            router.put(`/degree-levels/${form.id}`, payload, {
                onSuccess: (page) => {
                    const updated = page.props.levels.find(l => l.id === form.id)
                    const index = levels.value.findIndex(l => l.id === form.id)
                    if (index !== -1) levels.value[index] = updated
                    message.success('Degree Level updated successfully')
                    closeModal()
                },
                onError: (err) => Object.assign(errors, err),
                onFinish: () => (loading.value = false),
            })
        } else {
            router.post('/degree-levels', payload, {
                onSuccess: (page) => {
                    const newLevel = page.props.levels.slice(-1)[0]
                    levels.value.push(newLevel)
                    message.success('Degree Level added successfully')
                    closeModal()
                },
                onError: (err) => Object.assign(errors, err),
                onFinish: () => (loading.value = false),
            })
        }
    }

    const destroy = (id) => {
        Modal.confirm({
            title: 'Are you sure you want to delete this degree level?',
            onOk() {
                router.delete(`/degree-levels/${id}`, {
                    onSuccess: () => {
                        levels.value = levels.value.filter(l => l.id !== id)
                        message.success('Degree Level deleted successfully')
                    }
                })
            }
        })
    }
</script>

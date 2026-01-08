<template>
    <AuthenticatedLayout header-title="Major & Degree Levels">
        <!-- Header -->
        <a-card class="mb-4">
            <BtnCreate @click="openModal" />
        </a-card>

        <!-- Table -->
        <a-table :data-source="data" row-key="id" bordered :pagination="{ pageSize: 10 }">
            <a-table-column title="#" width="60">
                <template #default="{ index }">
                    {{ index + 1 }}
                </template>
            </a-table-column>

            <a-table-column title="Major">
                <template #default="{ record }">
                    {{ record.major?.name ?? '-' }}
                </template>
            </a-table-column>

            <a-table-column title="Degree Level">
                <template #default="{ record }">
                    {{ record.degree_level?.name ?? '-' }}
                </template>
            </a-table-column>

            <a-table-column title="Actions" width="140">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="editRecord(record)" />

                        <a-popconfirm title="Delete this record?" ok-text="Yes" cancel-text="No"
                            @confirm="deleteRecord(record.id)">
                            <BtnDelete />
                        </a-popconfirm>
                    </a-space>
                </template>
            </a-table-column>
        </a-table>

        <!-- Modal -->
        <a-modal v-model:open="modalVisible" :title="form.id ? 'Edit Major-Degree Level' : 'Add Major-Degree Level'"
            @ok="submitForm" destroy-on-close>
            <a-form layout="vertical">
                <a-form-item label="Major" :validate-status="errors.major_id ? 'error' : ''" :help="errors.major_id"
                    required>
                    <a-select v-model:value="form.major_id" placeholder="Select Major"
                        :options="majors.map(m => ({ label: m.name, value: m.id }))" show-search />
                </a-form-item>

                <a-form-item label="Degree Level" :validate-status="errors.degree_level_id ? 'error' : ''"
                    :help="errors.degree_level_id" required>
                    <a-select v-model:value="form.degree_level_id" placeholder="Select Degree Level"
                        :options="degreeLevels.map(d => ({ label: d.name, value: d.id }))" show-search />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
    import { reactive, ref } from 'vue'
    import { message } from 'ant-design-vue'
    import axios from 'axios'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    /* 🔹 Inertia Props */
    defineProps({
        data: Array,
        majors: Array,
        degreeLevels: Array,
    })

    const modalVisible = ref(false)

    const form = reactive({
        id: null,
        major_id: null,
        degree_level_id: null,
    })

    const errors = reactive({})

    /* Actions */
    const openModal = () => {
        resetForm()
        modalVisible.value = true
    }

    const editRecord = (record) => {
        form.id = record.id
        form.major_id = record.major_id
        form.degree_level_id = record.degree_level_id
        modalVisible.value = true
    }

    const resetForm = () => {
        form.id = null
        form.major_id = null
        form.degree_level_id = null
        Object.keys(errors).forEach(k => errors[k] = null)
    }

    /* Submit */
    const submitForm = async () => {
        try {
            const payload = {
                major_id: form.major_id,
                degree_level_id: form.degree_level_id,
            }

            if (form.id) {
                await axios.put(`/major-degree-levels/${form.id}`, payload)
                message.success('Updated successfully ✅')
            } else {
                await axios.post('/major-degree-levels', payload)
                message.success('Created successfully ✅')
            }

            modalVisible.value = false
            location.reload()
        } catch (e) {
            if (e.response?.status === 409) {
                message.warning(e.response.data.message)
            } else if (e.response?.data?.errors) {
                Object.assign(errors, e.response.data.errors)
            } else {
                message.error('Failed to save ❌')
            }
        }
    }

    /* Delete */
    const deleteRecord = async (id) => {
        try {
            await axios.delete(`/major-degree-levels/${id}`)
            message.success('Deleted successfully 🗑️')
            location.reload()
        } catch {
            message.error('Delete failed ❌')
        }
    }
</script>

<style scoped>
    .ant-card {
        border-radius: 12px;
    }
</style>

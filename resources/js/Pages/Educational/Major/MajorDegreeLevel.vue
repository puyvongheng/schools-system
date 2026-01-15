<template>
    <AuthenticatedLayout header-title="Major & Degree Levels">
        <!-- Toolbar -->
        <div class="mb-3 flex gap-2">
            <a-select v-model:value="selectedMajor" placeholder="Filter by Major" allow-clear style="width: 220px"
                @change="handleFilter">
                <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                    {{ m.name }}
                </a-select-option>
            </a-select>

            <a-select v-model:value="selectedDegreeLevel" placeholder="Filter by Degree Level" allow-clear
                style="width: 220px" @change="handleFilter">
                <a-select-option v-for="d in degreeLevels" :key="d.id" :value="d.id">
                    {{ d.name }}
                </a-select-option>
            </a-select>
            <BtnCreate @click="openModal" />
       </div>

        <!-- Table -->
       <a-table :data-source="data.data" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <!-- Index -->
            <a-table-column title="#" width="60">
                <template #default="{ index }">
                   {{ (data.current_page - 1) * data.per_page + index + 1 }}
                </template>
            </a-table-column>

          <!-- Major -->
            <a-table-column title="Major" key="major_id" :sorter="true"
                :sortOrder="filters?.sort_field === 'major_id' ? filters.sort_order : null">
                <template #default="{ record }">
                   {{ record.major?.name || '-' }}
                </template>
            </a-table-column>

          <!-- Degree Level -->
            <a-table-column title="Degree Level" key="degree_level_id" :sorter="true"
                :sortOrder="filters?.sort_field === 'degree_level_id' ? filters.sort_order : null">
                <template #default="{ record }">
                   {{ record.degree_level?.name || '-' }}
                </template>
            </a-table-column>

          <!-- Actions -->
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

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="data.links.length > 3">
            <a-pagination v-model:current="data.current_page" :total="data.total" :pageSize="data.per_page"
                show-less-items @change="handlePageChange" />
        </div>
        <!-- Modal -->
       <a-modal v-model:open="modalVisible" :title="form.id ? 'Edit Major–Degree Level' : 'Add Major–Degree Level'"
            @ok="submitForm" :confirmLoading="loading">
            <a-form layout="vertical">
               <a-form-item label="Major" required :validate-status="errors.major_id ? 'error' : ''"
                    :help="errors.major_id">
                    <a-select v-model:value="form.major_id">
                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                            {{ m.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>

              <a-form-item label="Degree Level" required :validate-status="errors.degree_level_id ? 'error' : ''"
                    :help="errors.degree_level_id">
                    <a-select v-model:value="form.degree_level_id">
                        <a-select-option v-for="d in degreeLevels" :key="d.id" :value="d.id">
                            {{ d.name }}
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
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        data: Object,          // paginator
        majors: Array,
        degreeLevels: Array,
        filters: Object,
    })

    const selectedMajor = ref(props.filters?.major_id || null)
    const selectedDegreeLevel = ref(props.filters?.degree_level_id || null)

    const modalVisible = ref(false)
    const loading = ref(false)

    const form = reactive({
        id: null,
        major_id: null,
        degree_level_id: null,
    })

    const errors = reactive({})

    // ---------------- Table logic ----------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('major-degree-levels.index'),
            {
                major_id: selectedMajor.value,
                degree_level_id: selectedDegreeLevel.value,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handleFilter = () => {
        router.get(
            route('major-degree-levels.index'),
            {
                major_id: selectedMajor.value,
                degree_level_id: selectedDegreeLevel.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('major-degree-levels.index'),
            {
                page,
                major_id: selectedMajor.value,
                degree_level_id: selectedDegreeLevel.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    // ---------------- Modal & CRUD ----------------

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
        Object.keys(errors).forEach(k => (errors[k] = null))
    }

    const submitForm = async () => {
        loading.value = true
        try {
            if (form.id) {
                await axios.put(`/major-degree-levels/${form.id}`, form)
                message.success('Updated successfully ✅')
            } else {
                await axios.post('/major-degree-levels', form)
                message.success('Created successfully ✅')
            }
            modalVisible.value = false
            router.reload({ preserveScroll: true })
        } catch (e) {
            if (e.response?.status === 409) {
                message.warning(e.response.data.message)
            } else if (e.response?.data?.errors) {
                Object.assign(errors, e.response.data.errors)
            } else {
                message.error('Save failed ❌')
            }
        } finally {
            loading.value = false
        }
    }

    const deleteRecord = async (id) => {
        await axios.delete(`/major-degree-levels/${id}`)
        message.success('Deleted successfully 🗑️')
        router.reload({ preserveScroll: true })
    }
</script>


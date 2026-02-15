<template>
   <AuthenticatedLayout header-title="Subjects">

      <!-- Toolbar -->
        <div class="mb-3 flex gap-2">
            <a-select v-model:value="selectedMajor" placeholder="Filter by Major" allow-clear style="width: 220px"
                @change="handleFilter">
                <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                    {{ m.name }}
                </a-select-option>
            </a-select>

            <BtnCreate @click="openCreate" />
       </div>

      <!-- Table -->
        <a-table :data-source="subjects.data" row-key="id" bordered :pagination="false" @change="handleTableChange">
            <!-- Index -->
            <a-table-column title="#" width="60">
                <template #default="{ index }">
                    {{ (subjects.current_page - 1) * subjects.per_page + index + 1 }}
                </template>
            </a-table-column>

          <!-- Name -->
            <a-table-column title="Name" dataIndex="name" key="name" :sorter="true"
                :sortOrder="filters?.sort_field === 'name' ? filters.sort_order : null" />

          <!-- Code -->
            <a-table-column title="Code" dataIndex="code" key="code" :sorter="true"
                :sortOrder="filters?.sort_field === 'code' ? filters.sort_order : null" />
          <!-- Major -->
            <a-table-column title="Major">
                <template #default="{ record }">
                    {{ record.major?.name || '-' }}
                </template>
           </a-table-column>

          <!-- Actions -->
            <a-table-column title="Actions" width="140">
                <template #default="{ record }">
                    <a-space>
                        <BtnEdit @click="openEdit(record)" />
                       <a-popconfirm title="Are you sure you want to delete?" ok-text="Yes" cancel-text="No"
                            @confirm="destroy(record.id)">
                           <BtnDelete />
                        </a-popconfirm>
                   </a-space>
               </template>
           </a-table-column>
        </a-table>

      <!-- Pagination -->
        <div class="flex justify-end mt-4" v-if="subjects.links.length > 3">
            <a-pagination v-model:current="subjects.current_page" :total="subjects.total" :pageSize="subjects.per_page"
                show-less-items @change="handlePageChange" />
        </div>

        <!-- Modal -->
        <a-modal v-model:open="modalOpen" :title="isEdit ? 'Edit Subject' : 'Create Subject'" @ok="submit"
           :confirmLoading="form.processing">
            <a-form layout="vertical">
                <a-row :gutter="16">
                                     <a-col :lg="12">
          <a-form-item label="Code" required>
                    <a-input v-model:value="form.code" placeholder="Code e.g. MATH101" />
                </a-form-item>
       
                                                        </a-col>

                 <a-col :lg="12">
               <a-form-item label="Name" required>
                    <a-input v-model:value="form.name" placeholder="Subject Name" />
                </a-form-item>
                </a-col>

                     <a-col :lg="12">


              <a-form-item label="Major">
                   <a-select v-model:value="form.major_id" allow-clear>
                        <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                            {{ m.name }}
                        </a-select-option>
                    </a-select>
                </a-form-item>
                                </a-col>

                             
                </a-row>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref } from 'vue'
    import { useForm, router } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        subjects: Object, // paginator
        majors: Array,
        filters: Object,
    })

    // Filter state
    const selectedMajor = ref(props.filters?.major_id || null)

    // Modal state
    const modalOpen = ref(false)
    const isEdit = ref(false)
    const editingId = ref(null)

    // Form
    const form = useForm({
        name: '',
        code: '',
        major_id: null,
    })

    // ---------------- Table handlers ----------------

    const handleTableChange = (pagination, tableFilters, sorter) => {
        router.get(
            route('subjects.index'),
            {
                major_id: selectedMajor.value,
                sort_field: sorter.field,
                sort_order: sorter.order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handleFilter = () => {
        router.get(
            route('subjects.index'),
            {
                major_id: selectedMajor.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    const handlePageChange = (page) => {
        router.get(
            route('subjects.index'),
            {
                page,
                major_id: selectedMajor.value,
                sort_field: props.filters?.sort_field,
                sort_order: props.filters?.sort_order,
            },
            { preserveState: true, preserveScroll: true }
        )
    }

    // ---------------- Modal & CRUD ----------------

    function openCreate() {
        isEdit.value = false
        editingId.value = null
        form.reset()
        modalOpen.value = true
    }

    function openEdit(record) {
        isEdit.value = true
        editingId.value = record.id
        form.name = record.name
        form.code = record.code
        form.major_id = record.major_id
        modalOpen.value = true
    }

    function submit() {
        if (isEdit.value) {
            form.put(`/educational/subjects/${editingId.value}`, {
                onSuccess: () => {
                    modalOpen.value = false
                    router.reload({ preserveScroll: true })
                },
            })
        } else {
            form.post('/educational/subjects', {
                onSuccess: () => {
                    modalOpen.value = false
                    router.reload({ preserveScroll: true })
                },
            })
        }
    }

    function destroy(id) {
        router.delete(`/educational/subjects/${id}`, {
            onSuccess: () => router.reload({ preserveScroll: true }),
        })
    }
</script>

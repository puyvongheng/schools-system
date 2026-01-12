<template>
   <AuthenticatedLayout header-title="Subject">


     <a-card>
            <BtnCreate @click="openCreate" />


        </a-card>

            <!-- SUBJECT TABLE -->
            <a-table :dataSource="subjects" :columns="columns" rowKey="id" bordered
            
            :pagination="paginationConfig"
                @change="handleTableChange"
                >
                <!-- CUSTOM CELLS -->
                <template #bodyCell="{ column, record }">

                    <!-- MAJOR NAME DISPLAY -->
                    <template v-if="column.dataIndex === 'major'">
                        {{ record.major?.name ?? '-' }}
                    </template>

                    <!-- ACTION BUTTONS -->
               <template v-else-if="column.dataIndex === 'actions'">
                   <BtnEdit @click="openEdit(record)" />

                  <a-popconfirm title="Are you sure you want to delete?"
                            @confirm="destroy(record.id)">
                       <BtnDelete />
                        </a-popconfirm>
                    </template>

                </template>
            </a-table>

            <!-- CREATE / EDIT MODAL -->
            <a-modal v-model:open="modalOpen" :title="isEdit ? 'Edit Subject' : 'Create Subject'" @ok="submit"
           @cancel="closeModal">
                <a-form layout="vertical">

                    <a-form-item label="Name">
                        <a-input v-model:value="form.name" placeholder="Subject Name" />
                    </a-form-item>

                    <a-form-item label="Code">
                        <a-input v-model:value="form.code" placeholder="Code e.g. MATH101" />
                    </a-form-item>

                    <a-form-item label="Major">
                        <a-select v-model:value="form.major_id" placeholder="Select major" allowClear>
                            <a-select-option v-for="m in majors" :key="m.id" :value="m.id">
                                {{ m.name }}
                            </a-select-option>
                        </a-select>
               </a-form-item>
                </a-form>
            </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    const props = defineProps({
        subjects: Array,
        majors: Array, 
    });


    const columns = [
        { title: "#", dataIndex: "id" },
        { title: "Name", dataIndex: "name" },
        { title: "Code", dataIndex: "code" },
        { title: "Major", dataIndex: "major" },
        { title: "Actions", dataIndex: "actions" },
    ];


    const modalOpen = ref(false);
    const isEdit = ref(false);
    const editingId = ref(null);

    const form = useForm({
        name: "",
        code: "",
        major_id: null,
    });

    function openCreate() {
        isEdit.value = false;
        editingId.value = null;
        form.reset();
        modalOpen.value = true;
    }

    function openEdit(record) {
        isEdit.value = true;
        editingId.value = record.id;

        form.name = record.name;
        form.code = record.code;
        form.major_id = record.major_id;

        modalOpen.value = true;
    }

    function closeModal() {
        modalOpen.value = false;
    }

    function submit() {
        if (isEdit.value) {
            form.put(`/educational/subjects/${editingId.value}`, {
                onSuccess: () => modalOpen.value = false
            });
        } else {
            form.post("/educational/subjects", {
                onSuccess: () => modalOpen.value = false
            });
        }
    }

    function destroy(id) {
        router.delete(`/educational/subjects/${id}`);
    }
</script>

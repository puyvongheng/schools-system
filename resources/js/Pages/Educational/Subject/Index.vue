<template>
    <AuthenticatedLayout>
        <div class="p-4">

            <!-- HEADER -->
            <div class="flex justify-between mb-4">
                <h1 class="text-xl font-bold">Subjects</h1>

                <a-button type="primary" @click="openCreate">
                    + Add Subject
                </a-button>
            </div>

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
                        <a-button type="link" @click="openEdit(record)">Edit</a-button>

                        <a-popconfirm title="Are you sure you want to delete?" ok-text="Yes" cancel-text="No"
                            @confirm="destroy(record.id)">
                            <a-button type="link" danger>Delete</a-button>
                        </a-popconfirm>
                    </template>

                </template>
            </a-table>

            <!-- CREATE / EDIT MODAL -->
            <a-modal v-model:open="modalOpen" :title="isEdit ? 'Edit Subject' : 'Create Subject'" @ok="submit"
                @cancel="closeModal" okText="Save">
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

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';

    const props = defineProps({
        subjects: Array,
        majors: Array, // must come from controller
    });

    // =========================
    // TABLE COLUMN DEFINITIONS
    // =========================
    const columns = [
        { title: "#", dataIndex: "id" },
        { title: "Name", dataIndex: "name" },
        { title: "Code", dataIndex: "code" },
        { title: "Major", dataIndex: "major" },
        { title: "Actions", dataIndex: "actions" },
    ];



    
    // =========================
    // MODAL + FORM LOGIC
    // =========================
    const modalOpen = ref(false);
    const isEdit = ref(false);
    const editingId = ref(null);

    const form = useForm({
        name: "",
        code: "",
        major_id: null,
    });

    // OPEN CREATE MODAL
    function openCreate() {
        isEdit.value = false;
        editingId.value = null;
        form.reset();
        modalOpen.value = true;
    }

    // OPEN EDIT MODAL
    function openEdit(record) {
        isEdit.value = true;
        editingId.value = record.id;

        form.name = record.name;
        form.code = record.code;
        form.major_id = record.major_id;

        modalOpen.value = true;
    }

    // CLOSE MODAL
    function closeModal() {
        modalOpen.value = false;
    }

    // SUBMIT FORM (CREATE or UPDATE)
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

    // DELETE SUBJECT
    function destroy(id) {
        router.delete(`/educational/subjects/${id}`);
    }
</script>

<template>
    <AuthenticatedLayout>
        <div class="p-6">

            <div class="flex justify-between mb-4">
                <BtnCreate @click="openCreate" />
            </div>

            <a-table :dataSource="score_types" :columns="columns" bordered rowKey="id">
                <template #bodyCell="{ column, record }">

                    <!-- School Column -->
                    <template v-if="column.dataIndex === 'school'">
                        {{ record.school?.name ?? '-' }}
                    </template>

                    <!-- Action Buttons -->
                    <template v-if="column.dataIndex === 'actions'">
                       <a-space>
                            <BtnEdit @click="openEdit(record)" />

                        <a-popconfirm title="Delete this score type?" ok-text="Yes" cancel-text="No"
                            @confirm="destroy(record.id)">
                            <BtnDelete/>
                        </a-popconfirm>
                        </a-space>
                    </template>

                </template>
            </a-table>

            <!-- Modal -->
            <a-modal v-model:open="modalOpen" :title="isEdit ? 'Edit Score Type' : 'Create Score Type'" @ok="submit"
                @cancel="closeModal" >
                <a-form layout="vertical">

                    <a-form-item label="Name">
                        <a-input v-model:value="form.name" placeholder="e.g. Midterm" />
                    </a-form-item>

                    <a-form-item label="Max Score">
                        <a-input-number v-model:value="form.max_score" class="w-full" />
                    </a-form-item>

                    <a-form-item label="Weight (%)">
                        <a-input-number v-model:value="form.weight" class="w-full" />
                    </a-form-item>

                    <a-form-item label="School">
                        <a-select v-model:value="form.school_id" allowClear>
                            <a-select-option v-for="s in schools" :key="s.id" :value="s.id">
                                {{ s.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                </a-form>
            </a-modal>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref } from "vue";
    import { useForm, router } from "@inertiajs/vue3";

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'


    const props = defineProps({
        score_types: Array,
        schools: Array,
    });

    // Table columns
    const columns = [
        { title: "Name", dataIndex: "name" },
        { title: "Max Score", dataIndex: "max_score" },
        { title: "Weight (%)", dataIndex: "weight" },
        { title: "School", dataIndex: "school" },
        { title: "Actions", dataIndex: "actions" },
    ];

    // Modal states
    const modalOpen = ref(false);
    const isEdit = ref(false);
    const editingId = ref(null);

    // Form state
    const form = useForm({
        name: "",
        max_score: 100,
        weight: 0,
        school_id: null,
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
        form.max_score = record.max_score;
        form.weight = record.weight;
        form.school_id = record.school_id;

        modalOpen.value = true;
    }

    function closeModal() {
        modalOpen.value = false;
    }

    function submit() {
        if (isEdit.value) {
            form.put(`/educational/score/score-types/${editingId.value}`, {
                onSuccess: () => modalOpen.value = false,
            });
        } else {
            form.post(`/educational/score/score-types`, {
                onSuccess: () => modalOpen.value = false,
            });
        }
    }

    function destroy(id) {
        router.delete(`/educational/score/score-types/${id}`);
    }
</script>

<style scoped>
    .w-full {
        width: 100%;
    }
</style>

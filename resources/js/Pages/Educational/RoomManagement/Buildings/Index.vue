<template>
    <AuthenticatedLayout>

        <BreadcrumbHeader :routes="breadcrumb" />



        <div class="p-6">
            <div class="flex justify-between mb-4">
                <h1 class="text-xl font-bold">Buildings</h1>
                <a-button type="primary" @click="openCreate">+ Add Building</a-button>
            </div>

            <a-table :dataSource="buildings" :columns="columns" rowKey="id" bordered>
                <template #bodyCell="{ column, record }">
                    <template v-if="column.dataIndex === 'school'">
                        {{ record.school?.name ?? '-' }}
                    </template>

                    <template v-else-if="column.dataIndex === 'actions'">
                        <a-button type="link" @click="openEdit(record)">Edit</a-button>
                        <a-button type="link" @click="viewFloors(record.id)">Floors</a-button>
                        <a-button type="link" @click="viewOverview(record.id)">Overview</a-button>

                        <a-popconfirm title="Delete this building?" ok-text="Yes" cancel-text="No"
                            @confirm="destroy(record.id)">
                            <a-button type="link" danger>Delete</a-button>
                        </a-popconfirm>
                    </template>
                </template>
            </a-table>

            <a-modal v-model:open="modalOpen" :title="isEdit ? 'Edit Building' : 'Create Building'" @ok="submit"
                @cancel="closeModal">
                <a-form layout="vertical">
                    <a-form-item label="Name">
                        <a-input v-model:value="form.name" />
                    </a-form-item>

                    <a-form-item label="School">
                        <a-select v-model:value="form.school_id" allowClear>
                            <a-select-option v-for="s in schools" :key="s.id" :value="s.id">
                                {{ s.name }}
                            </a-select-option>
                        </a-select>
                    </a-form-item>

                    <a-form-item label="Floors">
                        <a-input-number v-model:value="form.floors" :min="1" />
                    </a-form-item>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>



    import BreadcrumbHeader from '@/Pages/components/Breadcrumb.vue'


    /* Breadcrumb data */
    const breadcrumb = [
        { breadcrumbName: "Buildings list", url: `/educational/room-management/buildings` },
    ]


    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';

    const props = defineProps({
        buildings: Array,
        schools: Array,
    });

    const columns = [
        { title: 'ID', dataIndex: 'id' },
        { title: 'Name', dataIndex: 'name' },
        { title: 'Floors', dataIndex: 'floors' },
        { title: 'School', dataIndex: 'school' },
        { title: 'Actions', dataIndex: 'actions' },
    ];

    const modalOpen = ref(false);
    const isEdit = ref(false);
    const editingId = ref(null);

    const form = useForm({
        name: '',
        school_id: null,
        floors: 1,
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
        form.school_id = record.school_id;
        form.floors = record.floors || 1;
        modalOpen.value = true;
    }

    function closeModal() {
        modalOpen.value = false;
    }

    function submit() {
        if (isEdit.value) {
            form.put(`/educational/room-management/buildings/${editingId.value}`, {
                onSuccess: () => (modalOpen.value = false),
            });
        } else {
            form.post(`/educational/room-management/buildings`, {
                onSuccess: () => (modalOpen.value = false),
            });
        }
    }

    function destroy(id) {
        router.delete(`/educational/room-management/buildings/${id}`);
    }

    function viewFloors(buildingId) {
        router.visit(`/educational/room-management/buildings/${buildingId}/floors`);
    }
    function viewOverview(buildingId) {
        router.visit(`/educational/room-management/buildings/${buildingId}/overview`);
    }
</script>

<style scoped>
    .p-6 {
        padding: 1.5rem;
    }
</style>

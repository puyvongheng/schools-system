<template>
    <AuthenticatedLayout>
        <BreadcrumbHeader :routes="breadcrumb" />

        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h1 class="text-xl font-bold">Floors for: {{ building.name }}</h1>
                    <div class="text-sm text-gray-500">Building ID: {{ building.id }}</div>
                </div>
                <a-button type="primary" @click="openCreate">+ Add Floor</a-button>
            </div>

            <a-table :dataSource="floors" :columns="columns" rowKey="id" bordered>
                <template #bodyCell="{ column, record }">
                    <template v-if="column.dataIndex === 'actions'">
                        <a-button type="link" @click="openEdit(record)">Edit</a-button>
                        <a-button type="link" @click="viewRooms(record.id)">Rooms</a-button>

                        <a-popconfirm title="Delete this floor?" ok-text="Yes" cancel-text="No"
                            @confirm="destroy(record.id)">
                            <a-button type="link" danger>Delete</a-button>
                        </a-popconfirm>
                    </template>
                </template>
            </a-table>

            <a-modal v-model:open="modalOpen" :title="isEdit ? 'Edit Floor' : 'Create Floor'" @ok="submit"
                @cancel="closeModal">
                <a-form layout="vertical">
                    <a-form-item label="Name">
                        <a-input v-model:value="form.name" />
                    </a-form-item>

                    <a-form-item label="Floor Number">
                        <a-input-number v-model:value="form.floor_number" :min="0" />
                    </a-form-item>

                    <a-form-item label="Width (grid)">
                        <a-input-number v-model:value="form.width" :min="1" />
                    </a-form-item>

                    <a-form-item label="Height (grid)">
                        <a-input-number v-model:value="form.height" :min="1" />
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
        { breadcrumbName: "Floors list", goBack: true },
    ]


    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';

    const props = defineProps({
        building: Object,
        floors: Array,
    });

    const columns = [
        { title: 'ID', dataIndex: 'id' },
        { title: 'Name', dataIndex: 'name' },
        { title: 'Floor #', dataIndex: 'floor_number' },
        { title: 'Width', dataIndex: 'width' },
        { title: 'Height', dataIndex: 'height' },
        { title: 'Actions', dataIndex: 'actions' },
    ];

    const modalOpen = ref(false);
    const isEdit = ref(false);
    const editingId = ref(null);

    const form = useForm({
        building_id: props.building?.id || null,
        name: '',
        floor_number: 1,
        width: 10,
        height: 12,
    });

    function openCreate() {
        isEdit.value = false;
        editingId.value = null;
        form.reset();
        form.building_id = props.building.id;
        modalOpen.value = true;
    }

    function openEdit(record) {
        isEdit.value = true;
        editingId.value = record.id;
        form.name = record.name;
        form.floor_number = record.floor_number;
        form.width = record.width;
        form.height = record.height;
        modalOpen.value = true;
    }

    function closeModal() {
        modalOpen.value = false;
    }

    function submit() {
        if (isEdit.value) {
            form.put(`/educational/room-management/floors/${editingId.value}`, {
                onSuccess: () => (modalOpen.value = false),
            });
        } else {
            form.post(`/educational/room-management/floors`, {
                onSuccess: () => (modalOpen.value = false),
            });
        }
    }

    function destroy(id) {
        router.delete(`/educational/room-management/floors/${id}`);
    }

    function viewRooms(floorId) {
        router.visit(`/educational/room-management/floors/${floorId}/rooms`);
    }
</script>

<style scoped>
    .p-6 {
        padding: 1.5rem;
    }
</style>

<template>
    <AuthenticatedLayout>
        <BreadcrumbHeader :routes="breadcrumb" />

        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h1 class="text-xl font-bold">Rooms — Floor: {{ floor.name }}</h1>
                    <div class="text-sm text-gray-500">Floor #: {{ floor.floor_number }}</div>
                </div>
                <a-button type="primary" @click="openCreate">+ Add Room</a-button>
            </div>

            <a-table :dataSource="rooms" :columns="columns" rowKey="id" bordered>
                <template #bodyCell="{ column, record }">
                    <template v-if="column.dataIndex === 'dimensions'">
                        {{ record.width }} x {{ record.height }}
                    </template>

                    <template v-else-if="column.dataIndex === 'actions'">
                        <a-button type="link" @click="openEdit(record)">Edit</a-button>
                        <a-button type="link" @click="openCanvas(record.id)">Design</a-button>

                        <a-popconfirm title="Delete this room?" ok-text="Yes" cancel-text="No"
                            @confirm="destroy(record.id)">
                            <a-button type="link" danger>Delete</a-button>
                        </a-popconfirm>
                    </template>
                </template>
            </a-table>

            <a-modal v-model:open="modalOpen" :title="isEdit ? 'Edit Room' : 'Create Room'" @ok="submit"
                @cancel="closeModal">
                <a-form layout="vertical">
                    <a-form-item label="Name">
                        <a-input v-model:value="form.name" />
                    </a-form-item>

                    <a-form-item label="X">
                        <a-input-number v-model:value="form.x" />
                    </a-form-item>

                    <a-form-item label="Y">
                        <a-input-number v-model:value="form.y" />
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
        { breadcrumbName: "Rooms list", goBack: true },
    ]



    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { ref } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';

    const props = defineProps({
        floor: Object,
        rooms: Array,
    });


    const columns = [
        { title: 'ID', dataIndex: 'id' },
        { title: 'Name', dataIndex: 'name' },
        { title: 'Position', dataIndex: 'position' },
        { title: 'Dimensions', dataIndex: 'dimensions' },
        { title: 'Actions', dataIndex: 'actions' },
    ];

    const modalOpen = ref(false);
    const isEdit = ref(false);
    const editingId = ref(null);

    const form = useForm({
        floor_id: props.floor?.id || null,
        name: '',
        x: 0,
        y: 0,
        width: 5,
        height: 5,
        extra: null,
    });

    function openCreate() {
        isEdit.value = false;
        editingId.value = null;
        form.reset();
        form.floor_id = props.floor.id;
        modalOpen.value = true;
    }

    function openEdit(record) {
        isEdit.value = true;
        editingId.value = record.id;
        form.name = record.name;
        form.x = record.x;
        form.y = record.y;
        form.width = record.width;
        form.height = record.height;
        modalOpen.value = true;
    }

    function closeModal() {
        modalOpen.value = false;
    }

    function submit() {
        if (isEdit.value) {
            form.put(`/educational/room-management/rooms/${editingId.value}`, {
                onSuccess: () => (modalOpen.value = false),
            });
        } else {
            form.post(`/educational/room-management/rooms`, {
                onSuccess: () => (modalOpen.value = false),
            });
        }
    }

    function destroy(id) {
        router.delete(`/educational/room-management/rooms/${id}`);
    }

    function openCanvas(roomId) {
        router.visit(`/educational/room-management/rooms/${roomId}/canvas`);
    }
</script>

<style scoped>
    .p-6 {
        padding: 1.5rem;
    }
</style>

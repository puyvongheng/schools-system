<script setup>
import { ref, reactive } from 'vue';
import { 
    PlusOutlined, EditOutlined, DeleteOutlined, 
    UploadOutlined, SearchOutlined 
} from '@ant-design/icons-vue';
import { router, useForm } from '@inertiajs/vue3';
import { message, Modal } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    ingredients: Object
});

const visible = ref(false);
const isEdit = ref(false);
const editingId = ref(null);
const previewImage = ref(null);

const form = useForm({
    name: '',
    image: null,
});

const openAdd = () => {
    isEdit.value = false;
    editingId.value = null;
    form.reset();
    previewImage.value = null;
    visible.value = true;
};

const openEdit = (record) => {
    isEdit.value = true;
    editingId.value = record.id;
    form.name = record.name;
    form.image = null; // Reset to null, if user wants to change
    previewImage.value = record.image ? `/storage/${record.image}` : null;
    visible.value = true;
};

const handleImageChange = (info) => {
    const file = info.file.originFileObj;
    form.image = file;
    
    // Create preview
    const reader = new FileReader();
    reader.onload = (e) => {
        previewImage.value = e.target.result;
    };
    reader.readAsDataURL(file);
};

const handleSubmit = () => {
    if (isEdit.value) {
        form.post(route('admin.ingredients.update.post', editingId.value), {
            onSuccess: () => {
                message.success('Ingredient updated');
                visible.value = false;
            },
        });
    } else {
        form.post(route('admin.ingredients.store'), {
            onSuccess: () => {
                message.success('Ingredient created');
                visible.value = false;
            },
        });
    }
};

const destroy = (id) => {
    Modal.confirm({
        title: 'Are you sure?',
        content: 'This will permanently delete this ingredient.',
        okText: 'Yes, Delete',
        okType: 'danger',
        onOk() {
            router.delete(route('admin.ingredients.destroy', id), {
                onSuccess: () => message.success('Ingredient deleted'),
            });
        },
    });
};

const columns = [
    { title: 'Image', key: 'image', width: 100 },
    { title: 'Name', dataIndex: 'name', key: 'name' },
    { title: 'Actions', key: 'actions', width: 150 },
];
</script>

<template>
    <AuthenticatedLayout header-title="Ingredients Management">
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold">Ingredients</h1>
                    <p class="text-gray-500">Manage ingredients for your products</p>
                </div>
                <a-button type="primary" size="large" @click="openAdd">
                    <template #icon><PlusOutlined /></template>
                    Add Ingredient
                </a-button>
            </div>

            <a-card class="shadow-sm rounded-xl overflow-hidden">
                <a-table 
                    :dataSource="ingredients.data" 
                    :columns="columns" 
                    rowKey="id"
                    :pagination="false"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'image'">
                            <div class="w-12 h-12 rounded-lg border overflow-hidden bg-gray-50">
                                <img 
                                    v-if="record.image" 
                                    :src="`/storage/${record.image}`" 
                                    class="w-100 h-100 object-fit-cover"
                                />
                                <div v-else class="flex items-center justify-center h-100 text-gray-400 text-xs">
                                    No Img
                                </div>
                            </div>
                        </template>
                        <template v-else-if="column.key === 'actions'">
                            <a-space>
                                <a-button size="small" @click="openEdit(record)">
                                    <template #icon><EditOutlined /></template>
                                </a-button>
                                <a-button size="small" danger @click="destroy(record.id)">
                                    <template #icon><DeleteOutlined /></template>
                                </a-button>
                            </a-space>
                        </template>
                    </template>
                </a-table>

                <div class="mt-4 flex justify-end" v-if="ingredients.total > ingredients.per_page">
                    <a-pagination
                        :current="ingredients.current_page"
                        :total="ingredients.total"
                        :pageSize="ingredients.per_page"
                        @change="(page) => router.get(route('admin.ingredients.index'), { page })"
                    />
                </div>
            </a-card>

            <!-- Modal -->
            <a-modal
                v-model:open="visible"
                :title="isEdit ? 'Edit Ingredient' : 'Add New Ingredient'"
                @ok="handleSubmit"
                :confirmLoading="form.processing"
            >
                <a-form layout="vertical" class="mt-4">
                    <a-form-item label="Ingredient Name" required>
                        <a-input v-model:value="form.name" placeholder="Enter name..." />
                    </a-form-item>

                    <a-form-item label="Image">
                        <div class="flex items-start gap-4">
                            <div v-if="previewImage" class="w-24 h-24 rounded-xl border overflow-hidden shadow-sm bg-gray-50">
                                <img :src="previewImage" class="w-100 h-100 object-fit-cover" />
                            </div>
                            <a-upload
                                :show-upload-list="false"
                                :before-upload="() => false"
                                @change="handleImageChange"
                            >
                                <a-button class="mt-2">
                                    <template #icon><UploadOutlined /></template>
                                    {{ previewImage ? 'Change Image' : 'Upload Image' }}
                                </a-button>
                            </a-upload>
                        </div>
                    </a-form-item>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.ant-card-body) {
    padding: 0;
}
</style>

<script setup>
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import Layout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    Table, 
    Button, 
    Modal, 
    Form, 
    Input, 
    Select, 
    Upload, 
    message, 
    Tag, 
    Space, 
    Popconfirm,
    Typography,
    Card,
    Divider
} from 'ant-design-vue';
import { 
    PlusOutlined, 
    EditOutlined, 
    DeleteOutlined, 
    UploadOutlined,
    AppstoreOutlined,
    GlobalOutlined
} from '@ant-design/icons-vue';

const { Title, Paragraph } = Typography;

const props = defineProps({
    categories: Array
});

const isModalVisible = ref(false);
const editingCategory = ref(null);
const fileList = ref([]);

const form = useForm({
    parent_type: 'account_pro',
    name: '',
    icon: 'GlobalOutlined',
    color: '#4f46e5',
    logo_file: null,
    is_active: true
});

const parentTypes = [
    { label: 'Video', value: 'video' },
    { label: 'Image', value: 'image' },
    { label: 'Series', value: 'series' },
    { label: 'Audio', value: 'audio' },
    { label: 'File', value: 'file' },
    { label: 'Account PRO', value: 'account_pro' },
];

const showModal = (category = null) => {
    editingCategory.value = category;
    if (category) {
        form.parent_type = category.parent_type;
        form.name = category.name;
        form.icon = category.icon;
        form.color = category.color;
        form.is_active = category.is_active === 1 || category.is_active === true;
    } else {
        form.reset();
    }
    fileList.value = [];
    isModalVisible.value = true;
};

const handleUploadChange = (info) => {
    if (info.fileList.length > 0) {
        form.logo_file = info.fileList[0].originFileObj;
        fileList.value = [info.fileList[0]];
    } else {
        form.logo_file = null;
        fileList.value = [];
    }
};

const submit = () => {
    if (editingCategory.value) {
        form.transform((data) => ({
            ...data,
            _method: 'PUT',
        })).post(route('digital-marketplace.admin.categories.update', editingCategory.value.id), {
            forceFormData: true,
            onSuccess: () => {
                isModalVisible.value = false;
                message.success('Category updated');
            }
        });
    } else {
        form.post(route('digital-marketplace.admin.categories.store'), {
            forceFormData: true,
            onSuccess: () => {
                isModalVisible.value = false;
                message.success('Category created');
            }
        });
    }
};

const deleteCategory = (id) => {
    router.delete(route('digital-marketplace.admin.categories.destroy', id), {
        onSuccess: () => message.success('Category deleted')
    });
};

const columns = [
    { title: 'Type', dataIndex: 'parent_type', key: 'parent_type' },
    { title: 'Name', dataIndex: 'name', key: 'name' },
    { title: 'Visuals', key: 'visuals' },
    { title: 'Status', dataIndex: 'is_active', key: 'is_active' },
    { title: 'Actions', key: 'actions', align: 'right' },
];
</script>

<template>
    <Head title="Manage Categories" />

    <Layout>
        <div class="admin-page-container py-5">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center mb-5">
                    <div>
                        <Title :level="2" class="fw-bold m-0">Marketplace Taxonomy</Title>
                        <Paragraph type="secondary">Organize products with dynamic categories, logos, and brand colors.</Paragraph>
                    </div>
                    <Button type="primary" size="large" class="rounded-pill px-4" @click="showModal()">
                        <template #icon><PlusOutlined /></template>
                        Create Category
                    </Button>
                </div>

                <Card class="border-0 shadow-sm rounded-4 overflow-hidden">
                    <Table :dataSource="categories" :columns="columns" :pagination="false">
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'parent_type'">
                                <Tag color="blue">{{ record.parent_type }}</Tag>
                            </template>
                            
                            <template v-if="column.key === 'visuals'">
                                <Space>
                                    <div v-if="record.logo_url" class="logo-preview">
                                        <img :src="record.logo_url" alt="logo" width="30" height="30" class="rounded-circle object-fit-cover shadow-sm border" />
                                    </div>
                                    <Tag :style="{ backgroundColor: record.color, color: '#fff', border: 'none' }" class="rounded-pill px-3">
                                        {{ record.color }}
                                    </Tag>
                                </Space>
                            </template>

                            <template v-if="column.key === 'is_active'">
                                <Badge :status="record.is_active ? 'success' : 'default'" :text="record.is_active ? 'Active' : 'Hidden'" />
                            </template>

                            <template v-if="column.key === 'actions'">
                                <Space>
                                    <Button type="text" shape="circle" @click="showModal(record)">
                                        <template #icon><EditOutlined /></template>
                                    </Button>
                                    <Popconfirm title="Delete this category?" @confirm="deleteCategory(record.id)" ok-text="Yes" cancel-text="No">
                                        <Button type="text" danger shape="circle">
                                            <template #icon><DeleteOutlined /></template>
                                        </Button>
                                    </Popconfirm>
                                </Space>
                            </template>
                        </template>
                    </Table>
                </Card>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <Modal 
            v-model:open="isModalVisible" 
            :title="editingCategory ? 'Edit Category' : 'New Category'" 
            @ok="submit" 
            :confirmLoading="form.processing"
            centered
            width="500px"
        >
            <Form layout="vertical" class="mt-4">
                <Form.Item label="Main Type" required>
                    <Select v-model:value="form.parent_type" :disabled="!!editingCategory">
                        <Select.Option v-for="type in parentTypes" :key="type.value" :value="type.value">
                            {{ type.label }}
                        </Select.Option>
                    </Select>
                </Form.Item>

                <Form.Item label="Display Name" required>
                    <Input v-model:value="form.name" placeholder="e.g. Netflix, Movie, Song" />
                </Form.Item>

                <Row :gutter="16">
                    <Col :span="12">
                        <Form.Item label="Brand Color">
                            <Input v-model:value="form.color" type="color" class="h-auto p-1" />
                        </Form.Item>
                    </Col>
                    <Col :span="12">
                        <Form.Item label="Status">
                            <Select v-model:value="form.is_active">
                                <Select.Option :value="true">Active</Select.Option>
                                <Select.Option :value="false">Hidden</Select.Option>
                            </Select>
                        </Form.Item>
                    </Col>
                </Row>

                <Form.Item label="Platform Logo (Optional)">
                    <Upload
                        :file-list="fileList"
                        @change="handleUploadChange"
                        :before-upload="() => false"
                        :max-count="1"
                        accept="image/*"
                    >
                        <Button block>
                            <template #icon><UploadOutlined /></template>
                            Select Image
                        </Button>
                    </Upload>
                    <Text type="secondary" class="small">PNG/JPG, Max 2MB. Replaces current logo if uploaded.</Text>
                </Form.Item>
            </Form>
        </Modal>
    </Layout>
</template>

<style scoped>
.admin-page-container {
    background-color: #f8fafc;
    min-height: 100vh;
}
.logo-preview img {
    vertical-align: middle;
}
</style>







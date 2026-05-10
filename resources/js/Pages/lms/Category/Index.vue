<script setup>
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    PlusOutlined, 
    TagsOutlined,
    EditOutlined,
    DeleteOutlined,
    InfoCircleOutlined,
    FolderOpenOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    categories: Array
})

const isModalVisible = ref(false)

const columns = [
    { title: t('category_name') || 'Category Name', dataIndex: 'name', key: 'name', width: '30%' },
    { title: t('description') || 'Description', dataIndex: 'description', key: 'description' },
    { title: t('action') || 'Action', key: 'actions', align: 'center', width: 120 },
]

const form = useForm({
    id: null,
    name: '',
    description: ''
})

const showModal = (record = null) => {
    if (record) {
        form.id = record.id
        form.name = record.name
        form.description = record.description
    } else {
        form.reset()
        form.id = null
    }
    isModalVisible.value = true
}

const handleOk = () => {
    if (form.id) {
        form.put(route('lms.categories.update', form.id), {
            onSuccess: () => {
                isModalVisible.value = false
                message.success(t('msg_update_success') || 'Category updated successfully')
            }
        })
    } else {
        form.post(route('lms.categories.store'), {
            onSuccess: () => {
                isModalVisible.value = false
                message.success(t('msg_create_success') || 'Category created successfully')
            }
        })
    }
}

const deleteCategory = (id) => {
    form.delete(route('lms.categories.destroy', id), {
        onSuccess: () => message.success(t('msg_delete_success') || 'Category deleted successfully')
    })
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('book_categories')">
        <PageHeader :title="t('category_management')">
            <template #extra>
                <a-button type="primary" @click="showModal()" class="d-flex align-items-center gap-2">
                    <PlusOutlined /> {{ t('add_category') }}
                </a-button>
            </template>
        </PageHeader>

        <div class="container-fluid py-4">
            <a-card size="small" :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm border-0 rounded-4">
                <a-table 
                    :columns="columns" 
                    :dataSource="categories" 
                    row-key="id" 
                    size="middle"
                    :scroll="{ x: 'max-content' }"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'name'">
                            <div class="d-flex align-items-center gap-3 py-2 px-1">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                    <TagsOutlined class="fs-5" />
                                </div>
                                <span class="fw-bold text-dark">{{ record.name }}</span>
                            </div>
                        </template>
                        
                        <template v-else-if="column.key === 'description'">
                            <span class="text-muted small">{{ record.description || '-' }}</span>
                        </template>

                        <template v-else-if="column.key === 'actions'">
                            <div class="d-flex gap-2 justify-content-center py-2">
                                <BtnEdit @click="showModal(record)" size="small" />
                                <a-popconfirm :title="t('confirm_delete')" @confirm="deleteCategory(record.id)" placement="left">
                                    <BtnDelete size="small" />
                                </a-popconfirm>
                            </div>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>

        <!-- MODAL FOR CREATE/EDIT -->
        <a-modal
            v-model:open="isModalVisible"
            :title="form.id ? t('edit_category') : t('add_category')"
            @ok="handleOk"
            :confirm-loading="form.processing"
            class="rounded-4 overflow-hidden"
            :body-style="{ paddingTop: '12px' }"
            width="500px"
        >
            <a-form layout="vertical" class="px-2">
                <a-form-item :label="t('category_name')" required>
                    <a-input v-model:value="form.name" :placeholder="t('enter_category_name')" class="rounded-3" />
                </a-form-item>
                <a-form-item :label="t('description')" class="mb-0">
                    <a-textarea v-model:value="form.description" :placeholder="t('enter_category_description')" :rows="4" class="rounded-3" />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 12px; }
:deep(.ant-modal-content) { border-radius: 16px !important; overflow: hidden; }
:deep(.ant-modal-header) { margin-bottom: 0; padding: 20px 24px; border-bottom: 1px solid #f0f0f0; }
:deep(.ant-modal-body) { padding: 24px; }
</style>







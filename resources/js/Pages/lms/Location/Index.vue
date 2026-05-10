<script setup>
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    PlusOutlined, 
    EnvironmentOutlined,
    EditOutlined,
    DeleteOutlined,
    InfoCircleOutlined,
    HomeOutlined,
    BlockOutlined,
    ColumnHeightOutlined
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
    locations: Array
})

const isModalVisible = ref(false)

const columns = [
    { title: t('room') || 'Room', dataIndex: 'room', key: 'room' },
    { title: t('shelf') || 'Shelf', dataIndex: 'shelf', key: 'shelf' },
    { title: t('floor') || 'Floor', dataIndex: 'floor', key: 'floor' },
    { title: t('action') || 'Action', key: 'actions', align: 'center', width: 120 },
]

const form = useForm({
    id: null,
    room: '',
    shelf: '',
    floor: ''
})

const showModal = (record = null) => {
    if (record) {
        form.id = record.id
        form.room = record.room
        form.shelf = record.shelf
        form.floor = record.floor
    } else {
        form.reset()
        form.id = null
    }
    isModalVisible.value = true
}

const handleOk = () => {
    if (form.id) {
        form.put(route('lms.locations.update', form.id), {
            onSuccess: () => {
                isModalVisible.value = false
                message.success(t('msg_update_success') || 'Location updated successfully')
            }
        })
    } else {
        form.post(route('lms.locations.store'), {
            onSuccess: () => {
                isModalVisible.value = false
                message.success(t('msg_create_success') || 'Location created successfully')
            }
        })
    }
}

const deleteLocation = (id) => {
    form.delete(route('lms.locations.destroy', id), {
        onSuccess: () => message.success(t('msg_delete_success') || 'Location deleted successfully')
    })
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('book_locations')">
        <PageHeader :title="t('location_management')">
            <template #extra>
                <a-button type="primary" @click="showModal()" class="d-flex align-items-center gap-2">
                    <PlusOutlined /> {{ t('add_location') }}
                </a-button>
            </template>
        </PageHeader>

        <div class="container-fluid py-4">
            <a-card size="small" :body-style="{ padding: 0 }" class="overflow-hidden shadow-sm border-0 rounded-4">
                <a-table 
                    :columns="columns" 
                    :dataSource="locations" 
                    row-key="id" 
                    size="middle"
                    :scroll="{ x: 'max-content' }"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'room'">
                            <div class="d-flex align-items-center gap-3 py-2 px-1">
                                <div class="bg-success bg-opacity-10 text-success rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                    <HomeOutlined class="fs-5" />
                                </div>
                                <span class="fw-bold text-dark">{{ record.room }}</span>
                            </div>
                        </template>
                        
                        <template v-else-if="column.key === 'shelf'">
                            <div class="d-flex align-items-center gap-2 px-1">
                                <BlockOutlined class="text-muted opacity-50" />
                                <span class="text-secondary fw-medium">{{ record.shelf }}</span>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'floor'">
                            <a-tag color="orange" class="m-0 border-0 fw-black text-uppercase px-2 rounded-pill" style="font-size: 9px;">
                                {{ t('floor') }} {{ record.floor }}
                            </a-tag>
                        </template>

                        <template v-else-if="column.key === 'actions'">
                            <div class="d-flex gap-2 justify-content-center py-2">
                                <BtnEdit @click="showModal(record)" size="small" />
                                <a-popconfirm :title="t('confirm_delete')" @confirm="deleteLocation(record.id)" placement="left">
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
            :title="form.id ? t('edit_location') : t('add_location')"
            @ok="handleOk"
            :confirm-loading="form.processing"
            class="rounded-4 overflow-hidden"
            :body-style="{ paddingTop: '12px' }"
            width="500px"
        >
            <a-form layout="vertical" class="px-2">
                <div class="row g-3">
                    <div class="col-6">
                        <a-form-item :label="t('room')" required>
                            <a-input v-model:value="form.room" :placeholder="t('enter_room_placeholder')" class="rounded-3">
                                <template #prefix><HomeOutlined class="text-muted" /></template>
                            </a-input>
                        </a-form-item>
                    </div>
                    <div class="col-6">
                        <a-form-item :label="t('floor')" required>
                            <a-input v-model:value="form.floor" :placeholder="t('enter_floor_placeholder')" class="rounded-3">
                                <template #prefix><ColumnHeightOutlined class="text-muted" /></template>
                            </a-input>
                        </a-form-item>
                    </div>
                    <div class="col-12">
                        <a-form-item :label="t('shelf')" required class="mb-0">
                            <a-input v-model:value="form.shelf" :placeholder="t('enter_shelf_placeholder')" class="rounded-3">
                                <template #prefix><BlockOutlined class="text-muted" /></template>
                            </a-input>
                        </a-form-item>
                    </div>
                </div>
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







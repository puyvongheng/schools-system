<template>
    <AuthenticatedLayout :header-title="`គ្រប់គ្រងបន្ទប់សិក្សា៖ ${floor.name}`">
        <div class="room-page">
            <div class="page-header">
                <div class="header-info">
                    <h1 class="font-moul title">បញ្ជីបន្ទប់ (Room List)</h1>
                    <p class="subtitle">ជាន់៖ {{ floor.name }} (លេខ {{ floor.floor_number }}) | ប្លង់៖ {{ floor.width }}x{{ floor.height }}</p>
                </div>
                <div class="header-actions">
                    <a-button type="default" @click="() => router.visit(`/educational/room-management/buildings/${floor.building_id}/floors`)" class="back-btn">
                        <template #icon><ArrowLeftOutlined /></template>
                        ត្រឡប់ក្រោយ
                    </a-button>
                    <a-button type="primary" @click="openCreate" class="add-btn">
                        <template #icon><PlusOutlined /></template>
                        បន្ថែមបន្ទប់ថ្មី
                    </a-button>
                </div>
            </div>

            <!-- Room Grid -->
            <div v-if="rooms.length > 0" class="rooms-container">
                <div v-for="r in rooms" :key="r.id" class="room-card">
                    <div class="room-card-inner">
                        <div class="room-icon-box">
                            <AppstoreOutlined />
                        </div>
                        <div class="room-info">
                            <h3 class="room-name">{{ r.name }}</h3>
                            <div class="room-meta">
                                <span class="meta-item"><ExpandOutlined /> ទំហំ៖ {{ r.width }}x{{ r.height }}</span>
                                <span class="meta-item"><EnvironmentOutlined /> ទីតាំង៖ ({{ r.x }}, {{ r.y }})</span>
                            </div>
                        </div>
                        <div class="room-actions">
                            <a-button type="primary" ghost @click="openCanvas(r.id)">
                                <template #icon><FormatPainterOutlined /></template>
                                ប្លង់បន្ទប់
                            </a-button>
                            <a-button type="default" shape="circle" @click="openEdit(r)">
                                <template #icon><EditOutlined /></template>
                            </a-button>
                            <a-popconfirm title="តើអ្នកចង់លុບບន្ទប់នេះទេ?" @confirm="destroy(r.id)">
                                <a-button type="text" danger shape="circle">
                                    <template #icon><DeleteOutlined /></template>
                                </a-button>
                            </a-popconfirm>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="empty-state">
                <a-empty description="មិនទាន់មានបន្ទប់សិក្សាក្នុងជាន់នេះទេ" />
                <a-button type="primary" @click="openCreate" class="mt-4">បង្កើតបន្ទប់សិក្សា</a-button>
            </div>

            <!-- Modal -->
            <a-modal v-model:open="modalOpen" :title="isEdit ? 'កែសម្រួលបន្ទប់' : 'បង្កើតបន្ទប់ថ្មី'" @ok="submit" :confirmLoading="form.processing">
                <a-form layout="vertical">
                    <a-form-item label="ឈ្មោះបន្ទប់ (Room Name)" required>
                        <a-input v-model:value="form.name" placeholder="ឧទាហរណ៍៖ បន្ទប់ ២០១" />
                    </a-form-item>

                    <fieldset class="form-fieldset">
                        <legend>ទីតាំងលើប្លង់ (Coordinates)</legend>
                        <a-row :gutter="16">
                            <a-col :span="12">
                                <a-form-item label="អ័ក្ស X" required>
                                    <a-input-number v-model:value="form.x" :min="0" :max="floor.width - 1" class="w-full" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="12">
                                <a-form-item label="អ័ក្ស Y" required>
                                    <a-input-number v-model:value="form.y" :min="0" :max="floor.height - 1" class="w-full" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </fieldset>

                    <fieldset class="form-fieldset">
                        <legend>ទំហំបន្ទប់ (Dimensions)</legend>
                        <a-row :gutter="16">
                            <a-col :span="12">
                                <a-form-item label="ទទឹង (Width)" required>
                                    <a-input-number v-model:value="form.width" :min="1" :max="floor.width" class="w-full" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="12">
                                <a-form-item label="កម្ពស់ (Height)" required>
                                    <a-input-number v-model:value="form.height" :min="1" :max="floor.height" class="w-full" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </fieldset>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { message } from 'ant-design-vue'
import { 
    PlusOutlined, 
    ArrowLeftOutlined,
    AppstoreOutlined,
    ExpandOutlined,
    EnvironmentOutlined,
    EditOutlined,
    DeleteOutlined,
    FormatPainterOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    floor: Object,
    rooms: Array
})

const modalOpen = ref(false)
const isEdit = ref(false)
const editingId = ref(null)

const form = useForm({
    floor_id: props.floor.id,
    name: '',
    x: 0,
    y: 0,
    width: 2,
    height: 2
})

const openCreate = () => {
    isEdit.value = false
    editingId.value = null
    form.reset()
    form.floor_id = props.floor.id
    modalOpen.value = true
}

const openEdit = (record) => {
    isEdit.value = true
    editingId.value = record.id
    form.name = record.name
    form.x = record.x
    form.y = record.y
    form.width = record.width
    form.height = record.height
    modalOpen.value = true
}

const submit = () => {
    if (isEdit.value) {
        form.put(`/educational/room-management/rooms/${editingId.value}`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានកែសម្រួលដោយជោគជ័យ')
            }
        })
    } else {
        form.post(`/educational/room-management/rooms`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានបង្កើតបន្ទប់ថ្មីដោយជោគជ័យ')
            }
        })
    }
}

const destroy = (id) => {
    router.delete(`/educational/room-management/rooms/${id}`, {
        onSuccess: () => message.success('បានលុបបន្ទប់រួចរាល់')
    })
}

const openCanvas = (roomId) => {
    router.visit(`/educational/room-management/rooms/${roomId}/canvas`)
}
</script>

<style scoped>
.room-page {
    padding: 32px;
    background-color: #f8fafc;
    min-height: calc(100vh - 64px);
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 40px;
}

.font-moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
.title { font-size: 24px; color: #1e3a8a; margin: 0; }
.subtitle { color: #64748b; font-size: 14px; margin-top: 4px; }

.header-actions { display: flex; gap: 12px; }
.add-btn, .back-btn { height: 44px; padding: 0 20px; border-radius: 10px; font-weight: 600; }

.rooms-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(450px, 1fr));
    gap: 16px;
}

.room-card {
    background: white;
    border-radius: 16px;
    padding: 20px;
    border: 1px solid #f1f5f9;
    transition: all 0.3s ease;
}

.room-card:hover {
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    border-color: #3b82f6;
    transform: translateY(-4px);
}

.room-card-inner {
    display: flex;
    align-items: center;
    gap: 20px;
}

.room-icon-box {
    width: 50px;
    height: 50px;
    background: #eff6ff;
    color: #3b82f6;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.room-info { flex: 1; }
.room-name { font-size: 16px; font-weight: 700; color: #1e293b; margin: 0; }
.room-meta { display: flex; gap: 16px; margin-top: 6px; }
.meta-item { font-size: 11px; color: #94a3b8; font-weight: 600; display: flex; align-items: center; gap: 4px; }

.room-actions { display: flex; gap: 8px; }

.form-fieldset {
    border: 1px solid #f1f5f9;
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 16px;
}

.form-fieldset legend {
    font-size: 12px;
    font-weight: 700;
    color: #3b82f6;
    padding: 0 8px;
    width: auto;
    margin-bottom: 0;
}

.empty-state {
    background: white;
    padding: 100px;
    border-radius: 32px;
    text-align: center;
    border: 2px dashed #f1f5f9;
}

.w-full { width: 100%; }

@media (max-width: 600px) {
    .rooms-container { grid-template-columns: 1fr; }
    .room-card-inner { flex-direction: column; align-items: flex-start; }
}
</style>

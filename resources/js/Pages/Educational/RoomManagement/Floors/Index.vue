<template>
    <AuthenticatedLayout :header-title="`គ្រប់គ្រងជាន់នៃអគារ៖ ${building.name}`">
        <div class="floor-page">
            <div class="page-header">
                <div class="header-info">
                    <h1 class="font-moul title">បញ្ជីជាន់ (Floor List)</h1>
                    <p class="subtitle">អគារ៖ {{ building.name }} | លេខសម្គាល់៖ #{{ building.id }}</p>
                </div>
                <div class="header-actions">
                    <a-button type="default" @click="() => router.visit('/educational/room-management/buildings')" class="back-btn">
                        <template #icon><ArrowLeftOutlined /></template>
                        ត្រឡប់ក្រោយ
                    </a-button>
                    <a-button type="primary" @click="openCreate" class="add-btn">
                        <template #icon><PlusOutlined /></template>
                        បន្ថែមជាន់ថ្មី
                    </a-button>
                </div>
            </div>

            <!-- Floor Grid -->
            <div v-if="floors.length > 0" class="floors-container">
                <div v-for="f in sortedFloors" :key="f.id" class="floor-row">
                    <div class="floor-visual">
                        <div class="floor-stack-icon" :style="{ opacity: 0.1 + (f.floor_number * 0.1) }">
                            <BuildOutlined />
                        </div>
                        <div class="floor-id-badge">F{{ f.floor_number }}</div>
                    </div>
                    
                    <div class="floor-content">
                        <div class="floor-main">
                            <h3 class="floor-name">{{ f.name }}</h3>
                            <div class="floor-meta">
                                <span class="meta-tag"><TableOutlined /> Grid: {{ f.width }} × {{ f.height }}</span>
                                <span class="meta-tag" v-if="f.description">{{ f.description }}</span>
                            </div>
                        </div>

                        <div class="floor-stats">
                            <div class="stat-box">
                                <span class="stat-val">{{ f.rooms_count }}</span>
                                <span class="stat-lab">Rooms</span>
                            </div>
                        </div>

                        <div class="floor-actions">
                            <a-tooltip title="គ្រប់គ្រងបន្ទប់">
                                <a-button type="primary" shape="circle" @click="viewRooms(f.id)">
                                    <template #icon><AppstoreOutlined /></template>
                                </a-button>
                            </a-tooltip>
                            <a-tooltip title="កែសម្រួល">
                                <a-button type="default" shape="circle" @click="openEdit(f)">
                                    <template #icon><EditOutlined /></template>
                                </a-button>
                            </a-tooltip>
                            <a-popconfirm title="តើអ្នកពិតជាចង់លុបជាន់នេះមែនទេ?" @confirm="destroy(f.id)">
                                <a-button type="text" danger shape="circle">
                                    <template #icon><DeleteOutlined /></template>
                                </a-button>
                            </a-popconfirm>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="empty-state">
                <a-empty description="មិនទាន់មានជាន់នៅឡើយទេ" />
                <a-button type="primary" @click="openCreate" class="mt-4">បង្កើតជាន់ដំបូង</a-button>
            </div>

            <!-- Modal -->
            <a-modal v-model:open="modalOpen" :title="isEdit ? 'កែសម្រួលជាន់' : 'បន្ថែមជាន់ថ្មី'" @ok="submit" :confirmLoading="form.processing">
                <a-form layout="vertical">
                    <a-row :gutter="16">
                        <a-col :span="16">
                            <a-form-item label="ឈ្មោះជាន់ (Floor Name)" required>
                                <a-input v-model:value="form.name" placeholder="ឧទាហរណ៍៖ ជាន់ទី ១" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="8">
                            <a-form-item label="លេខជាន់ (Floor #)" required>
                                <a-input-number v-model:value="form.floor_number" class="w-full" />
                            </a-form-item>
                        </a-col>
                    </a-row>

                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="ទទឹងក្រឡា (Grid Width)" required>
                                <a-input-number v-model:value="form.width" :min="2" :max="50" class="w-full" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="កម្ពស់ក្រឡា (Grid Height)" required>
                                <a-input-number v-model:value="form.height" :min="2" :max="50" class="w-full" />
                            </a-form-item>
                        </a-col>
                    </a-row>

                    <a-form-item label="ការពិពណ៌នា">
                        <a-textarea v-model:value="form.description" :rows="3" />
                    </a-form-item>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { message } from 'ant-design-vue'
import { 
    PlusOutlined, 
    ArrowLeftOutlined,
    BuildOutlined,
    EditOutlined,
    DeleteOutlined,
    AppstoreOutlined,
    TableOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    building: Object,
    floors: Array
})

const sortedFloors = computed(() => [...props.floors].sort((a, b) => b.floor_number - a.floor_number))

const modalOpen = ref(false)
const isEdit = ref(false)
const editingId = ref(null)

const form = useForm({
    building_id: props.building.id,
    name: '',
    floor_number: 1,
    width: 10,
    height: 10,
    description: ''
})

const openCreate = () => {
    isEdit.value = false
    editingId.value = null
    form.reset()
    form.building_id = props.building.id
    modalOpen.value = true
}

const openEdit = (record) => {
    isEdit.value = true
    editingId.value = record.id
    form.name = record.name
    form.floor_number = record.floor_number
    form.width = record.width
    form.height = record.height
    form.description = record.description
    modalOpen.value = true
}

const submit = () => {
    if (isEdit.value) {
        form.put(`/educational/room-management/floors/${editingId.value}`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានកែសម្រួលដោយជោគជ័យ')
            }
        })
    } else {
        form.post(`/educational/room-management/floors`, {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានបន្ថែមជាន់ថ្មីដោយជោគជ័យ')
            }
        })
    }
}

const destroy = (id) => {
    router.delete(`/educational/room-management/floors/${id}`, {
        onSuccess: () => message.success('បានលុបជាន់រួចរាល់')
    })
}

const viewRooms = (floorId) => {
    router.visit(`/educational/room-management/floors/${floorId}/rooms`)
}
</script>

<style scoped>
.floor-page {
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

/* Floors Container */
.floors-container {
    display: flex;
    flex-direction: column;
    gap: 16px;
    max-width: 1000px;
}

.floor-row {
    background: white;
    border-radius: 20px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 24px;
    transition: all 0.3s ease;
    border: 1px solid #f1f5f9;
}

.floor-row:hover {
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    transform: translateX(8px);
    border-color: #3b82f6;
}

.floor-visual {
    width: 80px;
    height: 80px;
    background: #f8fafc;
    border-radius: 16px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    position: relative;
    color: #3b82f6;
}

.floor-stack-icon { font-size: 32px; }
.floor-id-badge {
    position: absolute;
    bottom: -8px;
    background: #3b82f6;
    color: white;
    font-size: 10px;
    font-weight: 800;
    padding: 2px 8px;
    border-radius: 999px;
    box-shadow: 0 4px 6px rgba(59, 130, 246, 0.3);
}

.floor-content {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 32px;
}

.floor-main { flex: 1; }
.floor-name { font-size: 18px; font-weight: 700; color: #1e293b; margin: 0; }
.floor-meta { display: flex; gap: 12px; margin-top: 6px; }
.meta-tag { font-size: 11px; color: #94a3b8; font-weight: 600; text-transform: uppercase; display: flex; align-items: center; gap: 4px; }

.floor-stats {
    background: #f8fafc;
    padding: 12px 20px;
    border-radius: 12px;
    min-width: 100px;
    text-align: center;
}

.stat-val { font-size: 20px; font-weight: 800; color: #1e3a8a; display: block; line-height: 1; }
.stat-lab { font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700; }

.floor-actions { display: flex; gap: 10px; }

.empty-state {
    background: white;
    padding: 100px;
    border-radius: 32px;
    text-align: center;
    border: 2px dashed #f1f5f9;
}

.w-full { width: 100%; }
</style>

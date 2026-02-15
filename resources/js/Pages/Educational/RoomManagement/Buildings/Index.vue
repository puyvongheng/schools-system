<template>
    <AuthenticatedLayout header-title="គ្រប់គ្រងអគារ និងបន្ទប់ (Building & Room Management)">
        <div class="building-page">
            <div class="page-header">
                <div class="header-info">
                    <h1 class="font-moul title">បញ្ជីអគារសិក្សា</h1>
                    <p class="subtitle">គ្រប់គ្រងអគារ ជាន់ និងបន្ទប់សិក្សាក្នុងសាកលវិទ្យាល័យ</p>
                </div>
                <a-button type="primary" size="large" @click="openCreate" class="add-btn">
                    <template #icon><PlusOutlined /></template>
                    បន្ថែមអគារថ្មី
                </a-button>
            </div>

            <!-- Stats Bar -->
            <div class="stats-bar">
                <div class="stat-item">
                    <div class="stat-icon blue"><HomeOutlined /></div>
                    <div class="stat-content">
                        <span class="stat-value">{{ buildings.length }}</span>
                        <span class="stat-label">Total Buildings</span>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon purple"><BuildOutlined /></div>
                    <div class="stat-content">
                        <span class="stat-value">{{ totalFloors }}</span>
                        <span class="stat-label">Total Floors</span>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon green"><AppstoreOutlined /></div>
                    <div class="stat-content">
                        <span class="stat-value">{{ totalRooms }}</span>
                        <span class="stat-label">Total Rooms</span>
                    </div>
                </div>
            </div>

            <!-- Buildings Grid -->
            <div v-if="buildings.length > 0" class="buildings-grid">
                <div v-for="b in buildings" :key="b.id" class="building-card">
                    <div class="card-overlay"></div>
                    <div class="card-content">
                        <div class="card-top">
                            <div class="building-icon">
                                <BankOutlined />
                            </div>
                            <div class="building-main-info">
                                <h3 class="building-name">{{ b.name }}</h3>
                                <p class="building-address" v-if="b.address">
                                    <EnvironmentOutlined /> {{ b.address }}
                                </p>
                            </div>
                            <div class="action-dropdown">
                                <a-dropdown :trigger="['click']">
                                    <a-button type="text" shape="circle"><MoreOutlined /></a-button>
                                    <template #overlay>
                                        <a-menu>
                                            <a-menu-item key="edit" @click="openEdit(b)">
                                                <template #icon><EditOutlined /></template> កែសម្រួល
                                            </a-menu-item>
                                            <a-menu-divider />
                                            <a-menu-item key="delete" @click="confirmDelete(b.id)" danger>
                                                <template #icon><DeleteOutlined /></template> លុបចេញ
                                            </a-menu-item>
                                        </a-menu>
                                    </template>
                                </a-dropdown>
                            </div>
                        </div>

                        <div class="building-desc" v-if="b.description">
                            {{ b.description }}
                        </div>

                        <div class="building-stats">
                            <div class="b-stat">
                                <span class="b-stat-val">{{ b.floors_count }}</span>
                                <span class="b-stat-lab">Floors</span>
                            </div>
                            <div class="b-stat">
                                <span class="b-stat-val">{{ b.rooms_count }}</span>
                                <span class="b-stat-lab">Rooms</span>
                            </div>
                        </div>

                        <div class="card-footer">
                            <a-button type="primary" ghost block @click="viewOverview(b.id)">
                                <template #icon><EyeOutlined /></template>
                                មើលទិដ្ឋភាពទូទៅ
                            </a-button>
                            <a-button type="default" block @click="viewFloors(b.id)">
                                <template #icon><ApartmentOutlined /></template>
                                គ្រប់គ្រងជាន់
                            </a-button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="empty-state">
                <div class="empty-illustration">
                    <BankOutlined style="font-size: 64px; opacity: 0.1;" />
                </div>
                <h3>មិនទាន់មានអគារនៅឡើយទេ</h3>
                <p>សូមចុចប៊ូតុងខាងលើដើម្បីចាប់ផ្តើមបន្ថែមអគារដំបូងរបស់អ្នក</p>
            </div>

            <!-- Modal -->
            <a-modal v-model:open="modalOpen" :title="isEdit ? 'កែសម្រួលអគារ' : 'បន្ថែមអគារថ្មី'" @ok="submit" :confirmLoading="form.processing">
                <a-form layout="vertical">
                    <a-form-item label="ឈ្មោះអគារ (Building Name)" required>
                        <a-input v-model:value="form.name" placeholder="ឧទាហរណ៍៖ អគារ A" />
                    </a-form-item>
                    
                    <a-row :gutter="16">
                        <a-col :span="12">
                            <a-form-item label="ចំនួនជាន់ (Floors)" required>
                                <a-input-number v-model:value="form.floors" :min="1" :max="50" class="w-full" />
                            </a-form-item>
                        </a-col>
                        <a-col :span="12">
                            <a-form-item label="អាសយដ្ឋាន (Address)">
                                <a-input v-model:value="form.address" placeholder="ទីតាំងអគារ..." />
                            </a-form-item>
                        </a-col>
                    </a-row>

                    <a-form-item label="ការពិពណ៌នា (Description)">
                        <a-textarea v-model:value="form.description" :rows="3" placeholder="ព័ត៌មានបន្ថែមអំពីអគារ..." />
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
import { Modal, message } from 'ant-design-vue'
import { 
    PlusOutlined, 
    HomeOutlined, 
    BuildOutlined, 
    AppstoreOutlined, 
    BankOutlined, 
    EnvironmentOutlined,
    MoreOutlined,
    EditOutlined,
    DeleteOutlined,
    EyeOutlined,
    ApartmentOutlined
} from '@ant-design/icons-vue'

const props = defineProps({
    buildings: Array
})

const totalFloors = computed(() => props.buildings.reduce((acc, b) => acc + (b.floors_count || 0), 0))
const totalRooms = computed(() => props.buildings.reduce((acc, b) => acc + (b.rooms_count || 0), 0))

const modalOpen = ref(false)
const isEdit = ref(false)
const editingId = ref(null)

const form = useForm({
    name: '',
    address: '',
    floors: 1,
    description: ''
})

const openCreate = () => {
    isEdit.value = false
    editingId.value = null
    form.reset()
    modalOpen.value = true
}

const openEdit = (record) => {
    isEdit.value = true
    editingId.value = record.id
    form.name = record.name
    form.address = record.address
    form.floors = record.floors
    form.description = record.description
    modalOpen.value = true
}

const submit = () => {
    if (isEdit.value) {
        form.put(route('educational.room-management.buildings.update', editingId.value), {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានកែសម្រួលអគារដោយជោគជ័យ')
            }
        })
    } else {
        form.post(route('educational.room-management.buildings.store'), {
            onSuccess: () => {
                modalOpen.value = false
                message.success('បានបន្ថែមអគារថ្មីដោយជោគជ័យ')
            }
        })
    }
}

const confirmDelete = (id) => {
    Modal.confirm({
        title: 'តើអ្នកពិតជាចង់លុបអគារនេះមែនទេ?',
        content: 'រាល់ទិន្នន័យជាន់ និងបន្ទប់ក្នុងអគារនេះនឹងត្រូវបានប៉ះពាល់។',
        okText: 'លុបចេញ',
        okType: 'danger',
        cancelText: 'បោះបង់',
        onOk() {
            router.delete(route('educational.room-management.buildings.destroy', id), {
                onSuccess: () => message.success('បានលុបអគាររួចរាល់')
            })
        }
    })
}

const viewFloors = (id) => router.visit(route('educational.room-management.buildings.floors.index', id))
const viewOverview = (id) => router.visit(route('educational.room-management.buildings.overview', id))

// Polyfill for route if not globally available, though it should be in this project
const route = (name, params) => {
    // Basic route mapper based on the RoomManagement.php routes
    if (name === 'educational.room-management.buildings.store') return '/educational/room-management/buildings';
    if (name === 'educational.room-management.buildings.update') return `/educational/room-management/buildings/${params}`;
    if (name === 'educational.room-management.buildings.destroy') return `/educational/room-management/buildings/${params}`;
    if (name === 'educational.room-management.buildings.floors.index') return `/educational/room-management/buildings/${params}/floors`;
    if (name === 'educational.room-management.buildings.overview') return `/educational/room-management/buildings/${params}/overview`;
    return '#';
}
</script>

<style scoped>
.building-page {
    padding: 32px;
    background-color: #f8fafc;
    min-height: calc(100vh - 64px);
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 32px;
}

.font-moul { font-family: 'Moul', 'Khmer OS Muol Light', serif; }
.title { font-size: 28px; color: #1e3a8a; margin: 0; }
.subtitle { color: #64748b; font-size: 14px; margin-top: 4px; }

.add-btn {
    height: 48px;
    padding: 0 24px;
    border-radius: 12px;
    font-weight: 600;
    box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.2);
}

/* Stats Bar */
.stats-bar {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
    margin-bottom: 40px;
}

.stat-item {
    background: white;
    padding: 24px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.stat-icon.blue { background: #eff6ff; color: #2563eb; }
.stat-icon.purple { background: #f5f3ff; color: #7c3aed; }
.stat-icon.green { background: #ecfdf5; color: #10b981; }

.stat-value { font-size: 24px; font-weight: 800; color: #1e293b; display: block; line-height: 1; }
.stat-label { font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase; }

/* Buildings Grid */
.buildings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 24px;
}

.building-card {
    background: white;
    border-radius: 24px;
    padding: 24px;
    position: relative;
    overflow: hidden;
    transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
    border: 1px solid #f1f5f9;
}

.building-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08);
    border-color: #3b82f6;
}

.card-top {
    display: flex;
    gap: 16px;
    margin-bottom: 20px;
    position: relative;
    z-index: 2;
}

.building-icon {
    width: 56px;
    height: 56px;
    background: #f8fafc;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    color: #3b82f6;
    transition: transform 0.5s ease;
}

.building-card:hover .building-icon {
    transform: scale(1.1) rotate(-5deg);
    background: #3b82f6;
    color: white;
}

.building-main-info { flex: 1; }
.building-name { font-size: 18px; font-weight: 700; color: #1e293b; margin: 0; }
.building-address { font-size: 12px; color: #94a3b8; margin-top: 4px; }

.building-desc {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 24px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    height: 40px;
}

.building-stats {
    display: flex;
    gap: 24px;
    margin-bottom: 24px;
    padding: 16px;
    background: #f8fafc;
    border-radius: 16px;
}

.b-stat { display: flex; flex-direction: column; }
.b-stat-val { font-size: 18px; font-weight: 800; color: #1e3a8a; }
.b-stat-lab { font-size: 10px; color: #94a3b8; text-transform: uppercase; font-weight: 700; }

.card-footer {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.card-footer .ant-btn {
    border-radius: 10px;
    height: 40px;
    font-weight: 600;
}

.empty-state {
    text-align: center;
    padding: 80px 0;
    background: white;
    border-radius: 32px;
    border: 2px dashed #f1f5f9;
}

.w-full { width: 100%; }

@media (max-width: 1024px) {
    .stats-bar { grid-template-columns: 1fr; }
    .buildings-grid { grid-template-columns: 1fr; }
}
</style>

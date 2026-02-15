<template>
    <AuthenticatedLayout header-title="គ្រប់គ្រងប្រភេទបរិក្ខារ (Item Types & Inventory)">
        <div class="items-page">
            <div class="page-header">
                <div class="header-info">
                    <h1 class="font-moul title">ប្រភេទបរិក្ខារ</h1>
                    <p class="subtitle">កំណត់ប្រភេទសម្ភារៈ និងរូបតំណាងសម្រាប់ប្រើប្រាស់ក្នុងបន្ទង់សិក្សា</p>
                </div>
                <div class="header-actions">
                    <a-button type="default" @click="goBack" class="back-btn">
                        <template #icon><ArrowLeftOutlined /></template> ត្រឡប់ក្រោយ
                    </a-button>
                    <a-button type="primary" @click="openTypeCreate" class="add-btn">
                        <template #icon><PlusOutlined /></template> បន្ថែមប្រភេទថ្មី
                    </a-button>
                </div>
            </div>

            <div class="items-grid">
                <div v-for="t in itemTypes" :key="t.id" class="item-type-card">
                    <div class="card-glow"></div>
                    <div class="type-icon-wrapper">
                        <div v-if="t.icon && t.icon.startsWith('http')" class="custom-icon">
                            <img :src="t.icon" :alt="t.name" />
                        </div>
                        <div v-else class="text-icon">
                            {{ t.icon || '📦' }}
                        </div>
                    </div>
                    <div class="type-info">
                        <h3 class="type-name">{{ t.name }}</h3>
                        <p class="type-id">ID: #{{ t.id }}</p>
                    </div>
                    <div class="type-actions">
                        <a-button type="link" @click="editType(t)"><EditOutlined /></a-button>
                        <a-popconfirm title="លុបប្រភេទនេះ?" @confirm="destroyType(t.id)">
                            <a-button type="link" danger><DeleteOutlined /></a-button>
                        </a-popconfirm>
                    </div>
                </div>
            </div>

            <div v-if="itemTypes.length === 0" class="empty-state">
                <a-empty description="មិនទាន់មានប្រភេទបរិក្ខារ" />
            </div>

            <!-- Modal -->
            <a-modal v-model:open="typeModal" :title="isTypeEdit ? 'កែសម្រួលប្រភេទបរិក្ខារ' : 'បន្ថែមប្រភេទថ្មី'" @ok="submitType">
                <a-form layout="vertical">
                    <a-form-item label="ឈ្មោះប្រភេទ (Type Name)" required>
                        <a-input v-model:value="typeForm.name" placeholder="ឧទាហរណ៍៖ កៅអី, តុ, កុំព្យូទ័រ..." />
                    </a-form-item>
                    <a-form-item label="រូបតំណាង ឬ URL រូបភាព (Icon/Emoji/URL)">
                        <a-input v-model:value="typeForm.icon" placeholder="ឧទាហរណ៍៖ 🪑 ឬ https://example.com/icon.png" />
                        <template #extra>
                            <span class="text-xs text-gray-400">អ្នកអាចប្រើ Emoji ឬ Link រូបភាពផ្ទាល់ខ្លួន</span>
                        </template>
                    </a-form-item>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { message } from 'ant-design-vue'
import { 
    PlusOutlined, 
    ArrowLeftOutlined, 
    EditOutlined, 
    DeleteOutlined 
} from '@ant-design/icons-vue'

const props = defineProps({
    item_types: Array,
})

const itemTypes = ref(props.item_types || [])
const typeModal = ref(false)
const isTypeEdit = ref(false)
const editingTypeId = ref(null)
const typeForm = ref({ name: '', icon: '' })

const goBack = () => window.history.back()

const openTypeCreate = () => {
    isTypeEdit.value = false
    editingTypeId.value = null
    typeForm.value = { name: '', icon: '' }
    typeModal.value = true
}

const editType = (t) => {
    isTypeEdit.value = true
    editingTypeId.value = t.id
    typeForm.value = { name: t.name, icon: t.icon }
    typeModal.value = true
}

const submitType = () => {
    if (!typeForm.value.name) return message.error('សូមបញ្ចូលឈ្មោះប្រភេទ')
    
    if (isTypeEdit.value) {
        router.put(`/educational/room-management/item-types/${editingTypeId.value}`, typeForm.value, {
            onSuccess: () => {
                typeModal.value = false
                message.success('បានកែសម្រួលដោយជោគជ័យ')
            }
        })
    } else {
        router.post(`/educational/room-management/item-types`, typeForm.value, {
            onSuccess: () => {
                typeModal.value = false
                message.success('បានបន្ថែមប្រភេទថ្មី')
            }
        })
    }
}

const destroyType = (id) => {
    router.delete(`/educational/room-management/item-types/${id}`, {
        onSuccess: () => message.success('បានលុបរួចរាល់')
    })
}
</script>

<style scoped>
.items-page {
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

.items-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}

.item-type-card {
    background: white;
    border-radius: 20px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    position: relative;
    overflow: hidden;
    border: 1px solid #f1f5f9;
    transition: all 0.3s ease;
}

.item-type-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.05);
    border-color: #3b82f6;
}

.card-glow {
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(59, 130, 246, 0.03) 0%, transparent 70%);
    pointer-events: none;
}

.type-icon-wrapper {
    width: 64px;
    height: 64px;
    background: #f8fafc;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 16px;
    font-size: 32px;
}

.custom-icon img {
    width: 44px;
    height: 44px;
    object-fit: contain;
}

.type-info { flex: 1; }
.type-name { font-size: 18px; font-weight: 700; color: #1e293b; margin: 0; }
.type-id { font-size: 11px; color: #94a3b8; margin-top: 4px; font-weight: 600; }

.type-actions {
    margin-top: 20px;
    display: flex;
    gap: 8px;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.item-type-card:hover .type-actions {
    opacity: 1;
}

.empty-state {
    padding: 100px;
    background: white;
    border-radius: 32px;
}
</style>

<template>
    <AuthenticatedLayout>
        <div class="p-6">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800">Shops Management</h2>
                    <p class="text-gray-500">Overview and control of all ecosystem storefronts</p>
                </div>
                <a-button type="primary" size="large" @click="openCreateModal" class="flex items-center gap-2">
                    <template #icon><PlusOutlined /></template>
                    Create New Shop
                </a-button>
            </div>

            <!-- Stats Bar -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <a-card v-for="stat in stats" :key="stat.label" :bordered="false" class="shadow-sm">
                    <div class="flex items-center gap-4">
                        <div class="p-3 rounded-lg" :style="{ background: stat.bg }">
                            <component :is="stat.icon" :style="{ color: stat.color, fontSize: '24px' }" />
                        </div>
                        <div>
                            <div class="text-gray-400 text-sm">{{ stat.label }}</div>
                            <div class="text-xl font-bold">{{ stat.value }}</div>
                        </div>
                    </div>
                </a-card>
            </div>

            <!-- Shop Table -->
            <a-card :bordered="false" class="shadow-sm overflow-hidden">
                <template #title>
                    <div class="flex items-center gap-4">
                        <a-input-search
                            v-model:value="search"
                            placeholder="Search by name, slug or owner..."
                            style="width: 300px"
                            @search="onSearch"
                        />
                        <a-radio-group v-model:value="filterType" button-style="solid">
                            <a-radio-button value="all">All</a-radio-button>
                            <a-radio-button value="system">System Only</a-radio-button>
                            <a-radio-button value="merchant">Merchants</a-radio-button>
                        </a-radio-group>
                    </div>
                </template>

                <a-table
                    :columns="columns"
                    :data-source="filteredShops"
                    :loading="loading"
                    row-key="id"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'shop'">
                            <div class="flex items-center gap-3">
                                <a-avatar :src="record.logo ? '/storage/' + record.logo : null" size="large">
                                    <template #icon><ShopOutlined /></template>
                                </a-avatar>
                                <div>
                                    <div class="font-bold">{{ record.name }}</div>
                                    <div class="text-xs text-secondary">{{ record.slug }}</div>
                                </div>
                            </div>
                        </template>

                        <template v-else-if="column.key === 'owner'">
                            <div v-if="record.user_id" class="flex items-center gap-2">
                                <UserOutlined /> {{ record.user?.name || 'User #' + record.user_id }}
                            </div>
                            <a-tag v-else color="purple">System Store</a-tag>
                        </template>

                        <template v-else-if="column.key === 'status'">
                            <a-tag :color="record.status === 'active' ? 'success' : 'warning'">
                                {{ record.status.toUpperCase() }}
                            </a-tag>
                        </template>

                        <template v-else-if="column.key === 'actions'">
                            <a-space>
                                <a-button size="small" @click="handleSwitch(record)">
                                    <template #icon><SwapOutlined /></template> Manage
                                </a-button>
                                <a-button size="small" type="link" @click="handleEdit(record)">Edit</a-button>
                            </a-space>
                        </template>
                    </template>
                </a-table>
            </a-card>

            <!-- Create/Edit Modal -->
            <a-modal
                v-model:open="modal.open"
                :title="modal.isEdit ? 'Edit Shop' : 'Create New Shop'"
                @ok="handleSubmit"
                :confirmLoading="submitting"
            >
                <a-form layout="vertical" class="mt-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <a-form-item label="Shop Name" required>
                            <a-input v-model:value="form.name" placeholder="e.g. Official Mall" />
                        </a-form-item>
                        <a-form-item label="Custom Slug (Optional)">
                            <a-input v-model:value="form.slug" placeholder="e.g. official-mall" />
                        </a-form-item>
                    </div>

                    <a-form-item label="Description">
                        <a-textarea v-model:value="form.description" rows="3" />
                    </a-form-item>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <a-form-item label="Shop Type">
                            <a-select v-model:value="form.shop_type">
                                <a-select-option value="standard">Standard Merchant</a-select-option>
                                <a-select-option value="mall">Mall / Premium Store</a-select-option>
                            </a-select>
                        </a-form-item>
                        <a-form-item label="Status">
                            <a-select v-model:value="form.status">
                                <a-select-option value="active">Active</a-select-option>
                                <a-select-option value="inactive">Inactive</a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>

                    <a-form-item label="Ownership Type">
                        <a-radio-group v-model:value="form.isSystem" :disabled="modal.isEdit">
                            <a-radio :value="true">System Store (No Owner)</a-radio>
                            <a-radio :value="false">Linked to My Account</a-radio>
                        </a-radio-group>
                    </a-form-item>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <a-form-item label="Logo">
                            <a-upload
                                list-type="picture-card"
                                :file-list="fileList.logo"
                                :before-upload="(f) => beforeUpload(f, 'logo')"
                                @remove="() => handleRemove('logo')"
                            >
                                <div v-if="fileList.logo.length < 1">
                                    <PlusOutlined />
                                    <div style="margin-top: 8px">Logo</div>
                                </div>
                            </a-upload>
                        </a-form-item>
                        <a-form-item label="Banner">
                            <a-upload
                                list-type="picture-card"
                                :file-list="fileList.banner"
                                :before-upload="(f) => beforeUpload(f, 'banner')"
                                @remove="() => handleRemove('banner')"
                            >
                                <div v-if="fileList.banner.length < 1">
                                    <PlusOutlined />
                                    <div style="margin-top: 8px">Banner</div>
                                </div>
                            </a-upload>
                        </a-form-item>
                    </div>
                </a-form>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, computed, onMounted } from 'vue'
import { 
    PlusOutlined, ShopOutlined, UserOutlined, 
    SwapOutlined, StarOutlined, GlobalOutlined, 
    CheckCircleOutlined, ClockCircleOutlined 
} from '@ant-design/icons-vue'
import axios from 'axios'
import { message } from 'ant-design-vue'

const shops = ref([])
const loading = ref(false)
const search = ref('')
const filterType = ref('all')

const columns = [
    { title: 'Shop Detail', key: 'shop' },
    { title: 'Owner', key: 'owner' },
    { title: 'Status', key: 'status' },
    { title: 'Actions', key: 'actions', align: 'right' }
]

const stats = computed(() => {
    return [
        { label: 'Total Shops', value: shops.value.length, icon: ShopOutlined, color: '#1890ff', bg: '#e6f7ff' },
        { label: 'System Stores', value: shops.value.filter(s => !s.user_id).length, icon: GlobalOutlined, color: '#722ed1', bg: '#f9f0ff' },
        { label: 'Active', value: shops.value.filter(s => s.status === 'active').length, icon: CheckCircleOutlined, color: '#52c41a', bg: '#f6ffed' },
        { label: 'Inactive', value: shops.value.filter(s => s.status === 'inactive').length, icon: ClockCircleOutlined, color: '#faad14', bg: '#fff7e6' },
    ]
})

const fetchShops = async () => {
    loading.value = true
    try {
        const res = await axios.get('/shops/my')
        shops.value = res.data.shops
    } catch (e) {
        message.error('Failed to load shops')
    } finally {
        loading.value = false
    }
}

onMounted(fetchShops)

const filteredShops = computed(() => {
    let list = shops.value
    if (filterType.value === 'system') list = list.filter(s => !s.user_id)
    if (filterType.value === 'merchant') list = list.filter(s => s.user_id)
    if (search.value) {
        const q = search.value.toLowerCase()
        list = list.filter(s => s.name.toLowerCase().includes(q) || s.slug.toLowerCase().includes(q))
    }
    return list
})

// MODAL & FORM
const modal = ref({ open: false, isEdit: false, id: null })
const submitting = ref(false)
const form = ref({ name: '', slug: '', description: '', shop_type: 'standard', isSystem: true, status: 'active' })
const fileList = ref({ logo: [], banner: [] })

const beforeUpload = (file, type) => {
    fileList.value[type] = [file]
    return false
}

const handleRemove = (type) => {
    fileList.value[type] = []
}

const openCreateModal = () => {
    modal.value = { open: true, isEdit: false, id: null }
    form.value = { name: '', slug: '', description: '', shop_type: 'standard', isSystem: true, status: 'active' }
    fileList.value = { logo: [], banner: [] }
}

const handleEdit = (record) => {
    modal.value = { open: true, isEdit: true, id: record.id }
    form.value = { 
        name: record.name, 
        slug: record.slug,
        description: record.description, 
        shop_type: record.shop_type || 'standard',
        isSystem: !record.user_id,
        status: record.status 
    }
    fileList.value = { logo: [], banner: [] }
}

const handleSubmit = async () => {
    if (!form.value.name) return message.warning('Name is required')
    submitting.value = true
    try {
        const formData = new FormData()
        formData.append('name', form.value.name)
        formData.append('slug', form.value.slug || '')
        formData.append('description', form.value.description || '')
        formData.append('shop_type', form.value.shop_type)
        formData.append('system_store', form.value.isSystem ? 1 : 0)
        formData.append('status', form.value.status)

        if (fileList.value.logo.length > 0) {
            formData.append('logo', fileList.value.logo[0])
        }
        if (fileList.value.banner.length > 0) {
            formData.append('banner', fileList.value.banner[0])
        }
        
        const url = modal.value.isEdit ? `/shops/${modal.value.id}/update` : '/shops/create'
        await axios.post(url, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        
        message.success(modal.value.isEdit ? 'Shop updated successfully' : 'New shop created!')
        modal.value.open = false
        fetchShops()
    } catch (e) {
        message.error(e.response?.data?.message || 'Operation failed')
    } finally {
        submitting.value = false
    }
}

const handleSwitch = async (record) => {
    try {
        await axios.post('/shops/switch', { shop_id: record.id })
        message.success(`Switched to ${record.name}`)
        window.location.href = '/admin/products'
    } catch (e) {
        message.error('Selection failed')
    }
}
</script>

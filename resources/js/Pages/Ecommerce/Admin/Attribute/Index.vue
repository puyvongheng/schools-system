<template>
    <AuthenticatedLayout :showBottomNav="false">
        <div class="page-container p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="fs-4 fw-bold mb-0">Variant Attributes</h1>
                    <p class="text-secondary small">Manage product attributes like Color, Size, Material, etc.</p>
                </div>
                <a-button type="primary" shape="round" @click="showAddModal">
                    <template #icon><PlusOutlined /></template>
                    Add Attribute
                </a-button>
            </div>

            <!-- 🏪 SHOP SELECTION VIEW -->
            <div v-if="error === 'No active shop selected.' && myShops?.length" class="shop-selection-view">
                <div class="text-center mb-8">
                    <h2 class="fs-4 fw-bold">Select a Shop to Manage</h2>
                    <p class="text-secondary">Choose the store whose attributes you want to view.</p>
                </div>

                <div class="row g-4 justify-content-center">
                    <div v-for="shop in myShops" :key="shop.id" class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <a-card 
                            hoverable 
                            class="shop-choice-card text-center border-0 shadow-sm rounded-4"
                            @click="switchShop(shop.id)"
                        >
                            <div class="shop-avatar mx-auto mb-3 border-4 border-white shadow-sm overflow-hidden" style="width: 80px; height: 80px; border-radius: 20px;">
                                <img :src="shop.logo ? `/storage/${shop.logo}` : '/images/default-shop.png'" class="w-100 h-100 object-fit-cover" />
                            </div>
                            <h3 class="fw-bold fs-6 mb-1">{{ shop.name }}</h3>
                            <a-tag color="blue" size="small">{{ shop.role || 'Owner' }}</a-tag>
                        </a-card>
                    </div>
                </div>
            </div>

            <div v-else-if="error" class="alert alert-warning">
                {{ error }}
            </div>

            <div v-else class="row g-4">
                <div v-for="attr in attributes" :key="attr.id" class="col-12 col-md-6 col-lg-4">
                    <a-card class="attribute-card h-100 shadow-sm border-0 rounded-4">
                        <template #title>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">{{ attr.name }}</span>
                                <a-dropdown :trigger="['click']">
                                    <a-button type="text" shape="circle">
                                        <template #icon><MoreOutlined /></template>
                                    </a-button>
                                    <template #overlay>
                                        <a-menu>
                                            <a-menu-item key="edit" @click="editAttribute(attr)">
                                                <EditOutlined /> Edit Name
                                            </a-menu-item>
                                            <a-menu-item key="delete" danger @click="deleteAttribute(attr.id)">
                                                <DeleteOutlined /> Delete
                                            </a-menu-item>
                                        </a-menu>
                                    </template>
                                </a-dropdown>
                            </div>
                        </template>

                        <div class="values-list d-flex flex-wrap gap-2 mb-3">
                            <a-tag 
                                v-for="val in attr.values" 
                                :key="val.id" 
                                closable 
                                class="px-3 py-1 rounded-pill"
                                @close.prevent="deleteValue(val.id)"
                            >
                                {{ val.value }}
                            </a-tag>
                            <a-button type="dashed" size="small" shape="round" @click="showAddValueModal(attr)">
                                <PlusOutlined /> Add Value
                            </a-button>
                        </div>
                    </a-card>
                </div>

                <div v-if="attributes.length === 0" class="col-12 text-center py-5">
                    <a-empty description="No attributes found. Start by adding one!" />
                </div>
            </div>

            <!-- Add/Edit Attribute Modal -->
            <a-modal
                v-model:open="modal.visible"
                :title="modal.isEdit ? 'Edit Attribute' : 'Add New Attribute'"
                @ok="saveAttribute"
                :confirmLoading="modal.loading"
                shape="round"
            >
                <div class="py-2">
                    <label class="small fw-bold text-secondary mb-1 d-block">Attribute Name</label>
                    <a-input 
                        v-model:value="modal.form.name" 
                        placeholder="e.g. Color, Size, Material" 
                        size="large"
                        class="rounded-3"
                    />
                    
                    <div v-if="!modal.isEdit" class="mt-4">
                        <label class="small fw-bold text-secondary mb-1 d-block">Initial Values (Optional)</label>
                        <div class="d-flex gap-2 mb-2">
                            <a-input 
                                v-model:value="modal.newValue" 
                                placeholder="Add a value" 
                                size="middle"
                                class="rounded-3"
                                @pressEnter="addValueToForm"
                            />
                            <a-button @click="addValueToForm">Add</a-button>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a-tag 
                                v-for="(v, i) in modal.form.values" 
                                :key="i" 
                                closable 
                                @close="modal.form.values.splice(i, 1)"
                            >
                                {{ v }}
                            </a-tag>
                        </div>
                    </div>
                </div>
            </a-modal>

            <!-- Add Value Modal -->
            <a-modal
                v-model:open="valueModal.visible"
                title="Add New Value"
                @ok="saveValue"
                :confirmLoading="valueModal.loading"
            >
                <div class="py-2">
                    <label class="small fw-bold text-secondary mb-1 d-block">Attribute: {{ valueModal.attribute?.name }}</label>
                    <a-input 
                        v-model:value="valueModal.form.value" 
                        placeholder="e.g. Red, XL, Cotton" 
                        size="large"
                        class="rounded-3"
                    />
                </div>
            </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
    import { ref, reactive } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { message, Modal } from 'ant-design-vue'
    import { 
        PlusOutlined, EditOutlined, DeleteOutlined, 
        MoreOutlined, TagOutlined 
    } from '@ant-design/icons-vue'

    const props = defineProps({
        attributes: { type: Array, default: () => [] },
        shop_id: [Number, String],
        error: String,
        myShops: { type: Array, default: () => [] }
    })

    const switchShop = (shopId) => {
        router.post('/shops/switch', { shop_id: shopId }, {
            onSuccess: () => {
                message.success('Shop switched successfully');
                router.reload();
            }
        });
    };

    // Modal State
    const modal = reactive({
        visible: false,
        loading: false,
        isEdit: false,
        editingId: null,
        newValue: '',
        form: {
            name: '',
            values: []
        }
    })

    const valueModal = reactive({
        visible: false,
        loading: false,
        attribute: null,
        form: {
            value: ''
        }
    })

    // Attribute Actions
    const showAddModal = () => {
        modal.isEdit = false;
        modal.editingId = null;
        modal.form.name = '';
        modal.form.values = [];
        modal.visible = true;
    }

    const editAttribute = (attr) => {
        modal.isEdit = true;
        modal.editingId = attr.id;
        modal.form.name = attr.name;
        modal.visible = true;
    }

    const addValueToForm = () => {
        if (!modal.newValue.trim()) return;
        modal.form.values.push(modal.newValue.trim());
        modal.newValue = '';
    }

    const saveAttribute = () => {
        if (!modal.form.name.trim()) return message.error('Attribute name is required');
        
        modal.loading = true;
        const method = modal.isEdit ? 'put' : 'post';
        const url = modal.isEdit ? `/attributes/${modal.editingId}` : '/attributes';

        router[method](url, modal.form, {
            onSuccess: () => {
                modal.visible = false;
                modal.loading = false;
                message.success(`Attribute ${modal.isEdit ? 'updated' : 'created'} successfully`);
            },
            onError: (err) => {
                modal.loading = false;
                message.error('Failed to save attribute');
            }
        });
    }

    const deleteAttribute = (id) => {
        Modal.confirm({
            title: 'Delete Attribute?',
            content: 'This will remove the attribute and all its values. Existing variants using these values will be affected.',
            okText: 'Delete',
            okType: 'danger',
            onOk() {
                router.delete(`/attributes/${id}`, {
                    onSuccess: () => message.success('Attribute deleted'),
                });
            }
        });
    }

    // Value Actions
    const showAddValueModal = (attr) => {
        valueModal.attribute = attr;
        valueModal.form.value = '';
        valueModal.visible = true;
    }

    const saveValue = () => {
        if (!valueModal.form.value.trim()) return message.error('Value is required');
        
        valueModal.loading = true;
        router.post(`/attributes/${valueModal.attribute.id}/values`, valueModal.form, {
            onSuccess: () => {
                valueModal.visible = false;
                valueModal.loading = false;
                message.success('Value added successfully');
            },
            onError: () => {
                valueModal.loading = false;
                message.error('Failed to add value');
            }
        });
    }

    const deleteValue = (id) => {
        router.delete(`/attributes/values/${id}`, {
            onSuccess: () => message.success('Value removed'),
        });
    }
</script>

<style scoped>
    .page-container {
        max-width: 1200px;
        margin: 0 auto;
        min-height: calc(100vh - 64px);
    }

    .attribute-card {
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .attribute-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.08) !important;
    }

    .values-list {
        max-height: 150px;
        overflow-y: auto;
    }

    :deep(.ant-tag) {
        margin-right: 0 !important;
    }

    /* Shop Selection Styles */
    .shop-choice-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
    }
    .shop-choice-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 24px rgba(0,0,0,0.1) !important;
    }
    .shop-avatar {
        background: #f0f2f5;
        border: 4px solid white;
    }
</style>

<template>
    <AuthenticatedLayout header-title="Inventory">
        <PageHeader title="📦 Inventory">
            <template #subTitle>Manage medicine stock, batches, and unit conversions</template>
            <template #extra>
                <a-space>
                    <a-button type="default" size="large" @click="showCategoryModal = true" class="rounded-pill shadow-sm">
                        <folder-outlined /> {{ t('clinic.categories') || 'Categories' }}
                    </a-button>
                    <BtnCreate size="large" @click="openAddModal">
                        {{ t('clinic.add_medicine') || 'New Medicine' }}
                    </BtnCreate>
                </a-space>
            </template>
        </PageHeader>
        <!-- Filter Bar -->
        <a-card class="mb-4 border-0 shadow-sm rounded-4" :body-style="{ padding: '16px 24px' }">
            <a-row :gutter="[24, 16]" align="middle">
                <a-col :xs="24" :lg="10">
                    <a-input v-model:value="search" placeholder="Search by name or tags..." size="large" class="rounded-pill border-0" style="background-color: var(--ant-color-bg-layout);">
                        <template #prefix><search-outlined style="color: var(--ant-color-text-description);" /></template>
                    </a-input>
                </a-col>
                <a-col :xs="24" :sm="12" :lg="8">
                    <a-select v-model:value="categoryFilter" placeholder="All Categories" size="large" class="w-100 rounded-pill" allow-clear>
                        <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
                    </a-select>
                </a-col>
                <a-col :xs="24" :sm="12" :lg="6" class="text-end">
                    <a-radio-group v-model:value="viewMode" button-style="solid" size="large">
                        <a-radio-button value="grid"><appstore-outlined /></a-radio-button>
                        <a-radio-button value="list"><bars-outlined /></a-radio-button>
                    </a-radio-group>
                </a-col>
            </a-row>
        </a-card>

        <!-- Grid View -->
        <div v-if="viewMode === 'grid'">
            <a-row :gutter="[24, 24]">
                <a-col v-for="item in filteredInventory" :key="item.id" :xs="24" :sm="12" :lg="8" :xl="6">
                    <a-card hoverable class="medicine-card border-0 shadow-sm overflow-hidden" :body-style="{ padding: '0' }">
                        <div class="item-image-wrapper overflow-hidden position-relative" style="height: 180px; background-color: var(--ant-color-bg-layout);">
                            <a-image v-if="item.image" :src="item.image" class="item-img" style="width: 100%; height: 100%; object-fit: cover;" />
                            <div v-else style="height: 100%; display: flex; align-items: center; justify-content: center; opacity: 0.25; color: var(--ant-color-text-secondary);">
                                <medicine-box-outlined style="font-size: 60px" />
                            </div>
                            <div class="badge-overlay p-3" style="position: absolute; top: 0; left: 0; width: 100%; z-index: 10;">
                                <a-tag v-if="item.total_stock.total_subunits <= 0" color="red">Out of Stock</a-tag>
                                <a-tag v-else :color="getStockColor(item.total_stock.units)" class="border-0 shadow-sm">
                                    {{ item.total_stock.formatted }}
                                </a-tag>
                            </div>
                        </div>
                        <div class="p-4">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                <div style="flex: 1; min-width: 0; padding-right: 12px;">
                                    <a-typography-title :level="5" class="m-0 fw-black text-truncate" style="line-height: 1.2;">{{ item.medicine_name }}</a-typography-title>
                                    <a-typography-text v-if="item.category" type="primary" class="small uppercase fw-black" style="font-size: 10px; letter-spacing: 0.5px;">{{ item.category.name }}</a-typography-text>
                                </div>
                                <a-dropdown :trigger="['click']">
                                    <a-button type="text" shape="circle"><more-outlined /></a-button>
                                    <template #overlay>
                                        <a-menu>
                                            <a-menu-item key="edit" @click="openEditModal(item)">Edit Medicine</a-menu-item>
                                            <a-menu-item key="batch" @click="openBatchModal(item)">Add Stock/Batch</a-menu-item>
                                            <a-menu-divider />
                                            <a-menu-item key="delete" danger @confirm="remove(item.id)">Delete</a-menu-item>
                                        </a-menu>
                                    </template>
                                </a-dropdown>
                            </div>
                            
                            <div class="price-info mb-4 py-2 border-top border-bottom" style="border-color: var(--ant-color-border-secondary) !important;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <a-typography-text type="secondary" class="small">Base Price</a-typography-text>
                                    <a-typography-text strong class="h5 text-primary m-0">${{ item.batches[0]?.selling_price || 0 }}</a-typography-text>
                                </div>
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px;">
                                    <a-typography-text type="secondary" style="font-size: 10px">per {{ item.subunit_name }}</a-typography-text>
                                    <a-typography-text strong class="small opacity-75">${{ (Number(item.batches[0]?.selling_price || 0) / (item.conversion_factor || 1)).toFixed(2) }}</a-typography-text>
                                </div>
                            </div>

                            <a-button block type="primary" size="large" class="rounded-pill fw-bold" @click="openBatchModal(item)">
                                View Batches
                            </a-button>
                        </div>
                    </a-card>
                </a-col>
            </a-row>
        </div>

        <!-- Table View -->
        <a-card v-else class="border-0 shadow-sm rounded-4 overflow-hidden">
            <a-table :data-source="filteredInventory" row-key="id" :pagination="{ pageSize: 12 }" size="middle" class="premium-table">
                <a-table-column title="Medicine" key="medicine">
                    <template #default="{ record }">
                        <a-space align="center" :size="16">
                            <a-avatar :src="record.image" :size="48" class="shadow-sm border">
                                <template #icon><medicine-box-outlined /></template>
                            </a-avatar>
                            <div>
                                <a-typography-text strong class="d-block">{{ record.medicine_name }}</a-typography-text>
                                <a-typography-text type="secondary" class="small">{{ record.category?.name }}</a-typography-text>
                            </div>
                        </a-space>
                    </template>
                </a-table-column>
                <a-table-column title="Stock" key="stock">
                    <template #default="{ record }">
                        <a-tag :color="getStockColor(record.total_stock.units)" class="rounded-pill px-3 border-0 fw-bold">
                            {{ record.total_stock.formatted }}
                        </a-tag>
                    </template>
                </a-table-column>
                <a-table-column title="Price (Unit/Subunit)" key="price">
                    <template #default="{ record }">
                        <a-typography-text strong class="text-primary d-block">${{ record.batches[0]?.selling_price || 0 }}</a-typography-text>
                        <a-typography-text type="secondary" class="small" style="font-size: 11px;">${{ (Number(record.batches[0]?.selling_price || 0) / (record.conversion_factor || 1)).toFixed(2) }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Action" key="action" align="center">
                    <template #default="{ record }">
                        <a-space>
                            <a-button type="primary" size="small" ghost @click="openBatchModal(record)" class="rounded-pill">Stock</a-button>
                            <BtnEdit size="small" @click="openEditModal(record)" />
                            <a-popconfirm title="Delete this medicine?" ok-type="danger" @confirm="remove(record.id)">
                                <BtnDelete size="small" />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>
        </a-card>

        <!-- Medicine Modal -->
        <a-modal v-model:open="showModal" :title="editingId ? 'Edit Medicine' : 'Add New Medicine'" width="800px" centered class="premium-modal">
            <template #footer>
                <a-space>
                    <a-button @click="showModal = false" class="rounded-pill">Cancel</a-button>
                    <a-button type="primary" class="rounded-pill px-4 shadow-primary border-0" :loading="processing" @click="saveMedicine">
                        {{ editingId ? 'Save Changes' : 'Create Medicine' }}
                    </a-button>
                </a-space>
            </template>
            <a-form layout="vertical" class="pt-2">
                <a-row :gutter="24">
                    <a-col :xs="24" :md="10">
                        <div class="image-upload-wrapper border rounded-4 d-flex flex-column align-items-center justify-content-center p-4 bg-light position-relative overflow-hidden" style="height: 300px">
                            <img v-if="form.image" :src="form.image" class="w-100 h-100 object-fit-cover position-absolute top-0 start-0 z-0 opacity-25" />
                            <div class="z-1 text-center w-100 px-3">
                                <a-input v-model:value="form.image" placeholder="Image URL (e.g. from Unsplash)" class="mb-3 rounded-3" />
                                <a-typography-text type="secondary" class="small d-block">Upload feature coming soon (use URL for now)</a-typography-text>
                            </div>
                        </div>
                    </a-col>
                    <a-col :xs="24" :md="14">
                        <a-form-item label="Medicine Name" required>
                            <a-input v-model:value="form.medicine_name" placeholder="Full name of medicine" size="large" class="rounded-3" />
                        </a-form-item>
                        <a-row :gutter="16">
                            <a-col :span="12">
                                <a-form-item label="Category">
                                    <a-select v-model:value="form.category_id" placeholder="Select category" size="large" class="w-100 rounded-3">
                                        <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :span="12">
                                <a-form-item label="Tags">
                                    <a-select v-model:value="form.tags" mode="tags" placeholder="Add tags..." size="large" class="w-100 rounded-3" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                        <a-row :gutter="16">
                            <a-col :span="8">
                                <a-form-item label="Main Unit" required>
                                    <a-input v-model:value="form.unit_name" placeholder="Box" class="rounded-3" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="8">
                                <a-form-item label="Sub-unit" required>
                                    <a-input v-model:value="form.subunit_name" placeholder="Tablet" class="rounded-3" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="8">
                                <a-form-item label="Factor" required>
                                    <a-input-number v-model:value="form.conversion_factor" :min="1" class="w-100 rounded-3" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                        <a-form-item label="Description" class="mb-0">
                            <a-textarea v-model:value="form.description" :rows="3" placeholder="Medicine description, usage instructions..." class="rounded-3" />
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>

        <!-- Batch/Stock Details Modal -->
        <a-modal v-model:open="showBatchModal" :title="'Stock Management: ' + selectedItem?.medicine_name" width="900px" centered class="premium-modal">
            <template #footer>
                <a-button @click="showBatchModal = false" class="rounded-pill">Close</a-button>
            </template>
            <div v-if="selectedItem" class="pt-2">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                    <a-typography-title :level="5" class="m-0 fw-black uppercase">Active Batches</a-typography-title>
                    <a-button :type="showAddBatchForm ? 'default' : 'primary'" size="small" @click="showAddBatchForm = !showAddBatchForm" class="rounded-pill">
                        {{ showAddBatchForm ? 'Cancel' : '+ Add New Batch' }}
                    </a-button>
                </div>

                <!-- Add Batch Form -->
                <a-collapse v-model:activeKey="showAddBatchForm" :bordered="false" class="mb-4 rounded-4 overflow-hidden shadow-sm" style="background-color: var(--ant-color-primary-bg);">
                    <a-collapse-panel key="true" header="Enter New Batch Details">
                        <a-form layout="vertical">
                            <a-row :gutter="[16, 16]">
                                <a-col :xs="24" :sm="12" :md="6">
                                    <a-form-item label="Batch #"><a-input v-model:value="batchForm.batch_number" class="rounded-3" /></a-form-item>
                                </a-col>
                                <a-col :xs="24" :sm="12" :md="6">
                                    <a-form-item label="Supplier"><a-input v-model:value="batchForm.supplier_name" class="rounded-3" /></a-form-item>
                                </a-col>
                                <a-col :xs="24" :sm="12" :md="6">
                                    <a-form-item label="Cost (Unit)"><a-input-number v-model:value="batchForm.cost_price" class="w-100 rounded-3" prefix="$" /></a-form-item>
                                </a-col>
                                <a-col :xs="24" :sm="12" :md="6">
                                    <a-form-item label="Sale (Unit)"><a-input-number v-model:value="batchForm.selling_price" class="w-100 rounded-3" prefix="$" /></a-form-item>
                                </a-col>
                                <a-col :xs="24" :sm="12" :md="6">
                                    <a-form-item :label="'Qty ('+selectedItem.unit_name+')'"><a-input-number v-model:value="batchForm.qty_units" class="w-100 rounded-3" /></a-form-item>
                                </a-col>
                                <a-col :xs="24" :sm="12" :md="6">
                                    <a-form-item :label="'Qty ('+selectedItem.subunit_name+')'"><a-input-number v-model:value="batchForm.qty_subunits" class="w-100 rounded-3" /></a-form-item>
                                </a-col>
                                <a-col :xs="24" :sm="12" :md="6">
                                    <a-form-item label="Expiry"><a-date-picker v-model:value="batchForm.expiry_date" value-format="YYYY-MM-DD" class="w-100 rounded-3" /></a-form-item>
                                </a-col>
                                <a-col :xs="24" :sm="12" :md="6" style="display: flex; align-items: flex-end; padding-bottom: 24px;">
                                    <a-button type="primary" block @click="saveBatch" class="rounded-pill">Confirm Stock</a-button>
                                </a-col>
                            </a-row>
                        </a-form>
                    </a-collapse-panel>
                </a-collapse>

                <!-- Batch Table -->
                <a-table :data-source="selectedItem.batches" row-key="id" :pagination="false" size="small" class="premium-table">
                    <a-table-column title="Batch #" data-index="batch_number" key="batch_no" />
                    <a-table-column title="Stock" key="batch_stock">
                        <template #default="{ record }">
                            <a-typography-text strong>{{ record.qty_units }} {{ selectedItem.unit_name }}</a-typography-text>
                            <a-typography-text v-if="record.qty_subunits > 0" type="secondary" class="small ms-2">+ {{ record.qty_subunits }} {{ selectedItem.subunit_name }}</a-typography-text>
                        </template>
                    </a-table-column>
                    <a-table-column title="Sale Price" key="batch_price">
                        <template #default="{ record }">
                            <a-typography-text strong class="text-primary">${{ record.selling_price }}</a-typography-text>
                        </template>
                    </a-table-column>
                    <a-table-column title="Expiry" key="batch_expiry">
                        <template #default="{ record }">
                            <a-tag :color="isExpired(record.expiry_date) ? 'red' : 'green'" class="border-0 rounded-pill px-3">
                                {{ record.expiry_date || 'N/A' }}
                            </a-tag>
                        </template>
                    </a-table-column>
                    <a-table-column title="Notes" data-index="notes" key="batch_notes" />
                </a-table>
            </div>
        </a-modal>

        <!-- Category Modal -->
        <a-modal v-model:open="showCategoryModal" title="Manage Categories" width="500px" centered class="premium-modal">
            <template #footer>
                <a-button @click="showCategoryModal = false" class="rounded-pill">Close</a-button>
            </template>
            <div style="display: flex; gap: 8px; margin-bottom: 24px;">
                <a-input v-model:value="newCategoryName" placeholder="New category name..." @pressEnter="addCategory" class="rounded-3" />
                <a-button type="primary" @click="addCategory" class="rounded-pill px-4">Add</a-button>
            </div>
            <a-list bordered :data-source="categories" class="rounded-4 overflow-hidden shadow-sm">
                <template #renderItem="{ item }">
                    <a-list-item style="display: flex; justify-content: space-between; padding: 12px 24px;">
                        <a-typography-text strong>{{ item.name }}</a-typography-text>
                        <a-tag color="blue" class="border-0 rounded-pill">{{ item.inventory_count || 0 }} items</a-tag>
                    </a-list-item>
                </template>
            </a-list>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { 
    PlusOutlined, FolderOutlined, MedicineBoxOutlined, SearchOutlined, 
    MoreOutlined, AppstoreOutlined, BarsOutlined
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import dayjs from 'dayjs';
import { useI18n } from 'vue-i18n';

const props = defineProps(['inventory', 'categories']);
const { t } = useI18n();

// UI State
const search = ref('');
const categoryFilter = ref(null);
const viewMode = ref('grid');
const showModal = ref(false);
const showBatchModal = ref(false);
const showCategoryModal = ref(false);
const showAddBatchForm = ref(false);
const processing = ref(false);
const editingId = ref(null);
const selectedItem = ref(null);
const newCategoryName = ref('');

// Forms
const form = reactive({
    medicine_name: '',
    image: '',
    category_id: null,
    unit_name: 'Box',
    subunit_name: 'Tablet',
    conversion_factor: 10,
    tags: [],
    description: '',
});

const batchForm = reactive({
    inventory_id: null,
    batch_number: '',
    supplier_name: '',
    purchase_date: null,
    expiry_date: null,
    cost_price: 0,
    selling_price: 0,
    qty_units: 0,
    qty_subunits: 0,
    notes: '',
});

// Computed
const filteredInventory = computed(() => {
    return props.inventory.filter(i => {
        const matchesSearch = i.medicine_name.toLowerCase().includes(search.value.toLowerCase()) || 
                             (i.tags && i.tags.some(tag => tag.toLowerCase().includes(search.value.toLowerCase())));
        const matchesCategory = categoryFilter.value ? i.category_id === categoryFilter.value : true;
        return matchesSearch && matchesCategory;
    });
});

// Logic
const getStockColor = (units) => {
    if (units === 0) return 'red';
    if (units < 5) return 'orange';
    return 'green';
};

const openAddModal = () => {
    editingId.value = null;
    Object.assign(form, { medicine_name: '', image: '', category_id: null, unit_name: 'Box', subunit_name: 'Tablet', conversion_factor: 10, tags: [], description: '' });
    showModal.value = true;
};

const openEditModal = (item) => {
    editingId.value = item.id;
    Object.assign(form, {
        medicine_name: item.medicine_name,
        image: item.image,
        category_id: item.category_id,
        unit_name: item.unit_name,
        subunit_name: item.subunit_name,
        conversion_factor: item.conversion_factor,
        tags: item.tags || [],
        description: item.description,
    });
    showModal.value = true;
};

const openBatchModal = (item) => {
    selectedItem.value = item;
    Object.assign(batchForm, {
        inventory_id: item.id,
        batch_number: '',
        supplier_name: '',
        purchase_date: dayjs().format('YYYY-MM-DD'),
        expiry_date: null,
        cost_price: item.batches[0]?.cost_price || 0,
        selling_price: item.batches[0]?.selling_price || 0,
        qty_units: 1,
        qty_subunits: 0,
        notes: '',
    });
    showBatchModal.value = true;
};

const saveMedicine = () => {
    processing.value = true;
    const url = editingId.value ? route('clinic.inventory.update', editingId.value) : route('clinic.inventory.store');
    const method = editingId.value ? 'put' : 'post';
    
    router[method](url, form, {
        onSuccess: () => {
            message.success('Medicine saved successfully');
            showModal.value = false;
            processing.value = false;
        },
        onFinish: () => processing.value = false
    });
};

const saveBatch = () => {
    router.post(route('clinic.inventory.batch.store'), batchForm, {
        onSuccess: () => {
            message.success('Stock added successfully');
            showAddBatchForm.value = false;
        }
    });
};

const addCategory = () => {
    if (!newCategoryName.value) return;
    router.post(route('clinic.inventory.category.store'), { name: newCategoryName.value }, {
        onSuccess: () => {
            message.success('Category added');
            newCategoryName.value = '';
        }
    });
};

const remove = (id) => {
    router.delete(route('clinic.inventory.destroy', id), {
        onSuccess: () => message.success('Stock item removed')
    });
};

const isExpired = (expiry) => expiry ? dayjs().isAfter(dayjs(expiry)) : false;
</script>

<style scoped>
.fw-black { font-weight: 900; }
.uppercase { text-transform: uppercase; }

/* Medicine Card Styles */
.medicine-card {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border-radius: 20px;
}
.medicine-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px -10px rgba(0,0,0,0.1) !important;
}

.medicine-card:hover .item-img {
    transform: scale(1.1);
}

.item-img {
    transition: transform 0.5s ease;
}

/* Modal Premium Styling */
:deep(.premium-modal .ant-modal-content) {
    border-radius: 24px;
    padding: 8px;
}

:deep(.premium-modal .ant-modal-header) {
    padding: 24px 24px 0;
    border-bottom: none;
}

:deep(.premium-modal .ant-modal-title) {
    font-weight: 900;
    font-size: 20px;
    text-transform: uppercase;
}

:deep(.premium-modal .ant-modal-footer) {
    padding: 12px 24px 24px;
    border-top: none;
}
</style>le>







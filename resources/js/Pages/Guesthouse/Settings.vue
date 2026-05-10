<template>
    <AuthenticatedLayout header-title="Guesthouse Settings">
        <PageHeader title="⚙️ Guesthouse Settings">
            <template #subTitle>Manage global amenity types and free-item catalog • គ្រប់គ្រងប្រភេទ</template>
        </PageHeader>

        <!-- Two-column layout -->
        <a-row :gutter="[24, 24]" align="top">
            <!-- ───────── AMENITIES ───────── -->
            <a-col :xs="24" :lg="12">
                <a-card class="shadow-sm border-0 rounded-4 h-100">
                    <template #title>
                        <div class="d-flex justify-content-between align-items-center">
                            <a-space direction="vertical" :size="0">
                                <a-typography-text strong class="fs-6">គ្រឿងបរិក្ខារ</a-typography-text>
                                <a-typography-text type="secondary" size="small">Amenities</a-typography-text>
                            </a-space>
                            <a-button type="primary" size="small" class="rounded-pill px-3" @click="openAmenityModal()">
                                <template #icon><plus-outlined /></template>
                                Add
                            </a-button>
                        </div>
                    </template>

                    <a-typography-paragraph type="secondary" class="small">
                        These are the options available when setting up a room (e.g. AC, WiFi, TV).
                    </a-typography-paragraph>

                    <div v-if="amenities.length === 0" class="text-center text-secondary py-5 fst-italic small">
                        No amenities yet. Click "Add" to create one.
                    </div>

                    <a-space direction="vertical" class="w-100" :size="8">
                        <div v-for="a in amenities" :key="a.id" class="amenity-row"
                             style="display: flex; align-items: center; gap: 12px; padding: 8px 16px; border-radius: 8px; background-color: var(--ant-color-bg-layout);">
                            <!-- Icon -->
                            <div style="font-size: 20px; flex-shrink: 0; width: 32px; text-align: center;">{{ a.icon }}</div>
                            <!-- Names -->
                            <div style="flex-grow: 1; min-width: 0;">
                                <a-typography-text strong class="d-block small">{{ a.name }}</a-typography-text>
                                <a-typography-text type="secondary" style="font-size: 11px; display: block;">{{ a.name_kh }}</a-typography-text>
                            </div>
                            <!-- Color preview -->
                            <a-tag :color="a.color" class="rounded-pill m-0 flex-shrink-0" style="font-size: 10px;">{{ a.color }}</a-tag>
                            <!-- Actions -->
                            <a-space :size="4" class="action-btns">
                                <BtnEdit size="small" @click="openAmenityModal(a)"/>
                                <a-popconfirm title="Delete this amenity?" ok-type="danger" ok-text="Delete" @confirm="deleteAmenity(a.id)">
                                    <BtnDelete size="small"/>
                                </a-popconfirm>
                            </a-space>
                        </div>
                    </a-space>

                    <!-- Amenity count badge -->
                    <div class="mt-4 pt-3 border-top border-opacity-10 d-flex justify-content-between align-items-center">
                        <a-typography-text type="secondary" class="small">{{ amenities.length }} amenity type(s) defined</a-typography-text>
                        <a-space :size="4" wrap>
                            <a-tag v-for="a in amenities.slice(0, 5)" :key="a.id" :color="a.color" class="rounded-pill">
                                {{ a.icon }} {{ a.name }}
                            </a-tag>
                            <span v-if="amenities.length > 5" class="text-secondary small">+{{ amenities.length - 5 }} more</span>
                        </a-space>
                    </div>
                </a-card>
            </a-col>

            <!-- ───────── FREE ITEMS ───────── -->
            <a-col :xs="24" :lg="12">
                <a-card class="shadow-sm border-0 rounded-4 h-100">
                    <template #title>
                        <div class="d-flex justify-content-between align-items-center">
                            <a-space direction="vertical" :size="0">
                                <a-typography-text strong class="fs-6">របស់របរ Free</a-typography-text>
                                <a-typography-text type="secondary" size="small">Item Templates</a-typography-text>
                            </a-space>
                            <a-button type="primary" size="small" class="rounded-pill px-3" @click="openItemModal()">
                                <template #icon><plus-outlined /></template>
                                Add
                            </a-button>
                        </div>
                    </template>

                    <a-typography-paragraph type="secondary" class="small">
                        A catalog of free items that can be added to any room (e.g. Towel, Remote, Hair Dryer).
                    </a-typography-paragraph>

                    <div v-if="itemTemplates.length === 0" class="text-center text-secondary py-5 fst-italic small">
                        No item templates yet. Click "Add" to create one.
                    </div>

                    <a-row :gutter="[16, 16]">
                        <a-col v-for="t in itemTemplates" :key="t.id" :xs="24" :sm="12">
                            <div class="item-row" 
                                 style="display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 8px; background-color: var(--ant-color-bg-layout); height: 100%;">
                                <!-- Image / placeholder -->
                                <div class="rounded-3 overflow-hidden flex-shrink-0 bg-body"
                                     style="width: 52px; height: 52px; background-color: var(--ant-color-bg-container);">
                                    <img v-if="t.image_url" :src="t.image_url" :alt="t.name"
                                         class="w-100 h-100 object-fit-cover" />
                                    <div v-else style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 24px;">📦</div>
                                </div>
                                <!-- Info -->
                                <div style="flex-grow: 1; min-width: 0;">
                                    <a-typography-text strong class="d-block text-truncate small">{{ t.name }}</a-typography-text>
                                    <a-typography-text type="secondary" class="d-block text-truncate" style="font-size: 11px;">{{ t.name_kh }}</a-typography-text>
                                    <a-tag :color="condColor(t.default_condition)" class="rounded-pill m-0 mt-1" style="font-size: 9px;">{{ t.default_condition }}</a-tag>
                                </div>
                                <!-- Actions (shown on hover) -->
                                <a-space direction="vertical" :size="4" class="action-btns">
                                    <BtnEdit size="small" @click="openItemModal(t)"/>
                                    <a-popconfirm title="Delete this item?" ok-type="danger" ok-text="Delete" @confirm="deleteItem(t.id)">
                                        <BtnDelete size="small"/>
                                    </a-popconfirm>
                                </a-space>
                            </div>
                        </a-col>
                    </a-row>

                    <div class="mt-4 pt-3 border-top border-opacity-10">
                        <a-typography-text type="secondary" class="small">{{ itemTemplates.length }} item template(s) in catalog</a-typography-text>
                    </div>
                </a-card>
            </a-col>
        </a-row>

        <!-- ─── Amenity Modal ──────────────────────────────────────────────────── -->
        <a-modal
            v-model:open="amenityModalVisible"
            :title="editingAmenity ? 'Edit Amenity' : 'Add Amenity (បន្ថែម)'"
            @ok="submitAmenity"
            :confirm-loading="amenityForm.processing"
            ok-text="Save"
            width="440px"
        >
            <a-form layout="vertical" class="mt-3">
                <a-row :gutter="[16, 16]">
                    <a-col :span="16">
                        <a-form-item label="English Name">
                            <a-input v-model:value="amenityForm.name" placeholder="e.g. Air Conditioning" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="8">
                        <a-form-item label="Icon (emoji)">
                            <a-input v-model:value="amenityForm.icon" placeholder="❄️" class="text-center" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item label="Khmer Name (ខ្មែរ)">
                            <a-input v-model:value="amenityForm.name_kh" placeholder="ម៉ាស៊ីនត្រជាក់" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="Tag Color">
                            <a-select v-model:value="amenityForm.color" class="w-100">
                                <a-select-option v-for="c in tagColors" :key="c.value" :value="c.value">
                                    <a-tag :color="c.value" class="rounded-pill me-1">•</a-tag> {{ c.label }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="Sort Order">
                            <a-input-number v-model:value="amenityForm.sort_order" class="w-100" :min="0" />
                        </a-form-item>
                    </a-col>
                </a-row>
                <!-- Preview -->
                <div class="bg-body-secondary rounded-3 p-3 text-center mt-3">
                    <span class="me-2 fs-5">{{ amenityForm.icon || '⭐' }}</span>
                    <a-tag :color="amenityForm.color || 'blue'" class="rounded-pill px-3">
                        {{ amenityForm.name || 'Preview' }}
                    </a-tag>
                </div>
            </a-form>
        </a-modal>

        <!-- ─── Item Template Modal ───────────────────────────────────────────── -->
        <a-modal
            v-model:open="itemModalVisible"
            :title="editingItem ? 'Edit Item Template' : 'Add Item Template (បន្ថែម)'"
            @ok="submitItem"
            :confirm-loading="itemForm.processing"
            ok-text="Save"
            width="500px"
        >
            <a-form layout="vertical" class="mt-3">
                <a-row :gutter="[16, 16]">
                    <a-col :span="12">
                        <a-form-item label="English Name">
                            <a-input v-model:value="itemForm.name" placeholder="e.g. Hair Dryer" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item label="Khmer Name">
                            <a-input v-model:value="itemForm.name_kh" placeholder="ម៉ាស៊ីនហ្វូត" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="14">
                        <a-form-item label="Description">
                            <a-textarea v-model:value="itemForm.description" :rows="2" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="10">
                        <a-form-item label="Default Condition">
                            <a-select v-model:value="itemForm.default_condition" class="w-100">
                                <a-select-option value="good">✅ Good</a-select-option>
                                <a-select-option value="damaged">⚠️ Damaged</a-select-option>
                                <a-select-option value="missing">❌ Missing</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                    <a-col :span="24">
                        <a-form-item label="Image / រូបភាព">
                            <a-space align="center" :size="16">
                                <div v-if="itemImagePreview || editingItem?.image_url"
                                     class="rounded-3 overflow-hidden border"
                                     style="width: 72px; height: 72px;">
                                    <img :src="itemImagePreview || editingItem?.image_url"
                                         class="w-100 h-100 object-fit-cover" alt="preview" />
                                </div>
                                <label class="cursor-pointer">
                                    <a-button type="dashed" block>
                                        <template #icon><upload-outlined /></template>
                                        {{ itemImagePreview ? 'Change Image' : 'Upload Image' }}
                                    </a-button>
                                    <input type="file" accept="image/*" class="d-none" @change="onItemImage" />
                                </label>
                            </a-space>
                        </a-form-item>
                    </a-col>
                </a-row>
            </a-form>
        </a-modal>
        </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { message, Modal } from 'ant-design-vue';
import { PlusOutlined, EditOutlined, DeleteOutlined, UploadOutlined } from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';

const props = defineProps(['amenities', 'itemTemplates']);

const condColor = c => ({ good: 'success', damaged: 'orange', missing: 'error' }[c] || 'default');

const tagColors = [
    { value: 'blue',    label: 'Blue' },
    { value: 'cyan',    label: 'Cyan' },
    { value: 'green',   label: 'Green' },
    { value: 'lime',    label: 'Lime' },
    { value: 'gold',    label: 'Gold' },
    { value: 'orange',  label: 'Orange' },
    { value: 'red',     label: 'Red' },
    { value: 'volcano', label: 'Volcano' },
    { value: 'purple',  label: 'Purple' },
    { value: 'magenta', label: 'Magenta' },
    { value: 'geekblue',label: 'Navy' },
];

// ─── Amenity Modal ────────────────────────────────────────────────────────────
const amenityModalVisible = ref(false);
const editingAmenity = ref(null);
const amenityForm = reactive({ name: '', name_kh: '', icon: '⭐', color: 'blue', sort_order: 0, processing: false });

const resetAmenityForm = () => {
    Object.assign(amenityForm, { name: '', name_kh: '', icon: '⭐', color: 'blue', sort_order: 0, processing: false });
    editingAmenity.value = null;
};

const openAmenityModal = (a = null) => {
    resetAmenityForm();
    if (a) {
        editingAmenity.value = a;
        Object.assign(amenityForm, { name: a.name, name_kh: a.name_kh || '', icon: a.icon, color: a.color, sort_order: a.sort_order });
    }
    amenityModalVisible.value = true;
};

const submitAmenity = () => {
    if (!amenityForm.name.trim()) { message.error('Name is required'); return; }
    amenityForm.processing = true;
    const data = { name: amenityForm.name, name_kh: amenityForm.name_kh, icon: amenityForm.icon, color: amenityForm.color, sort_order: amenityForm.sort_order };

    const url  = editingAmenity.value
        ? route('guesthouse.settings.amenities.update', editingAmenity.value.id)
        : route('guesthouse.settings.amenities.store');
    const method = editingAmenity.value ? 'put' : 'post';

    router[method](url, data, {
        onSuccess: () => { amenityModalVisible.value = false; resetAmenityForm(); message.success('Saved!'); },
        onFinish:  () => { amenityForm.processing = false; }
    });
};

const deleteAmenity = (id) => {
    Modal.confirm({
        title: 'Delete this amenity?', okType: 'danger', okText: 'Delete',
        onOk: () => router.delete(route('guesthouse.settings.amenities.destroy', id), {
            onSuccess: () => message.success('Amenity deleted.')
        })
    });
};

// ─── Item Template Modal ──────────────────────────────────────────────────────
const itemModalVisible  = ref(false);
const editingItem       = ref(null);
const itemImagePreview  = ref(null);
const itemImageFile     = ref(null);
const itemForm = reactive({ name: '', name_kh: '', description: '', default_condition: 'good', sort_order: 0, processing: false });

const resetItemForm = () => {
    Object.assign(itemForm, { name: '', name_kh: '', description: '', default_condition: 'good', sort_order: 0, processing: false });
    itemImagePreview.value = null; itemImageFile.value = null; editingItem.value = null;
};

const openItemModal = (t = null) => {
    resetItemForm();
    if (t) {
        editingItem.value = t;
        Object.assign(itemForm, { name: t.name, name_kh: t.name_kh || '', description: t.description || '', default_condition: t.default_condition, sort_order: t.sort_order });
    }
    itemModalVisible.value = true;
};

const onItemImage = (e) => {
    const f = e.target.files[0];
    if (!f) return;
    itemImageFile.value = f;
    itemImagePreview.value = URL.createObjectURL(f);
};

const submitItem = () => {
    if (!itemForm.name.trim()) { message.error('Name is required'); return; }
    itemForm.processing = true;

    const fd = new FormData();
    Object.entries({ name: itemForm.name, name_kh: itemForm.name_kh, description: itemForm.description, default_condition: itemForm.default_condition, sort_order: itemForm.sort_order })
          .forEach(([k, v]) => fd.append(k, v));
    if (itemImageFile.value) fd.append('image', itemImageFile.value);

    const url = editingItem.value
        ? route('guesthouse.settings.items.update', editingItem.value.id)
        : route('guesthouse.settings.items.store');

    router.post(url, fd, {
        forceFormData: true,
        onSuccess: () => { itemModalVisible.value = false; resetItemForm(); message.success('Saved!'); },
        onFinish:  () => { itemForm.processing = false; }
    });
};

const deleteItem = (id) => {
    Modal.confirm({
        title: 'Delete this item template?', okType: 'danger', okText: 'Delete',
        onOk: () => router.delete(route('guesthouse.settings.items.destroy', id), {
            onSuccess: () => message.success('Template deleted.')
        })
    });
};
</script>

<style scoped>
.object-fit-cover { object-fit: cover; }

.amenity-row .action-btns,
.item-row .action-btns {
    opacity: 0;
    transition: opacity 0.2s ease;
}
.amenity-row:hover .action-btns,
.item-row:hover .action-btns {
    opacity: 1;
}

:deep(.ant-card-head-title) { font-weight: 800; }
</style>







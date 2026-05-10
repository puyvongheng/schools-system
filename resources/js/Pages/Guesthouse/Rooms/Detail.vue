<template>
    <div class="p-4 p-md-5 bg-body-tertiary min-vh-screen animate-fade-in">
        <div class="container-fluid max-w-7xl">

            <!-- Header -->
            <div class="mb-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <a-button @click="goBack" class="rounded-pill shadow-sm">
                        <template #icon><arrow-left-outlined /></template>
                        {{ t('action.back') || 'Back' }}
                    </a-button>
                    <div>
                        <h1 class="h4 fw-black text-body m-0">{{ t('guesthouse.fields.room_number') }} {{ room.room_number }}</h1>
                        <a-tag :color="getStatusColor(room.status)" class="rounded-pill border-0 fw-bold mt-1">
                            {{ t('guesthouse.status.' + room.status).toUpperCase() }}
                        </a-tag>
                    </div>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="row g-4 mb-5">
                <div class="col-12 col-md-4">
                    <div class="p-4 rounded-4 shadow-sm bg-primary text-white position-relative overflow-hidden">
                        <div class="text-white text-opacity-75 small fw-bold mb-1">{{ t('guesthouse.booking.total_income') || 'Total Income' }}</div>
                        <div class="display-6 fw-black">${{ summary.total_income }}</div>
                        <div class="position-absolute top-50 end-0 translate-middle-y me-4 opacity-25 display-4"><dollar-outlined /></div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="p-4 rounded-4 shadow-sm bg-success text-white position-relative overflow-hidden">
                        <div class="text-white text-opacity-75 small fw-bold mb-1">{{ t('guesthouse.booking.monthly_income') || 'Monthly Income' }}</div>
                        <div class="display-6 fw-black">${{ summary.monthly_income }}</div>
                        <div class="position-absolute top-50 end-0 translate-middle-y me-4 opacity-25 display-4"><calendar-outlined /></div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="p-4 rounded-4 shadow-sm bg-dark text-white position-relative overflow-hidden">
                        <div class="text-white text-opacity-75 small fw-bold mb-1">{{ t('guesthouse.booking.total_bookings') || 'Total Bookings' }}</div>
                        <div class="display-6 fw-black">{{ summary.total_bookings }}</div>
                        <div class="position-absolute top-50 end-0 translate-middle-y me-4 opacity-25 display-4"><team-outlined /></div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- ─── Left column ─────────────────────────────────────────── -->
                <div class="col-12 col-lg-4">

                    <!-- Main Image Card -->
                    <a-card class="shadow-sm border-0 rounded-4 mb-4 overflow-hidden">
                        <template #title>
                            <span class="fw-black">Main Image / រូបក្រប</span>
                        </template>

                        <!-- Current main image -->
                        <div class="rounded-3 overflow-hidden mb-3 position-relative bg-body-secondary"
                             style="height: 180px;">
                            <img v-if="room.main_image_url"
                                 :src="room.main_image_url"
                                 alt="Room main image"
                                 class="w-100 h-100 object-fit-cover" />
                            <div v-else class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-secondary gap-2">
                                <picture-outlined style="font-size: 36px;" />
                                <span class="small">No main image yet</span>
                            </div>
                        </div>

                        <!-- Upload button -->
                        <label class="btn btn-sm w-100 bg-body-secondary border rounded-3 cursor-pointer py-2 d-flex align-items-center justify-content-center gap-2">
                            <upload-outlined />
                            <span class="fw-bold small">{{ room.main_image_url ? 'Replace Image' : 'Upload Main Image' }}</span>
                            <input type="file" accept="image/*" class="d-none" @change="uploadMain" />
                        </label>
                    </a-card>

                    <!-- Gallery Card -->
                    <a-card class="shadow-sm border-0 rounded-4 mb-4">
                        <template #title>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-black">Gallery / រូបបន្ថែម</span>
                                <label class="btn btn-primary btn-sm rounded-pill px-3 cursor-pointer d-flex align-items-center gap-1">
                                    <plus-outlined />
                                    <span class="small fw-bold">Add Photos</span>
                                    <input type="file" accept="image/*" multiple class="d-none" @change="uploadGallery" />
                                </label>
                            </div>
                        </template>

                        <div v-if="room.gallery?.length === 0" class="text-center text-secondary py-4 small fst-italic">
                            No gallery photos yet.
                        </div>

                        <div class="row g-2">
                            <div v-for="photo in room.gallery" :key="photo.id" class="col-4 position-relative gallery-item">
                                <div class="rounded-3 overflow-hidden bg-body-secondary" style="height: 80px;">
                                    <img :src="photo.image_url" :alt="photo.caption || 'Gallery'"
                                         class="w-100 h-100 object-fit-cover cursor-pointer"
                                         @click="openLightbox(photo)" />
                                </div>
                                <!-- Delete button overlay -->
                                <button class="gallery-delete-btn btn btn-danger btn-sm rounded-circle p-0 position-absolute"
                                        style="top: 6px; right: 8px; width: 22px; height: 22px; font-size: 10px; line-height: 1;"
                                        @click="deleteGalleryPhoto(photo.id)">×</button>
                            </div>
                        </div>
                    </a-card>

                    <!-- Room Info -->
                    <a-card title="Specifications" class="shadow-sm border-0 rounded-4 mb-4">
                        <a-descriptions :column="1" bordered size="small">
                            <a-descriptions-item label="Room">
                                <span class="fw-bold">{{ room.room_number }}</span>
                            </a-descriptions-item>
                            <a-descriptions-item label="Type">
                                <a-tag :color="getTypeColor(room.type)" class="rounded-pill px-3">{{ room.type?.toUpperCase() }}</a-tag>
                            </a-descriptions-item>
                            <a-descriptions-item label="Beds">{{ room.bed_count }} bed(s)</a-descriptions-item>
                            <a-descriptions-item label="Hourly"><span class="text-primary fw-bold">${{ room.hourly_price }}/h</span></a-descriptions-item>
                            <a-descriptions-item label="Daily"><span class="text-primary fw-bold">${{ room.daily_price }}/day</span></a-descriptions-item>
                            <a-descriptions-item label="Amenities">
                                <div class="d-flex flex-wrap gap-1">
                                    <a-tag v-for="a in (room.amenities || [])" :key="a" color="blue" class="rounded-pill">{{ a }}</a-tag>
                                    <span v-if="!room.amenities?.length" class="text-secondary small fst-italic">None</span>
                                </div>
                            </a-descriptions-item>
                            <a-descriptions-item label="Notes">
                                <span class="text-secondary small fst-italic">{{ room.description || 'No description' }}</span>
                            </a-descriptions-item>
                        </a-descriptions>
                    </a-card>

                    <!-- Free Items -->
                    <a-card class="shadow-sm border-0 rounded-4">
                        <template #title>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-black">Free Items (របស់ក្នុងបន្ទប់)</span>
                                <a-button type="primary" size="small" shape="circle" @click="openAddItem">
                                    <template #icon><plus-outlined /></template>
                                </a-button>
                            </div>
                        </template>

                        <div v-if="room.items?.length === 0" class="text-center text-secondary py-3 small fst-italic">
                            No items added yet.
                        </div>

                        <div class="d-flex flex-column gap-3">
                            <div v-for="item in room.items" :key="item.id"
                                 class="d-flex align-items-center gap-3 p-2 rounded-3 bg-body-secondary">
                                <div class="rounded-3 overflow-hidden flex-shrink-0"
                                     style="width: 48px; height: 48px; background: var(--bs-body-tertiary);">
                                    <img v-if="item.image_url" :src="item.image_url" :alt="item.name"
                                         class="w-100 h-100 object-fit-cover" />
                                    <div v-else class="w-100 h-100 d-flex align-items-center justify-content-center" style="font-size: 20px;">📦</div>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-bold text-body small text-truncate">{{ item.name }}</div>
                                    <div class="d-flex gap-2 align-items-center mt-1">
                                        <a-tag :color="getConditionColor(item.condition)" class="rounded-pill m-0" style="font-size: 10px;">{{ item.condition }}</a-tag>
                                        <span class="text-secondary" style="font-size: 11px;">× {{ item.quantity }}</span>
                                    </div>
                                </div>
                                <div class="d-flex gap-1">
                                    <a-button size="small" shape="circle" @click="openEditItem(item)"><template #icon><edit-outlined /></template></a-button>
                                    <a-button size="small" shape="circle" danger @click="deleteItem(item.id)"><template #icon><delete-outlined /></template></a-button>
                                </div>
                            </div>
                        </div>
                    </a-card>
                </div>

                <!-- ─── Right column: Booking History ──────────────────────── -->
                <div class="col-12 col-lg-8">
                    <a-card :title="t('guesthouse.booking.recent_history')" class="shadow-sm border-0 rounded-4 overflow-hidden">
                        <a-table :dataSource="history" :columns="columns" rowKey="id" :pagination="{ pageSize: 10 }" size="middle">
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'guest'">
                                    <div class="fw-bold text-body">{{ record.guest.full_name }}</div>
                                    <div class="small text-secondary">{{ record.guest.phone }}</div>
                                </template>
                                <template v-else-if="column.key === 'check_in'">
                                    <span class="small text-body">{{ formatDate(record.check_in) }}</span>
                                </template>
                                <template v-else-if="column.key === 'check_out'">
                                    <span class="small" :class="record.check_out ? '' : 'text-success fw-bold'">
                                        {{ record.check_out ? formatDate(record.check_out) : '🟢 Active' }}
                                    </span>
                                </template>
                                <template v-else-if="column.key === 'amount'">
                                    <span v-if="record.invoice" class="fw-black text-success">${{ record.invoice.total_amount }}</span>
                                    <span v-else class="text-secondary">-</span>
                                </template>
                                <template v-else-if="column.key === 'type'">
                                    <a-tag class="rounded-pill m-0">{{ record.booking_type.toUpperCase() }}</a-tag>
                                </template>
                                <template v-else-if="column.key === 'action'">
                                    <a-button size="small" type="link" @click="viewBooking(record)">{{ t('guesthouse.booking.details') }}</a-button>
                                </template>
                            </template>
                        </a-table>
                    </a-card>
                </div>
            </div>
        </div>

        <!-- ─── Lightbox ────────────────────────────────────────────────────── -->
        <a-modal v-model:open="lightboxVisible" :footer="null" centered width="700px" :bodyStyle="{ padding: 0 }">
            <img v-if="lightboxPhoto" :src="lightboxPhoto.image_url" :alt="lightboxPhoto.caption"
                 class="w-100 rounded-3 d-block" style="max-height: 80vh; object-fit: contain;" />
        </a-modal>

        <!-- ─── Add / Edit Item Modal ───────────────────────────────────────── -->
        <a-modal
            v-model:open="itemModalVisible"
            :title="editingItem ? 'Edit Item' : 'Add Item (បន្ថែមរបស់)'"
            @ok="submitItem"
            :confirm-loading="itemForm.processing"
            ok-text="Save"
            width="480px"
        >
            <a-form layout="vertical" class="mt-3">
                <a-form-item label="Item Name">
                    <a-input v-model:value="itemForm.name" placeholder="e.g. TV, Towel, Kettle" />
                </a-form-item>
                <div class="row g-3">
                    <div class="col-6">
                        <a-form-item label="Quantity">
                            <a-input-number v-model:value="itemForm.quantity" :min="1" class="w-100" />
                        </a-form-item>
                    </div>
                    <div class="col-6">
                        <a-form-item label="Condition">
                            <a-select v-model:value="itemForm.condition" class="w-100">
                                <a-select-option value="good">✅ Good</a-select-option>
                                <a-select-option value="damaged">⚠️ Damaged</a-select-option>
                                <a-select-option value="missing">❌ Missing</a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>
                </div>
                <a-form-item label="Description">
                    <a-textarea v-model:value="itemForm.description" :rows="2" />
                </a-form-item>
                <a-form-item label="Image">
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <div v-if="imagePreview || editingItem?.image_url"
                             class="rounded-3 overflow-hidden border flex-shrink-0"
                             style="width: 72px; height: 72px;">
                            <img :src="imagePreview || editingItem?.image_url" class="w-100 h-100 object-fit-cover" />
                        </div>
                        <label class="btn btn-sm bg-body-secondary border rounded-3 cursor-pointer px-3 py-2 d-flex align-items-center gap-2">
                            <upload-outlined />
                            <span class="small fw-bold">{{ imagePreview ? 'Change' : 'Upload' }}</span>
                            <input type="file" accept="image/*" class="d-none" @change="onImageSelect" />
                        </label>
                    </div>
                </a-form-item>
            </a-form>
        </a-modal>
    </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { message, Modal } from 'ant-design-vue';
import {
    ArrowLeftOutlined,
    DollarOutlined, CalendarOutlined, TeamOutlined,
    PlusOutlined, EditOutlined, DeleteOutlined,
    UploadOutlined, PictureOutlined,
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';

const { t } = useI18n();

const props = defineProps(['room', 'history', 'summary']);

const columns = computed(() => [
    { title: t('guesthouse.fields.guest'),     key: 'guest' },
    { title: t('guesthouse.fields.checkin'),   key: 'check_in' },
    { title: t('guesthouse.fields.checkout'),  key: 'check_out' },
    { title: t('guesthouse.fields.type'),      key: 'type' },
    { title: t('guesthouse.fields.amount'),    key: 'amount' },
    { title: t('action.action') || 'Action',   key: 'action' },
]);

const getStatusColor    = s => ({ available: 'success', occupied: 'error', cleaning: 'warning', maintenance: 'default' }[s] || 'default');
const getTypeColor      = t => ({ standard: 'blue', deluxe: 'purple', vip: 'orange' }[t] || 'default');
const getConditionColor = c => ({ good: 'success', damaged: 'orange', missing: 'error' }[c] || 'default');
const formatDate = d => dayjs(d).format('DD MMM YYYY, HH:mm');
const goBack = () => router.get(route('guesthouse.rooms.index'));

// ─── Main Image ──────────────────────────────────────────────────────────────
const uploadMain = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('image', file);
    router.post(route('guesthouse.rooms.main-image', props.room.id), fd, {
        forceFormData: true,
        onSuccess: () => message.success('Main image updated!'),
    });
};

// ─── Gallery ─────────────────────────────────────────────────────────────────
const uploadGallery = (e) => {
    const files = [...e.target.files];
    if (!files.length) return;
    const fd = new FormData();
    files.forEach(f => fd.append('images[]', f));
    router.post(route('guesthouse.rooms.gallery.store', props.room.id), fd, {
        forceFormData: true,
        onSuccess: () => message.success(`${files.length} photo(s) added!`),
    });
};

const deleteGalleryPhoto = (id) => {
    Modal.confirm({
        title: 'Remove this photo?',
        okText: 'Delete', okType: 'danger',
        onOk: () => router.delete(route('guesthouse.rooms.gallery.destroy', id), {
            onSuccess: () => message.success('Photo removed.')
        })
    });
};

// ─── Lightbox ────────────────────────────────────────────────────────────────
const lightboxVisible = ref(false);
const lightboxPhoto   = ref(null);
const openLightbox = (photo) => {
    lightboxPhoto.value = photo;
    lightboxVisible.value = true;
};

// ─── Item Modal ──────────────────────────────────────────────────────────────
const itemModalVisible = ref(false);
const editingItem      = ref(null);
const imagePreview     = ref(null);
const imageFile        = ref(null);

const itemForm = reactive({ name: '', description: '', quantity: 1, condition: 'good', processing: false });

const resetForm = () => {
    Object.assign(itemForm, { name: '', description: '', quantity: 1, condition: 'good', processing: false });
    imagePreview.value = null; imageFile.value = null; editingItem.value = null;
};

const openAddItem  = () => { resetForm(); itemModalVisible.value = true; };
const openEditItem = (item) => {
    resetForm();
    editingItem.value = item;
    Object.assign(itemForm, { name: item.name, description: item.description || '', quantity: item.quantity, condition: item.condition });
    itemModalVisible.value = true;
};

const onImageSelect = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    imageFile.value = file;
    imagePreview.value = URL.createObjectURL(file);
};

const submitItem = () => {
    if (!itemForm.name.trim()) { message.error('Name is required'); return; }
    const fd = new FormData();
    fd.append('name',        itemForm.name);
    fd.append('description', itemForm.description);
    fd.append('quantity',    itemForm.quantity);
    fd.append('condition',   itemForm.condition);
    if (imageFile.value) fd.append('image', imageFile.value);

    itemForm.processing = true;

    const url = editingItem.value
        ? route('guesthouse.rooms.items.update', editingItem.value.id)
        : route('guesthouse.rooms.items.store', props.room.id);

    router.post(url, fd, {
        forceFormData: true,
        onSuccess: () => { itemModalVisible.value = false; resetForm(); message.success('Saved!'); },
        onFinish:  () => { itemForm.processing = false; }
    });
};

const deleteItem = (id) => {
    Modal.confirm({
        title: 'Remove this item?', okText: 'Delete', okType: 'danger',
        onOk: () => router.delete(route('guesthouse.rooms.items.destroy', id), {
            onSuccess: () => message.success('Item removed.')
        })
    });
};

const viewBooking = (booking) => {
    router.get(route('guesthouse.bookings.index'), { search: booking.id });
};
</script>

<style scoped>
.object-fit-cover { object-fit: cover; }
.cursor-pointer   { cursor: pointer; }

.gallery-item:hover .gallery-delete-btn { opacity: 1; }
.gallery-delete-btn { opacity: 0; transition: opacity 0.2s ease; }

:deep(.ant-card-head-title) { font-weight: 800; }
</style>







<template>
    <AuthenticatedLayout>
        <div class="banner-manager-container">
            
            <div class="header-section">
                <h1 class="page-title">
                    <appstore-outlined /> Banner Manager
                </h1>
                <p class="subtitle">Drag items to reorder. No extra libraries required.</p>
            </div>

            <!-- ALERTS -->
            <div class="alert-section" v-if="successMessage || errorMessage">
                <a-alert v-if="successMessage" type="success" :message="successMessage" show-icon closable @close="successMessage = ''" />
                <a-alert v-if="errorMessage" type="error" :message="errorMessage" show-icon closable @close="errorMessage = ''" />
            </div>

            <a-row :gutter="24">
                
                <!-- 👈 LEFT: FORM & LIST -->
                <a-col :xs="24" :lg="14">
                    
                    <!-- ➕ ADD SLIDE -->
                    <a-card class="action-card mb-6" title="Add New Slide" :bordered="false">
                        <div class="upload-area" @click="triggerFileInput" @dragover.prevent @drop.prevent="handleDropUpload">
                            <input type="file" ref="fileInput" class="hidden-input" @change="handleImage" accept="image/*" />
                            
                            <div v-if="previewImage" class="preview-box">
                                <img :src="previewImage" class="preview-img" />
                                <div class="overlay"><span class="change-text">Change Image</span></div>
                            </div>
                            <div v-else class="placeholder-box">
                                <cloud-upload-outlined class="upload-icon" />
                                <p class="upload-text">Click or Drag image here</p>
                            </div>
                        </div>

                        <a-form layout="vertical" class="mt-4">
                            <a-row :gutter="16">
                                <a-col :span="16">
                                    <a-form-item label="Target Link">
                                        <a-input v-model:value="link" placeholder="e.g., /products/sale" prefix="🔗" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="8">
                                    <a-form-item label="Sort Order">
                                        <a-input-number v-model:value="sortOrder" :min="0" class="w-full" />
                                    </a-form-item>
                                </a-col>
                            </a-row>
                            <a-button type="primary" block size="large" @click="storeSlide" :loading="loadingAdd">
                                <plus-circle-outlined /> Add Slide
                            </a-button>
                        </a-form>
                    </a-card>

                    <!-- 📋 NATIVE DRAGGABLE LIST -->
                    <a-card class="list-card" title="Current Slides (Drag to Reorder)" :bordered="false">
                        
                        <div v-if="loadingList" class="p-4 text-center">
                            <a-spin />
                        </div>

                        <div v-else class="custom-drag-list">
                            
                            <!-- VUE TRANSITION GROUP FOR ANIMATION -->
                            <transition-group name="flip-list" tag="div">
                                <div 
                                    v-for="(slide, index) in slides" 
                                    :key="slide.id"
                                    class="slide-row"
                                    :class="{ 'dragging': draggedIndex === index }"
                                    draggable="true"
                                    @dragstart="onDragStart(index)"
                                    @dragover.prevent
                                    @dragenter.prevent
                                    @drop="onDrop(index)"
                                >
                                    <!-- Drag Handle Icon -->
                                    <div class="drag-handle">
                                        <holder-outlined />
                                    </div>

                                    <!-- Image -->
                                    <div class="row-thumb">
                                        <img :src="'/storage/' + slide.image" />
                                    </div>

                                    <!-- Info -->
                                    <div class="row-info">
                                        <div class="row-link" :title="slide.link">{{ slide.link || 'No Link' }}</div>
                                        <a-tag color="blue" class="mt-1">#{{ index + 1 }}</a-tag>
                                    </div>

                                    <!-- Actions -->
                                    <div class="row-actions">
                                        <a-button type="text" size="small" @click="openEdit(slide)">
                                            <edit-outlined style="color: #1890ff;" />
                                        </a-button>
                                        <a-popconfirm title="Delete?" ok-text="Yes" cancel-text="No" @confirm="destroySlide(slide.id)">
                                            <a-button type="text" danger size="small">
                                                <delete-outlined />
                                            </a-button>
                                        </a-popconfirm>
                                    </div>
                                </div>
                            </transition-group>

                            <div v-if="slides.length === 0" class="text-center text-gray-400 py-4">
                                No slides found.
                            </div>
                        </div>

                    </a-card>
                </a-col>

                <!-- 👉 RIGHT: PREVIEW -->
                <a-col :xs="24" :lg="10">
                    <div class="preview-sticky">
                        <div class="phone-mockup">
                            <div class="phone-header"><div class="notch"></div></div>
                            <div class="phone-screen">
                                <div class="mock-nav"><span>My Shop</span> <span>🛒</span></div>
                                <div class="carousel-wrapper">
                                    <a-carousel autoplay v-if="slides.length > 0" arrows>
                                        <div v-for="slide in slides" :key="slide.id" class="slide-item">
                                            <img :src="'/storage/' + slide.image" />
                                        </div>
                                    </a-carousel>
                                    <div v-else class="empty-slide-state"><file-image-outlined style="font-size:32px;"/></div>
                                </div>
                                <div class="mock-content">
                                    <div class="mock-line" style="width: 80%"></div>
                                    <div class="mock-line" style="width: 60%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a-col>
            </a-row>

            <!-- EDIT MODAL -->
            <a-modal v-model:open="editModal" title="Edit Slide" ok-text="Save" cancel-text="Cancel" @ok="submitUpdate" :confirm-loading="loadingUpdate">
                <div class="current-img-box mb-4">
                    <img :src="editData.image_preview" class="edit-preview-img" />
                    <input type="file" @change="handleEditImage" class="mt-2" />
                </div>
                <a-input v-model:value="editData.link" placeholder="Link" />
            </a-modal>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref, onMounted } from "vue";
import axios from "axios";
import { notification } from 'ant-design-vue';
import { 
    AppstoreOutlined, CloudUploadOutlined, PlusCircleOutlined, 
    EditOutlined, DeleteOutlined, LeftCircleOutlined, 
    RightCircleOutlined, HolderOutlined, FileImageOutlined 
} from '@ant-design/icons-vue';

// STATE
const slides = ref([]);
const loadingList = ref(false);
const loadingAdd = ref(false);
const loadingUpdate = ref(false);
const successMessage = ref("");
const errorMessage = ref("");
const fileInput = ref(null);
const props = defineProps({ featureId: Number });

// --- NATIVE DRAG & DROP LOGIC (NO LIBRARY) ---
const draggedIndex = ref(null);

const onDragStart = (index) => {
    draggedIndex.value = index;
};

const onDrop = (dropIndex) => {
    const itemToMove = slides.value[draggedIndex.value];
    // Remove from old position
    slides.value.splice(draggedIndex.value, 1);
    // Insert at new position
    slides.value.splice(dropIndex, 0, itemToMove);
    
    draggedIndex.value = null; // Reset

    // Send new order to backend
    saveOrder();
};

const saveOrder = () => {
    const orderedIds = slides.value.map((slide, index) => ({
        id: slide.id,
        sort_order: index + 1
    }));

    axios.post('/slideshows/reorder', { slides: orderedIds })
        .then(() => notification.success({ message: 'Order Saved', duration: 1.5 }))
        .catch(() => {
            notification.error({ message: 'Save Failed' });
            loadSlides(); // Revert on error
        });
};

// --- CRUD LOGIC ---
const loadSlides = () => {
    loadingList.value = true;
    axios.get(`/slideshows/${props.featureId ?? 'null'}`)
        .then(res => slides.value = res.data.sort((a, b) => a.sort_order - b.sort_order))
        .catch(() => errorMessage.value = "Load failed")
        .finally(() => loadingList.value = false);
};
onMounted(loadSlides);

const imageFile = ref(null);
const previewImage = ref(null);
const link = ref("");
const sortOrder = ref(0);

const triggerFileInput = () => fileInput.value.click();
const handleImage = (e) => {
    const file = e.target.files[0];
    if (file) { imageFile.value = file; previewImage.value = URL.createObjectURL(file); }
};
const handleDropUpload = (e) => {
    const file = e.dataTransfer.files[0];
    if (file && file.type.startsWith('image/')) { imageFile.value = file; previewImage.value = URL.createObjectURL(file); }
};

const storeSlide = () => {
    if (!imageFile.value) return errorMessage.value = "Select an image";
    loadingAdd.value = true;
    const form = new FormData();
    form.append("feature_id", props.featureId ?? "");
    form.append("image", imageFile.value);
    form.append("link", link.value);
    form.append("sort_order", sortOrder.value || (slides.value.length + 1));

    axios.post("/slideshows", form)
        .then(() => {
            successMessage.value = "Added!";
            imageFile.value = null; previewImage.value = null; link.value = ""; sortOrder.value = 0;
            loadSlides();
        })
        .catch(err => errorMessage.value = "Add failed")
        .finally(() => loadingAdd.value = false);
};

// Edit / Delete
const editModal = ref(false);
const editData = ref({ id: null, link: "", image: null, image_preview: null });
const openEdit = (item) => {
    editData.value = { id: item.id, link: item.link, image: null, image_preview: "/storage/" + item.image };
    editModal.value = true;
};
const handleEditImage = (e) => {
    const file = e.target.files[0];
    editData.value.image = file;
    editData.value.image_preview = URL.createObjectURL(file);
};
const submitUpdate = () => {
    loadingUpdate.value = true;
    const form = new FormData();
    form.append("link", editData.value.link);
    if (editData.value.image) form.append("image", editData.value.image);
    axios.post(`/slideshows/${editData.value.id}`, form)
        .then(() => { successMessage.value = "Updated!"; editModal.value = false; loadSlides(); })
        .finally(() => loadingUpdate.value = false);
};
const destroySlide = (id) => {
    axios.delete(`/slideshows/${id}`).then(() => { successMessage.value = "Deleted"; loadSlides(); });
};
</script>

<style scoped>
/* 🎨 DRAGGABLE LIST STYLING */
.slide-row {
    display: flex;
    align-items: center;
    border: 1px solid #f0f0f0;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 10px;
    cursor: grab; /* Shows hand icon */
    transition: transform 0.2s, box-shadow 0.2s;
}

.slide-row:active {
    cursor: grabbing; /* Clenched hand on click */
}

/* Hover effect */
.slide-row:hover {
    border-color: #1890ff;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

/* Dragging state */
.slide-row.dragging {
    opacity: 0.5;
    background: #e6f7ff;
    border: 1px dashed #1890ff;
}

/* Vue List Transitions for smooth swapping */
.flip-list-move {
    transition: transform 0.3s ease;
}

.drag-handle {
    margin-right: 15px;
    color: #999;
    font-size: 18px;
    cursor: grab;
}

.row-thumb {
    width: 80px;
    height: 45px;
    border-radius: 4px;
    overflow: hidden;
    margin-right: 15px;
    background: #eee;
}
.row-thumb img { width: 100%; height: 100%; object-fit: cover; }

.row-info { flex: 1; overflow: hidden; }
.row-link { font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 14px; }

/* 📥 UPLOAD */
.banner-manager-container { max-width: 1200px; margin: 0 auto; padding: 24px; }
.upload-area { border: 2px dashed #d9d9d9; background: #fafafa; border-radius: 12px; height: 180px; display: flex; flex-direction: column; justify-content: center; align-items: center; cursor: pointer; position: relative; overflow: hidden; }
.upload-area:hover { border-color: #1890ff; background: #f0f7ff; }
.preview-box { width: 100%; height: 100%; position: relative; }
.preview-img { width: 100%; height: 100%; object-fit: cover; }
.overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; opacity: 0; transition: 0.2s; }
.preview-box:hover .overlay { opacity: 1; }
.change-text { color: #fff; font-weight: 600; border: 1px solid #fff; padding: 4px 8px; border-radius: 4px; }
.placeholder-box { text-align: center; color: #8c8c8c; }
.upload-icon { font-size: 32px; color: #1890ff; margin-bottom: 8px; }
.hidden-input { display: none; }

/* 📱 MOCKUP */
.preview-sticky { position: sticky; top: 20px; }
.phone-mockup { width: 280px; height: 560px; background: #000; border-radius: 36px; margin: 0 auto; padding: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
.phone-screen { background: #fff; width: 100%; height: 100%; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; }
.mock-nav { height: 45px; border-bottom: 1px solid #eee; display: flex; align-items: center; justify-content: space-between; padding: 0 16px; font-weight: bold; }
.carousel-wrapper { height: 140px; background: #f0f0f0; }
:deep(.slick-slide img) { width: 100%; height: 140px; object-fit: cover; }
.empty-slide-state { height: 100%; display: flex; align-items: center; justify-content: center; color: #ccc; }
.mock-content { padding: 15px; flex: 1; background: #f9f9f9; }
.mock-line { height: 12px; background: #eee; border-radius: 6px; margin-bottom: 10px; }

/* ✏️ EDIT */
.current-img-box { height: 120px; border-radius: 6px; overflow: hidden; border: 1px solid #eee; }
.edit-preview-img { width: 100%; height: 100%; object-fit: cover; }
</style>
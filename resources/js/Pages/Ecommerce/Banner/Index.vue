
<template>
    <AuthenticatedLayout>
        <div class="banner-manager-container">

            <div class="alert-section" v-if="successMessage || errorMessage">
                <a-alert v-if="successMessage" type="success" :message="successMessage" show-icon closable
                    @close="successMessage = ''" />
                <a-alert v-if="errorMessage" type="error" :message="errorMessage" show-icon closable
                    @close="errorMessage = ''" />
            </div>




            
            <a-row :gutter="24">

                <a-col :xs="24" :lg="14">


                    
              <a-page-header
        title="banner-manager"
        sub-title="Manage your banner-manager"
        style="padding: 0 0 24px 0;"
      >
        <template #extra>
          <a-space>
                              <BtnCreate @click="openCreateModal"class="mb-2"/>

          </a-space>
        </template>
      </a-page-header>


                        <div v-if="loadingList" class="p-4 text-center">
                            <a-spin />
                        </div>

                        <div v-else class="custom-drag-list">
                            <transition-group name="flip-list" tag="div">
                                <a-card v-for="(slide, index) in slides" :key="slide.id" class="slide-row"
                                    :class="{ 'dragging': draggedIndex === index }" draggable="true"
                                    @dragstart="onDragStart(index)" @dragover.prevent @dragenter.prevent
                                    @drop="onDrop(index)">

                                    <a-row >
                                        <a-col>
                                    <div class="drag-handle"><holder-outlined /></div>

                                        </a-col>
                                        <a-col>
                                               <div class="row-thumb">
                                        <img :src="getImageUrl(slide.image)" />
                                    </div>


                                        </a-col>
                                        <a-col>
     <div class="row-info">
                                        <div class="row-link" :title="slide.link">{{ slide.link || 'No Link' }}</div>
                                        <a-tag color="blue" class="mt-1">#{{ index + 1 }}</a-tag>
                                    </div>

    
                                        </a-col>
                                        <a-col>
     <a-space >
                                        <BtnEdit @click="openEditModal(slide)" />
                                        <a-popconfirm title="Delete?" ok-text="Yes" cancel-text="No"
                                            @confirm="destroySlide(slide.id)">
                                            <BtnDelete/>
                                        </a-popconfirm>
                                        </a-space>
                                        </a-col>

                                    </a-row>

                                 
                               
                                   
                                    </a-card>
                            </transition-group>


                            <div v-if="slides.length === 0" class="text-center text-gray-400 py-4">
                                No slides found. Click "Add New Slide" to start.
                            </div>
                        </div>

                </a-col>

                <a-col :xs="24" :lg="10">
                    <div class="preview-sticky">
                        <div class="phone-mockup">
                            <div class="phone-header">
                                <div class="notch"></div>
                            </div>
                            <div class="phone-screen">
                                <div class="mock-nav"><span>My Shop</span> <span>🛒</span></div>
                                <div class="carousel-wrapper">
                                    
                                    <a-carousel autoplay v-if="slides.length > 0" arrows>

                                        <div v-for="slide in slides" :key="slide.id" class="slide-item">
                                            <img :src="getImageUrl(slide.image)" />
                                        </div>
                                    </a-carousel>

                                    <div v-else class="empty-slide-state"><file-image-outlined
                                            style="font-size:32px;" /></div>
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

            <a-modal v-model:open="modalVisible" :title="isEditing ? 'Edit Slide' : 'Add New Slide'"  @ok="handleModalSubmit" :confirm-loading="loadingSubmit">
                <a-form layout="vertical" class="mt-4">

                    <a-form-item label="Slide Image (Recommend 1200px+)" required>
                  

                        <ImageUploader 
                        v-model="form.image" 
                        
                        :label="isEditing ? 'Change Image' : 'Choose Banner'" name-prefix="slide"
                            :max-width="1200" :quality="0.9" :preview="currentImagePreview"
                            @optimized="(file) => (form.image = file)" />
                            {{ form }}

                        <span v-if="!isEditing && !form.image && submitAttempted" class="text-red-500 text-sm">Please
                            select an image</span>
                    </a-form-item>

                    <a-form-item label="Target Link">
                        <a-input v-model:value="form.link" placeholder="e.g., /products/sale" prefix="🔗" />
                    </a-form-item>

                    <a-form-item label="Sort Order">
                        <a-input-number v-model:value="form.sort_order" :min="0" class="w-full" />
                    </a-form-item>
                </a-form>
            </a-modal>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { ref, onMounted, reactive } from "vue";

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    import ImageUploader from '@/Pages/ImageUploader.vue';
    import axios from "axios";
    import { notification } from 'ant-design-vue';
    import {
        CloudUploadOutlined, PlusCircleOutlined,
        EditOutlined, DeleteOutlined,
        HolderOutlined, FileImageOutlined
    } from '@ant-design/icons-vue';

    // STATE
    const slides = ref([]);
    const loadingList = ref(false);
    const loadingSubmit = ref(false); // Used for both Add & Update loading state
    const successMessage = ref("");
    const errorMessage = ref("");
    const submitAttempted = ref(false);

    // MODAL STATE
    const modalVisible = ref(false);
    const isEditing = ref(false);
    const currentImagePreview = ref(null); // For showing existing image in edit mode

    // FORM DATA
    const form = reactive({
        id: null,
        image: null,
        link: "",
        sort_order: 0
    });

    // Helper: Fix Image URLs
    const getImageUrl = (path) => {
        if (!path) return '';
        if (path.startsWith('http')) return path;
        return '/storage/' + path;
    };

    // --- DRAG & DROP LOGIC ---
    const draggedIndex = ref(null);
    const onDragStart = (index) => { draggedIndex.value = index; };
    const onDrop = (dropIndex) => {
        const itemToMove = slides.value[draggedIndex.value];
        slides.value.splice(draggedIndex.value, 1);
        slides.value.splice(dropIndex, 0, itemToMove);
        draggedIndex.value = null;
        saveOrder();
    };

    const saveOrder = () => {
        const orderedIds = slides.value.map((slide, index) => ({
            id: slide.id,
            sort_order: index + 1
        }));
        axios.post('/slideshows/reorder', { slides: orderedIds })
            .then(() => notification.success({ message: 'Order Saved', duration: 1.5 }))
            .catch(() => { notification.error({ message: 'Save Failed' }); loadSlides(); });
    };

    // --- CRUD LOGIC ---
    const loadSlides = () => {
        loadingList.value = true;
        axios.get(`/slideshows`)
            .then(res => slides.value = res.data.sort((a, b) => a.sort_order - b.sort_order))
            .catch(() => errorMessage.value = "Load failed")
            .finally(() => loadingList.value = false);
    };
    onMounted(loadSlides);

    // ✅ OPEN CREATE MODAL
    const openCreateModal = () => {
        isEditing.value = false;
        submitAttempted.value = false;
        currentImagePreview.value = null;

        form.id = null;
        form.image = null;
        form.link = "";
        form.sort_order = slides.value.length + 1; // Auto suggest next order

        modalVisible.value = true;
    };

    // ✅ OPEN EDIT MODAL
    const openEditModal = (slide) => {
        isEditing.value = true;
        submitAttempted.value = false;

        // Set Form Data
        form.id = slide.id;
        form.image = null; // Reset new image input
        form.link = slide.link;
        form.sort_order = slide.sort_order;
        currentImagePreview.value = getImageUrl(slide.image); // Set preview for existing image

        modalVisible.value = true;
    };

    // ✅ HANDLE SUBMIT (DECIDE STORE OR UPDATE)
    const handleModalSubmit = () => {
        if (isEditing.value) {
            updateSlide();
        } else {
            storeSlide();
        }
    };

    const storeSlide = () => {
        submitAttempted.value = true;
        if (!form.image) return;

        loadingSubmit.value = true;
        const formData = new FormData();
        formData.append("image", form.image);
        formData.append("link", form.link);
        formData.append("sort_order", form.sort_order);

        axios.post("/slideshows", formData)
            .then(() => {
                successMessage.value = "Added Successfully!";
                modalVisible.value = false;
                loadSlides();
            })
            .catch(err => {
                if (err.response && err.response.data && err.response.data.error) {
                    errorMessage.value = err.response.data.error;
                } else {
                    errorMessage.value = "Failed to add slide";
                }
            })
            .finally(() => loadingSubmit.value = false);
    };

    const updateSlide = () => {
        loadingSubmit.value = true;
        const formData = new FormData();
        formData.append("link", form.link);
        formData.append("sort_order", form.sort_order);

        // Only append image if user selected a new one
        if (form.image) {
            formData.append("image", form.image);
        }

        axios.post(`/slideshows/${form.id}`, formData)
            .then(() => {
                successMessage.value = "Updated Successfully!";
                modalVisible.value = false;
                loadSlides();
            })
            .catch(() => notification.error({ message: 'Update Failed' }))
            .finally(() => loadingSubmit.value = false);
    };

    const destroySlide = (id) => {
        axios.delete(`/slideshows/${id}`).then(() => {
            successMessage.value = "Deleted";
            loadSlides();
        });
    };
</script>





<style scoped>
/* 🎨 DRAGGABLE LIST STYLING */
.slide-row {
    display: flex;
    align-items: center;
    border: 1px solid #f0f0f0;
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
.phone-screen { width: 100%; height: 100%; border-radius: 24px; overflow: hidden; display: flex; flex-direction: column; }
.mock-nav { height: 45px; border-bottom: 1px solid #eee; display: flex; align-items: center; justify-content: space-between; padding: 0 16px; font-weight: bold; }
.carousel-wrapper { height: 140px; background: #f0f0f0; }
:deep(.slick-slide img) { width: 100%; height: 140px; object-fit: cover; }
.empty-slide-state { height: 100%; display: flex; align-items: center; justify-content: center; color: #ccc; }
.mock-content { padding: 15px; flex: 1; background: #f9f9f9; }


</style>

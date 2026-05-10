<script setup>
import { ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    PlusOutlined, 
    LoadingOutlined, 
    BookOutlined,
    CloudUploadOutlined,
    InfoCircleOutlined,
    DeleteOutlined,
    CheckCircleOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    item: Object,
    categories: Array,
    locations: Array
})

const uploadLoading = ref(false)
const imageUrl = ref('')

const form = useForm({
    title: props.item?.title || '',
    author: props.item?.author || '',
    isbn: props.item?.isbn || '',
    category_id: props.item?.category_id || undefined,
    description: props.item?.description || '',
    cover_image: null,
    copies: props.item?.copies?.length 
        ? props.item.copies.map(c => ({ barcode: c.barcode, location_id: c.location_id })) 
        : [{ barcode: '', location_id: undefined }]
})

const addCopy = () => {
    form.copies.push({ barcode: '', location_id: undefined })
}

const removeCopy = (index) => {
    form.copies.splice(index, 1)
}

const beforeUpload = (file) => {
    const isJpgOrPng = file.type === 'image/jpeg' || file.type === 'image/png'
    if (!isJpgOrPng) {
        message.error(t('msg_invalid_image_type') || 'You can only upload JPG/PNG file!')
        return false
    }
    const isLt2M = file.size / 1024 / 1024 < 2
    if (!isLt2M) {
        message.error(t('msg_image_too_large') || 'Image must be smaller than 2MB!')
        return false
    }
    
    form.cover_image = file
    const reader = new FileReader()
    reader.readAsDataURL(file)
    reader.onload = () => {
        imageUrl.value = reader.result
    }
    return false
}

const submit = () => {
    if (props.item) {
        form.post(route('lms.books.update', props.item.id), {
            forceFormData: true,
            onSuccess: () => message.success(t('msg_update_success') || 'Book updated'),
            _method: 'put'
        })
    } else {
        form.post(route('lms.books.store'), {
            onSuccess: () => message.success(t('msg_create_success') || 'Book added to collection'),
        })
    }
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('book_management') || 'Book Management'">
        <PageHeader 
            :title="item ? t('edit_book') : t('add_new_book')" 
            @back="() => router.get(route('lms.books.index'))"
        />

        <a-form layout="vertical" class="pt-2">
            <a-row :gutter="24">
                <!-- MAIN CONTENT -->
                <a-col :xs="24" :lg="16">
                    <a-card :title="t('book_details') || 'Book Details'" class="mb-6 border-0 shadow-sm rounded-4">
                        <a-row :gutter="16">
                            <a-col :span="24">
                                <a-form-item :label="t('book_title')" required>
                                    <a-input v-model:value="form.title" :placeholder="t('enter_title_placeholder')" size="large" class="rounded-4 font-bold" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="12">
                                <a-form-item :label="t('author')">
                                    <a-input v-model:value="form.author" :placeholder="t('author_name')" class="rounded-4" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="12">
                                <a-form-item :label="t('isbn')">
                                    <a-input v-model:value="form.isbn" :placeholder="t('isbn_placeholder')" class="rounded-4" />
                                </a-form-item>
                            </a-col>
                            <a-col :span="24">
                                <a-form-item :label="t('description')" class="mb-0">
                                    <a-textarea v-model:value="form.description" :rows="4" :placeholder="t('book_description_placeholder')" class="rounded-4" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </a-card>

                    <!-- INVENTORY MANAGEMENT -->
                    <a-card :title="t('inventory_copies') || 'Inventory (Copies)'" class="border-0 shadow-sm rounded-4">
                        <div v-for="(copy, index) in form.copies" :key="index" class="p-4 bg-gray-50 rounded-4 mb-4 border border-gray-100 transition-all hover:border-blue-200">
                            <a-row :gutter="16" align="bottom">
                                <a-col :span="10">
                                    <a-form-item :label="t('barcode_id')" required class="mb-0">
                                        <a-input v-model:value="copy.barcode" :placeholder="t('unique_barcode')" class="rounded-4" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="10">
                                    <a-form-item :label="t('location')" required class="mb-0">
                                        <a-select v-model:value="copy.location_id" :placeholder="t('select_location')" class="rounded-4">
                                            <a-select-option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                                {{ loc.room }} - {{ loc.shelf }} ({{ loc.floor }})
                                            </a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>
                                <a-col :span="4" class="flex justify-end">
                                    <BtnDelete v-if="form.copies.length > 1" @click="removeCopy(index)" />
                                </a-col>
                            </a-row>
                        </div>
                        <a-button type="dashed" block @click="addCopy" class="rounded-4 flex items-center justify-center gap-1 border-gray-300">
                            <PlusOutlined /> {{ t('add_another_copy') || 'Add Copy' }}
                        </a-button>
                    </a-card>
                </a-col>

                <!-- SIDEBAR -->
                <a-col :xs="24" :lg="8">
                    <div class="sticky top-4 space-y-6">
                        <a-card :title="t('categorization')" class="border-0 shadow-sm rounded-4">
                            <a-form-item :label="t('category')" required class="mb-0">
                                <a-select v-model:value="form.category_id" :placeholder="t('select_category')" class="rounded-4">
                                    <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
                                </a-select>
                            </a-form-item>
                        </a-card>

                        <a-card :title="t('cover_image')" class="border-0 shadow-sm rounded-4">
                            <a-upload
                                name="cover_image"
                                list-type="picture-card"
                                :show-upload-list="false"
                                :before-upload="beforeUpload"
                                class="cover-uploader w-full"
                            >
                                <div v-if="imageUrl" class="relative group w-full h-full overflow-hidden rounded-4">
                                    <img :src="imageUrl" alt="cover" class="w-full h-full object-cover transition-transform group-hover:scale-105" />
                                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <CloudUploadOutlined class="text-white text-2xl" />
                                    </div>
                                </div>
                                <div v-else class="flex flex-col items-center justify-center">
                                    <loading-outlined v-if="uploadLoading" />
                                    <CloudUploadOutlined v-else class="text-2xl text-gray-300" />
                                    <div class="mt-2 text-xs text-gray-400 font-bold uppercase tracking-wider">{{ t('upload_cover') }}</div>
                                </div>
                            </a-upload>
                            
                            <div v-if="item?.cover_image && !imageUrl" class="mt-4">
                                <div class="text-[10px] text-gray-400 font-black uppercase mb-2">{{ t('current_cover') || 'Current Cover' }}</div>
                                <img :src="'/storage/' + item.cover_image" class="w-full rounded-4 shadow-sm border border-gray-100" />
                            </div>
                        </a-card>

                        <a-card class="border-0 shadow-sm rounded-4 bg-transparent" :body-style="{ padding: 0 }">
                            <a-button type="primary" block size="large" @click="submit" :loading="form.processing" class="rounded-4 h-14 text-lg font-bold flex items-center justify-center gap-2">
                                <CheckCircleOutlined />
                                {{ item ? t('update_book') : t('save_to_collection') }}
                            </a-button>
                        </a-card>
                    </div>
                </a-col>
            </a-row>
        </a-form>
    </AuthenticatedLayout>
</template>

<style scoped>
.rounded-4 { border-radius: 12px; }
:deep(.cover-uploader .ant-upload) {
    width: 100% !important;
    height: 240px !important;
    border-radius: 12px !important;
    border: 2px dashed #f0f0f0 !important;
    background: #fafafa !important;
    margin: 0 !important;
}
:deep(.cover-uploader .ant-upload:hover) {
    border-color: v-bind('token.colorPrimary') !important;
}
</style>







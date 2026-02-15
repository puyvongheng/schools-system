<template>
  <AuthenticatedLayout :title="item ? 'Edit Book' : 'Add New Book'">
    <div style="padding: 24px; max-width: 1200px; margin: 0 auto;">
      <a-page-header
        :title="item ? 'Edit Book' : 'Add New Book'"
        @back="() => router.get(route('lms.books.index'))"
        style="background: white; border-radius: 8px; margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);"
      />

      <a-form layout="vertical">
        <a-row :gutter="24">
          <!-- Main Info -->
          <a-col :xs="24" :md="16">
            <a-card title="Book Details" :bordered="false" style="margin-bottom: 24px">
              <a-row :gutter="16">
                <a-col :span="24">
                  <a-form-item label="Book Title" required>
                    <a-input v-model:value="form.title" placeholder="Enter full title" size="large" />
                  </a-form-item>
                </a-col>
                <a-col :span="12">
                  <a-form-item label="Author">
                    <a-input v-model:value="form.author" placeholder="Author name" />
                  </a-form-item>
                </a-col>
                <a-col :span="12">
                  <a-form-item label="ISBN">
                    <a-input v-model:value="form.isbn" placeholder="Unique ISBN" />
                  </a-form-item>
                </a-col>
                <a-col :span="24">
                  <a-form-item label="Description">
                    <a-textarea v-model:value="form.description" :rows="4" placeholder="Brief summary of the book" />
                  </a-form-item>
                </a-col>
              </a-row>
            </a-card>

            <!-- Copies Management -->
            <a-card title="Inventory (Copies)" :bordered="false">
              <div v-for="(copy, index) in form.copies" :key="index" style="margin-bottom: 16px; border-bottom: 1px solid #f0f0f0; padding-bottom: 16px;">
                <a-row :gutter="16" align="bottom">
                  <a-col :span="8">
                    <a-form-item label="Barcode/ID" required>
                      <a-input v-model:value="copy.barcode" placeholder="Unique barcode" />
                    </a-form-item>
                  </a-col>
                  <a-col :span="8">
                    <a-form-item label="Location" required>
                      <a-select v-model:value="copy.location_id" placeholder="Select location">
                        <a-select-option v-for="loc in locations" :key="loc.id" :value="loc.id">
                          {{ loc.room }} - {{ loc.shelf }} ({{ loc.floor }})
                        </a-select-option>
                      </a-select>
                    </a-form-item>
                  </a-col>
                  <a-col :span="4">
                    <a-button type="link" danger v-if="form.copies.length > 1" @click="removeCopy(index)">Remove</a-button>
                  </a-col>
                </a-row>
              </div>
              <a-button type="dashed" block @click="addCopy" style="margin-top: 8px">
                <PlusOutlined /> Add Copy
              </a-button>
            </a-card>
          </a-col>

          <!-- Sidebar -->
          <a-col :xs="24" :md="8">
            <a-flex vertical gap="24">
              <a-card title="Categorization" :bordered="false">
                <a-form-item label="Category" required>
                   <a-select v-model:value="form.category_id" placeholder="Select category">
                      <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
                   </a-select>
                </a-form-item>
              </a-card>

              <a-card title="Cover Image" :bordered="false">
                <a-upload
                  name="cover_image"
                  list-type="picture-card"
                  :show-upload-list="false"
                  :before-upload="beforeUpload"
                >
                  <img v-if="imageUrl" :src="imageUrl" alt="cover" style="width: 100%" />
                  <div v-else>
                    <loading-outlined v-if="uploadLoading" />
                    <plus-outlined v-else />
                    <div style="margin-top: 8px">Upload Cover</div>
                  </div>
                </a-upload>
                <div v-if="item?.cover_image" style="margin-top: 8px">
                    <a-typography-text type="secondary">Saved:</a-typography-text>
                    <img :src="'/storage/' + item.cover_image" style="width: 100%; border-radius: 4px; border: 1px solid #f0f0f0" />
                </div>
              </a-card>

              <a-card :bordered="false">
                <a-button type="primary" block size="large" @click="submit" :loading="form.processing">
                  {{ item ? 'Update Book' : 'Save Collection' }}
                </a-button>
              </a-card>
            </a-flex>
          </a-col>
        </a-row>
      </a-form>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { PlusOutlined, LoadingOutlined } from '@ant-design/icons-vue';
import { useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { message } from 'ant-design-vue';

const props = defineProps({
  item: Object,
  categories: Array,
  locations: Array
});

const uploadLoading = ref(false);
const imageUrl = ref('');

const form = useForm({
  title: props.item?.title || '',
  author: props.item?.author || '',
  isbn: props.item?.isbn || '',
  category_id: props.item?.category_id || undefined,
  description: props.item?.description || '',
  cover_image: null,
  copies: props.item?.copies?.length ? props.item.copies.map(c => ({ barcode: c.barcode, location_id: c.location_id })) : [{ barcode: '', location_id: undefined }]
});

const addCopy = () => {
  form.copies.push({ barcode: '', location_id: undefined });
};

const removeCopy = (index) => {
  form.copies.splice(index, 1);
};

const beforeUpload = (file) => {
  const isJpgOrPng = file.type === 'image/jpeg' || file.type === 'image/png';
  if (!isJpgOrPng) {
    message.error('You can only upload JPG/PNG file!');
    return false;
  }
  const isLt2M = file.size / 1024 / 1024 < 2;
  if (!isLt2M) {
    message.error('Image must smaller than 2MB!');
    return false;
  }
  
  form.cover_image = file;
  const reader = new FileReader();
  reader.readAsDataURL(file);
  reader.onload = () => {
    imageUrl.value = reader.result;
  };
  return false;
};

const submit = () => {
  if (props.item) {
    form.post(route('lms.books.update', props.item.id), {
      forceFormData: true,
      onSuccess: () => message.success('Book updated'),
      _method: 'put'
    });
  } else {
    form.post(route('lms.books.store'), {
      onSuccess: () => message.success('Book added to collection'),
    });
  }
};
</script>

<template>
  <AuthenticatedLayout :title="item ? t('edit_post') : t('new_post')">
    <a-card :bordered="false" class="form-container">
      <template #title>
        <PageHeader :title="item ? t('edit_post') : t('create_new_post')" />
      </template>
      <template #extra>
        <a-button @click="router.get(route('cms.posts.index'))" shape="round">
          <template #icon><ArrowLeftOutlined /></template>
          {{ t('back') }}
        </a-button>
      </template>

      <a-form layout="vertical" @finish="submit">
        <a-row :gutter="24">
          <a-col :xs="24" :lg="16">
            <a-space direction="vertical" size="large" style="width: 100%">
              <a-form-item :label="t('title')" v-bind="validateInfos.title">
                <a-input v-model:value="form.title" :placeholder="t('ph_enter_title')" size="large" />
              </a-form-item>

              <a-form-item :label="t('content')">
                <RichEditor v-model:value="form.content" />
              </a-form-item>
            </a-space>
          </a-col>

          <a-col :xs="24" :lg="8">
            <a-space direction="vertical" size="large" style="width: 100%">
              <a-card size="small" :title="t('publish_settings')">
                <a-space direction="vertical" style="width: 100%">
                  <a-form-item :label="t('status')">
                    <a-select v-model:value="form.status" style="width: 100%">
                      <a-select-option v-for="opt in status_options" :key="opt.value" :value="opt.value">
                        {{ t(opt.value) }}
                      </a-select-option>
                    </a-select>
                  </a-form-item>
                  <a-space justify="space-between" style="width: 100%">
                    <a-typography-text type="secondary">{{ t('featured_post') }}</a-typography-text>
                    <a-switch v-model:checked="form.is_featured" />
                  </a-space>
                  <a-button type="primary" block size="large" shape="round" @click="submit" :loading="form.processing">
                    {{ item ? t('update_post') : t('save_post') }}
                  </a-button>
                </a-space>
              </a-card>

              <a-card size="small" :title="t('featured_image')">
                <a-upload
                  v-model:file-list="featuredFileList"
                  list-type="picture-card"
                  :max-count="1"
                  :before-upload="() => false"
                  @change="handleFeaturedChange"
                >
                  <div v-if="featuredFileList.length < 1">
                    <PlusOutlined />
                    <div style="margin-top: 8px">{{ t('upload') }}</div>
                  </div>
                </a-upload>
                <div v-if="featuredSize" style="margin-top: 8px; text-align: center">
                  <a-typography-text type="secondary" size="small">
                    {{ t('size') }}: {{ featuredSize }} MB
                  </a-typography-text>
                </div>
                <div v-if="item?.featured_image && !featuredFileList.length" class="image-preview">
                  <a-image :src="'/storage/' + item.featured_image" />
                  <a-button danger type="text" block @click="removeFeatured(item.id)">{{ t('remove') }}</a-button>
                </div>
              </a-card>

              <a-card size="small" :title="t('gallery_images')">
                <a-upload
                  v-model:file-list="galleryFileList"
                  list-type="picture-card"
                  multiple
                  :before-upload="() => false"
                  @change="handleGalleryChange"
                >
                  <PlusOutlined />
                  <div style="margin-top: 8px">{{ t('upload') }}</div>
                </a-upload>
                <div v-if="item?.images?.length" class="gallery-grid">
                  <div v-for="img in item.images" :key="img.id" class="gallery-item">
                    <a-image :src="'/storage/' + img.image_path" :width="60" />
                    <a-button danger type="text" size="small" @click="removeGalleryImg(img.id)">
                      <template #icon><DeleteOutlined /></template>
                    </a-button>
                  </div>
                </div>
              </a-card>

              <a-card size="small" :title="t('categorization')">
                <a-form-item>
                  <template #label>
                    <a-space justify="space-between" style="width: 100%">
                      <span>{{ t('news.sidebar_cats') }}</span>
                      <a-button type="link" size="small" @click="router.get(route('cms.categories.index'))" style="padding: 0">
                        <template #icon><SettingOutlined /></template>
                      </a-button>
                    </a-space>
                  </template>
                  <a-select 
                    v-model:value="form.category_ids" 
                    mode="tags" 
                    style="width: 100%" 
                    :placeholder="t('ph_select_or_create_cat')"
                    :token-separators="[',']"
                  >
                    <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.name">{{ cat.name }}</a-select-option>
                  </a-select>
                </a-form-item>
                <a-form-item>
                  <template #label>
                    <a-space justify="space-between" style="width: 100%">
                      <span>{{ t('tags') }}</span>
                      <a-button type="link" size="small" @click="router.get(route('cms.tags.index'))" style="padding: 0">
                        <template #icon><SettingOutlined /></template>
                      </a-button>
                    </a-space>
                  </template>
                  <a-select 
                    v-model:value="form.tag_ids" 
                    mode="tags" 
                    style="width: 100%" 
                    :placeholder="t('ph_select_or_create_tag')"
                    :token-separators="[',']"
                  >
                    <a-select-option v-for="tag in tags" :key="tag.id" :value="tag.name">{{ tag.name }}</a-select-option>
                  </a-select>
                </a-form-item>
                <a-form-item>
                  <template #label>
                    <a-space justify="space-between" style="width: 100%">
                      <span>{{ t('info_type') }}</span>
                      <a-button type="link" size="small" @click="router.get(route('cms.categories.index'))" style="padding: 0">
                        <template #icon><SettingOutlined /></template>
                      </a-button>
                    </a-space>
                  </template>
                  <a-select v-model:value="form.category_id" style="width: 100%" :placeholder="t('ph_select')">
                    <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
                  </a-select>
                </a-form-item>
              </a-card>
            </a-space>
          </a-col>
        </a-row>
      </a-form>
    </a-card>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from "vue";
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm, router } from '@inertiajs/vue3';
import { Form, message, Modal, theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { PlusOutlined, ArrowLeftOutlined, DeleteOutlined, SettingOutlined } from '@ant-design/icons-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import RichEditor from '@/Pages/components/form/RichEditor.vue';
import axios from 'axios';
import { OptimizeImage } from '@/Pages/components/carmera_bqrcode/optimize_img.js';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const optimizer = new OptimizeImage({ maxWidth: 1200, maxHeight: 1200, quality: 0.8, aspectRatio: '16:9', crop: true });
const galleryOptimizer = new OptimizeImage({ maxWidth: 1000, maxHeight: 1000, quality: 0.7, crop: false });

const props = defineProps({ item: Object, categories: Array, tags: Array, status_options: Array });

const form = useForm({
  title: props.item?.title || '',
  content: props.item?.content || '',
  status: props.item?.status || 'draft',
  is_featured: props.item?.is_featured || false,
  featured_image: null,
  gallery_images: [],
  category_ids: props.item?.categories?.map(c => c.name) || [],
  tag_ids: props.item?.tags?.map(t => t.name) || [],
  category_id: props.item?.category_id || null,
  _method: props.item ? 'put' : 'post'
});

const featuredFileList = ref([]);
const galleryFileList = ref([]);
const featuredSize = ref(null);
const { validate, validateInfos } = Form.useForm(form, { title: [{ required: true, message: t('msg_please_enter_title') }] });

const handleFeaturedChange = async ({ fileList }) => {
  if (fileList.length > 0 && fileList[0].originFileObj) {
    try {
      const optimized = await optimizer.optimize(fileList[0].originFileObj);
      fileList[0].originFileObj = optimized;
      fileList[0].url = URL.createObjectURL(optimized);
      featuredSize.value = (optimized.size / (1024 * 1024)).toFixed(2);
    } catch (e) { console.error('Optimization failed', e); }
  } else { featuredSize.value = null; }
  featuredFileList.value = fileList;
  form.featured_image = fileList[0]?.originFileObj || null;
};

const handleGalleryChange = async ({ fileList }) => {
  for (let file of fileList) {
    if (file.originFileObj && !file.optimized) {
      try {
        const optimized = await galleryOptimizer.optimize(file.originFileObj);
        file.originFileObj = optimized;
        file.url = URL.createObjectURL(optimized);
        file.optimized = true;
      } catch (e) { console.error('Gallery optimization failed', e); }
    }
  }
  galleryFileList.value = fileList;
  form.gallery_images = fileList.map(f => f.originFileObj).filter(Boolean);
};

const submit = () => {
  validate().then(() => {
    form.post(route(props.item ? 'cms.posts.update' : 'cms.posts.store', props.item?.id), {
      forceFormData: true,
      onSuccess: () => message.success(props.item ? t('msg_post_updated') : t('msg_post_created')),
    });
  });
};

const removeFeatured = (id) => {
  Modal.confirm({
    title: t('msg_confirm_remove_image'),
    onOk: () => axios.delete(`/api/cms/posts/${id}/featured-image`).then(() => router.reload({ only: ['item'] }))
  });
};

const removeGalleryImg = (id) => {
  Modal.confirm({
    title: t('msg_confirm_remove_image'),
    onOk: () => axios.delete(`/api/cms/posts/images/${id}`).then(() => router.reload({ only: ['item'] }))
  });
};
</script>

<style scoped>
.form-container { margin: 24px; background: transparent; }
.image-preview { margin-top: 16px; text-align: center; }
.gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); gap: 12px; margin-top: 16px; }
.gallery-item { position: relative; border: 1px solid v-bind('token.colorBorderSecondary'); border-radius: 8px; padding: 4px; display: flex; flex-direction: column; align-items: center; }
:deep(.ant-card-head) { border-bottom: none; }
:deep(.ant-upload-select-picture-card) { width: 100% !important; aspect-ratio: 16/9; }
</style>







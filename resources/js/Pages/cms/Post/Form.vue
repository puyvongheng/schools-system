<template>
  <AuthenticatedLayout :title="item ? t('edit_post') : t('new_post')">
 


           <PageHeader    :title="item ? t('edit_post') : t('create_new_post')">
            <template #subTitle>
            </template>
            <template #extra>
             <Link :href="route('cms.posts.index')">
                <a-button type="default" size="small">
                    <template #icon><ArrowLeftOutlined /></template>
                    {{ t('back') }}
                </a-button>
            </Link>
            </template>
        </PageHeader>


      <a-form layout="vertical" @finish="submit">
        <a-row :gutter="24">
          
          <!-- LEFT COLUMN: Main Content -->
          <a-col :xs="24" :md="16">
            <a-card :bordered="false" style="box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
              <a-form-item :label="t('title')" name="title" v-bind="validateInfos.title">
                <a-input v-model:value="form.title" :placeholder="t('ph_enter_title')" size="large" />
              </a-form-item>

              <a-form-item :label="t('content')" name="content">
                 <a-textarea 
                  v-model:value="form.content" 
                  :placeholder="t('ph_body_content')" 
                  :rows="15" 
                />
              </a-form-item>
            </a-card>
          </a-col>

          <!-- RIGHT COLUMN: Sidebar -->
          <a-col :xs="24" :md="8">
            <a-flex vertical gap="24">
              
              <!-- Images -->
              <a-card :title="t('featured_image')" :bordered="false" style="box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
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
                <div v-if="item?.featured_image && !featuredFileList.length" style="margin-top: 10px">
                   <a-typography-text type="secondary">{{ t('current_image') }}:</a-typography-text>
                   <div class="image-wrapper" style="width: 100%; height: auto; margin-top: 8px">
                      <img :src="'/storage/' + item.featured_image" style="width: 100%; border-radius: 8px" />
                      <div class="image-overlay">
                         <a-button type="primary" danger shape="circle" @click="removeFeatured(item.id)">
                            <template #icon><DeleteOutlined /></template>
                         </a-button>
                      </div>
                   </div>
                </div>
              </a-card>

              <a-card :title="t('gallery_images')" :bordered="false" style="box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                <a-upload
                  v-model:file-list="galleryFileList"
                  list-type="picture-card"
                  multiple
                  :before-upload="() => false"
                  @change="handleGalleryChange"
                >
                  <div>
                    <PlusOutlined />
                    <div style="margin-top: 8px">{{ t('upload') }}</div>
                  </div>
                </a-upload>
                <div v-if="item?.images?.length" style="margin-top: 10px">
                   <a-typography-text type="secondary">Saved Gallery:</a-typography-text>
                   <a-flex gap="8" wrap="wrap" style="margin-top: 8px">
                     <div v-for="img in item.images" :key="img.id" class="image-wrapper">
                        <img :src="'/storage/' + img.image_path" class="gallery-thumb" />
                        <div class="image-overlay">
                           <a-button type="primary" danger shape="circle" size="small" @click="removeImage(img.id)">
                              <template #icon><DeleteOutlined /></template>
                           </a-button>
                        </div>
                     </div>
                   </a-flex>
                </div>
              </a-card>

              <!-- Settings -->
              <a-card :title="t('publish_settings')" :bordered="false" style="box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                <a-form-item :label="t('status')">
                  <a-select v-model:value="form.status" style="width: 100%">
                    <a-select-option v-for="opt in status_options" :key="opt.value" :value="opt.value">
                      {{ t(opt.value) }}
                    </a-select-option>
                  </a-select>
                </a-form-item>

                <a-form-item :label="t('options')">
                  <a-checkbox v-model:checked="form.is_featured">{{ t('featured_post') }}</a-checkbox>
                </a-form-item>
                
                <a-divider />
                
                <a-button type="primary" block size="large" @click="submit" :loading="form.processing">
                  {{ item ? t('update_post') : t('save_post') }}
                </a-button>
              </a-card>

              <!-- Taxonomy -->
              <a-card :title="t('categorization')" :bordered="false" style="box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                <a-form-item :label="t('categories')">
                  <a-select 
                    v-model:value="form.category_ids" 
                    mode="multiple" 
                    :placeholder="t('ph_select_categories')" 
                    style="width: 100%"
                  >
                    <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                      {{ cat.name }}
                    </a-select-option>
                  </a-select>
                </a-form-item>

                <a-form-item :label="t('tags')">
                  <a-select 
                    v-model:value="form.tag_ids" 
                    mode="multiple" 
                    :placeholder="t('ph_select_tags')" 
                    style="width: 100%"
                  >
                    <a-select-option v-for="tag in tags" :key="tag.id" :value="tag.id">
                      {{ tag.name }}
                    </a-select-option>
                  </a-select>
                </a-form-item>
              </a-card>

            </a-flex>
          </a-col>

        </a-row>
      </a-form>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from "vue";
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm, router } from '@inertiajs/vue3';
import { Form, message, Modal } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { PlusOutlined, DeleteOutlined, ArrowLeftOutlined } from '@ant-design/icons-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { Link } from '@inertiajs/vue3';

const { t } = useI18n();
import axios from 'axios';

const props = defineProps({
  item: Object,
  categories: Array,
  tags: Array,
  status_options: Array
});

const removeFeatured = (id) => {
  Modal.confirm({
    title: t('msg_delete_featured_image_confirm'),
    content: t('msg_confirm_remove_image'),
    onOk() {
      axios.delete(`/api/cms/posts/${id}/featured-image`).then(() => {
        message.success(t('msg_featured_image_removed'));
        router.reload({ only: ['item'] });
      });
    }
  });
};

const removeImage = (id) => {
  Modal.confirm({
    title: t('msg_delete_image_confirm'),
    content: t('msg_confirm_remove_image_permanent'),
    onOk() {
      axios.delete(`/api/cms/posts/images/${id}`).then(() => {
        message.success(t('msg_image_removed'));
        router.reload({ only: ['item'] });
      });
    }
  });
};

const useFormAnt = Form.useForm;

const form = useForm({
  title: props.item?.title || '',
  content: props.item?.content || '',
  status: props.item?.status || 'draft',
  is_featured: props.item?.is_featured || false,
  featured_image: null,
  gallery_images: [],
  category_ids: props.item?.categories?.map(c => c.id) || [],
  tag_ids: props.item?.tags?.map(t => t.id) || [],
  type: 'news',
  _method: props.item ? 'put' : 'post'
});

const featuredFileList = ref([]);
const galleryFileList = ref([]);

const handleFeaturedChange = ({ fileList }) => {
  featuredFileList.value = fileList;
  form.featured_image = fileList[0]?.originFileObj || null;
};

const handleGalleryChange = ({ fileList }) => {
  galleryFileList.value = fileList;
  form.gallery_images = fileList
    .map(f => f.originFileObj)
    .filter(f => f instanceof File);
};

const rules = {
  title: [{ required: true, message: t('msg_please_enter_title') }],
};

const { validate, validateInfos } = useFormAnt(form, rules);

const submit = () => {
  validate().then(() => {
    if (props.item) {
      // Use .post with _method: put because PHP doesn't handle files on native PUT
      form.post(route('cms.posts.update', props.item.id), {
        forceFormData: true,
        onSuccess: () => message.success(t('msg_post_updated')),
      });
    } else {
      form.post(route('cms.posts.store'), {
        forceFormData: true,
        onSuccess: () => message.success(t('msg_post_created')),
      });
    }
  }).catch(err => {
    console.log('error', err);
  });
};
</script>

<style scoped>
.image-wrapper {
  position: relative;
  width: 60px;
  height: 60px;
  border-radius: 4px;
  overflow: hidden;
}
.gallery-thumb {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.image-overlay {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s;
}
.image-wrapper:hover .image-overlay {
  opacity: 1;
}
</style>

<template>
  <AuthenticatedLayout :title="item ? t('edit_post') : t('new_post')">
    <div class="font-['Kantumruy_Pro'] space-y-8">
      <PageHeader :title="item ? t('edit_post') : t('create_new_post')">
        <template #extra>
          <Btn 
            :href="route('cms.posts.index')"
            shape="round"
            :iconName="ArrowLeftOutlined"
            :text="t('back')"
            class="!px-5 !py-2 !rounded-xl bg-white dark:bg-white/5 !text-slate-700 dark:!text-slate-200 !border-slate-200 dark:!border-slate-700"
          />
        </template>
      </PageHeader>

      <a-form layout="vertical" @finish="submit">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
          
          <!-- LEFT COLUMN: Main Content -->
          <div class="lg:col-span-8 space-y-8">
            <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 lg:p-10 shadow-xl border dark:border-slate-800 space-y-8">
              <a-form-item :label="t('title')" name="title" v-bind="validateInfos.title" class="!mb-0">
                <a-input v-model:value="form.title" :placeholder="t('ph_enter_title')" size="large" 
                  class="!rounded-2xl !bg-slate-50 dark:!bg-white/5 !border-none !px-6 !py-4 !text-lg !font-black dark:!text-white focus:!ring-4"
                  :style="{ '--tw-ring-color': token.colorPrimary + '20' }" />
              </a-form-item>

              <a-form-item :label="t('content')" name="content" class="!mb-0">
                <a-textarea 
                  v-model:value="form.content" 
                  :placeholder="t('ph_body_content')" 
                  :rows="20" 
                  class="!rounded-[2rem] !bg-slate-50 dark:!bg-white/5 !border-none !px-6 !py-6 !text-base !font-bold dark:!text-slate-300 focus:!ring-4"
                  :style="{ '--tw-ring-color': token.colorPrimary + '20' }"
                />
              </a-form-item>
            </div>
          </div>

          <!-- RIGHT COLUMN: Sidebar -->
          <div class="lg:col-span-4 space-y-8">
            <!-- Publish Settings -->
            <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 space-y-6">
              <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest m-0">{{ t('publish_settings') }}</h3>
              
              <div class="space-y-4">
                <a-form-item :label="t('status')" class="!mb-0">
                  <a-select v-model:value="form.status" class="w-full !rounded-xl overflow-hidden">
                    <a-select-option v-for="opt in status_options" :key="opt.value" :value="opt.value">
                      {{ t(opt.value) }}
                    </a-select-option>
                  </a-select>
                </a-form-item>

                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 flex items-center justify-between">
                  <span class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ t('featured_post') }}</span>
                  <a-switch v-model:checked="form.is_featured" />
                </div>
              </div>
              
              <Btn 
                @click="submit" 
                :disabled="form.processing"
                :loading="form.processing"
                block
                size="large"
                shape="round"
                gradient="primary"
                :iconName="form.processing ? LoadingOutlined : null"
                :text="item ? t('update_post') : t('save_post')"
                class="!py-4 !rounded-2xl"
              />
            </div>

            <!-- Featured Image -->
            <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 space-y-6">
              <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest m-0">{{ t('featured_image') }}</h3>
              
              <div class="relative group">
                <a-upload
                  v-model:file-list="featuredFileList"
                  list-type="picture-card"
                  :max-count="1"
                  :before-upload="() => false"
                  @change="handleFeaturedChange"
                  class="featured-uploader"
                >
                  <div v-if="featuredFileList.length < 1" class="flex flex-col items-center gap-2 text-slate-400">
                    <PlusOutlined class="text-xl" />
                    <div class="text-[10px] font-black uppercase tracking-wider">{{ t('upload') }}</div>
                  </div>
                </a-upload>

                <div v-if="item?.featured_image && !featuredFileList.length" class="mt-4 space-y-3">
                  <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider">{{ t('current_image') }}:</div>
                  <div class="relative rounded-2xl overflow-hidden shadow-lg aspect-video group">
                    <img :src="'/storage/' + item.featured_image" class="w-full h-full object-cover transition-transform group-hover:scale-110" />
                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                      <Btn @click.stop="removeFeatured(item.id)" 
                        shape="round"
                        :iconName="DeleteOutlined"
                        class="!w-10 !h-10 !rounded-full bg-red-500 !text-white hover:scale-110"
                      />
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Gallery Images -->
            <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 space-y-6">
              <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest m-0">{{ t('gallery_images') }}</h3>
              
              <div class="space-y-6">
                <a-upload
                  v-model:file-list="galleryFileList"
                  list-type="picture-card"
                  multiple
                  :before-upload="() => false"
                  @change="handleGalleryChange"
                  class="gallery-uploader"
                >
                  <div class="flex flex-col items-center gap-2 text-slate-400">
                    <PlusOutlined class="text-xl" />
                    <div class="text-[10px] font-black uppercase tracking-wider">{{ t('upload') }}</div>
                  </div>
                </a-upload>

                <div v-if="item?.images?.length" class="space-y-3">
                  <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Saved Gallery:</div>
                  <div class="grid grid-cols-3 gap-3">
                    <div v-for="img in item.images" :key="img.id" class="relative rounded-xl overflow-hidden shadow-md aspect-square group">
                      <img :src="'/storage/' + img.image_path" class="w-full h-full object-cover transition-transform group-hover:scale-110" />
                      <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                        <Btn @click.stop="removeImage(img.id)" 
                          shape="round"
                          :iconName="DeleteOutlined"
                          class="!w-8 !h-8 !rounded-full bg-red-500 !text-white hover:scale-110 !text-xs"
                        />
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Taxonomy -->
            <div class="bg-white dark:bg-antdark rounded-[2.5rem] p-8 shadow-xl border dark:border-slate-800 space-y-6">
              <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest m-0">{{ t('categorization') }}</h3>
              
              <div class="space-y-6">
                <a-form-item :label="t('categories')" class="!mb-0">
                  <a-select 
                    v-model:value="form.category_ids" 
                    mode="multiple" 
                    :placeholder="t('ph_select_categories')" 
                    class="w-full"
                  >
                    <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                      {{ cat.name }}
                    </a-select-option>
                  </a-select>
                </a-form-item>

                <a-form-item :label="t('tags')" class="!mb-0">
                  <a-select 
                    v-model:value="form.tag_ids" 
                    mode="multiple" 
                    :placeholder="t('ph_select_tags')" 
                    class="w-full"
                  >
                    <a-select-option v-for="tag in tags" :key="tag.id" :value="tag.id">
                      {{ tag.name }}
                    </a-select-option>
                  </a-select>
                </a-form-item>
              </div>
            </div>

          </div>
        </div>
      </a-form>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from "vue";
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm, router, Link } from '@inertiajs/vue3';
import { Form, message, Modal, theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { PlusOutlined, DeleteOutlined, ArrowLeftOutlined, LoadingOutlined } from '@ant-design/icons-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import axios from 'axios';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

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
:deep(.ant-upload.ant-upload-select-picture-card) {
  @apply !w-full !aspect-video !rounded-2xl !bg-slate-50 dark:!bg-white/5 !border-2 !border-dashed !border-slate-200 dark:!border-slate-800 !m-0;
}
:deep(.gallery-uploader .ant-upload.ant-upload-select-picture-card) {
  @apply !aspect-square !w-24 !h-24;
}
:deep(.ant-select-selector) {
  @apply !rounded-xl !bg-slate-50 dark:!bg-white/5 !border-none !px-4 !py-1 dark:!text-white;
}
:deep(.ant-form-item-label label) {
  @apply !text-[10px] !font-black !text-slate-400 !uppercase !tracking-widest;
}
</style>







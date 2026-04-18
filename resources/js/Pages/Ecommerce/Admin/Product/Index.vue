<script setup>
import { ref, reactive, computed } from 'vue';
import { 
    HistoryOutlined, EyeOutlined, PlusOutlined, 
    UploadOutlined, DeleteOutlined, ThunderboltOutlined,
    RightOutlined, ShopOutlined
} from '@ant-design/icons-vue';
import { router } from '@inertiajs/vue3';
import { message, Modal, notification } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';

// --- Props ---
const props = defineProps({
  products: Object,
  categories: Array,
  attributes: Array,
  error: String,
  myShops: Array,
  shop_id: [Number, String],
  filters: Object,
  ingredients_list: Array
});

const switchingShop = ref(false);
const { t } = useI18n();

const switchShop = async (shopId) => {
    switchingShop.value = true;
    try {
        const res = await axios.post('/shops/switch', { shop_id: shopId });
        notification.success({
            message: t('msg_shop_switched'),
            description: res.data?.message || t('msg_profile_updated'),
            duration: 2
        });
        setTimeout(() => window.location.reload(), 900);
    } catch (err) {
        notification.error({
            message: t('msg_switch_failed'),
            description: err.response?.data?.message || t('msg_failed'),
        });
        switchingShop.value = false;
    }
};

// --- State ---
const visible = ref(false);
const isEdit = ref(false);
const loading = ref(false);

// Variant Builder State
const selectedAttributes = ref([]);
const selectedOptions = ref({});
const variantMatrix = ref([]);

// --- Form State ---
const form = reactive({
  id: null,
  name: '',
  description: '',
  price: 0,
  qty: 0,
  category_id: null,
  store_id: null,
  image: null,
  gallery: [], // Multiple product images
  product_type: 'physical', // physical, digital, course, account
  product_metadata: {}, // Stores links, course info, or account platform
  has_variants: false,
  variants: [],
  option_images: {}, // Map optionId -> File
  ingredients: [], // [{ ingredient_id, quantity, name }]
});

// --- Computed ---
const availableAttributes = computed(() => {
  return props.attributes || [];
});

const selectedAttributeData = computed(() => {
  return selectedAttributes.value.map(attrId => {
    return availableAttributes.value.find(a => a.id === attrId);
  }).filter(Boolean);
});

// --- Methods ---
const openCreate = () => {
  resetForm();
  resetVariantBuilder();
  isEdit.value = false;
  visible.value = true;
};

const openEdit = (record) => {
  resetForm();
  resetVariantBuilder();
  Object.assign(form, {
    ...record,
    store_id: record.shop_id,
    has_variants: record.variants.length > 0,
    image: record.image, // Store existing path for preview
    gallery: record.gallery || [],
    ingredients: record.ingredients?.map(i => ({
        ingredient_id: i.id,
        name: i.name,
        quantity: i.pivot?.quantity || ''
    })) || [],
  });

  if (form.has_variants && record.variants.length > 0) {
    // Restore selected attributes and options from variants
    const attrs = new Set();
    const opts = {};

    record.variants.forEach(variant => {
      variant.attribute_values?.forEach(av => {
        attrs.add(av.attribute_id);
        if (!opts[av.attribute_id]) opts[av.attribute_id] = [];
        if (!opts[av.attribute_id].includes(av.id)) {
          opts[av.attribute_id].push(av.id);
        }
        // Map existing variant image back to the first available option
        if (variant.image && !form.option_images[av.id]) {
            form.option_images[av.id] = variant.image;
        }
      });
    });

    selectedAttributes.value = Array.from(attrs);
    selectedOptions.value = opts;
    
    // Map existing variants to the builder structure
    form.variants = record.variants.map(v => ({
      id: v.id,
      sku: v.sku,
      price: v.price,
      qty: v.stock || v.qty || 0,
      optionIds: v.attribute_values?.map(av => av.id) || []
    }));
    
    generateVariantMatrix();
  }

  
  isEdit.value = true;
  visible.value = true;
};

const resetForm = () => {
  Object.assign(form, {
    id: null, name: '', description: '', price: 0, qty: 0,
    category_id: null, store_id: null, image: null, 
    gallery: [], product_type: 'physical', product_metadata: {},
    has_variants: false, variants: [],
    option_images: {},
    ingredients: []
  });
};

const addIngredient = (id) => {
    const item = props.ingredients_list.find(i => i.id === id);
    if (item && !form.ingredients.find(ing => ing.ingredient_id === id)) {
        form.ingredients.push({
            ingredient_id: item.id,
            name: item.name,
            quantity: ''
        });
    }
};

const removeIngredient = (index) => {
    form.ingredients.splice(index, 1);
};

const resetVariantBuilder = () => {
  selectedAttributes.value = [];
  selectedOptions.value = {};
  variantMatrix.value = [];
};

// Variant Builder Functions
const toggleAttribute = (attrId) => {
  const index = selectedAttributes.value.indexOf(attrId);
  if (index > -1) {
    selectedAttributes.value.splice(index, 1);
    delete selectedOptions.value[attrId];
  } else {
    selectedAttributes.value.push(attrId);
    selectedOptions.value[attrId] = [];
  }
  generateVariantMatrix();
};

const toggleOption = (attrId, optionId) => {
  if (!selectedOptions.value[attrId]) {
    selectedOptions.value[attrId] = [];
  }
  const index = selectedOptions.value[attrId].indexOf(optionId);
  if (index > -1) {
    selectedOptions.value[attrId].splice(index, 1);
  } else {
    selectedOptions.value[attrId].push(optionId);
  }
  generateVariantMatrix();
};

const generateVariantMatrix = () => {
  // Get all selected options grouped by attribute
  const optionGroups = [];
  
  for (const attrId of selectedAttributes.value) {
    const options = selectedOptions.value[attrId] || [];
    if (options.length > 0) {
      const attr = availableAttributes.value.find(a => a.id === attrId);
      if (attr) {
        const optionData = options.map(optId => {
          const opt = attr.values?.find(v => v.id === optId) || 
                     attr.attributeOptions?.find(v => v.id === optId);
          return opt ? { id: optId, name: opt.value, attrId, attrName: attr.name } : null;
        }).filter(Boolean);
        if (optionData.length > 0) {
          optionGroups.push(optionData);
        }
      }
    }
  }

  // Generate all combinations
  if (optionGroups.length === 0) {
    variantMatrix.value = [];
    form.variants = [];
    return;
  }

  const combinations = optionGroups.reduce((acc, group) => {
    if (acc.length === 0) {
      return group.map(opt => [opt]);
    }
    return acc.flatMap(combo => 
      group.map(opt => [...combo, opt])
    );
  }, []);

  // Create variant matrix with existing data preserved
  variantMatrix.value = combinations.map(combo => {
    const optionIds = combo.map(c => c.id).join(',');
    const existing = form.variants.find(v => 
      Array.isArray(v.optionIds) ? v.optionIds.sort().join(',') === combo.map(c => c.id).sort().join(',') :
      v.optionIds === optionIds
    );
    
    return {
      id: existing?.id || null, // Preserve the ID
      options: combo,
      optionIds: combo.map(c => c.id),
      sku: existing?.sku || '',
      price: existing?.price || form.price || 0,
      qty: existing?.qty || 10,
    };
  });

  // Update form variants
  form.variants = variantMatrix.value.map(v => ({
    id: v.id, // Pass ID to form
    optionIds: v.optionIds,
    sku: v.sku,
    price: v.price,
    qty: v.qty,
  }));
};

const updateVariantField = (index, field, value) => {
  if (variantMatrix.value[index]) {
    variantMatrix.value[index][field] = value;
    if (form.variants[index]) {
      form.variants[index][field] = value;
    }
  }
};

const autoGenerateSKUs = () => {
    if (!form.name) return message.warning(t('msg_product_name_req'));
    variantMatrix.value.forEach((v, index) => {
        const optionNames = v.options.map(o => o.name).join('-').replace(/\s+/g, '');
        const prefix = form.name.substring(0, 3).toUpperCase();
        const rand = Math.floor(1000 + Math.random() * 9000);
        const newSku = `${prefix}-${optionNames}-${rand}`.toUpperCase();
        
        v.sku = newSku;
        if (form.variants[index]) form.variants[index].sku = newSku;
    });
    message.success('SKUs generated successfully');
};

const search = ref(props.filters?.search || '');

const handleTableChange = (pagination, filters, sorter) => {
  router.get('/admin/products', {
    page: pagination.current || 1,
    sortField: sorter.field,
    sortOrder: sorter.order,
    category_id: filters.category ? filters.category[0] : null,
    search: search.value
  }, { 
    preserveState: true,
    replace: true 
  });
};

const handleSearch = () => {
    router.get('/admin/products', {
        search: search.value,
        category_id: props.filters?.category_id,
        sortField: props.filters?.sortField,
        sortOrder: props.filters?.sortOrder
    }, { preserveState: true });
};


const handleImageChange = (info) => {
    const fileList = [...info.fileList];
    if (fileList.length > 0) {
        form.image = fileList[fileList.length - 1].originFileObj;
    }
};

const handleGalleryChange = (info) => {
    // Keep internal state in sync with Ant Design's fileList
    form.gallery = info.fileList;
};

const galleryFileList = computed(() => {
    return form.gallery.map((file, index) => {
        // If it's already an Ant Design file item (for new uploads during active session)
        if (file.uid && !file.url?.startsWith('/storage/')) return file;
        
        // Handle existing strings or formatted items
        const isStr = typeof file === 'string';
        return {
            uid: `gallery-${index}`,
            name: `image-${index}.png`,
            status: 'done',
            url: getPreviewUrl(file),
            originFileObj: isNewFile(file) ? file : (file.originFileObj || null)
        };
    });
});

const handleOptionImageChange = (optionId, info) => {
    const fileList = [...info.fileList];
    if (fileList.length > 0) {
        form.option_images[optionId] = fileList[fileList.length - 1].originFileObj;
    } else {
        delete form.option_images[optionId];
    }
};

const isNewFile = (val) => val instanceof File;

const getPreviewUrl = (val) => {
    if (!val) return '';
    if (isNewFile(val)) return URL.createObjectURL(val);
    if (typeof val === 'string') return `/storage/${val}`;
    return val.url || '';
};

const getVariantImage = (variant) => {
    if (!variant.optionIds) return null;
    // Find the first option that has an image in form.option_images
    const optionWithImage = variant.optionIds.find(oid => form.option_images[oid]);
    return optionWithImage ? form.option_images[optionWithImage] : null;
};

// Standardize Categories for a-tree-select
const treeCategories = computed(() => {
    const mapNode = (node) => ({
        label: node.name,
        value: node.id,
        icon: node.icon,
        children: (node.childrenRecursive || node.children_recursive || []).map(mapNode)
    });
    return props.categories?.map(mapNode) || [];
});

const handleSubmit = () => {
  if (!form.name) return message.error(t('msg_product_name_req'));
  if (!form.category_id) return message.error(t('msg_category_req'));
  
  loading.value = true;
  
  // For file uploads in Laravel/Inertia, we often use POST with _method spoofing for PUT
  const url = isEdit.value ? `/admin/products/${form.id}` : `/admin/products`;
  
  // Use router.post for both to support file uploads
  // Laravel's handle file uploads properly with POST + _method: 'PUT'
  // Separate new files from existing paths for the gallery
  const galleryFiles = form.gallery.map(f => f.originFileObj || (isNewFile(f) ? f : null)).filter(Boolean);
  const galleryExisting = form.gallery.map(f => {
      if (typeof f === 'string') return f;
      if (f.url && f.url.includes('/storage/')) return f.url.split('/storage/')[1];
      return null;
  }).filter(Boolean);

  // Handle Option Images (Files vs Existing Paths)
  const optionImagesFiles = {};
  const optionImagesExisting = {};
  Object.keys(form.option_images).forEach(id => {
      const val = form.option_images[id];
      if (isNewFile(val)) {
          optionImagesFiles[id] = val;
      } else if (val) {
          optionImagesExisting[id] = val;
      }
  });

  const data = {
    ...form,
    variants: JSON.stringify(form.variants),
    option_images: optionImagesFiles,
    option_images_existing: JSON.stringify(optionImagesExisting),
    gallery: galleryFiles, // New files
    gallery_existing: JSON.stringify(galleryExisting), // Retained paths
    shop_id: props.shop_id,
    _method: isEdit.value ? 'PUT' : 'POST'
  };

  router.post(url, data, {
    forceFormData: true,
    onSuccess: () => {
      message.success(isEdit.value ? t('msg_update_success') : t('msg_product_created'));
      visible.value = false;
      resetVariantBuilder();
    },
    onError: (err) => {
        console.error(err);
        message.error(t('msg_val_error') + ': ' + Object.values(err).join(', '));
    },
    onFinish: () => loading.value = false,
  });
};



const destroy = (id) => {
  Modal.confirm({
    title: t('msg_confirm_delete_action'),
    content: t('msg_action_undone'),
    okText: t('yes_delete'),
    okType: 'danger',
    onOk() {
      router.delete(`/admin/products/${id}`, {
        onSuccess: () => message.success(t('msg_deleted')),
      });
    },
  });
};


    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';



    const getCategoryPath = (category) => {
        if (!category) return 'No Category';
        const path = [];
        const findRecursive = (target, currentList) => {
            if (!currentList) return false;
            for (let c of currentList) {
                if (c.id === target.id) { path.push(c.name); return true; }
                if (c.childrenRecursive?.length) {
                    if (findRecursive(target, c.childrenRecursive)) {
                        path.unshift(c.name);
                        return true;
                    }
                }
            }
            return false;
        };
        findRecursive(category, props.categories);
        return path.join(' > ') || category.name || 'Unknown Category';
    };
</script>





<template>
  <AuthenticatedLayout :header-title="t('products_management')">
    <div class="page-container p-6">
      
      <div v-if="error === 'No active shop selected.' && myShops?.length" class="shop-selection-view">
          <div class="text-center mb-8">
              <h2 class="fs-4 fw-bold">{{ t('select_shop_to_manage') }}</h2>
              <p class="text-secondary">{{ t('choose_store_inventory') }}</p>
          </div>

          <div class="row g-4 justify-content-center">
              <div v-for="shop in myShops" :key="shop.id" class="col-12 col-sm-6 col-md-4 col-lg-3">
                  <a-card 
                      hoverable 
                      class="shop-choice-card text-center border-0 shadow-sm rounded-4"
                      @click="switchShop(shop.id)"
                  >
                      <a-spin :spinning="switchingShop" tip="Switching...">
                          <div class="shop-avatar mx-auto mb-3 border-4 border-white shadow-sm overflow-hidden" style="width: 80px; height: 80px; border-radius: 20px;">
                              <img :src="shop.logo ? `/storage/${shop.logo}` : '/images/default-shop.png'" class="w-100 h-100 object-fit-cover" />
                          </div>
                          <h3 class="fw-bold fs-6 mb-1">{{ shop.name }}</h3>
                          <a-tag color="blue" size="small">{{ shop.role || 'Owner' }}</a-tag>
                      </a-spin>
                  </a-card>
              </div>
          </div>
      </div>

      <div v-else>



            
                <a-page-header
        :title="t('products')"
        :sub-title="t('manage_product_details')"
        style="padding: 0 0 24px 0;"
      >
        <template #extra>
          <a-space>
                   <a-input-search
                          v-model:value="search"
                          :placeholder="t('search_products')"
                          @search="handleSearch"
                          allow-clear
                      />

                <Link :href="route('admin.stock-logs.index')">
                      <a-button >
                          <template #icon><HistoryOutlined /></template>
                          {{ t('stock_history') }}
                      </a-button>
                  </Link>
                  <BtnCreate @click="openCreate" />

          </a-space>
        </template>
        </a-page-header>




          <!-- Search & Filter Bar -->
              <a-row :gutter="16" align="middle">
                  <a-col :xs="24" :md="12">
               
                  </a-col>
                  <a-col :xs="24" :md="12" class="text-md-end mt-2 mt-md-0">
                      <a-space>
                          <span class="text-secondary small">{{ t('total_items_count', { n: products.total }) }}</span>
                      </a-space>
                  </a-col>
              </a-row>

        <a-table 
          :dataSource="products.data" 
          rowKey="id"
          :pagination="{
                current: products.current_page,
                pageSize: products.per_page,
                total: products.total,
                showSizeChanger: false
          }"
          @change="handleTableChange"
        >
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ index + 1 }}
                </template>
            </a-table-column>
      
              <a-table-column :title="t('image_label')" key="image" width="80px">
                    <template #default="{ record }">
                        <div class="product-img-container shadow-sm border rounded">
                             <img 
                                :src="record.image ? `/storage/${record.image}` : '/images/placeholder.png'" 
                                class="w-100 h-100 object-fit-cover"
                                alt="Product" 
                             />
                        </div>
                    </template>
                </a-table-column>
                <a-table-column 
                    :title="t('name_label')" 
                    dataIndex="name" 
                    key="name" 
                    :sorter="true"
                    :sort-order="filters.sortField === 'name' ? filters.sortOrder : null"
                >
                    <template #default="{ record, text }">
                        <div class="d-flex flex-column">
                            <span class="fw-bold">{{ text }}</span>
                            <div class="mt-1">
                                <a-tag v-if="record.product_type === 'digital'" color="cyan" size="small">Digital</a-tag>
                                <a-tag v-else-if="record.product_type === 'course'" color="purple" size="small">Course</a-tag>
                                <a-tag v-else-if="record.product_type === 'account'" color="orange" size="small">Account</a-tag>
                                <a-tag v-else color="default" size="small">Physical</a-tag>
                                
                                <a-tag v-if="record.product_metadata?.platform" color="blue" size="small" class="ms-1">
                                    {{ record.product_metadata.platform.toUpperCase() }}
                                </a-tag>
                            </div>
                        </div>
                    </template>
                </a-table-column>

                <a-table-column 
                    :title="t('category_label')" 
                    key="category"
                    :filters="categories.map(c => ({ text: c.name, value: c.id }))"
                    :filtered-value="filters.category_id ? [filters.category_id] : null"
                    :filter-multiple="false"
                >
                  <template #default="{ record }">
                    <span class="text-xs text-secondary">
                        {{ getCategoryPath(record.category) }}
                    </span>
                  </template>
                </a-table-column>






                <a-table-column 
                    :title="t('price_label')" 
                    dataIndex="price" 
                    key="price" 
                    :sorter="true"
                    :sort-order="filters.sortField === 'price' ? filters.sortOrder : null"
                />

                <a-table-column 
                    :title="t('stock_label')" 
                    dataIndex="total_stock" 
                    key="stock" 
                    :sorter="true"
                    :sort-order="filters.sortField === 'stock' ? filters.sortOrder : null"
                >
                  <template #default="{ record }">
                    <a-tag v-if="!record.total_stock || record.total_stock <= 0" color="red" class="rounded-pill">{{ t('out_of_stock') }}</a-tag>
                    <a-tag v-else color="blue" class="rounded-pill">{{ t('in_stock_count', { n: record.total_stock }) }}</a-tag>
                  </template>
                </a-table-column>




                <a-table-column :title="t('actions_label')" key="actions">
                    <template #default="{ record }">

                 
                        <a-space>
                            <Link :href="route('admin.stock-logs.index', { product_id: record.id })">
                                <a-button size="small" shape="circle" title="Stock History">
                                    <template #icon><HistoryOutlined /></template>
                                </a-button>
                            </Link>
                            <Link :href="`/admin/products/${record.id}`">
                      
                                <BtnView />
                            </Link>
                            <BtnEdit @click="openEdit(record)" />
                            <BtnDelete @click="destroy(record.id)" />
                        </a-space>
                    </template>
                </a-table-column>



        


          </a-table>

        <!-- Pagination -->
        <div v-if="products.total > products.per_page" class="pagination-wrapper">
          <a-pagination
            v-model:current="products.current_page"
            :total="products.total"
            :page-size="products.per_page"
            @change="handleTableChange"
            show-less-items
          />
        </div>
 


      <!-- Modal -->
      <a-modal
        v-model:open="visible"
        :title="isEdit ? t('edit_product') : t('add_new_product')"
        width="800px"
      >
        <a-form layout="vertical" @submit.prevent="handleSubmit">

          <a-row :gutter="16">
        
          <!-- Product Info Grid -->
           <a-col :xs="24" :md="12" :lg="6">
              <a-form-item :label="t('product_name')" >
                <a-input 
                  v-model:value="form.name" 
                  :placeholder="t('name_label')"
                  size="large"
                />
              </a-form-item>
           </a-col>

           <a-col :xs="24" :md="12" :lg="5">

              <a-form-item :label="t('category_label')">
                <a-tree-select
                  v-model:value="form.category_id"
                  style="width: 100%"
                  :tree-data="treeCategories"
                  :placeholder="t('select_category')"
                  tree-default-expand-all
                  allow-clear
                  show-search
                  tree-node-filter-prop="label"
                  size="large"
                >
                  <template #title="{ label, icon }">
                    <div class="d-flex items-center gap-2">
                      <img v-if="icon" :src="`/storage/${icon}`" class="category-tree-icon" />
                      <span>{{ label }}</span>
                    </div>
                  </template>
                </a-tree-select>
              </a-form-item>
           </a-col>

           <a-col :xs="24" :md="24" :lg="24">
              <a-form-item label="Product Mode" required>
                <a-radio-group v-model:value="form.product_type" button-style="solid" size="large" class="w-100 product-mode-selector">
                    <a-radio-button value="physical" class="flex-grow-1 text-center">
                        <ShopOutlined /> Physical Product
                    </a-radio-button>
                    <a-radio-button value="digital" class="flex-grow-1 text-center">
                        <thunderbolt-outlined /> Digital Asset
                    </a-radio-button>
                    <a-radio-button value="course" class="flex-grow-1 text-center">
                        <GlobalOutlined /> Online Course
                    </a-radio-button>
                    <a-radio-button value="account" class="flex-grow-1 text-center">
                        <UserOutlined /> Account Service
                    </a-radio-button>
                </a-radio-group>
              </a-form-item>
           </a-col>

           <a-col :xs="24" :md="12" :lg="4">
              <a-form-item :label="t('main_image_label')">
                <a-upload
                  list-type="picture-card"
                  :file-list="form.image ? [{ uid: '-1', name: 'thumb.png', status: 'done', url: getPreviewUrl(form.image) }] : []"
                  :before-upload="() => false"
                  @change="handleImageChange"
                  accept="image/*"
                  :max-count="1"
                >
                  <div v-if="!form.image">
                    <plus-outlined />
                    <div style="margin-top: 8px">{{ t('upload_file') }}</div>
                  </div>
                </a-upload>
              </a-form-item>
           </a-col>

           <a-col :xs="24" :md="24" :lg="10">
              <a-form-item :label="t('product_gallery_label') + ' (' + t('multiple_images_hint') + ')'">
                <a-upload
                  list-type="picture-card"
                  multiple
                  :file-list="galleryFileList"
                  :before-upload="() => false"
                  @change="handleGalleryChange"
                  accept="image/*"
                >
                  <div v-if="form.gallery.length < 8">
                    <plus-outlined />
                    <div style="margin-top: 8px">{{ t('upload_file') }}</div>
                  </div>
                </a-upload>
              </a-form-item>
           </a-col>


           <a-col :xs="24" :md="12" :lg="4">

                   <a-form-item :label="t('base_price')" >
              <a-input-number 
                v-model:value="form.price" 
                :min="0"
                :step="0.01"
                size="large"
                style="width: 100%"
              />
            </a-form-item>
           </a-col>


           <a-col :xs="24" :md="12" :lg="4">
            <a-form-item :label="t('initial_stock')" v-if="!form.has_variants">
              <a-input-number 
                v-model:value="form.qty" 
                :min="0"
                size="large"
                style="width: 100%"
              />
            </a-form-item>
           </a-col>



          </a-row>

          <div v-if="form.product_type !== 'physical'" class="digital-config-panel bg-light p-4 rounded-4 mb-4 border shadow-sm">
              <div class="d-flex align-items-center gap-2 mb-3">
                  <ThunderboltOutlined class="text-primary" />
                  <h4 class="m-0 fw-bold">Digital Configuration</h4>
              </div>

              <!-- Course Fields -->
              <div v-if="form.product_type === 'course'">
                  <a-row :gutter="16">
                      <a-col :span="12">
                          <a-form-item label="Course Link (YouTube/Vimeo/Google Drive)">
                              <a-input v-model:value="form.product_metadata.course_link" placeholder="Enter URL" />
                          </a-form-item>
                      </a-col>
                      <a-col :span="12">
                          <a-form-item label="Total Duration (e.g. 10 hours)">
                              <a-input v-model:value="form.product_metadata.duration" placeholder="e.g. 12 hours" />
                          </a-form-item>
                      </a-col>
                  </a-row>
              </div>

              <!-- Account Fields -->
              <div v-if="form.product_type === 'account'">
                  <a-row :gutter="16">
                      <a-col :span="12">
                          <a-form-item label="Platform">
                              <a-select v-model:value="form.product_metadata.platform" placeholder="Select Platform">
                                  <a-select-option value="gmail">Gmail</a-select-option>
                                  <a-select-option value="facebook">Facebook</a-select-option>
                                  <a-select-option value="tiktok">TikTok</a-select-option>
                                  <a-select-option value="youtube">YouTube</a-select-option>
                                  <a-select-option value="capcut">CapCut</a-select-option>
                                  <a-select-option value="canva">Canva</a-select-option>
                                  <a-select-option value="other">Other Service</a-select-option>
                              </a-select>
                          </a-form-item>
                      </a-col>
                      <a-col :span="12">
                          <a-form-item label="Service Type">
                              <a-input v-model:value="form.product_metadata.service_type" placeholder="e.g. Premium / Business" />
                          </a-form-item>
                      </a-col>
                  </a-row>
              </div>

              <!-- General Digital -->
              <div v-if="form.product_type === 'digital'">
                  <a-form-item label="Direct Download Link / Resource URL">
                      <a-input v-model:value="form.product_metadata.download_url" placeholder="Enter URL" />
                  </a-form-item>
              </div>
          </div>

     

          <!-- Description -->
          <a-form-item label="Description" >
            <a-textarea 
              v-model:value="form.description" 
              :rows="2"
              placeholder="Tell more about this product..."
            />
          </a-form-item>
           <a-col :xs="24" :md="24" :lg="24">
               <a-divider orientation="left">Product Ingredients</a-divider>
               <div class="mb-4">
                   <a-select
                       show-search
                       placeholder="Select Ingredients to add..."
                       style="width: 100%"
                       @select="addIngredient"
                       :value="null"
                   >
                       <a-select-option v-for="item in ingredients_list" :key="item.id" :value="item.id">
                           {{ item.name }}
                       </a-select-option>
                   </a-select>
               </div>
               
               <div v-if="form.ingredients.length > 0" class="ingredients-list bg-gray-50 p-3 rounded-3">
                   <a-row :gutter="[8, 8]">
                       <a-col v-for="(ing, index) in form.ingredients" :key="ing.ingredient_id" :xs="24" :sm="12" :md="8">
                           <div class="ingredient-item flex items-center gap-2 bg-white p-2 rounded border shadow-sm">
                               <span class="flex-grow-1 small">{{ ing.name }}</span>
                               <a-input 
                                   v-model:value="ing.quantity" 
                                   placeholder="Qty/Grams" 
                                   size="small"
                                   style="width: 80px"
                               />
                               <a-button type="text" danger size="small" @click="removeIngredient(index)">
                                   <template #icon><DeleteOutlined /></template>
                               </a-button>
                           </div>
                       </a-col>
                   </a-row>
               </div>
               <a-empty v-else description="No ingredients added yet" :image="false" />
           </a-col>

          <a-divider />
          
          <div >

     


              <a-space>
                <a-switch v-model:checked="form.has_variants"

          :checked-children="t('product_variants')"
                :un-checked-children="t('product_variants')"
                 size="large" @change="resetVariantBuilder" />
              </a-space>

          
<!-- SIMPLE PRODUCT -->
<a-row v-if="!form.has_variants">
  <a-col :span="24">
    <a-alert
      :message="t('simple_product_mode')"
      :description="t('simple_product_desc')"
      type="info"
      show-icon
    />
  </a-col>
</a-row>

<!-- VARIANT MODE -->
<a-row v-else :gutter="[16, 24]">

  <!-- STEP 1: ATTRIBUTES -->
  <a-col :span="24">
    <p class="variant-step-title">{{ t('select_attributes') }}</p>

    <a-space wrap :size="8">
      <a-checkable-tag
        v-for="attr in availableAttributes"
        :key="attr.id"
        :checked="selectedAttributes.includes(attr.id)"
        @change="toggleAttribute(attr.id)"
      >
        {{ attr.name }}
      </a-checkable-tag>
    </a-space>
  </a-col>

  <!-- STEP 2: OPTIONS -->
  <a-col
    v-for="attr in selectedAttributeData"
    :key="attr.id"
    :span="24"
  >
    <p class="variant-option-title">
      {{ t('attribute_options_label', { name: attr.name }) }}
    </p>

    <a-space wrap :size="16">

      <div v-for="opt in (attr.values || attr.attributeOptions || [])" :key="opt.id" class="option-selection-item">
        <a-checkable-tag
          :checked="selectedOptions[attr.id]?.includes(opt.id)"
          @change="toggleOption(attr.id, opt.id)"
        >

          {{ opt.value }}
        </a-checkable-tag>




      </div>
    </a-space>
  </a-col>

</a-row>




              <!-- Step 3: Variant Matrix -->
              <div v-if="variantMatrix.length > 0" class="mt-6">
                  <div class="flex justify-between items-center mb-3">
                      <p class="variant-step-title m-0">{{ t('set_variant_details') }}</p>
                      <a-button size="small" type="dashed" @click="autoGenerateSKUs">
                          <template #icon><thunderbolt-outlined /></template>
                          {{ t('auto_generate_skus') }}
                      </a-button>
                  </div>
                  <table class="premium-variant-table">
                    <thead>
                      <tr>
                        <th style="width: 60px">{{ t('variant_table_img') }}</th>
                        <th>{{ t('variant_table_variant') }}</th>
                        <th style="width: 180px">{{ t('variant_table_sku') }}</th>
                        <th style="width: 120px">{{ t('price_label') }}</th>
                        <th style="width: 100px">{{ t('stock_label') }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(variant, index) in variantMatrix" :key="index">
                        <td class="text-center p-2">
                             <!-- Direct upload from table row -->
                             <a-upload
                               list-type="picture-card"
                               class="variant-small-uploader"
                               :show-upload-list="false"
                               :before-upload="() => false"
                               @change="(info) => handleOptionImageChange(variant.options[0]?.id, info)"
                             >
                                <div class="variant-mini-img shadow-sm border rounded">
                                    <img 
                                        v-if="getVariantImage(variant)"
                                        :src="getPreviewUrl(getVariantImage(variant))"
                                        class="w-100 h-100 object-fit-cover"
                                    />
                                    <div v-else class="text-muted d-flex items-center justify-center h-100" style="font-size: 10px">
                                        <plus-outlined />
                                    </div>
                                </div>
                             </a-upload>
                        </td>
                        <td>
                          <a-space wrap>
                            <a-tag v-for="option in variant.options" :key="option.id" color="blue" class="rounded-pill">
                              <span class="text-secondary opacity-75 mr-1">{{ option.attrName }}:</span>
                              {{ option.name }}
                            </a-tag>
                          </a-space>
                        </td>
                        <td>
                          <a-input 
                            v-model:value="variant.sku"
                            @change="updateVariantField(index, 'sku', variant.sku)"
                            placeholder="SKU"
                            class="sku-input"
                          />
                        </td>
                        <td>
                          <a-input-number 
                            v-model:value="variant.price"
                            @change="updateVariantField(index, 'price', variant.price)"
                            :min="0"
                            :step="0.10"
                            style="width: 100%"
                          />
                        </td>
                        <td>
                          <a-input-number 
                            v-model:value="variant.qty"
                            @change="updateVariantField(index, 'qty', variant.qty)"
                            :min="0"
                            style="width: 100%"
                          />
                        </td>
                      </tr>
                    </tbody>
                  </table>
              </div>
            </div>






        </a-form>


          <!-- Custom Footer -->
  <template #footer>
    <a-button size="large" @click="visible = false">
      {{ t('cancel') }}
    </a-button>

    <a-button
      type="primary"
      size="large"
      :loading="loading"
      @click="handleSubmit"
    >
      {{ isEdit ? t('msg_updated_basic') : t('save') }}
    </a-button>
  </template>


      </a-modal>
    </div> <!-- End of page selection else -->
    </div> <!-- End of container -->
  </AuthenticatedLayout>
</template>



<style scoped>
/* .custom-color-switch.ant-switch-checked {
  background-color: #52c41a;
  
}

.custom-color-switch {
  background-color: #ff4d4f; 
}

 */





/* 1. MAKE IT BIG */
.switch-3d {
  /* This scales the whole element up by 1.5x */
  transform: scale(1.2); 
  transform-origin: left center; /* Keeps it aligned to the left */
  

}





/* ==================== VARIANT BUILDER ==================== */
.variant-step-title {
  font-size: 13px;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 8px;
  text-transform: uppercase;
}

.variant-option-title {
  font-size: 12px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 6px;
}

/* Checkable Tags */
.variant-tag {
  border: 1px solid #d9d9d9;
  padding: 6px 12px;
  font-size: 13px;
  transition: all 0.2s ease;
  border-radius: 20px;
}

.variant-tag.ant-tag-checkable-checked {
  background-color: #2563eb;
  color: #ffffff;
  border-color: #2563eb;
}



/* Option Images */
.option-selection-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  margin-bottom: 12px;
}

.small-uploader :deep(.ant-upload.ant-upload-select-picture-card) {
  width: 50px;
  height: 50px;
  margin: 0;
}

.variant-tag {
  border: 1px solid #d9d9d9;
  padding: 4px 12px;
  font-size: 13px;
  transition: all 0.2s ease;
  border-radius: 4px;
}

/* Premium Matrix Table */
.premium-variant-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    border: 1px solid #f0f0f0;
    border-radius: 8px;
    overflow: hidden;
}

.premium-variant-table th {
    background: #fafafa;
    padding: 12px;
    font-size: 12px;
    text-transform: uppercase;
    color: #888;
    border-bottom: 1px solid #f0f0f0;
}

.premium-variant-table td {
    padding: 8px 12px;
    border-bottom: 1px solid #f9f9f9;
}

.sku-input {
    border-color: #d9d9d9;
    font-family: monospace;
    font-weight: 600;
}

.rounded-pill {
    border-radius: 20px;
}

.product-img-container {
    width: 50px;
    height: 50px;
    overflow: hidden;
    background: #f5f5f5;
}

.variant-mini-img {
    width: 32px;
    height: 32px;
    overflow: hidden;
    background: #f9f9f9;
    margin: 0 auto;
}

.variant-small-uploader :deep(.ant-upload.ant-upload-select-picture-card) {
    width: 32px;
    height: 32px;
    margin: 0;
    padding: 0;
    border: none;
    background: transparent;
}

/* Category Drilldown Styles */
.category-drilldown-container {
    height: 300px;
    background: #fff;
}

.category-drilldown-col {
    flex: 1;
    overflow-y: auto;
    min-width: 180px;
    transition: all 0.3s ease;
}

.drilldown-item {
    display: flex;
    align-items: center;
    padding: 10px 12px;
    cursor: pointer;
    border-radius: 8px;
    margin-bottom: 2px;
    transition: all 0.2s;
    font-size: 13px;
}

.drilldown-item:hover {
    background: #f0f7ff;
    color: #1890ff;
}

.drilldown-item.active {
    background: #e6f7ff;
    color: #1890ff;
    font-weight: 500;
}

.drilldown-item.selected {
    background: #1890ff !important;
    color: #fff !important;
}

.drilldown-item .mini-icon {
    width: 24px;
    height: 24px;
    object-fit: contain;
    border-radius: 4px;
    background: #f5f5f5;
}

.bg-light-soft {
    background: #fafafa;
}

.category-tree-icon {
    width: 18px;
    height: 18px;
    object-fit: contain;
    border-radius: 2px;
}

.border-right {
    border-right: 1px solid #f0f0f0;
}
</style>


<style scoped>
.product-mode-selector :deep(.ant-radio-button-wrapper) {
    height: 50px;
    line-height: 48px;
    font-weight: 600;
}
.product-mode-selector :deep(.ant-radio-button-wrapper-checked) {
    background: #1890ff !important;
    color: white !important;
    border-color: #1890ff !important;
}
</style>

<script setup>
import { ref, reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { message, Modal } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

// --- Props ---
const props = defineProps({
  products: Object,
  categories: Array,
  shops: Array,
  attributes: Array,
});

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
  has_variants: false,
  variants: [],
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
  });
  if (form.has_variants && record.variants) {
    form.variants = record.variants;
  }
  isEdit.value = true;
  visible.value = true;
};

const resetForm = () => {
  Object.assign(form, {
    id: null, name: '', description: '', price: 0, qty: 0,
    category_id: null, store_id: null, has_variants: false, variants: []
  });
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
      options: combo,
      optionIds: combo.map(c => c.id),
      sku: existing?.sku || '',
      price: existing?.price || form.price || 0,
      qty: existing?.qty || 10,
    };
  });

  // Update form variants
  form.variants = variantMatrix.value.map(v => ({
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

const handleTableChange = (page) => {
  router.get('/admin/products', { page }, { preserveState: true });
};


const submit = () => {
  loading.value = true;
  const url = isEdit.value ? `/admin/products/${form.id}` : `/admin/products`;
  const method = isEdit.value ? 'put' : 'post';
  router[method](url, form, {
    onSuccess: () => {
      message.success(isEdit.value ? 'Updated Successfully' : 'Created Successfully');
      visible.value = false;
      resetVariantBuilder();
    },
    onError: () => message.error('Please check the form fields'),
    onFinish: () => loading.value = false,
  });
};



const destroy = (id) => {
  Modal.confirm({
    title: 'Are you sure?',
    content: 'This action cannot be undone.',
    okText: 'Yes, Delete',
    okType: 'danger',
    onOk() {
      router.delete(`/admin/products/${id}`, {
        onSuccess: () => message.success('Deleted'),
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



</script>




<template>
  <AuthenticatedLayout>
 


          <BtnCreate @click="openCreate" />


          
      <!-- Table antdv  -->


     
        <a-table :dataSource="products.data" rowKey="id">
            <a-table-column title="#" key="index">
                <template #default="{ index }">
                    {{ index + 1 }}
                </template>
            </a-table-column>
      
              <a-table-column title="Image" dataIndex="image" key="image">
                    <template #default="{ record }">
                        <img :src="`/uploads/${record.image}`" alt="Product" />
                    </template>
                </a-table-column>
                <a-table-column title="Name" dataIndex="name" key="name" />

                <a-table-column title="Category" dataIndex="category.name" key="category" >
                  <template #default="{ record }">
                    {{ record.category.name }}
                  </template>
                </a-table-column>





                <a-table-column title="Store" dataIndex="shop.name" key="shop" >
                  <template #default="{ record }">
                    {{ record.shop.name }}
                  </template>
                </a-table-column> 

                <a-table-column title="Price" dataIndex="price" key="price" />

                <a-table-column title="Stock" dataIndex="stock" key="stock" >
                  <template #default="{ record }">
                    {{ record.stock }}
                  </template>
                </a-table-column>




                <a-table-column title="Actions" key="actions">
                    <template #default="{ record }">

                 
                        <a-space>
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
        :title="isEdit ? 'Edit Product' : 'Add New Product'"
        width="800px"
      >
        <a-form layout="vertical" @submit.prevent="submit">

          <a-row :gutter="16">
        
          <!-- Product Info Grid -->
           <a-col :xs="24" :md="12" :lg="4">
              <a-form-item label="Product Name" >
                <a-input 
                  v-model:value="form.name" 
                  placeholder="e.g. Premium T-Shirt"
                  size="large"
                />
              </a-form-item>
           </a-col>

           <a-col :xs="24" :md="12" :lg="4">

              <a-form-item label="Category">
                <a-select 
                  v-model:value="form.category_id" 
                  placeholder="Select Category"
                  size="large"
                >
                  <a-select-option v-for="c in categories" :key="c.id" :value="c.id">
                    {{ c.name }}
                  </a-select-option>
                </a-select>
              </a-form-item>
           </a-col>

           <a-col :xs="24" :md="12" :lg="4">

              <a-form-item label="Store (Vendor)">
                <a-select 
                  v-model:value="form.store_id" 
                  placeholder="Select Store"
                  size="large"
                >
                  <a-select-option v-for="s in shops" :key="s.id" :value="s.id">
                    {{ s.name }}
                  </a-select-option>
                </a-select>
              </a-form-item>  
           </a-col>

           <a-col :xs="24" :md="12" :lg="4">

              <a-form-item label="Product Image">
                <a-upload
                  :file-list="[]"
                  :before-upload="() => false"
                  accept="image/*"
                >
                  <a-button size="large" block>
                  Choose Image
                  </a-button>
                </a-upload>
              </a-form-item>
           </a-col>


           <a-col :xs="24" :md="12" :lg="4">

                   <a-form-item label="Base Price ($)" >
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
            <a-form-item label="Initial Stock"  v-if="!form.has_variants">
              <a-input-number 
                v-model:value="form.qty" 
                :min="0"
                size="large"
                style="width: 100%"
              />
            </a-form-item>
           </a-col>



          </a-row>

     

          <!-- Description -->
          <a-form-item label="Description" >
            <a-textarea 
              v-model:value="form.description" 
              :rows="2"
              placeholder="Tell more about this product..."
            />
          </a-form-item>
          <div >

     


              <a-space>
                <a-switch v-model:checked="form.has_variants"
class="custom-color-switch switch-3d"

checked-children="Variants"
                un-checked-children="Variants"
                 size="large" @change="resetVariantBuilder" />
              </a-space>

          
<!-- SIMPLE PRODUCT -->
<a-row v-if="!form.has_variants">
  <a-col :span="24">
    <a-alert
      message="Simple Product Mode"
      description="This product has no options (size/color). Stock is managed directly."
      type="info"
      show-icon
    />
  </a-col>
</a-row>

<!-- VARIANT MODE -->
<a-row v-else :gutter="[16, 24]">

  <!-- STEP 1: ATTRIBUTES -->
  <a-col :span="24">
    <p class="variant-step-title">1. Select Attributes</p>

    <a-space wrap :size="8">
      <a-checkable-tag
        v-for="attr in availableAttributes"
        :key="attr.id"
        :checked="selectedAttributes.includes(attr.id)"
        class="variant-tag"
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
      {{ attr.name }} Options
    </p>

    <a-space wrap :size="8">
      <a-checkable-tag
        v-for="opt in (attr.values || attr.attributeOptions || [])"
        :key="opt.id"
        :checked="selectedOptions[attr.id]?.includes(opt.id)"
        class="variant-tag"
        @change="toggleOption(attr.id, opt.id)"
      >
        {{ opt.value }}
      </a-checkable-tag>
    </a-space>
  </a-col>

</a-row>




              <!-- Step 3: Variant Matrix -->
              <div v-if="variantMatrix.length > 0" >
                  <table>
                    <thead>
                      <tr>
                        <th v-for="attr in selectedAttributeData" :key="attr.id">{{ attr.name }}</th>
                        <th>SKU</th>
                        <th>Price</th>
                        <th>Stock</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(variant, index) in variantMatrix" :key="index">
                        <td v-for="option in variant.options" :key="option.id" >
                          <a-tag color="blue">{{ option.name }}</a-tag>
                        </td>
                        <td>
                          <a-input 
                            v-model:value="variant.sku"
                            @change="updateVariantField(index, 'sku', variant.sku)"
                            placeholder="SKU"
                          />
                        </td>
                        <td>
                          <a-input-number 
                            v-model:value="variant.price"
                            @change="updateVariantField(index, 'price', variant.price)"
                            :min="0"
                            :step="0.01"
                            :precision="2"
                            style="width: 100%"
                          />

                        </td>

                        <td>
                          <a-input-number 
                            v-model:value="variant.qty"
                            @change="updateVariantField(index, 'qty', variant.qty)"
                            :min="0"
                               placeholder="qty"


                            style="width: 100%"

                          />
                        </td>
                        
                      </tr>
                    </tbody>
                  </table>
              </div>
            </div>





          <!-- Form Actions -->
            <!-- <a-button type="default" size="large" @click="visible = false" >
              Cancel
            </a-button>
            <a-button type="primary" size="large" :disabled="loading" >
              <i v-if="loading" class="fas fa-spinner fa-spin"></i>
              <span v-else>{{ isEdit ? 'Update Product' : 'Save Product' }}</span>
            </a-button> -->


        </a-form>


          <!-- Custom Footer -->
  <template #footer>
    <a-button size="large" @click="visible = false">
      Cancel
    </a-button>

    <a-button
      type="primary"
      size="large"
      :loading="loading"
      @click="handleSubmit"
    >
      {{ isEdit ? 'Update Product' : 'Save Product' }}
    </a-button>
  </template>


      </a-modal>
  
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



</style>

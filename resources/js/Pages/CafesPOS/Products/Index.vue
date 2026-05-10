<template>
    <AuthenticatedLayout :header-title="t('cafe.menu')">
        <PageHeader :title="t('cafe.menu')">
            <template #subTitle>{{ t('cafe.receive_stock') }}</template>
            <template #extra>
                <a-space>
                
                     <BtnCreate @click="showTagModal = true" :text=" t('cafe.category') "/>

                 

                      <BtnCreate @click="showTagModal = true" :text=" t('cafe.tags') "/>
                                      


                    <BtnCreate @click="openCreate" :text=" t('cafe.add_product') "/>
                    
                
                </a-space>
            </template>
        </PageHeader>

    
            <div class="row g-4">
                <div v-for="p in products" :key="p.id" class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <a-card hoverable class="medicine-card border-0 shadow-sm overflow-hidden bg-body-tertiary">
                        <template #cover>
                            <div class="item-image-wrapper bg-light overflow-hidden position-relative" style="height:200px">
                                <img v-if="p.image" :src="p.image.startsWith('/') ? '/storage' + p.image : p.image" class="w-100 h-100 object-fit-cover transition-all item-img" />
                                <div v-else class="h-100 d-flex align-items-center justify-content-center opacity-25">
                                    <coffee-outlined style="font-size: 60px" />
                                </div>
                                <div class="badge-overlay p-3">
                                    <a-tag :color="p.is_available ? 'green' : 'red'" class="border-0 shadow-sm fw-bold">
                                        {{ p.is_available ? t('cafe.active') : t('cafe.disabled') }}
                                    </a-tag>
                                </div>
                            </div>
                        </template>
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="flex-grow-1 text-truncate pe-3">
                                    <Link :href="route('cafes-pos.products.show', p.id)" class="text-reset">
                                        <h5 class="fw-black mb-0 text-truncate hover-primary transition-all">{{ p.name }}</h5>
                                    </Link>
                                    <span v-if="p.category" class="small text-primary opacity-75 font-black uppercase tracking-wider">{{ p.category.name }}</span>
                                </div>
                                <a-dropdown :trigger="['click']">
                                    <a-button type="text" shape="circle"><more-outlined /></a-button>
                                    <template #overlay>
                                        <a-menu>
                                            <a-menu-item key="edit" @click="editProduct(p)">
                                                <div class="d-flex align-items-center gap-2"><EditOutlined /> {{ t('cafe.edit_product') }}</div>
                                            </a-menu-item>
                                            <a-menu-item key="ingredients" @click="openIngredientsModal(p)">
                                                <div class="d-flex align-items-center gap-2"><ExperimentOutlined /> {{ t('cafe.recipe') }}</div>
                                            </a-menu-item>
                                            <a-menu-item key="stock" @click="openStockModal(p)">
                                                <div class="d-flex align-items-center gap-2"><PlusOutlined /> {{ t('cafe.receive_stock') }}</div>
                                            </a-menu-item>
                                            <a-menu-item key="delete" danger @click="deleteProduct(p.id)">
                                                <div class="d-flex align-items-center gap-2"><DeleteOutlined /> {{ t('cafe.delete') }}</div>
                                            </a-menu-item>
                                        </a-menu>
                                    </template>
                                </a-dropdown>
                            </div>
                            
                            <div class="mb-2 d-flex flex-wrap gap-1">
                                <a-tag v-for="tag in p.tags" :key="tag.id" :color="tag.color || 'blue'" class="rounded-pill" style="font-size: 9px">
                                    {{ tag.name }}
                                </a-tag>
                            </div>

                            <div class="price-info mb-4 py-2 border-top border-bottom border-secondary-subtle">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-secondary small">{{ t('cafe.price') }}</span>
                                    <span class="h4 fw-black text-primary mb-0">${{ p.price }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-1">
                                    <span class="text-secondary small">{{ t('cafe.stock') }}</span>
                                    <span class="fw-bold fw-black px-2 py-0 small rounded" :class="(p.stock?.qty ?? 0) <= 5 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success'">
                                        {{ p.stock?.qty ?? 0 }} {{ p.unit_name ?? t('cafe.unit') }}
                                    </span>
                                </div>
                            </div>

                            <a-button block type="primary" size="large" class="rounded-pill" @click="openStockModal(p)">
                                {{ t('cafe.receive_stock') }}
                            </a-button>
                        </div>
                    </a-card>
                </div>
                <div v-if="!products.length" class="col-12"><a-empty /></div>
      
        <!-- Create / Edit Modal -->
        <a-modal v-model:open="showModal" :title="form.id ? t('cafe.edit_product') : t('cafe.add_product')" @ok="submit" :confirm-loading="processing" width="800px" centered class="premium-modal">
            <template #footer>
                <a-button @click="showModal = false">{{ t('cafe.cancel') }}</a-button>
                <a-button type="primary" class="rounded-pill px-4 shadow-primary border-0" :loading="processing" @click="submit">
                    {{ t('cafe.save') }}
                </a-button>
            </template>
            <a-form layout="vertical" class="mt-2">
                <div class="row g-4">
                    <div class="col-md-5">
                        <div class="image-upload-wrapper border rounded-4 d-flex flex-column align-items-center justify-content-center p-4 bg-light position-relative overflow-hidden" style="height: 350px">
                            <img v-if="imagePreview || form.image" :src="imagePreview || (form.image?.startsWith('/') ? '/storage' + form.image : form.image)" class="w-100 h-100 object-fit-cover position-absolute top-0 start-0 z-0" />
                            <div class="z-1 text-center w-100 bg-white bg-opacity-75 p-3 rounded-4 shadow-sm" style="max-width: 200px">
                                <a-upload
                                    name="image_file"
                                    :show-upload-list="false"
                                    :before-upload="beforeUpload"
                                    @change="handleImageChange"
                                >
                                    <a-button block type="primary" ghost class="rounded-pill">
                                        <upload-outlined /> {{ t('cafe.image_url') }}
                                    </a-button>
                                </a-upload>
                                <div class="mt-2 small opacity-50">{{ t('cafe.product_name') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <a-form-item :label="t('cafe.product_name')" required>
                            <a-input v-model:value="form.name" :placeholder="t('cafe.product_name')" size="large" />
                        </a-form-item>
                        <a-form-item :label="t('cafe.category')">
                            <a-select v-model:value="form.category_id" :placeholder="t('cafe.category')" size="large">
                                <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                        <div class="row">
                            <div class="col-md-6">
                                <a-form-item :label="t('cafe.price')" required>
                                    <a-input-number v-model:value="form.price" :min="0" :precision="2" class="w-100" size="large" />
                                </a-form-item>
                            </div>
                            <div class="col-md-3">
                                <a-form-item :label="t('cafe.unit')">
                                    <a-input v-model:value="form.unit_name" :placeholder="t('cafe.unit')" size="large" />
                                </a-form-item>
                            </div>
                            <div class="col-md-3">
                                <a-form-item :label="t('cafe.ratio')">
                                    <a-input-number v-model:value="form.conversion_factor" :min="1" class="w-100" size="large" />
                                </a-form-item>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <a-form-item :label="t('cafe.subunit')">
                                    <a-input v-model:value="form.subunit_name" :placeholder="t('cafe.subunit')" size="large" />
                                </a-form-item>
                            </div>
                            <div class="col-6">
                                <a-form-item :label="t('cafe.status')">
                                    <a-switch v-model:checked="form.is_available" :checked-children="t('cafe.active')" :un-checked-children="t('cafe.disabled')" />
                                </a-form-item>
                            </div>
                        </div>
                        <a-form-item :label="t('cafe.tags')">
                            <a-select v-model:value="form.tag_ids" mode="multiple" :placeholder="t('cafe.tags')" size="large">
                                <a-select-option v-for="tag in available_tags" :key="tag.id" :value="tag.id">{{ tag.name }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>

                    <!-- Recipe / Ingredients Section -->
                    <div class="col-12 mt-4">
                        <div class="p-4 bg-primary bg-opacity-5 rounded-5 border border-primary border-opacity-10 shadow-sm">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <div class="d-flex align-items-center gap-2">
                                    <experiment-outlined class="text-primary fs-4" />
                                    <h6 class="fw-black text-uppercase mb-0 letter-spacing-1">{{ t('cafe.recipe') }}</h6>
                                </div>
                                <a-button type="dashed" @click="addRow" class="rounded-pill border-primary text-primary px-3 fw-bold">
                                    <plus-outlined /> Add Ingredient
                                </a-button>
                            </div>

                            <div v-for="(ing, idx) in form.recipe" :key="idx" class="row g-2 mb-3 align-items-end animate__animated animate__fadeIn">
                                <div class="col-md-5">
                                    <a-form-item label="Select Ingredient" class="mb-0">
                                        <a-select v-model:value="ing.ingredient_id" show-search :filter-option="filterProducts" placeholder="Search item..." size="large" class="rounded-pill">
                                            <a-select-option v-for="p in products" :key="p.id" :value="p.id" :disabled="p.id === form.id">
                                                {{ p.name }}
                                            </a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </div>
                                <div class="col-md-3">
                                    <a-form-item label="Qty" class="mb-0">
                                        <a-input-number v-model:value="ing.amount" :min="0" class="w-100 rounded-pill" size="large" />
                                    </a-form-item>
                                </div>
                                <div class="col-md-3">
                                    <a-form-item label="Unit" class="mb-0">
                                        <a-input v-model:value="ing.unit" placeholder="g, ml, pack" size="large" class="rounded-pill px-3" />
                                    </a-form-item>
                                </div>
                                <div class="col-md-1">
                                    <a-button danger shape="circle" @click="removeRow(idx)" class="mb-1"><minus-outlined /></a-button>
                                </div>
                            </div>
                            <div v-if="!form.recipe.length" class="text-center py-4 opacity-50 small fw-bold uppercase">No ingredients defined for this product</div>
                        </div>
                    </div>
                </div>
            </a-form>
        </a-modal>

        <!-- Dynamic Stock Batch Modal -->
        <a-modal v-model:open="showStockModal" :title="t('cafe.receive_stock') + ': ' + selectedProduct?.name" @ok="saveStock" centered width="600px">
             <a-form layout="vertical">
                 <div class="row g-3">
                     <div class="col-md-6">
                         <a-form-item :label="t('cafe.supplier')">
                             <a-input v-model:value="stockForm.supplier_name" placeholder="Supplier" size="large" />
                         </a-form-item>
                     </div>
                     <div class="col-md-6">
                         <a-form-item :label="t('cafe.expiry')">
                             <a-date-picker v-model:value="stockForm.expiry_date" class="w-100" size="large" value-format="YYYY-MM-DD" />
                         </a-form-item>
                     </div>
                 </div>
                 <div class="row g-3">
                     <div class="col-md-6">
                        <a-form-item :label="t('cafe.cost_price')">
                            <a-input-number v-model:value="stockForm.cost_price" :min="0" class="w-100" size="large" prefix="$" />
                        </a-form-item>
                     </div>
                     <div class="col-md-6">
                         <a-form-item label="Batch # / Note">
                             <a-input v-model:value="stockForm.notes" placeholder="Batch or memo" size="large" />
                         </a-form-item>
                     </div>
                 </div>
                 <div class="row g-3">
                     <div class="col-6">
                        <a-form-item :label="'Qty (' + (selectedProduct?.unit_name || t('cafe.unit')) + ')'">
                            <a-input-number v-model:value="stockForm.qty_units" :min="0" class="w-100" size="large" />
                        </a-form-item>
                     </div>
                     <div class="col-6">
                        <a-form-item :label="'Qty (' + (selectedProduct?.subunit_name || t('cafe.subunit')) + ')'">
                            <a-input-number v-model:value="stockForm.qty_subunits" :min="0" class="w-100" size="large" />
                        </a-form-item>
                     </div>
                 </div>
             </a-form>
        </a-modal>

        <!-- Quick Create Category -->
        <a-modal v-model:open="showCategoryModal" :title="t('cafe.add_table')" @ok="submitCategory" centered>
             <a-form layout="vertical">
                 <a-form-item :label="t('cafe.category') + ' ' + t('cafe.product_name')">
                     <a-input v-model:value="categoryForm.name" placeholder="e.g. Coffee" size="large" />
                 </a-form-item>
             </a-form>
        </a-modal>

        <!-- Quick Create Tag -->
        <a-modal v-model:open="showTagModal" :title="t('cafe.tags')" @ok="submitTag" centered>
             <a-form layout="vertical">
                 <a-form-item :label="t('cafe.product_name')">
                     <a-input v-model:value="tagForm.name" placeholder="e.g. Hot, Sugar-Free" size="large" />
                 </a-form-item>
             </a-form>
        </a-modal>

        <!-- Ingredients Modal -->
        <a-modal v-model:open="showIngredientsModal" :title="t('cafe.recipe') + ': ' + selectedProduct?.name" @ok="submitIngredients" centered width="600px">
            <a-form layout="vertical">
                <div v-for="(ing, idx) in ingredientForm.ingredients" :key="idx" class="d-flex gap-2 mb-3 align-items-end">
                    <a-form-item :label="t('cafe.product_name')" class="flex-grow-1">
                        <a-select v-model:value="ing.ingredient_id" :placeholder="t('cafe.product_name')" size="large">
                            <a-select-option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</a-select-option>
                        </a-select>
                    </a-form-item>
                    <a-form-item label="Amount" style="width: 100px">
                        <a-input-number v-model:value="ing.amount" :min="0" class="w-100" size="large" />
                    </a-form-item>
                    <a-form-item :label="t('cafe.unit')" style="width: 100px">
                        <a-input v-model:value="ing.unit" placeholder="g, ml..." size="large" />
                    </a-form-item>
                    <a-button danger shape="circle" class="mb-3" @click="removeIngredientRow(idx)"><minus-outlined /></a-button>
                </div>
                <a-button type="dashed" block @click="addIngredientRow" class="mt-2">
                    <plus-outlined /> {{ t('cafe.recipe') }}
                </a-button>
            </a-form>
        </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { 
    PlusOutlined, EditOutlined, DeleteOutlined, 
    CoffeeOutlined, MoreOutlined, MinusOutlined,
    UploadOutlined, ExperimentOutlined
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import dayjs from 'dayjs';

const { t } = useI18n();
const props = defineProps(['products', 'categories', 'available_tags']);

const showModal   = ref(false);
const showStockModal = ref(false);
const showIngredientsModal = ref(false);
const showCategoryModal = ref(false);
const showTagModal = ref(false);
const processing  = ref(false);
const selectedProduct = ref(null);
const imagePreview = ref(null);

const addRow = () => form.recipe.push({ ingredient_id: null, amount: 1, unit: '' });
const removeRow = (i) => form.recipe.splice(i, 1);
const filterProducts = (input, option) => option.children[0].toLowerCase().indexOf(input.toLowerCase()) >= 0;

const categoryForm = reactive({ name: '' });
const tagForm = reactive({ name: '' });

const stockForm = reactive({
    supplier_name: '',
    expiry_date: null,
    cost_price: 0,
    selling_price: 0,
    qty_units: 0,
    qty_subunits: 0,
    notes: '',
    purchase_date: dayjs().format('YYYY-MM-DD')
});

const ingredientForm = reactive({
    ingredients: []
});

const addIngredientRow = () => {
    ingredientForm.ingredients.push({ ingredient_id: null, amount: 0, unit: '' });
};

const removeIngredientRow = (i) => {
    ingredientForm.ingredients.splice(i, 1);
};

const openIngredientsModal = (p) => {
    selectedProduct.value = p;
    ingredientForm.ingredients = (p.ingredients ?? []).map(i => ({
        ingredient_id: i.ingredient_id,
        amount: i.amount,
        unit: i.unit
    }));
    if (ingredientForm.ingredients.length === 0) addIngredientRow();
    showIngredientsModal.value = true;
};

const submitIngredients = () => {
    processing.value = true;
    router.post(route('cafes-pos.products.update-ingredients', selectedProduct.value.id), ingredientForm, {
        onSuccess: () => {
            message.success(t('cafe.success'));
            showIngredientsModal.value = false;
        },
        onFinish: () => processing.value = false
    });
};

const form = reactive({
    id: null, name: '', category_id: null, price: 0, is_available: true, image: '', tag_ids: [],
    unit_name: '', subunit_name: '', conversion_factor: 1,
    image_file: null, recipe: [] 
});

const resetForm = () => {
    Object.assign(form, { id: null, name: '', category_id: null, price: 0, is_available: true, image: '', tag_ids: [], unit_name: '', subunit_name: '', conversion_factor: 1, image_file: null, recipe: [] });
    imagePreview.value = null;
};

const openCreate  = () => { resetForm(); showModal.value = true; };
const editProduct = (p) => {
    resetForm();
    Object.assign(form, { 
        id: p.id, name: p.name, 
        category_id: p.category_id, price: p.price, 
        is_available: p.is_available, image: p.image || '', 
        tag_ids: (p.tags ?? []).map(t => t.id),
        unit_name: p.unit_name || '',
        subunit_name: p.subunit_name || '',
        conversion_factor: p.conversion_factor || 1,
        recipe: (p.ingredients ?? []).map(i => ({ ingredient_id: i.ingredient_id, amount: i.amount, unit: i.unit }))
    });
    showModal.value = true;
};

const beforeUpload = (file) => {
    form.image_file = file;
    const reader = new FileReader();
    reader.onload = (e) => imagePreview.value = e.target.result;
    reader.readAsDataURL(file);
    return false; // Prevent auto upload
};

const handleImageChange = (info) => {
    // Handled in beforeUpload
};

const openStockModal = (p) => {
    selectedProduct.value = p;
    Object.assign(stockForm, {
        supplier_name: '',
        expiry_date: null,
        cost_price: 0,
        selling_price: p.price ?? 0,
        qty_units: 0,
        qty_subunits: 0,
        notes: '',
        purchase_date: dayjs().format('YYYY-MM-DD')
    });
    showStockModal.value = true;
};

const submit = () => {
    processing.value = true;
    const url = form.id
        ? route('cafes-pos.products.update', form.id)
        : route('cafes-pos.products.store');

    // Use router.post for both since we are using _method=put for updates to support file upload
    router.post(url, { ...form, _method: form.id ? 'put' : 'post' }, {
        onSuccess: () => {
            message.success(t('cafe.success'));
            showModal.value = false;
            resetForm();
        },
        onFinish: () => processing.value = false,
        forceFormData: true
    });
};

const saveStock = () => {
    router.post(route('cafes-pos.stock.store-batch', selectedProduct.value.id), stockForm, {
        onSuccess: () => {
            message.success(t('cafe.success'));
            showStockModal.value = false;
        }
    });
};

const submitCategory = () => {
    router.post(route('cafes-pos.categories.store'), categoryForm, {
        onSuccess: () => {
            message.success(t('cafe.success'));
            showCategoryModal.value = false;
            categoryForm.name = '';
        }
    });
};

const submitTag = () => {
    router.post(route('cafes-pos.tags.store'), tagForm, {
        onSuccess: () => {
            message.success(t('cafe.success'));
            showTagModal.value = false;
            tagForm.name = '';
        }
    });
};

const deleteProduct  = (id) => router.delete(route('cafes-pos.products.destroy', id), {
    onSuccess: () => message.success(t('cafe.success'))
});
</script>

<style scoped>
.fw-black { font-weight: 900; }
.letter-tight { letter-spacing: -2px; }
.shadow-primary { box-shadow: 0 8px 24px -8px rgba(var(--bs-primary-rgb), 0.5) !important; }

.medicine-card { border-radius: 20px; }
.item-image-wrapper:hover .item-img { transform: scale(1.1); }
.badge-overlay { position: absolute; top: 0; left: 0; width: 100%; z-index: 10; }

.transition-all { transition: all 0.5s ease; }
</style>







<template>
    <AuthenticatedLayout>
        
        <div class="category-page-wrapper">
            
            <searchSuggestions class="mb-4" />

            <!-- 🌟 HERO BANNER -->
            <div class="hero-banner" :style="{ backgroundImage: `url(${bannerUrl})` }">
                <div class="hero-overlay"></div>
                <div class="hero-content">
                    <h1 class="hero-title">{{ category.name }}</h1>
                    <p class="hero-desc">{{ category.description || 'Discover the best products in this category.' }}</p>
                </div>
            </div>

            <!-- 🧩 SUBCATEGORY SLIDER -->
            <div class="subcategory-scroll" v-if="subCategories.length">
                <div 
                    v-for="sub in subCategories" 
                    :key="sub.id" 
                    class="sub-pill" 
                    :class="{ active: filters.sub_category_id === sub.id }"
                    @click="selectSub(sub.id)"
                >
                    <img :src="getIcon(sub.icon)" class="sub-icon" />
                    <span>{{ sub.name }}</span>
                </div>
            </div>

            <a-divider class="my-4" />

            <!-- 🏗️ MAIN CONTENT GRID -->
            <div class="main-layout">
                
                <!-- 👈 LEFT: FILTERS (Desktop Sidebar) -->
                <aside class="sidebar-filters desktop-only">
                    <!-- Reuse Filter Component Logic -->
                    <div class="filter-content">
                        <div class="filter-header">
                            <h3>Filters</h3>
                            <a-button type="link" size="small" @click="resetFilters">Reset</a-button>
                        </div>

                        <!-- 1. Price -->
                        <div class="filter-section">
                            <h4 class="filter-title">Price Range</h4>
                            <div class="price-inputs">
                                <a-input-number v-model:value="filters.min_price" placeholder="Min" class="w-full" size="small" />
                                <span class="separator">-</span>
                                <a-input-number v-model:value="filters.max_price" placeholder="Max" class="w-full" size="small" />
                            </div>
                            <a-button type="dashed" block size="small" class="mt-2" @click="reload">Apply Price</a-button>
                        </div>

                        <a-divider class="my-3" />

                        <!-- 2. Location -->
                        <div class="filter-section">
                            <h4 class="filter-title">Location</h4>
                            <a-checkbox-group v-model:value="filters.locations" class="vertical-checkbox">
                                <a-checkbox value="phnom-penh">Phnom Penh</a-checkbox>
                                <a-checkbox value="siem-reap">Siem Reap</a-checkbox>
                                <a-checkbox value="kandal">Kandal</a-checkbox>
                                <a-checkbox value="battambang">Battambang</a-checkbox>
                            </a-checkbox-group>
                        </div>

                        <a-divider class="my-3" />

                        <!-- 3. Rating -->
                        <div class="filter-section">
                            <h4 class="filter-title">Rating</h4>
                            <div class="rating-filter">
                                <div v-for="r in [5, 4, 3]" :key="r" class="rating-row" @click="setRating(r)" :class="{ active: filters.rating === r }">
                                    <a-rate :value="r" disabled class="rate-stars" />
                                    <span class="rate-text">& Up</span>
                                </div>
                            </div>
                        </div>

                        <a-divider class="my-3" />

                        <!-- 4. Brands -->
                        <div class="filter-section">
                            <h4 class="filter-title">Brands</h4>
                            <a-input-search size="small" placeholder="Find Brand" class="mb-2" />
                            <div class="scrollable-checkbox">
                                <a-checkbox-group v-model:value="filters.brands" class="vertical-checkbox">
                                    <a-checkbox v-for="b in brandOptions" :key="b" :value="b">{{ b }}</a-checkbox>
                                </a-checkbox-group>
                            </div>
                        </div>

                        <a-divider class="my-3" />

                        <!-- 5. Colors -->
                        <div class="filter-section">
                            <h4 class="filter-title">Color Family</h4>
                            <div class="color-swatches">
                                <div 
                                    v-for="c in colorOptions" 
                                    :key="c.name" 
                                    class="swatch" 
                                    :class="{ selected: filters.colors.includes(c.name) }"
                                    :style="{ backgroundColor: c.hex }"
                                    @click="toggleColor(c.name)"
                                    :title="c.name"
                                >
                                    <check-outlined v-if="filters.colors.includes(c.name)" class="check-icon" :style="{ color: c.text }" />
                                </div>
                            </div>
                        </div>

                        <a-divider class="my-3" />

                        <!-- 6. Service & Promo -->
                        <div class="filter-section">
                            <h4 class="filter-title">Service & Promo</h4>
                            <a-checkbox v-model:checked="filters.free_delivery" @change="reload">Free Delivery</a-checkbox>
                            <a-checkbox v-model:checked="filters.in_stock" @change="reload" class="mt-2 block">In Stock</a-checkbox>
                            <a-checkbox v-model:checked="filters.on_sale" @change="reload" class="mt-2 block">On Sale</a-checkbox>
                        </div>
                    </div>
                </aside>

                <!-- 👉 RIGHT: PRODUCTS -->
                <main class="product-area">
                    
                    <!-- Top Toolbar -->
                    <div class="toolbar">
                        <div class="active-filters-bar" v-if="hasActiveFilters">
                            <span class="text-xs text-gray-500 mr-2">Active:</span>
                            <a-tag closable v-if="filters.min_price" @close="filters.min_price = null; reload()">Min: ${{ filters.min_price }}</a-tag>
                            <a-tag closable v-if="filters.max_price" @close="filters.max_price = null; reload()">Max: ${{ filters.max_price }}</a-tag>
                            <a-tag closable v-if="filters.rating" @close="filters.rating = null; reload()">{{ filters.rating }}+ Stars</a-tag>
                            <a-tag closable v-for="b in filters.brands" :key="b" @close="removeBrand(b)">{{ b }}</a-tag>
                            <a-button type="link" size="small" danger @click="resetFilters">Clear All</a-button>
                        </div>
                        <div v-else class="result-count">
                            Found <b>{{ products.length }}</b> results
                        </div>
                        
                        <div class="toolbar-actions">
                            <a-select v-model:value="filters.sort" style="width: 160px" @change="reload">
                                <a-select-option value="newest">Newest Arrivals</a-select-option>
                                <a-select-option value="low_high">Price: Low to High</a-select-option>
                                <a-select-option value="high_low">Price: High to Low</a-select-option>
                                <a-select-option value="popular">Best Selling</a-select-option>
                            </a-select>

                            <a-button class="mobile-only ml-2" @click="showMobileFilter = true">
                                <filter-outlined /> Filter
                            </a-button>
                        </div>
                    </div>

                    <!-- Products -->
                    <ProductGrid :products="products" />

                    <!-- Loading / End -->
                    <div v-if="loading" class="loading-box">
                        <a-spin size="large" />
                    </div>
                    
                    <div v-if="hasMore && !loading" ref="loadMoreTrigger" class="load-trigger"></div>
                    
                    <a-empty v-if="!loading && products.length === 0" description="No products found matching filters" />

                </main>
            </div>

            <!-- 📱 MOBILE FILTER DRAWER -->
            <a-drawer
                title="Filter Products"
                placement="right"
                :closable="true"
                :width="320"
                :open="showMobileFilter"
                @close="showMobileFilter = false"
                class="mobile-filter-drawer"
            >
                <div class="mobile-filter-content">
                    <!-- COPY OF SIDEBAR FILTERS FOR MOBILE -->
                    <!-- 1. Price -->
                    <div class="filter-section">
                        <h4 class="filter-title">Price Range</h4>
                        <div class="flex gap-2">
                            <a-input-number v-model:value="filters.min_price" placeholder="Min" />
                            <a-input-number v-model:value="filters.max_price" placeholder="Max" />
                        </div>
                    </div>

                    <a-divider class="my-3" />

                    <!-- 2. Brand -->
                    <div class="filter-section">
                        <h4 class="filter-title">Brands</h4>
                        <a-checkbox-group v-model:value="filters.brands" class="vertical-checkbox">
                            <a-checkbox v-for="b in brandOptions" :key="b" :value="b">{{ b }}</a-checkbox>
                        </a-checkbox-group>
                    </div>

                    <a-divider class="my-3" />

                    <!-- 3. Rating -->
                    <div class="filter-section">
                        <h4 class="filter-title">Rating</h4>
                        <a-radio-group v-model:value="filters.rating">
                            <a-radio :value="5">5 Stars</a-radio><br>
                            <a-radio :value="4">4 Stars & Up</a-radio><br>
                            <a-radio :value="3">3 Stars & Up</a-radio>
                        </a-radio-group>
                    </div>

                    <!-- 4. Options -->
                    <a-divider class="my-3" />
                    <div class="filter-section">
                        <a-checkbox v-model:checked="filters.free_delivery">Free Delivery</a-checkbox>
                        <a-checkbox v-model:checked="filters.in_stock" class="ml-4">In Stock</a-checkbox>
                    </div>
                </div>

                <template #footer>
                    <div class="drawer-footer-actions">
                        <a-button @click="resetFilters">Reset</a-button>
                        <a-button type="primary" @click="applyMobileFilter">Apply Filters</a-button>
                    </div>
                </template>
            </a-drawer>

        </div>
    </AuthenticatedLayout>
</template>


<style scoped>

    /* 🎨 LAYOUT */
    .category-page-wrapper {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }

    /* HERO BANNER */
    .hero-banner {
        position: relative;
        height: 180px;
        border-radius: 12px;
        overflow: hidden;
        background-size: cover;
        background-position: center;
        display: flex;
        align-items: center;
        padding: 0 40px;
        margin-bottom: 24px;
    }

    .hero-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, rgba(0, 0, 0, 0.8) 0%, rgba(0, 0, 0, 0.2) 100%);
    }

    .hero-content {
        position: relative;
        z-index: 1;
        color: white;
        max-width: 600px;
    }

    .hero-title {
        font-size: 28px;
        font-weight: 800;
        margin-bottom: 4px;
        color: white;
    }

    .hero-desc {
        font-size: 14px;
        opacity: 0.9;
    }

    /* 💊 SUBCATEGORIES */
    .subcategory-scroll {
        display: flex;
        gap: 10px;
        overflow-x: auto;
        padding-bottom: 5px;
        scrollbar-width: none;
    }

    .subcategory-scroll::-webkit-scrollbar {
        display: none;
    }

    .sub-pill {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 14px;
        border-radius: 50px;
        cursor: pointer;
        border: 1px solid #eee;
        transition: all 0.2s;
        white-space: nowrap;
        font-size: 13px;
        font-weight: 500;
    }

    .sub-pill:hover {
        border-color: #1890ff;
        color: #1890ff;
    }

    .sub-pill.active {
        background: #1890ff;
        color: white;
        border-color: #1890ff;
    }

    .sub-icon {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        object-fit: cover;
    }

    /* 🏗️ MAIN GRID */
    .main-layout {
        display: flex;
        gap: 24px;
        align-items: flex-start;
    }

    /* 👈 SIDEBAR */
    .sidebar-filters {
        width: 260px;
        flex-shrink: 0;
        border-radius: 8px;
        border: 1px solid #f0f0f0;
        position: sticky;
        top: 20px;
    }

    .filter-content {
        padding: 16px;
    }

    .filter-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .filter-header h3 {
        font-weight: 700;
        margin: 0;
        font-size: 16px;
    }

    .filter-section {
        margin-bottom: 10px;
    }

    .filter-title {
        font-weight: 600;
        margin-bottom: 8px;
        font-size: 13px;
        color: #333;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Price */
    .price-inputs {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .separator {
        color: #999;
    }

    /* Checkboxes */
    .vertical-checkbox {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .scrollable-checkbox {
        max-height: 150px;
        overflow-y: auto;
        padding-right: 5px;
    }

    /* Custom Scrollbar for brands */
    .scrollable-checkbox::-webkit-scrollbar {
        width: 4px;
    }

    .scrollable-checkbox::-webkit-scrollbar-thumb {
        border-radius: 4px;
    }

    /* Rating */
    .rating-row {
        display: flex;
        align-items: center;
        cursor: pointer;
        padding: 4px 8px;
        border-radius: 4px;
        margin-left: -8px;
    }

    .rate-stars {
        font-size: 14px;
        margin-right: 8px;
        pointer-events: none;
    }

    .rate-text {
        font-size: 12px;
        color: #666;
    }

    /* Colors */
    .color-swatches {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .swatch {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        border: 1px solid #eee;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.1s;
    }

    .swatch:hover {
        transform: scale(1.1);
    }

    .swatch.selected {
        border: 2px solid #1890ff;
        box-shadow: 0 0 0 1px white inset;
    }

    .check-icon {
        font-size: 10px;
    }

    /* 👉 PRODUCT AREA */
    .product-area {
        flex: 1;
    }

    .toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
        padding: 10px 16px;
        border-radius: 8px;
        border: 1px solid #f0f0f0;
    }

    .result-count {
        color: #666;
        font-size: 14px;
    }

    .active-filters-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }

    /* 🔄 LOADING */
    .loading-box {
        text-align: center;
        padding: 40px;
    }

    .load-trigger {
        height: 20px;
    }

    /* 📱 MOBILE FILTER DRAWER */
    .drawer-footer-actions {
        display: flex;
        justify-content: space-between;
        gap: 12px;
    }

    .drawer-footer-actions button {
        flex: 1;
    }

    /* RESPONSIVE */
    .desktop-only {
        display: block;
    }

    .mobile-only {
        display: none;
    }

    @media (max-width: 768px) {
        .main-layout {
            flex-direction: column;
        }

        .desktop-only {
            display: none;
        }

        .mobile-only {
            display: inline-block;
        }

        .hero-banner {
            height: 140px;
            padding: 0 20px;
        }

        .hero-title {
            font-size: 22px;
        }
    }
</style>

<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import ProductGrid from "@/Pages/Ecommerce/Product/components/ProductGrid.vue";
import searchSuggestions from "@/Pages/Ecommerce/searchSuggestions.vue";
import { ref, onMounted, nextTick, watch, computed } from "vue";
import axios from "axios";
import { message } from "ant-design-vue";
import { SearchOutlined, FilterOutlined, CheckOutlined } from '@ant-design/icons-vue';

const props = defineProps({
    category: Object,
    subCategories: Array,
});

// --- STATE ---
const showMobileFilter = ref(false);
const products = ref([]);
const page = ref(1);
const loading = ref(false);
const hasMore = ref(true);
const loadMoreTrigger = ref(null);

const filters = ref({
    category_id: props.category.id,
    sub_category_id: null,
    min_price: null,
    max_price: null,
    search: "",
    sort: "newest",
    locations: [],
    brands: [],
    colors: [],
    rating: null,
    free_delivery: false,
    in_stock: false,
    on_sale: false,
});

// --- MOCK OPTIONS (Replace with API data if available) ---
const brandOptions = ["Samsung", "Apple", "Sony", "LG", "Xiaomi", "Nike", "Adidas"];
const colorOptions = [
    { name: 'Black', hex: '#000000', text: '#fff' },
    { name: 'White', hex: '#ffffff', text: '#000' },
    { name: 'Red', hex: '#ff4d4f', text: '#fff' },
    { name: 'Blue', hex: '#1890ff', text: '#fff' },
    { name: 'Green', hex: '#52c41a', text: '#fff' },
    { name: 'Yellow', hex: '#fadb14', text: '#000' },
];

// --- COMPUTED ---
const bannerUrl = computed(() => {
    const img = props.category.icon;
    if (!img) return "https://images.unsplash.com/photo-1607082348824-0a96f2a4b9da?q=80&w=2070";
    return img.startsWith("http") ? img : `/storage/${img}`;
});

const getIcon = (icon) => icon ? (icon.startsWith("http") ? icon : `/storage/${icon}`) : "https://via.placeholder.com/50";

const hasActiveFilters = computed(() => {
    return filters.value.min_price || filters.value.max_price || filters.value.rating || filters.value.brands.length > 0;
});

// --- ACTIONS ---
const fetchProducts = async () => {
    if (loading.value || !hasMore.value) return;
    loading.value = true;
    try {
        const res = await axios.get("/products", {
            params: { ...filters.value, page: page.value }
        });
        if (res.data.data.length) {
            products.value.push(...res.data.data);
            page.value++;
        } else {
            hasMore.value = false;
        }
    } catch (err) {
        message.error("Failed to load products");
    } finally {
        loading.value = false;
    }
};

const reload = () => {
    products.value = [];
    page.value = 1;
    hasMore.value = true;
    fetchProducts();
};

const selectSub = (id) => {
    filters.value.sub_category_id = filters.value.sub_category_id === id ? null : id;
    reload();
};

const setRating = (val) => {
    filters.value.rating = filters.value.rating === val ? null : val;
    reload();
};

const toggleColor = (color) => {
    if (filters.value.colors.includes(color)) {
        filters.value.colors = filters.value.colors.filter(c => c !== color);
    } else {
        filters.value.colors.push(color);
    }
    reload();
};

const removeBrand = (brand) => {
    filters.value.brands = filters.value.brands.filter(b => b !== brand);
    reload();
};

const resetFilters = () => {
    filters.value.min_price = null;
    filters.value.max_price = null;
    filters.value.rating = null;
    filters.value.brands = [];
    filters.value.colors = [];
    filters.value.locations = [];
    filters.value.free_delivery = false;
    filters.value.in_stock = false;
    reload();
};

const applyMobileFilter = () => {
    reload();
    showMobileFilter.value = false;
};

// Infinite Scroll
let observer = null;
const createObserver = () => {
    if (observer) observer.disconnect();
    observer = new IntersectionObserver((entries) => {
        if (entries[0].isIntersecting && hasMore.value && !loading.value) fetchProducts();
    }, { rootMargin: "200px" });
    if (loadMoreTrigger.value) observer.observe(loadMoreTrigger.value);
};

onMounted(async () => {
    await nextTick();
    createObserver();
    reload();
});

watch([hasMore, loading], async () => {
    await nextTick();
    if (hasMore.value && !loading.value) createObserver();
});
</script>


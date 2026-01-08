<template>
    <div class="shop-layout ">
        <!-- 1. TOP NAVBAR -->
        <header class="  py-lg-3">
            <div class="container-xl">
                <div class="d-flex align-items-center justify-content-between gap-3  ">

                    <!-- Logo -->
                    <div class="logo fs-3 fw-bold flex-shrink-0 cursor-pointer  " @click="goTo('/')">
                        <span class="text-primary">SHOP</span><span >MART</span>
                    </div>
                    <!-- Desktop Search -->
                    <div class="flex-grow-1 d-none d-lg-block mx-4" style="max-width: 700px">
                        <a-input-search v-model:value="searchQuery" placeholder="ស្វែងរកទំនិញដែលអ្នកចង់បាន..."
                            size="large" enter-button @search="onSearch" />
                    </div>

                    <!-- Actions -->
                    <div class="d-flex align-items-center gap-2">
                        <a-button type="text" >
                            <template #icon>
                                <HeartOutlined />
                            </template>
                        </a-button>

                        <a-badge :count="cartCount" color="#1677ff">
                            <a-button type="text" >
                                <template #icon>
                                    <ShoppingCartOutlined />
                                </template>
                            </a-button>
                        </a-badge>

                        <a-dropdown placement="bottomRight">
                            <a-avatar :size="24" icon="user" class="cursor-pointer" />

                            <template #overlay>
                                <a-menu>
                                    <a-menu-item key="1">Profile</a-menu-item>
                                    <a-menu-item key="2">Orders</a-menu-item>
                                    <a-menu-divider />
                                    <a-menu-item key="3">Logout</a-menu-item>
                                </a-menu>
                            </template>
                        </a-dropdown>
                    </div>
                </div>

                <!-- Mobile Search Row -->
                <div class="d-lg-none mt-3" v-if="isMobile">
                    <a-input-search placeholder="ស្វែងរក..." size="middle" />
                </div>
            </div>
        </header>

        <!-- 2. MAIN CATEGORY NAV (Desktop) -->
        <nav class="d-none d-lg-block">
            <div class="container-xl">
                <ul class="nav align-items-center">
                    <li v-for="cat in categories" :key="cat.id" class="nav-item">
                        <a-dropdown v-if="cat.children?.length" :mouseEnterDelay="0.1">
                            <Link :href="`/category/${cat.slug}`"
                                class="nav-link px-3 py-3 d-flex align-items-center gap-1">
                            {{ cat.name }}
                            <DownOutlined style="font-size: 10px" />
                            </Link>


                            <!-- Mega Menu Overlay -->
                            <template #overlay>
                                <a-layout>
                                <div class=" shadow-lg border rounded p-4 mega-menu-container">
                                    <a-row :gutter="[24, 24]">
                                        <a-col :span="6" v-for="child in cat.children" :key="child.id">
                                            <Link :href="`/category/${child.slug}`"
                                                class="d-flex align-items-center gap-2 mb-3 text-decoration-none">
                                            <div class="category-icon-sm bg-light rounded p-1">
                                                <img v-if="child.icon" :src="`/storage/${child.icon}`" :alt="child.name"
                                                    width="30" height="30" class="object-fit-cover" />
                                            </div>
                                            <span class="fw-bold ">{{ child.name }}</span>
                                            </Link>

                                            <div class="d-flex flex-column gap-1">
                                                <NavTree v-for="grand in child.children" :key="grand.id"
                                                    :item="grand" />
                                            </div>
                                        </a-col>
                                    </a-row>
                                </div>
                                </a-layout>
                            </template>
                        </a-dropdown>

                        <Link v-else :href="`/category/${cat.slug}`" class="nav-link   ">
                        {{ cat.name }}
                        </Link>
                    </li>
                </ul>
            </div>
        </nav>




        

        <!-- 3. FILTER BAR (Sticky & Mobile Scrollable) -->
        <div class="filter-bar   sticky-top shadow-sm">
            <div class="container-xl py-2">
                <div class="d-flex align-items-center justify-content-between">

                    <div class="d-flex align-items-center overflow-x-auto no-scrollbar gap-2 flex-grow-1 me-2"
                        style="white-space: nowrap;">
                        <a-select v-model:value="filters.location" placeholder="ទីតាំង" style="width: 130px"
                            allow-clear>
                            <a-select-option value="near">ជិតខ្ញុំបំផុត</a-select-option>
                            <a-select-option value="pp">ភ្នំពេញ</a-select-option>
                            <a-select-option value="sr">សៀមរាប</a-select-option>
                        </a-select>

                        <a-dropdown :trigger="['click']">
                            <a-button>តម្លៃ
                                <DownOutlined />
                            </a-button>
                            <template #overlay>
                                <a-card class="shadow border-0" style="width: 250px">
                                    <div class="fw-bold mb-2">ចន្លោះតម្លៃ ($)</div>
                                    <a-slider range v-model:value="filters.priceRange" :max="2000" />
                                    <div class="d-flex justify-content-between">
                                        <a-tag color="blue">${{ filters.priceRange[0] }}</a-tag>
                                        <a-tag color="blue">${{ filters.priceRange[1] }}</a-tag>
                                    </div>
                                </a-card>
                            </template>
                        </a-dropdown>

                        <a-checkable-tag v-model:checked="filters.discount"  >
                            % បញ្ចុះតម្លៃ
                        </a-checkable-tag>

                
                        <a-checkable-tag v-model:checked="filters.freeDelivery" >
                            ដឹកជញ្ជូនឥតគិតថ្លៃ
                        </a-checkable-tag>
                    </div>

                    <a-button type="primary"  @click="showMoreFilters = true" >
                        <template #icon>
                            <ControlOutlined />
                        </template>
                     ចម្រាញ់បន្ថែម
                    </a-button>
                </div>
            </div>
        </div>

        <!-- 4. MORE FILTERS DRAWER -->
        <a-drawer v-model:open="showMoreFilters" title="តម្រងស្វែងរកលម្អិត" placement="right"
            :width="isMobile ? '100%' : 380">
            <a-space direction="vertical" size="large" class="w-100">
                <!-- Stock -->
                <section>
                    <div class="fw-bold mb-2">ស្ថានភាពទំនិញ</div>
                    <a-radio-group v-model:value="filters.stockStatus" button-style="solid">
                        <a-radio-button value="all">ទាំងអស់</a-radio-button>
                        <a-radio-button value="instock">មានក្នុងស្តុក</a-radio-button>
                    </a-radio-group>
                </section>

                <!-- Delivery -->
                <section>
                    <div class="fw-bold mb-2">សេវាកម្មដឹកជញ្ជូន</div>
                    <a-checkbox-group v-model:value="filters.deliveryOptions" class="d-flex flex-column gap-2">
                        <a-checkbox value="fast">ដឹកជញ្ជូនរហ័ស (Instant)</a-checkbox>
                        <a-checkbox value="standard">ដឹកជញ្ជូនធម្មតា</a-checkbox>
                    </a-checkbox-group>
                </section>

                <!-- Ratings -->
                <section>
                    <div class="fw-bold mb-2">ការវាយតម្លៃ</div>
                    <div v-for="rate in [5, 4, 3]" :key="rate" class="d-flex align-items-center gap-2 mb-1">
                        <a-checkbox />
                        <a-rate :value="rate" disabled style="font-size: 14px" />
                        <span class="text-muted small">ឡើងទៅ</span>
                    </div>
                </section>
            </a-space>

            <template #footer>
                <div class="d-flex gap-2 p-2">
                    <a-button class="flex-grow-1" @click="resetFilters">កំណត់ឡើងវិញ</a-button>
                    <a-button class="flex-grow-1" type="primary" @click="showMoreFilters = false">អនុវត្ត</a-button>
                </div>
            </template>
        </a-drawer>
    </div>
</template>

<script setup>
    import { ref, reactive, onMounted, onUnmounted, shallowRef } from 'vue';
    import NavTree from './NavTree.vue';
    import {
        ShoppingCartOutlined, HeartOutlined, DownOutlined, ControlOutlined
    } from '@ant-design/icons-vue';
    import axios from 'axios';

    // Use shallowRef for data that doesn't need deep observation to boost performance
    const categories = shallowRef([]);
    const isMobile = ref(false);
    const showMoreFilters = ref(false);
    const searchQuery = ref('');
    const cartCount = ref(3);

    const filters = reactive({
        location: undefined,
        priceRange: [0, 1000],
        discount: false,
        freeDelivery: false,
        stockStatus: 'all',
        deliveryOptions: []
    });

    const resetFilters = () => {
        Object.assign(filters, {
            location: undefined,
            priceRange: [0, 1000],
            discount: false,
            freeDelivery: false,
            stockStatus: 'all',
            deliveryOptions: []
        });
    };

    const fetchCategories = async () => {
        try {
            const { data } = await axios.get('/categories/tree');
            categories.value = data;
        } catch (err) {
            console.error("Failed to fetch categories:", err);
        }
    };

    const updateSize = () => { isMobile.value = window.innerWidth < 992; };

    onMounted(() => {
        fetchCategories();
        updateSize();
        window.addEventListener('resize', updateSize, { passive: true });
    });

    onUnmounted(() => {
        window.removeEventListener('resize', updateSize);
    });

    const onSearch = (val) => console.log('Searching for:', val);
    const goTo = (url) => console.log('Redirecting to:', url);
</script>

<style scoped>

    /* Mega Menu Custom Width */
    .mega-menu-container {
        width: 900px;
        max-width: 95vw;
    }

    .cursor-pointer {
        cursor: pointer;
    }



    /* Hide Scrollbar for filter bar on mobile */
    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }

    .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    .category-icon-sm {
        transition: background 0.3s;
    }



</style>
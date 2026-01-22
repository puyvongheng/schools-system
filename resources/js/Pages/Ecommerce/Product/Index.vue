<template>
    <AuthenticatedLayout :nav_buttom_phone="true" :show_sider_desktop="false" :nav_top_desktop="false"
        :nav_top_phone="false" :header-title="null">

        <ShopNav />

        <div class="contain">
            <div class="tops">
                <Banner />
            </div>

            <div>
                <div class="container py-4">
                    <FlashSaleBanner variant="neon" bg-color="#00E5FF" title="CYBER MONDAY"
                        end-time="2024-11-20 00:00:00" />

                    <ProductGrid :products="products" />

                    <div v-if="loading" class="text-center my-6">
                        <a-spin size="large" tip="Loading..." />
                    </div>

                    <div ref="loadMoreTrigger" class="h-4 w-full" v-show="hasMore && !loading"></div>

                    <div v-if="!hasMore && products.length > 0" class="text-center text-gray-400 my-4">
                        🎉 You’ve reached the end!
                    </div>

                    <div v-if="error" class="text-center my-4">
                        <span class="text-red-500 mr-2">Failed to load.</span>
                        <a-button @click="fetchProducts">Try Again</a-button>
                    </div>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, onMounted, onBeforeUnmount, nextTick } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    // Components
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import ShopNav from '@/Pages/Ecommerce/ShopNav.vue'
    import FlashSaleBanner from '@/Pages/Ecommerce/Product/components/FlashSaleBanner.vue'
    import Banner from "./Banner.vue"
    import ProductGrid from './components/ProductGrid.vue'

    // 🌟 States
    const products = ref([]); // ប្រើ ref ធម្មតាគឺមានសុវត្ថិភាពបំផុតសម្រាប់ Vue 3 + Ant Design
    const page = ref(1);
    const loading = ref(false);
    const hasMore = ref(true);
    const error = ref(false);

    const loadMoreTrigger = ref(null);
    let observer = null;

    const filters = ref({
        category_id: null,
        sub_category_id: null,
        shop_id: null,
        search: "",
    });

    // ⚡ Fetch Products Logic (Optimized)
    const fetchProducts = async () => {
        // Prevent Duplicate Calls
        if (loading.value || !hasMore.value) return;

        loading.value = true;
        error.value = false;

        try {
            const { data } = await axios.get('/products', {
                params: { page: page.value, ...filters.value }
            });

            const newItems = data.data || [];

            if (newItems.length > 0) {
                // Push ចូល Array ជំនួសឱ្យការ Spread (...) ដើម្បីសន្សំ Memory បន្តិច
                products.value.push(...newItems);

                page.value++;
                // Check next page url to determine hasMore
                hasMore.value = !!data.next_page_url;
            } else {
                hasMore.value = false;
            }

        } catch (err) {
            console.error(err);
            error.value = true;
            // message.error("Network error."); // មិនបាច់ pop up រំខាន user ទេ
        } finally {
            loading.value = false;
        }
    };

    // 🧭 Optimized Infinite Scroll Observer
    const setupObserver = () => {
        if (observer) observer.disconnect();

        observer = new IntersectionObserver((entries) => {
            const entry = entries[0];
            // ត្រង់នេះសំខាន់៖ ចាប់តែពេលឃើញ Trigger និងមិនទាន់ Load
            if (entry.isIntersecting && hasMore.value && !loading.value && !error.value) {
                fetchProducts();
            }
        }, {
            root: null,
            rootMargin: '200px', // Load មុនពេល User អូសដល់ក្រោម ២០០px
            threshold: 0.1
        });

        if (loadMoreTrigger.value) {
            observer.observe(loadMoreTrigger.value);
        }
    };

    // 🔄 Reload Function (ពេលប្តូរ Category)
    const reload = () => {
        page.value = 1;
        products.value = [];
        hasMore.value = true;
        error.value = false;
        fetchProducts(); // Load first page immediately
    };

    // 🎬 Lifecycle
    onMounted(() => {
        // Load ដំបូង
        fetchProducts().then(() => {
            // ចាំឱ្យ Render ចប់សិន ចាំដាក់ Observer
            nextTick(() => {
                setupObserver();
            });
        });
    });

    onBeforeUnmount(() => {
        if (observer) observer.disconnect();
    });
</script>

<style scoped>


   

    a-button {
        transition: all 0.3s ease;
    }

    a-button:hover {
        transform: translateY(-2px);
    }




















    .home-wrapper {
        max-width: 1250px;
        margin: auto;
        padding: 30px 15px;
    }

    /* HERO GRID */
    .hero-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 20px;
    }

    .hero-left {
        background: linear-gradient(135deg, #5f2c82, #49a09d);
        padding: 40px;
        border-radius: 20px;
        color: white;
        position: relative;
        overflow: hidden;
    }

    .hero-left h1 {
        font-size: 48px;
        line-height: 1.2;
        margin: 20px 0;
    }

    .btn-shop {
        background: white;
        color: #4b1d78;
        padding: 12px 25px;
        border-radius: 50px;
        border: none;
        cursor: pointer;
        font-weight: bold;
        margin-top: 20px;
    }

    .hero-img {
        width: 60%;
        position: absolute;
        right: 20px;
        bottom: -20px;
    }

    /* RIGHT SIDE SMALL BANNERS */
    .hero-right {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .small-banner {
        padding: 20px;
        border-radius: 16px;
        color: #333;
        position: relative;
        min-height: 110px;
    }

    .small-banner h3 {
        font-size: 20px;
        font-weight: bold;
    }

    .small-img {
        width: 120px;
        position: absolute;
        right: 10px;
        bottom: 0;
    }

    .peach {
        background: #ffe5cc;
    }

    .purple {
        background: #f3e2ff;
    }

    .blue {
        background: #d8f2ff;
    }

    .btn-small {
        background: black;
        color: white;
        padding: 6px 16px;
        border-radius: 20px;
        border: none;
        margin-top: 10px;
    }

    /* FEATURE BAR */
    .feature-bar {
        background: #0f1d40;
        color: white;
        margin: 30px 0;
        padding: 15px;
        border-radius: 50px;
        display: flex;
        justify-content: space-between;
    }

    .feature-item {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .feature-item img {
        width: 40px;
    }

    /* CATEGORY SECTION */
    .category-section {
        margin-top: 20px;
    }

    .section-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 20px;
    }

    .category-grid {
        display: flex;
        gap: 18px;
    }

    .cat-circle {
        width: 140px;
        height: 140px;
        background: white;
        border-radius: 50%;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        cursor: pointer;
    }

    .cat-circle img {
        width: 50px;
    }

    .cat-circle span {
        margin-top: 8px;
    }

</style>

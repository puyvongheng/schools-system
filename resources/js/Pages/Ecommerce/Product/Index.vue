<template>
    <AuthenticatedLayout :nav_buttom_phone="true" :show_sider_desktop="false" :nav_top_desktop="false" :nav_top_phone="false" :header-title="null">

        <ShopNav />

        <div class="contain">


<div class="tops">
        <Banner  />


    
        <CategorySection />
            </div>

                <div>

      ->

        
        <div class="container py-4">
                    <FlashSaleBanner variant="neon" bg-color="#00E5FF" title="CYBER MONDAY"
                        end-time="2024-11-20 00:00:00" />

            <!-- 🛍 Product List -->
            <ProductGrid :products="products" />

            <!-- 🌀 Loading Spinner -->
            <div v-if="loading" class="text-center my-4">
                <a-spin size="large" tip="Loading more products..." />
            </div>

            <!-- ✅ See More Button -->
            <div v-if="hasMore && !loading" ref="loadMoreTrigger" style="text-align:center;margin:16px 0;">
                <a-button type="primary" shape="round" size="large" :loading="loading" @click="fetchProducts">
                    <template #icon><i class="bi bi-arrow-down-circle"></i></template>
                    See More
                </a-button>
            </div>

            <!-- End -->
            <div v-if="!hasMore && !loading" style="text-align:center;color:#6b7280;margin:12px 0;">
                🎉 You’ve reached the end!
            </div>

        </div>

         </div>



        </div>


    </AuthenticatedLayout>
</template>


<script setup>

    import ShopNav from '@/Pages/Ecommerce/ShopNav.vue';

    import FlashSaleBanner from '@/Pages/Ecommerce/Product/components/FlashSaleBanner.vue';


    import Banner from "./Banner.vue"


    import FeatureBar from "./FeatureBar.vue"
    import CategorySection from "./CategorySection.vue"
    import FilterBar from "./FilterBar.vue"
    import ProductInfinite from "./ProductInfinite.vue"

    import { ecommerceIcons } from './ecommerceIcons.js'
    const icons = ecommerceIcons

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import ProductGrid from './components/ProductGrid.vue'
    import { ref, nextTick, onMounted, onBeforeUnmount, watch } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    // 🌟 States
    const products = ref([])
    const page = ref(1)
    const loading = ref(false)
    const hasMore = ref(true)


    const loadMoreTrigger = ref(null)


    let observer = null

    const filters = ref({
        category_id: null,
        sub_category_id: null,
        shop_id: null,
        search: "",
    })







    // Dropdown data (from API)
    const categories = ref([])
    const subCategories = ref([])
  

    const selectCategory = (id) => {
        filters.category_id = id;
        filters.sub_category_id = null;
        reload();
    };

    const selectSubCategory = (id) => {
        filters.sub_category_id = id;
        reload();
    };


    // ⚡ Fetch Products (with pagination)
    const fetchProducts = async () => {
        if (loading.value || !hasMore.value) return

        loading.value = true

        try {
            const params = {
                page: page.value,
                ...filters.value // merge filters automatically
            }

            const res = await axios.get('/products', { params })
            const newProducts = res.data.data

            if (newProducts.length) {
                products.value.push(...newProducts)
                page.value++
            } else {
                hasMore.value = false
            }
        } catch (error) {
            message.error("Failed to load products.")
        } finally {
            loading.value = false
        }
    }


    // 🧭 Detect scroll bottom (Auto load)
    const handleScroll = () => {
        const { scrollTop, scrollHeight, clientHeight } = document.documentElement
        if (scrollTop + clientHeight >= scrollHeight - 200) {
            fetchProducts()
        }
    }

    const reload = () => {
        page.value = 1
        products.value = []
        hasMore.value = true
        fetchProducts()
    }





    const loadCategories = async () => {
        try {
            const res = await axios.get("/categories")
            categories.value = res.data
        } catch (err) {
            console.error("Category load error:", err)
            message.error("Failed to load categories!")
        }
    }

    // =========================
    // 🔹 Load SubCategories
    // =========================
    const loadSubCategories = async () => {
        try {
            const res = await axios.get("/subcategories")
            subCategories.value = res.data
        } catch (err) {
            console.error("Subcategory load error:", err)
            message.error("Failed to load subcategories!")
        }
    }

 
    const loadFilters = async () => {
        await Promise.all([
            loadCategories(),
            loadSubCategories(),
        ])
    }






    const createObserver = () => {
        // disconnect previous
        if (observer) {
            observer.disconnect()
            observer = null
        }

        observer = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                // debug
                // console.log('Intersection entry', entry.isIntersecting, entry)
                if (entry.isIntersecting && hasMore.value && !loading.value) {
                    // call fetch
                    fetchProducts()
                }
            }
        }, {
            root: null,
            rootMargin: '200px', // trigger earlier
            threshold: 0.1
        })

        // observe if element exists
        if (loadMoreTrigger.value) {
            observer.observe(loadMoreTrigger.value)
            // debug
            // console.log('Observer attached to trigger')
        } else {
            // debug
            // console.log('Trigger not found to observe (yet)')
        }
    }
    

    // 🎬 Lifecycle
    onMounted(() => {



        nextTick().then(() => {
            createObserver()
        })

        createObserver()

        loadFilters()
        fetchProducts()


       
    })



    watch([hasMore, loading], async () => {
        await nextTick()
        if (hasMore.value && !loading.value && loadMoreTrigger.value) {
            // reattach if needed
            if (!observer) createObserver()
            else {
                try {
                    observer.observe(loadMoreTrigger.value)
                } catch (e) { /* ignore */ }
            }
        } else {
            // if no more or loading, disconnect to avoid duplicate calls
            if (observer) observer.disconnect()
        }
    })

    onBeforeUnmount(() => {

        if (observer) observer.disconnect()
        observer = null
    })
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

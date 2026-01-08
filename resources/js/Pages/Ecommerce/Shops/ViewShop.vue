<template>

    <Head>

        <title>{{ shop.name }} | Online Shop</title>
        <meta name="description" :content="shop.description || `Buy products from ${shop.name}`" />
        <meta name="keywords" :content="`${shop.name}, online shop, ecommerce, Cambodia`" />


        <!-- Open Graph (Facebook / LinkedIn) -->
        <meta property="og:title" :content="shop.name + ' | Online Shop'" />
        <meta property="og:description" :content="shop.description || `Buy products from ${shop.name}`" />
        <meta property="og:type" content="website" />
        <meta property="og:url" :content="`https://yourdomain.com/shops/${shop.slug}`" />
        <meta property="og:image" :content="shop.logo ? `/storage/${shop.logo}` : '/images/default-shop.png'" />


        <!-- Twitter Card -->
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" :content="shop.name + ' | Online Shop'" />
        <meta name="twitter:description" :content="shop.description || `Buy products from ${shop.name}`" />
        <meta name="twitter:image" :content="shop.logo ? `https://yourdomain.com/storage/${shop.logo}` : ''" />
        

    </Head>


    <AuthenticatedLayout>
        <div class="container-fluid">


            <!-- 🏪 Shop Header -->
            <ShopInfoCard :shop="shop" />

            <!-- ⭐ Tabs Section -->
                <a-tabs v-model:activeKey="activeTab">

                    <!-- PRODUCTS -->
                    <a-tab-pane key="products" tab="🛒 Products">
                        <ProductGrid :products="products" />
                    </a-tab-pane>

                    <!-- REVIEWS -->
                    <a-tab-pane key="reviews" tab="⭐ Reviews">
                        <div class="tab-box">
                            <p>No reviews yet.</p>
                        </div>
                    </a-tab-pane>

                    <!-- ABOUT -->
                    <a-tab-pane key="about" tab="ℹ️ About Shop">
                        <div class="tab-box">
                            <p>{{ shop?.description || "No additional info." }}</p>
                        </div>
                    </a-tab-pane>

                </a-tabs>
            </div>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref } from "vue"
    import { theme } from "ant-design-vue"
    import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue"

    import ShopInfoCard from "@/Pages/Ecommerce/Product/components/ShopInfoCard.vue"
    import ProductGrid from "@/Pages/Ecommerce/Product/components/ProductGrid.vue"

    /* 🎁 Inertia Props */
    const props = defineProps({
        shop: Object,
        products: Array,
    })

    import { Head } from '@inertiajs/vue3'



    const shop = ref(props.shop)
    const products = ref(props.products)
    const activeTab = ref("products")

    const { useToken } = theme
    const { token } = useToken()
</script>

<style scoped>
    .tabs-wrapper {
     
        margin-top: 20px;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
    }

    .tab-box {
        padding: 15px;
        font-size: 15px;
        line-height: 1.6;
    }

    .product-card {
        transition: 0.3s ease;
        cursor: pointer;
    }

    .product-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    }

    .price {
        color: v-bind('token.colorPrimary');
        font-weight: 600;
    }
</style>

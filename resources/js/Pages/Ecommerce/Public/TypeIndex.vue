<template>
    <Layout>
        <div class="type-index-wrapper py-8 px-4">
            <div class="header-section mb-8 text-center" data-aos="fade-down">
                <a-breadcrumb separator=">">
                    <a-breadcrumb-item @click="router.visit(route('shop.index'))" class="cursor-pointer">Home</a-breadcrumb-item>
                    <a-breadcrumb-item>{{ displayType }}</a-breadcrumb-item>
                </a-breadcrumb>
                <h1 class="display-4 fw-bold mt-4" :style="{ color: token.colorTextHeading }">
                    {{ displayType }}
                </h1>
                <p class="text-secondary lead">Discover the best {{ displayType.toLowerCase() }} in our collection.</p>
            </div>

            <!-- Sub-categories for special types (like POD) -->
            <div v-if="subTypes?.length" class="sub-types-menu mb-10 px-4">
                <div class="scroll-container d-flex gap-4 justify-content-center">
                    <div 
                        v-for="sub in subTypes" 
                        :key="sub.key"
                        class="sub-type-item glass-effect px-4 py-2 rounded-full cursor-pointer transition-all border d-flex align-items-center gap-3"
                        :class="{ 'active-sub': currentSub === sub.key }"
                        :style="{ 
                            background: currentSub === sub.key ? token.colorPrimary + '15' : 'rgba(255,255,255,0.6)',
                            borderColor: currentSub === sub.key ? token.colorPrimary : 'rgba(0,0,0,0.05)'
                        }"
                        @click="handleSubChange(sub.key)"
                    >
                        <div class="sub-img-wrapper">
                            <img :src="sub.image" :alt="sub.name" class="sub-type-img" />
                        </div>
                        <div class="text-start">
                            <div class="name fw-bold" style="font-size: 13px; line-height: 1.2;">{{ sub.name }}</div>
                            <div class="kh-name opacity-60" style="font-size: 10px;">{{ sub.kh_name }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="content-container">
                <ProductGrid :products="products.data" />
                
                <div class="mt-8 text-center" v-if="products.next_page_url">
                    <a-pagination
                        v-model:current="products.current_page"
                        :total="products.total"
                        :page-size="products.per_page"
                        @change="handlePageChange"
                        show-less-items
                    />
                </div>

                <a-empty v-if="!products.data?.length" description="No products found in this category." class="my-12" />
            </div>
        </div>
    </Layout>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import Layout from '@/Pages/Ecommerce/layout/Index.vue'
import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    products: Object,
    type: String,
    subTypes: Array,
    currentSub: String
});

const displayType = computed(() => {
    return props.type?.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()) || 'Products';
});

const handlePageChange = (page) => {
    router.get(window.location.pathname, { page, sub: props.currentSub }, { preserveState: true, preserveScroll: true });
};

const handleSubChange = (subKey) => {
    router.get(window.location.pathname, { sub: subKey === props.currentSub ? null : subKey }, { preserveState: false });
};
</script>

<style scoped>
.type-index-wrapper {
    max-width: 1200px;
    margin: 0 auto;
    min-height: 80vh;
}
.cursor-pointer { cursor: pointer; }

.sub-types-menu .scroll-container {
    overflow-x: auto;
    scrollbar-width: none; /* Firefox */
    -ms-overflow-style: none;  /* IE and Edge */
}
.sub-types-menu .scroll-container::-webkit-scrollbar {
    display: none; /* Chrome, Safari and Opera */
}

.sub-type-item {
    min-width: 140px;
    flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.02);
}

.sub-img-wrapper {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    overflow: hidden;
    background: #fff;
    border: 1px solid rgba(0,0,0,0.05);
}

.sub-type-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.sub-type-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

.active-sub {
    box-shadow: 0 4px 15px rgba(24, 144, 255, 0.15) !important;
}

.glass-effect {
    backdrop-filter: blur(10px);
}
</style>

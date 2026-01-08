<template>
    <div class="container py-4">

        <ProductGrid :products="products" />

        <div v-if="loading" class="text-center my-4">
            <a-spin size="large" tip="Loading more products..." />
        </div>

        <div v-if="hasMore && !loading" ref="loadMoreTrigger" class="text-center my-4">
            <a-button type="primary" shape="round" size="large" @click="fetchProducts">
                See More
            </a-button>
        </div>

        <div v-if="!hasMore && !loading" class="text-center text-gray-500 my-4">
            🎉 You’ve reached the end!
        </div>

    </div>
</template>

<script setup>
    import ProductGrid from "./components/ProductGrid.vue"
    import { ref, onMounted, nextTick } from "vue"
    import axios from "axios"

    const props = defineProps({
        filters: Object
    })

    const products = ref([])
    const page = ref(1)
    const loading = ref(false)
    const hasMore = ref(true)
    const loadMoreTrigger = ref(null)

    let observer = null

    async function fetchProducts() {
        if (loading.value || !hasMore.value) return
        loading.value = true

        const res = await axios.get("/products", {
            params: { page: page.value, ...props.filters }
        })

        const newItems = res.data.data

        if (newItems.length) {
            products.value.push(...newItems)
            page.value++
        } else {
            hasMore.value = false
        }

        loading.value = false
    }

    function observeTrigger() {
        observer = new IntersectionObserver(
            (entries) => {
                if (entries[0].isIntersecting) {
                    fetchProducts()
                }
            },
            { rootMargin: "200px" }
        )

        if (loadMoreTrigger.value) observer.observe(loadMoreTrigger.value)
    }

    onMounted(async () => {
        await fetchProducts()
        await nextTick()
        observeTrigger()
    })
</script>

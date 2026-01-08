<template>
    <!-- carousel + thumbnails -->
    <div>
        <a-carousel autoplay class="overflow-hidden rounded-2">
            <div v-for="img in carouselImages" :key="img">
                <a-image :src="img" class="w-100 h-400px object-fit-cover"
                    fallback="https://via.placeholder.com/400x400?text=No+Image" />
            </div>
        </a-carousel>

        <a-space class="mt-2" wrap>
            <img v-for="img in carouselImages" :key="img" :src="img" class="thumb-img"
                :class="{ selected: mainImage === img }" @click="$emit('update:mainImage', img)" />
        </a-space>
    </div>
</template>


<script setup>
    import { computed } from 'vue'
    const props = defineProps({
        product: Object,
        mainImage: String
    })
    const emit = defineEmits(['update:mainImage'])

    const allImages = computed(() => {
        const images = []
        if (props.product.image) images.push(`/storage/${props.product.image}`)
        props.product.variants?.forEach(v => v.images.forEach(img => images.push(`/storage/${img.image_path}`)))
        return images
    })

    const carouselImages = computed(() => {
        return props.mainImage
            ? [props.mainImage, ...allImages.value.filter(img => img !== props.mainImage)]
            : allImages.value
    })
</script>

<style scoped>
    .w-100 {
        width: 100%;
    }

    .h-400px {
        height: 400px;
    }

    .object-fit-cover {
        object-fit: cover;
    }

    .thumb-img {
        width: 64px;
        height: 64px;
        object-fit: cover;
        border-radius: 8px;
        cursor: pointer;
        border: 2px solid transparent;
    }

    .thumb-img.selected {
        border-color: #faad14;
    }
</style>

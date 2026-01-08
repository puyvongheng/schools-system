<template>
    <div class="carousel-wrapper">
        <a-carousel v-if="slides.length > 0" autoplay arrows>
            <div v-for="slide in slides" :key="slide.id" class="slide" @click="goTo(slide.link)">
                <img :src="'/storage/' + slide.image" class="carousel-img" />
            </div>
        </a-carousel>
        <div v-else class="placeholder-box"></div>
    </div>
</template>

<script setup>
    import { ref, onMounted } from "vue";
    import axios from "axios";

    const slides = ref([]);
    const props = defineProps({ featureId: { type: Number, default: null } });

    onMounted(async () => {
        try {
            const res = await axios.get(`/slideshows/${props.featureId ?? 'null'}`);
            slides.value = res.data;
        } catch (err) { console.error(err); }
    });

    const goTo = (url) => { if (url) window.location.href = url; };
</script>

<style scoped>
    .carousel-wrapper {
               max-width: 1200px;
             
     
    margin: 0 auto;
        /* center horizontally */

        /* width: 100%; */
        background: #f0f0f0;
        border-radius: 8px;
        overflow: hidden;
    }

    .carousel-img {
        width: 100%;
        height: auto;
        display: block;
    }

    .placeholder-box {
        width: 100%;
        height: 300px;
        background: #eee;
    }

    /* Classic Arrows */
    :deep(.slick-arrow) {
        background: rgba(0, 0, 0, 0.5);
        border-radius: 50%;
        z-index: 2;
    }
</style>
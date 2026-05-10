<template>

    <br>
        <br>
    <br>

        <br>
    <br>

    <section class="relative w-full overflow-hidden bg-black">
        <NmuCarousel 
            :items="slideshows"
            class="w-full"
        >
            <template #default="{ item }">
                <!-- Image with Cover logic -->
                <div class="relative w-full ">
                    <img 
                        :src="item.image" 
                        class="w-full h-full object-cover"
                        alt="Hero Slide"
                    />
                    
                    <!-- Sophisticated Overlays -->
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/30"></div>
                </div>
            </template>
        </NmuCarousel>
    </section>
</template>

<script setup>
import NmuCarousel from '@/Pages/components/carousel/NmuCarousel.vue';

const props = defineProps({
    slideshows: {
        type: Array,
        default: () => []
    }
});
</script>

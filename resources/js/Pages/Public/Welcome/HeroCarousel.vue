<template>
    <div v-if="filteredSlideshows.length > 0">

    <br>
        <br>
    <br>

        <br>
    <br>

    <section class="relative w-full overflow-hidden bg-black">
        <NmuCarousel 
            :items="filteredSlideshows"
            class="w-full"
        >
            <template #default="{ item }">
                <!-- Image with Cover logic -->
                <div class="relative w-full ">
                    <img 
                        :src="item.image" 
                        class="w-full h-full object-cover"
                        @error="handleImageError(item)"
                    />
                    
                    <!-- Sophisticated Overlays -->
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/30"></div>
                </div>
            </template>
        </NmuCarousel>
    </section>
</div>
</template>

<script setup>
import { ref, computed } from 'vue';
import NmuCarousel from '@/Pages/components/carousel/NmuCarousel.vue';

const props = defineProps({
    slideshows: {
        type: Array,
        default: () => []
    }
});

const failedImages = ref(new Set());

const filteredSlideshows = computed(() => {
    return (props.slideshows || []).filter(item => {
        // Hide if no image URL
        if (!item.image) return false;
        
        // Hide if image failed to load
        if (failedImages.value.has(item.id || item.image)) return false;
        
        return true;
    });
});

const handleImageError = (item) => {
    console.warn('Image failed to load:', item.image);
    failedImages.value.add(item.id || item.image);
    // Trigger reactivity by replacing the Set
    failedImages.value = new Set(failedImages.value);
};
</script>

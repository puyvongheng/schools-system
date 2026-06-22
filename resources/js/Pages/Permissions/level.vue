<template>
    <div class="relative w-7 h-7">
    <svg viewBox="0 0 100 100" class="absolute inset-0 w-full h-full">
        <defs>
            <linearGradient id="starFace" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#7dd3fc" />
                <stop offset="50%" stop-color="#38bdf8" />
                <stop offset="100%" stop-color="#0ea5e9" />
            </linearGradient>
            <linearGradient id="starShine" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#ffffff" stop-opacity="0.55" />
                <stop offset="40%" stop-color="#ffffff" stop-opacity="0" />
            </linearGradient>
        </defs>

        <!-- back layer: gives the extruded/3D edge -->
        <polygon
            points="50,0 62,18 82,8 78,30 100,35 82,50 100,65 78,70 82,92 62,82 50,100 38,82 18,92 22,70 0,65 18,50 0,35 22,30 18,8 38,18"
            :fill="color"
            transform="translate(0,7)"
        />

        
        <!-- front face -->
        <polygon
            points="50,0 62,18 82,8 78,30 100,35 82,50 100,65 78,70 82,92 62,82 50,100 38,82 18,92 22,70 0,65 18,50 0,35 22,30 18,8 38,18"
            fill="url(#starFace)"
            stroke="#bae6fd"
            stroke-width="5"


        />

        <!-- glossy diagonal highlight -->
        <polygon
            points="50,0 62,18 82,8 78,30 100,35 82,50 100,65 78,70 82,92 62,82 50,100 38,82 18,92 22,70 0,65 18,50 0,35 22,30 18,8 38,18"
            fill="url(#starShine)"
        />
    </svg>

    <span
        class="absolute inset-0 flex items-center justify-center
               text-white font-black text-xs"
        style="text-shadow: -1px -1px 0 #3c3c3c, 1px -1px 0 #3c3c3c, -1px 1px 0 #3c3c3c, 1px 1px 0 #3c3c3c, 0 1px 1px rgba(0,0,0,0.4);"
    >
    
        {{ level }}
    </span>
</div>




</template>
<script setup>

const props = defineProps({
    level: {
        type: Number,
        required: true
    },
    color:{
        type: String,
        default: '#1890ff'
    },
    fill:{
        type: String,
        default: '#1890ff'
    }


    
    
})
</script>
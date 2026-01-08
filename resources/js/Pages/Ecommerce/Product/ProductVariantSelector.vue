<template>
    <div class="mt-4">
        <h3 class="font-bold mb-2">Choose Variant</h3>

        <div class="flex gap-2 flex-wrap">
            <button v-for="v in variants" :key="v.id" class="px-3 py-2 border rounded-lg hover:bg-gray-100"
                @click="$emit('select', v)">
                {{ v.variant_name }} - ${{ v.price }}
            </button>
        </div>
    </div>



    
</template>

<script setup>
    const props = defineProps({
        variants: Array
    })
</script>

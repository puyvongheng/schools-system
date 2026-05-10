<template>
  <span 
    class="w-[30px] h-[30px] rounded-[8px] flex items-center justify-center leading-none bg-white dark:bg-gray-800"
    :style="iconStyle"
  >
    <span v-if="iconHtml" class="flex items-center justify-center">
      <span v-html="iconHtml" class="flex items-center justify-center" />
    </span>
    
    <span v-else class="flex items-center justify-center">
      <slot name="icon" />
    </span>
  </span>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
  iconHtml: {
    type: String,
    default: null,
  },
  iconStyle: {
    type: Object,
    default: () => ({}),
  },
})
</script>







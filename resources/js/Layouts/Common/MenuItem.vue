<script setup>
import { Link } from '@inertiajs/vue3'


    // const props = 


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

<template>
  

      <span class="menu-icon" :style="iconStyle">
        <span v-if="iconHtml" class="icon-inner">
          <span v-html="iconHtml" class="icon-svg" />
        </span>
        
        <span v-else class="icon-inner">
          <slot name="icon" />
        </span>
      </span>

  
</template>

<style scoped>

/* OUTER ICON BOX */
.menu-icon {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;

  line-height: 1; /* IMPORTANT: kills vertical drift */
  background: white;
}


</style>

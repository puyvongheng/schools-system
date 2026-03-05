<script setup>
  import { ref, onMounted, onBeforeUnmount, computed, watch, nextTick } from 'vue'
  import { theme } from 'ant-design-vue'
  import Nav_buttom from '@/Pages/Ecommerce/layout/nav_buttom.vue'
  
  const { useToken } = theme
  const { token } = useToken()
  import { isDarkMode } from '@/theme/store/theme'
  import { useI18n } from 'vue-i18n'

  const { t } = useI18n()

  const props = defineProps({
    showBottomNav: { type: Boolean, default: true }
  })

  const isMobile = ref(false)

  const handleResize = () => {
    isMobile.value = window.innerWidth < 768
  }

  onMounted(() => {
    handleResize()
    window.addEventListener('resize', handleResize)
  })

  onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize)
  })
</script>

<template>
      <a-layout class="app-layout-container">
        
          <div class="content-body custom-scrollbar" :style="{ paddingBottom: isMobile && props.showBottomNav ? '80px' : '0' }">
            <slot />



          </div>
      </a-layout>

    <!-- Mobile Bottom Nav -->
    <Nav_buttom v-if="isMobile && props.showBottomNav" style="z-index: 2000;" />
</template>

<style scoped>


/* --- 1. Global Animated Background --- */
  .app-layout-container {
   background-color: v-bind("token.colorBgContainer") !important;
   color: v-bind('token.colorText') !important;
    min-height: 100vh;
    background-size: 400% 400%;
    display: flex;
    flex-direction: column;
    overflow: hidden;
  }

  .main-content-wrapper {
    height: 100vh;
    overflow: hidden;
  }
  .content-body {
    height: 100%;
    overflow-y: auto;
    overflow-x: hidden;
  }
</style>

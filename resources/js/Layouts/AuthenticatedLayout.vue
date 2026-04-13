<script setup>
  import { ref, onMounted, onBeforeUnmount, computed, watch, nextTick, provide, inject } from 'vue'
  
  // Detect if we are already inside an AuthenticatedLayout (Persistent Layout pattern)
  const isNested = inject('isNestedLayout', false)
  provide('isNestedLayout', true)

  import { theme } from 'ant-design-vue'
  const { useToken } = theme
  const { token } = useToken()
  import { isDarkMode } from '../theme/store/theme'
  import { useI18n } from 'vue-i18n'

  const { t } = useI18n()

  const collapsed = ref(localStorage.getItem('sidebarCollapsed') === 'true')

  // Toggle sidebar collapse with transition sync
  function toggleCollapsed() {
    collapsed.value = !collapsed.value
    // Use requestIdleCallback or setTimeout to persist without blocking UI
    setTimeout(() => {
      localStorage.setItem('sidebarCollapsed', collapsed.value)
    }, 0)
  }

  import { usePage } from '@inertiajs/vue3'
  import { message } from 'ant-design-vue'

  const page = usePage()

  watch(() => page.props.flash, (flash) => {
    if (flash?.success) message.success(flash.success)
    if (flash?.error) message.error(flash.error)
    if (flash?.warning) message.warning(flash.warning)
    if (flash?.info) message.info(flash.info)
  }, { deep: true })
  const showDrawer = ref(false)
  const isMobile = ref(window.innerWidth < 768)



  function onCollapse(c) {
    collapsed.value = c
  }

  function handleResize() {
    isMobile.value = window.innerWidth < 768
    if (!isMobile.value) showDrawer.value = false
  }


  const menuContainer = ref(null)
  const isFirstMount = ref(true)

  // Track if it's the very first load to avoid flickering on every internal navigation
  if (window._isAuthedLayoutMounted === undefined) {
    window._isAuthedLayoutMounted = true
    isFirstMount.value = true
  } else {
    isFirstMount.value = false
  }

  const isLoading = ref(isFirstMount.value)





  // Restore scroll position of the sidebar
  const restoreScroll = () => {
    const savedScroll = localStorage.getItem('sidebarScrollPos')
    if (savedScroll && menuContainer.value) {
      menuContainer.value.scrollTop = parseInt(savedScroll)
    }
  }

  // Save scroll position of the sidebar
  const saveScroll = () => {
    if (menuContainer.value) {
      localStorage.setItem('sidebarScrollPos', menuContainer.value.scrollTop)
    }
  }

  // Advanced Swipe Gesture with Visual Feedback
  const touchStartPos = ref(0)
  const touchCurrentPos = ref(0)
  const isDragging = ref(false)
  const swipeDirection = ref(null) // 'right' to open, 'left' to close

  const handleTouchStart = (e) => {
    touchStartPos.value = e.touches[0].clientX
    touchCurrentPos.value = e.touches[0].clientX
    isDragging.value = true
  }

const handleTouchMove = (e) => {
  if (!isDragging.value) return
  touchCurrentPos.value = e.touches[0].clientX
  
  // គណនា 30% នៃទំហំទទឹងអេក្រង់
  const screenWidth = window.innerWidth
  const threshold = screenWidth * 0.3 // 30% នៃអេក្រង់
  
  const delta = touchCurrentPos.value - touchStartPos.value

  // បើអូសពីឆ្វេងមកស្ដាំ ហើយម្រាមដៃស្ថិតក្នុងរង្វង់ 30% នៃផ្នែកខាងឆ្វេង
  if (delta > 0 && touchStartPos.value < threshold && !showDrawer.value) {
    swipeDirection.value = 'right' 
  } 
  // បើអូសពីស្ដាំមកឆ្វេង ពេល Drawer កំពុងបើក
  else if (delta < 0 && showDrawer.value) {
    swipeDirection.value = 'left'
  }
}

  const handleTouchEnd = () => {
    if (!isDragging.value) return
    
    const delta = touchCurrentPos.value - touchStartPos.value
    const threshold = 100 // Distance to trigger action

    if (swipeDirection.value === 'right' && delta > threshold) showDrawer.value = true
    if (swipeDirection.value === 'left' && delta < -threshold) showDrawer.value = false

    // Reset
    isDragging.value = false
    swipeDirection.value = null
    touchStartPos.value = 0
    touchCurrentPos.value = 0
  }

  // Reactive style for the drawer content during drag
  const swipeStyle = computed(() => {
    if (!isDragging.value || !swipeDirection.value) return {}
    
    const delta = touchCurrentPos.value - touchStartPos.value
    
    if (swipeDirection.value === 'right' && !showDrawer.value) {
      // Swipe to open: Translate from -100% to 0
      const x = Math.min(0, -280 + delta)
      return { transform: `translateX(${x}px)`, transition: 'none' }
    }
    
    if (swipeDirection.value === 'left' && showDrawer.value) {
      // Swipe to close: Translate from 0 to -100%
      const x = Math.max(-280, delta)
      return { transform: `translateX(${x}px)`, transition: 'none' }
    }
    
    return {}
  })

  // Close drawer on navigation
  import { router } from '@inertiajs/vue3'
  router.on('navigate', () => {
    showDrawer.value = false
  })

  // Reliable watch for URL changes to close drawer
  watch(() => page.url, () => {
    showDrawer.value = false
  })

  onMounted(async () => {
    await nextTick()
    restoreScroll()
    
    if (isFirstMount.value) {
      setTimeout(() => {
        isLoading.value = false
      }, 300) 
    } else {
      isLoading.value = false
    }

    // Global listeners for edge swipe
    window.addEventListener('touchstart', handleTouchStart, { passive: true })
    window.addEventListener('touchmove', handleTouchMove, { passive: true })
    window.addEventListener('touchend', handleTouchEnd, { passive: true })
    
    window.addEventListener('resize', handleResize)
  })

  onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize)
    window.removeEventListener('touchstart', handleTouchStart)
    window.removeEventListener('touchmove', handleTouchMove)
    window.removeEventListener('touchend', handleTouchEnd)
  })

  // Components
  import Locale from './Locale.vue'
  import Theme from './Theme.vue'
  import Menu from './Menu.vue'
  import Usermenu from './user_menu.vue'
  import GoBack from './goBack.vue'
  import hader from './Sidebar_hader.vue'
  import Nav from './nav.vue'

  // Props to control layout behavior
  const props = defineProps({
    nav_top_phone: { type: Boolean, default: true },   // Show top nav on mobile
    nav_buttom_phone: { type: Boolean, default: false },
    nav_top_desktop: { type: Boolean, default: true },  // Show top nav on desktop
    headerTitle: { type: String, default: null },
    show_sider_desktop: { type: Boolean, default: true }, 
    })

import { MenuUnfoldOutlined, MenuFoldOutlined, RightOutlined } from '@ant-design/icons-vue';
</script>

<style scoped>
/* ធ្វើឱ្យតួ Switch ខាងក្រៅទៅជាការ៉េ */
:deep(.ant-switch) {
border-radius: v-bind('token.borderRadius + "px"') !important;}

/* ធ្វើឱ្យកូនប៊ូតុងពណ៌សខាងក្នុងទៅជាការ៉េដូចគ្នា */
:deep(.ant-switch .ant-switch-handle::before) {
border-radius: v-bind('token.borderRadius + "px"') !important;    
}

@keyframes pulse-right {
  0% { transform: translateX(0); opacity: 0.5; }
  50% { transform: translateX(5px); opacity: 1; }
  100% { transform: translateX(0); opacity: 0.5; }
}

.swipe-indicator {
  position: fixed;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  z-index: 10001;
  background: v-bind('token.colorBgElevated');
  border-radius: 0 50% 50% 0;
  padding: 15px 10px;
  box-shadow: 2px 0 10px rgba(0,0,0,0.1);
  pointer-events: none;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid v-bind('token.colorBorder');
  border-left: none;
}

.swipe-arrow {
  animation: pulse-right 1.5s infinite ease-in-out;
}

.loading-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: white;
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
}

.loader-content {
  text-align: center;
}

.spinner {
  width: 40px;
  height: 40px;
  border: 4px solid #f3f3f3;
  border-top: 4px solid #1677ff;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 10px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>

<template>
  
  <template v-if="isNested">
    <slot />
  </template>
  
  <div v-else class="app-layout-container">
    <div v-if="isLoading" class="loading-overlay">
       <div class="loader-content">
         <div class="spinner"></div>
         <p class="loading-text">Loading...</p>
       </div>
    </div>

    <!-- Swipe Indicator (Mobile) -->
    <div 
      v-if="isMobile && !showDrawer && isDragging && touchStartPos < 40"
      class="swipe-indicator"
      :style="{ opacity: Math.min(1, (touchCurrentPos - touchStartPos) / 100) }"
    >
       <div class="swipe-arrow">
          <RightOutlined :style="{ fontSize: '24px', color: token.colorPrimary }" />
       </div>
    </div>

    <a-layout class="bg-transparent" style="height: 100vh;">
      <!-- Desktop Sidebar -->
      <a-layout-sider 
        v-if="!isMobile && props.show_sider_desktop" 
        v-model:collapsed="collapsed" 
        :width="260"
        :collapsed-width="70" 
        class="glass-sider" 
        :trigger="null" 
        collapsible
      >
        <div class="p-3" @click="toggleCollapsed">
          <MenuUnfoldOutlined v-if="collapsed" style="font-size: 20px;" />
          <MenuFoldOutlined v-else style="font-size: 20px;" />
        </div>

        <div ref="menuContainer" class="menu-container custom-scrollbar" @scroll="saveScroll">
          <Menu :collapsed="collapsed" @click="saveScroll" />
        </div>
      </a-layout-sider>

      <!-- Mobile Drawer -->
      <a-drawer 
        v-if="isMobile" 
        placement="left" 
        :open="showDrawer" 
        @close="showDrawer = false" 
 width="min(80vw, 900px)"
         class="glass-drawer" 
        :header-style="{ display: 'none' }" 
        :body-style="{ padding: 0 }"
      >
        <div class="drawer-content" :style="swipeStyle">
          <hader />
          <div ref="menuContainer" class="menu-container custom-scrollbar" @scroll="saveScroll">
            <Menu :collapsed="false" @click="saveScroll" />
            <div class="mt-auto" v-if="$page.props.auth.user">
              <Usermenu />
              <div class="p-4 text-center">
                <a-typography-text type="secondary">{{ $page.props.auth.user.email }}</a-typography-text>
              </div>
            </div>
          </div>
        </div>
      </a-drawer>

      <!-- Main Body -->
      <a-layout class="bg-transparent">
        <Nav 
          v-if="isMobile && props.nav_top_phone" 
          :header-title="headerTitle" 
          :isMobile="isMobile"
          @toggle-drawer="showDrawer = true" 
        />
        <Nav 
          v-if="!isMobile && props.nav_top_desktop" 
          :header-title="headerTitle" :isMobile="isMobile"
          @toggle-drawer="showDrawer = true" 
          @sidebar="toggleCollapsed" 
        />
        <GoBack v-if="isMobile && !props.nav_top_phone" :headerTitle="headerTitle" />

        <a-layout-content class="main-content-wrapper" :class="{ 'mobile-padding': isMobile }">
          <div class="glass-content" :style="{ marginBottom: isMobile && props.nav_buttom_phone ? '200px' : '0' }">
            <div class="content-body custom-scrollbar">
              <slot />
            </div>
          </div>
        </a-layout-content>
      </a-layout>
    </a-layout>
  </div>
</template>

<style scoped>
/* Duplicate styles removed for brevity, keep the ones already there */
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

.glass-sider :deep(.ant-layout-sider-children) {
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.2, 0, 0, 1) !important;
  }

.menu-container {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    min-height: 0;
    padding-top: 10px;
    padding-bottom: 10px;
  }

.custom-scrollbar::-webkit-scrollbar {
    width: 5px;
  }

.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
  }

.custom-scrollbar::-webkit-scrollbar-thumb {
    border-radius: 0px;
  }

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #686868FF;
  }

:deep(.ant-layout-sider) {
    background: transparent !important;
  }

.glass-sider {
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    z-index: 10;
    transition: all 0.2s cubic-bezier(0.645, 0.045, 0.355, 1) !important;
    will-change: width, flex, min-width;
  }

.main-content-wrapper {
    transition: all 0.2s cubic-bezier(0.645, 0.045, 0.355, 1) !important;
    will-change: padding;
    padding: 16px;
    height: 100%;
   overflow: hidden;
    position: relative;
 }

.glass-content {
    height: 100%;
    width: 100%;
    overflow: hidden;
    display: flex;
    flex-direction: column;
  }
  
.content-body {
    flex: 1;
    overflow-y: auto;
   overflow-x: hidden;
    width: 100%;
    max-width: 100%;
 }

.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(0, 0, 0, 0.1);
    border-radius: 10px;
  }

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
   background: rgba(0, 0, 0, 0.397);
  }
</style>
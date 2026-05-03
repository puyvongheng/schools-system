<script setup>
  import { ref, onMounted, onBeforeUnmount, computed, watch, nextTick, provide, inject } from 'vue'
    const isNested = inject('isNestedLayout', false)
  provide('isNestedLayout', true)

  import { theme } from 'ant-design-vue'
  const { useToken } = theme
  const { token } = useToken()
  import { useI18n } from 'vue-i18n'

  const { t } = useI18n()
  const collapsed = ref(localStorage.getItem('sidebarCollapsed') === 'true')
  let collapseTimer = null
  const forceSaveSidebar = () => {
    if (collapseTimer) clearTimeout(collapseTimer)
    try {
      localStorage.setItem('sidebarCollapsed', collapsed.value)
    } catch (e) {
      console.warn('LocalStorage error (sidebarCollapsed):', e)
    }
  }

  const yieldTask = () => {
    return new Promise(resolve => {
      // @ts-ignore
      if (window.scheduler?.yield) {
        window.scheduler.yield().then(resolve)
      } else {
        setTimeout(resolve, 0)
      }
    })
  }

  async function toggleCollapsed() {
    // Yield first to prioritize the click animation/feedback
    await yieldTask()
    
    collapsed.value = !collapsed.value
    // Debounce to improve performance and avoid rapid localStorage writes
    if (collapseTimer) clearTimeout(collapseTimer)
    collapseTimer = setTimeout(forceSaveSidebar, 1000)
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



  async function openDrawer() {
    await yieldTask()
    showDrawer.value = true
  }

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

  let scrollTimer = null
  const forceSaveScroll = () => {
    if (scrollTimer) clearTimeout(scrollTimer)
    try {
      if (menuContainer.value) {
        localStorage.setItem('sidebarScrollPos', menuContainer.value.scrollTop)
      }
    } catch (e) {
      console.warn('LocalStorage error (sidebarScrollPos):', e)
    }
  }

  // Save scroll position of the sidebar with debouncing
  const saveScroll = () => {
    if (scrollTimer) clearTimeout(scrollTimer)
    scrollTimer = setTimeout(forceSaveScroll, 500)
  }


  // Close drawer on navigation
  import { router } from '@inertiajs/vue3'
  router.on('navigate', () => {
    showDrawer.value = false
  })

  // Reliable watch for URL changes to close drawer
  watch(() => page.url, () => {
    showDrawer.value = false
  })

  const handleBeforeUnload = () => {
    forceSaveSidebar()
    forceSaveScroll()
  }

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

    window.addEventListener('resize', handleResize)
    window.addEventListener('beforeunload', handleBeforeUnload)
  })

  onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize)
    window.removeEventListener('beforeunload', handleBeforeUnload)
  })

  // Components
  import Menu from './Common/Menu.vue'
  import Usermenu from './Common/user_menu.vue'
  import hader from './logo/Sidebar_hader.vue'
  import Nav from './Partials/nav.vue'

  // Props to control layout behavior
  const props = defineProps({
    nav_top_phone: { type: Boolean, default: true },   // Show top nav on mobile
    nav_buttom_phone: { type: Boolean, default: false },
    nav_top_desktop: { type: Boolean, default: true },  // Show top nav on desktop
    headerTitle: { type: String, default: null },
    show_sider_desktop: { type: Boolean, default: true }, 
    })

import { MenuUnfoldOutlined, MenuFoldOutlined } from '@ant-design/icons-vue';
</script>

<style scoped>
/* ធ្វើឱ្យតួ Switch ខាងក្រៅទៅជាការ៉េ */
:deep(.ant-switch) {
border-radius: v-bind('token.borderRadius + "px"') !important;}

/* ធ្វើឱ្យកូនប៊ូតុងពណ៌សខាងក្នុងទៅជាការ៉េដូចគ្នា */
:deep(.ant-switch .ant-switch-handle::before) {
border-radius: v-bind('token.borderRadius + "px"') !important;    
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

    <a-layout class="bg-transparent" style="height: 100vh;" v-if="$page.props.auth?.user">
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
         class="glass-drawer " 
        :header-style="{ display: 'none' }" 
        :body-style="{ padding: 0 }"
      >
        <div class="drawer-content ">
          <hader />
          <div ref="menuContainer" class="menu-container custom-scrollbar" @scroll="saveScroll">

            <Menu :collapsed="false" @click="saveScroll"  />

            <!-- <div class="mt-auto" v-if="$page.props.auth?.user">
              <Usermenu />
              <div class="p-4 text-center">
                <a-typography-text type="secondary">{{ $page.props.auth?.user?.email }}</a-typography-text>
              </div>
            </div> -->
          </div>
        </div>
      </a-drawer>

      <!-- Main Body -->
      <a-layout class="bg-transparent">
        <Nav 
          v-if="isMobile && props.nav_top_phone" 
          :header-title="headerTitle" 
          :isMobile="isMobile"
          @toggle-drawer="openDrawer" 
        />
        <Nav 
          v-if="!isMobile && props.nav_top_desktop" 
          :header-title="headerTitle" :isMobile="isMobile"
          @toggle-drawer="openDrawer" 
          @sidebar="toggleCollapsed" 
        />

        <a-layout-content class="main-content-wrapper" :class="{ 'mobile-padding': isMobile }">

          <div class="glass-content" :style="{ marginBottom: isMobile && props.nav_buttom_phone ? '200px' : '0' }">
            
              <div :key="$page.component" class="content-body custom-scrollbar">
             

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
    width: 2px;
    height: 2px;
}

.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
    background: v-bind('token.colorTextQuaternary');
    border-radius: 10px;
    transition: background 0.3s;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: v-bind('token.colorPrimary');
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
    margin: 10px;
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
    border-radius: 10px;
    padding: 10px;
    /* background-color: rgba(125, 125, 125, 0.143); */

 }

.page-fade-enter-active,
.page-fade-leave-active {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.page-fade-enter-from {
    opacity: 0;
    transform: translateY(10px);
}

.page-fade-leave-to {
    opacity: 0;
    transform: translateY(-10px);
}
</style>
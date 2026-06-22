<script setup>
  import { ref, onMounted, onBeforeUnmount, computed, watch, nextTick, provide, inject } from 'vue'
  //   const isNested = inject('isNestedLayout', false)
  // provide('isNestedLayout', true)


  import { Grid } from 'ant-design-vue'
const screens = Grid.useBreakpoint()

  import { theme } from 'ant-design-vue'
  import { useI18n } from 'vue-i18n'
  import { usePage } from '@inertiajs/vue3'
  import { message } from 'ant-design-vue'
  const { useToken } = theme
  const { token } = useToken()
  const { t, locale } = useI18n()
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



  const page = usePage()
  page.props.flash.success = null;
watch(() => page.props.flash, (flash) => {
  if (flash?.success) {
    message.success(flash.success);
    page.props.flash.success = null; // 💡 លុបចោលភ្លាមៗក្រោយបង្ហាញរួច ដើម្បីកុំឱ្យលោតលើកទី២
  }
  if (flash?.error) {
    message.error(flash.error);
    page.props.flash.error = null;
  }
  if (flash?.warning) {
    message.warning(flash.warning);
    page.props.flash.warning = null;
  }
  if (flash?.info) {
    message.info(flash.info);
    page.props.flash.info = null;
  }
}); // គន្លឹះគឺលុប { deep: true } ចេញពីត្រង់នេះបង


  const showDrawer = ref(false)
  // const isMobile = ref(window.innerWidth < 768)
  const isOnline = ref(typeof window !== 'undefined' ? navigator.onLine : true)
  const serverError = ref(false)
  const serverErrorCode = ref(null)
  async function openDrawer() {
    showDrawer.value = true
  }

  const menuContainer = ref(null)
  const isFirstMount = ref(true)
  if (window._isAuthedLayoutMounted === undefined) {
    window._isAuthedLayoutMounted = true
    isFirstMount.value = true
  } else {
    isFirstMount.value = false
  }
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

  const saveScroll = () => {
    if (scrollTimer) clearTimeout(scrollTimer)
    scrollTimer = setTimeout(forceSaveScroll, 500)
  }

  // Close drawer on navigation
  import { router } from '@inertiajs/vue3'
  router.on('navigate', () => {
    showDrawer.value = false
    serverError.value = false
    serverErrorCode.value = null
  })

  

  // Reliable watch for URL changes to close drawer
  watch(() => page.url, () => {
    showDrawer.value = false
  })
  const handleBeforeUnload = () => {
    forceSaveSidebar()
    forceSaveScroll()
  }


  // Multi-Window Sync
  const syncChannel = new BroadcastChannel('app_state_sync');
  syncChannel.onmessage = (event) => {
    if (event.data.type === 'LOGOUT') {
      window.location.href = '/';
    } else if (event.data.type === 'LOCALE_CHANGE') {
      locale.value = event.data.locale;
      localStorage.setItem('app-locale', event.data.locale);
    }
  };
  watch(locale, (newLocale) => {
    syncChannel.postMessage({ type: 'LOCALE_CHANGE', locale: newLocale });
  });

  const handleGlobalKeyDown = (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
      e.preventDefault();
      toggleCollapsed();
    }
  };


  onMounted(async () => {
    await nextTick()
    restoreScroll()
    // window.addEventListener('resize', handleResize)
    window.addEventListener('beforeunload', handleBeforeUnload)
    window.addEventListener('keydown', handleGlobalKeyDown)
    window.addEventListener('online', () => isOnline.value = true)
    window.addEventListener('offline', () => isOnline.value = false)
    // Command Palette Theme Toggle Listener
    window.addEventListener('toggle-theme-request', () => {
      const themeSwitch = document.querySelector('.ant-switch'); // Try to find the existing theme switch if any
      if (themeSwitch) {
        themeSwitch.click();
      } else {
        // Fallback: manually trigger theme store if possible, or just notify user
        message.info('Theme toggle requested via Command Palette');
      }
    });

    // Global Online Presence
    if (window.Echo) {
      window.Echo.join('presence.online');
    }


  })


  onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize)
    window.removeEventListener('beforeunload', handleBeforeUnload)
    window.removeEventListener('keydown', handleGlobalKeyDown)
    window.removeEventListener('online', () => isOnline.value = true)
    window.removeEventListener('offline', () => isOnline.value = false)
  })

  // const deferredPrompt = ref(null);


  // Components
  import Menu from './Common/Menu.vue'
  import Logout from './Common/Logout.vue'
  import hader from './logo/Sidebar_hader.vue'
  import Nav from './Partials/nav.vue'


</script>

<style scoped>
/* ធ្វើឱ្យតួ Switch ខាងក្រៅទៅជាការ៉េ */
:deep(.ant-switch) {
border-radius: v-bind('token.borderRadius + "px"') !important;}

/* ធ្វើឱ្យកូនប៊ូតុងពណ៌សខាងក្នុងទៅជាការ៉េដូចគ្នា */
:deep(.ant-switch .ant-switch-handle::before) {
border-radius: v-bind('token.borderRadius + "px"') !important;    
}



</style>

<template>
  


  <!-- <CommandPalette /> -->
  <!-- <template v-if="isNested">
    <slot />
  </template>

  
  <div v-else class="app-layout-container">

     -->
  

    <a-layout class="bg-transparent" style="height: 100vh;" v-if="$page.props.auth?.user"  
>

      <!-- Desktop Sidebar -->
      <a-layout-sider 
        v-if="screens.lg" 
        v-model:collapsed="collapsed" 
        :width="260"
        :collapsed-width="70" 
        class="glass-sider" 
        :trigger="null" 
        collapsible
      >
      
        <hader 
          :collapsed="collapsed" 
          @sidebar="toggleCollapsed"
          class="!p-0 !bg-transparent !border-none hover:!bg-transparent" 
        />
        <div ref="menuContainer" class="menu-container custom-scrollbar" @scroll="saveScroll">
          <Menu :collapsed="collapsed" @click="saveScroll" />
        </div> 

      </a-layout-sider>


      <!-- Mobile Drawer -->
      <a-drawer 
        v-if="!screens.lg" 
        placement="left" 
        :open="showDrawer" 
        @close="showDrawer = false" 
 width="min(80vw, 900px)"
         class="glass-drawer  bg-slate-50 dark:bg-[#141414] " 
        :header-style="{ display: 'none' }" 
        :body-style="{ padding: 0 }">

        <div class="drawer-content  ">
          <hader :showToggle="false" />
          <div ref="menuContainer" class="menu-container custom-scrollbar" @scroll="saveScroll">

            <Menu :collapsed="false" @click="saveScroll"  />
            <div class="p-2">
          <Logout />

            </div>
          </div>
        </div>
      </a-drawer>

      <!-- Main Body -->
      <a-layout class="bg-transparent  bg-slate-50 dark:bg-[#141414]">
    
        <Nav 
          :header-title="headerTitle" :isMobile="!screens.lg"
          @toggle-drawer="openDrawer" 
          @sidebar="toggleCollapsed" 
        >
    
        </Nav>

        <a-layout-content class="main-content-wrapper " :class="{ 'mobile-padding': !screens.lg }">
          <div class="glass-content" :style="{ marginBottom: !screens.lg? '200px' : '0' }">
              <div  class="content-body custom-scrollbar ">
                <slot  />
              </div>
          </div>
        </a-layout-content>
      </a-layout>
    </a-layout>
  <!-- </div> -->


</template>

<style scoped>

.ambient-glow {
  position: absolute;
  inset: 0;

  pointer-events: none;
}



/* Duplicate styles removed for brevity, keep the ones already there */
/* --- 1. Global Animated Background --- */
  .app-layout-container {
   --primary-color: v-bind('token.colorPrimary');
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
    background: #2d9bd9;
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



/* Animated pulsing dot */
.pulse-dot {
  display: inline-block;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #fff;
  animation: pulse-ring 1.4s ease-in-out infinite;
}

@keyframes pulse-ring {
  0%, 100% { opacity: 1; transform: scale(1); }
  50%       { opacity: 0.4; transform: scale(0.7); }
}

/* Banner slide-down animation */
.banner-slide-enter-active,
.banner-slide-leave-active {
  transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1),
              opacity 0.35s ease;
}

.banner-slide-enter-from,
.banner-slide-leave-to {
  transform: translateY(-100%);
  opacity: 0;
}

.install-btn {
  background: linear-gradient(135deg, #3a9bdb 0%, #253982 100%);
  border: none;
  font-weight: 600;
  box-shadow: 0 4px 12px rgba(58, 155, 219, 0.3);
  transition: all 0.3s ease;
}

.install-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 16px rgba(58, 155, 219, 0.4);
}
</style>






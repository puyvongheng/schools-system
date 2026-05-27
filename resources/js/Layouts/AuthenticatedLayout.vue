<script setup>
  import { ref, onMounted, onBeforeUnmount, computed, watch, nextTick, provide, inject } from 'vue'
    const isNested = inject('isNestedLayout', false)
  provide('isNestedLayout', true)

  import { theme } from 'ant-design-vue'
  const { useToken } = theme
  const { token } = useToken()
  import { useI18n } from 'vue-i18n'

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
  const isOnline = ref(typeof window !== 'undefined' ? navigator.onLine : true)
  const serverError = ref(false)
  const serverErrorCode = ref(null)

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
    serverError.value = false
    serverErrorCode.value = null
  })

  // Detect server errors (500, 503, etc.) from Inertia responses
  router.on('invalid', (event) => {
    const status = event.detail?.response?.status
    // Removed event.preventDefault() so Laravel error modal shows up
    if (status >= 500) {
      serverError.value = true
      serverErrorCode.value = status
    }
  })

  router.on('error', () => {
    if (!navigator.onLine) return // already handled by isOnline
    serverError.value = true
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
    // Ctrl + B: Toggle Sidebar
    if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
      e.preventDefault();
      toggleCollapsed();
    }
  };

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

    // PWA Install Prompt Logic
    const checkPWAStatus = () => {
      const status = {
        serviceWorker: 'serviceWorker' in navigator,
        pushManager: 'PushManager' in window,
        notification: 'Notification' in window ? Notification.permission : 'not supported',
        isStandalone: window.matchMedia('(display-mode: standalone)').matches
      };
      let msg = `🛠 PWA Status:\n`;
      msg += `• SW: ${status.serviceWorker ? '✅' : '❌'}\n`;
      msg += `• Push: ${status.pushManager ? '✅' : '❌'}\n`;
      msg += `• Notifications: ${status.notification}\n`;
      msg += `• Installed: ${status.isStandalone ? '✅' : '❌'}`;
      message.info({ content: msg, duration: 10, style: { whiteSpace: 'pre-wrap' } });
      console.log('Diagnostic:', status);
    };

    window.addEventListener('beforeinstallprompt', (e) => {
      // Prevent the mini-infobar from appearing on mobile
      e.preventDefault();
      // Stash the event so it can be triggered later.
      deferredPrompt.value = e;
      console.log('✅ PWA: Install Prompt is READY. You should see the Download button now.');
    });

    // Check if already installed
    if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
      console.log('📱 PWA: App is already running as an INSTALLED app.');
    }

    window.addEventListener('appinstalled', () => {
      deferredPrompt.value = null;
      console.log('✅ PWA was installed');
      message.success(t('msg_app_installed') || 'កម្មវិធីត្រូវបានដំឡើងរួចរាល់!');
    });


  })

  onBeforeUnmount(() => {
    window.removeEventListener('resize', handleResize)
    window.removeEventListener('beforeunload', handleBeforeUnload)
    window.removeEventListener('keydown', handleGlobalKeyDown)
    window.removeEventListener('online', () => isOnline.value = true)
    window.removeEventListener('offline', () => isOnline.value = false)
  })

  const deferredPrompt = ref(null);

  const handleInstallApp = async () => {
    if (!deferredPrompt.value) return;
    deferredPrompt.value.prompt();
    const { outcome } = await deferredPrompt.value.userChoice;
    console.log(`User response to the install prompt: ${outcome}`);
    deferredPrompt.value = null;
  };

  // Components
  import Menu from './Common/Menu.vue'
  import Logout from './Common/Logout.vue'

  import hader from './logo/Sidebar_hader.vue'
  import Nav from './Partials/nav.vue'
  import CommandPalette from '@/Pages/components/CommandPalette.vue'

  // Props to control layout behavior
  const props = defineProps({
    nav_top_phone: { type: Boolean, default: true },   // Show top nav on mobile
    nav_buttom_phone: { type: Boolean, default: false },
    nav_top_desktop: { type: Boolean, default: true },  // Show top nav on desktop
    headerTitle: { type: String, default: null },
    show_sider_desktop: { type: Boolean, default: true }, 
    })

import {  DisconnectOutlined, DownloadOutlined } from '@ant-design/icons-vue';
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
  border-top: 4px solid #2d9bd9;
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
  <!-- <CommandPalette /> -->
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

    <!-- Offline / Server Error Alert Banner -->
    <transition name="banner-slide">
      <div
        v-if="!isOnline"
        class="status-banner banner-offline"
      >
        <a-space :size="6" align="center">
          <!-- Animated pulse dot -->
          <span class="pulse-dot"></span>

          <DisconnectOutlined v-if="!isOnline" class="banner-icon" />
          <span v-if="!isOnline" class="banner-text">
            ⚠️ សូមពិនិត្យមើល Internet · <em>No connection</em>
          </span>
        </a-space>
      </div>
    </transition>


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
        v-if="isMobile" 
        placement="left" 
        :open="showDrawer" 
        @close="showDrawer = false" 
 width="min(80vw, 900px)"
         class="glass-drawer " 
        :header-style="{ display: 'none' }" 
        :body-style="{ padding: 0 }">

        <div class="drawer-content ">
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
      <a-layout class="bg-transparent">
        <!-- <Nav 
          v-if="isMobile && props.nav_top_phone" 
          :header-title="headerTitle" 
          :isMobile="isMobile"
          @toggle-drawer="openDrawer" 
        /> -->

        <Nav 
          v-if="props.nav_top_desktop" 
          :header-title="headerTitle" :isMobile="isMobile"
          @toggle-drawer="openDrawer" 
          @sidebar="toggleCollapsed" 
        >
          <template #extra-actions>
              <a-button 
                v-if="deferredPrompt"
                type="primary" 
                size="small" 
                shape="round"
                class="!bg-green-600 !border-none !flex !items-center hover:scale-105 transition-transform"
                @click="handleInstallApp"
              >
                <template #icon><DownloadOutlined /></template>
                {{ t('install_app') || 'ដំឡើងកម្មវិធី' }}
              </a-button>

              <a-button 
                type="text" 
                size="small" 
                class="!text-gray-400"
                @click="checkPWAStatus"
              >
                <template #icon><ToolOutlined /></template>
              </a-button>
          </template>
        </Nav>

        <a-layout-content class="main-content-wrapper" :class="{ 'mobile-padding': isMobile }">

          <div class="glass-content" :style="{ marginBottom: isMobile && props.nav_buttom_phone ? '200px' : '0' }">
            
              <div :key="$page.component" class="content-body custom-scrollbar">
             
<div
  class="ambient-glow"
  :style="{
    background: token.colorPrimary,
    opacity: 0.02
  }"
></div>

                <slot  />
              </div>
  
          </div>
        </a-layout-content>
      </a-layout>
    </a-layout>
  </div>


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

/* ── Status Banner (offline / server error) ── */
.status-banner {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12.5px;
  font-weight: 600;
  z-index: 10001;
  gap: 8px;
  letter-spacing: 0.01em;
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
}

.banner-offline {
  background: linear-gradient(90deg, #b84a4a 0%, #c0392b 50%, #922b21 100%);
  color: #fff;
  box-shadow: 0 3px 12px rgba(192, 57, 43, 0.45);
}

.banner-server-error {
  background: linear-gradient(90deg, #7d4a00 0%, #d4830a 50%, #b8700a 100%);
  color: #fff;
  box-shadow: 0 3px 12px rgba(212, 131, 10, 0.45);
}

.banner-text {
  font-family: 'Hanuman', 'Noto Sans Khmer', sans-serif;
  font-size: 12.5px;
  line-height: 1;
}

.banner-icon {
  font-size: 13px;
}

.banner-retry-btn {
  height: 22px;
  font-size: 11px;
  padding: 0 10px;
  background: rgba(255,255,255,0.2);
  border: 1px solid rgba(255,255,255,0.5);
  color: #fff;
  border-radius: 4px;
  cursor: pointer;
  transition: background 0.2s;
}

.banner-retry-btn:hover {
  background: rgba(255,255,255,0.35);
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






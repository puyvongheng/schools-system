<script setup>
  import { ref, onMounted, onBeforeUnmount, computed, watch, nextTick } from 'vue'
  import { theme } from 'ant-design-vue'
  const { useToken } = theme
  const { token } = useToken()
  import { isDarkMode } from '../theme/store/theme'
  import { useI18n } from 'vue-i18n'

  const { t } = useI18n()

  const collapsed = ref(localStorage.getItem('sidebarCollapsed') === 'true')

  // watch changes
  watch(collapsed, (val) => {
    localStorage.setItem('sidebarCollapsed', val)
  })
  const showDrawer = ref(false)
  const isMobile = ref(window.innerWidth < 768)

  // Toggle sidebar collapse
  function toggleCollapsed() {
    collapsed.value = !collapsed.value
  }

  function onCollapse(c) {
    collapsed.value = c
  }

  function handleResize() {
    isMobile.value = window.innerWidth < 768
    if (!isMobile.value) showDrawer.value = false
  }


  const isLoading = ref(true)



  import AOS from 'aos'
  import 'aos/dist/aos.css'

  function initAOS() {
    AOS.init({
      duration: 80,      // រយៈពេលអានិមេសន៍ (ms) = 800 មីលីវិនាទី
      once: false,        // បង្ហាញ animation ម្តងទេម្តង ឬអាច loop បាន
      mirror: true,       // អនុញ្ញាតឲ្យ animation វិលឡើងវិញពេល scroll
      easing: 'ease-out-cubic',  // របៀប transition ជា easing
    })
  }


  onMounted(async () => {
    // Wait until DOM updates (slot content rendered)
    await nextTick()
    // Simulate small delay for smooth animation (optional)
    setTimeout(() => {
      isLoading.value = false
    })
    window.addEventListener('resize', handleResize),
      initAOS()
  })

  onBeforeUnmount(() => window.removeEventListener('resize', handleResize))

  // Components
  import Locale from './Locale.vue'
  import Theme from './Theme.vue'
  import Menu from './Menu.vue'
  import Usermenu from './user_menu.vue'
  import GoBack from './goBack.vue'
  import hader from './Sidebar_hader.vue'
  import Nav from './nav.vue'
  import Nav_buttom from './nav_buttom.vue'



  // Props to control layout behavior
  const props = defineProps({
    nav_top_phone: { type: Boolean, default: true },   // Show top nav on mobile
    nav_buttom_phone: { type: Boolean, default: false },
    nav_top_desktop: { type: Boolean, default: true },  // Show top nav on desktop
    headerTitle: { type: String, default: null },
    show_sider_desktop: { type: Boolean, default: true }, 

    })



  const icons = {
    menuUnfold: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22">
  <defs>
    <linearGradient id="gradMenuActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#3B82F6"/>
      <stop offset="100%" stop-color="#06B6D4"/>
    </linearGradient>
    <linearGradient id="gradMenuInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>
  <rect x="3" y="5" width="15" height="2" rx="1" fill="url(#gradMenuActive)" />
  <rect x="3" y="11" width="15" height="2" rx="1" fill="url(#gradMenuActive)" />
  <rect x="3" y="17" width="15" height="2" rx="1" fill="url(#gradMenuActive)" />

  <path fill="url(#gradMenuActive)" d="M8 6l5 6-5 6V6z"   transform="translate(10, 0)"/>

</svg>
`,
      menuFold: `
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22">
  <defs>
    <linearGradient id="gradMenuActive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#3B82F6"/>
      <stop offset="100%" stop-color="#06B6D4"/>
    </linearGradient>
    <linearGradient id="gradMenuInactive" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#9CA3AF"/>
      <stop offset="100%" stop-color="#6B7280"/>
    </linearGradient>
  </defs>
  <rect x="3" y="5" width="15" height="2" rx="1" fill="url(#gradMenuActive)" />
  <rect x="3" y="11" width="15" height="2" rx="1" fill="url(#gradMenuActive)" />
  <rect x="3" y="17" width="15" height="2" rx="1" fill="url(#gradMenuActive)" />
<path
  fill="url(#gradMenuActive)"
  d="M16 6l-5 6 6 6V6z"
  transform="translate(9, 0)"
/></svg>
`
    }





</script>

<template>


<!-- 1. Main Animated Container -->
  <div class="app-layout-container" :class="{ 'dark-mode': isDarkMode }">
    <!-- Desktop Header / Nav -->
    <Nav v-if="!isMobile && props.nav_top_desktop" :header-title="headerTitle" :isMobile="isMobile"
      @toggle-drawer="showDrawer = true" />

  <a-layout class="bg-transparent" style="height: calc(100vh - 64px);">
      <!-- 2. Glass Sidebar (Desktop) -->
      <a-layout-sider v-if="!isMobile && props.show_sider_desktop" v-model:collapsed="collapsed" :width="260"
        :collapsed-width="80" class="glass-sider" :trigger="null" collapsible>
        <hader :collapsed="collapsed" style="width: 100%; " />
        <!-- Menu Area -->
        <div class="menu-container custom-scrollbar">
          <Menu />
        </div>
       <!-- Bottom Toggle Button -->
        <div class="sider-footer">
          <div class="collapse-trigger" @click="toggleCollapsed">
            <span v-if="collapsed" v-html="icons.menuUnfold"></span>
            <span v-else v-html="icons.menuFold"></span>
            <span v-if="!collapsed" class="ml-2 text-sm"></span>
          </div>
                </div>

    </a-layout-sider>

    <!-- 3. Mobile Drawer -->
      <a-drawer v-if="isMobile" placement="left" :open="showDrawer" @close="showDrawer = false" width="280"
        class="glass-drawer" :header-style="{ display: 'none' }" :body-style="{ padding: 0 }">
        <div class="drawer-content">
          <hader />

        <div class="drawer-actions">
            <Theme />
            <Locale />

        </div>


       <div class="menu-container custom-scrollbar">
            <Menu menu-mode="" />
            <div class="mt-auto" v-if="$page.props.auth.user">
              <Usermenu />
              <div class="p-4 text-xs text-center">
                {{ $page.props.auth.user.email }}
              </div>
            </div>
          </div>


                </div>
     </a-drawer>

    <!-- 4. Main Content Area -->
      <a-layout class="bg-transparent">

      <!-- Mobile Navs -->
        <Nav v-if="isMobile && props.nav_top_phone" :header-title="headerTitle" :isMobile="isMobile"
          @toggle-drawer="showDrawer = true" />
        <GoBack v-if="isMobile && !props.nav_top_phone" :headerTitle="headerTitle" />

      <!-- Content Body -->
        <a-layout-content data-aos="zoom-in-up" class="main-content-wrapper" :class="{ 'mobile-padding': isMobile }">

          <!-- Glass Sheet for Content -->
          <div class="glass-content" :style="{ marginBottom: isMobile && props.nav_buttom_phone ? '200px' : '0' }">
            <div class="content-body custom-scrollbar">
              <slot />
            </div>
         </div>
       </a-layout-content>

      <!-- Mobile Bottom Nav -->
        <Nav_buttom v-if="isMobile && props.nav_buttom_phone" class="glass-bottom-nav" />

    </a-layout>
    </a-layout>

</div>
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


.glass-sider :deep(.ant-layout-sider-children) {
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
  }

.menu-container {
    flex: 1;
    overflow-y: auto;
    overflow-x: hidden;
    min-height: 0;
    padding-top: 10px;
    padding-bottom: 10px;
  }

.sider-footer {
    flex-shrink: 0;
    padding: 15px;
    border-top: 1px solid rgba(0, 0, 0, 0.05);
    background: transparent;
  }

.custom-scrollbar::-webkit-scrollbar {
    width: 5px;
  }

.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
  }

.custom-scrollbar::-webkit-scrollbar-thumb {
    border-radius: 10px 0px 0px 10px;
  }

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #686868FF;
  }



.bg-transparent {
    background: transparent !important;
  }

:deep(.ant-layout-sider) {
    background: transparent !important;
  }




.glass-sider {
    margin-top: 10px;
    /* Floating margin */
    border-radius: 0px 20px 20px 0px;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    box-shadow: 0 0px 3px 1px rgba(0, 0, 0, 0.2);
    border: 0;
    backdrop-filter: blur(12px);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    height: calc(100vh - 82px);
    z-index: 10;
  }

.sider-header {
    padding: 20px;
    display: flex;
    justify-content: center;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
  }

.menu-container {
    flex: 1;
    overflow-y: auto;
    padding-top: 10px;
  }

/* Sidebar Footer / Toggle */
  .sider-footer {
    padding: 15px;
    border-top: 1px solid rgba(0, 0, 0, 0.05);
  }

.collapse-trigger {
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 10px;
    border-radius: 12px;
    background: rgba(103, 103, 103, 0.511);
    transition: all 0.3s;
    color: #e3e3e3;
  }

.collapse-trigger:hover {
    background: rgb(187, 187, 187);
    color: #1890ff;
  }

/* --- 3. Main Content Glass Sheet --- */
  .main-content-wrapper {
    padding: 16px;
    height: 100%;
   overflow: hidden;
    position: relative;
 }

.glass-content {
    background-color: rgba(v-bind("token.Layout.bodyBg"), 0.6) !important;
    backdrop-filter: blur(8px);
    border-radius: 0px;
    border: 0px solid rgba(255, 255, 255, 0.4);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
    height: 100%;
    width: 100%;
    overflow: hidden;
    display: flex;
    flex-direction: column;
  }

.content-body {
    flex: 1;
    overflow-y: auto;
 }

/* --- 4. Custom Scrollbar --- */
  .custom-scrollbar::-webkit-scrollbar {
    width: 6px;
    height: 6px;
  }

.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
  }

.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(0, 0, 0, 0.1);
    border-radius: 10px;
  }

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: rgba(0, 0, 0, 0.2);
  }

/* --- 5. Transitions --- */
  .fade-enter-active,
  .fade-leave-active {
    transition: opacity 0.3s ease;
  }

.fade-enter-from,
  .fade-leave-to {
    opacity: 0;
  }

.loading-state {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100%;
  }

/* --- 6. Ant Design Menu Overrides for Glass Effect --- */
  :deep(.ant-menu) {
    background: transparent !important;
    border-inline-end: none !important;
    padding: 0px;

  }

:deep(.ant-menu-item),
  :deep(.ant-menu-submenu-title) {
    height: 44px !important;
    font-size: 14px !important;
    margin-top: 10px !important;

  }




:deep(.ant-menu-item-selected) {
    background: linear-gradient(90deg, #DED1EC4A 0%, rgba(230, 247, 255, 0.2) 100%) !important;
    border-bottom: 3px solid #1890ff;
  }

  .mobile-padding {
    padding: 10px;
  }

  .drawer-content {
    height: 100%;
    display: flex;
    flex-direction: column;
  }

  .drawer-actions {
    display: flex;
    justify-content: flex-end;
    padding: 10px 20px;
    gap: 10px;
  }
</style>
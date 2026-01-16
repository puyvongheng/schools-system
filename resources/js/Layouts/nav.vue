<template>
   <a-layout-header :class="[
        'app-header',
        isMobile ? 'mobile-mode' : 'desktop-mode',
        { 'SCROLLDOWN': !isHeaderVisible }
    ]
        " :style="headerStyle">
        <!-- 📱 MOBILE -->

      <div v-if="isMobile" class="mobile-wrapper">
           <a-button type="primary" @click="toggleDrawer">
                    <MenuUnfoldOutlined />
           </a-button>


         {{ headerTitle }}


         <a-space :size="[8, 8]" wrap>
                <NotificationBell />
                <Usermenu />
            </a-space>

        </div>

      <!-- 💻 DESKTOP -->
        <div v-else class="desktop-wrapper">

            <div class="desktop-left">
               <goBack v-if="headerTitle" :headerTitle="headerTitle" />
            </div>

          <a-space :size="[8, 8]" wrap>
  <Theme />
            <Locale />

            <NotificationBell />
            <Usermenu />
           </a-space>
       </div>
    </a-layout-header>
</template>

<script setup>
      import Locale from './Locale.vue'
  import Theme from './Theme.vue'
    import { ref, computed, onMounted, onUnmounted } from 'vue'
    import { MenuUnfoldOutlined } from '@ant-design/icons-vue'
    import { theme } from 'ant-design-vue'

    import NotificationBell from '@/Pages/Notification/NotificationBell.vue'
    import Usermenu from './user_menu.vue'
    import goBack from './goBack.vue'

    const { useToken } = theme
    const { token } = useToken()

    const props = defineProps({
        isMobile: Boolean,
        headerTitle: {
            type: String,
            default: ''
        }
    })

    const emit = defineEmits(['toggle-drawer'])

    /* ------------------ SCROLL LOGIC ------------------ */
    const isHeaderVisible = ref(true)
    let lastScrollTop = 0
    let scrollEl = null

    const handleScroll = () => {
        if (!scrollEl) return

        const currentScroll = scrollEl.scrollTop

        if (currentScroll > lastScrollTop && currentScroll > 40) {
            // scrolling DOWN
            isHeaderVisible.value = false
        } else {
            // scrolling UP
            isHeaderVisible.value = true
        }

        lastScrollTop = currentScroll <= 0 ? 0 : currentScroll
    }

    onMounted(() => {
        scrollEl = document.querySelector('.content-body')
        if (scrollEl) {
            scrollEl.addEventListener('scroll', handleScroll, { passive: true })
        }
    })

    onUnmounted(() => {
        if (scrollEl) {
            scrollEl.removeEventListener('scroll', handleScroll)
        }
    })

    /* ------------------ ACTIONS ------------------ */
    function toggleDrawer() {
        emit('toggle-drawer')
    }

    /* ------------------ STYLE ------------------ */
    const headerStyle = computed(() => {
        if (props.isMobile) {
            return {
                background: 'transparent'
            }
        }
        return {
            backgroundColor: token.value.colorBgContainer
        }
    })
</script>

<style scoped>

  /* BASE */
    .app-header {
       height: 60px;
        padding: 0 0px;
    }

  /* HIDE ON SCROLL DOWN */
    .SCROLLDOWN {
        /* transform: translateY(-110%);
        opacity: 0;
        pointer-events: none; */
        /* display: none; */
        /* បន្ថែមភាពស្រអាប់ស្អាត */
        box-shadow: 0 4px 30px rgba(117, 117, 117, 0.472);
    }

    .SCROLLDOWN .app-header {
        transform: scale(0.95);
        transition: transform 0.3s ease;
    }
    .mobile-mode {
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .mobile-wrapper {
        display: flex;
        align-items: center;
       justify-content: space-between;
    }

  /* DESKTOP */
    .desktop-wrapper {
        display: flex;
        align-items: center;
        justify-content: space-between;
       height: 100%;
    }




</style>


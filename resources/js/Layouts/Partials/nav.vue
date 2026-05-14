<template>
  <header
    class="sticky top-0 z-[1000] w-full flex items-center px-6
           backdrop-blur-xl border-b transition-all duration-300
          text-white 
           
           shadow
           dark:text-slate-200 dark:shadow-none"
    :class="isMobile ? 'h-16 md:h-20' : 'h-20'"
  >
    <div class="flex items-center justify-between w-full">

      <!-- LEFT -->
      <div class="flex items-center gap-4 md:gap-6 min-w-0">

        <!-- MOBILE MENU -->
        <Btn
          v-if="isMobile"
          type="text"
          @click="$emit('toggle-drawer')"
       
        >
          <template #icon>
            <MenuOutlined />
          </template>
        </Btn>


      <Link href="/" class="transition hover:scale-[1.02] active:scale-95"  v-if="isMobile" >
          <DrawerBrand v-if="isStudent" :collapsed="collapsed && !isMobile" />
          <SystemBrand v-else :collapsed="collapsed && !isMobile" />


        </Link> 

        <!-- LOADING -->
        <transition name="fade">
          <div
            v-if="loading"
            class="hidden md:flex items-center gap-2 px-4 py-1.5 rounded-xl bg-white/20 border border-white/30 backdrop-blur-sm"
          >
            <LoadingOutlined class="text-white" />
            <span class="text-[10px] uppercase tracking-widest font-black text-white">
              {{ t('syncing') || 'Syncing' }}
            </span>
          </div>
        </transition>

      </div>

      <!-- RIGHT -->
      <div class="flex items-center gap-4 md:gap-8">

        <!-- GLOBAL SETTINGS -->
        <div v-if="!isMobile" class="flex items-center gap-4">
          <div class="nav-action-icon"><Locale /></div>
          <div class="nav-action-icon"><Theme /></div>
        </div>

        <!-- USER -->
        <div class="flex items-center gap-4 md:gap-6">
          <slot name="extra-actions" />
          <div class="nav-action-icon"><NotificationBell /></div>
          <Usermenu />
        </div>

      </div>
    </div>
  </header>
</template>

<script setup>

import { computed, ref, onMounted, onUnmounted } from 'vue'
import { MenuOutlined, LoadingOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import { router, usePage, Link } from '@inertiajs/vue3'

import { isDarkMode } from '@/theme/store/theme'


import NotificationBell from '@/Pages/Notification/NotificationBell.vue'
import Usermenu from '../Common/user_menu.vue'
import Locale from '../Common/Locale.vue'
import Theme from '../Common/Theme.vue'
import DrawerBrand from '../logo/DrawerBrand.vue'
import SystemBrand from '../logo/SystemBrand.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const page = usePage()
const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  isMobile: Boolean,
  headerTitle: { type: String, default: '' },
  collapsed: { type: Boolean, default: false }
})

/* STUDENT CHECK */
const isStudent = computed(() =>
  (page.props.auth?.roles || [])
    .map(r => (typeof r === 'string' ? r : r?.name ?? '').toLowerCase())
    .includes('student')
)

/* LOADING STATE */
const loading = ref(false)

onMounted(() => {
  router.on('start', () => (loading.value = true))
  router.on('finish', () => (loading.value = false))
  router.on('error', () => (loading.value = false))
})
</script>








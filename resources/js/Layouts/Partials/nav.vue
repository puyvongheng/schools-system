<template>
  <header
    class="sticky top-0 z-[1000] w-full flex items-center px-2
  
           "
    :class="isMobile ? 'h-16 md:h-20' : 'h-20'"
  >

    <div class="flex items-center justify-between w-full">

      <!-- LEFT -->
      <div class="flex items-center gap-4 md:gap-6 min-w-0">
        <!-- MOBILE MENU -->
        <Btn v-if="isMobile"  type="text"  @click="$emit('toggle-drawer')" >
          <template #icon>
            <MenuOutlined />
          </template>
        </Btn>


      <!-- <Link href="/" class="transition hover:scale-[1.02] active:scale-95"  v-if="isMobile" >
       <DrawerBrand v-if="isStudent" :collapsed="collapsed && !isMobile" />
          <SystemBrand v-else :collapsed="collapsed && !isMobile" /> 


        </Link>  -->

        <!-- LOADING -->
        <transition name="fade">
          <div
            v-if="loading"
          >
            <LoadingOutlined  />
              {{ t('syncing') || 'Syncing' }}
          </div>
        </transition>

      </div>

      <!-- RIGHT -->
      <div class="flex items-center gap-4 md:gap-8">

        <!-- GLOBAL SETTINGS -->
        <div v-if="!isMobile" class="flex items-center gap-4">
        <Locale />
      <Theme />

        </div>
        
     <!-- <NotificationBell /> -->
        <!-- USER -->
          <!-- <slot name="extra-actions" /> -->
          <Usermenu />

      </div>
    </div>
  </header>
</template>

<script setup>

import { computed, ref, onMounted, onUnmounted } from 'vue'
import { MenuOutlined, LoadingOutlined } from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'
import { router } from '@inertiajs/vue3'
import NotificationBell from '@/Pages/Notification/NotificationBell.vue'
import Usermenu from '../Common/user_menu.vue'
import Locale from '../Common/Locale.vue'
import Theme from '../Common/Theme.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
const { t } = useI18n()
const props = defineProps({
  isMobile: Boolean,
  headerTitle: { type: String, default: '' },
  collapsed: { type: Boolean, default: false }
})
const loading = ref(false)
onMounted(() => {
  router.on('start', () => (loading.value = true))
  router.on('finish', () => (loading.value = false))
  router.on('error', () => (loading.value = false))
})
</script>








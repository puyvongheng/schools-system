<template>
    <a-dropdown 
      :trigger="['click']" 
      placement="bottomRight" 
      :getPopupContainer="(triggerNode) => triggerNode.parentNode"
    >
      <a-avatar :size="38" :src="userAvatar" class="cursor-pointer border-2 border-white dark:border-gray-800 shadow-sm transition-transform active:scale-95">
        {{ userInitials }}
      </a-avatar>

      <!-- DROPDOWN -->
      <template #overlay>
        

        <div
         class="backdrop-blur-xl bg-white/80 dark:bg-antdark/80 rounded-2xl p-1.5 shadow-2xl border border-white/40 dark:border-white/10 w-[280px] overflow-hidden mt-2">
         

                       <AvatarInfo />

                         <div class="p-2 flex">
                       <Locale/>
                       <Theme/>

                         <Link href="/theme/custom" >
                            <Btn 
            >
            custom
            </Btn>
            </Link>

                                   </div>

   <div class="p-2">
              <Logout />
            </div>

         
        


            

         <!-- <a-menu class="!border-none !p-1" mode="vertical" :selectedKeys="[]">
  
            <a-menu-item-group :title="t('theme')">
              <UserMenuItem 
                key="light" 
                @click="toggleTheme(false)" 
                :title=" t('light')" 
                gradient="bg-gradient-to-br from-amber-400 to-orange-500"
                :icon-name="BulbOutlined"
                :active="!isDarkMode"
              />

              <UserMenuItem 
                key="dark" 
                @click="toggleTheme(true)" 
                :title=" t('dark')" 
                gradient="bg-gradient-to-br from-indigo-500 to-purple-600"
                :icon-name="BulbOutlined"
                :active="isDarkMode"
              />
            </a-menu-item-group>

            <a-menu-item-group :title="t('language')">
              <UserMenuItem 
                @click="switchLocale('en')" 
                title="English" 
                gradient="bg-gradient-to-br from-blue-400 to-blue-600"
                image-src="/img/icons/United-kingdom-circle-flag.webp"
                :active="currentLocale === 'en'"
              />

              <UserMenuItem 
                @click="switchLocale('km')" 
                title="ភាសាខ្មែរ" 
                class=" rounded"
                gradient="bg-gradient-to-br from-red-400 to-red-600"
                image-src="/img/icons/cambodia-circle-flag.webp"
                :active="currentLocale === 'km'"
              />
            </a-menu-item-group>
            

            
                  <a-menu-item-group >

            <UserMenuItem 
              @click="visit('/evaluation/report-issue')" 
              title="Report Issue" 
              gradient="bg-gradient-to-br from-orange-400 to-red-500"
              :icon-name="BugOutlined"
            >
              <template #trailing>
                <RightOutlined class="text-[10px] text-gray-400" />
              </template>
            </UserMenuItem>

            </a-menu-item-group>



         
          </a-menu> -->
        </div>
      </template>
    </a-dropdown>
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { usePage, router } from '@inertiajs/vue3'
import { isDarkMode } from '../../theme/store/theme'
import AvatarInfo from './name_email_profile.vue'
import Locale from './Locale.vue'
import Theme from './Theme.vue'
import Logout from './Logout.vue'
import UserMenuItem from './UserMenuItem.vue'
import { Link } from "@inertiajs/vue3";

import {
   BulbOutlined, 
 BugOutlined,
 RightOutlined,
} from "@ant-design/icons-vue"
import Btn from '@/Pages/components/buttons/Btn.vue'
const { t, locale } = useI18n()
const page = usePage()
const currentLocale = ref(locale.value)
const userAvatar = computed(() => {
  const user = page.props.auth?.user
  const info = page.props.auth?.information
  if (info?.avatar) return info.avatar
  if (user?.avatar) return user.avatar
  return null
})

const userInitials = computed(() => {
  const name = page.props.auth?.user?.name || 'User'
  return name.charAt(0).toUpperCase()
})

const visit = (url) => router.get(url)

const yieldTask = () => {
  return new Promise(resolve => {
    // @ts-ignore - Use scheduler.yield if available (modern browser feature)
    if (window.scheduler && window.scheduler.yield) {
      window.scheduler.yield().then(resolve)
    } else {
      setTimeout(resolve, 0)
    }
  })
}

const toggleTheme = async (enableDark) => {
  await yieldTask()
  isDarkMode.value = enableDark
}

const switchLocale = async (lang) => {
  await yieldTask()
  locale.value = lang
  currentLocale.value = lang
  localStorage.setItem("app-locale", lang)
}

const savedLocale = localStorage.getItem("app-locale")
if (savedLocale) switchLocale(savedLocale)

watch(locale, (val) => currentLocale.value = val)

</script>

<style scoped>
:deep(.ant-menu-item-group-title) {
  padding: 8px 16px 4px !important;
  font-size: 11px !important;
  color: #94a3b8 !important;
}

:deep(.ant-menu-item) {
  height: 40px !important;
  line-height: 40px !important;
}

:deep(.ant-menu-item-selected) {
  background-color: transparent !important;
  color: inherit !important;
}

:deep(.ant-menu-item:active) {
  background: rgba(0, 0, 0, 0.05) !important;
}
</style>








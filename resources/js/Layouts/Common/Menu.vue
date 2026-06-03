<script setup>
import { ref, computed, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import * as Icons from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'
import { getMenuData } from './MenuData'
import { usePermission } from '@/Pages/Permissions/usePermission'
import AvatarInfo from './name_email_profile.vue'
import UserMenuIcon from './UserMenuIcon.vue'
import { message, theme } from 'ant-design-vue'

const { t } = useI18n()
const page = usePage()
const { hasPermission, hasRole } = usePermission()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  collapsed: Boolean
})

/* STATE */
const openKeys = ref(JSON.parse(localStorage.getItem('openKeys') || '[]'))
const selectedKeys = ref([])

/* USER */
const user = computed(() => page.props.auth?.user)

const isStudent = computed(() => !!user.value?.student)
const isTeacher = computed(() => !!user.value?.teacher)
const isLeader = computed(() => !!user.value?.student?.is_leader)

/* MENU DATA */
const rawMenuData = computed(() =>
  getMenuData(t, {
    isStudent: isStudent.value,
    isTeacher: isTeacher.value,
    isLeader: isLeader.value
  })
)

/* FILTER */
const filterMenu = (items) =>
  items
    .filter(i => {
      if (i.visible === false) return false
      if (i.roles && !hasRole(i.roles)) return false
      if (i.can && !hasPermission(i.can)) return false
      return true
    })
    .map(i => ({
      ...i,
      children: i.children ? filterMenu(i.children) : undefined
    }))

const menuData = computed(() => filterMenu(rawMenuData.value))

/* FLATTEN */
  /* FLATTEN */
  /* FLATTEN */
  const flatMenu = computed(() => {
    const out = []
    const walk = (items) => {
      items.forEach(i => {
        // យកតែ item ណាដែលមាន href ពិតប្រាកដ និងជាអក្សរ (String) ប៉ុណ្ណោះ
        if (i.href && typeof i.href === 'string') {
          out.push(i)
        }
        if (i.children) walk(i.children)
      })
    }
    walk(menuData.value)
    return out
  })


/* ICON */
const getIcon = (name) => Icons[name] || null

/* NAV */
  /* NAV */
  /* NAV */
  const handleMenuClick = ({ key }) => {
    const item = flatMenu.value.find(i => i.key === key)

    // ការពារដាច់ខាត៖ បើរក Item មិនឃើញ ឬ Item នោះគ្មាន href ទេ ឱ្យឈប់ដំណើរការភ្លាម (return ចោល)
    if (!item || !item.href) {
      console.warn(`Menu item with key "${key}" does not have a valid href. Navigation skipped.`);
      return
    }

    router.visit(item.href, {
      preserveScroll: true,
      preserveState: true
    })
  }
/* OPEN */
const handleOpenChange = (keys) => {
  openKeys.value = keys
}


/* SYNC URL */
watch(
  () => page.url,
  (url) => {
    const clean = url.split('?')[0]
    const match = flatMenu.value.find(i => i.href === clean)
    if (match) selectedKeys.value = [match.key]
  },
  { immediate: true }
)

watch(openKeys, v => {
  localStorage.setItem('openKeys', JSON.stringify(v))
}, { deep: true })
</script>

<template>
  <div class="premium-sidebar">

    <!-- MAIN MENU -->
    <a-menu
      mode="inline"
      :inline-collapsed="collapsed"
      :selected-keys="selectedKeys"
      :open-keys="collapsed ? [] : openKeys"
      @openChange="handleOpenChange"
      @click="handleMenuClick"
    >
      <template v-for="item in menuData" :key="item.key">

        <!-- DIVIDER -->
        <a-menu-divider v-if="item.type === 'divider'" />

        <!-- SUB MENU -->
        <a-sub-menu v-else-if="item.children" :key="item.key">

          <template #icon>
            <UserMenuIcon :icon-name="item.icon" :gradient="item.gradient" />
          </template>

          <template #title>
            <a-space style="width:100%; justify-content:space-between">
              <span>{{ item.label }}</span>

              <a-badge
                v-if="item.badge"
                :count="item.badge.count"
                :color="item.badge.color"
              />
            </a-space>
          </template>

          <a-menu-item
            v-for="child in item.children"
            :key="child.key"
          >
            <template #icon>

              
              <UserMenuIcon :icon-name="child.icon" :gradient="child.gradient" />
            </template>

            <span>{{ child.label }}</span>

            <a-badge
              v-if="child.badge"
              :count="child.badge.count"
              :color="child.badge.color"
            />
          </a-menu-item>

        </a-sub-menu>

        <!-- NORMAL ITEM -->
        <a-menu-item v-else :key="item.key">

          <template #icon>
            <UserMenuIcon :icon-name="item.icon" :gradient="item.gradient" />
          </template>

          <span>{{ item.label }}</span>

          <a-badge
            v-if="item.badge"
            :count="item.badge.count"
            :color="item.badge.color"
          />

        </a-menu-item>

      </template>
    </a-menu>
  </div>
</template>

<style scoped>
/* ICON */
:deep(.ant-menu-inline-collapsed > .ant-menu-item),
:deep(.ant-menu-inline-collapsed > .ant-menu-submenu > .ant-menu-submenu-title) {

    padding-inline: 0 !important;
    padding-inline: calc(11% ) !important;;
    
    
}

/* Active Item Styling */
:deep(.ant-menu-item-selected) {
    @apply    mx-3 !important;

    width: calc(100% - 24px) !important;

background: v-bind('token.colorPrimary') !important;
    /* ⚪ អក្សរពណ៌សជានិច្ចពេលទាញយក (Selected) */
    color: #ffffff !important;
    /* 🔄 Border Radius រត់តាម Ant Design Token ទាំងស្រុង */
    border-radius: v-bind('token.borderRadiusLG + "px"') !important;
    
    /* 🪄 បន្ថែម Shadow ស្រទន់ទៅតាមពណ៌ Primary របស់ Theme */
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1) !important;
}


/* Submenu Title active state (when a child is selected) */
:deep(.ant-menu-submenu-selected > .ant-menu-submenu-title) {
    @apply bg-gradient-to-r shadow-blue-500/40  mx-3 !important;
    width: calc(100% - 24px) !important;



    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1) !important;
}






/* Hover State for Items and Submenu Titles */
:deep(.ant-menu-item:not(.ant-menu-item-selected):hover),
:deep(.ant-menu-submenu-title:hover) {
    @apply bg-blue-50/80 dark:bg-slate-800/90 mx-3 !important;
    width: calc(100% - 24px) !important;
    transition: all 0.3s ease !important;
}

/* Submenu Title active state (when a child is selected) */
:deep(.ant-menu-submenu-selected > .ant-menu-submenu-title) {
        
    background: v-bind('token.colorPrimary' ) !important;
    color: #ffffff !important;


}


/* Icon scaling on hover */
:deep(.ant-menu-item:hover .anticon),
:deep(.ant-menu-submenu-title:hover .anticon) {
    transform: scale(1.1) rotate(5deg);
    transition: transform 0.3s ease;
}


/* Remove default Ant Design active indicator bar */
:deep(.ant-menu-item::after) {
    @apply border-r-0 !important;
}

/* Base Menu Item adjustments */
:deep(.ant-menu-item), 
:deep(.ant-menu-submenu-title) {
    @apply transition-all duration-200 !important;
    height: 44px !important;
    line-height: 44px !important;
    margin-top: 4px !important;
    margin-bottom: 4px !important;
}

/* Animation for submenu opening */
:deep(.ant-menu-inline .ant-menu-item),
:deep(.ant-menu-inline .ant-menu-submenu-title) {
    @apply duration-300 !important;
}



</style>











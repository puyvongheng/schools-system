<script setup>
import { ref, watch, computed } from 'vue'
import { Link, usePage } from "@inertiajs/vue3";
import * as Icons from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'
import { getMenuData } from './MenuData'
import { usePermission } from '@/Pages/Permissions/usePermission'
import { message } from 'ant-design-vue'

const { t } = useI18n()
const page = usePage()
const { hasPermission, hasRole } = usePermission()

const props = defineProps({
  collapsed: { type: Boolean, default: true }
})

const openKeys = ref(JSON.parse(localStorage.getItem("openKeys")) || [])
const selectedKeys = ref([])
const pinnedKeys = ref(JSON.parse(localStorage.getItem("pinnedKeys")) || [])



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

const handleOpenChange = async (keys) => {
  await yieldTask()
  openKeys.value = keys
}

const togglePin = async (e, key) => {
  e.preventDefault()
  e.stopPropagation()
  
  // Yield to allow the browser to show the click state/feedback
  await yieldTask()
  
  const current = [...pinnedKeys.value]
  const index = current.indexOf(key)
  
  if (index > -1) {
    current.splice(index, 1)
    message.info(t('menu.unpinned') || 'Unpinned')
  } else {
    current.push(key)
    message.success(t('menu.pinned') || 'Pinned')
  }
  
  pinnedKeys.value = current
}



// User state
const user = computed(() => page.props.auth?.user)
const isStudent = computed(() => !!user.value?.student)
const isTeacher = computed(() => !!user.value?.teacher)

const isLeader = computed(() => !!user.value?.student?.is_leader)

const rawMenuData = computed(() => getMenuData(t, { 
    isStudent: isStudent.value, 
    isTeacher: isTeacher.value, 
    isLeader: isLeader.value 
}))





      







/**
 * Filtered Menu Data based on Permissions
 */
const filterMenu = (items) => {
  return items.filter(item => {
    if (item.visible === false) return false;
    if (item.roles && !hasRole(item.roles)) return false;
    if (item.can && !hasPermission(item.can)) return false;
    return true;
  }).map(item => {
    if (item.children) {
      return { ...item, children: filterMenu(item.children) };
    }
    return item;
  });
}

const menuData = computed(() => filterMenu(rawMenuData.value))

// Flatten the menu for pinned items
const flattenedMenuItems = computed(() => {
  const flat = []
  const recursiveFlatten = (items) => {
    items.forEach(item => {
      if (item.href) flat.push(item)
      if (item.children) recursiveFlatten(item.children)
    })
  }
  recursiveFlatten(menuData.value)
  return flat
})

const pinnedMenuItems = computed(() => {
  return flattenedMenuItems.value.filter(item => pinnedKeys.value.includes(item.key))
})

// Helper to determine icon type
const isAntIcon = (iconName) => !!Icons[iconName]

// --- WATCHERS ---

// Sync selected keys with URL
watch(() => page.url, (url) => {
  const currentKey = url.split('?')[0]
  selectedKeys.value = [currentKey]
  
  // Auto-expand parent if not already expanded
  const findAndExpandParent = (items, targetKey, parents = []) => {
    for (const item of items) {
      if (item.key === targetKey) {
        if (parents.length > 0) {
          openKeys.value = [...new Set([...openKeys.value, ...parents])]
        }
        return true
      }
      if (item.children) {
        if (findAndExpandParent(item.children, targetKey, [...parents, item.key])) {
          return true
        }
      }
    }
    return false
  }
  
  if (rawMenuData.value) {
    findAndExpandParent(rawMenuData.value, currentKey)
  }
}, { immediate: true })

// Persist open submenus
watch(openKeys, (val) => {
  localStorage.setItem("openKeys", JSON.stringify(val))
}, { deep: true })

// Persist pinned items
watch(pinnedKeys, (val) => {
  localStorage.setItem("pinnedKeys", JSON.stringify(val))
}, { deep: true })
</script>

<template>
  <div class="menu-wrapper">
    <a-menu
      mode="inline"
      :theme="'light'"
      :inline-collapsed="collapsed"
      :selected-keys="selectedKeys"
      :open-keys="openKeys"
      @openChange="handleOpenChange"
       style="background-color: transparent;"
      @click="$emit('click')"
    >
      <!-- ── Pinned Items Section ── -->
      <a-menu-item-group v-if="pinnedMenuItems.length > 0" key="pinned-group">
        <template #title>
           <span class="pinned-title">
             <Icons.PushpinOutlined /> {{ t('Pinned') || 'Pinned' }}
           </span>
        </template>
        <a-menu-item v-for="item in pinnedMenuItems" :key="'pinned-' + item.key">
           <template #icon>
              <component :is="isAntIcon(item.icon) ? Icons[item.icon] : 'i'" :class="!isAntIcon(item.icon) ? 'fa-solid fa-' + item.icon : ''" />
           </template>
           <div class="flex-item">
             <Link :href="item.href" preserve-scroll preserve-state replace prefetch class="menu-link">
               {{ item.label }}
             </Link>
             <Icons.PushpinFilled class="pin-icon active" @click="(e) => togglePin(e, item.key)" />
           </div>
        </a-menu-item>
        <a-divider style="margin: 8px 0;" />
      </a-menu-item-group>

      <!-- ── Main Menu ── -->
      <template v-for="item in menuData" :key="item.key">
        <!-- Handle Dividers -->
        <a-divider v-if="item.type === 'divider'" />

        <!-- Sub-menu -->
        <a-sub-menu v-else-if="item.children" :key="item.key">
          <template #icon>
            <component :is="isAntIcon(item.icon) ? Icons[item.icon] : 'i'" :class="!isAntIcon(item.icon) ? 'fa-solid fa-' + item.icon : ''" />
          </template>
          <template #title>
            <span>{{ item.label }}</span>
            <a-badge v-if="item.badge" :count="item.badge.count" :color="item.badge.color" class="ml-2 badge-sm" />
          </template>

          <template v-for="child in item.children" :key="child.key">
             <!-- Sub-sub-menu -->
             <a-sub-menu v-if="child.children" :key="child.key" :title="child.label">
                <template #icon>
                   <component :is="isAntIcon(child.icon) ? Icons[child.icon] : 'i'" :class="!isAntIcon(child.icon) ? 'fa-solid fa-' + child.icon : ''" />
                </template>
                <a-menu-item v-for="grandchild in child.children" :key="grandchild.key">
                  <template #icon>
                     <component :is="isAntIcon(grandchild.icon) ? Icons[grandchild.icon] : 'i'" :class="!isAntIcon(grandchild.icon) ? 'fa-solid fa-' + grandchild.icon : ''" />
                  </template>
                  <div class="flex-item">
                    <Link :href="grandchild.href" prefetch preserve-scroll preserve-state replace class="menu-link">
                      {{ grandchild.label }}
                      <a-badge v-if="grandchild.badge" :count="grandchild.badge.count" :color="grandchild.badge.color" class="ml-2 badge-sm" />
                    </Link>
                    <component 
                      :is="pinnedKeys.includes(grandchild.key) ? Icons.PushpinFilled : Icons.PushpinOutlined" 
                      class="pin-icon" 
                      :class="{ active: pinnedKeys.includes(grandchild.key) }"
                      @click="(e) => togglePin(e, grandchild.key)" 
                    />
                  </div>
                </a-menu-item>
             </a-sub-menu>

             <!-- Nested Item -->
             <a-menu-item v-else :key="child.key">
                <template #icon>
                  <component :is="isAntIcon(child.icon) ? Icons[child.icon] : 'i'" :class="!isAntIcon(child.icon) ? 'fa-solid fa-' + child.icon : ''" />
                </template>
                <div class="flex-item">
                  <Link :href="child.href" prefetch preserve-scroll preserve-state replace class="menu-link">
                    {{ child.label }}
                    <a-badge v-if="child.badge" :count="child.badge.count" :color="child.badge.color" class="ml-2 badge-sm" />
                  </Link>
                  <component 
                    :is="pinnedKeys.includes(child.key) ? Icons.PushpinFilled : Icons.PushpinOutlined" 
                    class="pin-icon" 
                    :class="{ active: pinnedKeys.includes(child.key) }"
                    @click="(e) => togglePin(e, child.key)" 
                  />
                </div>
             </a-menu-item>
          </template>
        </a-sub-menu>

        <!-- Standard Item -->
        <a-menu-item v-else :key="item.key">
          <template #icon>
             <component :is="isAntIcon(item.icon) ? Icons[item.icon] : 'i'" :class="!isAntIcon(item.icon) ? 'fa-solid fa-' + item.icon : ''" />
          </template>
          <div class="flex-item">
            <Link :href="item.href" preserve-scroll preserve-state replace prefetch class="menu-link">
              {{ item.label }}
              <a-badge v-if="item.badge" :count="item.badge.count" :color="item.badge.color" class="ml-2 badge-sm" />
            </Link>
            <component 
              :is="pinnedKeys.includes(item.key) ? Icons.PushpinFilled : Icons.PushpinOutlined" 
              class="pin-icon" 
              :class="{ active: pinnedKeys.includes(item.key) }"
              @click="(e) => togglePin(e, item.key)" 
            />
          </div>
        </a-menu-item>
      </template>
    </a-menu>
  </div>
</template>

<style scoped>
.menu-wrapper {
  transition: all 0.3s;

}

.ant-menu a {
  text-decoration: none !important;
}

.ml-2 {
  margin-left: 8px;
}

:deep(.badge-sm .ant-badge-count) {
  font-size: 8px;
  height: 14px;
  line-height: 14px;
  min-width: 14px;
  padding: 0 4px;
}

.flex-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
}

.menu-link {
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pin-icon {
  font-size: 12px;
  opacity: 0;
  transition: all 0.2s;
  margin-left: 8px;
  color: #8c8c8c;
  cursor: pointer;
  z-index: 10;
  position: relative;
}

.pin-icon.active {
  opacity: 1 !important;
  color: #1677ff;
}

.ant-menu-item:hover .pin-icon {
  opacity: 0.5;
}

.pin-icon:hover {
  opacity: 1 !important;
  transform: scale(1.2);
}

.pinned-title {
  font-size: 10px;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: #8c8c8c;
  display: flex;
  align-items: center;
  gap: 4px;
}

:deep(.ant-menu-item-group-title) {
  padding: 8px 16px 4px;
}

/* Ant fixes for custom layouts */
:deep(.ant-menu-inline-collapsed) .pin-icon {
  display: none !important;
}
</style>

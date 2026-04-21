<script setup>
import { ref, watch, computed } from 'vue'
import { Link, usePage } from "@inertiajs/vue3";
import * as Icons from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'
import { usePermission } from '@/Pages/Permissions/usePermission'

const { t } = useI18n()
const page = usePage()
const { hasPermission, hasRole } = usePermission()

const props = defineProps({
  collapsed: { type: Boolean, default: false }
})

const openKeys = ref(JSON.parse(localStorage.getItem("openKeys")) || [])
const selectedKeys = ref([])
const pinnedKeys = ref(JSON.parse(localStorage.getItem("pinnedKeys")) || [])

// Sync selected keys with URL
watch(() => page.url, (url) => {
  selectedKeys.value = [url.split('?')[0]]
}, { immediate: true })

// Persist open submenus
watch(openKeys, (val) => {
  localStorage.setItem("openKeys", JSON.stringify(val))
}, { deep: true })

// Persist pinned items
watch(pinnedKeys, (val) => {
  localStorage.setItem("pinnedKeys", JSON.stringify(val))
}, { deep: true })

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

import { message } from 'ant-design-vue'

// User state
const user = computed(() => page.props.auth.user)
const isStudent = computed(() => !!user.value?.student)
const isTeacher = computed(() => !!user.value?.teacher)

/**
 * RAW Menu Configuration
 */
const rawMenuData = computed(() => [
  // --- Student Section ---
  {
    key: '/dashboard/students',
    href: '/dashboard/students',
    label: t('menu_dashboard'),
    icon: 'gauge-high',
    visible: isStudent.value,
  },
  {
    key: '/my_register',
    href: '/my_register',
    label: t('menu.my_register'),
    icon: 'graduation-cap',
    visible: isStudent.value,
  },
  {
    key: '/profile',
    href: '/profile',
    label: t('menu.top_up'),
    icon: 'money-bill-transfer',
    visible: isStudent.value,
  },
  {
    key: '/educational/student/leave',
    href: '/educational/student/leave',
    label: t('menu.student_leave'),
    icon: 'FormOutlined',
    badge: { count: 'New', color: 'pink' },
    visible: isStudent.value,
  },
  {
      key: '/myTranscript',
      href: '/myTranscript',
      label: t('menu.my_transcript'),
      icon: 'TrophyOutlined',
      badge: { count: 'Pro', color: 'gold' },
      visible: isStudent.value,
  },
  {
      key: '/myAttendance',
      href: '/myAttendance',
      label: t('menu.my_attendance'),
      icon: 'CalendarOutlined',
      badge: { count: 'New', color: 'blue' },
      visible: isStudent.value,
  },
  {
      key: '/myTimetables',
      href: '/myTimetables',
      label: t('menu.my_timetable'),
      icon: 'CalendarOutlined',
      badge: { count: 'New', color: 'blue' },
      visible: isStudent.value,
  },
  { type: 'divider', visible: isStudent.value },

  // --- Teacher Section ---
  {
    key: '/dashboard/teachers',
    href: '/dashboard/teachers',
    label: t('menu_dashboard'),
    icon: 'gauge-high',
    visible: isTeacher.value,
  },
  {
    key: '/myTimetables_teachers',
    href: '/myTimetables_teachers',
    label: t('menu.my_timetable'),
    icon: 'CalendarOutlined',
    badge: { count: 'New', color: 'blue' },
    visible: isTeacher.value,
  },
  { type: 'divider', visible: isTeacher.value },

  // --- Admin Section ---
  {
    key: '/dashboard',
    href: '/dashboard',
    label: t('menu_dashboard'),
    icon: 'DashboardOutlined',
    roles: ['Admin', 'Super-Admin'],
  },



  {
    key: 'sub-school',
    label: t('menu.manage_school'),
    icon: 'BankOutlined',
    roles: ['Admin', 'Super-Admin'],
    children: [
      {
        key: 'students',
        label: t('menu.students'),
        icon: 'TeamOutlined',
        can: ['view_student','view_studentpayments'],


        children: [
          { key: '/students', href: '/students',     can: ['view_student'], label: t('menu.students'), icon: 'user-graduate' },
          { key: '/studentpayments', href: '/studentpayments',        can: ['view_studentpayments'], label: t('menu.studentpayments'), icon: 'user-graduate' },
          { key: '/studentpayments/debts', href: '/studentpayments/debts',    can: ['view_studentpayments'], label: 'ការបង់ប្រាក់ជំពាក់ (Debts)', icon: 'CreditCardOutlined' },
          { key: '/educational/billing', href: '/educational/billing'   , can: ['view_studentpayments'], label: 'ការចុះឈ្មោះ និងបង់ប្រាក់', icon: 'file-invoice-dollar' },
          { key: '/applicants', href: '/admin/applicants',  can: ['view_student'],  label: t('menu.applicants'), icon: 'user-graduate' },
        ],
      },
      {
        key: 'teachers-group',
        label: t('menu.teacher_list'),
        icon: 'chalkboard-user',
         can: ['view_teacher'],
        children: [
          { key: '/teachers', href: '/teachers', label: t('menu.teacher_list'), icon: 'chalkboard-user' },
          { key: '/teachers/subject', href: '/teachers/subject', label: t('subject_control'), icon: 'BookOutlined' },
          { key: '/teachers/TeacherTeachingTime', href: '/teachers/TeacherTeachingTime', label: t('teaching_time_control'), icon: 'ClockCircleOutlined' },
        ]
      },
      {
        key: 'scores',

        label: t('menu.score'),
        icon: 'TrophyOutlined',

        can: ['view_scoressettings' ,'view_scores'],

        
        children: [
          { key: '/educational/score/score-types', href: '/educational/score/score-types', label: t('menu.score_types'),  can: ['view_scoressettings'], icon: 'TrophyOutlined', badge: { count: 'Dev', color: 'cyan' } },
          { key: '/educational/scores/settings/Academic Rules', href: '/educational/scores/settings/Academic Rules', can: ['view_scoressettings'], label: t('academic_rules'), icon: 'SafetyOutlined', badge: { count: 'Dev', color: 'cyan' } },
          { key: '/educational/scores/settings/Grade Settings', href: '/educational/scores/settings/Grade Settings', can: ['view_scoressettings'], label: t('grade_settings'), icon: 'TrophyOutlined', badge: { count: 'Dev', color: 'cyan' } },
          { key: '/educational/scores', href: '/educational/scores', label: t('menu.score'), icon: 'TrophyOutlined', badge: { count: 'Dev', color: 'cyan' } },
        ],
      },
      {
        key: 'attendance',
        label: t('menu.attendance'),
        icon: 'TeamOutlined',
        children: [
          { key: '/educational/attendance', href: '/educational/attendance', label: t('menu.attendance'), icon: 'TeamOutlined', badge: { count: 'Dev', color: 'cyan' } },
          { key: '/educational/teacher/attendance', href: '/educational/teacher/attendance', label: t('menu.teacher_attendance'), icon: 'TeamOutlined', badge: { count: 'Dev', color: 'cyan' } },
          { key: '/educational/student/leave/approval', href: '/educational/student/leave/approval', label: t('menu.leave_approval'), icon: 'CheckSquareOutlined', badge: { count: 'Pro', color: 'orange' } },
        ],
      },
      {
        key: 'timetables',
        label: t('menu.timetables'),
        icon: 'CalendarOutlined',
        can: ['view_timetables'],
        children: [
          { key: '/timetables', href: '/timetables', label: t('menu.timetables'), icon: 'CalendarOutlined' },
          { key: '/timeslots', href: '/timeslots', label: t('menu.timeslots'), icon: 'CalendarOutlined', can: ['view_timetables'] },
          { key: '/study-shifts', href: '/study-shifts', label: t('menu.study_shifts'), icon: 'CalendarOutlined', can: ['view_timetables'] },
        ],
      },


      { key: '/academic-years', href: '/academic-years', label: t('menu.academic_years'),        can: ['view_academic_years'], icon: 'calendar-check' },



      { key: '/rooms', href: '/rooms', label: t('menu.rooms'), icon: 'HomeOutlined' ,   can: ['view_rooms']  },
      {
        key: 'programs',
        label: t('menu.programs'),
        icon: 'AppstoreOutlined',
        can: ['view_structure'],

        children: [

          { key: '/educational/structure/tuition-fees', href: '/educational/structure/tuition-fees', label: 'តម្លៃសិក្សាគោល (Tuition Fees)', icon: 'dollar-sign' },
          { key: '/educational/scholarships/settings', href: '/educational/scholarships/settings', label: 'ប្រភេទអាហារូបករណ៍', icon: 'award' },
          { key: '/educational/scholarships/candidates', href: '/educational/scholarships/candidates', label: 'បេក្ខជនអាហារូបករណ៍ (Pre-Student)', icon: 'user-plus' },
          { key: '/educational/scholarships/claims', href: '/educational/scholarships/claims', label: 'ការស្នើសុំ និងបញ្ជាក់ (Claims)', icon: 'user-check' },
          { key: '/faculties', href: '/faculties', label: t('menu.faculties'), icon: 'book-open' },
          { key: '/departments', href: '/departments', label: t('menu.departments'), icon: 'book-open' },
          { key: '/majors', href: '/majors', label: t('menu.majors'), icon: 'book-open' },
          { key: '/major-degree-levels', href: '/major-degree-levels', label: t('menu.major_degree_level'), icon: 'medal' },
          { key: '/educational/subjects', href: '/educational/subjects', label: t('menu.subjects'), icon: 'book-open' },
          { key: '/educational/curriculums', href: '/educational/curriculums', label: t('menu.curriculum'), icon: 'scroll' },
        ],
      },
    ],
  },


  // --- Shop Section ---
  {
    key: 'sub-shop',
    label: t('menu.shop'),
    icon: 'ShopOutlined',
    can: ['manage_shop'],
    badge: { count: 'Dev', color: 'cyan' },
    children: [
      { key: '/shops/management', href: '/shops/management', label: 'Shops Management', icon: 'GlobalOutlined', roles: ['Admin', 'Super-Admin'], badge: { count: 'All', color: 'blue' } },
      { key: '/categoriespage', href: '/categoriespage', label: t('menu.categories'), icon: 'layer-group', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/admin/pos', href: '/admin/pos', label: t('menu.pos'), icon: 'layer-group', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/product', href: '/product', label: t('public'), icon: 'earth-americas', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/admin/products', href: '/admin/products', label: t('product'), icon: 'BoxPlotOutlined', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/admin/orders', href: '/admin/orders', label: t('menu.admin_orders'), icon: 'receipt', badge: { count: 'Dev', color: 'cyan' } },
    ],
  },

  // --- System/CMS Section ---
  { key: '/announcements', href: '/announcements', label: t('menu.announcements'), icon: 'bullhorn', can: ['view_announcements'] },
  { key: '/cms/posts', href: '/cms/posts', label: t('menu.cms_posts'), icon: 'newspaper', can: ['view_cms'] },
  { key: '/educational/dms', href: '/educational/dms', label: t('menu.dms'), icon: 'hotel', can: ['view_announcements'], badge: { count: 'Dev', color: 'cyan' } },
  {
    key: 'lms_menu',
    label: t('menu.lms'),
    icon: 'book-open-reader',
    can: ['view_announcements'],
    badge: { count: 'Dev', color: 'cyan' },
    children: [
      { key: '/lms/library', href: '/lms/library', label: t('menu.search_books'), icon: 'magnifying-glass', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/books', href: '/lms/books', label: t('menu.manage_books'), icon: 'book-bookmark', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/categories', href: '/lms/categories', label: t('menu.book_categories'), icon: 'layer-group', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/locations', href: '/lms/locations', label: t('menu.book_locations'), icon: 'location-dot', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/borrows/create', href: '/lms/borrows/create', label: t('menu.issue_books'), icon: 'hand-holding-hand', badge: { count: 'Dev', color: 'cyan' } },
      { key: '/lms/borrows', href: '/lms/borrows', label: t('menu.borrow_history'), icon: 'clock-rotate-left', badge: { count: 'Dev', color: 'cyan' } },
    ],
  },
  { key: '/ms/chat', href: '/ms/chat', label: t('menu.messages'), icon: 'MessageOutlined', can: ['view_announcements'], badge: { count: 'Dev', color: 'cyan' } },

  // --- Admin Settings ---
  { key: '/Banner', href: '/Banner', label: t('menu.Banner'), icon: 'PictureOutlined', roles: ['Admin', 'Super-Admin'] },
  { key: '/payment-methods', href: '/payment-methods', label: t('payment_methods'), icon: 'CreditCardOutlined', roles: ['Admin', 'Super-Admin'] },
  { key: '/system/control', href: '/system/control', label: t('menu.system_control') || 'System Control', icon: 'ControlOutlined', roles: ['Admin', 'Super-Admin'] },
  {
    key: 'sub1',
    label: t('menu.management_permissions'),
    icon: 'SoundOutlined',
    can: ['view_permissions'],
    children: [
      { key: '/permissions', href: '/permissions', label: t('menu.permissions'), icon: 'LockOutlined', can: ['view_permissions'] },
      { key: '/roles', href: '/roles', label: t('menu.roles'), icon: 'UserOutlined', can: ['view_roles'] },
      { key: '/users', href: '/users', label: t('menu.users'), icon: 'TeamOutlined', can: ['view_user'] },
      { key: '/sessionspage', href: '/sessionspage', label: t('menu.sessionspage'), icon: 'clock-rotate-left', can: ['view_user'] },
      { key: '/my-sessionspage', href: '/my-sessionspage', label: t('menu.my_sessionspage'), icon: 'user-clock' },
       { key: '/system/control', href: '/system/control', label: t('menu.system'), icon: 'SettingOutlined' },


      
    ],
  },
  { key: '/theme/custom', href: '/theme/custom', label: t('menu.custom_theme'), icon: 'BgColorsOutlined' },
])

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
